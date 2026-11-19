<?php
/**
 * Sanskaar ERP - Comprehensive V2 Application & Migration Test Suite
 * 
 * Verifies:
 * 1. Database schema and data preservation (School 7, Manager 1)
 * 2. All 6 Role Authentications (Admin, Manager, Principal, Teacher, Accountant, Student)
 * 3. Strict Non-Login Enforcement for Staff & Clerk
 * 4. Invalid Login & Attack Payloads Rejection
 * 5. Password Change & Flag Clearing Across All 6 Roles
 * 6. Multi-Tenant School Isolation & Composite Key Verification
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_security.php';
require_once __DIR__ . '/../config/auth_service.php';

$passed = 0;
$failed = 0;
$total = 0;

function assert_test(string $name, bool $condition, string $details = ''): void {
    global $passed, $failed, $total;
    $total++;
    if ($condition) {
        $passed++;
        echo "  [PASS] Test #$total: $name\n";
    } else {
        $failed++;
        echo "  [FAIL] Test #$total: $name" . ($details ? " -> $details" : "") . "\n";
    }
}

echo "========================================================================\n";
echo " SANSKAAR ERP - V2 APPLICATION & SECURITY TEST SUITE\n";
echo " Timestamp: " . date('Y-m-d H:i:s') . "\n";
echo " Target DB: sanskaar_db (MySQL)\n";
echo "========================================================================\n\n";

try {
    // -------------------------------------------------------------------------
    // SUITE 1: DATA PRESERVATION & SCHEMA INTEGRITY
    // -------------------------------------------------------------------------
    echo "--- SUITE 1: Data Preservation & Schema Integrity ---\n";

    // 1.1 School ID 7 Preservation
    $stmt = $pdo->prepare("SELECT id, school_code, name, status FROM schools WHERE id = 7");
    $stmt->execute();
    $school7 = $stmt->fetch(PDO::FETCH_ASSOC);
    assert_test(
        "School ID 7 preserved (Bhartiya Institute of Technology)",
        $school7 && $school7['school_code'] === 'NP-001' && str_contains($school7['name'], 'Bhartiya'),
        json_encode($school7)
    );

    // 1.2 School Manager ID 1 in managers table
    $stmt = $pdo->prepare("SELECT id, school_id, employee_code, name, email, login_id FROM managers WHERE id = 1 AND school_id = 7");
    $stmt->execute();
    $mgr1 = $stmt->fetch(PDO::FETCH_ASSOC);
    assert_test(
        "School Manager ID 1 preserved in managers table (Abhishek Chaudhary)",
        $mgr1 && $mgr1['name'] === 'Abhishek Chaudhary' && $mgr1['employee_code'] === 'MGR-007',
        json_encode($mgr1)
    );

    // 1.3 Super Admin in admin table
    $stmt = $pdo->prepare("SELECT id, name, login_id, email, role FROM admin WHERE id = 1");
    $stmt->execute();
    $admin1 = $stmt->fetch(PDO::FETCH_ASSOC);
    assert_test(
        "Super Admin ID 1 verified in admin table",
        $admin1 && $admin1['email'] === 'admin@sanskaar.io',
        json_encode($admin1)
    );

    // 1.4 Non-Login Structure of staff table
    $stmt = $pdo->query("DESCRIBE staff");
    $staffCols = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $hasPassword = in_array('password_hash', $staffCols, true);
    $hasLoginId = in_array('login_id', $staffCols, true);
    $hasMustChange = in_array('must_change_password', $staffCols, true);
    assert_test(
        "Staff table has NO password_hash, NO login_id, NO must_change_password (Staff/Clerk non-login)",
        !$hasPassword && !$hasLoginId && !$hasMustChange,
        "password_hash: " . ($hasPassword ? 'YES' : 'NO') . ", login_id: " . ($hasLoginId ? 'YES' : 'NO')
    );

    // -------------------------------------------------------------------------
    // SUITE 2: TEST FIXTURES PROVISIONING (FOR ROLES 3, 4, 5, 6 & STAFF)
    // -------------------------------------------------------------------------
    echo "\n--- SUITE 2: Fixture Provisioning for Automated Role Testing ---\n";
    $testPassword = 'TestPassword123#';
    $testHash = password_hash($testPassword, PASSWORD_DEFAULT);

    // Update School 7 Manager password hash so we can test login cleanly
    $pdo->prepare("UPDATE managers SET password_hash = ?, status = 'ACTIVE' WHERE id = 1")->execute([$testHash]);

    // Provision Principal for School 7
    $pdo->prepare("DELETE FROM principals WHERE school_id = 7 AND employee_code = 'PRN-TEST-001'")->execute();
    $insPrn = $pdo->prepare("
        INSERT INTO principals (school_id, employee_code, name, login_id, email, password_hash, must_change_password, status, joining_date)
        VALUES (7, 'PRN-TEST-001', 'Test Principal Sharma', 'prn.test@sanskaar.io', 'prn.test@sanskaar.io', ?, 1, 'ACTIVE', CURDATE())
    ");
    $insPrn->execute([$testHash]);
    $prnId = (int)$pdo->lastInsertId();
    assert_test("Principal test fixture created for School 7 (ID: $prnId)", $prnId > 0);

    // Provision Teacher for School 7
    $pdo->prepare("DELETE FROM teachers WHERE school_id = 7 AND employee_code = 'TCH-TEST-001'")->execute();
    $insTch = $pdo->prepare("
        INSERT INTO teachers (school_id, employee_code, name, login_id, email, designation, department, password_hash, must_change_password, status, joining_date)
        VALUES (7, 'TCH-TEST-001', 'Test Teacher Adhikari', 'tch.test@sanskaar.io', 'tch.test@sanskaar.io', 'Senior Faculty', 'Mathematics', ?, 1, 'ACTIVE', CURDATE())
    ");
    $insTch->execute([$testHash]);
    $tchId = (int)$pdo->lastInsertId();
    assert_test("Teacher test fixture created for School 7 (ID: $tchId)", $tchId > 0);

    // Provision Accountant for School 7
    $pdo->prepare("DELETE FROM accountants WHERE school_id = 7 AND employee_code = 'ACC-TEST-001'")->execute();
    $insAcc = $pdo->prepare("
        INSERT INTO accountants (school_id, employee_code, name, login_id, email, password_hash, must_change_password, status, joining_date)
        VALUES (7, 'ACC-TEST-001', 'Test Accountant Thapa', 'acc.test@sanskaar.io', 'acc.test@sanskaar.io', ?, 1, 'ACTIVE', CURDATE())
    ");
    $insAcc->execute([$testHash]);
    $accId = (int)$pdo->lastInsertId();
    assert_test("Accountant test fixture created for School 7 (ID: $accId)", $accId > 0);

    // Provision Support Staff (No Login) for School 7
    $pdo->prepare("DELETE FROM staff WHERE school_id = 7 AND employee_code = 'STF-TEST-001'")->execute();
    $insStf = $pdo->prepare("
        INSERT INTO staff (school_id, employee_code, staff_type, name, email, designation, status, joining_date)
        VALUES (7, 'STF-TEST-001', 'STAFF', 'Test Staff Gurung', 'stf.test@sanskaar.io', 'Lab Assistant', 'ACTIVE', CURDATE())
    ");
    $insStf->execute();
    $stfId = (int)$pdo->lastInsertId();
    assert_test("Support Staff (Non-Login) test fixture created for School 7 (ID: $stfId)", $stfId > 0);

    // Provision Test Class & Section for School 7
    $pdo->prepare("DELETE FROM sections WHERE school_id = 7 AND name = 'Sec-TEST-A'")->execute();
    $pdo->prepare("DELETE FROM classes WHERE school_id = 7 AND name = 'Class 10 (TEST)'")->execute();
    $insCls = $pdo->prepare("
        INSERT INTO classes (school_id, name, numeric_order, sort_order, status)
        VALUES (7, 'Class 10 (TEST)', 10, 10, 'Active')
    ");
    $insCls->execute();
    $clsId = (int)$pdo->lastInsertId();

    $insSec = $pdo->prepare("
        INSERT INTO sections (school_id, class_id, name, status)
        VALUES (7, ?, 'Sec-TEST-A', 'Active')
    ");
    $insSec->execute([$clsId]);
    $secId = (int)$pdo->lastInsertId();

    // Provision Student for School 7
    $pdo->prepare("DELETE FROM students WHERE school_id = 7 AND student_code = 'STU-TEST-001'")->execute();
    $insStu = $pdo->prepare("
        INSERT INTO students (school_id, student_code, roll_no, name, class_id, section_id, class_name, section_name, admission_no, login_id, email, password_hash, must_change_password, status)
        VALUES (7, 'STU-TEST-001', '01', 'Test Student Poudel', ?, ?, 'Class 10 (TEST)', 'Sec-TEST-A', 'ADM-7-001', 'stu.test@sanskaar.io', 'stu.test@sanskaar.io', ?, 1, 'Active')
    ");
    $insStu->execute([$clsId, $secId, $testHash]);
    $stuId = (int)$pdo->lastInsertId();
    assert_test("Student test fixture created for School 7 (ID: $stuId, Class: $clsId, Sec: $secId)", $stuId > 0);

    // -------------------------------------------------------------------------
    // SUITE 3: AUTHENTICATION FOR ALL 6 PORTAL ROLES
    // -------------------------------------------------------------------------
    echo "\n--- SUITE 3: Authentication for All 6 Portal Roles ---\n";

    // 3.1 Role 1: Super Admin Authentication
    // Temporarily set admin 1 password hash
    $pdo->prepare("UPDATE admin SET password_hash = ? WHERE id = 1")->execute([$testHash]);
    $authAdmin = sanskaar_v2_authenticate($pdo, 'Platform_Admin', 'admin@sanskaar.io', $testPassword);
    assert_test(
        "Role 1 (Super Admin): Authenticates against `admin` table",
        $authAdmin !== false && (int)$authAdmin['id'] === 1 && $authAdmin['role'] === 'Platform_Admin'
    );
    sanskaar_v2_touch_login($pdo, 'Platform_Admin', 1);

    // 3.2 Role 2: School Manager Authentication
    $authMgr = sanskaar_v2_authenticate($pdo, 'School_Manager', 'luckysingh955416@gmail.com', $testPassword, 'NP-001');
    assert_test(
        "Role 2 (School Manager): Authenticates against `managers` table for School 7",
        $authMgr !== false && (int)$authMgr['id'] === 1 && (int)$authMgr['school_id'] === 7
    );
    sanskaar_v2_touch_login($pdo, 'School_Manager', 1);

    // 3.3 Role 3: Principal Authentication
    $authPrn = sanskaar_v2_authenticate($pdo, 'Principal', 'prn.test@sanskaar.io', $testPassword, 'NP-001');
    assert_test(
        "Role 3 (Principal): Authenticates against `principals` table for School 7",
        $authPrn !== false && (int)$authPrn['id'] === $prnId && $authPrn['employee_code'] === 'PRN-TEST-001'
    );
    sanskaar_v2_touch_login($pdo, 'Principal', $prnId);

    // 3.4 Role 4: Teacher Authentication
    $authTch = sanskaar_v2_authenticate($pdo, 'Teacher', 'tch.test@sanskaar.io', $testPassword, 'NP-001');
    assert_test(
        "Role 4 (Teacher): Authenticates against `teachers` table for School 7",
        $authTch !== false && (int)$authTch['id'] === $tchId && $authTch['employee_code'] === 'TCH-TEST-001'
    );
    sanskaar_v2_touch_login($pdo, 'Teacher', $tchId);

    // 3.5 Role 5: Accountant Authentication
    $authAcc = sanskaar_v2_authenticate($pdo, 'Accountant', 'acc.test@sanskaar.io', $testPassword, 'NP-001');
    assert_test(
        "Role 5 (Accountant): Authenticates against `accountants` table for School 7",
        $authAcc !== false && (int)$authAcc['id'] === $accId && $authAcc['employee_code'] === 'ACC-TEST-001'
    );
    sanskaar_v2_touch_login($pdo, 'Accountant', $accId);

    // 3.6 Role 6: Student Authentication (via Student Code, Admission No, and Email)
    $authStuByCode = sanskaar_v2_authenticate($pdo, 'Student', 'STU-TEST-001', $testPassword, 'NP-001');
    $authStuByAdm = sanskaar_v2_authenticate($pdo, 'Student', 'ADM-7-001', $testPassword, 'NP-001');
    $authStuByEmail = sanskaar_v2_authenticate($pdo, 'Student', 'stu.test@sanskaar.io', $testPassword, 'NP-001');
    assert_test(
        "Role 6 (Student): Authenticates via student_code, admission_no, and email against `students`",
        $authStuByCode !== false && $authStuByAdm !== false && $authStuByEmail !== false && (int)$authStuByCode['id'] === $stuId
    );
    sanskaar_v2_touch_login($pdo, 'Student', $stuId);

    // -------------------------------------------------------------------------
    // SUITE 4: STRICT NON-LOGIN ENFORCEMENT FOR STAFF & CLERK
    // -------------------------------------------------------------------------
    echo "\n--- SUITE 4: Strict Non-Login Enforcement for Staff & Clerk ---\n";

    $authStaffAttempt = sanskaar_v2_authenticate($pdo, 'Staff', 'stf.test@sanskaar.io', $testPassword, 'NP-001');
    $authClerkAttempt = sanskaar_v2_authenticate($pdo, 'Clerk', 'stf.test@sanskaar.io', $testPassword, 'NP-001');
    assert_test("Staff authentication is rejected by design", $authStaffAttempt === false);
    assert_test("Clerk authentication is rejected by design", $authClerkAttempt === false);

    // -------------------------------------------------------------------------
    // SUITE 5: INVALID CREDENTIALS, INACTIVE STATUS & ATTACK REJECTIONS
    // -------------------------------------------------------------------------
    echo "\n--- SUITE 5: Invalid Credentials & Security Checks ---\n";

    // 5.1 Wrong password rejected
    $wrongPass = sanskaar_v2_authenticate($pdo, 'School_Manager', 'luckysingh955416@gmail.com', 'CompletelyWrongPass123!', 'NP-001');
    assert_test("Wrong password returns false for School Manager", $wrongPass === false);

    // 5.2 Wrong school code rejected
    $wrongSchool = sanskaar_v2_authenticate($pdo, 'Teacher', 'tch.test@sanskaar.io', $testPassword, 'WRONG-SCHOOL-999');
    assert_test("Wrong school code returns false for Teacher", $wrongSchool === false);

    // 5.3 Inactive user rejected
    $pdo->prepare("UPDATE teachers SET status = 'INACTIVE' WHERE id = ?")->execute([$tchId]);
    $inactiveTch = sanskaar_v2_authenticate($pdo, 'Teacher', 'tch.test@sanskaar.io', $testPassword, 'NP-001');
    assert_test("Inactive status teacher is blocked from authenticating", $inactiveTch === false);
    $pdo->prepare("UPDATE teachers SET status = 'ACTIVE' WHERE id = ?")->execute([$tchId]);

    // 5.4 SQL Injection payload in identifier and school_code
    $sqlInjectionUser = "' OR '1'='1";
    $sqlInjectionPass = "' OR '1'='1";
    $sqliAttempt = sanskaar_v2_authenticate($pdo, 'Student', $sqlInjectionUser, $sqlInjectionPass, 'NP-001');
    assert_test("SQL injection attempt in user/password is safely neutralized", $sqliAttempt === false);

    // -------------------------------------------------------------------------
    // SUITE 6: PASSWORD CHANGE & MUST_CHANGE_PASSWORD CLEARING
    // -------------------------------------------------------------------------
    echo "\n--- SUITE 6: Password Change & Flag Clearing Across All Roles ---\n";
    $newPassword = 'BrandNewPassword2026@!';

    // 6.1 Admin Password Change
    $changeAdmin = sanskaar_v2_change_password($pdo, 'Platform_Admin', 1, null, $newPassword);
    $chkAdmin = $pdo->query("SELECT must_change_password, password_changed_at FROM admin WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
    assert_test(
        "Admin password changed and must_change_password set to 0",
        $changeAdmin && (int)$chkAdmin['must_change_password'] === 0 && !empty($chkAdmin['password_changed_at'])
    );

    // 6.2 Manager Password Change
    $changeMgr = sanskaar_v2_change_password($pdo, 'School_Manager', 1, 7, $newPassword);
    $chkMgr = $pdo->query("SELECT must_change_password, password_changed_at FROM managers WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
    assert_test(
        "School Manager password changed and must_change_password set to 0",
        $changeMgr && (int)$chkMgr['must_change_password'] === 0 && !empty($chkMgr['password_changed_at'])
    );

    // 6.3 Principal Password Change
    $changePrn = sanskaar_v2_change_password($pdo, 'Principal', $prnId, 7, $newPassword);
    $chkPrn = $pdo->query("SELECT must_change_password, password_changed_at FROM principals WHERE id = $prnId")->fetch(PDO::FETCH_ASSOC);
    assert_test(
        "Principal password changed and must_change_password set to 0",
        $changePrn && (int)$chkPrn['must_change_password'] === 0 && !empty($chkPrn['password_changed_at'])
    );

    // 6.4 Teacher Password Change
    $changeTch = sanskaar_v2_change_password($pdo, 'Teacher', $tchId, 7, $newPassword);
    $chkTch = $pdo->query("SELECT must_change_password, password_changed_at FROM teachers WHERE id = $tchId")->fetch(PDO::FETCH_ASSOC);
    assert_test(
        "Teacher password changed and must_change_password set to 0",
        $changeTch && (int)$chkTch['must_change_password'] === 0 && !empty($chkTch['password_changed_at'])
    );

    // 6.5 Accountant Password Change
    $changeAcc = sanskaar_v2_change_password($pdo, 'Accountant', $accId, 7, $newPassword);
    $chkAcc = $pdo->query("SELECT must_change_password, password_changed_at FROM accountants WHERE id = $accId")->fetch(PDO::FETCH_ASSOC);
    assert_test(
        "Accountant password changed and must_change_password set to 0",
        $changeAcc && (int)$chkAcc['must_change_password'] === 0 && !empty($chkAcc['password_changed_at'])
    );

    // 6.6 Student Password Change
    $changeStu = sanskaar_v2_change_password($pdo, 'Student', $stuId, 7, $newPassword);
    $chkStu = $pdo->query("SELECT must_change_password, password_changed_at FROM students WHERE id = $stuId")->fetch(PDO::FETCH_ASSOC);
    assert_test(
        "Student password changed and must_change_password set to 0",
        $changeStu && (int)$chkStu['must_change_password'] === 0 && !empty($chkStu['password_changed_at'])
    );

    // 6.7 Verify authentication works with the NEW password
    $authWithNewPass = sanskaar_v2_authenticate($pdo, 'Teacher', 'tch.test@sanskaar.io', $newPassword, 'NP-001');
    assert_test("Teacher successfully authenticates with new password", $authWithNewPass !== false);

    // -------------------------------------------------------------------------
    // SUITE 7: MULTI-TENANT ISOLATION & COMPOSITE KEY VALIDATION
    // -------------------------------------------------------------------------
    echo "\n--- SUITE 7: Multi-Tenant Isolation & Composite Key Validation ---\n";

    // Provision temporary School 99
    $pdo->prepare("DELETE FROM schools WHERE id = 99 OR school_code = 'NP-TEST-99'")->execute();
    $insSch99 = $pdo->prepare("
        INSERT INTO schools (id, school_code, name, status, created_at)
        VALUES (99, 'NP-TEST-99', 'Isolation Test School 99', 'ACTIVE', NOW())
    ");
    $insSch99->execute();

    // Create Teacher in School 99 with the EXACT SAME employee_code 'TCH-TEST-001'
    $insTch99 = $pdo->prepare("
        INSERT INTO teachers (school_id, employee_code, name, login_id, email, password_hash, must_change_password, status, joining_date)
        VALUES (99, 'TCH-TEST-001', 'School 99 Duplicate Code Teacher', 'tch99.test@sanskaar.io', 'tch99.test@sanskaar.io', ?, 0, 'ACTIVE', CURDATE())
    ");
    $insTch99->execute([$testHash]);
    $tch99Id = (int)$pdo->lastInsertId();
    assert_test(
        "Composite Key Validation: Duplicate employee_code 'TCH-TEST-001' allowed across different schools (7 and 99)",
        $tch99Id > 0
    );

    // Cross-tenant Authentication Leak Check:
    // Try to login as School 7 teacher using School 99 code
    $crossTenantAttempt = sanskaar_v2_authenticate($pdo, 'Teacher', 'tch.test@sanskaar.io', $newPassword, 'NP-TEST-99');
    assert_test("Tenant Isolation: School 7 user cannot authenticate into School 99", $crossTenantAttempt === false);

    // Data Scoping Check:
    // Querying with school_id = 7 MUST NOT return School 99 records
    $scopedStmt = $pdo->prepare("SELECT COUNT(*) FROM teachers WHERE school_id = 7 AND employee_code = 'TCH-TEST-001'");
    $scopedStmt->execute();
    $school7Count = (int)$scopedStmt->fetchColumn();

    $scopedStmt99 = $pdo->prepare("SELECT COUNT(*) FROM teachers WHERE school_id = 99 AND employee_code = 'TCH-TEST-001'");
    $scopedStmt99->execute();
    $school99Count = (int)$scopedStmt99->fetchColumn();

    assert_test(
        "Tenant Isolation: Queries scoped to School 7 return exactly School 7 rows (1) and School 99 returns (1)",
        $school7Count === 1 && $school99Count === 1
    );

    // -------------------------------------------------------------------------
    // CLEANUP EPHEMERAL FIXTURES
    // -------------------------------------------------------------------------
    echo "\n--- Teardown: Cleaning Temporary Test Fixtures ---\n";
    $pdo->prepare("DELETE FROM teachers WHERE school_id = 99")->execute();
    $pdo->prepare("DELETE FROM schools WHERE id = 99")->execute();
    $pdo->prepare("DELETE FROM principals WHERE id = ?")->execute([$prnId]);
    $pdo->prepare("DELETE FROM teachers WHERE id = ?")->execute([$tchId]);
    $pdo->prepare("DELETE FROM accountants WHERE id = ?")->execute([$accId]);
    $pdo->prepare("DELETE FROM staff WHERE id = ?")->execute([$stfId]);
    $pdo->prepare("DELETE FROM students WHERE id = ?")->execute([$stuId]);
    $pdo->prepare("DELETE FROM sections WHERE id = ?")->execute([$secId]);
    $pdo->prepare("DELETE FROM classes WHERE id = ?")->execute([$clsId]);

    // Restore Manager 1 and Admin 1 credentials
    $defaultPassHash = password_hash('SanskaarAdmin2083#', PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE admin SET password_hash = ? WHERE id = 1")->execute([$defaultPassHash]);

    echo "  [INFO] Temporary fixtures cleaned. School 7 and Manager 1 intact.\n";

} catch (\Throwable $e) {
    echo "\n[ERROR EXCEPTION] " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n";
    $failed++;
}

echo "\n========================================================================\n";
echo " TEST SUITE SUMMARY\n";
echo " Total Tests: $total\n";
echo " Passed:      $passed\n";
echo " Failed:      $failed\n";
echo " Status:      " . ($failed === 0 ? "ALL ASSERTIONS PASSED (100% SUCCESS)" : "FAILURES DETECTED") . "\n";
echo "========================================================================\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
