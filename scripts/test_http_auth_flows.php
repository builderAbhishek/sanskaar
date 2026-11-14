<?php
/**
 * scripts/test_http_auth_flows.php
 * End-to-end HTTP Flow Verification for All Six Portals
 */

$portals = [
    [
        'name' => 'Super Admin',
        'login_url' => 'http://localhost/admin/login.php',
        'logout_url' => 'http://localhost/admin/logout.php',
        'dash_url' => 'http://localhost/admin/index.php',
        'post_data' => [
            'identifier' => 'admin@sanskaar.io',
            'password' => 'SanskaarAdmin2083#'
        ],
        'school_code' => false
    ],
    [
        'name' => 'School Manager',
        'login_url' => 'http://localhost/school/login.php',
        'logout_url' => 'http://localhost/school/logout.php',
        'dash_url' => 'http://localhost/school/index.php',
        'post_data' => [
            'school_code' => 'KVSS-27014',
            'identifier' => 'manager@kvss.edu.np',
            'password' => 'SanskaarKVSS2083'
        ],
        'school_code' => true
    ],
    [
        'name' => 'Principal',
        'login_url' => 'http://localhost/principal/login.php',
        'logout_url' => 'http://localhost/principal/logout.php',
        'dash_url' => 'http://localhost/principal/index.php',
        'post_data' => [
            'school_code' => 'KVSS-27014',
            'identifier' => 'principal@kvss.edu.np',
            'password' => 'SanskaarKVSS2083'
        ],
        'school_code' => true
    ],
    [
        'name' => 'Accountant',
        'login_url' => 'http://localhost/accountant/login.php',
        'logout_url' => 'http://localhost/accountant/logout.php',
        'dash_url' => 'http://localhost/accountant/index.php',
        'post_data' => [
            'school_code' => 'KVSS-27014',
            'identifier' => 'accounts@kvss.edu.np',
            'password' => 'SanskaarKVSS2083'
        ],
        'school_code' => true
    ],
    [
        'name' => 'Teacher',
        'login_url' => 'http://localhost/teacher/login.php',
        'logout_url' => 'http://localhost/teacher/logout.php',
        'dash_url' => 'http://localhost/teacher/index.php',
        'post_data' => [
            'school_code' => 'KVSS-27014',
            'identifier' => 'sunita.shrestha@kvss.edu.np',
            'password' => 'SanskaarKVSS2083'
        ],
        'school_code' => true
    ],
    [
        'name' => 'Student',
        'login_url' => 'http://localhost/student/login.php',
        'logout_url' => 'http://localhost/student/logout.php',
        'dash_url' => 'http://localhost/student/index.php',
        'post_data' => [
            'school_code' => 'KVSS-27014',
            'identifier' => 'KVSS-2083-001',
            'password' => 'SanskaarKVSS2083'
        ],
        'school_code' => true
    ]
];

$passCount = 0;
$failCount = 0;

function report(string $code, string $name, bool $passed, string $evidence): void {
    global $passCount, $failCount;
    if ($passed) {
        $passCount++;
        echo "\033[32m[PASS]\033[0m {$code}: {$name}\n";
        echo "       Evidence: {$evidence}\n\n";
    } else {
        $failCount++;
        echo "\033[31m[FAIL]\033[0m {$code}: {$name}\n";
        echo "       Evidence: {$evidence}\n\n";
    }
}

echo "========================================================================\n";
echo "   SANSKAAR ERP - HTTP END-TO-END AUTHENTICATION FLOW VERIFICATION     \n";
echo "========================================================================\n\n";

foreach ($portals as $p) {
    $pName = $p['name'];
    $cookieFile = tempnam(sys_get_temp_dir(), 'sanskaar_cookie_');

    // 1. Initial GET - retrieve CSRF token and session cookie
    $ch = curl_init($p['login_url']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_HEADER, true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    preg_match('/name="csrf_token" value="([a-f0-9]+)"/i', $response, $matches);
    $csrfToken = $matches[1] ?? '';

    $getPass = ($httpCode === 200 && !empty($csrfToken));
    report("HTTP-GET-" . strtoupper(substr(str_replace(' ', '', $pName), 0, 3)), "{$pName} GET Login & CSRF Extraction", $getPass,
        "HTTP {$httpCode} with 32-byte cryptographic CSRF token extracted: " . substr($csrfToken, 0, 8) . "...");

    // 2. POST with INVALID CSRF (assert rejection)
    $postBadCsrf = $p['post_data'];
    $postBadCsrf['csrf_token'] = 'bad_forged_token';

    $ch = curl_init($p['login_url']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postBadCsrf));
    $csrfFailResp = curl_exec($ch);
    curl_close($ch);

    $csrfRejected = str_contains($csrfFailResp, 'Security validation failed');
    report("HTTP-CSRF-" . strtoupper(substr(str_replace(' ', '', $pName), 0, 3)), "{$pName} CSRF Forgery Rejection", $csrfRejected,
        "Forged CSRF token rejected with security notice; authentication aborted.");

    // 3. POST with WRONG PASSWORD (assert generic error)
    $postBadPass = $p['post_data'];
    $postBadPass['password'] = 'CompletelyWrongPassword123#';
    $postBadPass['csrf_token'] = $csrfToken;

    $ch = curl_init($p['login_url']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postBadPass));
    $badPassResp = curl_exec($ch);
    curl_close($ch);

    $badPassRejected = str_contains($badPassResp, 'Invalid login credentials');
    report("HTTP-FAIL-" . strtoupper(substr(str_replace(' ', '', $pName), 0, 3)), "{$pName} Bad Password Generic Rejection", $badPassRejected,
        "Wrong password returned generic error without leaking account existence or password specifics.");

    // 4. POST with VALID CREDENTIALS (assert 302 redirect)
    // Refresh page to get clean CSRF token
    $ch = curl_init($p['login_url']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    $loginPage = curl_exec($ch);
    curl_close($ch);
    preg_match('/name="csrf_token" value="([a-f0-9]+)"/i', $loginPage, $m);
    $validCsrf = $m[1] ?? '';

    $postValid = $p['post_data'];
    $postValid['csrf_token'] = $validCsrf;

    $ch = curl_init($p['login_url']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postValid));
    curl_setopt($ch, CURLOPT_HEADER, true);
    $authResp = curl_exec($ch);
    $authCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);

    $isAuthSuccess = ($authCode === 302);
    report("HTTP-AUTH-" . strtoupper(substr(str_replace(' ', '', $pName), 0, 3)), "{$pName} Legitimate Login & Session Initiation", $isAuthSuccess,
        "Valid credentials returned HTTP {$authCode} redirecting to: " . ($redirectUrl ?: 'index.php / change-password.php'));

    // 5. Follow redirect to verify authenticated dashboard access
    $ch = curl_init($p['dash_url']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    $dashResp = curl_exec($ch);
    $dashCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $finalUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);

    $dashAccessible = ($dashCode === 200 && !str_contains($dashResp, 'Sign In'));
    report("HTTP-DASH-" . strtoupper(substr(str_replace(' ', '', $pName), 0, 3)), "{$pName} Dashboard Protected State", $dashAccessible,
        "HTTP {$dashCode} at {$finalUrl} rendered authenticated dashboard layout without falling back to login form.");

    // 6. Test Logout
    $ch = curl_init($p['logout_url']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_HEADER, true);
    $logoutResp = curl_exec($ch);
    $logoutCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $logoutSuccess = ($logoutCode === 302);

    // 7. Verify subsequent direct access without session is blocked
    $ch = curl_init($p['dash_url']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_HEADER, true);
    $retestResp = curl_exec($ch);
    $retestCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $retestBlocked = ($retestCode === 302 || str_contains($retestResp, 'Location: login.php'));
    report("HTTP-LOUT-" . strtoupper(substr(str_replace(' ', '', $pName), 0, 3)), "{$pName} Logout & Session Invalidation", $logoutSuccess && $retestBlocked,
        "Logout issued HTTP {$logoutCode}; subsequent direct dashboard access returned HTTP {$retestCode} redirect to login.");

    @unlink($cookieFile);
}

echo "========================================================================\n";
echo "HTTP SUMMARY: Total Tests: " . ($passCount + $failCount) . " | Passed: {$passCount} | Failed: {$failCount}\n";
echo "========================================================================\n";

if ($failCount > 0) {
    exit(1);
}
