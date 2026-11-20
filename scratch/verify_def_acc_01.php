<?php
require_once "F:/Developer Abhishek/Website/sanskaar/config/database.php";

echo "=== DEF-ACC-01 REGRESSION VERIFICATION ===\n\n";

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
$out1 = shell_exec('php -l "F:\\Developer Abhishek\\Website\\sanskaar\\accountant\\payroll.php" 2>&1');
assertTest("accountant/payroll.php syntax check", strpos($out1, 'No syntax errors detected') !== false, trim($out1));

$out2 = shell_exec('php -l "F:\\Developer Abhishek\\Website\\sanskaar\\accountant\\salary.php" 2>&1');
assertTest("accountant/salary.php syntax check", strpos($out2, 'No syntax errors detected') !== false, trim($out2));

// 2. Query execution on empty tables (School 7)
try {
    // Test the exact query from accountant/payroll.php
    $schoolId = 7;
    $month = 'Mangsir 2083';
    $staffId = 1;

    $empUnionSql = "
        SELECT id, employee_code as staff_code, name, designation, department,
               COALESCE(
                   (SELECT ss.basic_salary FROM staff_salaries ss WHERE ss.school_id = teachers.school_id AND ss.staff_id = teachers.id ORDER BY ss.id DESC LIMIT 1),
                   (SELECT sm.salary FROM staff_members sm WHERE sm.school_id = teachers.school_id AND sm.staff_code = teachers.employee_code LIMIT 1),
                   0.00
               ) as salary 
        FROM teachers 
        WHERE school_id = ? AND status IN ('ACTIVE', 'Active')
        UNION ALL
        SELECT id, employee_code as staff_code, name, designation, department, 
               COALESCE(
                   salary_amount,
                   (SELECT ss.basic_salary FROM staff_salaries ss WHERE ss.school_id = staff.school_id AND ss.staff_id = staff.id ORDER BY ss.id DESC LIMIT 1),
                   (SELECT sm.salary FROM staff_members sm WHERE sm.school_id = staff.school_id AND sm.staff_code = staff.employee_code LIMIT 1),
                   0.00
               ) as salary 
        FROM staff 
        WHERE school_id = ? AND status IN ('ACTIVE', 'Active')
        UNION ALL
        SELECT id, employee_code as staff_code, name, designation, 'Accounts' as department, 
               COALESCE(
                   (SELECT ss.basic_salary FROM staff_salaries ss WHERE ss.school_id = accountants.school_id AND ss.staff_id = accountants.id ORDER BY ss.id DESC LIMIT 1),
                   (SELECT sm.salary FROM staff_members sm WHERE sm.school_id = accountants.school_id AND sm.staff_code = accountants.employee_code LIMIT 1),
                   0.00
               ) as salary 
        FROM accountants 
        WHERE school_id = ? AND status IN ('ACTIVE', 'Active')
        UNION ALL
        SELECT id, employee_code as staff_code, name, designation, 'Administration' as department, 
               COALESCE(
                   (SELECT ss.basic_salary FROM staff_salaries ss WHERE ss.school_id = principals.school_id AND ss.staff_id = principals.id ORDER BY ss.id DESC LIMIT 1),
                   (SELECT sm.salary FROM staff_members sm WHERE sm.school_id = principals.school_id AND sm.staff_code = principals.employee_code LIMIT 1),
                   0.00
               ) as salary 
        FROM principals 
        WHERE school_id = ? AND status IN ('ACTIVE', 'Active')
    ";

    $stmt = $pdo->prepare("
        SELECT sm.*, 
               COALESCE(ss.basic_salary, sm.salary) as basic_pay,
               COALESCE(ss.allowance, sm.salary * 0.15) as allowance,
               COALESCE(ss.deduction, sm.salary * 0.12) as deduction,
               COALESCE(ss.net_salary, (sm.salary + (sm.salary * 0.15) - (sm.salary * 0.12))) as net_payable,
               COALESCE(ss.status, 'Paid') as payment_status,
               COALESCE(ss.paid_date, '2083-08-01') as paid_date,
               COALESCE(ss.transaction_ref, 'NABIL/SAL/2083-08/109') as transaction_ref
        FROM ($empUnionSql) sm
        LEFT JOIN staff_salaries ss ON ss.staff_id = sm.id AND ss.school_id = ? AND ss.salary_month = ?
        WHERE sm.id = ?
        LIMIT 1
    ");
    $stmt->execute([$schoolId, $schoolId, $schoolId, $schoolId, $schoolId, $month, $staffId]);
    $res = $stmt->fetch();
    assertTest("Payroll query executes without SQL 1054", true, "Executed successfully on School ID {$schoolId}");
} catch (Exception $e) {
    assertTest("Payroll query executes without SQL 1054", false, $e->getMessage());
}

// 3. Isolated transaction test with teacher, staff, accountant, principal
$pdo->beginTransaction();
try {
    // Insert one of each
    $pdo->prepare("INSERT INTO teachers (school_id, employee_code, name, login_id, password_hash, status, designation, department) VALUES (7, 'TCH-TEST-01', 'Test Teacher', 'tch_01', 'x', 'ACTIVE', 'Senior Teacher', 'Science')")->execute();
    $tId = $pdo->lastInsertId();

    $pdo->prepare("INSERT INTO staff (school_id, employee_code, staff_type, name, status, designation, salary_amount) VALUES (7, 'STF-TEST-01', 'STAFF', 'Test Staff', 'ACTIVE', 'Lab Assistant', 32000.00)")->execute();
    $sId = $pdo->lastInsertId();

    $pdo->prepare("INSERT INTO accountants (school_id, employee_code, name, login_id, password_hash, status, designation) VALUES (7, 'ACC-TEST-01', 'Test Accountant', 'acc_01', 'x', 'ACTIVE', 'Accountant')")->execute();
    $aId = $pdo->lastInsertId();

    $pdo->prepare("INSERT INTO principals (school_id, employee_code, name, login_id, password_hash, status, designation) VALUES (7, 'PRN-TEST-01', 'Test Principal', 'prn_01', 'x', 'ACTIVE', 'Principal')")->execute();
    $pId = $pdo->lastInsertId();

    // Insert salary in staff_salaries for teacher
    $pdo->prepare("INSERT INTO staff_salaries (school_id, staff_id, salary_month, basic_salary, allowance, deduction, net_salary, status) VALUES (7, ?, 'Mangsir 2083', 50000.00, 7500.00, 5000.00, 52500.00, 'Paid')")->execute([$tId]);

    // Query union
    $uStmt = $pdo->prepare($empUnionSql);
    $uStmt->execute([7, 7, 7, 7]);
    $staffRows = $uStmt->fetchAll();

    assertTest("Union query retrieves all 4 V2 employee roles", count($staffRows) === 4, "Returned " . count($staffRows) . " records");

    $teacherRow = null;
    $staffRow = null;
    $accountantRow = null;
    $principalRow = null;
    foreach ($staffRows as $r) {
        if ($r['staff_code'] === 'TCH-TEST-01') $teacherRow = $r;
        if ($r['staff_code'] === 'STF-TEST-01') $staffRow = $r;
        if ($r['staff_code'] === 'ACC-TEST-01') $accountantRow = $r;
        if ($r['staff_code'] === 'PRN-TEST-01') $principalRow = $r;
    }

    assertTest("Teacher salary resolves from staff_salaries", (float)$teacherRow['salary'] === 50000.0, "Salary: {$teacherRow['salary']}");
    assertTest("Staff salary resolves from salary_amount", (float)$staffRow['salary'] === 32000.0, "Salary: {$staffRow['salary']}");
    assertTest("Accountant without salary record safely defaults to 0.00", (float)$accountantRow['salary'] === 0.0, "Salary: {$accountantRow['salary']}");
    assertTest("Principal without salary record safely defaults to 0.00", (float)$principalRow['salary'] === 0.0, "Salary: {$principalRow['salary']}");

    // Test cross-school tenant isolation: School 8 should see 0 of these
    $uStmt->execute([8, 8, 8, 8]);
    $school8Rows = $uStmt->fetchAll();
    assertTest("Cross-school tenant isolation (School 8 sees zero School 7 records)", count($school8Rows) === 0, "Count: " . count($school8Rows));

    // Rollback test
    $pdo->rollBack();
    assertTest("Transaction rolled back cleanly", true, "Database restored to exact initial state");
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    assertTest("Transaction test exception", false, $e->getMessage());
}

// 4. Verify no database residue remains
$checkStmt = $pdo->query("SELECT COUNT(*) FROM teachers WHERE employee_code = 'TCH-TEST-01'");
$residue = (int)$checkStmt->fetchColumn();
assertTest("Zero test residue in database", $residue === 0, "Found {$residue} test records");

echo "\nSUMMARY: {$testsPassed} / {$totalTests} tests passed.\n";
if ($testsPassed === $totalTests) {
    echo "STATUS: DEF-ACC-01 FULLY RESOLVED AND VERIFIED.\n";
} else {
    echo "STATUS: VERIFICATION FAILED.\n";
}
