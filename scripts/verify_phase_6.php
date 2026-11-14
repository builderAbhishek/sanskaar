<?php
require_once __DIR__ . '/../admin/includes/db.php';

echo "=================================================================" . PHP_EOL;
echo " SANSKAAR ERP - PHASE 6 COMPREHENSIVE INDEPENDENT VERIFICATION  " . PHP_EOL;
echo "=================================================================" . PHP_EOL;

$allPassed = true;
$assertions = 0;
$passed = 0;

function assertCondition($name, $condition, &$assertions, &$passed, &$allPassed) {
    $assertions++;
    if ($condition) {
        $passed++;
        echo " [PASS] $name" . PHP_EOL;
    } else {
        $allPassed = false;
        echo " [FAIL] $name" . PHP_EOL;
    }
}

// -----------------------------------------------------------------------------
// Test Group 1: Database Counts & Schema Integrity
// -----------------------------------------------------------------------------
echo PHP_EOL . "--- Test Group 1: Database Counts & Schema Integrity ---" . PHP_EOL;

$adminRow = $pdo->query("SELECT * FROM admin WHERE email = 'admin@sanskaar.io'")->fetch(PDO::FETCH_ASSOC);
assertCondition("Admin account exists with email 'admin@sanskaar.io'", !empty($adminRow), $assertions, $passed, $allPassed);
assertCondition("Admin name is 'Abhishek Chaudhary'", ($adminRow['name'] ?? '') === 'Abhishek Chaudhary', $assertions, $passed, $allPassed);
assertCondition("Admin role is 'Platform_Admin'", ($adminRow['role'] ?? '') === 'Platform_Admin', $assertions, $passed, $allPassed);
assertCondition("Admin status is 'Active'", ($adminRow['status'] ?? '') === 'Active', $assertions, $passed, $allPassed);
assertCondition("Admin must_change_password is 0", (int)($adminRow['must_change_password'] ?? 1) === 0, $assertions, $passed, $allPassed);

$totalAdmins = (int)$pdo->query("SELECT COUNT(*) FROM admin")->fetchColumn();
assertCondition("Exactly 1 admin account exists in admin table", $totalAdmins === 1, $assertions, $passed, $allPassed);

$settingsCount = (int)$pdo->query("SELECT COUNT(*) FROM system_settings")->fetchColumn();
assertCondition("Exactly 10 system settings records preserved", $settingsCount === 10, $assertions, $passed, $allPassed);

$plansCount = (int)$pdo->query("SELECT COUNT(*) FROM subscription_plans")->fetchColumn();
assertCondition("Exactly 3 subscription tiers preserved", $plansCount === 3, $assertions, $passed, $allPassed);

$operationalTables = [
    'schools', 'staff_members', 'students', 'classes', 'sections', 'subjects',
    'payments', 'subscriptions', 'support_tickets', 'activity_logs', 'school_activity_logs',
    'homework', 'assignments', 'assignment_submissions', 'exams', 'exam_marks',
    'student_attendance', 'staff_attendance', 'fee_structures', 'fee_invoices'
];
foreach ($operationalTables as $t) {
    $c = (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    assertCondition("Operational table `$t` has exactly 0 records", $c === 0, $assertions, $passed, $allPassed);
}

// -----------------------------------------------------------------------------
// Helper: Authenticated Apache HTTP Client
// -----------------------------------------------------------------------------
$cookieFile = sys_get_temp_dir() . '/sanskaar_test_cookie_' . uniqid() . '.txt';

function httpGet($url, $cookieFile) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['status' => $status, 'body' => $body];
}

function httpLogin($cookieFile) {
    // 1. GET login page for CSRF
    $res = httpGet('http://localhost/admin/login.php', $cookieFile);
    $csrf = '';
    if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $res['body'], $m)) {
        $csrf = $m[1];
    }
    
    // 2. POST login credentials
    $ch = curl_init('http://localhost/admin/login.php');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'identifier' => 'admin@sanskaar.io',
        'password' => 'SanskaarAdmin2083#',
        'csrf_token' => $csrf
    ]));
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $status === 302;
}

$loginOk = httpLogin($cookieFile);
assertCondition("Main Admin can log in successfully via Apache HTTP", $loginOk, $assertions, $passed, $allPassed);

// -----------------------------------------------------------------------------
// Test Group 2: Dashboard Metrics & Zero States
// -----------------------------------------------------------------------------
echo PHP_EOL . "--- Test Group 2: Admin Dashboard (admin/index.php) Output Analysis ---" . PHP_EOL;

$dash = httpGet('http://localhost/admin/index.php', $cookieFile);
$dashHtml = $dash['body'];

assertCondition("Dashboard returns HTTP 200", $dash['status'] === 200, $assertions, $passed, $allPassed);
assertCondition("Dashboard renders with genuine 0 affiliated schools", strpos($dashHtml, '<span class="text-3xl font-black text-slate-900">0</span>') !== false, $assertions, $passed, $allPassed);
assertCondition("Dashboard renders with genuine 0 enrolled students", strpos($dashHtml, 'Across Nepal') === false && strpos($dashHtml, '0 Active') !== false, $assertions, $passed, $allPassed);
assertCondition("Dashboard renders with genuine रू 0 MRR", strpos($dashHtml, 'रू 0') !== false, $assertions, $passed, $allPassed);
assertCondition("Dashboard contains empty state for revenue chart", strpos($dashHtml, 'No Revenue Transactions Yet') !== false, $assertions, $passed, $allPassed);
assertCondition("Dashboard contains empty state for plan donut chart", strpos($dashHtml, 'No Tier Data Available') !== false, $assertions, $passed, $allPassed);
assertCondition("Dashboard contains empty state for affiliated schools table", strpos($dashHtml, 'No schools registered yet') !== false, $assertions, $passed, $allPassed);
assertCondition("Dashboard contains dynamic multi-tenant setup card", strpos($dashHtml, 'Platform Setup Ready') !== false, $assertions, $passed, $allPassed);

// Ensure no hardcoded fake metrics remain
assertCondition("No hardcoded '42' schools count in table header", strpos($dashHtml, 'View All (42)') === false, $assertions, $passed, $allPassed);
assertCondition("No hardcoded '1,482' students pilot school card", strpos($dashHtml, '1,482 students') === false, $assertions, $passed, $allPassed);
assertCondition("No hardcoded 'Kathmandu Valley Sec. School'", strpos($dashHtml, 'Kathmandu Valley Sec. School') === false, $assertions, $passed, $allPassed);
assertCondition("No hardcoded fake MRR array data in JS", strpos($dashHtml, '1150000, 1210000') === false, $assertions, $passed, $allPassed);
assertCondition("No hardcoded fake donut array [12, 22, 8] in JS", strpos($dashHtml, '[12, 22, 8]') === false, $assertions, $passed, $allPassed);

// -----------------------------------------------------------------------------
// Test Group 3: School Search & Filtering (admin/schools.php)
// -----------------------------------------------------------------------------
echo PHP_EOL . "--- Test Group 3: Server-Side Search & Filtering ---" . PHP_EOL;

// Check empty state
$schoolsEmpty = httpGet('http://localhost/admin/schools.php', $cookieFile);
$schoolsEmptyHtml = $schoolsEmpty['body'];

assertCondition("Empty schools directory displays 'No schools registered yet'", strpos($schoolsEmptyHtml, 'No schools registered yet') !== false, $assertions, $passed, $allPassed);

// Insert a temporary test school to test server-side prepared search
$pdo->exec("
    INSERT INTO schools (school_code, name, province, city, address, contact_person, phone, email, student_count, teacher_count, plan_id, plan_tier, monthly_billing_npr, monthly_billing, joined_date, status)
    VALUES ('EMIS-999', 'Himalayan Science Academy', 'Gandaki Province', 'Pokhara', 'Lakeside-6', 'Kiran Thapa', '9856012345', 'kiran@hsa.edu.np', 500, 35, 2, 'Professional', 35000.00, 35000.00, '2026-01-01', 'Active')
");
$testSchoolId = (int)$pdo->lastInsertId();

// Search test 1: by partial name
$res1 = httpGet('http://localhost/admin/schools.php?search=Himalayan', $cookieFile);
assertCondition("Search by partial name 'Himalayan' finds school", strpos($res1['body'], 'Himalayan Science Academy') !== false, $assertions, $passed, $allPassed);

// Search test 2: by school code
$res2 = httpGet('http://localhost/admin/schools.php?search=EMIS-999', $cookieFile);
assertCondition("Search by school code 'EMIS-999' finds school", strpos($res2['body'], 'Himalayan Science Academy') !== false, $assertions, $passed, $allPassed);

// Search test 3: by city (case-insensitive)
$res3 = httpGet('http://localhost/admin/schools.php?search=pokhara', $cookieFile);
assertCondition("Search by lowercase city 'pokhara' finds school", strpos($res3['body'], 'Himalayan Science Academy') !== false, $assertions, $passed, $allPassed);

// Search test 4: by contact person
$res4 = httpGet('http://localhost/admin/schools.php?search=Kiran', $cookieFile);
assertCondition("Search by contact person 'Kiran' finds school", strpos($res4['body'], 'Himalayan Science Academy') !== false, $assertions, $passed, $allPassed);

// Search test 5: by phone number
$res5 = httpGet('http://localhost/admin/schools.php?search=9856012345', $cookieFile);
assertCondition("Search by phone number '9856012345' finds school", strpos($res5['body'], 'Himalayan Science Academy') !== false, $assertions, $passed, $allPassed);

// Search test 6: combined search + province filter
$res6 = httpGet('http://localhost/admin/schools.php?search=Himalayan&province=Gandaki', $cookieFile);
assertCondition("Combined search + Gandaki filter finds school", strpos($res6['body'], 'Himalayan Science Academy') !== false, $assertions, $passed, $allPassed);

// Search test 7: search with mismatch province
$res7 = httpGet('http://localhost/admin/schools.php?search=Himalayan&province=Bagmati', $cookieFile);
assertCondition("Search with mismatch province displays empty message", strpos($res7['body'], 'No schools found') !== false, $assertions, $passed, $allPassed);

// Search test 8: non-existent keyword
$res8 = httpGet('http://localhost/admin/schools.php?search=NonExistentSchoolXYZ', $cookieFile);
assertCondition("Non-existent keyword displays 'No schools found matching “NonExistentSchoolXYZ”'", strpos($res8['body'], 'NonExistentSchoolXYZ') !== false && strpos($res8['body'], 'Clear Search') !== false, $assertions, $passed, $allPassed);

// Clean up temporary test school and reset auto-increment
$pdo->exec("DELETE FROM schools WHERE id = $testSchoolId");
$pdo->exec("ALTER TABLE schools AUTO_INCREMENT = 1");
echo "Cleaned up temporary test school record and reset AUTO_INCREMENT=1." . PHP_EOL;

// -----------------------------------------------------------------------------
// Test Group 4: School Details & 404 Validation (admin/school-details.php)
// -----------------------------------------------------------------------------
echo PHP_EOL . "--- Test Group 4: School Details & 404 Validation ---" . PHP_EOL;

// Test non-existent school ID (should return 404 status and error view)
$det404 = httpGet('http://localhost/admin/school-details.php?id=99999', $cookieFile);
assertCondition("Missing school ID ?id=99999 returns HTTP status 404", $det404['status'] === 404, $assertions, $passed, $allPassed);
assertCondition("Missing school renders 'School Not Found' view", strpos($det404['body'], 'School Not Found') !== false, $assertions, $passed, $allPassed);
assertCondition("Missing school does NOT redirect silently", strpos($det404['body'], 'Back to Schools Directory') !== false, $assertions, $passed, $allPassed);

// Test non-numeric ID
$detAbc = httpGet('http://localhost/admin/school-details.php?id=abc', $cookieFile);
assertCondition("Non-numeric school ID ?id=abc returns HTTP status 404", $detAbc['status'] === 404, $assertions, $passed, $allPassed);
assertCondition("Non-numeric school renders 'School Not Found' view", strpos($detAbc['body'], 'School Not Found') !== false, $assertions, $passed, $allPassed);

// -----------------------------------------------------------------------------
// Test Group 5: Zero-Data Re-Seeding Prevention
// -----------------------------------------------------------------------------
echo PHP_EOL . "--- Test Group 5: Zero-Data Re-Seeding Prevention ---" . PHP_EOL;

// Verify that loading dashboard, schools, and logins did not insert any rows
$schoolsAfter = (int)$pdo->query("SELECT COUNT(*) FROM schools")->fetchColumn();
$studentsAfter = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$staffAfter = (int)$pdo->query("SELECT COUNT(*) FROM staff_members")->fetchColumn();
$paymentsAfter = (int)$pdo->query("SELECT COUNT(*) FROM payments")->fetchColumn();

assertCondition("Schools count remains 0 after page loads", $schoolsAfter === 0, $assertions, $passed, $allPassed);
assertCondition("Students count remains 0 after page loads", $studentsAfter === 0, $assertions, $passed, $allPassed);
assertCondition("Staff members count remains 0 after page loads", $staffAfter === 0, $assertions, $passed, $allPassed);
assertCondition("Payments count remains 0 after page loads", $paymentsAfter === 0, $assertions, $passed, $allPassed);

// Clean up cookie file and reset test activity logs generated during test run
if (file_exists($cookieFile)) unlink($cookieFile);
$pdo->exec("DELETE FROM activity_logs");
$pdo->exec("ALTER TABLE activity_logs AUTO_INCREMENT = 1");

// -----------------------------------------------------------------------------
// Summary
// -----------------------------------------------------------------------------
echo PHP_EOL . "=================================================================" . PHP_EOL;
echo " VERIFICATION SUMMARY: $passed / $assertions ASSERTIONS PASSED" . PHP_EOL;
echo "=================================================================" . PHP_EOL;

if ($allPassed) {
    echo ">>> STATUS: ALL TESTS PASSED SUCCESSFULLY! (100% VERIFIED) <<<" . PHP_EOL;
    exit(0);
} else {
    echo ">>> STATUS: SOME TESTS FAILED! <<<" . PHP_EOL;
    exit(1);
}
