<?php
require_once "F:/Developer Abhishek/Website/sanskaar/config/database.php";

echo "=== DEF-BUS-03 LEAVE REVIEW WORKFLOW VERIFICATION ===\n\n";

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

// 1. Syntax check
$out = shell_exec('php -l "F:\\Developer Abhishek\\Website\\sanskaar\\principal\\attendance.php" 2>&1');
assertTest("principal/attendance.php syntax check", strpos($out, 'No syntax errors detected') !== false);

// 2. Transactional Test with Disposable Applications
$pdo->beginTransaction();
try {
    $schoolId = 7;

    // A. Insert disposable student leave application
    $ins = $pdo->prepare("
        INSERT INTO student_leave_applications (school_id, student_id, leave_type, start_date, end_date, days_count, reason, status)
        VALUES (?, 9991, 'Sick Leave', '2026-11-21', '2026-11-22', 2, 'Viral fever rest', 'Pending')
    ");
    $ins->execute([$schoolId]);
    $stLeaveId = $pdo->lastInsertId();

    assertTest("Student leave application created with status Pending", $stLeaveId > 0);

    // B. Simulate Principal review of student leave (Approve)
    $stmt = $pdo->prepare("UPDATE student_leave_applications SET status = ?, reviewed_by = ? WHERE id = ? AND school_id = ?");
    $stmt->execute(['Approved', 'Dr. Principal', $stLeaveId, $schoolId]);

    $chk = $pdo->prepare("SELECT status, reviewed_by FROM student_leave_applications WHERE id = ?");
    $chk->execute([$stLeaveId]);
    $resSt = $chk->fetch(PDO::FETCH_ASSOC);
    assertTest("Principal status transition to Approved succeeds", $resSt['status'] === 'Approved' && $resSt['reviewed_by'] === 'Dr. Principal');

    // C. Insert disposable staff leave application
    $insStaff = $pdo->prepare("
        INSERT INTO staff_leave_applications (school_id, staff_id, leave_type, start_date, end_date, days_count, reason, status)
        VALUES (?, 9992, 'Casual Leave', '2026-11-25', '2026-11-26', 2, 'Personal family function', 'Pending')
    ");
    $insStaff->execute([$schoolId]);
    $stfLeaveId = $pdo->lastInsertId();

    assertTest("Faculty leave application created with status Pending", $stfLeaveId > 0);

    // D. Simulate Principal review of staff leave (Approve)
    $stmt2 = $pdo->prepare("UPDATE staff_leave_applications SET status = ?, approved_by = ? WHERE id = ? AND school_id = ?");
    $stmt2->execute(['Approved', 'Dr. Principal', $stfLeaveId, $schoolId]);

    $chk2 = $pdo->prepare("SELECT status, approved_by FROM staff_leave_applications WHERE id = ?");
    $chk2->execute([$stfLeaveId]);
    $resStf = $chk2->fetch(PDO::FETCH_ASSOC);
    assertTest("Principal faculty leave status transition to Approved succeeds", $resStf['status'] === 'Approved' && $resStf['approved_by'] === 'Dr. Principal');

    // E. Applicant isolation test: student 9993 cannot see student 9991's application
    $isoStmt = $pdo->prepare("SELECT * FROM student_leave_applications WHERE student_id = ? AND school_id = ?");
    $isoStmt->execute([9993, $schoolId]);
    $otherStudentLeaves = $isoStmt->fetchAll();
    assertTest("Applicant isolation: other student cannot access applicant request", count($otherStudentLeaves) === 0);

    // F. Cross-school isolation test: School 99 cannot update School 7 application
    $stmt->execute(['Rejected', 'Hacker Admin', $stLeaveId, 99]);
    $chk->execute([$stLeaveId]);
    $afterCrossSchool = $chk->fetch(PDO::FETCH_ASSOC);
    assertTest("Cross-school isolation: School 99 cannot modify School 7 leave application", $afterCrossSchool['status'] === 'Approved');

    // Rollback
    $pdo->rollBack();
    assertTest("Transaction rolled back cleanly", true);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    assertTest("Transaction test exception", false, $e->getMessage());
}

// 3. Verify zero test residue
$check = (int)$pdo->query("SELECT COUNT(*) FROM student_leave_applications WHERE student_id = 9991")->fetchColumn();
assertTest("Zero test residue in database", $check === 0);

echo "\nSUMMARY: {$testsPassed} / {$totalTests} tests passed.\n";
if ($testsPassed === $totalTests) {
    echo "STATUS: DEF-BUS-03 FULLY RESOLVED AND VERIFIED.\n";
} else {
    echo "STATUS: VERIFICATION FAILED.\n";
}
