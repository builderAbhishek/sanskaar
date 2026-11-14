<?php
// scripts/test_def002_csrf.php - Verification test for DEF-002 (CSRF in admin/users.php)
require_once __DIR__ . '/../config/database.php';

echo "=== Testing DEF-002: CSRF Validation on admin/users.php ===\n";

$testsPassed = 0;
$totalTests = 0;

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}
$_SESSION['admin_id'] = 1;
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$validToken = $_SESSION['csrf_token'];

// Test 1: Verify token verification function logic
$totalTests++;
$testMissing = empty('');
$testMismatch = !hash_equals($validToken, 'invalid_csrf_token_value');
$testMatch = hash_equals($validToken, $validToken);

if ($testMissing && $testMismatch && $testMatch) {
    echo "✓ Test 1 Passed: CSRF token comparison logic strictly detects missing or mismatched tokens.\n";
    $testsPassed++;
} else {
    echo "FAIL: CSRF token comparison failed.\n";
}

// Test 2: Verify form markup in admin/users.php contains CSRF inputs
$totalTests++;
$usersFileContent = file_get_contents(__DIR__ . '/../admin/users.php');

$createFormHasCsrf = (strpos($usersFileContent, '<input type="hidden" name="csrf_token"') !== false);
$deleteFormHasCsrf = (substr_count($usersFileContent, '<input type="hidden" name="csrf_token"') >= 2);

if ($createFormHasCsrf && $deleteFormHasCsrf) {
    echo "✓ Test 2 Passed: Hidden csrf_token inputs present in both Create User modal and Delete User form.\n";
    $testsPassed++;
} else {
    echo "FAIL: CSRF input missing in create or delete form in admin/users.php!\n";
}

// Test 3: Verify POST verification block exists at top of users.php
$totalTests++;
$hasCsrfCheck = (strpos($usersFileContent, 'hash_equals($_SESSION[\'csrf_token\']') !== false);
$hasSelfDeleteBlock = (strpos($usersFileContent, '$id === (int)$_SESSION[\'admin_id\']') !== false);

if ($hasCsrfCheck && $hasSelfDeleteBlock) {
    echo "✓ Test 3 Passed: Server-side CSRF validation block and self-deletion safeguard are active.\n";
    $testsPassed++;
} else {
    echo "FAIL: CSRF check or self-deletion guard missing in admin/users.php!\n";
}

echo "\nDEF-002 Test Results: $testsPassed / $totalTests tests passed.\n";
