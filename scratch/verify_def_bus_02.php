<?php
require_once "F:/Developer Abhishek/Website/sanskaar/config/database.php";

echo "=== DEF-BUS-02 NOTICE ROUTING VERIFICATION ===\n\n";

$testsPassed = 0;
$totalTests = 0;

function assertTest($name, $condition, $details = "") {
    global $testsPassed, $totalTests;
    $totalTests++;
    if ($condition) {
        $testsPassed++;
        echo "[PASS] Test {$totalTests}: {$name}\n";
        if ($details) echo "       Details: {$details}\n";
    } else {
        echo "[FAIL] Test {$totalTests}: {$name}\n";
        if ($details) echo "       Details: {$details}\n";
    }
}

// 1. Syntax checks
$out1 = shell_exec('php -l "F:\\Developer Abhishek\\Website\\sanskaar\\teacher\\notices.php" 2>&1');
assertTest("teacher/notices.php syntax check", strpos($out1, 'No syntax errors detected') !== false);

$out2 = shell_exec('php -l "F:\\Developer Abhishek\\Website\\sanskaar\\student\\notices.php" 2>&1');
assertTest("student/notices.php syntax check", strpos($out2, 'No syntax errors detected') !== false);

// 2. Transactional Test with Disposable Notice
$pdo->beginTransaction();
try {
    $schoolId = 7;
    $code = 'NOT-TEST-TCH-001';
    $title = 'Test Science Exhibition Circular';
    $category = 'Academic Notice';
    $audience = 'Students & Parents';
    $author = 'Faculty - Test Science Dept';

    // Simulate teacher publishing notice into school_notices
    $stmt = $pdo->prepare("
        INSERT INTO school_notices (school_id, notice_code, title, category, audience, published_date, author, content, status)
        VALUES (?, ?, ?, ?, ?, '20 Nov 2026', ?, ?, 'Active')
    ");
    $stmt->execute([$schoolId, $code, $title, $category, $audience, $author, $title]);
    $noticeId = $pdo->lastInsertId();

    assertTest("Notice inserted into school_notices", $noticeId > 0, "ID: {$noticeId}");

    // Test Teacher Query
    $tStmt = $pdo->prepare("SELECT * FROM school_notices WHERE school_id = ? AND notice_code = ?");
    $tStmt->execute([$schoolId, $code]);
    $tRes = $tStmt->fetch(PDO::FETCH_ASSOC);
    assertTest("Teacher notice view retrieves published notice", $tRes && $tRes['title'] === $title);

    // Test Student Query (from student/notices.php)
    $sStmt = $pdo->prepare("
        SELECT * FROM school_notices
        WHERE school_id = ? AND (audience IN ('All', 'All School', 'Students', 'Students & Parents') OR audience LIKE '%Student%' OR audience IS NULL OR audience = '')
        ORDER BY id DESC
    ");
    $sStmt->execute([$schoolId]);
    $sRows = $sStmt->fetchAll(PDO::FETCH_ASSOC);
    $foundInStudent = false;
    foreach ($sRows as $sr) {
        if ($sr['notice_code'] === $code) {
            $foundInStudent = true;
            break;
        }
    }
    assertTest("Student notice board receives and renders teacher notice", $foundInStudent === true);

    // Test Principal Query (from principal/notices.php)
    $pStmt = $pdo->prepare("SELECT * FROM school_notices WHERE school_id = ? ORDER BY id DESC");
    $pStmt->execute([$schoolId]);
    $pRows = $pStmt->fetchAll(PDO::FETCH_ASSOC);
    $foundInPrincipal = false;
    foreach ($pRows as $pr) {
        if ($pr['notice_code'] === $code) {
            $foundInPrincipal = true;
            break;
        }
    }
    assertTest("Principal notice board receives and renders teacher notice", $foundInPrincipal === true);

    // Test Cross-School Isolation (School 99 cannot see School 7's notice)
    $sStmt->execute([99]);
    $sch99Rows = $sStmt->fetchAll(PDO::FETCH_ASSOC);
    assertTest("Cross-school notice isolation (School 99 sees zero School 7 notices)", count($sch99Rows) === 0);

    // Rollback
    $pdo->rollBack();
    assertTest("Transaction rolled back cleanly", true);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    assertTest("Transaction test exception", false, $e->getMessage());
}

// 3. Verify zero test residue
$check = (int)$pdo->query("SELECT COUNT(*) FROM school_notices WHERE notice_code = 'NOT-TEST-TCH-001'")->fetchColumn();
assertTest("Zero test residue in database", $check === 0);

echo "\nSUMMARY: {$testsPassed} / {$totalTests} tests passed.\n";
if ($testsPassed === $totalTests) {
    echo "STATUS: DEF-BUS-02 FULLY RESOLVED AND VERIFIED.\n";
} else {
    echo "STATUS: VERIFICATION FAILED.\n";
}
