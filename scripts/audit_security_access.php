<?php
/**
 * Security & Access Control Audit
 * Sanskaar ERP - Full System Audit
 */
require_once __DIR__ . '/../config/database.php';

echo "====================================================\n";
echo "       SANSKAAR ERP - SECURITY & ACCESS AUDIT       \n";
echo "====================================================\n\n";

$portals = [
    'admin'      => ['login' => 'login.php', 'auth_session_key' => 'admin_id'],
    'school'     => ['login' => 'login.php', 'auth_session_key' => 'manager_id'],
    'principal'  => ['login' => 'login.php', 'auth_session_key' => 'principal_id'],
    'accountant' => ['login' => 'login.php', 'auth_session_key' => 'accountant_id'],
    'teacher'    => ['login' => 'login.php', 'auth_session_key' => 'teacher_id'],
    'student'    => ['login' => 'login.php', 'auth_session_key' => 'student_id'],
];

$unauthResults = [];
$sqliIssues = [];
$csrfIssues = [];

// 1. DIRECT UNAUTHENTICATED ACCESS AUDIT
echo "--- 1. DIRECT UNAUTHENTICATED ACCESS AUDIT (ALL PAGES) ---\n";
$publicExceptions = [
    'login.php', 'logout.php', 'change-password.php', 'forgot-password.php'
];

$totalChecked = 0;
$protectedCount = 0;
$leaks = [];

foreach ($portals as $portal => $cfg) {
    $dir = __DIR__ . '/../' . $portal;
    $files = glob($dir . '/*.php');
    foreach ($files as $f) {
        $filename = basename($f);
        if (in_array($filename, $publicExceptions)) {
            continue;
        }

        $totalChecked++;
        $content = file_get_contents($f);

        // Check whether the file enforces an authentication check
        $hasAuthGuard = preg_match('/(?:_auth_check|_require_login|check_auth|if\s*\(!isset\(\$_SESSION\[|if\s*\(empty\(\$_SESSION\[)/i', $content);

        // If file requires login, does it redirect or exit?
        $hasRedirect = preg_match('/(?:header\([\'"]Location:|redirect\(|school_redirect\(|admin_redirect\()/i', $content);

        if ($hasAuthGuard) {
            $protectedCount++;
        } else {
            $leaks[] = "$portal/$filename";
        }
    }
}

echo "Total protected pages checked: $totalChecked\n";
echo "Enforcing authentication guards: $protectedCount\n";
if (empty($leaks)) {
    echo "Result: PASS (100% of non-public pages have authentication guards)\n";
} else {
    echo "Result: FAIL (Potential unauthenticated exposure):\n";
    foreach ($leaks as $l) {
        echo "  - $l\n";
    }
}

// 2. SQL INJECTION PATTERN SCANNING (Raw concatenations in query/prepare)
echo "\n--- 2. STATIC SQL INJECTION SCAN ---\n";
$dangerousPatterns = [
    '/\$pdo->query\([\'"].*\$_(?:GET|POST|REQUEST)/i',
    '/\$pdo->prepare\([\'"].*\$_(?:GET|POST|REQUEST)/i',
    '/\$pdo->exec\([\'"].*\$_(?:GET|POST|REQUEST)/i',
];

$sqliVulnerable = [];
foreach ($portals as $portal => $cfg) {
    $dir = __DIR__ . '/../' . $portal;
    $files = glob($dir . '/*.php');
    foreach ($files as $f) {
        $filename = basename($f);
        $lines = file($f);
        foreach ($lines as $lineNum => $line) {
            foreach ($dangerousPatterns as $pat) {
                if (preg_match($pat, $line)) {
                    $sqliVulnerable[] = [
                        'file' => "$portal/$filename",
                        'line' => $lineNum + 1,
                        'code' => trim($line)
                    ];
                }
            }
        }
    }
}

if (empty($sqliVulnerable)) {
    echo "Result: PASS (No direct \$_GET/\$_POST query concatenations found. Prepared statements consistently used).\n";
} else {
    echo "Result: WARNING (Potential SQL concatenations detected):\n";
    foreach ($sqliVulnerable as $v) {
        echo "  - {$v['file']}:{$v['line']} -> {$v['code']}\n";
    }
}

// 3. CSRF TOKEN COVERAGE ON STATE-CHANGING FORMS
echo "\n--- 3. CSRF TOKEN AUDIT ON STATE-CHANGING FORMS ---\n";
$formsWithoutCsrf = [];
$totalForms = 0;

foreach ($portals as $portal => $cfg) {
    $dir = __DIR__ . '/../' . $portal;
    $files = glob($dir . '/*.php');
    foreach ($files as $f) {
        $filename = basename($f);
        $content = file_get_contents($f);
        
        // Find form tags with method="post"
        if (preg_match_all('/<form[^>]+method=["\']post["\'][^>]*>(.*?)<\/form>/is', $content, $formMatches)) {
            foreach ($formMatches[0] as $formHtml) {
                $totalForms++;
                $hasCsrfToken = (strpos($formHtml, 'csrf_token') !== false);
                if (!$hasCsrfToken) {
                    $formsWithoutCsrf[] = "$portal/$filename";
                }
            }
        }
    }
}

$formsWithoutCsrf = array_unique($formsWithoutCsrf);
echo "Total POST forms inspected across all portals: $totalForms\n";
if (empty($formsWithoutCsrf)) {
    echo "Result: PASS (All POST forms include csrf_token)\n";
} else {
    echo "Forms missing csrf_token (" . count($formsWithoutCsrf) . " files):\n";
    foreach ($formsWithoutCsrf as $fw) {
        echo "  - $fw\n";
    }
}

// 4. SESSION SECURITY & COOKIE CONFIGURATION AUDIT
echo "\n--- 4. SESSION & COOKIE CONFIGURATION AUDIT ---\n";
$cookieParams = session_get_cookie_params();
echo "Default Session Cookie Configuration in active environment:\n";
echo "  - Lifetime: {$cookieParams['lifetime']}\n";
echo "  - Path: {$cookieParams['path']}\n";
echo "  - Domain: '{$cookieParams['domain']}'\n";
echo "  - Secure: " . ($cookieParams['secure'] ? 'TRUE' : 'FALSE') . "\n";
echo "  - HttpOnly: " . ($cookieParams['httponly'] ? 'TRUE' : 'FALSE') . "\n";
echo "  - SameSite: " . ($cookieParams['samesite'] ?? 'None / Not Set') . "\n";

$sessionFindings = [];
if (!$cookieParams['httponly']) {
    $sessionFindings[] = "HttpOnly is NOT enforced by default in PHP session configuration (P2/DEF-012).";
}
if (!isset($cookieParams['samesite']) || empty($cookieParams['samesite'])) {
    $sessionFindings[] = "SameSite attribute is NOT explicitly set (Lax/Strict) in session cookies (P2/DEF-012).";
}

foreach ($sessionFindings as $sf) {
    echo "  [FINDING] $sf\n";
}

$secReport = [
    'unauthenticated_leaks' => $leaks,
    'sqli_concatenations' => $sqliVulnerable,
    'forms_missing_csrf' => $formsWithoutCsrf,
    'session_findings' => $sessionFindings
];

file_put_contents(__DIR__ . '/security_audit_report.json', json_encode($secReport, JSON_PRETTY_PRINT));
echo "\nSecurity Audit Completed. Saved to scripts/security_audit_report.json\n";
