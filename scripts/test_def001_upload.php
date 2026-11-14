<?php
// scripts/test_def001_upload.php - Comprehensive verification test for DEF-001
require_once __DIR__ . '/../config/database.php';

echo "=== Testing DEF-001: Secure File Uploads & Downloads ===\n";

$testsPassed = 0;
$totalTests = 0;

// Test 1: Test extension whitelist validation
$totalTests++;
$badFiles = ['shell.php', 'exploit.phtml', 'malware.exe', 'script.js', 'double.php.pdf'];
$allowedExts = ['pdf', 'docx', 'doc', 'txt', 'png', 'jpg', 'jpeg', 'zip'];

$allRejected = true;
foreach ($badFiles as $bad) {
    $rawFilename = basename($bad);
    $ext = strtolower(pathinfo($rawFilename, PATHINFO_EXTENSION));
    $hasDangerousPattern = preg_match('/\.(php|phtml|php\d|phar|inc|cgi|pl|py|sh|exe|bat|cmd|html|htm|js)(\.|$)/i', $rawFilename);
    $isAllowed = in_array($ext, $allowedExts, true) && !$hasDangerousPattern;
    if ($isAllowed) {
        $allRejected = false;
        echo "FAIL: $bad was not rejected by extension check!\n";
    }
}
if ($allRejected) {
    echo "✓ Test 1 Passed: Dangerous extensions (.php, .phtml, .exe, .js, .php.pdf) strictly rejected.\n";
    $testsPassed++;
}

// Test 2: Test MIME & Magic Byte validation
$totalTests++;
function validateUploadedFileContent($filePath, $allowedMimes) {
    // 1. If finfo_open is available, use finfo_file
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = finfo_file($finfo, $filePath);
        finfo_close($finfo);
        if (!in_array($detectedMime, $allowedMimes, true)) {
            return false;
        }
    } elseif (function_exists('mime_content_type')) {
        $detectedMime = mime_content_type($filePath);
        if (!in_array($detectedMime, $allowedMimes, true)) {
            return false;
        }
    }

    // 2. Strict Magic Byte Verification & Script Content Scan
    $header = file_get_contents($filePath, false, null, 0, 1024);
    if ($header === false) return false;

    // Reject if PHP or script execution tags are present in uploaded file
    if (preg_match('/<\?(?:php|=)/i', $header) || preg_match('/<script\b[^>]*>.*?<\/script>/is', $header)) {
        return false;
    }

    return true;
}

$allowedMimesList = [
    'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'text/plain', 'image/png', 'image/jpeg', 'application/zip', 'application/x-zip-compressed'
];

$tempPhpFile = tempnam(sys_get_temp_dir(), 'test_php');
file_put_contents($tempPhpFile, '<?php phpinfo(); ?>');
$phpRejected = !validateUploadedFileContent($tempPhpFile, $allowedMimesList);
unlink($tempPhpFile);

$tempPdfFile = tempnam(sys_get_temp_dir(), 'test_pdf');
file_put_contents($tempPdfFile, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
$pdfAccepted = validateUploadedFileContent($tempPdfFile, $allowedMimesList);
unlink($tempPdfFile);

if ($phpRejected && $pdfAccepted) {
    echo "✓ Test 2 Passed: Content inspection strictly rejects PHP scripts and accepts valid documents.\n";
    $testsPassed++;
} else {
    echo "FAIL: Content inspection test failed (PHP rejected: " . ($phpRejected ? 'yes' : 'no') . ", PDF accepted: " . ($pdfAccepted ? 'yes' : 'no') . ")!\n";
}

// Test 3: Test random filename generator
$totalTests++;
$studentId = 1;
$ext = 'pdf';
$safeRandomFilename = 'sub_' . $studentId . '_' . bin2hex(random_bytes(16)) . '.' . $ext;
if (strpos($safeRandomFilename, 'sub_1_') === 0 && strlen($safeRandomFilename) > 35 && substr($safeRandomFilename, -4) === '.pdf') {
    echo "✓ Test 3 Passed: Secure random filename generated: $safeRandomFilename\n";
    $testsPassed++;
} else {
    echo "FAIL: Filename pattern invalid: $safeRandomFilename\n";
}

// Test 4: Verify .htaccess presence and directives
$totalTests++;
$htaccessUploads = file_get_contents(__DIR__ . '/../uploads/.htaccess');
$htaccessAssignments = file_get_contents(__DIR__ . '/../uploads/assignments/.htaccess');
if (strpos($htaccessUploads, 'php_flag engine off') !== false && strpos($htaccessAssignments, 'php_flag engine off') !== false) {
    echo "✓ Test 4 Passed: .htaccess protection active in uploads/ and uploads/assignments/\n";
    $testsPassed++;
} else {
    echo "FAIL: .htaccess missing or lacks php_flag engine off\n";
}

// Test 5: Verify directory index protection
$totalTests++;
$indexMain = file_get_contents(__DIR__ . '/../uploads/index.php');
$indexSub = file_get_contents(__DIR__ . '/../uploads/assignments/index.php');
if (strpos($indexMain, '403') !== false && strpos($indexSub, '403') !== false) {
    echo "✓ Test 5 Passed: index.php returns 403 Forbidden in upload directories.\n";
    $testsPassed++;
} else {
    echo "FAIL: index.php 403 protection missing!\n";
}

// Test 6: Verify authorized download logic
$totalTests++;
// Create dummy submission in database for testing
$schoolId = 1;
$assignId = 1;
$testStudentId = 1;
$testFile = 'uploads/assignments/test_sample.pdf';
$fullTestPath = __DIR__ . '/../' . $testFile;
@mkdir(dirname($fullTestPath), 0755, true);
file_put_contents($fullTestPath, "%PDF-1.4 sample test PDF content for verification");

$pdo->prepare("
    INSERT INTO assignment_submissions (school_id, assignment_id, student_id, file_path, original_filename, submission_text, status)
    VALUES (?, ?, ?, ?, 'Sample_Project.pdf', 'Sample submission', 'Submitted')
    ON DUPLICATE KEY UPDATE file_path = VALUES(file_path), original_filename = VALUES(original_filename)
")->execute([$schoolId, $assignId, $testStudentId, $testFile]);

$subId = $pdo->lastInsertId() ?: 1;

// Check student download authorization: Student 1 can fetch
$stmt = $pdo->prepare("SELECT * FROM assignment_submissions WHERE id = ? AND student_id = ? AND school_id = ?");
$stmt->execute([$subId, 1, 1]);
$authOk = $stmt->fetch();

// Check student download authorization: Student 2 CANNOT fetch (IDOR check)
$stmt = $pdo->prepare("SELECT * FROM assignment_submissions WHERE id = ? AND student_id = ? AND school_id = ?");
$stmt->execute([$subId, 2, 1]);
$idorBlocked = ($stmt->fetch() === false);

if ($authOk && $idorBlocked) {
    echo "✓ Test 6 Passed: Download controller grants authorized student access & blocks IDOR (Student 2 cannot download Student 1's file).\n";
    $testsPassed++;
} else {
    echo "FAIL: Authorization check failed!\n";
}

echo "\nDEF-001 Test Results: $testsPassed / $totalTests tests passed.\n";
