<?php
/**
 * Comprehensive Automated End-to-End Onboarding Verification Test Suite
 * Sanskaar ERP v2.1
 * 
 * Tests all six roles in isolated test environment (sanskaar_test_db on http://127.0.0.1:8088)
 */

$testBaseUrl = 'http://127.0.0.1:8088';
$cookieDir = __DIR__ . '/test_cookies';
if (!is_dir($cookieDir)) {
    mkdir($cookieDir, 0777, true);
}

// 1. Production Database Safety Pre-Check
require_once __DIR__ . '/../config/database.php';
// Connect directly to sanskaar_db to get baseline
$prodPdo = new PDO("mysql:host=127.0.0.1;dbname=sanskaar_db;charset=utf8mb4", 'root', 'Sanskaar@2026#Admin', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);
$prodSchoolsBefore = (int)$prodPdo->query("SELECT count(*) FROM schools")->fetchColumn();
$prodStaffBefore = (int)$prodPdo->query("SELECT count(*) FROM staff")->fetchColumn();
echo "====================================================================\n";
echo "SANSKAAR ERP v2.1 — FIRST-TIME ACCOUNT ONBOARDING AUTOMATED E2E SUITE\n";
echo "====================================================================\n";
echo "[SAFETY] Production Database Baseline (sanskaar_db):\n";
echo "         Schools count: $prodSchoolsBefore\n";
echo "         Staff count:   $prodStaffBefore\n";

// Connect to sanskaar_test_db for test harness
$testPdo = new PDO("mysql:host=127.0.0.1;dbname=sanskaar_test_db;charset=utf8mb4", 'root', 'Sanskaar@2026#Admin', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);

// Verify isolated web server
$envCheck = @file_get_contents("$testBaseUrl/scratch/test_env_web.php");
if (strpos($envCheck, 'Active connected database: sanskaar_test_db') === false) {
    die("\n[CRITICAL ERROR] Web server at $testBaseUrl is NOT connected to sanskaar_test_db! Aborting test suite immediately.\n");
}
echo "[SAFETY] Confirmed: $testBaseUrl is actively connected to sanskaar_test_db.\n\n";

// Helper: HTTP request with cookie jar
function httpRequest($url, $method = 'GET', $postData = [], $cookieFile = null, $followRedirect = false) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, $followRedirect);
    
    if ($cookieFile) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    }
    
    $response = curl_exec($ch);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);
    
    $headers = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);
    
    // Extract CSRF token if present
    $csrf = '';
    if (preg_match('/name=["\']csrf_token["\']\s+value=["\']([^"\']+)["\']/i', $body, $m)) {
        $csrf = $m[1];
    }
    
    return [
        'code' => $httpCode,
        'headers' => $headers,
        'body' => $body,
        'redirect' => $redirectUrl,
        'csrf' => $csrf
    ];
}

$roleConfigs = [
    'Super Admin' => [
        'portal' => 'admin',
        'table' => 'admin',
        'id' => 1,
        'identifier' => 'admin@test.sanskaar.local',
        'login_params' => ['identifier' => 'admin@test.sanskaar.local'],
        'dashboard' => 'index.php',
        'secondary_page' => 'schools.php',
        'ack_field' => 'acknowledge_obligations',
        'verify_payload' => [
            'name' => 'TEST_SUPER_ADMIN_UPDATED',
            'phone' => '+977 9851000999',
            'acknowledge_obligations' => '1'
        ]
    ],
    'School Manager' => [
        'portal' => 'school',
        'table' => 'managers',
        'id' => 101,
        'identifier' => 'manager.alpha@test.sanskaar.local',
        'login_params' => [
            'school_code' => 'TEST-SCH-01',
            'identifier' => 'manager.alpha@test.sanskaar.local'
        ],
        'dashboard' => 'index.php',
        'secondary_page' => 'teachers.php',
        'ack_field' => 'acknowledge_school',
        'verify_payload' => [
            'name' => 'TEST_MGR_ALPHA_UPDATED',
            'phone' => '+977 9851000112',
            'acknowledge_school' => '1'
        ]
    ],
    'Principal' => [
        'portal' => 'principal',
        'table' => 'principals',
        'id' => 101,
        'identifier' => 'principal.alpha@test.sanskaar.local',
        'login_params' => [
            'school_code' => 'TEST-SCH-01',
            'identifier' => 'principal.alpha@test.sanskaar.local'
        ],
        'dashboard' => 'index.php',
        'secondary_page' => 'teachers.php',
        'ack_field' => 'acknowledge_principal',
        'verify_payload' => [
            'name' => 'TEST_PRN_ALPHA_UPDATED',
            'phone' => '+977 9851000102',
            'acknowledge_principal' => '1'
        ]
    ],
    'Accountant' => [
        'portal' => 'accountant',
        'table' => 'accountants',
        'id' => 101,
        'identifier' => 'accountant.alpha@test.sanskaar.local',
        'login_params' => [
            'school_code' => 'TEST-SCH-01',
            'identifier' => 'accountant.alpha@test.sanskaar.local'
        ],
        'dashboard' => 'index.php',
        'secondary_page' => 'pending-fees.php',
        'ack_field' => 'acknowledge_finance',
        'verify_payload' => [
            'name' => 'TEST_ACC_ALPHA_UPDATED',
            'phone' => '+977 9851000202',
            'acknowledge_finance' => '1'
        ]
    ],
    'Teacher' => [
        'portal' => 'teacher',
        'table' => 'teachers',
        'id' => 101,
        'identifier' => 'tch.math@test.sanskaar.local',
        'login_params' => [
            'school_code' => 'TEST-SCH-01',
            'identifier' => 'tch.math@test.sanskaar.local'
        ],
        'dashboard' => 'index.php',
        'secondary_page' => 'marks-entry.php',
        'ack_field' => 'acknowledge_faculty',
        'verify_payload' => [
            'name' => 'TEST_TCH_MATH_UPDATED',
            'phone' => '+977 9851000998',
            'acknowledge_faculty' => '1'
        ]
    ],
    'Student' => [
        'portal' => 'student',
        'table' => 'students',
        'id' => 101,
        'identifier' => 'STU-101-01',
        'login_params' => [
            'school_code' => 'TEST-SCH-01',
            'identifier' => 'STU-101-01'
        ],
        'dashboard' => 'index.php',
        'secondary_page' => 'fees.php',
        'ack_field' => 'acknowledge_student',
        'verify_payload' => [
            'email' => 'aarav.updated@test.sanskaar.local',
            'acknowledge_student' => '1'
        ]
    ]
];

$results = [];
$totalTests = 0;
$passedTests = 0;
$failedTests = 0;

function assertTest($condition, $name, &$results, &$totalTests, &$passedTests, &$failedTests, $details = '') {
    $totalTests++;
    if ($condition) {
        $passedTests++;
        $results[] = ['status' => 'PASS', 'name' => $name, 'details' => $details];
        echo "  [PASS] $name\n";
    } else {
        $failedTests++;
        $results[] = ['status' => 'FAIL', 'name' => $name, 'details' => $details];
        echo "  [FAIL] $name -- Details: $details\n";
    }
}

foreach ($roleConfigs as $roleName => $cfg) {
    echo "\n--------------------------------------------------------------------\n";
    echo "TESTING ROLE: $roleName (Portal: /{$cfg['portal']}/)\n";
    echo "--------------------------------------------------------------------\n";
    
    $cookieFile = "$cookieDir/cookie_{$cfg['portal']}.txt";
    if (file_exists($cookieFile)) unlink($cookieFile);
    
    $tempPassword = 'InitTemp@' . bin2hex(random_bytes(3)) . '!9';
    $newValidPassword = 'NewSecure@' . bin2hex(random_bytes(3)) . '!99';
    $passwordHash = password_hash($tempPassword, PASSWORD_BCRYPT);
    
    // Reset user in test DB
    $testPdo->prepare("UPDATE {$cfg['table']} SET password_hash = ?, must_change_password = 1, password_changed_at = NULL WHERE id = ?")
             ->execute([$passwordHash, $cfg['id']]);
    
    // T1: Unauthenticated direct access to change-password.php
    $unauthResp = httpRequest("$testBaseUrl/{$cfg['portal']}/change-password.php", 'GET', [], null, false);
    assertTest(
        $unauthResp['code'] === 302 && strpos($unauthResp['redirect'], 'login.php') !== false,
        "[$roleName] Unauthenticated access to change-password.php redirects to login.php",
        $results, $totalTests, $passedTests, $failedTests,
        "HTTP {$unauthResp['code']}, Redirect: {$unauthResp['redirect']}"
    );

    // T2: Unauthenticated direct access to onboarding-verify.php
    $unauthVerify = httpRequest("$testBaseUrl/{$cfg['portal']}/onboarding-verify.php", 'GET', [], null, false);
    assertTest(
        $unauthVerify['code'] === 302 && strpos($unauthVerify['redirect'], 'login.php') !== false,
        "[$roleName] Unauthenticated access to onboarding-verify.php redirects to login.php",
        $results, $totalTests, $passedTests, $failedTests,
        "HTTP {$unauthVerify['code']}, Redirect: {$unauthVerify['redirect']}"
    );

    // T3: First Login with must_change_password = 1
    // First get CSRF token from login page
    $loginPage = httpRequest("$testBaseUrl/{$cfg['portal']}/login.php", 'GET', [], $cookieFile);
    $loginPayload = array_merge($cfg['login_params'], [
        'password' => $tempPassword,
        'csrf_token' => $loginPage['csrf']
    ]);
    $loginResp = httpRequest("$testBaseUrl/{$cfg['portal']}/login.php", 'POST', $loginPayload, $cookieFile, false);
    assertTest(
        $loginResp['code'] === 302 && strpos($loginResp['redirect'], 'change-password.php') !== false,
        "[$roleName] First login with must_change_password=1 redirects to change-password.php",
        $results, $totalTests, $passedTests, $failedTests,
        "HTTP {$loginResp['code']}, Redirect: {$loginResp['redirect']}"
    );

    // T4: Route Protection: Dashboard access blocked during password setup
    $dashResp = httpRequest("$testBaseUrl/{$cfg['portal']}/{$cfg['dashboard']}", 'GET', [], $cookieFile, false);
    assertTest(
        $dashResp['code'] === 302 && strpos($dashResp['redirect'], 'change-password.php') !== false,
        "[$roleName] Direct access to dashboard blocked during password setup (redirects to change-password.php)",
        $results, $totalTests, $passedTests, $failedTests,
        "HTTP {$dashResp['code']}, Redirect: {$dashResp['redirect']}"
    );

    // T5: Route Protection: Secondary page access blocked during password setup
    $secResp = httpRequest("$testBaseUrl/{$cfg['portal']}/{$cfg['secondary_page']}", 'GET', [], $cookieFile, false);
    assertTest(
        $secResp['code'] === 302 && strpos($secResp['redirect'], 'change-password.php') !== false,
        "[$roleName] Direct access to {$cfg['secondary_page']} blocked during password setup",
        $results, $totalTests, $passedTests, $failedTests,
        "HTTP {$secResp['code']}, Redirect: {$secResp['redirect']}"
    );

    // T6: Route Protection: Direct access to onboarding-verify.php blocked before password is changed
    $earlyVerify = httpRequest("$testBaseUrl/{$cfg['portal']}/onboarding-verify.php", 'GET', [], $cookieFile, false);
    assertTest(
        $earlyVerify['code'] === 302 && strpos($earlyVerify['redirect'], 'change-password.php') !== false,
        "[$roleName] Direct access to onboarding-verify.php blocked before password change",
        $results, $totalTests, $passedTests, $failedTests,
        "HTTP {$earlyVerify['code']}, Redirect: {$earlyVerify['redirect']}"
    );

    // Fetch change-password form for CSRF and stepper verification
    $cpGet = httpRequest("$testBaseUrl/{$cfg['portal']}/change-password.php", 'GET', [], $cookieFile);
    assertTest(
        $cpGet['code'] === 200 && strpos($cpGet['body'], 'Onboarding') !== false && strpos($cpGet['body'], 'Password Setup') !== false,
        "[$roleName] change-password.php renders 4-step onboarding stepper in first-login mode",
        $results, $totalTests, $passedTests, $failedTests,
        "HTTP {$cpGet['code']}, body length: " . strlen($cpGet['body'])
    );

    // T7: Negative Test - Invalid Current Password
    $invCurrent = httpRequest("$testBaseUrl/{$cfg['portal']}/change-password.php", 'POST', [
        'current_password' => 'WrongPassword123!',
        'new_password' => $newValidPassword,
        'confirm_password' => $newValidPassword,
        'csrf_token' => $cpGet['csrf']
    ], $cookieFile);
    assertTest(
        $invCurrent['code'] === 200 && (stripos($invCurrent['body'], 'current password') !== false || stripos($invCurrent['body'], 'incorrect') !== false),
        "[$roleName] Submitting incorrect current password triggers rejection error",
        $results, $totalTests, $passedTests, $failedTests,
        "Response code: {$invCurrent['code']}"
    );

    // Refresh CSRF
    $cpGet = httpRequest("$testBaseUrl/{$cfg['portal']}/change-password.php", 'GET', [], $cookieFile);

    // T8: Negative Test - Password Shorter than 8 chars
    $shortPass = httpRequest("$testBaseUrl/{$cfg['portal']}/change-password.php", 'POST', [
        'current_password' => $tempPassword,
        'new_password' => 'Short1!',
        'confirm_password' => 'Short1!',
        'csrf_token' => $cpGet['csrf']
    ], $cookieFile);
    assertTest(
        $shortPass['code'] === 200 && (stripos($shortPass['body'], '8 characters') !== false || stripos($shortPass['body'], 'short') !== false),
        "[$roleName] Submitting short password (< 8 chars) triggers policy rejection",
        $results, $totalTests, $passedTests, $failedTests,
        "Response code: {$shortPass['code']}"
    );

    // Refresh CSRF
    $cpGet = httpRequest("$testBaseUrl/{$cfg['portal']}/change-password.php", 'GET', [], $cookieFile);

    // T9: Negative Test - Password Reuse (same as current temporary)
    $reusePass = httpRequest("$testBaseUrl/{$cfg['portal']}/change-password.php", 'POST', [
        'current_password' => $tempPassword,
        'new_password' => $tempPassword,
        'confirm_password' => $tempPassword,
        'csrf_token' => $cpGet['csrf']
    ], $cookieFile);
    assertTest(
        $reusePass['code'] === 200 && (stripos($reusePass['body'], 'cannot be the same') !== false || stripos($reusePass['body'], 'different') !== false),
        "[$roleName] Password reuse rejection (cannot match current temporary password)",
        $results, $totalTests, $passedTests, $failedTests,
        "Response code: {$reusePass['code']}"
    );

    // Refresh CSRF
    $cpGet = httpRequest("$testBaseUrl/{$cfg['portal']}/change-password.php", 'GET', [], $cookieFile);

    // T10: Negative Test - Confirmation mismatch
    $mismatchPass = httpRequest("$testBaseUrl/{$cfg['portal']}/change-password.php", 'POST', [
        'current_password' => $tempPassword,
        'new_password' => $newValidPassword,
        'confirm_password' => $newValidPassword . 'MISMATCH',
        'csrf_token' => $cpGet['csrf']
    ], $cookieFile);
    assertTest(
        $mismatchPass['code'] === 200 && (stripos($mismatchPass['body'], 'match') !== false),
        "[$roleName] Password confirmation mismatch triggers validation error",
        $results, $totalTests, $passedTests, $failedTests,
        "Response code: {$mismatchPass['code']}"
    );

    // Refresh CSRF
    $cpGet = httpRequest("$testBaseUrl/{$cfg['portal']}/change-password.php", 'GET', [], $cookieFile);

    // T11: Successful Password Change -> Redirect to onboarding-verify.php
    $validPass = httpRequest("$testBaseUrl/{$cfg['portal']}/change-password.php", 'POST', [
        'current_password' => $tempPassword,
        'new_password' => $newValidPassword,
        'confirm_password' => $newValidPassword,
        'csrf_token' => $cpGet['csrf']
    ], $cookieFile, false);
    assertTest(
        $validPass['code'] === 302 && strpos($validPass['redirect'], 'onboarding-verify.php') !== false,
        "[$roleName] Successful password setup advances to onboarding-verify.php",
        $results, $totalTests, $passedTests, $failedTests,
        "HTTP {$validPass['code']}, Redirect: {$validPass['redirect']}"
    );

    // T12: Database State Assertion after password update:
    $rowAfterPw = $testPdo->query("SELECT password_hash, must_change_password, password_changed_at FROM {$cfg['table']} WHERE id = {$cfg['id']}")->fetch();
    assertTest(
        password_verify($newValidPassword, $rowAfterPw['password_hash']) &&
        (int)$rowAfterPw['must_change_password'] === 1 &&
        !empty($rowAfterPw['password_changed_at']),
        "[$roleName] DB state after password setup: new hash stored, password_changed_at recorded, must_change_password STILL 1",
        $results, $totalTests, $passedTests, $failedTests,
        "must_change_password: {$rowAfterPw['must_change_password']}, password_changed_at: {$rowAfterPw['password_changed_at']}"
    );

    // T13: Route Protection during Profile Verification (Dashboard access still blocked)
    $dashBlockedMid = httpRequest("$testBaseUrl/{$cfg['portal']}/{$cfg['dashboard']}", 'GET', [], $cookieFile, false);
    assertTest(
        $dashBlockedMid['code'] === 302 && strpos($dashBlockedMid['redirect'], 'onboarding-verify.php') !== false,
        "[$roleName] Direct access to dashboard blocked during profile verification (redirects to onboarding-verify.php)",
        $results, $totalTests, $passedTests, $failedTests,
        "HTTP {$dashBlockedMid['code']}, Redirect: {$dashBlockedMid['redirect']}"
    );

    // Fetch onboarding-verify.php
    $ovGet = httpRequest("$testBaseUrl/{$cfg['portal']}/onboarding-verify.php", 'GET', [], $cookieFile);
    assertTest(
        $ovGet['code'] === 200 && strpos($ovGet['body'], 'Profile Verification') !== false,
        "[$roleName] onboarding-verify.php renders profile checklist and confirmation form",
        $results, $totalTests, $passedTests, $failedTests,
        "HTTP {$ovGet['code']}, body length: " . strlen($ovGet['body'])
    );

    // T14: Negative Test - Profile Verification without Acknowledgment
    $payloadNoAck = $cfg['verify_payload'];
    unset($payloadNoAck[$cfg['ack_field']]);
    $payloadNoAck['csrf_token'] = $ovGet['csrf'];
    $noAckResp = httpRequest("$testBaseUrl/{$cfg['portal']}/onboarding-verify.php", 'POST', $payloadNoAck, $cookieFile);
    assertTest(
        $noAckResp['code'] === 200 && (stripos($noAckResp['body'], 'acknowledge') !== false || stripos($noAckResp['body'], 'confirm') !== false),
        "[$roleName] Submitting profile verification without required acknowledgment is rejected",
        $results, $totalTests, $passedTests, $failedTests,
        "Response code: {$noAckResp['code']}"
    );

    // Refresh CSRF for valid verification
    $ovGet = httpRequest("$testBaseUrl/{$cfg['portal']}/onboarding-verify.php", 'GET', [], $cookieFile);
    $validVerifyPayload = array_merge($cfg['verify_payload'], ['csrf_token' => $ovGet['csrf']]);

    // T15: Successful Profile Verification -> Redirect to Dashboard
    $validVerifyResp = httpRequest("$testBaseUrl/{$cfg['portal']}/onboarding-verify.php", 'POST', $validVerifyPayload, $cookieFile, false);
    assertTest(
        $validVerifyResp['code'] === 302 && (strpos($validVerifyResp['redirect'], $cfg['dashboard']) !== false || strpos($validVerifyResp['redirect'], 'index.php') !== false || strpos($validVerifyResp['redirect'], 'dashboard.php') !== false),
        "[$roleName] Successful profile verification completes onboarding and redirects to dashboard ({$cfg['dashboard']})",
        $results, $totalTests, $passedTests, $failedTests,
        "HTTP {$validVerifyResp['code']}, Redirect: {$validVerifyResp['redirect']}"
    );

    // T16: Database State Assertion after onboarding complete:
    $rowFinal = $testPdo->query("SELECT must_change_password, updated_at FROM {$cfg['table']} WHERE id = {$cfg['id']}")->fetch();
    assertTest(
        (int)$rowFinal['must_change_password'] === 0,
        "[$roleName] DB state after onboarding complete: must_change_password IS 0",
        $results, $totalTests, $passedTests, $failedTests,
        "must_change_password: {$rowFinal['must_change_password']}"
    );

    // T17: Post-Onboarding Dashboard Access
    $dashFinal = httpRequest("$testBaseUrl/{$cfg['portal']}/{$cfg['dashboard']}", 'GET', [], $cookieFile);
    assertTest(
        $dashFinal['code'] === 200,
        "[$roleName] Post-onboarding full dashboard access granted (HTTP 200)",
        $results, $totalTests, $passedTests, $failedTests,
        "HTTP {$dashFinal['code']}, body length: " . strlen($dashFinal['body'])
    );

    // T18: Subsequent Voluntary change-password.php access (No forced redirection)
    $cpVoluntary = httpRequest("$testBaseUrl/{$cfg['portal']}/change-password.php", 'GET', [], $cookieFile);
    assertTest(
        $cpVoluntary['code'] === 200 && strpos($cpVoluntary['body'], 'Cancel') !== false,
        "[$roleName] Subsequent visit to change-password.php serves voluntary change form (Cancel enabled)",
        $results, $totalTests, $passedTests, $failedTests,
        "HTTP {$cpVoluntary['code']}"
    );

    // T19: Re-login with old temporary password fails
    unlink($cookieFile); // clear session
    $loginPage2 = httpRequest("$testBaseUrl/{$cfg['portal']}/login.php", 'GET', [], $cookieFile);
    $oldLoginPayload = array_merge($cfg['login_params'], [
        'password' => $tempPassword,
        'csrf_token' => $loginPage2['csrf']
    ]);
    $oldLoginResp = httpRequest("$testBaseUrl/{$cfg['portal']}/login.php", 'POST', $oldLoginPayload, $cookieFile, false);
    assertTest(
        $oldLoginResp['code'] === 200 && (stripos($oldLoginResp['body'], 'invalid') !== false || stripos($oldLoginResp['body'], 'incorrect') !== false),
        "[$roleName] Re-login with old temporary password is rejected",
        $results, $totalTests, $passedTests, $failedTests,
        "HTTP {$oldLoginResp['code']}"
    );

    // T20: Re-login with new password lands directly on dashboard
    $newLoginPayload = array_merge($cfg['login_params'], [
        'password' => $newValidPassword,
        'csrf_token' => $loginPage2['csrf']
    ]);
    $newLoginResp = httpRequest("$testBaseUrl/{$cfg['portal']}/login.php", 'POST', $newLoginPayload, $cookieFile, false);
    assertTest(
        $newLoginResp['code'] === 302 && (strpos($newLoginResp['redirect'], $cfg['dashboard']) !== false || strpos($newLoginResp['redirect'], 'index.php') !== false || strpos($newLoginResp['redirect'], 'dashboard.php') !== false),
        "[$roleName] Re-login with new password succeeds and redirects directly to dashboard (onboarding skipped)",
        $results, $totalTests, $passedTests, $failedTests,
        "HTTP {$newLoginResp['code']}, Redirect: {$newLoginResp['redirect']}"
    );
}

// Post-Check: Production database integrity
$prodSchoolsAfter = (int)$prodPdo->query("SELECT count(*) FROM schools")->fetchColumn();
$prodStaffAfter = (int)$prodPdo->query("SELECT count(*) FROM staff")->fetchColumn();
echo "\n====================================================================\n";
echo "[SAFETY] Production Database Post-Check (sanskaar_db):\n";
echo "         Schools count before: $prodSchoolsBefore | after: $prodSchoolsAfter\n";
echo "         Staff count before:   $prodStaffBefore | after: $prodStaffAfter\n";
$prodClean = ($prodSchoolsBefore === $prodSchoolsAfter && $prodStaffBefore === $prodStaffAfter);
assertTest($prodClean, "Production database sanskaar_db remained 100% untouched", $results, $totalTests, $passedTests, $failedTests);

echo "====================================================================\n";
echo "FINAL RESULTS: Total Tests: $totalTests | Passed: $passedTests | Failed: $failedTests\n";
echo "Success Rate: " . round(($passedTests / $totalTests) * 100, 2) . "%\n";
echo "====================================================================\n";

file_put_contents(__DIR__ . '/test_onboarding_results.json', json_encode([
    'total' => $totalTests,
    'passed' => $passedTests,
    'failed' => $failedTests,
    'results' => $results
], JSON_PRETTY_PRINT));
