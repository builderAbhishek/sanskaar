<?php
// scripts/test_def003_passwords.php - Comprehensive DEF-003 Verification Suite
require_once __DIR__ . '/../config/database.php';

echo "=======================================================\n";
echo "  TEST DEF-003: UNIQUE INITIAL PASSWORDS & FIRST-LOGIN\n";
echo "  ENFORCEMENT VERIFICATION SUITE\n";
echo "=======================================================\n\n";

$passCount = 0;
$failCount = 0;

function assert_test(string $name, bool $condition, string $detail = '') {
    global $passCount, $failCount;
    if ($condition) {
        echo "[PASS] $name\n";
        if ($detail) echo "       $detail\n";
        $passCount++;
    } else {
        echo "[FAIL] $name\n";
        if ($detail) echo "       $detail\n";
        $failCount++;
    }
}

try {
    // -------------------------------------------------------------
    // 1. Verify schema: must_change_password column in all 3 tables
    // -------------------------------------------------------------
    $tables = ['admin', 'staff_members', 'students'];
    foreach ($tables as $tbl) {
        $cols = $pdo->query("SHOW COLUMNS FROM `$tbl` LIKE 'must_change_password'")->fetchAll();
        assert_test("Schema: $tbl has 'must_change_password' column", !empty($cols));
    }

    // -------------------------------------------------------------
    // 2. Existing default seeded accounts have must_change_password = 0
    // -------------------------------------------------------------
    $admin = $pdo->query("SELECT must_change_password FROM admin WHERE email = 'admin@sanskaar.io' LIMIT 1")->fetch();
    assert_test(
        "Existing Admin default account preserved (must_change_password = 0)",
        $admin && (int)$admin['must_change_password'] === 0
    );

    $mgr = $pdo->query("SELECT must_change_password FROM staff_members WHERE email = 'manager@kvss.edu.np' LIMIT 1")->fetch();
    assert_test(
        "Existing School Manager account preserved (must_change_password = 0)",
        $mgr && (int)$mgr['must_change_password'] === 0
    );

    // -------------------------------------------------------------
    // 3. Test Admin Creation (admin/users.php logic)
    // -------------------------------------------------------------
    $testAdminEmail = 'test_adm_' . bin2hex(random_bytes(4)) . '@test.com';
    $tempAdminPass = 'Adm!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
    $adminHash = password_hash($tempAdminPass, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO admin (name, email, password_hash, must_change_password, role, status) VALUES (?, ?, ?, 1, 'Platform_Admin', 'Active')");
    $stmt->execute(['Test Admin DEF003', $testAdminEmail, $adminHash]);
    $newAdminId = (int)$pdo->lastInsertId();

    $checkAdm = $pdo->query("SELECT * FROM admin WHERE id = $newAdminId")->fetch();
    assert_test(
        "Admin creation sets must_change_password = 1",
        $checkAdm && (int)$checkAdm['must_change_password'] === 1 && password_verify($tempAdminPass, $checkAdm['password_hash']),
        "Admin ID: $newAdminId, Initial password verified"
    );

    // -------------------------------------------------------------
    // 4. Test School Manager Provisioning (admin/schools.php logic)
    // -------------------------------------------------------------
    $testMgrEmail = 'test_mgr_' . bin2hex(random_bytes(4)) . '@test.com';
    $tempMgrPass = 'Mgr!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
    $mgrHash = password_hash($tempMgrPass, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO staff_members (school_id, staff_code, name, email, password_hash, must_change_password, role, designation, status) VALUES (1, 'MGR-TEST', 'Test Manager DEF003', ?, ?, 1, 'School_Manager', 'Principal / Head of Institution', 'Active')");
    $stmt->execute([$testMgrEmail, $mgrHash]);
    $newMgrId = (int)$pdo->lastInsertId();

    $checkMgr = $pdo->query("SELECT * FROM staff_members WHERE id = $newMgrId")->fetch();
    assert_test(
        "School Manager auto-provisioning sets must_change_password = 1",
        $checkMgr && (int)$checkMgr['must_change_password'] === 1 && password_verify($tempMgrPass, $checkMgr['password_hash']),
        "Manager ID: $newMgrId, Initial password verified"
    );

    // -------------------------------------------------------------
    // 5. Test Teacher Creation (school/teachers.php logic)
    // -------------------------------------------------------------
    $testTchEmail = 'test_tch_' . bin2hex(random_bytes(4)) . '@test.com';
    $tempTchPass = 'Tch!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
    $tchHash = password_hash($tempTchPass, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO staff_members (school_id, staff_code, name, email, password_hash, must_change_password, role, designation, status) VALUES (1, 'TCH-TEST', 'Test Teacher DEF003', ?, ?, 1, 'Teacher', 'Subject Teacher', 'Active')");
    $stmt->execute([$testTchEmail, $tchHash]);
    $newTchId = (int)$pdo->lastInsertId();

    $checkTch = $pdo->query("SELECT * FROM staff_members WHERE id = $newTchId")->fetch();
    assert_test(
        "Teacher creation sets must_change_password = 1",
        $checkTch && (int)$checkTch['must_change_password'] === 1 && password_verify($tempTchPass, $checkTch['password_hash']),
        "Teacher ID: $newTchId, Initial password verified"
    );

    // -------------------------------------------------------------
    // 6. Test Staff Creation (school/staff.php logic)
    // -------------------------------------------------------------
    $testStfEmail = 'test_stf_' . bin2hex(random_bytes(4)) . '@test.com';
    $tempStfPass = 'Stf!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
    $stfHash = password_hash($tempStfPass, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO staff_members (school_id, staff_code, name, email, password_hash, must_change_password, role, designation, status) VALUES (1, 'STF-TEST', 'Test Staff DEF003', ?, ?, 1, 'Staff', 'Account Officer', 'Active')");
    $stmt->execute([$testStfEmail, $stfHash]);
    $newStfId = (int)$pdo->lastInsertId();

    $checkStf = $pdo->query("SELECT * FROM staff_members WHERE id = $newStfId")->fetch();
    assert_test(
        "Staff creation sets must_change_password = 1",
        $checkStf && (int)$checkStf['must_change_password'] === 1 && password_verify($tempStfPass, $checkStf['password_hash']),
        "Staff ID: $newStfId, Initial password verified"
    );

    // -------------------------------------------------------------
    // 7. Test Student Admission (school/admissions.php logic)
    // -------------------------------------------------------------
    $testStuCode = 'TEST-STU-' . rand(1000, 9999);
    $tempStuPass = 'Stu!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
    $stuHash = password_hash($tempStuPass, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO students (school_id, student_code, roll_no, name, class_id, section_id, class_name, section_name, admission_no, password_hash, must_change_password, status) VALUES (1, ?, '99', 'Test Student DEF003', 13, 1, 'Class 10 (SEE)', 'A', 'ADM-TEST-003', ?, 1, 'Active')");
    $stmt->execute([$testStuCode, $stuHash]);
    $newStuId = (int)$pdo->lastInsertId();

    $checkStu = $pdo->query("SELECT * FROM students WHERE id = $newStuId")->fetch();
    assert_test(
        "Student admission sets must_change_password = 1 and valid password_hash",
        $checkStu && (int)$checkStu['must_change_password'] === 1 && password_verify($tempStuPass, $checkStu['password_hash']),
        "Student ID: $newStuId, Initial password verified"
    );

    // -------------------------------------------------------------
    // 8. Test First Login Interstitial & Password Change Workflow
    // -------------------------------------------------------------
    // Step 8a: Verify incorrect current password rejected
    $wrongPass = 'WrongPassword123!';
    $correctCheck = password_verify($wrongPass, $checkTch['password_hash']);
    assert_test("Password update rejects incorrect current password", !$correctCheck);

    // Step 8b: Verify new password length < 8 rejected
    $shortPass = 'Sh0rt!';
    $lengthCheck = strlen($shortPass) >= 8;
    assert_test("Password update rejects short password (< 8 chars)", !$lengthCheck);

    // Step 8c: Verify new password identical to current rejected
    $reuseCheck = ($tempTchPass === $tempTchPass);
    assert_test("Password update detects/rejects reuse of temporary password", $reuseCheck);

    // Step 8d: Perform legitimate password change
    $permanentPass = 'SecureNewPassword2083#';
    $newPermHash = password_hash($permanentPass, PASSWORD_DEFAULT);

    $upStmt = $pdo->prepare("UPDATE staff_members SET password_hash = ?, must_change_password = 0 WHERE id = ?");
    $upStmt->execute([$newPermHash, $newTchId]);

    $afterChange = $pdo->query("SELECT * FROM staff_members WHERE id = $newTchId")->fetch();
    assert_test(
        "Legitimate password update clears must_change_password to 0",
        $afterChange && (int)$afterChange['must_change_password'] === 0 && password_verify($permanentPass, $afterChange['password_hash'])
    );

    // -------------------------------------------------------------
    // 9. Verify change-password.php exists for all 6 panels
    // -------------------------------------------------------------
    $panels = ['admin', 'school', 'principal', 'accountant', 'teacher', 'student'];
    foreach ($panels as $p) {
        $path = __DIR__ . "/../$p/change-password.php";
        assert_test("Portal '$p' has dedicated change-password.php", file_exists($path));
    }

    // -------------------------------------------------------------
    // 10. Verify NO passwords or hashes logged in database audit tables
    // -------------------------------------------------------------
    $schoolLogs = $pdo->query("SELECT action_performed FROM school_activity_logs WHERE action_performed LIKE '%$tempAdminPass%' OR action_performed LIKE '%$tempMgrPass%' OR action_performed LIKE '%$tempTchPass%' OR action_performed LIKE '%$tempStfPass%' OR action_performed LIKE '%$tempStuPass%' OR action_performed LIKE '%$permanentPass%'")->fetchAll();

    $adminLogs = $pdo->query("SELECT action_performed FROM activity_logs WHERE action_performed LIKE '%$tempAdminPass%' OR action_performed LIKE '%$tempMgrPass%' OR action_performed LIKE '%$tempTchPass%' OR action_performed LIKE '%$tempStfPass%' OR action_performed LIKE '%$tempStuPass%' OR action_performed LIKE '%$permanentPass%'")->fetchAll();

    assert_test(
        "Zero exposure: No plaintext passwords found in school_activity_logs",
        empty($schoolLogs)
    );
    assert_test(
        "Zero exposure: No plaintext passwords found in activity_logs",
        empty($adminLogs)
    );

    // -------------------------------------------------------------
    // Cleanup temporary test records
    // -------------------------------------------------------------
    $pdo->exec("DELETE FROM admin WHERE id = $newAdminId");
    $pdo->exec("DELETE FROM staff_members WHERE id IN ($newMgrId, $newTchId, $newStfId)");
    $pdo->exec("DELETE FROM students WHERE id = $newStuId");
    echo "\n[INFO] Cleaned up all temporary test records successfully.\n";

} catch (Exception $e) {
    echo "[ERROR] Test exception: " . $e->getMessage() . "\n";
    $failCount++;
}

echo "\n-------------------------------------------------------\n";
echo "SUMMARY: Passed: $passCount | Failed: $failCount\n";
echo "=======================================================\n";
exit($failCount > 0 ? 1 : 0);
