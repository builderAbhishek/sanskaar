<?php
/**
 * scratch/master_regression_suite.php
 * Comprehensive Phase 2 Regression Suite for Sanskaar ERP
 * Executes automated verifications across all 10 remediated defects:
 * - DEF-ACC-01 (P0)
 * - DEF-SEC-01 (P1)
 * - DEF-SEC-02 (P1)
 * - DEF-BUS-01 (P1)
 * - DEF-ARCH-01 (P1)
 * - DEF-BUS-02 (P2)
 * - DEF-BUS-03 (P2)
 * - DEF-BUS-04 (P2)
 * - DEF-SEC-03 (P2)
 * - DEF-BUS-05 (P2)
 */

$testScripts = [
    'DEF-ACC-01' => __DIR__ . '/verify_def_acc_01.php',
    'DEF-SEC-01' => __DIR__ . '/verify_def_sec_01.php',
    'DEF-SEC-02' => __DIR__ . '/verify_def_sec_02.php',
    'DEF-BUS-01' => __DIR__ . '/verify_def_bus_01.php',
    'DEF-ARCH-01' => __DIR__ . '/verify_def_arch_01.php',
    'DEF-BUS-02' => __DIR__ . '/verify_def_bus_02.php',
    'DEF-BUS-03' => __DIR__ . '/verify_def_bus_03.php',
    'DEF-BUS-04' => __DIR__ . '/verify_def_bus_04.php',
    'DEF-SEC-03' => __DIR__ . '/verify_def_sec_03.php',
    'DEF-BUS-05' => __DIR__ . '/verify_def_bus_05.php',
];

echo "========================================================================\n";
echo "SANSKAAR ERP - PHASE 2 MASTER REGRESSION TEST SUITE\n";
echo "Timestamp: " . date('Y-m-d H:i:s') . "\n";
echo "========================================================================\n\n";

$masterResults = [];
$totalDefects = count($testScripts);
$passedDefects = 0;

foreach ($testScripts as $defectId => $scriptPath) {
    if (!file_exists($scriptPath)) {
        echo "[-] $defectId: Script missing ($scriptPath)\n";
        $masterResults[$defectId] = ['status' => 'MISSING', 'output' => ''];
        continue;
    }

    $cmd = 'php ' . escapeshellarg($scriptPath) . ' 2>&1';
    $output = [];
    $returnCode = 0;
    exec($cmd, $output, $returnCode);

    $outStr = implode("\n", $output);
    $passed = ($returnCode === 0 && (
        strpos($outStr, 'FULLY RESOLVED AND VERIFIED') !== false ||
        strpos($outStr, 'ALL TESTS PASSED') !== false
    ) && strpos($outStr, 'FAILED') === false && strpos($outStr, 'Fatal error') === false);

    if ($passed) {
        $passedDefects++;
        $status = 'PASS (100%)';
        echo "[+] $defectId: PASS\n";
    } else {
        $status = 'FAIL';
        echo "[-] $defectId: FAIL (Exit: $returnCode)\n";
    }

    $masterResults[$defectId] = [
        'status' => $status,
        'exitCode' => $returnCode,
        'summary' => $outStr
    ];
}

echo "\n------------------------------------------------------------------------\n";
echo "HTTP ENDPOINT SMOKE CHECK (Local Apache / sanskaar.local or localhost)\n";
echo "------------------------------------------------------------------------\n";

$baseUrls = [
    'http://sanskaar.local',
    'http://localhost/sanskaar'
];

$activeBase = null;
foreach ($baseUrls as $url) {
    $ctx = stream_context_create(['http' => ['timeout' => 2]]);
    $headers = @get_headers($url, false, $ctx);
    if ($headers && strpos($headers[0], '200') !== false || ($headers && strpos($headers[0], '302') !== false)) {
        $activeBase = $url;
        break;
    }
}

$httpResults = [];
if ($activeBase) {
    echo "Active HTTP base URL detected: $activeBase\n";
    $endpoints = [
        '/index.html',
        '/admin/login.php',
        '/school/login.php',
        '/principal/login.php',
        '/accountant/login.php',
        '/teacher/login.php',
        '/student/login.php'
    ];

    foreach ($endpoints as $ep) {
        $fullUrl = $activeBase . $ep;
        $ctx = stream_context_create(['http' => ['timeout' => 3, 'ignore_errors' => true]]);
        $headers = @get_headers($fullUrl, false, $ctx);
        $code = $headers ? $headers[0] : 'NO_RESPONSE';
        $httpResults[$ep] = $code;
        echo "  - $ep => $code\n";
    }
} else {
    echo "Notice: Local web server not responding on HTTP ports 80/8080. PHP CLI syntax check will verify all portal files.\n";
}

echo "\n------------------------------------------------------------------------\n";
echo "PORTAL PHP SYNTAX INTEGRITY AUDIT (Zero Syntax Errors Allowed)\n";
echo "------------------------------------------------------------------------\n";

$portals = ['admin', 'school', 'principal', 'accountant', 'teacher', 'student'];
$syntaxErrors = 0;
$totalPhpFiles = 0;

foreach ($portals as $portal) {
    $dir = dirname(__DIR__) . '/' . $portal;
    if (!is_dir($dir)) continue;

    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($files as $file) {
        if ($file->isFile() && $file->getExtension() === 'php' && strpos($file->getFilename(), '.bak') === false) {
            $totalPhpFiles++;
            $filePath = $file->getRealPath();
            $cmd = 'php -l ' . escapeshellarg($filePath) . ' 2>&1';
            $output = [];
            $res = 0;
            exec($cmd, $output, $res);
            if ($res !== 0) {
                echo "[-] Syntax error in: $filePath\n";
                $syntaxErrors++;
            }
        }
    }
}

echo "Scanned $totalPhpFiles PHP files across all 6 portals. Syntax errors detected: $syntaxErrors\n";

echo "\n========================================================================\n";
echo "FINAL MASTER REGRESSION SUMMARY\n";
echo "========================================================================\n";
echo "Total Defect Fixes Tested : $totalDefects\n";
echo "Total Defect Fixes Passed : $passedDefects / $totalDefects (" . round(($passedDefects / $totalDefects) * 100, 1) . "%)\n";
echo "PHP Files Syntax Checked  : $totalPhpFiles\n";
echo "PHP Syntax Failures       : $syntaxErrors\n";
echo "Overall Regression Health : " . ($passedDefects === $totalDefects && $syntaxErrors === 0 ? "100% CLEAN - ALL TESTS PASSED" : "ISSUES FOUND") . "\n";
echo "========================================================================\n";

exit(($passedDefects === $totalDefects && $syntaxErrors === 0) ? 0 : 1);
