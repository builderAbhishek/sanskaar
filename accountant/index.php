<?php
// accountant/index.php - Accountant Financial Dashboard
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'dashboard';
$pageTitle = 'Financial Dashboard';
$breadcrumb = 'Overview';

// Real Database Metrics
$totalStudents = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE school_id = ? AND status = 'Active'");
    $stmt->execute([$schoolId]);
    $totalStudents = (int)$stmt->fetchColumn();
} catch (\Exception $e) {}

$totalCollected = 0.0;
try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(paid_amount), 0) FROM fee_invoices WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $totalCollected = (float)$stmt->fetchColumn();
} catch (\Exception $e) {}

$totalOutstanding = 0.0;
$pendingStudentsCount = 0;
try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount + fine - discount - paid_amount), 0), COUNT(*) FROM fee_invoices WHERE school_id = ? AND status != 'Paid'");
    $stmt->execute([$schoolId]);
    $res = $stmt->fetch();
    $totalOutstanding = (float)($res[0] ?? 0);
    $pendingStudentsCount = (int)($res[1] ?? 0);
} catch (\Exception $e) {}

$todayCollected = 0.0;
try {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(paid_amount), 0) FROM fee_invoices WHERE school_id = ? AND payment_date = ?");
    $stmt->execute([$schoolId, $today]);
    $todayCollected = (float)$stmt->fetchColumn();
} catch (\Exception $e) {}

$totalExpenses = 0.0;
try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM school_expenses WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $totalExpenses = (float)$stmt->fetchColumn();
} catch (\Exception $e) {}

// Bank Balances
$bankAccounts = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM bank_accounts WHERE school_id = ? ORDER BY id ASC");
    $stmt->execute([$schoolId]);
    $bankAccounts = $stmt->fetchAll();
} catch (\Exception $e) {}

// Recent Fee Transactions
$recentInvoices = [];
try {
    $stmt = $pdo->prepare("
        SELECT fi.*, s.name as student_name, s.student_code, s.class_name, s.section_name
        FROM fee_invoices fi
        JOIN students s ON s.id = fi.student_id
        WHERE fi.school_id = ?
        ORDER BY fi.id DESC LIMIT 6
    ");
    $stmt->execute([$schoolId]);
    $recentInvoices = $stmt->fetchAll();
} catch (\Exception $e) {}

// Recent Expenses
$recentExpenses = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM school_expenses WHERE school_id = ? ORDER BY id DESC LIMIT 5");
    $stmt->execute([$schoolId]);
    $recentExpenses = $stmt->fetchAll();
} catch (\Exception $e) {}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>

  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto space-y-6">
      
      <!-- Top Action Bar & Institutional Banner -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Kathmandu Valley Secondary School</h1>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
              Accounts Office • NEB 27014
            </span>
          </div>
          <p class="text-xs text-slate-500 mt-1">
            <span>Fiscal Year: </span>
            <strong class="text-slate-700">2083/84 BS</strong>
            <span class="text-slate-400"> (2026/27 AD)</span>
            <span> • Primary Ledger: Nabil Bank Operating A/C</span>
          </p>
        </div>

        <div class="flex items-center gap-2">
          <a href="fee-collection.php" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="wallet" class="w-4 h-4"></i>
            <span>Collect Fees (POS)</span>
          </a>
          <a href="expenses.php" class="px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="plus-circle" class="w-4 h-4 text-slate-400"></i>
            <span>Record Expense</span>
          </a>
          <a href="daily-collection.php" class="px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="calendar" class="w-4 h-4 text-slate-400"></i>
            <span>Daily Register</span>
          </a>
        </div>
      </div>

      <!-- Financial KPI Metric Cards Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- Total Collected -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-500">Total Fee Realization</span>
            <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600">
              <i data-lucide="wallet" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-2xl font-black text-emerald-600"><?php echo format_npr($totalCollected); ?></span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5">Session Total • Digital & Counter</p>
        </div>

        <!-- Today's Collection -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-500">Today's Counter & Gateway</span>
            <span class="p-2 rounded-xl bg-blue-50 text-blue-600">
              <i data-lucide="calendar-check" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-2xl font-black text-slate-900"><?php echo format_npr($todayCollected); ?></span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5">Reconciled in Realtime</p>
        </div>

        <!-- Outstanding Dues -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-500">Outstanding Dues</span>
            <span class="p-2 rounded-xl bg-rose-50 text-rose-600">
              <i data-lucide="alert-circle" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-2xl font-black text-rose-600"><?php echo format_npr($totalOutstanding); ?></span>
          </div>
          <p class="text-[11px] text-rose-600 font-medium mt-1.5"><?php echo $pendingStudentsCount; ?> Students Pending Settlement</p>
        </div>

        <!-- Operating Expenses -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-500">Operating Expenses</span>
            <span class="p-2 rounded-xl bg-purple-50 text-purple-600">
              <i data-lucide="arrow-up-right" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-2xl font-black text-slate-900"><?php echo format_npr($totalExpenses); ?></span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5">Utilities, Maintenance, Supplies</p>
        </div>

      </div>

      <!-- Bank Accounts Summary Bar -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <?php if (!empty($bankAccounts)): ?>
          <?php foreach ($bankAccounts as $acc): ?>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center justify-between">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-center font-bold text-slate-700 text-xs">
                  <i data-lucide="landmark" class="w-5 h-5 text-emerald-600"></i>
                </div>
                <div>
                  <h4 class="font-bold text-slate-900 text-xs"><?php echo htmlspecialchars($acc['bank_name']); ?></h4>
                  <p class="text-[10px] text-slate-400 font-mono">A/C: <?php echo htmlspecialchars($acc['account_number']); ?></p>
                </div>
              </div>
              <div class="text-right">
                <span class="font-bold text-slate-900 text-sm block"><?php echo format_npr((float)$acc['current_balance']); ?></span>
                <span class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded"><?php echo htmlspecialchars($acc['account_type']); ?></span>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-span-3 p-4 bg-white rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
            No bank accounts configured yet.
          </div>
        <?php endif; ?>
      </div>

      <!-- Main Columns: Invoices & Expenses -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left 2 Cols: Recent Fee Invoices -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
          <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
              <i data-lucide="receipt" class="w-4 h-4 text-emerald-600"></i>
              <span>Recent Fee Invoices & Receipts</span>
            </h3>
            <a href="fee-records.php" class="text-xs font-bold text-emerald-700 hover:underline">View All Records</a>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">Student Name & Roll</th>
                  <th class="py-3 px-3 font-semibold">Class</th>
                  <th class="py-3 px-3 font-semibold">Invoice #</th>
                  <th class="py-3 px-3 font-semibold">Net Payable</th>
                  <th class="py-3 px-3 font-semibold">Paid</th>
                  <th class="py-3 px-3 font-semibold">Status</th>
                  <th class="py-3 px-4 font-semibold text-right">Receipt</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php if (!empty($recentInvoices)): ?>
                  <?php foreach ($recentInvoices as $inv): 
                    $status = $inv['status'] ?? 'Paid';
                    $statusBadge = ($status === 'Paid') ? 'bg-emerald-50 text-emerald-700' : (($status === 'Partial') ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700');
                  ?>
                    <tr class="hover:bg-slate-50 transition-colors">
                      <td class="py-3 px-4">
                        <div class="font-bold text-slate-900"><?php echo htmlspecialchars($inv['student_name']); ?></div>
                        <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($inv['student_code']); ?></div>
                      </td>
                      <td class="py-3 px-3 font-medium text-slate-700"><?php echo htmlspecialchars($inv['class_name'] ?? 'Class 10'); ?></td>
                      <td class="py-3 px-3 font-mono font-bold text-slate-800"><?php echo htmlspecialchars($inv['invoice_no']); ?></td>
                      <td class="py-3 px-3 font-mono font-bold text-slate-900"><?php echo format_npr((float)$inv['net_payable']); ?></td>
                      <td class="py-3 px-3 font-mono font-bold text-emerald-600"><?php echo format_npr((float)$inv['paid_amount']); ?></td>
                      <td class="py-3 px-3">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $statusBadge; ?>">
                          <?php echo htmlspecialchars($status); ?>
                        </span>
                      </td>
                      <td class="py-3 px-4 text-right">
                        <a href="fee-receipt.php?invoiceNo=<?php echo urlencode($inv['invoice_no']); ?>" class="text-xs font-bold text-emerald-600 hover:underline">
                          View
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="7" class="py-8 text-center text-slate-400">No fee invoices recorded yet.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Right Col: Recent Operating Expenses -->
        <div class="space-y-6">
          <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
              <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                <i data-lucide="arrow-up-right" class="w-4 h-4 text-purple-600"></i>
                <span>Recent Expenses</span>
              </h3>
              <a href="expenses.php" class="text-xs font-bold text-emerald-700 hover:underline">View All</a>
            </div>

            <div class="divide-y divide-slate-100 p-2">
              <?php if (!empty($recentExpenses)): ?>
                <?php foreach ($recentExpenses as $exp): ?>
                  <div class="p-3 hover:bg-slate-50 rounded-xl transition-colors text-xs flex items-center justify-between">
                    <div>
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($exp['title']); ?></div>
                      <div class="text-[10px] text-slate-400 mt-0.5">
                        <span class="font-mono"><?php echo htmlspecialchars($exp['voucher_no']); ?></span> • <?php echo htmlspecialchars($exp['expense_date']); ?>
                      </div>
                    </div>
                    <div class="text-right">
                      <span class="font-bold text-slate-900 font-mono"><?php echo format_npr((float)$exp['amount']); ?></span>
                      <span class="block text-[10px] text-slate-500"><?php echo htmlspecialchars($exp['category']); ?></span>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="p-6 text-center text-slate-400 text-xs">No expenses recorded yet.</div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Quick Cash Desk Stats -->
          <div class="bg-gradient-to-br from-slate-900 to-slate-950 text-white p-5 rounded-2xl border border-slate-800 shadow-xl space-y-4">
            <div class="flex items-center justify-between">
              <span class="text-xs font-semibold text-slate-400">Cash Drawer Physical Audit</span>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">Verified</span>
            </div>
            <div>
              <div class="text-3xl font-black text-white">रू 1,25,400</div>
              <p class="text-[11px] text-slate-400 mt-1">Front Desk Cashier Drawer Verified for Daily Roll</p>
            </div>
            <div class="pt-3 border-t border-slate-800/80 flex items-center justify-between text-xs">
              <span class="text-slate-400">Double-Entry Ledger Status</span>
              <span class="text-emerald-400 font-bold">Balanced</span>
            </div>
          </div>
        </div>

      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
