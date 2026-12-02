<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/db.php';

admin_auth_check();

$activeNav = 'schools';
$pageTitle = 'Affiliated Schools';
$breadcrumb = 'Admin SaaS';

// CSRF Token Initialization
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// Helper for date validation
if (!function_exists('isValidDate')) {
    function isValidDate($date) {
        if (!$date) return false;
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}

// Helper to auto-generate sequential school code: NP-01, NP-02, NP-03...
if (!function_exists('generateNextSchoolCode')) {
    function generateNextSchoolCode(PDO $pdo): string {
        $stmt = $pdo->query("
            SELECT school_code
            FROM schools
            WHERE school_code REGEXP '^NP-[0-9]+$'
        ");
        $codes = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $maxNumber = 0;
        foreach ($codes as $code) {
            if (preg_match('/^NP-(\d+)$/', (string)$code, $matches)) {
                $num = (int)$matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $nextNumber = $maxNumber + 1;
        return 'NP-' . str_pad((string)$nextNumber, 2, '0', STR_PAD_LEFT);
    }
}

// Helper to generate manager employee_code like: NP01/MGR/01
if (!function_exists('generateManagerEmployeeCode')) {
    function generateManagerEmployeeCode(PDO $pdo, int $schoolId, string $schoolCode): string {
        $cleanCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $schoolCode));
        if ($cleanCode === '') {
            $cleanCode = 'SCH' . $schoolId;
        }

        $prefix = $cleanCode . '/MGR/';
        $maxSeq = 0;

        try {
            $stmt = $pdo->prepare("SELECT employee_code FROM managers WHERE school_id = ? AND employee_code LIKE ?");
            $stmt->execute([$schoolId, $prefix . '%']);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $code) {
                if (preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', (string)$code, $m)) {
                    $maxSeq = max($maxSeq, (int)$m[1]);
                }
            }
        } catch (\Throwable $t) {}

        try {
            $stmt2 = $pdo->prepare("SELECT staff_code FROM staff_members WHERE school_id = ? AND staff_code LIKE ?");
            $stmt2->execute([$schoolId, $prefix . '%']);
            foreach ($stmt2->fetchAll(PDO::FETCH_COLUMN) as $code) {
                if (preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', (string)$code, $m)) {
                    $maxSeq = max($maxSeq, (int)$m[1]);
                }
            }
        } catch (\Throwable $t) {}

        $nextSeq = str_pad((string)($maxSeq + 1), 2, '0', STR_PAD_LEFT);
        return $prefix . $nextSeq;
    }
}

// -----------------------------------------------------------------------------
// POST Request Handlers: CRUD Operations for Schools
// -----------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    // Verify CSRF token
    if (!hash_equals($_SESSION['csrf_token'], $postedCsrf)) {
        admin_flash('error', 'Security validation failed (Invalid CSRF token). Please try again.');
        admin_redirect('schools.php');
    }

    // 1. ONBOARD / CREATE SCHOOL
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $province = trim($_POST['province'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $address = trim($_POST['address'] ?? '');

        // Primary Contact
        $contactPerson = trim($_POST['contact_person'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');

        // Finance Contact
        $financeContact = trim($_POST['finance_contact'] ?? '');
        $financePhone = trim($_POST['finance_phone'] ?? '');
        $financeEmail = trim($_POST['finance_email'] ?? '');

        // IT Contact
        $itContact = trim($_POST['it_contact'] ?? '');
        $itPhone = trim($_POST['it_phone'] ?? '');
        $itEmail = trim($_POST['it_email'] ?? '');

        // Statistics
        $studentCount = max(0, (int)($_POST['student_count'] ?? 0));
        $teacherCount = max(0, (int)($_POST['teacher_count'] ?? 0));

        // Subscription & Billing
        $planId = !empty($_POST['plan_id']) ? (int)$_POST['plan_id'] : null;
        $planTier = trim($_POST['plan_tier'] ?? '');
        $monthlyBillingNpr = max(0, (float)($_POST['monthly_billing_npr'] ?? 0));
        $monthlyBilling = (isset($_POST['monthly_billing']) && $_POST['monthly_billing'] !== '')
            ? max(0, (float)$_POST['monthly_billing'])
            : $monthlyBillingNpr;

        // Dates
        $joinedDate = !empty($_POST['joined_date']) && isValidDate($_POST['joined_date']) ? $_POST['joined_date'] : date('Y-m-d');
        $renewalDate = !empty($_POST['renewal_date']) && isValidDate($_POST['renewal_date']) ? $_POST['renewal_date'] : null;

        // Status
        $validStatuses = ['Active', 'Suspended', 'Inactive', 'Prospect'];
        $status = in_array($_POST['status'] ?? '', $validStatuses, true) ? $_POST['status'] : 'Active';

        // Always generate NP-01, NP-02, NP-03... on server side
        $schoolCode = generateNextSchoolCode($pdo);

        // Validations
        if ($name === '') {
            admin_flash('error', 'School Name is a mandatory required field.');
            admin_redirect('schools.php');
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            admin_flash('error', 'Primary school contact email format is invalid.');
            admin_redirect('schools.php');
        }
        if ($financeEmail !== '' && !filter_var($financeEmail, FILTER_VALIDATE_EMAIL)) {
            admin_flash('error', 'Finance contact email format is invalid.');
            admin_redirect('schools.php');
        }
        if ($itEmail !== '' && !filter_var($itEmail, FILTER_VALIDATE_EMAIL)) {
            admin_flash('error', 'IT contact email format is invalid.');
            admin_redirect('schools.php');
        }

        // If plan is selected, verify and fallback tier/price if empty
        if ($planId) {
            $planQuery = $pdo->prepare("SELECT name, price_npr FROM subscription_plans WHERE id = ?");
            $planQuery->execute([$planId]);
            $planRow = $planQuery->fetch();
            if ($planRow) {
                if ($planTier === '') {
                    $planTier = $planRow['name'];
                }
                if ($monthlyBillingNpr <= 0) {
                    $monthlyBillingNpr = (float)$planRow['price_npr'];
                    $monthlyBilling = $monthlyBillingNpr;
                }
            } else {
                $planId = null;
            }
        }

        $managerName = !empty($contactPerson) ? $contactPerson : 'School Administrator';
        $managerEmail = !empty($email) ? $email : ('admin@' . strtolower(preg_replace('/[^a-z0-9]/', '', $schoolCode)) . '.edu.np');

        try {
            $pdo->beginTransaction();

            $inserted = false;
            for ($attempt = 0; $attempt < 5; $attempt++) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO schools (
                        school_code, name, province, city, address,
                        contact_person, phone, email,
                        finance_contact, finance_phone, finance_email,
                        it_contact, it_phone, it_email,
                        student_count, teacher_count,
                        plan_id, plan_tier, monthly_billing_npr, monthly_billing,
                        joined_date, renewal_date, status, created_at
                    ) VALUES (
                        ?, ?, ?, ?, ?,
                        ?, ?, ?,
                        ?, ?, ?,
                        ?, ?, ?,
                        ?, ?,
                        ?, ?, ?, ?,
                        ?, ?, ?, NOW()
                    )");

                    $stmt->execute([
                        $schoolCode, $name, $province, $city, $address,
                        $contactPerson, $phone, $email,
                        $financeContact, $financePhone, $financeEmail,
                        $itContact, $itPhone, $itEmail,
                        $studentCount, $teacherCount,
                        $planId, $planTier, $monthlyBillingNpr, $monthlyBilling,
                        $joinedDate, $renewalDate, $status
                    ]);

                    $inserted = true;
                    break;
                } catch (\PDOException $e) {
                    $isDuplicate = ($e->getCode() == 23000) || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062);
                    if ($isDuplicate && $attempt < 4) {
                        $schoolCode = generateNextSchoolCode($pdo);
                        if ($email === '') {
                            $managerEmail = 'admin@' . strtolower(preg_replace('/[^a-z0-9]/', '', $schoolCode)) . '.edu.np';
                        }
                        continue;
                    }
                    throw $e;
                }
            }

            if (!$inserted) {
                throw new RuntimeException('Unable to generate a unique school code after multiple attempts.');
            }

            $newId = (int)$pdo->lastInsertId();

            // Automatically provision initial School Manager account (e.g., NP01/MGR/01)
            $staffCode = generateManagerEmployeeCode($pdo, $newId, $schoolCode);

            // Generate strong unique initial password
            $initialPassword = 'Mgr!' . bin2hex(random_bytes(4)) . '#' . rand(100, 999);
            $hash = password_hash($initialPassword, PASSWORD_DEFAULT);

            // Insert initial School Manager into V2 managers table
            $stmtManager = $pdo->prepare("
                INSERT INTO managers (
                    school_id, employee_code, name, login_id, email, password_hash, phone,
                    designation, must_change_password, status, joining_date, created_at
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?,
                    'Institutional Principal & Manager', 1, 'ACTIVE', CURDATE(), NOW()
                )
            ");
            $stmtManager->execute([
                $newId, $staffCode, $managerName, $managerEmail, $managerEmail, $hash, $phone
            ]);

            try {
                $stmtStaff = $pdo->prepare("
                    INSERT INTO staff_members (
                        school_id, staff_code, name, email, password_hash, phone, role,
                        designation, department, salary, must_change_password, status
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, 'School_Manager',
                        'Institutional Principal & Manager', 'Administration', 75000, 1, 'Active'
                    )
                ");
                $stmtStaff->execute([
                    $newId, $staffCode, $managerName, $managerEmail, $hash, $phone
                ]);
            } catch (\Throwable $t) {}

            // Ensure baseline institutional settings row exists
            $stmtSettings = $pdo->prepare("
                INSERT INTO school_settings (
                    school_id, academic_calendar, currency, default_language, timezone,
                    fee_receipt_prefix, next_receipt_sequence, admission_id_format
                ) VALUES (
                    ?, 'Bikram Sambat (B.S.) / वि.सं.', 'NPR (रू) - Nepalese Rupee', 'English (Nepal)', 'Asia/Kathmandu (NPT GMT+5:45)',
                    CONCAT(?, '-REC-'), 1001, CONCAT(?, '-[0-9]{4}')
                ) ON DUPLICATE KEY UPDATE school_id = school_id
            ");
            $stmtSettings->execute([$newId, $schoolCode, $schoolCode]);

            // Commit transaction atomically
            $pdo->commit();

            admin_log($pdo, (int)$_SESSION['admin_id'], $newId, "Onboarded school: $name ($schoolCode) & provisioned School Manager ($managerEmail / $staffCode)", 'Schools', 'Success');

            // Store one-time credential flash data for the Super Admin handover
            $_SESSION['new_school_credentials'] = [
                'school_name' => $name,
                'school_code' => $schoolCode,
                'manager_name' => $managerName,
                'manager_email' => $managerEmail,
                'staff_code' => $staffCode,
                'initial_password' => $initialPassword,
                'login_url' => '../school/login.php'
            ];

            admin_flash('success', "School '$name' ($schoolCode) onboarded successfully and School Manager ($staffCode) account provisioned!");
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof \PDOException && ($e->getCode() == 23000 || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062))) {
                admin_flash('error', "Onboarding failed: Duplicate record detected for school code '{$schoolCode}', manager email '{$managerEmail}', or employee code '{$staffCode}'.");
            } else {
                admin_flash('error', 'Failed to onboard school and provision manager account: ' . $e->getMessage());
            }
        }
        admin_redirect('schools.php');
    }

    // 2. UPDATE / EDIT SCHOOL
    elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            admin_flash('error', 'Invalid school identifier.');
            admin_redirect('schools.php');
        }

        // Verify school exists
        $fetchStmt = $pdo->prepare("SELECT * FROM schools WHERE id = ?");
        $fetchStmt->execute([$id]);
        $existingSchool = $fetchStmt->fetch();
        if (!$existingSchool) {
            admin_flash('error', 'School not found.');
            admin_redirect('schools.php');
        }

        $schoolCode = trim($_POST['school_code'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $province = trim($_POST['province'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $address = trim($_POST['address'] ?? '');

        // Primary Contact
        $contactPerson = trim($_POST['contact_person'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');

        // Finance Contact
        $financeContact = trim($_POST['finance_contact'] ?? '');
        $financePhone = trim($_POST['finance_phone'] ?? '');
        $financeEmail = trim($_POST['finance_email'] ?? '');

        // IT Contact
        $itContact = trim($_POST['it_contact'] ?? '');
        $itPhone = trim($_POST['it_phone'] ?? '');
        $itEmail = trim($_POST['it_email'] ?? '');

        // Statistics
        $studentCount = max(0, (int)($_POST['student_count'] ?? 0));
        $teacherCount = max(0, (int)($_POST['teacher_count'] ?? 0));

        // Subscription & Billing
        $planId = !empty($_POST['plan_id']) ? (int)$_POST['plan_id'] : null;
        $planTier = trim($_POST['plan_tier'] ?? '');
        $monthlyBillingNpr = max(0, (float)($_POST['monthly_billing_npr'] ?? 0));
        $monthlyBilling = (isset($_POST['monthly_billing']) && $_POST['monthly_billing'] !== '')
            ? max(0, (float)$_POST['monthly_billing'])
            : $monthlyBillingNpr;

        // Dates
        $joinedDate = !empty($_POST['joined_date']) && isValidDate($_POST['joined_date']) ? $_POST['joined_date'] : $existingSchool['joined_date'];
        $renewalDate = !empty($_POST['renewal_date']) && isValidDate($_POST['renewal_date']) ? $_POST['renewal_date'] : null;

        // Status
        $validStatuses = ['Active', 'Suspended', 'Inactive', 'Prospect'];
        $status = in_array($_POST['status'] ?? '', $validStatuses, true) ? $_POST['status'] : $existingSchool['status'];

        // Validations
        if ($schoolCode === '' || $name === '') {
            admin_flash('error', 'School Code and School Name are mandatory required fields.');
            admin_redirect('schools.php');
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            admin_flash('error', 'Primary school contact email format is invalid.');
            admin_redirect('schools.php');
        }
        if ($financeEmail !== '' && !filter_var($financeEmail, FILTER_VALIDATE_EMAIL)) {
            admin_flash('error', 'Finance contact email format is invalid.');
            admin_redirect('schools.php');
        }
        if ($itEmail !== '' && !filter_var($itEmail, FILTER_VALIDATE_EMAIL)) {
            admin_flash('error', 'IT contact email format is invalid.');
            admin_redirect('schools.php');
        }

        // Check Unique School Code against other schools
        $codeCheck = $pdo->prepare("SELECT id FROM schools WHERE school_code = ? AND id != ? LIMIT 1");
        $codeCheck->execute([$schoolCode, $id]);
        if ($codeCheck->fetch()) {
            admin_flash('error', 'Another school with code "' . htmlspecialchars($schoolCode) . '" already exists.');
            admin_redirect('schools.php');
        }

        if ($planId) {
            $planQuery = $pdo->prepare("SELECT name, price_npr FROM subscription_plans WHERE id = ?");
            $planQuery->execute([$planId]);
            $planRow = $planQuery->fetch();
            if ($planRow) {
                if ($planTier === '') {
                    $planTier = $planRow['name'];
                }
            } else {
                $planId = null;
            }
        }

        try {
            $stmt = $pdo->prepare("UPDATE schools SET
                school_code = ?, name = ?, province = ?, city = ?, address = ?,
                contact_person = ?, phone = ?, email = ?,
                finance_contact = ?, finance_phone = ?, finance_email = ?,
                it_contact = ?, it_phone = ?, it_email = ?,
                student_count = ?, teacher_count = ?,
                plan_id = ?, plan_tier = ?, monthly_billing_npr = ?, monthly_billing = ?,
                joined_date = ?, renewal_date = ?, status = ?
            WHERE id = ?");

            $stmt->execute([
                $schoolCode, $name, $province, $city, $address,
                $contactPerson, $phone, $email,
                $financeContact, $financePhone, $financeEmail,
                $itContact, $itPhone, $itEmail,
                $studentCount, $teacherCount,
                $planId, $planTier, $monthlyBillingNpr, $monthlyBilling,
                $joinedDate, $renewalDate, $status,
                $id
            ]);

            admin_log($pdo, (int)$_SESSION['admin_id'], $id, "Updated school details: $name ($schoolCode)", 'Schools');
            admin_flash('success', 'School details updated successfully.');
        } catch (PDOException $e) {
            admin_flash('error', 'Failed to update school: ' . $e->getMessage());
        }
        admin_redirect('schools.php');
    }

    // 3. DEACTIVATE SCHOOL
    elseif ($action === 'deactivate') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE schools SET status = 'Inactive' WHERE id = ?");
            $stmt->execute([$id]);
            admin_log($pdo, (int)$_SESSION['admin_id'], $id, "Deactivated school ID $id", 'Schools');
            admin_flash('success', 'School marked as Inactive successfully.');
        }
        admin_redirect('schools.php');
    }

    // 4. ACTIVATE SCHOOL
    elseif ($action === 'activate') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE schools SET status = 'Active' WHERE id = ?");
            $stmt->execute([$id]);
            admin_log($pdo, (int)$_SESSION['admin_id'], $id, "Activated school ID $id", 'Schools');
            admin_flash('success', 'School activated successfully.');
        }
        admin_redirect('schools.php');
    }

    // 5. DELETE SCHOOL (SAFE FOREIGN KEY CHECK)
    elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            // Check dependencies: Payments, Subscriptions
            $stmtPay = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE school_id = ?");
            $stmtPay->execute([$id]);
            $payCount = (int)$stmtPay->fetchColumn();

            $stmtSub = $pdo->prepare("SELECT COUNT(*) FROM subscriptions WHERE school_id = ?");
            $stmtSub->execute([$id]);
            $subCount = (int)$stmtSub->fetchColumn();

            if ($payCount > 0 || $subCount > 0) {
                // Safeguard historical financial accounting by soft deactivating instead of cascade deleting
                $stmtDeactivate = $pdo->prepare("UPDATE schools SET status = 'Inactive' WHERE id = ?");
                $stmtDeactivate->execute([$id]);
                admin_log($pdo, (int)$_SESSION['admin_id'], $id, "Deactivated school ID $id to preserve $payCount payments and $subCount subscriptions", 'Schools');
                admin_flash('warning', "Institution has $payCount payments and $subCount subscription records. To preserve financial audit logs, it has been marked as Inactive instead of permanently deleted.");
            } else {
                $stmt = $pdo->prepare("DELETE FROM schools WHERE id = ?");
                $stmt->execute([$id]);
                admin_log($pdo, (int)$_SESSION['admin_id'], $id, "Deleted school ID $id", 'Schools');
                admin_flash('success', 'School deleted successfully.');
            }
        }
        admin_redirect('schools.php');
    }

    // 6. RESET / MANAGE SCHOOL MANAGER PASSWORD (HIERARCHICAL AUTH)
    elseif ($action === 'reset_manager_password') {
        $schoolId = (int)($_POST['school_id'] ?? 0);
        if ($schoolId <= 0) {
            admin_flash('error', 'Invalid school identifier.');
            admin_redirect('schools.php');
        }

        $sStmt = $pdo->prepare("SELECT id, name, school_code, email FROM schools WHERE id = ?");
        $sStmt->execute([$schoolId]);
        $schoolRow = $sStmt->fetch();
        if (!$schoolRow) {
            admin_flash('error', 'School not found.');
            admin_redirect('schools.php');
        }

        // Fetch or auto-provision manager in V2 managers table
        $mStmt = $pdo->prepare("SELECT id, name, email, employee_code as staff_code, login_id FROM managers WHERE school_id = ? ORDER BY id ASC LIMIT 1");
        $mStmt->execute([$schoolId]);
        $mgr = $mStmt->fetch();

        if (!$mgr) {
            // Check legacy staff_members
            $mStmt2 = $pdo->prepare("SELECT id, name, email, staff_code, role FROM staff_members WHERE school_id = ? AND (role = 'School_Manager' OR role LIKE '%Manager%') ORDER BY id ASC LIMIT 1");
            $mStmt2->execute([$schoolId]);
            $mgrLegacy = $mStmt2->fetch();

            $mgrEmail = !empty($mgrLegacy['email']) ? $mgrLegacy['email'] : (!empty($schoolRow['email']) ? $schoolRow['email'] : 'manager_' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $schoolRow['school_code'])) . '@sanskaar.io');
            $mgrCode = !empty($mgrLegacy['staff_code']) ? $mgrLegacy['staff_code'] : generateManagerEmployeeCode($pdo, $schoolId, $schoolRow['school_code']);
            $mgrName = !empty($mgrLegacy['name']) ? $mgrLegacy['name'] : 'School Manager';
            $initialHash = password_hash('TempPass@123', PASSWORD_DEFAULT);

            $insStmt = $pdo->prepare("
                INSERT INTO managers (school_id, employee_code, name, login_id, email, password_hash, must_change_password, designation, status, joining_date, created_at)
                VALUES (?, ?, ?, ?, ?, ?, 1, 'Institutional Principal & Manager', 'ACTIVE', CURDATE(), NOW())
            ");
            $insStmt->execute([$schoolId, $mgrCode, $mgrName, $mgrEmail, $mgrEmail, $initialHash]);
            $newMgrId = (int)$pdo->lastInsertId();
            $mgr = ['id' => $newMgrId, 'name' => $mgrName, 'email' => $mgrEmail, 'staff_code' => $mgrCode, 'login_id' => $mgrEmail];
        }

        $mode = $_POST['mode'] ?? 'auto';
        $newPass = trim($_POST['new_password'] ?? '');
        $confirmPass = trim($_POST['confirm_password'] ?? '');

        if ($mode === 'manual') {
            if (strlen($newPass) < 8) {
                admin_flash('error', 'Password must be at least 8 characters in length.');
                admin_redirect('schools.php');
            }
            if ($newPass !== $confirmPass) {
                admin_flash('error', 'New password and confirmation password do not match.');
                admin_redirect('schools.php');
            }
            $finalPass = $newPass;
        } else {
            $finalPass = 'Mgr!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
        }

        $newHash = password_hash($finalPass, PASSWORD_DEFAULT);
        $upStmt = $pdo->prepare("UPDATE managers SET password_hash = ?, must_change_password = 1, password_changed_at = NOW(), updated_at = NOW() WHERE id = ? AND school_id = ?");
        $upStmt->execute([$newHash, $mgr['id'], $schoolId]);

        try {
            $upStmt2 = $pdo->prepare("UPDATE staff_members SET password_hash = ?, must_change_password = 1 WHERE school_id = ? AND (role = 'School_Manager' OR id = ?)");
            $upStmt2->execute([$newHash, $schoolId, $mgr['id']]);
        } catch (\Throwable $t) {}

        admin_log($pdo, (int)$_SESSION['admin_id'], $schoolId, "Super Admin reset password for School Manager: {$mgr['name']} ({$mgr['staff_code']})", 'Security', 'Success');

        $_SESSION['reset_password_credential'] = [
            'target_role' => 'School Manager',
            'target_name' => $mgr['name'],
            'login_id' => $mgr['email'],
            'staff_code' => $mgr['staff_code'],
            'school_name' => $schoolRow['name'],
            'school_code' => $schoolRow['school_code'],
            'new_password' => $finalPass
        ];

        admin_flash('success', "Password successfully reset for School Manager of {$schoolRow['name']}.");
        admin_redirect('schools.php');
    }
}

// Next auto-generated school code to display in the onboard form
$nextSchoolCode = generateNextSchoolCode($pdo);

// Fetch active subscription plans for dropdowns
$plans = [];
try {
    $plans = $pdo->query("SELECT id, name, price_npr FROM subscription_plans WHERE status = 'Active' ORDER BY price_npr")->fetchAll();
} catch (PDOException $e) {
    $plans = [];
}

// -----------------------------------------------------------------------------
// Server-Side Search, Multi-Filter, and Pagination Handling
// -----------------------------------------------------------------------------
$search = trim($_GET['search'] ?? '');
$provinceFilter = trim($_GET['province'] ?? 'ALL');
$planFilter = trim($_GET['plan'] ?? 'ALL');
$statusFilter = trim($_GET['status'] ?? 'ALL');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$whereClauses = [];
$params = [];

if ($search !== '') {
    $whereClauses[] = "(
        s.name LIKE :s_name 
        OR s.school_code LIKE :s_code 
        OR s.phone LIKE :s_phone 
        OR s.email LIKE :s_email 
        OR s.address LIKE :s_addr 
        OR s.city LIKE :s_city 
        OR s.contact_person LIKE :s_contact
    )";
    $searchWildcard = '%' . $search . '%';
    $params[':s_name'] = $searchWildcard;
    $params[':s_code'] = $searchWildcard;
    $params[':s_phone'] = $searchWildcard;
    $params[':s_email'] = $searchWildcard;
    $params[':s_addr'] = $searchWildcard;
    $params[':s_city'] = $searchWildcard;
    $params[':s_contact'] = $searchWildcard;
}

if ($provinceFilter !== '' && $provinceFilter !== 'ALL') {
    $whereClauses[] = "s.province LIKE :province";
    $params[':province'] = '%' . $provinceFilter . '%';
}

if ($planFilter !== '' && $planFilter !== 'ALL') {
    $whereClauses[] = "(p.name = :plan OR s.plan_tier = :plan)";
    $params[':plan'] = $planFilter;
}

if ($statusFilter !== '' && $statusFilter !== 'ALL') {
    $whereClauses[] = "s.status = :status";
    $params[':status'] = $statusFilter;
}

$whereSql = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

// Count total matching records for pagination
$totalFilteredSchools = 0;
try {
    $countSql = "SELECT COUNT(*) FROM schools s LEFT JOIN subscription_plans p ON p.id = s.plan_id $whereSql";
    $countStmt = $pdo->prepare($countSql);
    foreach ($params as $k => $v) {
        $countStmt->bindValue($k, $v);
    }
    $countStmt->execute();
    $totalFilteredSchools = (int)$countStmt->fetchColumn();
} catch (PDOException $e) {
    $totalFilteredSchools = 0;
}

$totalPages = max(1, (int)ceil($totalFilteredSchools / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Fetch paginated schools with real student/teacher counts and manager details
$schools = [];
try {
    $dataSql = "
        SELECT s.*, p.name AS plan_name, p.price_npr AS plan_price,
            (SELECT COUNT(*) FROM students WHERE school_id = s.id) as actual_students,
            (SELECT COALESCE(
                NULLIF((SELECT COUNT(*) FROM teachers WHERE school_id = s.id), 0),
                (SELECT COUNT(*) FROM staff_members WHERE school_id = s.id AND role = 'Teacher'),
                0
            )) as actual_teachers,
            (SELECT COALESCE(
                (SELECT id FROM managers WHERE school_id = s.id ORDER BY id ASC LIMIT 1),
                (SELECT id FROM staff_members WHERE school_id = s.id AND (role = 'School_Manager' OR role LIKE '%Manager%') ORDER BY id ASC LIMIT 1)
            )) as manager_id,
            (SELECT COALESCE(
                (SELECT name FROM managers WHERE school_id = s.id ORDER BY id ASC LIMIT 1),
                (SELECT name FROM staff_members WHERE school_id = s.id AND (role = 'School_Manager' OR role LIKE '%Manager%') ORDER BY id ASC LIMIT 1)
            )) as manager_name,
            (SELECT COALESCE(
                (SELECT email FROM managers WHERE school_id = s.id ORDER BY id ASC LIMIT 1),
                (SELECT email FROM staff_members WHERE school_id = s.id AND (role = 'School_Manager' OR role LIKE '%Manager%') ORDER BY id ASC LIMIT 1)
            )) as manager_email,
            (SELECT COALESCE(
                (SELECT employee_code FROM managers WHERE school_id = s.id ORDER BY id ASC LIMIT 1),
                (SELECT staff_code FROM staff_members WHERE school_id = s.id AND (role = 'School_Manager' OR role LIKE '%Manager%') ORDER BY id ASC LIMIT 1)
            )) as manager_code
        FROM schools s 
        LEFT JOIN subscription_plans p ON p.id = s.plan_id 
        $whereSql 
        ORDER BY s.id DESC 
        LIMIT :offset, :perPage
    ";
    $stmt = $pdo->prepare($dataSql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $schools = [];
}

$isFilterActive = ($search !== '' || $provinceFilter !== 'ALL' || $planFilter !== 'ALL' || $statusFilter !== 'ALL');

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<!-- Main Viewport Area -->
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>

  <!-- One-Time Initial School Manager Credential Handover (DEF-004 & DEF-003) -->
  <?php if (!empty($_SESSION['new_school_credentials'])): 
      $cred = $_SESSION['new_school_credentials'];
      unset($_SESSION['new_school_credentials']);
  ?>
  <div class="px-4 sm:px-6 lg:px-8 pt-4">
    <div class="p-5 rounded-2xl border-2 border-emerald-300 bg-emerald-50 text-slate-800 space-y-3 shadow-md">
      <div class="flex items-center justify-between border-b border-emerald-200 pb-3">
        <div class="flex items-center gap-2">
          <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-bold">
            <i data-lucide="shield-check" class="w-5 h-5"></i>
          </div>
          <div>
            <h3 class="text-sm font-black text-emerald-950">School Onboarded: Initial School Manager Credentials</h3>
            <p class="text-[11px] text-emerald-700">Copy and securely deliver these one-time setup credentials to the institutional administrator.</p>
          </div>
        </div>
        <button onclick="this.closest('.p-5').remove()" class="text-slate-400 hover:text-slate-600 text-xs font-semibold px-2 py-1 rounded-lg hover:bg-emerald-100">
          Dismiss
        </button>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-xs">
        <div class="p-3 bg-white rounded-xl border border-emerald-200">
          <span class="text-slate-400 block text-[10px] uppercase font-bold">School Institution</span>
          <strong class="text-slate-900 font-bold"><?php echo htmlspecialchars($cred['school_name']); ?></strong>
          <span class="text-[10px] font-mono text-emerald-700 block">Code: <?php echo htmlspecialchars($cred['school_code']); ?></span>
        </div>
        <div class="p-3 bg-white rounded-xl border border-emerald-200">
          <span class="text-slate-400 block text-[10px] uppercase font-bold">Manager Login Email</span>
          <strong class="text-slate-900 font-bold"><?php echo htmlspecialchars($cred['manager_email']); ?></strong>
          <span class="text-[10px] font-mono text-slate-500 block">Staff ID: <?php echo htmlspecialchars($cred['staff_code']); ?></span>
        </div>
        <div class="p-3 bg-white rounded-xl border border-emerald-200">
          <span class="text-slate-400 block text-[10px] uppercase font-bold">Temporary Password</span>
          <div class="font-mono font-black text-sm text-slate-900 select-all tracking-wider">
            <?php echo htmlspecialchars($cred['initial_password']); ?>
          </div>
          <span class="text-[10px] text-amber-600 font-bold block mt-0.5">First-login change required</span>
        </div>
        <div class="p-3 bg-white rounded-xl border border-emerald-200 flex flex-col justify-between">
          <span class="text-slate-400 block text-[10px] uppercase font-bold">Actions</span>
          <button onclick="navigator.clipboard.writeText('School Code: <?php echo addslashes($cred['school_code']); ?>\nEmail: <?php echo addslashes($cred['manager_email']); ?>\nTemporary Password: <?php echo addslashes($cred['initial_password']); ?>\nLogin URL: http://' + window.location.host + '/school/login.php'); Toast.success('Copied!', 'Complete onboarding credentials copied to clipboard.');" class="w-full py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition-colors flex items-center justify-center gap-1.5 shadow-2xs">
            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
            <span>Copy All Credentials</span>
          </button>
        </div>
      </div>

      <div class="text-[11px] text-emerald-800 bg-emerald-100/60 p-2.5 rounded-xl border border-emerald-200 flex items-center gap-2">
        <i data-lucide="info" class="w-4 h-4 text-emerald-600 shrink-0"></i>
        <span>Security Note: This temporary password will <strong>not be displayed again</strong>. The School Manager account has been initialized with <code>must_change_password = 1</code> and will be prompted to set a private password immediately upon first sign-in.</span>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- One-Time Reset Password Handover Banner (Super Admin Level) -->
  <?php if (!empty($_SESSION['reset_password_credential'])): 
      $rCred = $_SESSION['reset_password_credential'];
      unset($_SESSION['reset_password_credential']);
  ?>
  <div class="px-4 sm:px-6 lg:px-8 pt-4">
    <div class="p-5 rounded-2xl border-2 border-indigo-300 bg-indigo-50 text-slate-800 space-y-3 shadow-md">
      <div class="flex items-center justify-between border-b border-indigo-200 pb-3">
        <div class="flex items-center gap-2">
          <div class="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold">
            <i data-lucide="key-round" class="w-5 h-5"></i>
          </div>
          <div>
            <h3 class="text-sm font-black text-indigo-950">Password Reset: One-Time Credential Handover</h3>
            <p class="text-[11px] text-indigo-700">Deliver these setup credentials to the user. They must change this password upon their next login.</p>
          </div>
        </div>
        <button onclick="this.closest('.p-5').remove()" class="text-slate-400 hover:text-slate-600 text-xs font-semibold px-2 py-1 rounded-lg hover:bg-indigo-100">
          Dismiss
        </button>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-xs">
        <div class="p-3 bg-white rounded-xl border border-indigo-200">
          <span class="text-slate-400 block text-[10px] uppercase font-bold">Target Account</span>
          <strong class="text-slate-900 font-bold"><?php echo htmlspecialchars($rCred['target_name']); ?></strong>
          <span class="text-[10px] font-mono text-indigo-700 block"><?php echo htmlspecialchars($rCred['target_role']); ?> (<?php echo htmlspecialchars($rCred['school_name'] ?? ''); ?>)</span>
        </div>
        <div class="p-3 bg-white rounded-xl border border-indigo-200">
          <span class="text-slate-400 block text-[10px] uppercase font-bold">Login Identifier (Email / ID)</span>
          <span class="font-mono text-slate-900 font-bold break-all"><?php echo htmlspecialchars($rCred['login_id']); ?></span>
          <span class="text-[10px] font-mono text-slate-400 block">Code: <?php echo htmlspecialchars($rCred['staff_code'] ?? '-'); ?></span>
        </div>
        <div class="p-3 bg-white rounded-xl border border-indigo-200">
          <span class="text-slate-400 block text-[10px] uppercase font-bold">New Temporary Password</span>
          <span class="font-mono text-indigo-700 font-black text-sm tracking-wider" id="rst-pass-val"><?php echo htmlspecialchars($rCred['new_password']); ?></span>
          <span class="text-[10px] text-amber-600 block font-semibold">One-time view only</span>
        </div>
        <div class="p-3 bg-white rounded-xl border border-indigo-200 flex flex-col justify-center gap-1.5">
          <button type="button" onclick="navigator.clipboard.writeText('<?php echo addslashes($rCred['new_password']); ?>'); this.innerText='Password Copied!';" class="w-full py-1.5 px-3 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs transition-colors shadow-xs">
            Copy Password
          </button>
          <button type="button" onclick="navigator.clipboard.writeText('Login ID: <?php echo addslashes($rCred['login_id']); ?>\nPassword: <?php echo addslashes($rCred['new_password']); ?>\nPortal: <?php echo htmlspecialchars($rCred['school_name'] ?? ''); ?>'); this.innerText='All Details Copied!';" class="w-full py-1.5 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition-colors">
            Copy All Details
          </button>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Main Viewport Page Content -->
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="schools_title"><?php echo t('schools_title', 'Affiliated Schools Directory'); ?></h1>
          <p class="text-xs text-slate-500 mt-1" data-i18n="schools_subtitle"><?php echo t('schools_subtitle', 'Manage tenant institutions across Nepal\'s 7 provinces'); ?></p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="ModalManager.open('onboard-school-modal')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span data-i18n="admin_onboard_school"><?php echo t('admin_onboard_school', 'Onboard New School'); ?></span>
          </button>
        </div>
      </div>

      <!-- Filters & Search Bar Form -->
      <form method="GET" action="schools.php" class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <div class="flex-1 relative">
          <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
          <input 
            type="text" 
            name="search"
            id="school-search-input"
            value="<?php echo htmlspecialchars($search); ?>"
            oninput="filterSchools()"
            data-i18n-placeholder="school_search_placeholder"
            placeholder="<?php echo t('school_search_placeholder', 'Search school by name, code, contact, or city...'); ?>"
            class="w-full pl-10 pr-10 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F] text-slate-900"
          >
          <?php if ($search !== ''): ?>
            <a href="schools.php<?php 
              $q = [];
              if ($provinceFilter !== 'ALL') $q['province'] = $provinceFilter;
              if ($planFilter !== 'ALL') $q['plan'] = $planFilter;
              if ($statusFilter !== 'ALL') $q['status'] = $statusFilter;
              echo !empty($q) ? '?' . http_build_query($q) : '';
            ?>" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5">
              <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
            </a>
          <?php endif; ?>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <select name="province" id="province-filter" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 text-slate-700 font-medium focus:outline-none">
            <option value="ALL" <?php echo $provinceFilter === 'ALL' ? 'selected' : ''; ?>>All Provinces</option>
            <option value="Bagmati" <?php echo $provinceFilter === 'Bagmati' ? 'selected' : ''; ?>>Bagmati Province</option>
            <option value="Gandaki" <?php echo $provinceFilter === 'Gandaki' ? 'selected' : ''; ?>>Gandaki Province</option>
            <option value="Koshi" <?php echo $provinceFilter === 'Koshi' ? 'selected' : ''; ?>>Koshi Province</option>
            <option value="Lumbini" <?php echo $provinceFilter === 'Lumbini' ? 'selected' : ''; ?>>Lumbini Province</option>
            <option value="Madhesh" <?php echo $provinceFilter === 'Madhesh' ? 'selected' : ''; ?>>Madhesh Province</option>
            <option value="Karnali" <?php echo $provinceFilter === 'Karnali' ? 'selected' : ''; ?>>Karnali Province</option>
            <option value="Sudurpashchim" <?php echo $provinceFilter === 'Sudurpashchim' ? 'selected' : ''; ?>>Sudurpashchim Province</option>
          </select>
          <select name="plan" id="plan-filter" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 text-slate-700 font-medium focus:outline-none">
            <option value="ALL" <?php echo $planFilter === 'ALL' ? 'selected' : ''; ?>>All Plans</option>
            <?php foreach ($plans as $p): ?>
              <option value="<?php echo admin_e($p['name']); ?>" <?php echo $planFilter === $p['name'] ? 'selected' : ''; ?>><?php echo admin_e($p['name']); ?></option>
            <?php endforeach; ?>
          </select>
          <select name="status" id="status-filter" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 text-slate-700 font-medium focus:outline-none">
            <option value="ALL" <?php echo $statusFilter === 'ALL' ? 'selected' : ''; ?>>All Statuses</option>
            <option value="Active" <?php echo $statusFilter === 'Active' ? 'selected' : ''; ?>>Active</option>
            <option value="Inactive" <?php echo $statusFilter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
            <option value="Suspended" <?php echo $statusFilter === 'Suspended' ? 'selected' : ''; ?>>Suspended</option>
            <option value="Prospect" <?php echo $statusFilter === 'Prospect' ? 'selected' : ''; ?>>Prospect</option>
          </select>
          <button type="submit" class="px-3 py-2 text-xs font-bold bg-slate-800 hover:bg-slate-900 text-white rounded-xl transition-colors">
            Search
          </button>
          <?php if ($isFilterActive): ?>
            <a href="schools.php" class="px-3 py-2 text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 rounded-xl border border-rose-200 transition-colors flex items-center gap-1">
              <i data-lucide="x" class="w-3.5 h-3.5"></i>
              <span>Clear</span>
            </a>
          <?php endif; ?>
        </div>
      </form>

      <!-- Schools Directory Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3.5 px-4 font-semibold" data-i18n="school_name"><?php echo t('school_name', 'School Name & Code'); ?></th>
                <th class="py-3.5 px-4 font-semibold" data-i18n="school_province"><?php echo t('school_province', 'Location'); ?></th>
                <th class="py-3.5 px-3 font-semibold" data-i18n="school_principal"><?php echo t('school_principal', 'Principal / Contact'); ?></th>
                <th class="py-3.5 px-3 font-semibold" data-i18n="school_students"><?php echo t('school_students', 'Students'); ?></th>
                <th class="py-3.5 px-3 font-semibold">Teachers</th>
                <th class="py-3.5 px-3 font-semibold" data-i18n="school_plan"><?php echo t('school_plan', 'Plan'); ?></th>
                <th class="py-3.5 px-3 font-semibold" data-i18n="school_billing"><?php echo t('school_billing', 'Billing (NPR)'); ?></th>
                <th class="py-3.5 px-3 font-semibold" data-i18n="school_status"><?php echo t('school_status', 'Status'); ?></th>
                <th class="py-3.5 px-4 font-semibold text-right" data-i18n="school_actions"><?php echo t('school_actions', 'Actions'); ?></th>
              </tr>
            </thead>
            <tbody id="schools-list-body" class="divide-y divide-slate-100">
              <?php foreach ($schools as $school): 
                  $searchString = strtolower($school['name'] . ' ' . $school['school_code'] . ' ' . $school['city'] . ' ' . $school['province'] . ' ' . $school['contact_person'] . ' ' . $school['address']);
                  $displayPlan = $school['plan_name'] ?: $school['plan_tier'] ?: 'Custom';
                  $billingAmt = (float)($school['monthly_billing_npr'] ?: $school['monthly_billing']);
                  
                  $statusBadgeClass = match($school['status']) {
                      'Active' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                      'Suspended' => 'bg-amber-50 text-amber-700 border-amber-200',
                      'Prospect' => 'bg-blue-50 text-blue-700 border-blue-200',
                      default => 'bg-rose-50 text-rose-700 border-rose-200'
                  };
              ?>
              <tr class="school-row hover:bg-slate-50 transition-colors" 
                  data-search="<?php echo admin_e($searchString); ?>"
                  data-province="<?php echo admin_e($school['province'] ?? ''); ?>"
                  data-plan="<?php echo admin_e($displayPlan); ?>">
                <td class="py-3 px-4 font-bold text-slate-900">
                  <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-orange-100 text-[#E8752F] font-black flex items-center justify-center text-xs shrink-0">
                      <?php echo strtoupper(substr($school['name'], 0, 1)); ?>
                    </div>
                    <div>
                      <a href="school-details.php?id=<?php echo (int) $school['id']; ?>" class="hover:text-[#E8752F] transition-colors font-bold text-slate-900">
                        <?php echo admin_e($school['name']); ?>
                      </a>
                      <div class="text-[11px] text-slate-400 font-normal">EMIS: <?php echo admin_e($school['school_code']); ?></div>
                    </div>
                  </div>
                </td>
                <td class="py-3 px-4 text-slate-600">
                  <div class="font-medium text-slate-800"><?php echo admin_e($school['city'] ?: '-'); ?></div>
                  <div class="text-[11px] text-slate-400"><?php echo admin_e($school['province'] ?: '-'); ?></div>
                </td>
                <td class="py-3 px-3">
                  <div class="font-medium text-slate-800"><?php echo admin_e($school['contact_person'] ?: '-'); ?></div>
                  <div class="text-[11px] text-slate-400"><?php echo admin_e($school['phone'] ?: $school['email'] ?: '-'); ?></div>
                </td>
                <td class="py-3 px-3 font-semibold text-slate-700"><?php echo number_format((int) ($school['actual_students'] ?? 0)); ?></td>
                <td class="py-3 px-3 font-medium text-slate-600"><?php echo number_format((int) ($school['actual_teachers'] ?? 0)); ?></td>
                <td class="py-3 px-3">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                    <?php echo admin_e($displayPlan); ?>
                  </span>
                </td>
                <td class="py-3 px-3 font-bold text-slate-900">रू <?php echo number_format($billingAmt); ?></td>
                <td class="py-3 px-3">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border <?php echo $statusBadgeClass; ?>">
                    <?php echo admin_e($school['status']); ?>
                  </span>
                </td>
                <td class="py-3 px-4 text-right">
                  <div class="flex items-center justify-end gap-1.5">
                    <a href="school-details.php?id=<?php echo (int) $school['id']; ?>" class="p-1.5 rounded-lg text-slate-500 hover:text-[#E8752F] hover:bg-slate-100 transition-colors" title="View 360 Specs">
                      <i data-lucide="eye" class="w-4 h-4"></i>
                    </a>
                    <button type="button" onclick='openEditSchoolModal(<?php echo json_encode($school, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)' class="p-1.5 rounded-lg text-slate-500 hover:text-[#E8752F] hover:bg-slate-100 transition-colors" title="Edit School Details">
                      <i data-lucide="edit-3" class="w-4 h-4"></i>
                    </button>
                    <button type="button" 
                        onclick='openManagerPasswordModal(<?php echo (int)$school["id"]; ?>, <?php echo json_encode($school["name"]); ?>, <?php echo json_encode($school["school_code"]); ?>, <?php echo json_encode($school["manager_email"] ?? $school["email"] ?? ""); ?>, <?php echo json_encode($school["manager_code"] ?? ""); ?>, <?php echo json_encode($school["manager_name"] ?? "School Manager"); ?>)' 
                        class="p-1.5 rounded-lg text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 transition-colors" 
                        title="Manage School Manager Login & Password">
                      <i data-lucide="key-round" class="w-4 h-4"></i>
                    </button>
                    <?php if ($school['status'] === 'Active'): ?>
                    <form method="POST" action="schools.php" class="inline m-0" onsubmit="return confirm('Deactivate <?php echo addslashes($school['name']); ?>?');">
                      <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                      <input type="hidden" name="action" value="deactivate">
                      <input type="hidden" name="id" value="<?php echo (int) $school['id']; ?>">
                      <button type="submit" class="p-1.5 rounded-lg text-slate-500 hover:text-amber-600 hover:bg-amber-50 transition-colors" title="Deactivate School">
                        <i data-lucide="pause-circle" class="w-4 h-4"></i>
                      </button>
                    </form>
                    <?php else: ?>
                    <form method="POST" action="schools.php" class="inline m-0" onsubmit="return confirm('Activate <?php echo addslashes($school['name']); ?>?');">
                      <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                      <input type="hidden" name="action" value="activate">
                      <input type="hidden" name="id" value="<?php echo (int) $school['id']; ?>">
                      <button type="submit" class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 transition-colors" title="Activate School">
                        <i data-lucide="play-circle" class="w-4 h-4"></i>
                      </button>
                    </form>
                    <?php endif; ?>
                    <form method="POST" action="schools.php" class="inline m-0" onsubmit="return confirm('Delete this school? If this school has historical subscriptions or payments, it will be safely deactivated to preserve accounting records.');">
                      <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?php echo (int) $school['id']; ?>">
                      <button type="submit" class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors" title="Delete School">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
              
              <?php if (empty($schools)): ?>
              <tr id="no-schools-row">
                <td colspan="9" class="py-12 text-center text-slate-500">
                  <div class="flex flex-col items-center justify-center">
                    <?php if ($isFilterActive): ?>
                      <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mb-3">
                        <i data-lucide="search-x" class="w-6 h-6"></i>
                      </div>
                      <h3 class="text-sm font-bold text-slate-800">
                        <?php echo $search !== '' ? 'No schools found matching &ldquo;' . htmlspecialchars($search) . '&rdquo;' : 'No schools found matching selected filters'; ?>
                      </h3>
                      <p class="text-xs text-slate-400 mt-1">Try refining your search keyword or clearing the active filters.</p>
                      <a href="schools.php" class="mt-4 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-2">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        <span>Clear Search &amp; Filters</span>
                      </a>
                    <?php else: ?>
                      <div class="w-12 h-12 rounded-2xl bg-orange-50 text-[#E8752F] flex items-center justify-center mb-3">
                        <i data-lucide="building-2" class="w-6 h-6"></i>
                      </div>
                      <h3 class="text-sm font-bold text-slate-800">No schools registered yet</h3>
                      <p class="text-xs text-slate-400 mt-1">Click &ldquo;Onboard New School&rdquo; to register your first tenant institution.</p>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="p-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
          <span id="schools-count-label">
            Showing <?php echo count($schools); ?> of <?php echo $totalFilteredSchools; ?> schools
            <?php if ($totalPages > 1): ?>(Page <?php echo $page; ?> of <?php echo $totalPages; ?>)<?php endif; ?>
          </span>
          <?php if ($totalPages > 1): 
            $paginationParams = [];
            if ($search !== '') $paginationParams['search'] = $search;
            if ($provinceFilter !== 'ALL') $paginationParams['province'] = $provinceFilter;
            if ($planFilter !== 'ALL') $paginationParams['plan'] = $planFilter;
            if ($statusFilter !== 'ALL') $paginationParams['status'] = $statusFilter;
            $buildPageUrl = function($p) use ($paginationParams) {
                $params = array_merge($paginationParams, ['page' => $p]);
                return 'schools.php?' . http_build_query($params);
            };
          ?>
          <div class="flex items-center gap-1">
            <?php if ($page > 1): ?>
              <a href="<?php echo $buildPageUrl($page - 1); ?>" class="px-2.5 py-1 rounded border border-slate-200 hover:bg-slate-50 text-slate-600 transition-colors">Prev</a>
            <?php else: ?>
              <span class="px-2.5 py-1 rounded border border-slate-100 text-slate-300 cursor-not-allowed">Prev</span>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
              <?php if ($i === $page): ?>
                <span class="px-2.5 py-1 rounded bg-[#E8752F] text-white font-bold"><?php echo $i; ?></span>
              <?php elseif ($i <= 3 || $i >= $totalPages - 2 || abs($i - $page) <= 1): ?>
                <a href="<?php echo $buildPageUrl($i); ?>" class="px-2.5 py-1 rounded border border-slate-200 hover:bg-slate-50 text-slate-600 transition-colors"><?php echo $i; ?></a>
              <?php elseif ($i == 4 || $i == $totalPages - 3): ?>
                <span class="px-1 text-slate-400">...</span>
              <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
              <a href="<?php echo $buildPageUrl($page + 1); ?>" class="px-2.5 py-1 rounded border border-slate-200 hover:bg-slate-50 text-slate-600 transition-colors">Next</a>
            <?php else: ?>
              <span class="px-2.5 py-1 rounded border border-slate-100 text-slate-300 cursor-not-allowed">Next</span>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- ========================================================================= -->
      <!-- A. ONBOARD NEW SCHOOL MODAL (ADD FORM)                                    -->
      <!-- ========================================================================= -->
      <div id="onboard-school-modal" class="modal-container fixed inset-0 z-50 hidden flex items-center justify-center p-4">
        <div class="modal-backdrop fixed inset-0 bg-slate-900/50 backdrop-blur-xs opacity-0 transition-opacity" onclick="ModalManager.close('onboard-school-modal')"></div>
        <div class="modal-dialog relative w-full max-w-3xl max-h-[90vh] flex flex-col bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden transform scale-95 opacity-0 transition-all z-10">
          
          <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between shrink-0 bg-white">
            <div class="flex items-center gap-2.5">
              <div class="w-8 h-8 rounded-lg bg-orange-50 text-[#E8752F] flex items-center justify-center">
                <i data-lucide="building-2" class="w-4 h-4"></i>
              </div>
              <div>
                <h3 class="font-bold text-slate-900 text-sm" data-i18n="school_onboard_title"><?php echo t('school_onboard_title', 'Onboard New Affiliated School'); ?></h3>
                <p class="text-[11px] text-slate-400">Complete institutional setup, primary contacts, and subscription tier</p>
              </div>
            </div>
            <button onclick="ModalManager.close('onboard-school-modal')" class="text-slate-400 hover:text-slate-600">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>

          <form method="POST" action="schools.php" class="p-5 sm:p-6 overflow-y-auto space-y-6 text-xs flex-1">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="action" value="create">

            <!-- SECTION A: School Information -->
            <div class="space-y-3">
              <div class="flex items-center gap-2 pb-1.5 border-b border-slate-100 text-slate-800 font-bold text-xs">
                <i data-lucide="building" class="w-4 h-4 text-[#E8752F]"></i>
                <span>A. School Information</span>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">NEB / EMIS School Code <span class="text-rose-500">*</span></label>
                  <input type="text"
       name="school_code"
       value="<?= htmlspecialchars($nextSchoolCode, ENT_QUOTES, 'UTF-8') ?>"
       readonly
       placeholder="NP-01"
       class="w-full px-3 py-2 bg-slate-100 text-slate-700 font-semibold border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F] cursor-not-allowed">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Institution Name <span class="text-rose-500">*</span></label>
                  <input type="text" name="name" required placeholder="e.g. Pokhara Valley Secondary School" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Province</label>
                  <select name="province" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                    <option value="Bagmati Province">Bagmati Province</option>
                    <option value="Gandaki Province">Gandaki Province</option>
                    <option value="Koshi Province">Koshi Province</option>
                    <option value="Lumbini Province">Lumbini Province</option>
                    <option value="Madhesh Province">Madhesh Province</option>
                    <option value="Karnali Province">Karnali Province</option>
                    <option value="Sudurpashchim Province">Sudurpashchim Province</option>
                  </select>
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">City / Municipality</label>
                  <input type="text" name="city" placeholder="e.g. Pokhara" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div class="md:col-span-2">
                  <label class="block font-semibold text-slate-700 mb-1">Detailed Address</label>
                  <input type="text" name="address" placeholder="e.g. Ward-6, Lakeside, Pokhara, Kaski" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
              </div>
            </div>

            <!-- SECTION B: Primary Contact -->
            <div class="space-y-3">
              <div class="flex items-center gap-2 pb-1.5 border-b border-slate-100 text-slate-800 font-bold text-xs">
                <i data-lucide="user" class="w-4 h-4 text-[#E8752F]"></i>
                <span>B. Primary Contact (Principal / Administrator)</span>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Contact Person Name</label>
                  <input type="text" name="contact_person" placeholder="e.g. Dr. Krishna Adhikari" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Primary Phone</label>
                  <input type="text" name="phone" placeholder="e.g. +977 9856012345" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Primary Email</label>
                  <input type="email" name="email" placeholder="e.g. info@pvss.edu.np" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
              </div>
            </div>

            <!-- SECTION C: Finance Contact -->
            <div class="space-y-3">
              <div class="flex items-center gap-2 pb-1.5 border-b border-slate-100 text-slate-800 font-bold text-xs">
                <i data-lucide="credit-card" class="w-4 h-4 text-[#E8752F]"></i>
                <span>C. Finance Contact</span>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Finance Contact Name</label>
                  <input type="text" name="finance_contact" placeholder="e.g. Sunil Shrestha" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Finance Phone</label>
                  <input type="text" name="finance_phone" placeholder="e.g. +977 9846054321" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Finance Email</label>
                  <input type="email" name="finance_email" placeholder="e.g. accounts@pvss.edu.np" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
              </div>
            </div>

            <!-- SECTION D: IT Contact -->
            <div class="space-y-3">
              <div class="flex items-center gap-2 pb-1.5 border-b border-slate-100 text-slate-800 font-bold text-xs">
                <i data-lucide="cpu" class="w-4 h-4 text-[#E8752F]"></i>
                <span>D. IT Contact</span>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">IT Contact Name</label>
                  <input type="text" name="it_contact" placeholder="e.g. Prakash Gurung" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">IT Phone</label>
                  <input type="text" name="it_phone" placeholder="e.g. +977 9812345678" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">IT Email</label>
                  <input type="email" name="it_email" placeholder="e.g. it@pvss.edu.np" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
              </div>
            </div>

            <!-- SECTION E: School Statistics -->
            <div class="space-y-3">
              <div class="flex items-center gap-2 pb-1.5 border-b border-slate-100 text-slate-800 font-bold text-xs">
                <i data-lucide="users" class="w-4 h-4 text-[#E8752F]"></i>
                <span>E. School Statistics</span>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Student Count</label>
                  <input type="number" name="student_count" min="0" placeholder="e.g. 1200" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Teacher Count</label>
                  <input type="number" name="teacher_count" min="0" placeholder="e.g. 65" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
              </div>
            </div>

            <!-- SECTION F: Subscription and Billing -->
            <div class="space-y-3">
              <div class="flex items-center gap-2 pb-1.5 border-b border-slate-100 text-slate-800 font-bold text-xs">
                <i data-lucide="layers" class="w-4 h-4 text-[#E8752F]"></i>
                <span>F. Subscription and Billing</span>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Subscription Plan</label>
                  <select name="plan_id" id="add_plan_id" onchange="onPlanChange('add')" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                    <option value="">-- Select Subscription Plan --</option>
                    <?php foreach ($plans as $p): ?>
                      <option value="<?php echo (int) $p['id']; ?>" data-tier="<?php echo admin_e($p['name']); ?>" data-price="<?php echo (float) $p['price_npr']; ?>">
                        <?php echo admin_e($p['name']); ?> (रू <?php echo number_format((float) $p['price_npr']); ?>/mo)
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Plan Tier</label>
                  <input type="text" name="plan_tier" id="add_plan_tier" placeholder="e.g. Enterprise" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Tenant Status</label>
                  <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                    <option value="Active" selected>Active</option>
                    <option value="Suspended">Suspended</option>
                    <option value="Inactive">Inactive</option>
                    <option value="Prospect">Prospect</option>
                  </select>
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Monthly Billing (NPR)</label>
                  <input type="number" step="0.01" min="0" name="monthly_billing_npr" id="add_monthly_billing_npr" oninput="onBillingNprChange('add')" placeholder="0.00" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Monthly Billing</label>
                  <input type="number" step="0.01" min="0" name="monthly_billing" id="add_monthly_billing" placeholder="0.00" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Joining Date</label>
                  <input type="date" name="joined_date" value="<?php echo date('Y-m-d'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div class="md:col-span-3">
                  <label class="block font-semibold text-slate-700 mb-1">Renewal Date</label>
                  <input type="date" name="renewal_date" value="<?php echo date('Y-m-d', strtotime('+1 year')); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
              </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2 shrink-0">
              <button type="button" onclick="ModalManager.close('onboard-school-modal')" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 font-semibold hover:bg-slate-50" data-i18n="btn_cancel">
                <?php echo t('btn_cancel', 'Cancel'); ?>
              </button>
              <button type="submit" class="px-4 py-2 bg-[#E8752F] text-white rounded-xl font-bold hover:bg-[#D46320] transition-colors shadow-sm" data-i18n="btn_onboard_school">
                <?php echo t('btn_onboard_school', 'Complete Onboarding'); ?>
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- ========================================================================= -->
      <!-- B. EDIT SCHOOL DETAILS MODAL (EDIT FORM)                                  -->
      <!-- ========================================================================= -->
      <div id="edit-school-modal" class="modal-container fixed inset-0 z-50 hidden flex items-center justify-center p-4">
        <div class="modal-backdrop fixed inset-0 bg-slate-900/50 backdrop-blur-xs opacity-0 transition-opacity" onclick="ModalManager.close('edit-school-modal')"></div>
        <div class="modal-dialog relative w-full max-w-3xl max-h-[90vh] flex flex-col bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden transform scale-95 opacity-0 transition-all z-10">
          
          <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between shrink-0 bg-white">
            <div class="flex items-center gap-2.5">
              <div class="w-8 h-8 rounded-lg bg-orange-50 text-[#E8752F] flex items-center justify-center">
                <i data-lucide="edit-3" class="w-4 h-4"></i>
              </div>
              <div>
                <h3 class="font-bold text-slate-900 text-sm">Edit School Details</h3>
                <p class="text-[11px] text-slate-400">Update institution profile, contact details, statistics, and billing</p>
              </div>
            </div>
            <button onclick="ModalManager.close('edit-school-modal')" class="text-slate-400 hover:text-slate-600">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>

          <form method="POST" action="schools.php" class="p-5 sm:p-6 overflow-y-auto space-y-6 text-xs flex-1">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="edit_school_id" value="">

            <!-- SECTION A: School Information -->
            <div class="space-y-3">
              <div class="flex items-center gap-2 pb-1.5 border-b border-slate-100 text-slate-800 font-bold text-xs">
                <i data-lucide="building" class="w-4 h-4 text-[#E8752F]"></i>
                <span>A. School Information</span>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">NEB / EMIS School Code <span class="text-rose-500">*</span></label>
                  <input type="text" name="school_code" id="edit_school_code" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Institution Name <span class="text-rose-500">*</span></label>
                  <input type="text" name="name" id="edit_name" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Province</label>
                  <select name="province" id="edit_province" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                    <option value="Bagmati Province">Bagmati Province</option>
                    <option value="Gandaki Province">Gandaki Province</option>
                    <option value="Koshi Province">Koshi Province</option>
                    <option value="Lumbini Province">Lumbini Province</option>
                    <option value="Madhesh Province">Madhesh Province</option>
                    <option value="Karnali Province">Karnali Province</option>
                    <option value="Sudurpashchim Province">Sudurpashchim Province</option>
                  </select>
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">City / Municipality</label>
                  <input type="text" name="city" id="edit_city" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div class="md:col-span-2">
                  <label class="block font-semibold text-slate-700 mb-1">Detailed Address</label>
                  <input type="text" name="address" id="edit_address" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
              </div>
            </div>

            <!-- SECTION B: Primary Contact -->
            <div class="space-y-3">
              <div class="flex items-center gap-2 pb-1.5 border-b border-slate-100 text-slate-800 font-bold text-xs">
                <i data-lucide="user" class="w-4 h-4 text-[#E8752F]"></i>
                <span>B. Primary Contact (Principal / Administrator)</span>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Contact Person Name</label>
                  <input type="text" name="contact_person" id="edit_contact_person" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Primary Phone</label>
                  <input type="text" name="phone" id="edit_phone" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Primary Email</label>
                  <input type="email" name="email" id="edit_email" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
              </div>
            </div>

            <!-- SECTION C: Finance Contact -->
            <div class="space-y-3">
              <div class="flex items-center gap-2 pb-1.5 border-b border-slate-100 text-slate-800 font-bold text-xs">
                <i data-lucide="credit-card" class="w-4 h-4 text-[#E8752F]"></i>
                <span>C. Finance Contact</span>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Finance Contact Name</label>
                  <input type="text" name="finance_contact" id="edit_finance_contact" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Finance Phone</label>
                  <input type="text" name="finance_phone" id="edit_finance_phone" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Finance Email</label>
                  <input type="email" name="finance_email" id="edit_finance_email" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
              </div>
            </div>

            <!-- SECTION D: IT Contact -->
            <div class="space-y-3">
              <div class="flex items-center gap-2 pb-1.5 border-b border-slate-100 text-slate-800 font-bold text-xs">
                <i data-lucide="cpu" class="w-4 h-4 text-[#E8752F]"></i>
                <span>D. IT Contact</span>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">IT Contact Name</label>
                  <input type="text" name="it_contact" id="edit_it_contact" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">IT Phone</label>
                  <input type="text" name="it_phone" id="edit_it_phone" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">IT Email</label>
                  <input type="email" name="it_email" id="edit_it_email" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
              </div>
            </div>

            <!-- SECTION E: School Statistics -->
            <div class="space-y-3">
              <div class="flex items-center gap-2 pb-1.5 border-b border-slate-100 text-slate-800 font-bold text-xs">
                <i data-lucide="users" class="w-4 h-4 text-[#E8752F]"></i>
                <span>E. School Statistics</span>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Student Count</label>
                  <input type="number" name="student_count" id="edit_student_count" min="0" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Teacher Count</label>
                  <input type="number" name="teacher_count" id="edit_teacher_count" min="0" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
              </div>
            </div>

            <!-- SECTION F: Subscription and Billing -->
            <div class="space-y-3">
              <div class="flex items-center gap-2 pb-1.5 border-b border-slate-100 text-slate-800 font-bold text-xs">
                <i data-lucide="layers" class="w-4 h-4 text-[#E8752F]"></i>
                <span>F. Subscription and Billing</span>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Subscription Plan</label>
                  <select name="plan_id" id="edit_plan_id" onchange="onPlanChange('edit')" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                    <option value="">-- Select Subscription Plan --</option>
                    <?php foreach ($plans as $p): ?>
                      <option value="<?php echo (int) $p['id']; ?>" data-tier="<?php echo admin_e($p['name']); ?>" data-price="<?php echo (float) $p['price_npr']; ?>">
                        <?php echo admin_e($p['name']); ?> (रू <?php echo number_format((float) $p['price_npr']); ?>/mo)
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Plan Tier</label>
                  <input type="text" name="plan_tier" id="edit_plan_tier" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Tenant Status</label>
                  <select name="status" id="edit_status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                    <option value="Active">Active</option>
                    <option value="Suspended">Suspended</option>
                    <option value="Inactive">Inactive</option>
                    <option value="Prospect">Prospect</option>
                  </select>
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Monthly Billing (NPR)</label>
                  <input type="number" step="0.01" min="0" name="monthly_billing_npr" id="edit_monthly_billing_npr" oninput="onBillingNprChange('edit')" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Monthly Billing</label>
                  <input type="number" step="0.01" min="0" name="monthly_billing" id="edit_monthly_billing" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Joining Date</label>
                  <input type="date" name="joined_date" id="edit_joined_date" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div class="md:col-span-3">
                  <label class="block font-semibold text-slate-700 mb-1">Renewal Date</label>
                  <input type="date" name="renewal_date" id="edit_renewal_date" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
              </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2 shrink-0">
              <button type="button" onclick="ModalManager.close('edit-school-modal')" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 font-semibold hover:bg-slate-50">
                Cancel
              </button>
              <button type="submit" class="px-4 py-2 bg-[#E8752F] text-white rounded-xl font-bold hover:bg-[#D46320] transition-colors shadow-sm">
                Save Changes
              </button>
            </div>
          </form>
        </div>
      </div>

    </div>
<?php require_once 'includes/footer.php'; ?>
<script>
function filterSchools() {
  const query = (document.getElementById('school-search-input')?.value || '').toLowerCase().trim();
  const prov = (document.getElementById('province-filter')?.value || 'ALL');
  const plan = (document.getElementById('plan-filter')?.value || 'ALL').toLowerCase();
  
  const rows = document.querySelectorAll('#schools-list-body tr.school-row');
  let visibleCount = 0;
  
  rows.forEach(row => {
    const text = (row.dataset.search || '').toLowerCase();
    const rowProv = row.dataset.province || '';
    const rowPlan = (row.dataset.plan || '').toLowerCase();
    
    const matchesQuery = !query || text.includes(query);
    const matchesProv = (prov === 'ALL') || rowProv.includes(prov);
    const matchesPlan = (plan === 'ALL') || rowPlan.includes(plan);
    
    if (matchesQuery && matchesProv && matchesPlan) {
      row.style.display = '';
      visibleCount++;
    } else {
      row.style.display = 'none';
    }
  });

  const emptyRow = document.getElementById('no-schools-row');
  if (emptyRow) {
    emptyRow.style.display = (visibleCount === 0) ? '' : 'none';
  }
  const countLabel = document.getElementById('schools-count-label');
  if (countLabel) {
    countLabel.textContent = `Showing ${visibleCount} schools`;
  }
}

function onPlanChange(prefix) {
  const planSelect = document.getElementById(prefix + '_plan_id');
  const tierInput = document.getElementById(prefix + '_plan_tier');
  const billNpr = document.getElementById(prefix + '_monthly_billing_npr');
  const bill = document.getElementById(prefix + '_monthly_billing');
  
  if (!planSelect) return;
  const opt = planSelect.options[planSelect.selectedIndex];
  if (opt && opt.value) {
    if (tierInput && (!tierInput.value || prefix === 'add')) {
      tierInput.value = opt.getAttribute('data-tier') || '';
    }
    const price = opt.getAttribute('data-price') || '0';
    if (billNpr) billNpr.value = parseFloat(price).toFixed(2);
    if (bill) bill.value = parseFloat(price).toFixed(2);
  }
}

function onBillingNprChange(prefix) {
  const billNpr = document.getElementById(prefix + '_monthly_billing_npr');
  const bill = document.getElementById(prefix + '_monthly_billing');
  if (billNpr && bill) {
    bill.value = billNpr.value;
  }
}

function openEditSchoolModal(school) {
  if (!school) return;
  
  document.getElementById('edit_school_id').value = school.id || '';
  document.getElementById('edit_school_code').value = school.school_code || '';
  document.getElementById('edit_name').value = school.name || '';
  
  const provSelect = document.getElementById('edit_province');
  if (provSelect) {
    provSelect.value = school.province || 'Bagmati Province';
    if (provSelect.selectedIndex === -1) {
      for (let i = 0; i < provSelect.options.length; i++) {
        if (provSelect.options[i].value.includes(school.province) || (school.province && school.province.includes(provSelect.options[i].value.split(' ')[0]))) {
          provSelect.selectedIndex = i;
          break;
        }
      }
    }
  }

  document.getElementById('edit_city').value = school.city || '';
  document.getElementById('edit_address').value = school.address || '';
  document.getElementById('edit_contact_person').value = school.contact_person || '';
  document.getElementById('edit_phone').value = school.phone || '';
  document.getElementById('edit_email').value = school.email || '';
  
  document.getElementById('edit_finance_contact').value = school.finance_contact || '';
  document.getElementById('edit_finance_phone').value = school.finance_phone || '';
  document.getElementById('edit_finance_email').value = school.finance_email || '';
  
  document.getElementById('edit_it_contact').value = school.it_contact || '';
  document.getElementById('edit_it_phone').value = school.it_phone || '';
  document.getElementById('edit_it_email').value = school.it_email || '';
  
  document.getElementById('edit_student_count').value = school.student_count ?? 0;
  document.getElementById('edit_teacher_count').value = school.teacher_count ?? 0;
  
  document.getElementById('edit_plan_id').value = school.plan_id || '';
  document.getElementById('edit_plan_tier').value = school.plan_tier || school.plan_name || '';
  
  const billNpr = parseFloat(school.monthly_billing_npr || 0).toFixed(2);
  const bill = parseFloat(school.monthly_billing || school.monthly_billing_npr || 0).toFixed(2);
  document.getElementById('edit_monthly_billing_npr').value = billNpr;
  document.getElementById('edit_monthly_billing').value = bill;
  
  document.getElementById('edit_joined_date').value = school.joined_date || '';
  document.getElementById('edit_renewal_date').value = school.renewal_date || '';
  document.getElementById('edit_status').value = school.status || 'Active';

  ModalManager.open('edit-school-modal');
  if (window.lucide) lucide.createIcons();
}

function openManagerPasswordModal(schoolId, schoolName, schoolCode, managerEmail, managerCode, managerName) {
  document.getElementById('mgr_modal_school_id').value = schoolId;
  document.getElementById('mgr-modal-school-name').innerText = schoolName;
  document.getElementById('mgr-modal-code').innerText = schoolCode;
  document.getElementById('mgr-modal-name').innerText = managerName || 'School Manager';
  document.getElementById('mgr-modal-email').innerText = managerEmail || 'Will be provisioned on reset';
  
  document.querySelector('input[name="mode"][value="auto"]').checked = true;
  toggleManagerPasswordMode('auto');
  
  ModalManager.open('manager-password-modal');
  if (window.lucide) lucide.createIcons();
}

function toggleManagerPasswordMode(mode) {
  const manualBox = document.getElementById('mgr-manual-pass-inputs');
  const passInp = document.getElementById('mgr_new_password');
  const confInp = document.getElementById('mgr_confirm_password');
  if (mode === 'manual') {
    manualBox.classList.remove('hidden');
    passInp.required = true;
    confInp.required = true;
  } else {
    manualBox.classList.add('hidden');
    passInp.required = false;
    confInp.required = false;
    passInp.value = '';
    confInp.value = '';
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide) lucide.createIcons();
});
</script>

<!-- Manage School Manager Login & Password Modal -->
<div id="manager-password-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">
          <i data-lucide="key-round" class="w-4 h-4"></i>
        </div>
        <div>
          <h3 class="font-bold text-slate-900 text-sm">School Manager Credentials</h3>
          <p class="text-[11px] text-slate-500" id="mgr-modal-school-name">School Name</p>
        </div>
      </div>
      <button type="button" onclick="ModalManager.close('manager-password-modal')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="schools.php" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
      <input type="hidden" name="action" value="reset_manager_password">
      <input type="hidden" name="school_id" id="mgr_modal_school_id" value="">

      <!-- Account Info Preview -->
      <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/80 space-y-1.5 text-xs">
        <div class="flex justify-between">
          <span class="text-slate-500">School Code:</span>
          <span class="font-mono font-bold text-slate-800" id="mgr-modal-code">-</span>
        </div>
        <div class="flex justify-between">
          <span class="text-slate-500">Manager Name:</span>
          <span class="font-semibold text-slate-800" id="mgr-modal-name">School Manager</span>
        </div>
        <div class="flex justify-between items-center">
          <span class="text-slate-500">Login Identifier (Email):</span>
          <span class="font-mono font-bold text-indigo-700 break-all" id="mgr-modal-email">-</span>
        </div>
      </div>

      <!-- Password Options -->
      <div class="space-y-2">
        <label class="block text-xs font-bold text-slate-700">Password Action Mode</label>
        <div class="grid grid-cols-2 gap-2 text-xs">
          <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 has-checked:border-indigo-500 has-checked:bg-indigo-50/40">
            <input type="radio" name="mode" value="auto" checked onchange="toggleManagerPasswordMode(this.value)" class="text-indigo-600 focus:ring-0">
            <span class="font-semibold text-slate-800">Auto-Generate</span>
          </label>
          <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 has-checked:border-indigo-500 has-checked:bg-indigo-50/40">
            <input type="radio" name="mode" value="manual" onchange="toggleManagerPasswordMode(this.value)" class="text-indigo-600 focus:ring-0">
            <span class="font-semibold text-slate-800">Manual Entry</span>
          </label>
        </div>
      </div>

      <!-- Manual Password Inputs (hidden by default) -->
      <div id="mgr-manual-pass-inputs" class="space-y-3 hidden">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">New Password (min 8 chars) *</label>
          <input type="password" name="new_password" id="mgr_new_password" placeholder="••••••••" minlength="8" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-500">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Confirm New Password *</label>
          <input type="password" name="confirm_password" id="mgr_confirm_password" placeholder="••••••••" minlength="8" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-500">
        </div>
      </div>

      <div class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-[11px] text-amber-800 flex items-start gap-2">
        <i data-lucide="shield-alert" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
        <span>Resetting credentials will invalidate the current password and mandate a first-login password change. The new password will be displayed once after submission.</span>
      </div>

      <div class="flex items-center justify-end gap-2 pt-2">
        <button type="button" onclick="ModalManager.close('manager-password-modal')" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl transition-colors shadow-xs flex items-center gap-1.5">
          <i data-lucide="key-round" class="w-3.5 h-3.5"></i>
          <span>Save & Reset Credentials</span>
        </button>
      </div>
    </form>
  </div>
</div>