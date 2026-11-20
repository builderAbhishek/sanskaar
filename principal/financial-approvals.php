<?php
// principal/financial-approvals.php - Principal Financial Authorization & Oversight (Separation of Duties)
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$principalId = (int)($_SESSION['principal_id'] ?? ($_SESSION['staff_id'] ?? 1));
$principalName = $_SESSION['staff_name'] ?? 'Principal (Executive Authorizer)';
$activeNav = 'financial-approvals';
$pageTitle = 'Financial Approvals';
$breadcrumb = 'Financial Oversight';

if (!function_exists('format_npr')) {
    function format_npr(float $amount): string {
        return 'रू ' . number_format($amount, 2);
    }
}

// Handle POST: Financial Authorizations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token expired. Please reload and retry.');
        principal_redirect('financial-approvals.php');
    }

    $action = trim($_POST['action'] ?? '');

    // 1. Approve Voucher
    if ($action === 'approve_voucher') {
        $vchId = (int)($_POST['voucher_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("SELECT * FROM accounting_vouchers WHERE id = ? AND school_id = ?");
            $stmt->execute([$vchId, $schoolId]);
            $vch = $stmt->fetch();

            if (!$vch) {
                principal_flash('error', 'Voucher not found or belongs to another institution.');
                principal_redirect('financial-approvals.php');
            }

            if ($vch['status'] !== 'Pending') {
                principal_flash('error', "Voucher #{$vch['voucher_no']} has already been processed (Current Status: {$vch['status']}).");
                principal_redirect('financial-approvals.php');
            }

            // Anti-Self-Approval Check
            if (!empty($vch['prepared_by']) && stripos($vch['prepared_by'], $principalName) !== false) {
                principal_log($pdo, $schoolId, $principalId, "Blocked self-approval attempt on voucher #{$vch['voucher_no']}", 'Finance', 'BLOCKED');
                principal_flash('error', 'Separation of Duties Violation: You cannot approve a financial voucher that you prepared.');
                principal_redirect('financial-approvals.php');
            }

            $up = $pdo->prepare("UPDATE accounting_vouchers SET status = 'Approved', approved_by = ?, approval_date = NOW() WHERE id = ? AND school_id = ? AND status = 'Pending'");
            $up->execute([$principalName, $vchId, $schoolId]);

            principal_log($pdo, $schoolId, $principalId, "Approved {$vch['voucher_type']} Voucher #{$vch['voucher_no']} for NPR {$vch['amount']}", 'Finance', 'SUCCESS');
            principal_flash('success', "Voucher #{$vch['voucher_no']} for NPR " . number_format((float)$vch['amount'], 2) . " successfully approved.");
        } catch (\Exception $e) {
            principal_flash('error', 'Approval Error: ' . $e->getMessage());
        }
        principal_redirect('financial-approvals.php');
    }

    // 2. Reject Voucher
    if ($action === 'reject_voucher') {
        $vchId = (int)($_POST['voucher_id'] ?? 0);
        $reason = sanitize_input($_POST['rejection_reason'] ?? '');

        if (empty($reason)) {
            principal_flash('error', 'A specific reason is required when rejecting a financial voucher.');
            principal_redirect('financial-approvals.php');
        }

        try {
            $stmt = $pdo->prepare("SELECT * FROM accounting_vouchers WHERE id = ? AND school_id = ?");
            $stmt->execute([$vchId, $schoolId]);
            $vch = $stmt->fetch();

            if (!$vch) {
                principal_flash('error', 'Voucher record not found.');
                principal_redirect('financial-approvals.php');
            }

            if ($vch['status'] !== 'Pending') {
                principal_flash('error', "Voucher #{$vch['voucher_no']} has already been processed.");
                principal_redirect('financial-approvals.php');
            }

            $up = $pdo->prepare("UPDATE accounting_vouchers SET status = 'Rejected', approved_by = ?, approval_date = NOW(), rejection_reason = ? WHERE id = ? AND school_id = ? AND status = 'Pending'");
            $up->execute([$principalName, $reason, $vchId, $schoolId]);

            principal_log($pdo, $schoolId, $principalId, "Rejected Voucher #{$vch['voucher_no']}: {$reason}", 'Finance', 'SUCCESS');
            principal_flash('success', "Voucher #{$vch['voucher_no']} has been rejected and returned to Accounts with notes.");
        } catch (\Exception $e) {
            principal_flash('error', 'Rejection Error: ' . $e->getMessage());
        }
        principal_redirect('financial-approvals.php');
    }

    // 3. Approve Payroll Batch
    if ($action === 'approve_payroll_batch') {
        $month = sanitize_input($_POST['salary_month'] ?? '');

        if (empty($month)) {
            principal_flash('error', 'Invalid salary month specified.');
            principal_redirect('financial-approvals.php?tab=payroll');
        }

        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(net_salary), 0) as total FROM staff_salaries WHERE school_id = ? AND salary_month = ? AND status IN ('Submitted', 'Pending')");
            $stmt->execute([$schoolId, $month]);
            $batch = $stmt->fetch();
            $count = (int)$batch['cnt'];
            $total = (float)$batch['total'];

            if ($count === 0) {
                principal_flash('error', "No pending payroll records found for {$month}.");
                principal_redirect('financial-approvals.php?tab=payroll');
            }

            $up = $pdo->prepare("UPDATE staff_salaries SET status = 'Approved', approved_by = ?, approval_date = NOW() WHERE school_id = ? AND salary_month = ? AND status IN ('Submitted', 'Pending')");
            $up->execute([$principalName, $schoolId, $month]);

            principal_log($pdo, $schoolId, $principalId, "Authorized monthly payroll batch for {$month} ({$count} staff, NPR {$total})", 'Finance', 'SUCCESS');
            principal_flash('success', "Payroll batch for {$month} ({$count} staff members, NPR " . number_format($total, 2) . ") successfully approved for bank disbursement.");
        } catch (\Exception $e) {
            principal_flash('error', 'Payroll Approval Error: ' . $e->getMessage());
        }
        principal_redirect('financial-approvals.php?tab=payroll');
    }

    // 4. Reject Payroll Batch
    if ($action === 'reject_payroll_batch') {
        $month = sanitize_input($_POST['salary_month'] ?? '');
        $reason = sanitize_input($_POST['rejection_reason'] ?? '');

        if (empty($reason)) {
            principal_flash('error', 'A rejection reason is mandatory when returning a payroll batch.');
            principal_redirect('financial-approvals.php?tab=payroll');
        }

        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM staff_salaries WHERE school_id = ? AND salary_month = ? AND status IN ('Submitted', 'Pending')");
            $stmt->execute([$schoolId, $month]);
            $count = (int)$stmt->fetchColumn();

            if ($count === 0) {
                principal_flash('error', "No pending payroll records found for {$month}.");
                principal_redirect('financial-approvals.php?tab=payroll');
            }

            $up = $pdo->prepare("UPDATE staff_salaries SET status = 'Rejected', approved_by = ?, approval_date = NOW(), rejection_reason = ? WHERE school_id = ? AND salary_month = ? AND status IN ('Submitted', 'Pending')");
            $up->execute([$principalName, $reason, $schoolId, $month]);

            principal_log($pdo, $schoolId, $principalId, "Rejected payroll batch for {$month}: {$reason}", 'Finance', 'SUCCESS');
            principal_flash('success', "Payroll batch for {$month} rejected and returned to Accounts for revision.");
        } catch (\Exception $e) {
            principal_flash('error', 'Payroll Rejection Error: ' . $e->getMessage());
        }
        principal_redirect('financial-approvals.php?tab=payroll');
    }

    principal_redirect('financial-approvals.php');
}

// Active Tab
$tab = $_GET['tab'] ?? 'vouchers';

// Statistics
$pendingVouchersCount = 0;
$pendingVouchersAmount = 0.0;
$pendingPayrollCount = 0;
$pendingPayrollAmount = 0.0;
$approvedThisMonthCount = 0;

try {
    $stmt = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(amount), 0) FROM accounting_vouchers WHERE school_id = ? AND status = 'Pending'");
    $stmt->execute([$schoolId]);
    [$pendingVouchersCount, $pendingVouchersAmount] = $stmt->fetch(PDO::FETCH_NUM);
    $pendingVouchersCount = (int)$pendingVouchersCount;
    $pendingVouchersAmount = (float)$pendingVouchersAmount;

    $stmt = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(net_salary), 0) FROM staff_salaries WHERE school_id = ? AND status IN ('Submitted', 'Pending')");
    $stmt->execute([$schoolId]);
    [$pendingPayrollCount, $pendingPayrollAmount] = $stmt->fetch(PDO::FETCH_NUM);
    $pendingPayrollCount = (int)$pendingPayrollCount;
    $pendingPayrollAmount = (float)$pendingPayrollAmount;

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM accounting_vouchers WHERE school_id = ? AND status = 'Approved'");
    $stmt->execute([$schoolId]);
    $approvedThisMonthCount = (int)$stmt->fetchColumn();
} catch (\Exception $e) {}

// Query Pending Vouchers
$pendingVouchers = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM accounting_vouchers WHERE school_id = ? AND status = 'Pending' ORDER BY id DESC");
    $stmt->execute([$schoolId]);
    $pendingVouchers = $stmt->fetchAll();
} catch (\Exception $e) {}

// Query Pending Payroll Batches
$payrollBatches = [];
try {
    $stmt = $pdo->prepare("
        SELECT salary_month, COUNT(*) as staff_count, SUM(basic_salary) as total_basic, 
               SUM(allowance) as total_allowance, SUM(deduction) as total_deduction, 
               SUM(net_salary) as total_net, status
        FROM staff_salaries 
        WHERE school_id = ? AND status IN ('Submitted', 'Pending')
        GROUP BY salary_month, status
        ORDER BY id DESC
    ");
    $stmt->execute([$schoolId]);
    $payrollBatches = $stmt->fetchAll();
} catch (\Exception $e) {}

// Query Recent History
$historyVouchers = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM accounting_vouchers WHERE school_id = ? AND status IN ('Approved', 'Rejected') ORDER BY id DESC LIMIT 15");
    $stmt->execute([$schoolId]);
    $historyVouchers = $stmt->fetchAll();
} catch (\Exception $e) {}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>

  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto space-y-6">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Executive Financial Approvals</h1>
            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200">
              <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
              <span>Separation of Duties (SoD)</span>
            </span>
          </div>
          <p class="text-xs text-slate-500 mt-1">Independent authorization for accounting vouchers, expense disbursements, and monthly payroll batches.</p>
        </div>
      </div>

      <!-- Flash Message -->
      <?php $flash = principal_flash(); if ($flash): ?>
        <div class="p-4 rounded-xl text-sm font-medium border flex items-center justify-between <?php echo $flash['type'] === 'success' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-200'; ?>">
          <div class="flex items-center gap-2">
            <i data-lucide="<?php echo $flash['type'] === 'success' ? 'check-circle' : 'alert-circle'; ?>" class="w-4 h-4 shrink-0"></i>
            <span><?php echo htmlspecialchars($flash['message']); ?></span>
          </div>
          <button onclick="this.parentElement.remove()" class="text-xs opacity-60 hover:opacity-100">&times;</button>
        </div>
      <?php endif; ?>

      <!-- Metrics Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Pending Vouchers</span>
            <span class="p-2 rounded-xl bg-amber-50 text-amber-600"><i data-lucide="file-clock" class="w-4 h-4"></i></span>
          </div>
          <div class="text-2xl font-black text-slate-900 mt-2"><?php echo $pendingVouchersCount; ?></div>
          <div class="text-xs text-amber-600 font-semibold mt-1"><?php echo format_npr($pendingVouchersAmount); ?> awaiting review</div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Pending Payroll Batches</span>
            <span class="p-2 rounded-xl bg-purple-50 text-purple-600"><i data-lucide="users" class="w-4 h-4"></i></span>
          </div>
          <div class="text-2xl font-black text-slate-900 mt-2"><?php echo count($payrollBatches); ?> Batches</div>
          <div class="text-xs text-purple-600 font-semibold mt-1"><?php echo format_npr($pendingPayrollAmount); ?> (<?php echo $pendingPayrollCount; ?> staff)</div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Approved Vouchers</span>
            <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600"><i data-lucide="check-circle-2" class="w-4 h-4"></i></span>
          </div>
          <div class="text-2xl font-black text-slate-900 mt-2"><?php echo $approvedThisMonthCount; ?></div>
          <div class="text-xs text-emerald-600 font-semibold mt-1">Authorized & Verified</div>
        </div>
      </div>

      <!-- Tab Navigation -->
      <div class="flex border-b border-slate-200/80 gap-6 text-sm font-bold">
        <a href="financial-approvals.php?tab=vouchers" class="pb-3 border-b-2 flex items-center gap-2 <?php echo $tab === 'vouchers' ? 'border-[#E8752F] text-[#E8752F]' : 'border-transparent text-slate-500 hover:text-slate-800'; ?>">
          <i data-lucide="file-text" class="w-4 h-4"></i>
          <span>Pending Vouchers</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] <?php echo $pendingVouchersCount > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600'; ?>">
            <?php echo $pendingVouchersCount; ?>
          </span>
        </a>
        <a href="financial-approvals.php?tab=payroll" class="pb-3 border-b-2 flex items-center gap-2 <?php echo $tab === 'payroll' ? 'border-[#E8752F] text-[#E8752F]' : 'border-transparent text-slate-500 hover:text-slate-800'; ?>">
          <i data-lucide="banknote" class="w-4 h-4"></i>
          <span>Payroll Batches</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] <?php echo count($payrollBatches) > 0 ? 'bg-purple-100 text-purple-800' : 'bg-slate-100 text-slate-600'; ?>">
            <?php echo count($payrollBatches); ?>
          </span>
        </a>
        <a href="financial-approvals.php?tab=history" class="pb-3 border-b-2 flex items-center gap-2 <?php echo $tab === 'history' ? 'border-[#E8752F] text-[#E8752F]' : 'border-transparent text-slate-500 hover:text-slate-800'; ?>">
          <i data-lucide="history" class="w-4 h-4"></i>
          <span>Approval Audit Trail</span>
        </a>
      </div>

      <!-- Tab 1: Pending Vouchers -->
      <?php if ($tab === 'vouchers'): ?>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
          <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <div>
              <h3 class="font-bold text-slate-900 text-sm">Vouchers Awaiting Principal Authorization</h3>
              <p class="text-xs text-slate-400">Review amounts, account allocations, and narrations submitted by the Accountant.</p>
            </div>
            <span class="text-xs text-slate-400 font-mono"><?php echo count($pendingVouchers); ?> Pending</span>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">Voucher #</th>
                  <th class="py-3 px-3 font-semibold">Date</th>
                  <th class="py-3 px-3 font-semibold">Type</th>
                  <th class="py-3 px-4 font-semibold">Debit (Dr.) / Credit (Cr.)</th>
                  <th class="py-3 px-3 font-semibold text-right">Amount (NPR)</th>
                  <th class="py-3 px-4 font-semibold">Prepared By</th>
                  <th class="py-3 px-4 font-semibold">Narration</th>
                  <th class="py-3 px-4 font-semibold text-center">Executive Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
                <?php if (!empty($pendingVouchers)): ?>
                  <?php foreach ($pendingVouchers as $v): 
                    $t = $v['voucher_type'];
                    $b = ($t === 'Receipt') ? 'bg-emerald-50 text-emerald-700' : (($t === 'Payment') ? 'bg-purple-50 text-purple-700' : (($t === 'Contra') ? 'bg-blue-50 text-blue-700' : 'bg-amber-50 text-amber-700'));
                  ?>
                    <tr class="hover:bg-slate-50 transition-colors">
                      <td class="py-3 px-4 font-bold text-slate-900">
                        <?php echo htmlspecialchars($v['voucher_no']); ?>
                      </td>
                      <td class="py-3 px-3 text-slate-500">
                        <?php echo htmlspecialchars($v['voucher_date']); ?>
                      </td>
                      <td class="py-3 px-3 font-sans">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $b; ?>">
                          <?php echo htmlspecialchars($t); ?>
                        </span>
                      </td>
                      <td class="py-3 px-4 font-sans text-xs">
                        <div class="font-bold text-slate-900">Dr: <?php echo htmlspecialchars($v['debit_account']); ?></div>
                        <div class="text-slate-500 text-[11px]">Cr: <?php echo htmlspecialchars($v['credit_account']); ?></div>
                      </td>
                      <td class="py-3 px-3 font-bold text-slate-900 text-right text-sm">
                        <?php echo format_npr((float)$v['amount']); ?>
                      </td>
                      <td class="py-3 px-4 font-sans text-slate-600 text-[11px]">
                        <?php echo htmlspecialchars($v['prepared_by'] ?? 'Accountant'); ?>
                      </td>
                      <td class="py-3 px-4 font-sans text-slate-600 text-[11px] max-w-xs truncate" title="<?php echo htmlspecialchars($v['narration']); ?>">
                        <?php echo htmlspecialchars($v['narration']); ?>
                      </td>
                      <td class="py-3 px-4 font-sans text-center">
                        <div class="flex items-center justify-center gap-1.5">
                          <!-- Approve Form -->
                          <form method="POST" action="financial-approvals.php" onsubmit="return confirm('Approve Voucher #<?php echo htmlspecialchars($v['voucher_no']); ?> for <?php echo format_npr((float)$v['amount']); ?>?');">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="approve_voucher">
                            <input type="hidden" name="voucher_id" value="<?php echo (int)$v['id']; ?>">
                            <button type="submit" class="px-2.5 py-1 text-xs font-bold bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition shadow-2xs flex items-center gap-1">
                              <i data-lucide="check" class="w-3.5 h-3.5"></i>
                              <span>Approve</span>
                            </button>
                          </form>

                          <!-- Reject Button (Opens Modal) -->
                          <button onclick="openRejectModal(<?php echo (int)$v['id']; ?>, '<?php echo htmlspecialchars($v['voucher_no']); ?>')" class="px-2.5 py-1 text-xs font-bold bg-rose-50 text-rose-700 hover:bg-rose-100 rounded-lg transition border border-rose-200 flex items-center gap-1">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            <span>Reject</span>
                          </button>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="8" class="py-12 text-center text-slate-400 font-sans">
                      <div class="flex flex-col items-center justify-center">
                        <i data-lucide="check-circle-2" class="w-8 h-8 text-emerald-500 mb-2"></i>
                        <p class="font-medium text-slate-600">All financial vouchers are up to date!</p>
                        <p class="text-xs text-slate-400 mt-0.5">No pending vouchers awaiting authorization.</p>
                      </div>
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>

      <!-- Tab 2: Payroll Batches -->
      <?php if ($tab === 'payroll'): ?>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
          <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <div>
              <h3 class="font-bold text-slate-900 text-sm">Monthly Faculty & Staff Payroll Batches</h3>
              <p class="text-xs text-slate-400">Review calculated monthly salary disbursements before bank clearance.</p>
            </div>
            <span class="text-xs text-slate-400 font-mono"><?php echo count($payrollBatches); ?> Batches</span>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">Salary Month</th>
                  <th class="py-3 px-3 font-semibold text-center">Staff Count</th>
                  <th class="py-3 px-3 font-semibold text-right">Total Basic</th>
                  <th class="py-3 px-3 font-semibold text-right">Allowances</th>
                  <th class="py-3 px-3 font-semibold text-right">Deductions</th>
                  <th class="py-3 px-3 font-semibold text-right">Net Payable</th>
                  <th class="py-3 px-3 font-semibold text-center">Batch Status</th>
                  <th class="py-3 px-4 font-semibold text-center">Executive Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
                <?php if (!empty($payrollBatches)): ?>
                  <?php foreach ($payrollBatches as $pb): ?>
                    <tr class="hover:bg-slate-50 transition-colors">
                      <td class="py-3 px-4 font-bold text-slate-900 font-sans">
                        <?php echo htmlspecialchars($pb['salary_month']); ?>
                      </td>
                      <td class="py-3 px-3 text-center font-bold text-slate-800">
                        <?php echo (int)$pb['staff_count']; ?>
                      </td>
                      <td class="py-3 px-3 text-right">
                        <?php echo format_npr((float)$pb['total_basic']); ?>
                      </td>
                      <td class="py-3 px-3 text-right text-emerald-600">
                        +<?php echo format_npr((float)$pb['total_allowance']); ?>
                      </td>
                      <td class="py-3 px-3 text-right text-rose-600">
                        -<?php echo format_npr((float)$pb['total_deduction']); ?>
                      </td>
                      <td class="py-3 px-3 text-right font-black text-slate-900 text-sm">
                        <?php echo format_npr((float)$pb['total_net']); ?>
                      </td>
                      <td class="py-3 px-3 text-center font-sans">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                          <?php echo htmlspecialchars($pb['status']); ?>
                        </span>
                      </td>
                      <td class="py-3 px-4 font-sans text-center">
                        <div class="flex items-center justify-center gap-1.5">
                          <!-- Approve Batch Form -->
                          <form method="POST" action="financial-approvals.php?tab=payroll" onsubmit="return confirm('Authorize payroll batch for <?php echo htmlspecialchars($pb['salary_month']); ?> (Total: <?php echo format_npr((float)$pb['total_net']); ?>)?');">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="approve_payroll_batch">
                            <input type="hidden" name="salary_month" value="<?php echo htmlspecialchars($pb['salary_month']); ?>">
                            <button type="submit" class="px-3 py-1 text-xs font-bold bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition shadow-2xs flex items-center gap-1">
                              <i data-lucide="check-check" class="w-3.5 h-3.5"></i>
                              <span>Approve Batch</span>
                            </button>
                          </form>

                          <!-- Reject Batch Button -->
                          <button onclick="openRejectPayrollModal('<?php echo htmlspecialchars($pb['salary_month']); ?>')" class="px-3 py-1 text-xs font-bold bg-rose-50 text-rose-700 hover:bg-rose-100 rounded-lg transition border border-rose-200 flex items-center gap-1">
                            <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                            <span>Reject</span>
                          </button>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="8" class="py-12 text-center text-slate-400 font-sans">
                      <div class="flex flex-col items-center justify-center">
                        <i data-lucide="calendar-check" class="w-8 h-8 text-slate-400 mb-2"></i>
                        <p class="font-medium text-slate-600">No payroll batches awaiting approval.</p>
                        <p class="text-xs text-slate-400 mt-0.5">When the Accountant generates a monthly payroll, it will appear here for verification.</p>
                      </div>
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>

      <!-- Tab 3: History & Audit Trail -->
      <?php if ($tab === 'history'): ?>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
          <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <div>
              <h3 class="font-bold text-slate-900 text-sm">Recent Financial Decisions & Audit Trail</h3>
              <p class="text-xs text-slate-400">Chronological history of executive approvals and rejections.</p>
            </div>
            <span class="text-xs text-slate-400 font-mono">Last 15 Records</span>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">Voucher #</th>
                  <th class="py-3 px-3 font-semibold">Type</th>
                  <th class="py-3 px-3 font-semibold text-right">Amount (NPR)</th>
                  <th class="py-3 px-4 font-semibold">Debit / Credit</th>
                  <th class="py-3 px-3 font-semibold">Status</th>
                  <th class="py-3 px-4 font-semibold">Authorized By</th>
                  <th class="py-3 px-3 font-semibold">Decision Date</th>
                  <th class="py-3 px-4 font-semibold">Notes / Reason</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
                <?php if (!empty($historyVouchers)): ?>
                  <?php foreach ($historyVouchers as $hv): 
                    $st = $hv['status'];
                    $b = ($st === 'Approved') ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200';
                  ?>
                    <tr class="hover:bg-slate-50 transition-colors">
                      <td class="py-3 px-4 font-bold text-slate-900"><?php echo htmlspecialchars($hv['voucher_no']); ?></td>
                      <td class="py-3 px-3 font-sans"><?php echo htmlspecialchars($hv['voucher_type']); ?></td>
                      <td class="py-3 px-3 text-right font-bold"><?php echo format_npr((float)$hv['amount']); ?></td>
                      <td class="py-3 px-4 font-sans text-[11px]"><?php echo htmlspecialchars($hv['debit_account']); ?> &rarr; <?php echo htmlspecialchars($hv['credit_account']); ?></td>
                      <td class="py-3 px-3 font-sans">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border <?php echo $b; ?>">
                          <?php echo htmlspecialchars($st); ?>
                        </span>
                      </td>
                      <td class="py-3 px-4 font-sans text-slate-600 text-[11px]"><?php echo htmlspecialchars($hv['approved_by'] ?? 'Executive Board'); ?></td>
                      <td class="py-3 px-3 text-slate-500 text-[11px]"><?php echo htmlspecialchars($hv['approval_date'] ?? $hv['created_at']); ?></td>
                      <td class="py-3 px-4 font-sans text-slate-600 text-[11px] max-w-xs truncate"><?php echo htmlspecialchars($hv['rejection_reason'] ?: $hv['narration']); ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="8" class="py-8 text-center text-slate-400 font-sans">No approval history recorded yet.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>

    </div>
  </main>
</div>

<!-- Modal: Reject Voucher -->
<div id="modal-reject-voucher" class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 hidden">
  <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden border border-slate-200">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
      <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
        <i data-lucide="alert-triangle" class="w-4 h-4 text-rose-500"></i>
        <span>Reject Financial Voucher</span>
      </h3>
      <button onclick="closeRejectModal()" class="text-slate-400 hover:text-slate-600">&times;</button>
    </div>
    <form method="POST" action="financial-approvals.php" class="p-5 space-y-4">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="reject_voucher">
      <input type="hidden" name="voucher_id" id="reject-voucher-id" value="0">
      <div>
        <p class="text-xs text-slate-600 mb-2">You are rejecting Voucher <strong id="reject-voucher-no" class="font-mono text-slate-900"></strong>. Please provide a clear explanation for the Accounts department.</p>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Rejection Reason *</label>
        <textarea name="rejection_reason" required rows="3" class="w-full text-xs p-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-rose-500 focus:outline-none" placeholder="e.g. Incomplete invoice documentation; wrong debit head selected..."></textarea>
      </div>
      <div class="flex items-center justify-end gap-2 pt-2">
        <button type="button" onclick="closeRejectModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-rose-600 text-white rounded-xl hover:bg-rose-700 shadow-sm">Confirm Rejection</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Reject Payroll Batch -->
<div id="modal-reject-payroll" class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 hidden">
  <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden border border-slate-200">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
      <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
        <i data-lucide="alert-triangle" class="w-4 h-4 text-rose-500"></i>
        <span>Reject Payroll Batch</span>
      </h3>
      <button onclick="closeRejectPayrollModal()" class="text-slate-400 hover:text-slate-600">&times;</button>
    </div>
    <form method="POST" action="financial-approvals.php?tab=payroll" class="p-5 space-y-4">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="reject_payroll_batch">
      <input type="hidden" name="salary_month" id="reject-payroll-month" value="">
      <div>
        <p class="text-xs text-slate-600 mb-2">Returning payroll batch for <strong id="reject-payroll-month-label" class="text-slate-900"></strong> to Accounts for correction.</p>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Rejection Feedback *</label>
        <textarea name="rejection_reason" required rows="3" class="w-full text-xs p-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-rose-500 focus:outline-none" placeholder="e.g. Leave deductions for science faculty not computed correctly..."></textarea>
      </div>
      <div class="flex items-center justify-end gap-2 pt-2">
        <button type="button" onclick="closeRejectPayrollModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-rose-600 text-white rounded-xl hover:bg-rose-700 shadow-sm">Return to Accounts</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openRejectModal(id, no) {
    document.getElementById('reject-voucher-id').value = id;
    document.getElementById('reject-voucher-no').innerText = '#' + no;
    document.getElementById('modal-reject-voucher').classList.remove('hidden');
  }
  function closeRejectModal() {
    document.getElementById('modal-reject-voucher').classList.add('hidden');
  }
  function openRejectPayrollModal(month) {
    document.getElementById('reject-payroll-month').value = month;
    document.getElementById('reject-payroll-month-label').innerText = month;
    document.getElementById('modal-reject-payroll').classList.remove('hidden');
  }
  function closeRejectPayrollModal() {
    document.getElementById('modal-reject-payroll').classList.add('hidden');
  }
</script>

<?php require_once 'includes/footer.php'; ?>
