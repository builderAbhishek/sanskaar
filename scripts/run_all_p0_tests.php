<?php
// scripts/run_all_p0_tests.php - Master P0 Regression Verification Suite
echo "=======================================================================\n";
echo "   SANSKAAR ERP - MASTER P0 REGRESSION & SECURITY VERIFICATION SUITE   \n";
echo "=======================================================================\n\n";

$suites = [
    'DEF-001 (Secure Assignment Uploads)' => 'scripts/test_def001_upload.php',
    'DEF-002 (CSRF in admin/users.php)' => 'scripts/test_def002_csrf.php',
    'DEF-004 (Transactional School Onboarding)' => 'scripts/test_def004_onboarding.php',
    'DEF-003 (Unique Passwords & First-Login Setup)' => 'scripts/test_def003_passwords.php',
];

$allPassed = true;

foreach ($suites as $title => $script) {
    echo ">>> RUNNING SUITE: $title <<<\n";
    $output = [];
    $returnCode = 0;
    exec("php " . escapeshellarg(__DIR__ . '/../' . $script), $output, $returnCode);
    echo implode("\n", $output) . "\n";
    if ($returnCode !== 0) {
        $allPassed = false;
        echo "[STATUS] SUITE FAILED!\n\n";
    } else {
        echo "[STATUS] SUITE PASSED!\n\n";
    }
}

echo "=======================================================================\n";
if ($allPassed) {
    echo "  ALL FOUR P0 DEFECTS (DEF-001 to DEF-004) FULLY VERIFIED & PASSED!    \n";
} else {
    echo "  ONE OR MORE SUITES FAILED! PLEASE REVIEW LOGS ABOVE.                 \n";
}
echo "=======================================================================\n";
exit($allPassed ? 0 : 1);
