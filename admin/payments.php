<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$activeNav = 'payments';
$pageTitle = 'Platform Fee Settlements';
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
// POST Request Handlers: CRUD Operations
// -------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    // CSRF Verification
    if (!hash_equals($_SESSION['csrf_token'], $postedCsrf)) {
        admin_flash('error', 'Security validation failed (Invalid CSRF token). Please try again.');
        admin_redirect('payments.php');
    }

    // 1. RECORD NEW PAYMENT
    if ($action === 'create') {
        $schoolId = (int)($_POST['school_id'] ?? 0);
        $amount = (float)($_POST['amount'] ?? 0);
        $gateway = trim($_POST['gateway'] ?? 'ConnectIPS');
        $referenceNo = trim($_POST['reference_no'] ?? '');
        $paymentDate = trim($_POST['payment_date'] ?? date('Y-m-d H:i:s'));
        $status = trim($_POST['status'] ?? 'Settled');
        $billingPeriod = trim($_POST['billing_period'] ?? date('F Y') . ' Cycle');
        $invoiceUrl = trim($_POST['invoice_url'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        // Validation
        if (!$schoolId || $amount <= 0) {
            admin_flash('error', 'Please select a valid school and specify an amount greater than 0.');
            admin_redirect('payments.php');
        }

        // Auto-generate reference number if empty
        if ($referenceNo === '') {
            $prefix = match(true) {
                stripos($gateway, 'eSewa') !== false => 'TXN-ES',
                stripos($gateway, 'Khalti') !== false => 'TXN-KH',
                stripos($gateway, 'ConnectIPS') !== false => 'TXN-IPS',
                default => 'TXN-NP'
            };
            $referenceNo = $prefix . '-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
        }

        // Check reference uniqueness
        $chkRef = $pdo->prepare("SELECT id FROM payments WHERE reference_no = ?");
        $chkRef->execute([$referenceNo]);
        if ($chkRef->fetch()) {
            admin_flash('error', "Transaction reference '$referenceNo' already exists in the system.");
            admin_redirect('payments.php');
        }

        // Default invoice URL if empty
        if ($invoiceUrl === '') {
            $invoiceUrl = 'invoices/bill-' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '-', $referenceNo)) . '.pdf';
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO payments (
                school_id, reference_no, amount, gateway, payment_date, status, billing_period, invoice_url, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $stmt->execute([
                $schoolId, $referenceNo, $amount, $gateway, $paymentDate, $status, $billingPeriod, $invoiceUrl, $notes
            ]);
            $newPaymentId = $pdo->lastInsertId();

            $pdo->commit();

            admin_log($pdo, (int)$_SESSION['admin_id'], $schoolId, "Recorded payment $referenceNo (रू " . number_format($amount) . ") via $gateway", "Payments");
            admin_flash('success', "Payment $referenceNo recorded successfully.");
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Payment creation error: " . $e->getMessage());
            admin_flash('error', 'Database error recording payment: ' . $e->getMessage());
        }
        admin_redirect('payments.php');
    }

    // 2. UPDATE / VERIFY PAYMENT
    elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $gateway = trim($_POST['gateway'] ?? '');
        $referenceNo = trim($_POST['reference_no'] ?? '');
        $status = trim($_POST['status'] ?? 'Settled');
        $billingPeriod = trim($_POST['billing_period'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if (!$id) {
            admin_flash('error', 'Invalid payment identifier.');
            admin_redirect('payments.php');
        }

        // Fetch existing record
        $fetchStmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
        $fetchStmt->execute([$id]);
        $existing = $fetchStmt->fetch();

        if (!$existing) {
            admin_flash('error', 'Payment record not found.');
            admin_redirect('payments.php');
        }

        // If reference changed, check uniqueness
        if ($referenceNo !== '' && $referenceNo !== $existing['reference_no']) {
            $chk = $pdo->prepare("SELECT id FROM payments WHERE reference_no = ? AND id != ?");
            $chk->execute([$referenceNo, $id]);
            if ($chk->fetch()) {
                admin_flash('error', "Transaction reference '$referenceNo' is already in use by another record.");
                admin_redirect('payments.php');
            }
        } else {
            $referenceNo = $existing['reference_no'];
        }

        try {
            $stmt = $pdo->prepare("UPDATE payments SET 
                gateway = ?, reference_no = ?, status = ?, billing_period = ?, notes = ?
                WHERE id = ?");
            $stmt->execute([
                $gateway ?: $existing['gateway'],
                $referenceNo,
                $status,
                $billingPeriod ?: $existing['billing_period'],
                $notes,
                $id
            ]);

            admin_log($pdo, (int)$_SESSION['admin_id'], (int)$existing['school_id'], "Updated payment #$id ($referenceNo) status to $status", "Payments");
            admin_flash('success', "Payment #$id updated successfully.");
        } catch (Exception $e) {
            error_log("Payment update error: " . $e->getMessage());
            admin_flash('error', 'Update error: ' . $e->getMessage());
        }
        admin_redirect('payments.php');
    }

    // 3. STATUS CHANGE (VOID / REFUND / SETTLE)
    elseif ($action === 'status_change') {
        $id = (int)($_POST['id'] ?? 0);
        $targetStatus = trim($_POST['target_status'] ?? '');
        $allowed = ['Settled', 'Pending', 'Failed', 'Refunded', 'Void'];

        if (!$id || !in_array($targetStatus, $allowed, true)) {
            admin_flash('error', 'Invalid status change request.');
            admin_redirect('payments.php');
        }

        $fetchStmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
        $fetchStmt->execute([$id]);
        $existing = $fetchStmt->fetch();

        if (!$existing) {
            admin_flash('error', 'Payment record not found.');
            admin_redirect('payments.php');
        }

        try {
            $stmt = $pdo->prepare("UPDATE payments SET status = ? WHERE id = ?");
            $stmt->execute([$targetStatus, $id]);

            admin_log($pdo, (int)$_SESSION['admin_id'], (int)$existing['school_id'], "Changed payment #$id ({$existing['reference_no']}) status from {$existing['status']} to $targetStatus", "Payments");
            admin_flash('success', "Payment #$id marked as $targetStatus.");
        } catch (Exception $e) {
            error_log("Status change error: " . $e->getMessage());
            admin_flash('error', 'Status update error: ' . $e->getMessage());
        }
        admin_redirect('payments.php');
    }
}

// -------------------------------------------------------------
// READ / FILTERING & DATA GATHERING
// -------------------------------------------------------------
$search = trim($_GET['search'] ?? '');
$gatewayFilter = trim($_GET['gateway'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$query = "SELECT p.*, 
                 s.name AS school_name, 
                 s.school_code, 
                 s.city, 
                 s.contact_person
          FROM payments p
          LEFT JOIN schools s ON p.school_id = s.id
          WHERE 1=1";

$params = [];

if ($search !== '') {
    $query .= " AND (p.reference_no LIKE ? OR s.name LIKE ? OR s.school_code LIKE ? OR s.city LIKE ?)";
    $term = "%$search%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if ($gatewayFilter !== '' && $gatewayFilter !== 'All') {
    $query .= " AND p.gateway = ?";
    $params[] = $gatewayFilter;
}

if ($statusFilter !== '' && $statusFilter !== 'All') {
    $query .= " AND p.status = ?";
    $params[] = $statusFilter;
}

$query .= " ORDER BY p.payment_date DESC, p.id DESC LIMIT 100";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $payments = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Payments query error: " . $e->getMessage());
    $payments = [];
}

// Calculate Gateway Clearance Sums
try {
    $esewaSum = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'Settled' AND gateway LIKE '%eSewa%'")->fetchColumn();
    $khaltiSum = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'Settled' AND gateway LIKE '%Khalti%'")->fetchColumn();
    $ipsSum = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'Settled' AND (gateway LIKE '%ConnectIPS%' OR gateway LIKE '%Wire%' OR gateway LIKE '%Bank%')")->fetchColumn();
    $totalSettled = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'Settled'")->fetchColumn();
    $settledCount = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'Settled'")->fetchColumn();
} catch (PDOException $e) {
    error_log("Gateway metrics error: " . $e->getMessage());
    $esewaSum = 0;
    $khaltiSum = 0;
    $ipsSum = 0;
    $totalSettled = 0;
    $settledCount = 0;
}

// Fetch schools for modal dropdown
$availableSchools = $pdo->query("SELECT id, name, school_code, city FROM schools ORDER BY name ASC")->fetchAll();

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="admin_payments"><?php echo t('admin_payments', 'Platform Fee Settlements'); ?></h1>
          <p class="text-xs text-slate-500 mt-1" data-i18n="payments_subtitle"><?php echo t('payments_subtitle', 'Tenant monthly SaaS billing receipts and gateway settlements across Nepal'); ?></p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="ModalManager.open('record-payment-modal')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span data-i18n="pay_record_modal"><?php echo t('pay_record_modal', 'Record Payment'); ?></span>
          </button>
          <button onclick="Toast.success('Exporting Ledger', 'Nepali fiscal settlement spreadsheet downloaded')" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="download" class="w-4 h-4 text-slate-400"></i>
            <span data-i18n="btn_export"><?php echo t('btn_export', 'Export Bank Ledger'); ?></span>
          </button>
        </div>
      </div>

      <!-- Payment Gateways Status Banner -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 font-black flex items-center justify-center text-sm shrink-0">eS</div>
          <div>
            <div class="text-xs font-bold text-slate-900">eSewa Merchant Clearing</div>
            <div class="text-sm font-black text-emerald-600 mt-0.5">रू <?php echo number_format($esewaSum); ?></div>
            <div class="text-[10px] text-slate-400">Settled to Nabil Bank A/C</div>
          </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 font-black flex items-center justify-center text-sm shrink-0">Kh</div>
          <div>
            <div class="text-xs font-bold text-slate-900">Khalti Business Clearing</div>
            <div class="text-sm font-black text-purple-600 mt-0.5">रू <?php echo number_format($khaltiSum); ?></div>
            <div class="text-[10px] text-slate-400">T+1 Automated Payout</div>
          </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 font-black flex items-center justify-center text-sm shrink-0">IPS</div>
          <div>
            <div class="text-xs font-bold text-slate-900">ConnectIPS / Direct Wire</div>
            <div class="text-sm font-black text-blue-600 mt-0.5">रू <?php echo number_format($ipsSum); ?></div>
            <div class="text-[10px] text-slate-400">Direct Corporate Clearing</div>
          </div>
        </div>
      </div>

      <!-- Filters & Search Toolbar -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6">
        <form method="GET" action="payments.php" class="flex flex-col md:flex-row items-center justify-between gap-3 text-xs">
          <div class="flex-1 w-full md:w-auto flex items-center gap-2">
            <div class="relative flex-1">
              <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
              <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="<?php echo t('search_placeholder', 'Search transaction reference, school, city...'); ?>" class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            
            <select name="gateway" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <option value="All" <?php echo ($gatewayFilter === 'All' || $gatewayFilter === '') ? 'selected' : ''; ?>><?php echo t('status_all', 'All Gateways'); ?></option>
              <option value="ConnectIPS" <?php echo ($gatewayFilter === 'ConnectIPS') ? 'selected' : ''; ?>>ConnectIPS</option>
              <option value="eSewa" <?php echo ($gatewayFilter === 'eSewa') ? 'selected' : ''; ?>>eSewa</option>
              <option value="Khalti" <?php echo ($gatewayFilter === 'Khalti') ? 'selected' : ''; ?>>Khalti</option>
              <option value="Nabil Bank Wire" <?php echo ($gatewayFilter === 'Nabil Bank Wire') ? 'selected' : ''; ?>>Nabil Bank Wire</option>
              <option value="Bank Transfer" <?php echo ($gatewayFilter === 'Bank Transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
            </select>

            <select name="status" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <option value="All" <?php echo ($statusFilter === 'All' || $statusFilter === '') ? 'selected' : ''; ?> data-i18n="status_all"><?php echo t('status_all', 'All Statuses'); ?></option>
              <option value="Settled" <?php echo ($statusFilter === 'Settled') ? 'selected' : ''; ?> data-i18n="status_paid"><?php echo t('status_paid', 'Settled'); ?></option>
              <option value="Pending" <?php echo ($statusFilter === 'Pending') ? 'selected' : ''; ?> data-i18n="status_pending"><?php echo t('status_pending', 'Pending'); ?></option>
              <option value="Failed" <?php echo ($statusFilter === 'Failed') ? 'selected' : ''; ?> data-i18n="status_failed"><?php echo t('status_failed', 'Failed'); ?></option>
              <option value="Refunded" <?php echo ($statusFilter === 'Refunded') ? 'selected' : ''; ?>><?php echo t('btn_cancel', 'Refunded'); ?></option>
              <option value="Void" <?php echo ($statusFilter === 'Void') ? 'selected' : ''; ?>><?php echo t('status_inactive', 'Void'); ?></option>
            </select>
          </div>

          <div class="flex items-center gap-2 w-full md:w-auto justify-end">
            <button type="submit" class="px-4 py-2 bg-[#E8752F] text-white rounded-xl font-bold hover:bg-[#D46320] transition-colors" data-i18n="btn_filter">
              <?php echo t('btn_filter', 'Filter'); ?>
            </button>
            <?php if($search !== '' || ($gatewayFilter !== '' && $gatewayFilter !== 'All') || ($statusFilter !== '' && $statusFilter !== 'All')): ?>
            <a href="payments.php" class="px-3 py-2 border border-slate-200 rounded-xl text-slate-500 hover:bg-slate-50" data-i18n="btn_reset">
              <?php echo t('btn_reset', 'Clear'); ?>
            </a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <!-- Payments Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm"><?php echo t('payments_title', 'Recent Platform Transactions'); ?> (<?php echo count($payments); ?>)</h3>
          <span class="text-xs text-slate-500"><?php echo t('active_session', '२०८३-८४ वि.सं.'); ?></span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold" data-i18n="pay_txn_id"><?php echo t('pay_txn_id', 'Txn Reference'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="school_name"><?php echo t('school_name', 'School Name'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="pay_amount"><?php echo t('pay_amount', 'Amount (NPR)'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="pay_method"><?php echo t('pay_method', 'Method'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="pay_date"><?php echo t('pay_date', 'Date & Time'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="pay_status"><?php echo t('pay_status', 'Fiscal Status'); ?></th>
                <th class="py-3 px-4 font-semibold text-right" data-i18n="school_actions"><?php echo t('school_actions', 'Actions'); ?></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (empty($payments)): ?>
              <tr>
                <td colspan="7" class="py-12 text-center text-slate-400 font-medium">
                  <div class="flex flex-col items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-orange-50 text-[#E8752F] flex items-center justify-center">
                      <i data-lucide="wallet" class="w-6 h-6"></i>
                    </div>
                    <div>
                      <div class="text-sm font-bold text-slate-700">No Payment Records Found</div>
                      <p class="text-xs text-slate-400 mt-0.5">There are no settled or matching transactions in the ledger.</p>
                    </div>
                    <button type="button" onclick="ModalManager.open('record-payment-modal')" class="mt-2 px-4 py-2 bg-[#E8752F] text-white rounded-xl text-xs font-bold hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-1.5">
                      <i data-lucide="plus-circle" class="w-4 h-4"></i>
                      <span>Record First Payment</span>
                    </button>
                  </div>
                </td>
              </tr>
              <?php else: ?>
              <?php foreach ($payments as $p): 
                  // Gateway badge styling
                  $gatewayBadge = match(true) {
                      stripos($p['gateway'] ?? '', 'ConnectIPS') !== false => 'bg-blue-50 text-blue-700 font-semibold',
                      stripos($p['gateway'] ?? '', 'eSewa') !== false => 'bg-emerald-50 text-emerald-700 font-semibold',
                      stripos($p['gateway'] ?? '', 'Khalti') !== false => 'bg-purple-50 text-purple-700 font-semibold',
                      default => 'bg-slate-100 text-slate-700 font-semibold'
                  };

                  // Status badge styling
                  $statusBadge = match($p['status'] ?? 'Settled') {
                      'Settled' => 'bg-emerald-50 text-emerald-700',
                      'Pending' => 'bg-amber-50 text-amber-700',
                      'Refunded' => 'bg-purple-50 text-purple-700',
                      'Void', 'Failed' => 'bg-rose-50 text-rose-700',
                      default => 'bg-slate-100 text-slate-700'
                  };
              ?>
              <tr class="hover:bg-slate-50 transition-colors">
                <td class="py-3 px-4 font-mono font-bold text-slate-800">
                  <?php echo htmlspecialchars($p['reference_no'] ?? ('TXN-' . str_pad($p['id'], 4, '0', STR_PAD_LEFT))); ?>
                </td>
                <td class="py-3 px-3">
                  <div class="font-bold text-slate-900"><?php echo htmlspecialchars($p['school_name'] ?? 'Unknown Tenant'); ?></div>
                  <div class="text-[11px] text-slate-400">
                    <?php echo htmlspecialchars($p['school_code'] ?? ''); ?> • <?php echo htmlspecialchars($p['city'] ?? ''); ?>
                  </div>
                </td>
                <td class="py-3 px-3 font-bold text-emerald-600">
                  रू <?php echo number_format((float)$p['amount']); ?>
                </td>
                <td class="py-3 px-3">
                  <span class="px-2 py-0.5 rounded text-[10px] <?php echo $gatewayBadge; ?>">
                    <?php echo htmlspecialchars($p['gateway'] ?? 'Wire'); ?>
                  </span>
                </td>
                <td class="py-3 px-3 text-slate-500">
                  <?php echo $p['payment_date'] ? date('Y-m-d h:i A', strtotime($p['payment_date'])) : '—'; ?>
                </td>
                <td class="py-3 px-3">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $statusBadge; ?>">
                    <?php echo htmlspecialchars($p['status'] ?? 'Settled'); ?>
                  </span>
                </td>
                <td class="py-3 px-4 text-right">
                  <div class="flex items-center justify-end gap-2">
                    <!-- View Transaction Details -->
                    <button onclick='viewPayment(<?php echo json_encode($p); ?>)' class="p-1 rounded text-slate-400 hover:text-slate-700 hover:bg-slate-100" title="View Details">
                      <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                    </button>

                    <!-- Edit / Verify Payment -->
                    <button onclick='editPayment(<?php echo json_encode($p); ?>)' class="p-1 rounded text-slate-400 hover:text-[#E8752F] hover:bg-slate-100" title="Edit / Verify">
                      <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                    </button>

                    <!-- Bill PDF / Invoice -->
                    <button onclick="Toast.info('VAT Bill', 'IRDN-compliant VAT tax invoice generated for <?php echo addslashes($p['reference_no']); ?>')" class="text-xs text-[#E8752F] font-bold hover:underline">
                      Bill PDF
                    </button>

                    <!-- Void / Refund Action Form -->
                    <?php if ($p['status'] === 'Settled'): ?>
                    <form method="POST" action="payments.php" class="m-0 inline" onsubmit="return confirm('Refund or Void this transaction? This action will update the status to Refunded and create an audit trail.');">
                      <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                      <input type="hidden" name="action" value="status_change">
                      <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                      <input type="hidden" name="target_status" value="Refunded">
                      <button type="submit" class="p-1 rounded text-rose-500 hover:bg-rose-50" title="Issue Refund / Mark Refunded">
                        <i data-lucide="corner-up-left" class="w-3.5 h-3.5"></i>
                      </button>
                    </form>
                    <?php endif; ?>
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
      <!-- MODAL: RECORD PAYMENT -->
      <!-- ============================================================= -->
      <div id="record-payment-modal" class="modal-container fixed inset-0 z-50 hidden flex items-center justify-center p-4">
        <div class="modal-backdrop fixed inset-0 bg-slate-900/50 backdrop-blur-xs opacity-0 transition-opacity" onclick="ModalManager.close('record-payment-modal')"></div>
        <div class="modal-dialog relative w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white rounded-2xl shadow-2xl border border-slate-200 transform scale-95 opacity-0 transition-all z-10">
          <div class="p-5 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-20">
            <div class="flex items-center gap-2">
              <div class="w-8 h-8 rounded-lg bg-orange-50 text-[#E8752F] flex items-center justify-center">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
              </div>
              <h3 class="font-bold text-slate-900 text-sm">Record Platform Payment</h3>
            </div>
            <button onclick="ModalManager.close('record-payment-modal')" class="text-slate-400 hover:text-slate-600">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>

          <form method="POST" action="payments.php" class="p-5 space-y-4 text-xs">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="action" value="create">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <!-- School Selection -->
              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Paying School / Tenant *</label>
                <select name="school_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                  <option value="">-- Select Affiliated School --</option>
                  <?php foreach($availableSchools as $sc): ?>
                  <option value="<?php echo $sc['id']; ?>"><?php echo htmlspecialchars($sc['name'] . ' (' . $sc['school_code'] . ') - ' . $sc['city']); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <!-- Amount -->
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Amount (NPR) *</label>
                <input type="number" step="0.01" name="amount" required placeholder="65000.00" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>

              <!-- Payment Method / Gateway -->
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Payment Method *</label>
                <select name="gateway" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                  <option value="ConnectIPS">ConnectIPS</option>
                  <option value="eSewa">eSewa Merchant</option>
                  <option value="Khalti">Khalti Gateway</option>
                  <option value="Nabil Bank Wire">Nabil Bank Wire</option>
                  <option value="Bank Transfer">Bank Transfer / Cheque</option>
                  <option value="Cash Deposit">Direct Bank Cash Deposit</option>
                </select>
              </div>

              <!-- Reference Number -->
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Txn Reference ID</label>
                <input type="text" name="reference_no" placeholder="Leave blank to auto-generate" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>

              <!-- Date & Time -->
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Payment Date & Time *</label>
                <input type="datetime-local" name="payment_date" value="<?php echo date('Y-m-d\TH:i'); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>

              <!-- Status -->
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Fiscal Status</label>
                <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                  <option value="Settled">Settled / Verified</option>
                  <option value="Pending">Pending Clearance</option>
                </select>
              </div>

              <!-- Billing Period -->
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Billing Period / Cycle</label>
                <input type="text" name="billing_period" value="Mangsir 2083 Cycle" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>

              <!-- Notes -->
              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Administrative Notes</label>
                <textarea name="notes" rows="2" placeholder="e.g. Cleared via corporate ConnectIPS settlement batch" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"></textarea>
              </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
              <button type="button" onclick="ModalManager.close('record-payment-modal')" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 font-semibold hover:bg-slate-50">Cancel</button>
              <button type="submit" class="px-4 py-2 bg-[#E8752F] text-white rounded-xl font-bold hover:bg-[#D46320]">Save Payment</button>
            </div>
          </form>
        </div>
      </div>

      <!-- ============================================================= -->
      <!-- MODAL: EDIT / VERIFY PAYMENT -->
      <!-- ============================================================= -->
      <div id="edit-payment-modal" class="modal-container fixed inset-0 z-50 hidden flex items-center justify-center p-4">
        <div class="modal-backdrop fixed inset-0 bg-slate-900/50 backdrop-blur-xs opacity-0 transition-opacity" onclick="ModalManager.close('edit-payment-modal')"></div>
        <div class="modal-dialog relative w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 transform scale-95 opacity-0 transition-all z-10">
          <div class="p-5 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-20">
            <div class="flex items-center gap-2">
              <div class="w-8 h-8 rounded-lg bg-orange-50 text-[#E8752F] flex items-center justify-center">
                <i data-lucide="edit-3" class="w-4 h-4"></i>
              </div>
              <h3 class="font-bold text-slate-900 text-sm">Edit / Verify Payment</h3>
            </div>
            <button onclick="ModalManager.close('edit-payment-modal')" class="text-slate-400 hover:text-slate-600">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>

          <form method="POST" action="payments.php" class="p-5 space-y-4 text-xs">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="edit-id">

            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
              <div class="text-[11px] text-slate-400 font-medium">Tenant Institution</div>
              <div class="font-bold text-slate-900 text-sm" id="edit-school-name">-</div>
              <div class="text-[11px] text-emerald-600 font-bold" id="edit-amount-display">-</div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Txn Reference ID</label>
                <input type="text" name="reference_no" id="edit-reference-no" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Payment Method / Gateway</label>
                <select name="gateway" id="edit-gateway" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                  <option value="ConnectIPS">ConnectIPS</option>
                  <option value="eSewa">eSewa Merchant</option>
                  <option value="Khalti">Khalti Gateway</option>
                  <option value="Nabil Bank Wire">Nabil Bank Wire</option>
                  <option value="Bank Transfer">Bank Transfer</option>
                </select>
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Fiscal Status</label>
                <select name="status" id="edit-status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                  <option value="Settled">Settled</option>
                  <option value="Pending">Pending</option>
                  <option value="Failed">Failed</option>
                  <option value="Refunded">Refunded</option>
                  <option value="Void">Void</option>
                </select>
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Billing Period</label>
                <input type="text" name="billing_period" id="edit-billing-period" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>

              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Administrative Notes</label>
                <textarea name="notes" id="edit-notes" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"></textarea>
              </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
              <button type="button" onclick="ModalManager.close('edit-payment-modal')" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 font-semibold hover:bg-slate-50">Cancel</button>
              <button type="submit" class="px-4 py-2 bg-[#E8752F] text-white rounded-xl font-bold hover:bg-[#D46320]">Save Changes</button>
            </div>
          </form>
        </div>
      </div>

      <!-- ============================================================= -->
      <!-- MODAL: VIEW PAYMENT DETAILS -->
      <!-- ============================================================= -->
      <div id="view-payment-modal" class="modal-container fixed inset-0 z-50 hidden flex items-center justify-center p-4">
        <div class="modal-backdrop fixed inset-0 bg-slate-900/50 backdrop-blur-xs opacity-0 transition-opacity" onclick="ModalManager.close('view-payment-modal')"></div>
        <div class="modal-dialog relative w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 transform scale-95 opacity-0 transition-all z-10">
          <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
              <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center">
                <i data-lucide="file-text" class="w-4 h-4"></i>
              </div>
              <h3 class="font-bold text-slate-900 text-sm">Transaction Clearance Details</h3>
            </div>
            <button onclick="ModalManager.close('view-payment-modal')" class="text-slate-400 hover:text-slate-600">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>

          <div class="p-5 space-y-4 text-xs">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex justify-between items-start">
              <div>
                <h4 class="font-bold text-slate-900 text-sm" id="view-school-name">-</h4>
                <p class="text-slate-500 font-mono text-[11px]" id="view-ref">-</p>
              </div>
              <span class="px-2.5 py-0.5 rounded-full font-bold text-[10px]" id="view-status-badge">-</span>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div class="p-3 rounded-xl border border-slate-100">
                <span class="text-slate-400 text-[11px] block">Settled Amount</span>
                <span class="font-bold text-emerald-600 text-sm" id="view-amount">-</span>
              </div>
              <div class="p-3 rounded-xl border border-slate-100">
                <span class="text-slate-400 text-[11px] block">Payment Gateway</span>
                <span class="font-bold text-slate-900" id="view-gateway">-</span>
              </div>
              <div class="p-3 rounded-xl border border-slate-100">
                <span class="text-slate-400 text-[11px] block">Transaction Timestamp</span>
                <span class="font-bold text-slate-900" id="view-date">-</span>
              </div>
              <div class="p-3 rounded-xl border border-slate-100">
                <span class="text-slate-400 text-[11px] block">Billing Cycle</span>
                <span class="font-bold text-slate-900" id="view-cycle">-</span>
              </div>
            </div>

            <div>
              <span class="text-slate-400 text-[11px] block mb-1">Clearing Notes / Audit Details</span>
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-xs italic" id="view-notes">
                No notes recorded.
              </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
              <span class="text-[11px] text-slate-400">IRDN Nepal Compliant Record</span>
              <button type="button" onclick="ModalManager.close('view-payment-modal')" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 font-semibold hover:bg-slate-50">Close</button>
            </div>
          </div>
        </div>
      </div>

    </div>
<?php require_once 'includes/footer.php'; ?>

<script>
// View Payment Details Modal
function viewPayment(p) {
  document.getElementById('view-school-name').textContent = p.school_name || 'Affiliated Institution';
  document.getElementById('view-ref').textContent = p.reference_no || ('TXN-' + p.id);
  document.getElementById('view-amount').textContent = 'रू ' + Number(p.amount).toLocaleString();
  document.getElementById('view-gateway').textContent = p.gateway || 'Wire';
  document.getElementById('view-date').textContent = p.payment_date || '—';
  document.getElementById('view-cycle').textContent = p.billing_period || 'Mangsir 2083 Cycle';
  document.getElementById('view-notes').textContent = p.notes ? p.notes : 'Standard gateway settlement.';

  const badge = document.getElementById('view-status-badge');
  badge.textContent = p.status || 'Settled';
  badge.className = 'px-2.5 py-0.5 rounded-full font-bold text-[10px] ' + 
    (p.status === 'Settled' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200');

  ModalManager.open('view-payment-modal');
}

// Edit / Verify Payment Modal
function editPayment(p) {
  document.getElementById('edit-id').value = p.id;
  document.getElementById('edit-school-name').textContent = p.school_name || 'Affiliated Institution';
  document.getElementById('edit-amount-display').textContent = 'Settled Amount: रू ' + Number(p.amount).toLocaleString();
  document.getElementById('edit-reference-no').value = p.reference_no || '';
  document.getElementById('edit-gateway').value = p.gateway || 'ConnectIPS';
  document.getElementById('edit-status').value = p.status || 'Settled';
  document.getElementById('edit-billing-period').value = p.billing_period || 'Mangsir 2083 Cycle';
  document.getElementById('edit-notes').value = p.notes || '';
  ModalManager.open('edit-payment-modal');
}

document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide) lucide.createIcons();
});
</script>
