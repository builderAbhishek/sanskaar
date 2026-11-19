<?php
require_once __DIR__ . '/../config/database.php';

echo "====================================================\n";
echo "   SANSKAAR ERP - V2 DATABASE VALIDATION AUDIT\n";
echo "====================================================\n\n";

$validation = [];
$failed = 0;

function assert_test($label, $condition, $details = '') {
    global $validation, $failed;
    if ($condition) {
        echo "  [PASS] $label\n";
        $validation[$label] = ['status' => 'PASS', 'details' => $details];
    } else {
        echo "  [FAIL] $label - $details\n";
        $validation[$label] = ['status' => 'FAIL', 'details' => $details];
        $failed++;
    }
}

// 1. Verify schools record
$sch = $pdo->query("SELECT * FROM schools WHERE id = 7")->fetch(PDO::FETCH_ASSOC);
assert_test("School ID 7 preserved", (bool)$sch, $sch ? "Found: {$sch['name']} ({$sch['school_code']})" : "Not found");
assert_test("School 7 has V2 country_code 'NP'", ($sch['country_code'] ?? '') === 'NP');
assert_test("School 7 has V2 currency_code 'NPR'", ($sch['currency_code'] ?? '') === 'NPR');
assert_test("School 7 has V2 timezone 'Asia/Kathmandu'", ($sch['timezone'] ?? '') === 'Asia/Kathmandu');
assert_test("School 7 status is 'ACTIVE'", ($sch['status'] ?? '') === 'ACTIVE');
assert_test("School 7 contact details preserved", ($sch['contact_person'] ?? '') === 'Abhishek Chaudhary');

// 2. Verify admin record
$adm = $pdo->query("SELECT * FROM admin WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
assert_test("Admin ID 1 preserved", (bool)$adm, $adm ? "Found: {$adm['name']} ({$adm['email']})" : "Not found");
assert_test("Admin has V2 login_id 'admin@sanskaar.io'", ($adm['login_id'] ?? '') === 'admin@sanskaar.io');
assert_test("Admin status is 'ACTIVE'", ($adm['status'] ?? '') === 'ACTIVE');
assert_test("Admin password_hash valid format", strpos($adm['password_hash'] ?? '', '$2y$') === 0);

// 3. Verify managers record
$mgr = $pdo->query("SELECT * FROM managers WHERE id = 1 AND school_id = 7")->fetch(PDO::FETCH_ASSOC);
assert_test("Manager ID 1 in school 7 created", (bool)$mgr, $mgr ? "Found: {$mgr['name']} ({$mgr['employee_code']})" : "Not found");
assert_test("Manager employee_code is 'MGR-007'", ($mgr['employee_code'] ?? '') === 'MGR-007');
assert_test("Manager login_id is 'luckysingh955416@gmail.com'", ($mgr['login_id'] ?? '') === 'luckysingh955416@gmail.com');
assert_test("Manager password_hash preserved", strpos($mgr['password_hash'] ?? '', '$2y$') === 0);
assert_test("Manager must_change_password is 0", (int)($mgr['must_change_password'] ?? -1) === 0);
assert_test("Manager status is 'ACTIVE'", ($mgr['status'] ?? '') === 'ACTIVE');

// 4. Verify role tables exist
$roleTables = ['principals', 'teachers', 'accountants', 'staff', 'fee_invoice_items', 'fee_payments'];
foreach ($roleTables as $rt) {
    $exists = (int)$pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = '$dbName' AND TABLE_NAME = '$rt'")->fetchColumn() > 0;
    assert_test("Role table `$rt` exists", $exists);
}

// 5. Verify composite unique keys
$compKeys = [
    'classes' => 'uq_classes_school_id',
    'sections' => 'uq_sections_school_id',
    'subjects' => 'uq_subjects_school_id',
    'students' => 'uq_students_school_id',
    'fee_invoices' => 'uq_invoice_school_id',
    'exams' => 'uq_exams_school_id'
];
foreach ($compKeys as $tbl => $kName) {
    $kExists = (int)$pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = '$dbName' AND TABLE_NAME = '$tbl' AND INDEX_NAME = '$kName'")->fetchColumn() > 0;
    assert_test("Table `$tbl` has composite key `$kName`", $kExists);
}

// 6. Total tables count
$totalTables = (int)$pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = '$dbName' AND TABLE_TYPE = 'BASE TABLE'")->fetchColumn();
assert_test("Total database tables count updated (>= 62 tables)", $totalTables >= 62, "Current total: $totalTables");

echo "\n====================================================\n";
if ($failed === 0) {
    echo ">>> ALL VALIDATION CHECKS PASSED (100% SUCCESS) <<<\n";
} else {
    echo ">>> VALIDATION FAILED: $failed checks failed! <<<\n";
}
echo "====================================================\n";

file_put_contents('C:/Users/kkuma/.gemini/antigravity/brain/9cd0d7c4-953f-4014-9470-e759974a1724/scratch/v2_validation_summary.json', json_encode($validation, JSON_PRETTY_PRINT));
