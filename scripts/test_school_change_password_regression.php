<?php
/**
 * scripts/test_school_change_password_regression.php
 * Comprehensive Regression Suite for School Manager Change Password Fix
 */

require_once __DIR__ . '/../config/database.php';

echo "=== SANSKAAR ERP: SCHOOL MANAGER CHANGE PASSWORD REGRESSION TEST ===\n\n";

$passCount = 0;
$failCount = 0;

function assertTest(string $desc, bool $condition, string $details = ''): void {
    global $passCount, $failCount;
    if ($condition) {
        $passCount++;
        echo " [PASS] $desc\n";
    } else {
        $failCount++;
        echo " [FAIL] $desc" . ($details ? " - $details" : "") . "\n";
    }
}

// -------------------------------------------------------------
// TEST 1: Unauthenticated access to school/change-password.php
// Expected: Redirects to login.php (HTTP 302, Location contains login.php)
// -------------------------------------------------------------
$ch = curl_init('http://localhost/school/change-password.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
$resp = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
curl_close($ch);

assertTest(
    "Test 1: Unauthenticated access redirects to login.php",
    $httpCode === 302 && strpos($redirectUrl, 'login.php') !== false,
    "HTTP Code: $httpCode, Redirect: $redirectUrl"
);

// -------------------------------------------------------------
// SETUP TEST USER: manager_test@kvss.edu.np
// Ensure test school and test staff member exist
// -------------------------------------------------------------
$testEmail = 'manager_test@kvss.edu.np';
$schoolCode = 'KVSS-27014';
$initialPass = 'TestPass2083!';
$initialHash = password_hash($initialPass, PASSWORD_DEFAULT);

// Clean up any previous test staff member
$pdo->prepare("DELETE FROM staff_members WHERE email = ?")->execute([$testEmail]);

// Insert test School Manager with must_change_password = 1
$insStmt = $pdo->prepare("
    INSERT INTO staff_members (school_id, staff_code, name, email, phone, role, password_hash, must_change_password, status)
    VALUES (1, 'MGR-TEST-001', 'Test Manager', ?, '9800000099', 'School_Manager', ?, 1, 'Active')
");
$insStmt->execute([$testEmail, $initialHash]);
$testStaffId = (int)$pdo->lastInsertId();

$cookieFile = tempnam(sys_get_temp_dir(), 'sanskaar_test_mgr_');

// -------------------------------------------------------------
// STEP: Login as Test School Manager (must_change_password = 1)
// -------------------------------------------------------------
// 1. Fetch CSRF token from login page
$ch = curl_init('http://localhost/school/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$loginPageHtml = curl_exec($ch);
curl_close($ch);

preg_match('/name="csrf_token"\s+value="([a-f0-9]+)"/i', $loginPageHtml, $m);
$loginCsrf = $m[1] ?? '';

// 2. Submit credentials
$ch = curl_init('http://localhost/school/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'csrf_token' => $loginCsrf,
    'school_code' => $schoolCode,
    'identifier' => $testEmail,
    'password' => $initialPass
]));
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
$loginResp = curl_exec($ch);
$loginCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$loginRedirect = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
curl_close($ch);

assertTest(
    "Setup Login: Authenticates and redirects to change-password.php",
    $loginCode === 302 && strpos($loginRedirect, 'change-password.php') !== false,
    "Code: $loginCode, Redirect: $loginRedirect"
);

// -------------------------------------------------------------
// TEST 2: Authenticated School Manager with must_change_password = 1 loads change-password.php
// Expected: HTTP 200 OK, no self-redirect loop, displays change password form
// -------------------------------------------------------------
$ch = curl_init('http://localhost/school/change-password.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
$pwdPageResp = curl_exec($ch);
$pwdCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$hasForm = strpos($pwdPageResp, 'name="current_password"') !== false;
$hasCsrf = preg_match('/name="csrf_token"\s+value="([a-f0-9]+)"/i', $pwdPageResp, $mCsrf);
$pageCsrf = $mCsrf[1] ?? '';

assertTest(
    "Test 2: Authenticated user loads change-password.php (HTTP 200, valid form)",
    $pwdCode === 200 && $hasForm && !empty($pageCsrf),
    "HTTP Code: $pwdCode, HasForm: " . ($hasForm ? 'Yes' : 'No') . ", HasCSRF: " . (!empty($pageCsrf) ? 'Yes' : 'No')
);

// -------------------------------------------------------------
// TEST 2b: Verify dashboard access is redirected to change-password.php
// -------------------------------------------------------------
$ch = curl_init('http://localhost/school/index.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
$dashResp = curl_exec($ch);
$dashCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$dashRedirect = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
curl_close($ch);

assertTest(
    "Test 2b: Accessing dashboard with must_change_password=1 redirects back to change-password.php",
    $dashCode === 302 && strpos($dashRedirect, 'change-password.php') !== false,
    "HTTP Code: $dashCode, Redirect: $dashRedirect"
);

// -------------------------------------------------------------
// TEST 3: Incorrect current password is rejected
// Expected: Returns error message, must_change_password remains 1
// -------------------------------------------------------------
$ch = curl_init('http://localhost/school/change-password.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'csrf_token' => $pageCsrf,
    'current_password' => 'WrongPassword123!',
    'new_password' => 'BrandNewPass2083!',
    'confirm_password' => 'BrandNewPass2083!'
]));
$badCurrentResp = curl_exec($ch);
curl_close($ch);

$badCurrentRejected = strpos($badCurrentResp, 'current password you entered is incorrect') !== false;

// Verify DB must_change_password
$dbCheck = $pdo->query("SELECT must_change_password FROM staff_members WHERE id = $testStaffId")->fetchColumn();

assertTest(
    "Test 3: Incorrect current password rejected (error displayed, must_change_password remains 1)",
    $badCurrentRejected && (int)$dbCheck === 1,
    "Rejected: " . ($badCurrentRejected ? 'Yes' : 'No') . ", DB Flag: $dbCheck"
);

// -------------------------------------------------------------
// TEST 4: Password confirmation mismatch is rejected
// Expected: Returns error message, must_change_password remains 1
// -------------------------------------------------------------
$ch = curl_init('http://localhost/school/change-password.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'csrf_token' => $pageCsrf,
    'current_password' => $initialPass,
    'new_password' => 'BrandNewPass2083!',
    'confirm_password' => 'DifferentPass2083!'
]));
$mismatchResp = curl_exec($ch);
curl_close($ch);

$mismatchRejected = strpos($mismatchResp, 'do not match') !== false;

assertTest(
    "Test 4: Password confirmation mismatch rejected",
    $mismatchRejected,
    "Mismatch message found: " . ($mismatchRejected ? 'Yes' : 'No')
);

// -------------------------------------------------------------
// TEST 5: CSRF token validation rejects invalid submissions
// Expected: Rejects with CSRF error
// -------------------------------------------------------------
$ch = curl_init('http://localhost/school/change-password.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'csrf_token' => 'invalid_csrf_token_value_12345',
    'current_password' => $initialPass,
    'new_password' => 'BrandNewPass2083!',
    'confirm_password' => 'BrandNewPass2083!'
]));
$csrfBadResp = curl_exec($ch);
curl_close($ch);

$csrfRejected = strpos($csrfBadResp, 'Security validation failed') !== false;

assertTest(
    "Test 5: Invalid CSRF token rejected",
    $csrfRejected,
    "CSRF error found: " . ($csrfRejected ? 'Yes' : 'No')
);

// -------------------------------------------------------------
// TEST 6: Valid password update succeeds
// Expected: Redirects to index.php (HTTP 302), must_change_password = 0 in DB
// -------------------------------------------------------------
$newPass = 'BrandNewManagerPass2083!';

$ch = curl_init('http://localhost/school/change-password.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'csrf_token' => $pageCsrf,
    'current_password' => $initialPass,
    'new_password' => $newPass,
    'confirm_password' => $newPass
]));
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
$validUpdateResp = curl_exec($ch);
$updateCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$updateRedirect = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
curl_close($ch);

$st = $pdo->prepare("SELECT password_hash, must_change_password FROM staff_members WHERE id = ?");
$st->execute([$testStaffId]);
$updatedUser = $st->fetch(PDO::FETCH_ASSOC);

$hashMatchesNew = password_verify($newPass, $updatedUser['password_hash']);
$mustChangeZero = (int)$updatedUser['must_change_password'] === 0;

assertTest(
    "Test 6: Valid password update succeeds (Redirects to index.php, must_change_password=0, hash updated)",
    $updateCode === 302 && strpos($updateRedirect, 'index.php') !== false && $hashMatchesNew && $mustChangeZero,
    "HTTP: $updateCode, Redirect: $updateRedirect, HashVerified: " . ($hashMatchesNew ? 'Yes' : 'No') . ", Flag: " . $updatedUser['must_change_password']
);

// -------------------------------------------------------------
// TEST 7: Old password cannot be used after update
// -------------------------------------------------------------
$cookieFileOld = tempnam(sys_get_temp_dir(), 'test_old_pass_');

// Fetch new CSRF
$ch = curl_init('http://localhost/school/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFileOld);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFileOld);
$html = curl_exec($ch);
curl_close($ch);
preg_match('/name="csrf_token"\s+value="([a-f0-9]+)"/i', $html, $m);
$cToken = $m[1] ?? '';

// Try login with old password
$ch = curl_init('http://localhost/school/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFileOld);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFileOld);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'csrf_token' => $cToken,
    'school_code' => $schoolCode,
    'identifier' => $testEmail,
    'password' => $initialPass // Old password
]));
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
$oldLoginResp = curl_exec($ch);
$oldLoginCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
@unlink($cookieFileOld);

assertTest(
    "Test 7: Old password cannot be used after update (Login rejected, HTTP 200 with error)",
    $oldLoginCode === 200 && strpos($oldLoginResp, 'Location:') === false,
    "Code: $oldLoginCode"
);

// -------------------------------------------------------------
// TEST 8: New password can be used to log in and lands on dashboard (index.php)
// -------------------------------------------------------------
$cookieFileNew = tempnam(sys_get_temp_dir(), 'test_new_pass_');

// Fetch new CSRF
$ch = curl_init('http://localhost/school/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFileNew);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFileNew);
$html = curl_exec($ch);
curl_close($ch);
preg_match('/name="csrf_token"\s+value="([a-f0-9]+)"/i', $html, $m);
$cToken = $m[1] ?? '';

// Login with new password
$ch = curl_init('http://localhost/school/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFileNew);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFileNew);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'csrf_token' => $cToken,
    'school_code' => $schoolCode,
    'identifier' => $testEmail,
    'password' => $newPass
]));
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
$newLoginResp = curl_exec($ch);
$newLoginCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$newLoginRedirect = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
curl_close($ch);

// Follow redirect to index.php to confirm HTTP 200
$ch = curl_init('http://localhost/school/index.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFileNew);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFileNew);
$dashHtml = curl_exec($ch);
$dashStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

assertTest(
    "Test 8: New password logs in successfully and lands on Dashboard",
    $newLoginCode === 302 && strpos($newLoginRedirect, 'index.php') !== false && $dashStatus === 200,
    "Login Code: $newLoginCode, Redirect: $newLoginRedirect, Dash Status: $dashStatus"
);

@unlink($cookieFileNew);
@unlink($cookieFile);

// Cleanup test user
$pdo->prepare("DELETE FROM staff_members WHERE id = ?")->execute([$testStaffId]);

// -------------------------------------------------------------
// TEST 9: Verify other 5 portals' change-password.php files exist,
// require authentication, and redirect unauthenticated access
// -------------------------------------------------------------
$portals = [
    'admin' => 'http://localhost/admin/change-password.php',
    'principal' => 'http://localhost/principal/change-password.php',
    'accountant' => 'http://localhost/accountant/change-password.php',
    'teacher' => 'http://localhost/teacher/change-password.php',
    'student' => 'http://localhost/student/change-password.php'
];

foreach ($portals as $portalName => $portalUrl) {
    $ch = curl_init($portalUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $red = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);

    $isSecureRedirect = ($code === 302 && strpos($red, 'login.php') !== false);
    assertTest(
        "Test 9 ($portalName): change-password.php protects unauthenticated access (Redirects to login.php)",
        $isSecureRedirect,
        "HTTP Code: $code, Redirect: $red"
    );
}

echo "\n-------------------------------------------------------------\n";
echo "SUMMARY: Total Tests: " . ($passCount + $failCount) . " | Passed: $passCount | Failed: $failCount\n";
echo "-------------------------------------------------------------\n";

exit($failCount === 0 ? 0 : 1);
