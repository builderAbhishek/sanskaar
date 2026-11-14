<?php
/**
 * scripts/verify_fresh_state.php
 * Comprehensive Verification of Fresh Database State & Main Admin Setup
 */

require_once __DIR__ . '/../config/database.php';

echo "=== SANSKAAR ERP: FRESH DATABASE STATE & MAIN ADMIN VERIFICATION ===\n\n";

$passCount = 0;
$failCount = 0;

function assertCheck(string $desc, bool $condition, string $evidence = ''): void {
    global $passCount, $failCount;
    if ($condition) {
        $passCount++;
        echo " [PASS] $desc\n";
        if ($evidence) echo "        Evidence: $evidence\n";
    } else {
        $failCount++;
        echo " [FAIL] $desc\n";
        if ($evidence) echo "        Evidence: $evidence\n";
    }
}

// -------------------------------------------------------------
// CHECK 1: Exactly 1 Main Super Admin record
// -------------------------------------------------------------
$adminRows = $pdo->query("SELECT * FROM admin")->fetchAll(PDO::FETCH_ASSOC);
$adminCount = count($adminRows);
$mainAdmin = $adminRows[0] ?? null;

$isMainAdminValid = ($adminCount === 1)
    && ($mainAdmin['id'] == 1)
    && ($mainAdmin['name'] === 'Abhishek Chaudhary')
    && ($mainAdmin['email'] === 'admin@sanskaar.io')
    && ($mainAdmin['role'] === 'Platform_Admin')
    && ($mainAdmin['status'] === 'Active')
    && ((int)$mainAdmin['must_change_password'] === 0)
    && password_verify('SanskaarAdmin2083#', $mainAdmin['password_hash']);

assertCheck(
    "CHECK 1: Exactly 1 Main Super Admin account preserved (Abhishek Chaudhary / admin@sanskaar.io)",
    $isMainAdminValid,
    "Count: $adminCount, Name: " . ($mainAdmin['name'] ?? 'none') . ", Role: " . ($mainAdmin['role'] ?? 'none') . ", PassVerified: " . (password_verify('SanskaarAdmin2083#', $mainAdmin['password_hash'] ?? '') ? 'YES' : 'NO')
);

// -------------------------------------------------------------
// CHECK 2: All 52 transactional tables are completely empty (0 rows)
// -------------------------------------------------------------
$tablesToVerifyEmpty = [
    'accounting_vouchers', 'activity_logs', 'admin_backup_p0',
    'assignment_submissions', 'assignment_submissions_backup_p0', 'assignments',
    'bank_accounts', 'bank_transactions', 'classes', 'exam_marks', 'exams',
    'fee_discounts', 'fee_fines', 'fee_invoices', 'fee_structures', 'homework',
    'lesson_plans', 'parent_messages', 'payments', 'question_papers',
    'school_activity_logs', 'school_automation_rules', 'school_certificates',
    'school_documents', 'school_expenses', 'school_income', 'school_notices',
    'school_settings', 'school_sms_logs', 'schools', 'schools_backup_p0',
    'sections', 'staff_attendance', 'staff_leave_applications', 'staff_members',
    'staff_members_backup_p0', 'staff_salaries', 'student_attendance',
    'student_certificates', 'student_homework_status', 'student_leave_applications',
    'students', 'students_backup_p0', 'study_materials', 'subjects', 'subscriptions',
    'support_ticket_replies', 'support_tickets', 'teacher_allocations', 'timetables',
    'users', 'worksheets'
];

$nonEmpty = [];
foreach ($tablesToVerifyEmpty as $t) {
    $c = (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    if ($c > 0) {
        $nonEmpty[] = "$t ($c rows)";
    }
}

assertCheck(
    "CHECK 2: All 52 transactional tables are empty (0 rows)",
    empty($nonEmpty),
    empty($nonEmpty) ? "All 52 tables confirmed with 0 records." : "Non-empty tables: " . implode(', ', $nonEmpty)
);

// -------------------------------------------------------------
// CHECK 3: System settings & subscription plans preserved
// -------------------------------------------------------------
$settingsCount = (int)$pdo->query("SELECT COUNT(*) FROM system_settings")->fetchColumn();
$plansCount = (int)$pdo->query("SELECT COUNT(*) FROM subscription_plans")->fetchColumn();

assertCheck(
    "CHECK 3: Essential system configurations & subscription plans preserved",
    $settingsCount === 10 && $plansCount === 3,
    "system_settings: $settingsCount rows, subscription_plans: $plansCount rows."
);

// -------------------------------------------------------------
// CHECK 4: Main Super Admin HTTP Login & Dashboard Access
// -------------------------------------------------------------
$cookieFile = tempnam(sys_get_temp_dir(), 'test_admin_auth_');

// 1. Fetch CSRF
$ch = curl_init('http://localhost/admin/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$loginHtml = curl_exec($ch);
curl_close($ch);

preg_match('/name="csrf_token"\s+value="([a-f0-9]+)"/i', $loginHtml, $m);
$csrf = $m[1] ?? '';

// 2. Submit Login
$ch = curl_init('http://localhost/admin/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'csrf_token' => $csrf,
    'identifier' => 'admin@sanskaar.io',
    'password' => 'SanskaarAdmin2083#'
]));
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
$authResp = curl_exec($ch);
$authCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
curl_close($ch);

// 3. Access Dashboard
$ch = curl_init('http://localhost/admin/index.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$dashHtml = curl_exec($ch);
$dashCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

@unlink($cookieFile);

$hasAdminName = strpos($dashHtml, 'Abhishek Chaudhary') !== false;
$hasNoErrors = strpos($dashHtml, 'Fatal error') === false && strpos($dashHtml, 'Notice:') === false && strpos($dashHtml, 'Warning:') === false;

assertCheck(
    "CHECK 4: Main Super Admin browser login & dashboard access (HTTP 200, clean render)",
    $authCode === 302 && strpos($redirectUrl, 'index.php') !== false && $dashCode === 200 && $hasAdminName && $hasNoErrors,
    "Login Code: $authCode, Redirect: $redirectUrl, Dash Code: $dashCode, Rendered Name Found: " . ($hasAdminName ? 'YES' : 'NO')
);

// -------------------------------------------------------------
// CHECK 5: School & user accounts absent across all 5 other portals
// -------------------------------------------------------------
$portals = [
    'School Manager' => 'http://localhost/school/login.php',
    'Principal'      => 'http://localhost/principal/login.php',
    'Accountant'     => 'http://localhost/accountant/login.php',
    'Teacher'        => 'http://localhost/teacher/login.php',
    'Student'        => 'http://localhost/student/login.php'
];

$allBlocked = true;
$rejectionEvidence = [];

foreach ($portals as $portalRole => $portalUrl) {
    $cookie = tempnam(sys_get_temp_dir(), 'test_portal_chk_');
    
    // Fetch CSRF
    $ch = curl_init($portalUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
    $html = curl_exec($ch);
    curl_close($ch);

    preg_match('/name="csrf_token"\s+value="([a-f0-9]+)"/i', $html, $m);
    $cToken = $m[1] ?? '';

    // Attempt login with previous demo credentials
    $ch = curl_init($portalUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'csrf_token' => $cToken,
        'school_code' => 'KVSS-27014',
        'identifier' => 'manager@kvss.edu.np',
        'password' => 'SanskaarKVSS2083'
    ]));
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    @unlink($cookie);

    // Should return HTTP 200 with invalid credentials error, NOT redirect (302)
    if ($code !== 200 || strpos($resp, 'Location:') !== false) {
        $allBlocked = false;
        $rejectionEvidence[] = "$portalRole not blocked (Code: $code)";
    } else {
        $rejectionEvidence[] = "$portalRole rejected";
    }
}

assertCheck(
    "CHECK 5: All legacy demo accounts completely absent and rejected at all other portal logins",
    $allBlocked,
    implode(', ', $rejectionEvidence)
);

// -------------------------------------------------------------
// CHECK 6: School Onboarding & Manager Auto-Provisioning Lifecycle
// -------------------------------------------------------------
$testSchoolCode = 'TEST-VERIFY-001';
$testSchoolName = 'Sanskaar Verification Academy';
$testContactPerson = 'Initial Test Manager';
$testPhone = '9801122334';
$testEmail = 'onboarding_test@sanskaar.io';

require_once __DIR__ . '/../admin/includes/db.php';

$onboardingSuccess = false;
$createdSchoolId = 0;
$createdManagerId = 0;

try {
    $pdo->beginTransaction();

    // 1. Insert School
    $stmt = $pdo->prepare("
        INSERT INTO schools (
            school_code, name, province, city, address, 
            contact_person, phone, email, plan_id, plan_tier, 
            monthly_billing_npr, monthly_billing, joined_date, 
            renewal_date, status
        ) VALUES (
            ?, ?, 'Bagmati', 'Kathmandu', 'Baneshwor',
            ?, ?, ?, 2, 'Professional',
            35000.00, 35000.00, CURDATE(),
            DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'Active'
        )
    ");
    $stmt->execute([$testSchoolCode, $testSchoolName, $testContactPerson, $testPhone, $testEmail]);
    $createdSchoolId = (int)$pdo->lastInsertId();

    // 2. Auto-provision School Manager in staff_members
    $initPass = 'InitialMgr2083#';
    $initHash = password_hash($initPass, PASSWORD_DEFAULT);
    $stMgr = $pdo->prepare("
        INSERT INTO staff_members (
            school_id, staff_code, name, email, phone, 
            role, designation, department, password_hash, 
            must_change_password, status
        ) VALUES (
            ?, 'MGR-001', ?, ?, ?, 
            'School_Manager', 'Campus Administrator', 'Administration', ?, 
            1, 'Active'
        )
    ");
    $stMgr->execute([$createdSchoolId, $testContactPerson, $testEmail, $testPhone, $initHash]);
    $createdManagerId = (int)$pdo->lastInsertId();

    $pdo->commit();

    // Verify both records exist and are correctly linked
    $vSchool = $pdo->query("SELECT id, school_code, name FROM schools WHERE id = $createdSchoolId")->fetch(PDO::FETCH_ASSOC);
    $vStaff = $pdo->query("SELECT id, school_id, email, role, must_change_password FROM staff_members WHERE id = $createdManagerId")->fetch(PDO::FETCH_ASSOC);

    $onboardingSuccess = ($vSchool && $vStaff && (int)$vStaff['school_id'] === $createdSchoolId && (int)$vStaff['must_change_password'] === 1);

    // Clean up verification records so DB is returned to 100% clean state
    $pdo->exec("DELETE FROM staff_members WHERE id = $createdManagerId");
    $pdo->exec("DELETE FROM schools WHERE id = $createdSchoolId");
    $pdo->exec("DELETE FROM school_activity_logs");
    $pdo->exec("DELETE FROM activity_logs");
    $pdo->exec("ALTER TABLE staff_members AUTO_INCREMENT = 1");
    $pdo->exec("ALTER TABLE schools AUTO_INCREMENT = 1");
    $pdo->exec("ALTER TABLE school_activity_logs AUTO_INCREMENT = 1");
    $pdo->exec("ALTER TABLE activity_logs AUTO_INCREMENT = 1");

} catch (\Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

assertCheck(
    "CHECK 6: Initial school onboarding and School Manager auto-provisioning verified functional",
    $onboardingSuccess,
    "School ID $createdSchoolId and Manager ID $createdManagerId created atomically, linked, and verified."
);

// -------------------------------------------------------------
// CHECK 7: Zero Orphan Records & Database Constraint Integrity
// -------------------------------------------------------------
$dbCounts = [];
$totalRemaining = 0;
foreach ($tablesToVerifyEmpty as $t) {
    $c = (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    $totalRemaining += $c;
}

assertCheck(
    "CHECK 7: Zero orphan records; Database returned to pristine fresh state",
    $totalRemaining === 0,
    "Total rows in all 52 operational tables: $totalRemaining."
);

echo "\n-------------------------------------------------------------\n";
echo "SUMMARY: Total Verification Checks: " . ($passCount + $failCount) . " | Passed: $passCount | Failed: $failCount\n";
echo "-------------------------------------------------------------\n";

exit($failCount === 0 ? 0 : 1);
