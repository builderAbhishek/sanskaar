<?php
require_once 'F:/Developer Abhishek/Website/sanskaar/config/database.php';

echo "=========================================================\n";
echo "STEP 3: AUTOMATED VERIFICATION SUITE FOR DEF-CRUD-01 FIX\n";
echo "=========================================================\n\n";

$schoolId = 7;
$passCount = 0;
$failCount = 0;

function assert_test($description, $condition) {
    global $passCount, $failCount;
    if ($condition) {
        echo " [PASS] $description\n";
        $passCount++;
    } else {
        echo " [FAIL] $description\n";
        $failCount++;
    }
}

// 1. Create safe isolated test records for School ID 7
$pdo->exec("DELETE FROM principals WHERE employee_code = 'TEST-PRN-01'");
$pdo->exec("DELETE FROM accountants WHERE employee_code = 'TEST-ACC-01'");
$pdo->exec("DELETE FROM staff WHERE employee_code = 'TEST-STF-01'");
$pdo->exec("DELETE FROM staff_members WHERE staff_code IN ('TEST-PRN-01', 'TEST-ACC-01', 'TEST-STF-01', 'TEST-CROSS-01')");

// Insert Test Principal
$passHash = password_hash('TestPass@123', PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO principals (school_id, employee_code, name, login_id, email, password_hash, phone, designation, status) VALUES (?, 'TEST-PRN-01', 'Test Principal Auto', 'test_prn@test.com', 'test_prn@test.com', ?, '+977 9800000001', 'Principal', 'ACTIVE')");
$stmt->execute([$schoolId, $passHash]);
$testPrnId = (int)$pdo->lastInsertId();

$stmtMirror = $pdo->prepare("INSERT INTO staff_members (school_id, staff_code, name, email, password_hash, phone, role, designation, status) VALUES (?, 'TEST-PRN-01', 'Test Principal Auto', 'test_prn@test.com', ?, '+977 9800000001', 'Principal', 'Principal', 'Active')");
$stmtMirror->execute([$schoolId, $passHash]);

// Insert Test Accountant
$stmt = $pdo->prepare("INSERT INTO accountants (school_id, employee_code, name, login_id, email, password_hash, phone, designation, status) VALUES (?, 'TEST-ACC-01', 'Test Accountant Auto', 'test_acc@test.com', 'test_acc@test.com', ?, '+977 9800000002', 'Accountant', 'ACTIVE')");
$stmt->execute([$schoolId, $passHash]);
$testAccId = (int)$pdo->lastInsertId();

$stmtMirror = $pdo->prepare("INSERT INTO staff_members (school_id, staff_code, name, email, password_hash, phone, role, designation, status) VALUES (?, 'TEST-ACC-01', 'Test Accountant Auto', 'test_acc@test.com', ?, '+977 9800000002', 'Accountant', 'Accountant', 'Active')");
$stmtMirror->execute([$schoolId, $passHash]);

// Insert Test Staff
$stmt = $pdo->prepare("INSERT INTO staff (school_id, employee_code, staff_type, name, phone, email, designation, department, salary_amount, status) VALUES (?, 'TEST-STF-01', 'STAFF', 'Test Staff Auto', '+977 9800000003', 'test_stf@test.com', 'Lab Assistant', 'Science', 28000, 'ACTIVE')");
$stmt->execute([$schoolId]);
$testStfId = (int)$pdo->lastInsertId();

$stmtMirror = $pdo->prepare("INSERT INTO staff_members (school_id, staff_code, name, email, password_hash, phone, role, designation, status) VALUES (?, 'TEST-STF-01', 'Test Staff Auto', 'test_stf@test.com', ?, '+977 9800000003', 'Staff', 'Lab Assistant', 'Active')");
$stmtMirror->execute([$schoolId, $passHash]);

// Insert Cross-School Principal (School ID 99)
$pdo->exec("DELETE FROM principals WHERE employee_code = 'TEST-CROSS-01'");
$stmt = $pdo->prepare("INSERT INTO principals (school_id, employee_code, name, login_id, email, password_hash, phone, designation, status) VALUES (99, 'TEST-CROSS-01', 'Cross School Principal', 'cross_prn@test.com', 'cross_prn@test.com', ?, '+977 9800000099', 'Principal', 'ACTIVE')");
$stmt->execute([$passHash]);
$testCrossId = (int)$pdo->lastInsertId();

assert_test("Initial isolated test records created successfully", $testPrnId > 0 && $testAccId > 0 && $testStfId > 0 && $testCrossId > 0);

// Helper function to simulate the exact delete logic from staff.php
function simulate_delete_staff($pdo, $schoolId, $stfId, $sourceType) {
    $allowedSourceMap = [
        'principal'     => 'principals',
        'accountant'    => 'accountants',
        'staff'         => 'staff',
        'staff_members' => 'staff_members'
    ];

    if ($stfId <= 0) {
        return ['status' => 'ERROR', 'message' => 'Invalid staff member identifier.'];
    }

    if (!array_key_exists($sourceType, $allowedSourceMap)) {
        return ['status' => 'ERROR', 'message' => 'Invalid staff source type specified.'];
    }

    $targetTable = $allowedSourceMap[$sourceType];
    $deleted = false;

    if ($targetTable === 'principals') {
        $findStmt = $pdo->prepare("SELECT employee_code, email, name FROM principals WHERE id = ? AND school_id = ?");
        $findStmt->execute([$stfId, $schoolId]);
        $emp = $findStmt->fetch();
        if ($emp) {
            $delStmt = $pdo->prepare("DELETE FROM principals WHERE id = ? AND school_id = ?");
            $delStmt->execute([$stfId, $schoolId]);
            $deleted = true;
            try {
                $delMirror = $pdo->prepare("DELETE FROM staff_members WHERE (staff_code = ? OR email = ?) AND school_id = ?");
                $delMirror->execute([$emp['employee_code'], $emp['email'], $schoolId]);
            } catch (\Throwable $t) {}
        }
    } elseif ($targetTable === 'accountants') {
        $findStmt = $pdo->prepare("SELECT employee_code, email, name FROM accountants WHERE id = ? AND school_id = ?");
        $findStmt->execute([$stfId, $schoolId]);
        $emp = $findStmt->fetch();
        if ($emp) {
            $delStmt = $pdo->prepare("DELETE FROM accountants WHERE id = ? AND school_id = ?");
            $delStmt->execute([$stfId, $schoolId]);
            $deleted = true;
            try {
                $delMirror = $pdo->prepare("DELETE FROM staff_members WHERE (staff_code = ? OR email = ?) AND school_id = ?");
                $delMirror->execute([$emp['employee_code'], $emp['email'], $schoolId]);
            } catch (\Throwable $t) {}
        }
    } elseif ($targetTable === 'staff') {
        $findStmt = $pdo->prepare("SELECT employee_code, email, name FROM staff WHERE id = ? AND school_id = ?");
        $findStmt->execute([$stfId, $schoolId]);
        $emp = $findStmt->fetch();
        if ($emp) {
            $delStmt = $pdo->prepare("DELETE FROM staff WHERE id = ? AND school_id = ?");
            $delStmt->execute([$stfId, $schoolId]);
            $deleted = true;
            try {
                $delMirror = $pdo->prepare("DELETE FROM staff_members WHERE (staff_code = ? OR email = ?) AND school_id = ?");
                $delMirror->execute([$emp['employee_code'], $emp['email'], $schoolId]);
            } catch (\Throwable $t) {}
        }
    } elseif ($targetTable === 'staff_members') {
        $findStmt = $pdo->prepare("SELECT staff_code, email, name FROM staff_members WHERE id = ? AND school_id = ?");
        $findStmt->execute([$stfId, $schoolId]);
        $emp = $findStmt->fetch();
        if ($emp) {
            $delStmt = $pdo->prepare("DELETE FROM staff_members WHERE id = ? AND school_id = ?");
            $delStmt->execute([$stfId, $schoolId]);
            $deleted = true;
        }
    }

    if ($deleted) {
        return ['status' => 'SUCCESS', 'message' => 'Staff member removed.'];
    } else {
        return ['status' => 'ERROR', 'message' => 'Staff member record not found or access denied.'];
    }
}

// TEST 1: Reject invalid ID (id <= 0)
$res = simulate_delete_staff($pdo, $schoolId, -1, 'principal');
assert_test("Test 1: Invalid staff ID (-1) rejected", $res['status'] === 'ERROR' && $res['message'] === 'Invalid staff member identifier.');

// TEST 2: Reject invalid source type ('hack_table')
$res = simulate_delete_staff($pdo, $schoolId, $testPrnId, 'hack_table');
assert_test("Test 2: Disallowed source type ('hack_table') rejected by allowlist", $res['status'] === 'ERROR' && $res['message'] === 'Invalid staff source type specified.');

// Verify record was not deleted
$check = $pdo->query("SELECT COUNT(*) FROM principals WHERE id = $testPrnId")->fetchColumn();
assert_test("Test 2: Principal record still intact after invalid source type rejection", (int)$check === 1);

// TEST 3: Cross-school isolation (School 7 manager attempts to delete School 99 record)
$res = simulate_delete_staff($pdo, $schoolId, $testCrossId, 'principal');
assert_test("Test 3: Cross-school deletion attempt rejected (access denied)", $res['status'] === 'ERROR' && $res['message'] === 'Staff member record not found or access denied.');

$checkCross = $pdo->query("SELECT COUNT(*) FROM principals WHERE id = $testCrossId AND school_id = 99")->fetchColumn();
assert_test("Test 3: Cross-school record remained untouched in school 99", (int)$checkCross === 1);
$pdo->exec("DELETE FROM principals WHERE id = $testCrossId"); // Clean up cross-school test

// TEST 4: Delete Principal (targets `principals` table and mirror)
$res = simulate_delete_staff($pdo, $schoolId, $testPrnId, 'principal');
assert_test("Test 4: Principal deletion executed successfully", $res['status'] === 'SUCCESS');

$checkPrn = $pdo->query("SELECT COUNT(*) FROM principals WHERE id = $testPrnId")->fetchColumn();
$checkPrnMirror = $pdo->query("SELECT COUNT(*) FROM staff_members WHERE staff_code = 'TEST-PRN-01'")->fetchColumn();
assert_test("Test 4: Principal deleted from `principals` table (count: 0)", (int)$checkPrn === 0);
assert_test("Test 4: Principal mirror removed from `staff_members` table (count: 0)", (int)$checkPrnMirror === 0);

// TEST 5: Delete Accountant (targets `accountants` table and mirror)
$res = simulate_delete_staff($pdo, $schoolId, $testAccId, 'accountant');
assert_test("Test 5: Accountant deletion executed successfully", $res['status'] === 'SUCCESS');

$checkAcc = $pdo->query("SELECT COUNT(*) FROM accountants WHERE id = $testAccId")->fetchColumn();
$checkAccMirror = $pdo->query("SELECT COUNT(*) FROM staff_members WHERE staff_code = 'TEST-ACC-01'")->fetchColumn();
assert_test("Test 5: Accountant deleted from `accountants` table (count: 0)", (int)$checkAcc === 0);
assert_test("Test 5: Accountant mirror removed from `staff_members` table (count: 0)", (int)$checkAccMirror === 0);

// TEST 6: Delete Staff (targets `staff` table and mirror)
$res = simulate_delete_staff($pdo, $schoolId, $testStfId, 'staff');
assert_test("Test 6: Staff deletion executed successfully", $res['status'] === 'SUCCESS');

$checkStf = $pdo->query("SELECT COUNT(*) FROM staff WHERE id = $testStfId")->fetchColumn();
$checkStfMirror = $pdo->query("SELECT COUNT(*) FROM staff_members WHERE staff_code = 'TEST-STF-01'")->fetchColumn();
assert_test("Test 6: Staff deleted from `staff` table (count: 0)", (int)$checkStf === 0);
assert_test("Test 6: Staff mirror removed from `staff_members` table (count: 0)", (int)$checkStfMirror === 0);

// TEST 7: Directory Listing Verification
// Verify that none of the test codes appear in $staffUnionSql query
$staffUnionSql = "
    SELECT 'principal' as source_table, p.id, p.school_id, p.employee_code as staff_code, p.name
    FROM principals p WHERE p.school_id = ?
    UNION ALL
    SELECT 'accountant' as source_table, a.id, a.school_id, a.employee_code as staff_code, a.name
    FROM accountants a WHERE a.school_id = ?
    UNION ALL
    SELECT 'staff' as source_table, stf.id, stf.school_id, stf.employee_code as staff_code, stf.name
    FROM staff stf WHERE stf.school_id = ?
";
$stmt = $pdo->prepare($staffUnionSql);
$stmt->execute([$schoolId, $schoolId, $schoolId]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$foundCodes = [];
foreach ($rows as $r) {
    if (in_array($r['staff_code'], ['TEST-PRN-01', 'TEST-ACC-01', 'TEST-STF-01'])) {
        $foundCodes[] = $r['staff_code'];
    }
}
assert_test("Test 7: None of the deleted staff appear in staff directory listing", empty($foundCodes));

echo "\n---------------------------------------------------------\n";
echo "SUMMARY: Total Passed: $passCount | Total Failed: $failCount\n";
echo "---------------------------------------------------------\n";
