<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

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
        $joinedDate = !empty($_POST['joined_date']) && isValidDate($_POST['joined_date']) ? $_POST['joined_date'] : date('Y-m-d');
        $renewalDate = !empty($_POST['renewal_date']) && isValidDate($_POST['renewal_date']) ? $_POST['renewal_date'] : null;

        // Status
        $validStatuses = ['Active', 'Suspended', 'Inactive', 'Prospect'];
        $status = in_array($_POST['status'] ?? '', $validStatuses, true) ? $_POST['status'] : 'Active';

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

        // Check Unique School Code
        $codeCheck = $pdo->prepare("SELECT id FROM schools WHERE school_code = ? LIMIT 1");
        $codeCheck->execute([$schoolCode]);
        if ($codeCheck->fetch()) {
            admin_flash('error', 'A school with code "' . htmlspecialchars($schoolCode) . '" already exists. Please use a unique EMIS/NEB code.');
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

            $newId = (int)$pdo->lastInsertId();
            admin_log($pdo, (int)$_SESSION['admin_id'], $newId, "Onboarded school: $name ($schoolCode)", 'Schools');
            admin_flash('success', 'School onboarded successfully.');
        } catch (PDOException $e) {
            admin_flash('error', 'Failed to onboard school: ' . $e->getMessage());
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
}

// Fetch active subscription plans for dropdowns
$plans = [];
try {
    $plans = $pdo->query("SELECT id, name, price_npr FROM subscription_plans WHERE status = 'Active' ORDER BY price_npr")->fetchAll();
} catch (PDOException $e) {
    $plans = [];
}

// Fetch all schools with associated plan name
$schools = [];
try {
    $schools = $pdo->query("SELECT s.*, p.name AS plan_name, p.price_npr AS plan_price 
        FROM schools s 
        LEFT JOIN subscription_plans p ON p.id = s.plan_id 
        ORDER BY s.id DESC")->fetchAll();
} catch (PDOException $e) {
    $schools = [];
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<!-- Main Viewport Area -->
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>

  <!-- Flash Notification Banner -->
  <?php if (!empty($_SESSION['admin_flash'])): 
      $flash = $_SESSION['admin_flash'];
      unset($_SESSION['admin_flash']);
      $isSuccess = ($flash['type'] === 'success');
      $isWarning = ($flash['type'] === 'warning');
      $bgClass = $isSuccess ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : ($isWarning ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-rose-50 border-rose-200 text-rose-800');
      $iconName = $isSuccess ? 'check-circle' : ($isWarning ? 'alert-triangle' : 'alert-circle');
  ?>
  <div class="px-4 sm:px-6 lg:px-8 pt-4">
    <div class="p-3.5 rounded-xl border flex items-center justify-between <?php echo $bgClass; ?>">
      <div class="flex items-center gap-2.5 text-xs font-semibold">
        <i data-lucide="<?php echo $iconName; ?>" class="w-4 h-4 shrink-0"></i>
        <span><?php echo htmlspecialchars($flash['message']); ?></span>
      </div>
      <button onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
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

      <!-- Filters & Search Bar -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <div class="flex-1 relative">
          <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
          <input 
            type="text" 
            id="school-search-input"
            oninput="filterSchools()"
            data-i18n-placeholder="school_search_placeholder"
            placeholder="<?php echo t('school_search_placeholder', 'Search school by name, code, contact, or city...'); ?>"
            class="w-full pl-10 pr-4 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F] text-slate-900"
          >
        </div>
        <div class="flex items-center gap-2">
          <select id="province-filter" onchange="filterSchools()" class="px-3 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 text-slate-700 font-medium focus:outline-none">
            <option value="ALL">All Provinces</option>
            <option value="Bagmati">Bagmati Province</option>
            <option value="Gandaki">Gandaki Province</option>
            <option value="Koshi">Koshi Province</option>
            <option value="Lumbini">Lumbini Province</option>
            <option value="Madhesh">Madhesh Province</option>
            <option value="Karnali">Karnali Province</option>
            <option value="Sudurpashchim">Sudurpashchim Province</option>
          </select>
          <select id="plan-filter" onchange="filterSchools()" class="px-3 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 text-slate-700 font-medium focus:outline-none">
            <option value="ALL">All Plans</option>
            <?php foreach ($plans as $p): ?>
              <option value="<?php echo admin_e($p['name']); ?>"><?php echo admin_e($p['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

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
                <td class="py-3 px-3 font-semibold text-slate-700"><?php echo number_format((int) $school['student_count']); ?></td>
                <td class="py-3 px-3 font-medium text-slate-600"><?php echo number_format((int) $school['teacher_count']); ?></td>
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
              <tr id="no-schools-row" style="<?php echo empty($schools) ? '' : 'display: none;'; ?>">
                <td colspan="9" class="py-8 text-center text-slate-400">
                  <?php echo empty($schools) ? 'No schools registered yet. Click &quot;Onboard New School&quot; to add your first institution.' : 'No matching schools found for the selected search or filters.'; ?>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="p-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
          <span id="schools-count-label">Showing <?php echo count($schools); ?> schools</span>
          <div class="flex gap-1">
            <button class="px-2.5 py-1 rounded border border-slate-200 hover:bg-slate-50 text-slate-600 disabled:opacity-50">Prev</button>
            <button class="px-2.5 py-1 rounded bg-[#E8752F] text-white font-bold">1</button>
            <button class="px-2.5 py-1 rounded border border-slate-200 hover:bg-slate-50 text-slate-600">Next</button>
          </div>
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
                  <input type="text" name="school_code" required placeholder="e.g. PVSS-31002" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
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
    // If not matched directly, try matching with/without Province suffix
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

document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide) lucide.createIcons();
});
</script>
