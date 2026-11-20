<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$activeNav = 'subscriptions';
$pageTitle = 'Active Subscriptions';
$breadcrumb = 'Finance';

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// Helper to check valid date
if (!function_exists('isValidDate')) {
    function isValidDate($date) {
        if (!$date) return false;
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}

// -------------------------------------------------------------
// POST Request Handlers: CRUD & Lifecycle
// -------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';
    
    // CSRF Verification
    if (!hash_equals($_SESSION['csrf_token'], $postedCsrf)) {
        admin_flash('error', 'Security validation failed (Invalid CSRF token). Please try again.');
        admin_redirect('subscriptions.php');
    }

    // 1. CREATE SUBSCRIPTION
    if ($action === 'create') {
        $schoolId = (int)($_POST['school_id'] ?? 0);
        $planId = (int)($_POST['plan_id'] ?? 0);
        $priceNpr = (float)($_POST['price_npr'] ?? 0);
        $billingCycle = $_POST['billing_cycle'] ?? 'Monthly';
        $billingMode = trim($_POST['billing_mode'] ?? 'Monthly Advance');
        $startDate = trim($_POST['start_date'] ?? date('Y-m-d'));
        $renewalDate = trim($_POST['renewal_date'] ?? '');
        $status = $_POST['status'] ?? 'Active';
        $paymentStatus = $_POST['payment_status'] ?? 'Paid';
        $paymentReference = trim($_POST['payment_reference'] ?? '');
        $autoDebit = isset($_POST['auto_debit']) ? 1 : 0;
        $notes = trim($_POST['notes'] ?? '');

        // Validation
        if (!$schoolId || !$planId) {
            admin_flash('error', 'Please select a valid school and subscription plan.');
            admin_redirect('subscriptions.php');
        }

        if (!isValidDate($startDate)) {
            $startDate = date('Y-m-d');
        }

        // Calculate renewal / period end if empty based on billing cycle
        if (!isValidDate($renewalDate)) {
            $months = ($billingCycle === 'Yearly') ? 12 : (($billingCycle === 'Quarterly') ? 3 : 1);
            $renewalDate = date('Y-m-d', strtotime("+$months months", strtotime($startDate)));
        }

        // Check if school already has an active subscription
        $checkActive = $pdo->prepare("SELECT id FROM subscriptions WHERE school_id = ? AND status IN ('Active', 'Trial')");
        $checkActive->execute([$schoolId]);
        if ($checkActive->fetch()) {
            admin_flash('error', 'This school already has an active/trial subscription. Please update or renew the existing subscription.');
            admin_redirect('subscriptions.php');
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO subscriptions (
                school_id, plan_id, billing_cycle, billing_mode, price_npr, 
                start_date, current_period_start, current_period_end, renewal_date, 
                status, payment_status, payment_reference, auto_debit, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $schoolId, $planId, $billingCycle, $billingMode, $priceNpr,
                $startDate, $startDate, $renewalDate, $renewalDate,
                $status, $paymentStatus, $paymentReference, $autoDebit, $notes
            ]);
            $newSubId = $pdo->lastInsertId();

            // Synchronize schools table
            $syncSchool = $pdo->prepare("UPDATE schools SET plan_id = ?, monthly_billing_npr = ?, monthly_billing = ?, renewal_date = ?, status = ? WHERE id = ?");
            $syncSchool->execute([$planId, $priceNpr, $priceNpr, $renewalDate, $status, $schoolId]);

            $pdo->commit();

            admin_log($pdo, (int)$_SESSION['admin_id'], $schoolId, "Created SaaS Subscription #$newSubId", "Subscriptions");
            admin_flash('success', 'Subscription created successfully.');
        } catch (Exception $e) {
            $pdo->rollBack();
            admin_flash('error', 'Database error: ' . $e->getMessage());
        }
        admin_redirect('subscriptions.php');
    }

    // 2. UPDATE / EDIT SUBSCRIPTION
    elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $planId = (int)($_POST['plan_id'] ?? 0);
        $priceNpr = (float)($_POST['price_npr'] ?? 0);
        $billingCycle = $_POST['billing_cycle'] ?? 'Monthly';
        $billingMode = trim($_POST['billing_mode'] ?? 'Monthly Advance');
        $startDate = trim($_POST['start_date'] ?? '');
        $currentPeriodStart = trim($_POST['current_period_start'] ?? '');
        $renewalDate = trim($_POST['renewal_date'] ?? '');
        $status = $_POST['status'] ?? 'Active';
        $paymentStatus = $_POST['payment_status'] ?? 'Paid';
        $paymentReference = trim($_POST['payment_reference'] ?? '');
        $autoDebit = isset($_POST['auto_debit']) ? 1 : 0;
        $notes = trim($_POST['notes'] ?? '');

        if (!$id || !$planId) {
            admin_flash('error', 'Invalid subscription parameters.');
            admin_redirect('subscriptions.php');
        }

        // Fetch existing
        $fetchSub = $pdo->prepare("SELECT * FROM subscriptions WHERE id = ?");
        $fetchSub->execute([$id]);
        $existing = $fetchSub->fetch();
        if (!$existing) {
            admin_flash('error', 'Subscription record not found.');
            admin_redirect('subscriptions.php');
        }

        if (!isValidDate($startDate)) $startDate = $existing['start_date'];
        if (!isValidDate($currentPeriodStart)) $currentPeriodStart = $existing['current_period_start'];
        if (!isValidDate($renewalDate)) $renewalDate = $existing['renewal_date'];

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("UPDATE subscriptions SET 
                plan_id = ?, billing_cycle = ?, billing_mode = ?, price_npr = ?,
                start_date = ?, current_period_start = ?, current_period_end = ?, renewal_date = ?,
                status = ?, payment_status = ?, payment_reference = ?, auto_debit = ?, notes = ?, updated_at = NOW()
                WHERE id = ?");

            $stmt->execute([
                $planId, $billingCycle, $billingMode, $priceNpr,
                $startDate, $currentPeriodStart, $renewalDate, $renewalDate,
                $status, $paymentStatus, $paymentReference, $autoDebit, $notes,
                $id
            ]);

            // Synchronize school
            $schoolStatus = ($status === 'Cancelled') ? 'Inactive' : (($status === 'Suspended') ? 'Suspended' : 'Active');
            $syncSchool = $pdo->prepare("UPDATE schools SET plan_id = ?, monthly_billing_npr = ?, monthly_billing = ?, renewal_date = ?, status = ? WHERE id = ?");
            $syncSchool->execute([$planId, $priceNpr, $priceNpr, $renewalDate, $schoolStatus, $existing['school_id']]);

            $pdo->commit();

            admin_log($pdo, (int)$_SESSION['admin_id'], (int)$existing['school_id'], "Updated Subscription #$id", "Subscriptions");
            admin_flash('success', 'Subscription details updated successfully.');
        } catch (Exception $e) {
            $pdo->rollBack();
            admin_flash('error', 'Database error: ' . $e->getMessage());
        }
        admin_redirect('subscriptions.php');
    }

    // 3. RENEW SUBSCRIPTION
    elseif ($action === 'renew') {
        $id = (int)($_POST['id'] ?? 0);
        $extensionMonths = max(1, (int)($_POST['extension_months'] ?? 1));
        $paymentStatus = $_POST['payment_status'] ?? 'Paid';
        $paymentReference = trim($_POST['payment_reference'] ?? 'RENEW-' . strtoupper(substr(uniqid(), -6)));

        $fetchSub = $pdo->prepare("SELECT * FROM subscriptions WHERE id = ?");
        $fetchSub->execute([$id]);
        $sub = $fetchSub->fetch();

        if (!$sub) {
            admin_flash('error', 'Subscription not found.');
            admin_redirect('subscriptions.php');
        }

        // Calculate next billing period
        $baseDate = ($sub['renewal_date'] && strtotime($sub['renewal_date']) > time()) ? $sub['renewal_date'] : date('Y-m-d');
        $newPeriodStart = $baseDate;
        $newRenewalDate = date('Y-m-d', strtotime("+$extensionMonths months", strtotime($baseDate)));

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("UPDATE subscriptions SET 
                current_period_start = ?, current_period_end = ?, renewal_date = ?, 
                payment_status = ?, payment_reference = ?, status = 'Active', updated_at = NOW()
                WHERE id = ?");
            $stmt->execute([$newPeriodStart, $newRenewalDate, $newRenewalDate, $paymentStatus, $paymentReference, $id]);

            // Sync school renewal date and ensure status is Active
            $syncSchool = $pdo->prepare("UPDATE schools SET renewal_date = ?, status = 'Active' WHERE id = ?");
            $syncSchool->execute([$newRenewalDate, $sub['school_id']]);

            $pdo->commit();

            admin_log($pdo, (int)$_SESSION['admin_id'], (int)$sub['school_id'], "Renewed Subscription #$id (Extended $extensionMonths mo to $newRenewalDate)", "Subscriptions");
            admin_flash('success', "Subscription renewed successfully until $newRenewalDate.");
        } catch (Exception $e) {
            $pdo->rollBack();
            admin_flash('error', 'Renewal failed: ' . $e->getMessage());
        }
        admin_redirect('subscriptions.php');
    }

    // 4. STATUS CHANGE (ACTIVATE / SUSPEND / CANCEL)
    elseif ($action === 'change_status') {
        $id = (int)($_POST['id'] ?? 0);
        $targetStatus = $_POST['target_status'] ?? '';
        $allowed = ['Active', 'Trial', 'Suspended', 'Cancelled', 'Expired'];

        if (!in_array($targetStatus, $allowed, true)) {
            admin_flash('error', 'Invalid status specified.');
            admin_redirect('subscriptions.php');
        }

        $fetchSub = $pdo->prepare("SELECT * FROM subscriptions WHERE id = ?");
        $fetchSub->execute([$id]);
        $sub = $fetchSub->fetch();

        if (!$sub) {
            admin_flash('error', 'Subscription not found.');
            admin_redirect('subscriptions.php');
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("UPDATE subscriptions SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$targetStatus, $id]);

            // Sync school status if consequential
            $schoolStatus = ($targetStatus === 'Active' || $targetStatus === 'Trial') ? 'Active' : (($targetStatus === 'Suspended') ? 'Suspended' : 'Inactive');
            $syncSchool = $pdo->prepare("UPDATE schools SET status = ? WHERE id = ?");
            $syncSchool->execute([$schoolStatus, $sub['school_id']]);

            $pdo->commit();

            admin_log($pdo, (int)$_SESSION['admin_id'], (int)$sub['school_id'], "Changed Subscription #$id status to $targetStatus", "Subscriptions");
            admin_flash('success', "Subscription status updated to $targetStatus.");
        } catch (Exception $e) {
            $pdo->rollBack();
            admin_flash('error', 'Status update failed: ' . $e->getMessage());
        }
        admin_redirect('subscriptions.php');
    }

    // 5. DELETE SUBSCRIPTION (SAFE)
    elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);

        $fetchSub = $pdo->prepare("SELECT * FROM subscriptions WHERE id = ?");
        $fetchSub->execute([$id]);
        $sub = $fetchSub->fetch();

        if (!$sub) {
            admin_flash('error', 'Subscription not found.');
            admin_redirect('subscriptions.php');
        }

        // Check if school has payments in payments table
        $chkPayments = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE school_id = ?");
        $chkPayments->execute([$sub['school_id']]);
        $paymentCount = (int)$chkPayments->fetchColumn();

        if ($paymentCount > 0 && $sub['status'] === 'Active') {
            admin_flash('error', "Cannot hard-delete active subscription with $paymentCount historical payment ledger entries. Please Cancel or Suspend instead to preserve audit integrity.");
            admin_redirect('subscriptions.php');
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM subscriptions WHERE id = ?");
            $stmt->execute([$id]);

            admin_log($pdo, (int)$_SESSION['admin_id'], (int)$sub['school_id'], "Deleted Subscription #$id", "Subscriptions");
            admin_flash('success', 'Subscription deleted successfully.');
        } catch (Exception $e) {
            admin_flash('error', 'Deletion blocked by database constraint: ' . $e->getMessage());
        }
        admin_redirect('subscriptions.php');
    }

    // 6. SYNC BILLINGS
    elseif ($action === 'sync') {
        try {
            // Keep schools table in sync with active subscriptions
            $syncSql = "UPDATE schools s 
                        JOIN subscriptions sub ON sub.school_id = s.id AND sub.status IN ('Active', 'Trial')
                        SET s.plan_id = sub.plan_id, 
                            s.monthly_billing_npr = sub.price_npr, 
                            s.monthly_billing = sub.price_npr, 
                            s.renewal_date = sub.renewal_date";
            $pdo->exec($syncSql);
            admin_log($pdo, (int)$_SESSION['admin_id'], null, "Manually synced subscription ledger and metrics", "Subscriptions");
            admin_flash('success', 'Subscription metrics synced successfully with billing ledgers.');
        } catch (Exception $e) {
            admin_flash('error', 'Sync failed: ' . $e->getMessage());
        }
        admin_redirect('subscriptions.php');
    }
}

// -------------------------------------------------------------
// READ / FILTERING & DATA GATHERING
// -------------------------------------------------------------
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$planFilter = (int)($_GET['plan_id'] ?? 0);

// Base query
$query = "SELECT s.*, 
                 sch.name AS school_name, 
                 sch.school_code, 
                 sch.city, 
                 sch.province,
                 sch.contact_person,
                 p.name AS plan_name, 
                 p.price_npr AS default_plan_price
          FROM subscriptions s
          JOIN schools sch ON sch.id = s.school_id
          JOIN subscription_plans p ON p.id = s.plan_id
          WHERE 1=1";

$params = [];

if ($search !== '') {
    $query .= " AND (sch.name LIKE ? OR sch.school_code LIKE ? OR sch.city LIKE ?)";
    $term = "%$search%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if ($statusFilter !== '' && $statusFilter !== 'All') {
    $query .= " AND s.status = ?";
    $params[] = $statusFilter;
}

if ($planFilter > 0) {
    $query .= " AND s.plan_id = ?";
    $params[] = $planFilter;
}

$query .= " ORDER BY s.id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$subscriptions = $stmt->fetchAll();

// Dynamic Financial Metrics
$mrrQuery = "SELECT 
                COALESCE(SUM(CASE 
                    WHEN billing_cycle = 'Yearly' THEN price_npr / 12 
                    WHEN billing_cycle = 'Quarterly' THEN price_npr / 3 
                    ELSE price_npr 
                END), 0) AS mrr,
                COUNT(*) AS active_paid_count
             FROM subscriptions 
             WHERE status = 'Active'";
$metricRow = $pdo->query($mrrQuery)->fetch();
$mrr = (float)($metricRow['mrr'] ?? 0);
$activePaidCount = (int)($metricRow['active_paid_count'] ?? 0);

// Trial count
$trialCount = (int)$pdo->query("SELECT COUNT(*) FROM subscriptions WHERE status = 'Trial'")->fetchColumn();

// Total count
$totalCount = (int)$pdo->query("SELECT COUNT(*) FROM subscriptions")->fetchColumn();

// Churn count
$churnCount = (int)$pdo->query("SELECT COUNT(*) FROM subscriptions WHERE status IN ('Cancelled', 'Expired')")->fetchColumn();
$churnRate = ($totalCount > 0) ? round(($churnCount / $totalCount) * 100, 1) : 0.0;

$arr = $mrr * 12;
$arpu = ($activePaidCount > 0) ? round($mrr / $activePaidCount) : 0;

// Fetch Schools list for Add modal
$availableSchools = $pdo->query("SELECT id, name, school_code, city, province FROM schools ORDER BY name ASC")->fetchAll();

// Fetch Plans list for Add modal
$availablePlans = $pdo->query("SELECT id, name, price_npr FROM subscription_plans WHERE status = 'Active' ORDER BY price_npr ASC")->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<!-- Main Viewport Area -->
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>

  <!-- Flash Message Banner -->
  <?php if (!empty($_SESSION['admin_flash'])): 
      $flash = $_SESSION['admin_flash'];
      unset($_SESSION['admin_flash']);
      $isSuccess = ($flash['type'] === 'success');
  ?>
  <div class="px-4 sm:px-6 lg:px-8 pt-4">
    <div class="p-3.5 rounded-xl border flex items-center justify-between <?php echo $isSuccess ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'; ?>">
      <div class="flex items-center gap-2.5 text-xs font-semibold">
        <i data-lucide="<?php echo $isSuccess ? 'check-circle' : 'alert-circle'; ?>" class="w-4 h-4 shrink-0"></i>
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="admin_subscriptions"><?php echo t('admin_subscriptions', 'SaaS Subscriptions & Billing'); ?></h1>
          <p class="text-xs text-slate-500 mt-1" data-i18n="subscriptions_subtitle"><?php echo t('subscriptions_subtitle', 'Tenant subscription lifecycle and recurring revenue management'); ?></p>
        </div>
        <div class="flex items-center gap-2">
          <a href="plans.php" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="layers" class="w-4 h-4 text-[#E8752F]"></i>
            <span data-i18n="nav_plans"><?php echo t('admin_plans', 'View Pricing Plans'); ?></span>
          </a>
          
          <button onclick="ModalManager.open('create-subscription-modal')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span data-i18n="sub_new_title"><?php echo t('sub_new_title', 'Add Subscription'); ?></span>
          </button>

          <form method="POST" action="subscriptions.php" class="m-0">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="action" value="sync">
            <button type="submit" class="px-3.5 py-2 text-xs font-bold bg-slate-800 text-white rounded-xl hover:bg-slate-700 transition-colors shadow-sm flex items-center gap-1.5" title="<?php echo t('btn_sync', 'Synchronize calculations with schools'); ?>">
              <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
              <span data-i18n="btn_sync"><?php echo t('btn_sync', 'Sync Billings'); ?></span>
            </button>
          </form>
        </div>
      </div>

      <!-- Financial Metrics Cards (NPR) -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="text-xs font-semibold text-slate-400" data-i18n="admin_mrr"><?php echo t('admin_mrr', 'Monthly Recurring Revenue (MRR)'); ?></div>
          <div class="text-2xl font-black text-slate-900 mt-1">रू <?php echo number_format($mrr); ?></div>
          <span class="text-[11px] text-emerald-600 font-bold"><?php echo t('active_subscriptions_revenue', 'Active subscriptions revenue'); ?></span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="text-xs font-semibold text-slate-400"><?php echo t('arr_label', 'Annualized Run Rate (ARR)'); ?></div>
          <div class="text-2xl font-black text-slate-900 mt-1">रू <?php echo number_format($arr); ?></div>
          <span class="text-[11px] text-slate-500"><?php echo t('based_on_paid_schools', 'Based on active schools'); ?> (<?php echo $activePaidCount; ?>)</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="text-xs font-semibold text-slate-400"><?php echo t('arpu_label', 'Average Revenue Per School (ARPU)'); ?></div>
          <div class="text-2xl font-black text-slate-900 mt-1">रू <?php echo number_format($arpu); ?> / mo</div>
          <span class="text-[11px] text-blue-600 font-bold"><?php echo t('platform_wide_average', 'Platform-wide average'); ?></span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="text-xs font-semibold text-slate-400"><?php echo t('churn_rate', 'Churn Rate'); ?></div>
          <div class="text-2xl font-black <?php echo $churnRate > 0 ? 'text-amber-600' : 'text-emerald-600'; ?> mt-1"><?php echo number_format($churnRate, 1); ?>%</div>
          <span class="text-[11px] text-slate-500"><?php echo $churnCount; ?> <?php echo t('cancellations_on_record', 'cancellations on record'); ?></span>
        </div>
      </div>

      <!-- Filters & Search Toolbar -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6">
        <form method="GET" action="subscriptions.php" class="flex flex-col md:flex-row items-center justify-between gap-3 text-xs">
          <div class="flex-1 w-full md:w-auto flex items-center gap-2">
            <div class="relative flex-1">
              <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
              <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="<?php echo t('school_search_placeholder', 'Search school name, code, city...'); ?>" class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            
            <select name="status" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <option value="All" <?php echo ($statusFilter === 'All' || $statusFilter === '') ? 'selected' : ''; ?> data-i18n="status_all"><?php echo t('status_all', 'All Statuses'); ?></option>
              <option value="Active" <?php echo ($statusFilter === 'Active') ? 'selected' : ''; ?> data-i18n="status_active"><?php echo t('status_active', 'Active'); ?></option>
              <option value="Trial" <?php echo ($statusFilter === 'Trial') ? 'selected' : ''; ?> data-i18n="status_trial"><?php echo t('status_trial', 'Trial'); ?></option>
              <option value="Suspended" <?php echo ($statusFilter === 'Suspended') ? 'selected' : ''; ?> data-i18n="status_suspended"><?php echo t('status_suspended', 'Suspended'); ?></option>
              <option value="Cancelled" <?php echo ($statusFilter === 'Cancelled') ? 'selected' : ''; ?> data-i18n="btn_cancel"><?php echo t('btn_cancel', 'Cancelled'); ?></option>
              <option value="Expired" <?php echo ($statusFilter === 'Expired') ? 'selected' : ''; ?>><?php echo t('status_overdue', 'Expired'); ?></option>
            </select>

            <select name="plan_id" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <option value="0" data-i18n="school_all_plans"><?php echo t('school_all_plans', 'All Tiers'); ?></option>
              <?php foreach($availablePlans as $p): ?>
              <option value="<?php echo $p['id']; ?>" <?php echo ($planFilter === (int)$p['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($p['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="flex items-center gap-2 w-full md:w-auto justify-end">
            <button type="submit" class="px-4 py-2 bg-[#E8752F] text-white rounded-xl font-bold hover:bg-[#D46320] transition-colors" data-i18n="btn_filter">
              <?php echo t('btn_filter', 'Filter'); ?>
            </button>
            <?php if($search !== '' || ($statusFilter !== '' && $statusFilter !== 'All') || $planFilter > 0): ?>
            <a href="subscriptions.php" class="px-3 py-2 border border-slate-200 rounded-xl text-slate-500 hover:bg-slate-50" data-i18n="btn_reset">
              <?php echo t('btn_reset', 'Clear'); ?>
            </a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <!-- Subscriptions Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
          <h3 class="font-bold text-slate-900 text-sm"><?php echo t('subscriptions_title', 'Active School Subscriptions'); ?> (<?php echo $activePaidCount; ?> + <?php echo $trialCount; ?>)</h3>
          <div class="flex items-center gap-2">
            <span class="text-xs text-slate-500"><?php echo t('settings_currency', 'Currency'); ?>: <strong class="text-slate-800">NPR (रू)</strong></span>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold" data-i18n="school_name"><?php echo t('school_name', 'School Name'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="sub_plan"><?php echo t('sub_plan', 'Tier'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="school_billing"><?php echo t('school_billing', 'Monthly (NPR)'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="sub_billing_cycle"><?php echo t('sub_billing_cycle', 'Billing Mode'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="sub_start_date"><?php echo t('sub_start_date', 'Activation Date'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="sub_next_billing"><?php echo t('sub_next_billing', 'Next Renewal'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="pay_method"><?php echo t('pay_method', 'Payment / Auto-Debit'); ?></th>
                <th class="py-3 px-4 font-semibold text-right" data-i18n="school_actions"><?php echo t('school_actions', 'Actions'); ?></th>
              </tr>
            </thead>
            <tbody id="subscriptions-table-body" class="divide-y divide-slate-100">
              <?php if (empty($subscriptions)): ?>
              <tr>
                <td colspan="8" class="py-12 text-center text-slate-400 font-medium">
                  <div class="flex flex-col items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-orange-50 text-[#E8752F] flex items-center justify-center">
                      <i data-lucide="layers" class="w-6 h-6"></i>
                    </div>
                    <div>
                      <div class="text-sm font-bold text-slate-700">No Subscriptions Found</div>
                      <p class="text-xs text-slate-400 mt-0.5">There are no active or matching subscription records in the system.</p>
                    </div>
                    <button type="button" onclick="ModalManager.open('create-subscription-modal')" class="mt-2 px-4 py-2 bg-[#E8752F] text-white rounded-xl text-xs font-bold hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-1.5">
                      <i data-lucide="plus-circle" class="w-4 h-4"></i>
                      <span>Add New Subscription</span>
                    </button>
                  </div>
                </td>
              </tr>
              <?php else: ?>
              <?php foreach ($subscriptions as $sub): 
                  // Tier badge styling
                  $planBadgeClass = match($sub['plan_name']) {
                      'Enterprise' => 'bg-orange-50 text-[#E8752F] border border-orange-200',
                      'Professional' => 'bg-blue-50 text-blue-700 border border-blue-200',
                      default => 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                  };

                  // Status badge
                  $statusBadgeClass = match($sub['status']) {
                      'Active' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                      'Trial' => 'bg-purple-50 text-purple-700 border border-purple-200',
                      'Suspended' => 'bg-amber-50 text-amber-700 border border-amber-200',
                      'Cancelled' => 'bg-rose-50 text-rose-700 border border-rose-200',
                      'Expired' => 'bg-slate-100 text-slate-600 border border-slate-200',
                      default => 'bg-slate-50 text-slate-700'
                  };

                  $renewalTime = strtotime($sub['renewal_date']);
                  $isDueSoon = ($renewalTime <= strtotime('+7 days')) && in_array($sub['status'], ['Active', 'Trial']);
              ?>
              <tr class="hover:bg-slate-50 transition-colors">
                <td class="py-3 px-4">
                  <div class="font-bold text-slate-900"><?php echo htmlspecialchars($sub['school_name']); ?></div>
                  <div class="text-[11px] text-slate-400">
                    <?php echo htmlspecialchars($sub['school_code']); ?> • <?php echo htmlspecialchars($sub['city'] ?: $sub['province']); ?>
                  </div>
                </td>
                <td class="py-3 px-3">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $planBadgeClass; ?>">
                    <?php echo htmlspecialchars($sub['plan_name']); ?>
                  </span>
                  <div class="mt-1">
                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold <?php echo $statusBadgeClass; ?>">
                      <?php echo htmlspecialchars($sub['status']); ?>
                    </span>
                  </div>
                </td>
                <td class="py-3 px-3 font-bold text-slate-900">
                  रू <?php echo number_format((float)$sub['price_npr']); ?>
                  <div class="text-[10px] text-slate-400 font-normal">/ <?php echo strtolower($sub['billing_cycle']); ?></div>
                </td>
                <td class="py-3 px-3 text-slate-600 font-medium">
                  <?php echo htmlspecialchars($sub['billing_mode'] ?: ($sub['billing_cycle'] . ' Advance')); ?>
                </td>
                <td class="py-3 px-3 text-slate-500 font-medium">
                  <?php echo htmlspecialchars($sub['start_date']); ?>
                </td>
                <td class="py-3 px-3">
                  <div class="font-semibold <?php echo $isDueSoon ? 'text-amber-600' : 'text-slate-800'; ?>">
                    <?php echo htmlspecialchars($sub['renewal_date']); ?>
                  </div>
                  <?php if ($isDueSoon): ?>
                  <span class="text-[9px] font-bold text-amber-600 bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200">Due Soon</span>
                  <?php endif; ?>
                </td>
                <td class="py-3 px-3">
                  <?php if ($sub['payment_status'] === 'Paid'): ?>
                  <span class="text-emerald-600 font-bold flex items-center gap-1">
                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i> <?php echo $sub['auto_debit'] ? 'eSewa / Auto' : 'Paid'; ?>
                  </span>
                  <?php elseif ($sub['payment_status'] === 'Pending'): ?>
                  <span class="text-amber-600 font-bold flex items-center gap-1">
                    <i data-lucide="clock" class="w-3.5 h-3.5"></i> Pending
                  </span>
                  <?php else: ?>
                  <span class="text-rose-600 font-bold flex items-center gap-1">
                    <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i> <?php echo htmlspecialchars($sub['payment_status']); ?>
                  </span>
                  <?php endif; ?>
                </td>
                <td class="py-3 px-4 text-right">
                  <div class="flex items-center justify-end gap-1.5">
                    <!-- View Details -->
                    <button onclick='viewSubscription(<?php echo json_encode($sub); ?>)' class="p-1.5 rounded-lg border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-100" title="View Details">
                      <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                    </button>

                    <!-- Edit -->
                    <button onclick='editSubscription(<?php echo json_encode($sub); ?>)' class="p-1.5 rounded-lg border border-slate-200 text-slate-600 hover:text-[#E8752F] hover:bg-slate-100" title="Edit Subscription">
                      <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                    </button>

                    <!-- Renew -->
                    <button onclick='renewSubscription(<?php echo json_encode($sub); ?>)' class="p-1.5 rounded-lg border border-emerald-200 text-emerald-700 bg-emerald-50 hover:bg-emerald-100" title="Renew Billing Period">
                      <i data-lucide="calendar-plus" class="w-3.5 h-3.5"></i>
                    </button>

                    <!-- Send Invoice / Toast -->
                    <button onclick="Toast.info('Invoice Sent', 'Billing reminder sent to <?php echo addslashes($sub['contact_person'] ?: $sub['school_name']); ?>')" class="text-xs font-semibold text-[#E8752F] hover:underline px-1.5 py-1">
                      Invoice
                    </button>

                    <!-- Quick Status Toggle Dropdown / Form -->
                    <form method="POST" action="subscriptions.php" class="m-0 inline" onsubmit="return confirm('Change status for this subscription?');">
                      <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                      <input type="hidden" name="action" value="change_status">
                      <input type="hidden" name="id" value="<?php echo $sub['id']; ?>">
                      <?php if ($sub['status'] === 'Active'): ?>
                      <input type="hidden" name="target_status" value="Suspended">
                      <button type="submit" class="p-1.5 rounded-lg text-amber-600 hover:bg-amber-50" title="Suspend Subscription">
                        <i data-lucide="pause-circle" class="w-3.5 h-3.5"></i>
                      </button>
                      <?php else: ?>
                      <input type="hidden" name="target_status" value="Active">
                      <button type="submit" class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-50" title="Activate Subscription">
                        <i data-lucide="play-circle" class="w-3.5 h-3.5"></i>
                      </button>
                      <?php endif; ?>
                    </form>

                    <!-- Safe Delete -->
                    <form method="POST" action="subscriptions.php" class="m-0 inline" onsubmit="return confirm('Are you sure you want to delete this subscription? If linked to payments, it should be cancelled instead.');">
                      <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?php echo $sub['id']; ?>">
                      <button type="submit" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50" title="Delete Subscription">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

<!-- ============================================================= -->
<!-- MODAL: ADD NEW SUBSCRIPTION -->
<!-- ============================================================= -->
<div id="create-subscription-modal" class="modal-container fixed inset-0 z-50 hidden flex items-center justify-center p-4">
  <div class="modal-backdrop fixed inset-0 bg-slate-900/50 backdrop-blur-xs opacity-0 transition-opacity" onclick="ModalManager.close('create-subscription-modal')"></div>
  <div class="modal-dialog relative w-full max-w-xl max-h-[90vh] overflow-y-auto bg-white rounded-2xl shadow-2xl border border-slate-200 transform scale-95 opacity-0 transition-all z-10">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-20">
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-lg bg-orange-50 text-[#E8752F] flex items-center justify-center">
          <i data-lucide="layers" class="w-4 h-4"></i>
        </div>
        <h3 class="font-bold text-slate-900 text-sm">Add New School Subscription</h3>
      </div>
      <button onclick="ModalManager.close('create-subscription-modal')" class="text-slate-400 hover:text-slate-600">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="subscriptions.php" class="p-5 space-y-4 text-xs">
      <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
      <input type="hidden" name="action" value="create">

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <!-- School Selection -->
        <div class="sm:col-span-2">
          <label class="block font-semibold text-slate-700 mb-1">Select School / Tenant *</label>
          <select name="school_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            <option value="">-- Choose Tenant School --</option>
            <?php foreach($availableSchools as $sc): ?>
            <option value="<?php echo $sc['id']; ?>"><?php echo htmlspecialchars($sc['name'] . ' (' . $sc['school_code'] . ') - ' . $sc['city']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Plan Selection -->
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Subscription Plan *</label>
          <select name="plan_id" id="create-plan-id" required onchange="updateCreatePrice(this)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            <option value="">-- Select Plan --</option>
            <?php foreach($availablePlans as $pl): ?>
            <option value="<?php echo $pl['id']; ?>" data-price="<?php echo $pl['price_npr']; ?>"><?php echo htmlspecialchars($pl['name'] . ' (रू ' . number_format($pl['price_npr']) . ')'); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Price -->
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Agreed Monthly Fee (NPR) *</label>
          <input type="number" step="0.01" name="price_npr" id="create-price-npr" required placeholder="15000.00" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>

        <!-- Billing Cycle -->
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Billing Cycle</label>
          <select name="billing_cycle" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            <option value="Monthly">Monthly</option>
            <option value="Quarterly">Quarterly</option>
            <option value="Yearly">Yearly</option>
          </select>
        </div>

        <!-- Billing Mode -->
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Billing Mode</label>
          <input type="text" name="billing_mode" value="Monthly Advance" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>

        <!-- Start Date -->
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Activation / Start Date *</label>
          <input type="date" name="start_date" value="<?php echo date('Y-m-d'); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>

        <!-- Next Renewal -->
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Next Renewal Date</label>
          <input type="date" name="renewal_date" value="<?php echo date('Y-m-d', strtotime('+1 month')); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>

        <!-- Initial Status -->
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Subscription Status</label>
          <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            <option value="Active">Active</option>
            <option value="Trial">Trial Period</option>
          </select>
        </div>

        <!-- Payment Status -->
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Initial Payment Status</label>
          <select name="payment_status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            <option value="Paid">Paid / Settled</option>
            <option value="Pending">Pending / Invoice Due</option>
          </select>
        </div>

        <!-- Auto Debit Toggle -->
        <div class="sm:col-span-2 flex items-center gap-2 pt-1">
          <input type="checkbox" name="auto_debit" id="create-auto-debit" value="1" checked class="rounded border-slate-300 text-[#E8752F] focus:ring-[#E8752F]">
          <label for="create-auto-debit" class="font-medium text-slate-700">Enable Auto-Debit / Recurring eSewa Gateway</label>
        </div>

        <!-- Notes -->
        <div class="sm:col-span-2">
          <label class="block font-semibold text-slate-700 mb-1">Administrative Notes</label>
          <textarea name="notes" rows="2" placeholder="e.g. Approved by Nepal Regional Coordinator with 10% pilot discount" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"></textarea>
        </div>
      </div>

      <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
        <button type="button" onclick="ModalManager.close('create-subscription-modal')" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 font-semibold hover:bg-slate-50">Cancel</button>
        <button type="submit" class="px-4 py-2 bg-[#E8752F] text-white rounded-xl font-bold hover:bg-[#D46320]">Create Subscription</button>
      </div>
    </form>
  </div>
</div>

<!-- ============================================================= -->
<!-- MODAL: EDIT SUBSCRIPTION -->
<!-- ============================================================= -->
<div id="edit-subscription-modal" class="modal-container fixed inset-0 z-50 hidden flex items-center justify-center p-4">
  <div class="modal-backdrop fixed inset-0 bg-slate-900/50 backdrop-blur-xs opacity-0 transition-opacity" onclick="ModalManager.close('edit-subscription-modal')"></div>
  <div class="modal-dialog relative w-full max-w-xl max-h-[90vh] overflow-y-auto bg-white rounded-2xl shadow-2xl border border-slate-200 transform scale-95 opacity-0 transition-all z-10">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-20">
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-lg bg-orange-50 text-[#E8752F] flex items-center justify-center">
          <i data-lucide="edit-3" class="w-4 h-4"></i>
        </div>
        <h3 class="font-bold text-slate-900 text-sm">Edit Subscription Details</h3>
      </div>
      <button onclick="ModalManager.close('edit-subscription-modal')" class="text-slate-400 hover:text-slate-600">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="subscriptions.php" class="p-5 space-y-4 text-xs">
      <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id" id="edit-id">

      <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
        <div class="text-[11px] text-slate-400 font-medium">Tenant School</div>
        <div class="font-bold text-slate-900 text-sm" id="edit-school-name">Kathmandu Valley Sec. School</div>
        <div class="text-[11px] text-slate-500" id="edit-school-code">KVSS-27014</div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <!-- Plan Selection -->
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Subscription Plan *</label>
          <select name="plan_id" id="edit-plan-id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            <?php foreach($availablePlans as $pl): ?>
            <option value="<?php echo $pl['id']; ?>"><?php echo htmlspecialchars($pl['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Price -->
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Fee (NPR) *</label>
          <input type="number" step="0.01" name="price_npr" id="edit-price-npr" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>

        <!-- Billing Cycle -->
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Billing Cycle</label>
          <select name="billing_cycle" id="edit-billing-cycle" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            <option value="Monthly">Monthly</option>
            <option value="Quarterly">Quarterly</option>
            <option value="Yearly">Yearly</option>
          </select>
        </div>

        <!-- Billing Mode -->
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Billing Mode</label>
          <input type="text" name="billing_mode" id="edit-billing-mode" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>

        <!-- Start Date -->
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Activation Date</label>
          <input type="date" name="start_date" id="edit-start-date" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>

        <!-- Next Renewal -->
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Next Renewal Date</label>
          <input type="date" name="renewal_date" id="edit-renewal-date" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>

        <!-- Status -->
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Subscription Status</label>
          <select name="status" id="edit-status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            <option value="Active">Active</option>
            <option value="Trial">Trial</option>
            <option value="Suspended">Suspended</option>
            <option value="Cancelled">Cancelled</option>
            <option value="Expired">Expired</option>
          </select>
        </div>

        <!-- Payment Status -->
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Payment Status</label>
          <select name="payment_status" id="edit-payment-status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            <option value="Paid">Paid / Settled</option>
            <option value="Pending">Pending</option>
            <option value="Overdue">Overdue</option>
            <option value="Waived">Waived</option>
          </select>
        </div>

        <!-- Auto Debit Toggle -->
        <div class="sm:col-span-2 flex items-center gap-2">
          <input type="checkbox" name="auto_debit" id="edit-auto-debit" value="1" class="rounded border-slate-300 text-[#E8752F] focus:ring-[#E8752F]">
          <label for="edit-auto-debit" class="font-medium text-slate-700">Auto-Debit Enabled</label>
        </div>

        <!-- Notes -->
        <div class="sm:col-span-2">
          <label class="block font-semibold text-slate-700 mb-1">Administrative Notes</label>
          <textarea name="notes" id="edit-notes" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"></textarea>
        </div>
      </div>

      <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
        <button type="button" onclick="ModalManager.close('edit-subscription-modal')" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 font-semibold hover:bg-slate-50">Cancel</button>
        <button type="submit" class="px-4 py-2 bg-[#E8752F] text-white rounded-xl font-bold hover:bg-[#D46320]">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<!-- ============================================================= -->
<!-- MODAL: RENEW SUBSCRIPTION -->
<!-- ============================================================= -->
<div id="renew-subscription-modal" class="modal-container fixed inset-0 z-50 hidden flex items-center justify-center p-4">
  <div class="modal-backdrop fixed inset-0 bg-slate-900/50 backdrop-blur-xs opacity-0 transition-opacity" onclick="ModalManager.close('renew-subscription-modal')"></div>
  <div class="modal-dialog relative w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 transform scale-95 opacity-0 transition-all z-10">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
          <i data-lucide="calendar-plus" class="w-4 h-4"></i>
        </div>
        <h3 class="font-bold text-slate-900 text-sm">Renew Billing Cycle</h3>
      </div>
      <button onclick="ModalManager.close('renew-subscription-modal')" class="text-slate-400 hover:text-slate-600">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="subscriptions.php" class="p-5 space-y-4 text-xs">
      <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
      <input type="hidden" name="action" value="renew">
      <input type="hidden" name="id" id="renew-id">

      <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-1">
        <div class="font-bold text-slate-900" id="renew-school-name">-</div>
        <div class="text-slate-500">Current Plan: <strong id="renew-plan-name" class="text-slate-800">-</strong></div>
        <div class="text-slate-500">Current Next Renewal: <strong id="renew-current-date" class="text-slate-800">-</strong></div>
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Extension Duration</label>
        <select name="extension_months" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          <option value="1">1 Month Extension</option>
          <option value="3">3 Months (1 Quarter)</option>
          <option value="6">6 Months (Half Year)</option>
          <option value="12">12 Months (1 Full Academic Year)</option>
        </select>
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Payment Settlement State</label>
        <select name="payment_status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          <option value="Paid">Mark as Paid / Settled</option>
          <option value="Pending">Invoice Generated / Payment Pending</option>
        </select>
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Payment Gateway / Reference</label>
        <input type="text" name="payment_reference" placeholder="e.g. eSewa-TXN-829102" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
      </div>

      <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
        <button type="button" onclick="ModalManager.close('renew-subscription-modal')" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 font-semibold hover:bg-slate-50">Cancel</button>
        <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-xl font-bold hover:bg-emerald-700">Confirm Renewal</button>
      </div>
    </form>
  </div>
</div>

<!-- ============================================================= -->
<!-- MODAL: VIEW SUBSCRIPTION DETAILS -->
<!-- ============================================================= -->
<div id="view-subscription-modal" class="modal-container fixed inset-0 z-50 hidden flex items-center justify-center p-4">
  <div class="modal-backdrop fixed inset-0 bg-slate-900/50 backdrop-blur-xs opacity-0 transition-opacity" onclick="ModalManager.close('view-subscription-modal')"></div>
  <div class="modal-dialog relative w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 transform scale-95 opacity-0 transition-all z-10">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center">
          <i data-lucide="file-text" class="w-4 h-4"></i>
        </div>
        <h3 class="font-bold text-slate-900 text-sm">Subscription Details</h3>
      </div>
      <button onclick="ModalManager.close('view-subscription-modal')" class="text-slate-400 hover:text-slate-600">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <div class="p-5 space-y-4 text-xs">
      <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex justify-between items-start">
        <div>
          <h4 class="font-bold text-slate-900 text-sm" id="view-school-name">-</h4>
          <p class="text-slate-500" id="view-school-meta">-</p>
        </div>
        <span class="px-2.5 py-0.5 rounded-full font-bold text-[10px]" id="view-status-badge">-</span>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div class="p-3 rounded-xl border border-slate-100">
          <span class="text-slate-400 text-[11px] block">Assigned Tier</span>
          <span class="font-bold text-slate-900" id="view-plan-name">-</span>
        </div>
        <div class="p-3 rounded-xl border border-slate-100">
          <span class="text-slate-400 text-[11px] block">Recurring Fee</span>
          <span class="font-bold text-[#E8752F]" id="view-price">-</span>
        </div>
        <div class="p-3 rounded-xl border border-slate-100">
          <span class="text-slate-400 text-[11px] block">Billing Cycle</span>
          <span class="font-bold text-slate-900" id="view-cycle">-</span>
        </div>
        <div class="p-3 rounded-xl border border-slate-100">
          <span class="text-slate-400 text-[11px] block">Payment Gateway</span>
          <span class="font-bold text-slate-900" id="view-payment">-</span>
        </div>
        <div class="p-3 rounded-xl border border-slate-100">
          <span class="text-slate-400 text-[11px] block">Activation Date</span>
          <span class="font-bold text-slate-900" id="view-start-date">-</span>
        </div>
        <div class="p-3 rounded-xl border border-slate-100">
          <span class="text-slate-400 text-[11px] block">Next Renewal Date</span>
          <span class="font-bold text-slate-900" id="view-renewal-date">-</span>
        </div>
      </div>

      <div>
        <span class="text-slate-400 text-[11px] block mb-1">Administrative Notes</span>
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-xs italic" id="view-notes">
          No notes recorded.
        </div>
      </div>

      <div class="pt-3 border-t border-slate-100 flex items-center justify-end">
        <button type="button" onclick="ModalManager.close('view-subscription-modal')" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 font-semibold hover:bg-slate-50">Close</button>
      </div>
    </div>
  </div>
</div>

    </div>
<?php require_once 'includes/footer.php'; ?>

<script>
// Auto fill price when selecting plan in Create modal
function updateCreatePrice(select) {
  const opt = select.options[select.selectedIndex];
  const price = opt.getAttribute('data-price');
  if (price) {
    document.getElementById('create-price-npr').value = price;
  }
}

// Edit Subscription Modal Population
function editSubscription(sub) {
  document.getElementById('edit-id').value = sub.id;
  document.getElementById('edit-school-name').textContent = sub.school_name;
  document.getElementById('edit-school-code').textContent = sub.school_code + ' • ' + (sub.city || sub.province);
  document.getElementById('edit-plan-id').value = sub.plan_id;
  document.getElementById('edit-price-npr').value = sub.price_npr;
  document.getElementById('edit-billing-cycle').value = sub.billing_cycle;
  document.getElementById('edit-billing-mode').value = sub.billing_mode || 'Monthly Advance';
  document.getElementById('edit-start-date').value = sub.start_date;
  document.getElementById('edit-renewal-date').value = sub.renewal_date;
  document.getElementById('edit-status').value = sub.status;
  document.getElementById('edit-payment-status').value = sub.payment_status;
  document.getElementById('edit-auto-debit').checked = (parseInt(sub.auto_debit) === 1);
  document.getElementById('edit-notes').value = sub.notes || '';
  ModalManager.open('edit-subscription-modal');
}

// Renew Subscription Modal Population
function renewSubscription(sub) {
  document.getElementById('renew-id').value = sub.id;
  document.getElementById('renew-school-name').textContent = sub.school_name;
  document.getElementById('renew-plan-name').textContent = sub.plan_name;
  document.getElementById('renew-current-date').textContent = sub.renewal_date;
  ModalManager.open('renew-subscription-modal');
}

// View Subscription Details
function viewSubscription(sub) {
  document.getElementById('view-school-name').textContent = sub.school_name;
  document.getElementById('view-school-meta').textContent = sub.school_code + ' • ' + (sub.city || sub.province);
  document.getElementById('view-plan-name').textContent = sub.plan_name;
  document.getElementById('view-price').textContent = 'रू ' + Number(sub.price_npr).toLocaleString() + ' / ' + sub.billing_cycle;
  document.getElementById('view-cycle').textContent = sub.billing_cycle + ' (' + (sub.billing_mode || 'Advance') + ')';
  document.getElementById('view-payment').textContent = (sub.auto_debit == 1 ? 'eSewa Auto-Debit' : 'Manual Ledger') + ' • ' + sub.payment_status;
  document.getElementById('view-start-date').textContent = sub.start_date;
  document.getElementById('view-renewal-date').textContent = sub.renewal_date;
  document.getElementById('view-notes').textContent = sub.notes ? sub.notes : 'No specific notes recorded.';

  const badge = document.getElementById('view-status-badge');
  badge.textContent = sub.status;
  badge.className = 'px-2.5 py-0.5 rounded-full font-bold text-[10px] ' + 
    (sub.status === 'Active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200');

  ModalManager.open('view-subscription-modal');
}

document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide) lucide.createIcons();
});
</script>
