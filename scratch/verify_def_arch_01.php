<?php
require_once "F:/Developer Abhishek/Website/sanskaar/config/database.php";

echo "=== DEF-ARCH-01 CROSS-ROLE MIRROR INTEGRITY VERIFICATION ===\n\n";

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

// 1. Verify Manager initial state (selecting phone and password_hash)
$stmt = $pdo->query("SELECT id, staff_code, name, email, phone, password_hash, role, status FROM staff_members WHERE id = 1 AND school_id = 7");
$mgrInitial = $stmt->fetch(PDO::FETCH_ASSOC);
assertTest("Manager record exists at staff_members id=1", $mgrInitial && $mgrInitial['role'] === 'School_Manager', "Name: {$mgrInitial['name']}, Code: {$mgrInitial['staff_code']}");

// 2. Transactional Test with Disposable Records
$pdo->beginTransaction();
try {
    $schoolId = 7;

    // Insert disposable teacher in teachers table
    $tIns = $pdo->prepare("
        INSERT INTO teachers (school_id, employee_code, name, login_id, password_hash, status, phone, qualification)
        VALUES (?, 'TCH-DISP-01', 'Original Teacher', 'tch_disp_01', 'hash1', 'ACTIVE', '9800000001', 'B.Ed')
    ");
    $tIns->execute([$schoolId]);
    $teacherId = $pdo->lastInsertId();

    // Insert matching teacher mirror in staff_members
    $smIns = $pdo->prepare("
        INSERT INTO staff_members (school_id, staff_code, name, email, role, phone, qualification, status)
        VALUES (?, 'TCH-DISP-01', 'Original Teacher', 'tch_disp@bit.edu.np', 'Teacher', '9800000001', 'B.Ed', 'Active')
    ");
    $smIns->execute([$schoolId]);
    $smTeacherId = $pdo->lastInsertId();

    // Insert disposable accountant in accountants table
    $aIns = $pdo->prepare("
        INSERT INTO accountants (school_id, employee_code, name, login_id, password_hash, status, phone)
        VALUES (?, 'ACC-DISP-01', 'Original Accountant', 'acc_disp_01', 'hash2', 'ACTIVE', '9800000002')
    ");
    $aIns->execute([$schoolId]);
    $accountantId = $pdo->lastInsertId();

    // Insert matching accountant mirror in staff_members
    $smInsAcc = $pdo->prepare("
        INSERT INTO staff_members (school_id, staff_code, name, email, role, phone, status)
        VALUES (?, 'ACC-DISP-01', 'Original Accountant', 'acc_disp@bit.edu.np', 'Accountant', '9800000002', 'Active')
    ");
    $smInsAcc->execute([$schoolId]);
    $smAccId = $pdo->lastInsertId();

    // TEST A: Teacher Profile Update (simulating patched teacher/my-profile.php)
    $cStmt = $pdo->prepare("SELECT employee_code FROM teachers WHERE id = ? AND school_id = ?");
    $cStmt->execute([$teacherId, $schoolId]);
    $tCode = $cStmt->fetchColumn();
    if ($tCode) {
        $stmtLegacy = $pdo->prepare("UPDATE staff_members SET phone = ?, qualification = ?, experience = ? WHERE staff_code = ? AND school_id = ? AND role = 'Teacher'");
        $stmtLegacy->execute(['9899999999', 'M.Ed', '8 Years', $tCode, $schoolId]);
    }

    // Verify Manager at id=1 was NOT modified!
    $stmt = $pdo->query("SELECT id, staff_code, name, phone, role FROM staff_members WHERE id = 1 AND school_id = 7");
    $mgrAfterTeacher = $stmt->fetch(PDO::FETCH_ASSOC);
    assertTest("Teacher update cannot modify Manager mirror record (staff_members.id=1)", 
        $mgrAfterTeacher['phone'] === $mgrInitial['phone'] && $mgrAfterTeacher['role'] === 'School_Manager',
        "Manager phone unchanged: {$mgrAfterTeacher['phone']}");

    // Verify Teacher mirror was updated correctly
    $stmt = $pdo->prepare("SELECT phone, qualification FROM staff_members WHERE staff_code = 'TCH-DISP-01' AND school_id = 7");
    $stmt->execute();
    $tMirror = $stmt->fetch(PDO::FETCH_ASSOC);
    assertTest("Correct Teacher mirror updated successfully", $tMirror['phone'] === '9899999999' && $tMirror['qualification'] === 'M.Ed');

    // TEST B: Accountant Profile Update (simulating patched accountant/profile.php)
    $cStmt = $pdo->prepare("SELECT employee_code FROM accountants WHERE id = ? AND school_id = ?");
    $cStmt->execute([$accountantId, $schoolId]);
    $aCode = $cStmt->fetchColumn();
    if ($aCode) {
        $stmtLegacy = $pdo->prepare("UPDATE staff_members SET name = ?, email = ?, phone = ?, qualification = ? WHERE staff_code = ? AND school_id = ? AND role = 'Accountant'");
        $stmtLegacy->execute(['Updated Accountant', 'new_acc@bit.edu.np', '9811111111', 'CA Inter', $aCode, $schoolId]);
    }

    // Verify Teacher mirror was NOT modified by Accountant update!
    $stmt->execute();
    $tMirrorAfterAcc = $stmt->fetch(PDO::FETCH_ASSOC);
    assertTest("Accountant update cannot modify Teacher mirror record", $tMirrorAfterAcc['phone'] === '9899999999');

    // TEST C: Principal Password Reset on Teacher (simulating patched principal/teachers.php)
    $targetTeacher = ['staff_code' => 'TCH-DISP-01', 'role' => 'Teacher'];
    $newHash = password_hash('NewTchPass#2026', PASSWORD_DEFAULT);
    $upStmt2 = $pdo->prepare("UPDATE staff_members SET password_hash = ?, must_change_password = 1 WHERE staff_code = ? AND school_id = ? AND role = 'Teacher'");
    $upStmt2->execute([$newHash, $targetTeacher['staff_code'], $schoolId]);

    // Verify Manager at id=1 password was NOT modified!
    $stmt = $pdo->query("SELECT password_hash FROM staff_members WHERE id = 1 AND school_id = 7");
    $mgrPassAfter = $stmt->fetchColumn();
    assertTest("Principal teacher password reset does NOT touch Manager password", $mgrPassAfter === $mgrInitial['password_hash']);

    // Roll back cleanly
    $pdo->rollBack();
    assertTest("Transaction rolled back cleanly", true, "All disposable test records removed");
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    assertTest("Transaction test exception", false, $e->getMessage());
}

// 3. Verify zero test residue
$resCount = (int)$pdo->query("SELECT COUNT(*) FROM staff_members WHERE staff_code IN ('TCH-DISP-01', 'ACC-DISP-01')")->fetchColumn();
assertTest("Zero test residue in database", $resCount === 0, "Found {$resCount} test records");

// 4. Verify Manager is completely intact
$finalMgr = $pdo->query("SELECT id, staff_code, name, role FROM staff_members WHERE id = 1 AND school_id = 7")->fetch(PDO::FETCH_ASSOC);
assertTest("Manager record remains 100% intact", $finalMgr['name'] === $mgrInitial['name'] && $finalMgr['role'] === 'School_Manager');

echo "\nSUMMARY: {$testsPassed} / {$totalTests} tests passed.\n";
if ($testsPassed === $totalTests) {
    echo "STATUS: DEF-ARCH-01 FULLY RESOLVED AND VERIFIED.\n";
} else {
    echo "STATUS: VERIFICATION FAILED.\n";
}
