<?php
// accountant/daily-collection.php - Daily Fee Collection Register & Cash Book Breakdown
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'daily-collection';
$pageTitle = 'Daily Collection Register';
$breadcrumb = 'Finance';

// Selected Date (defaults to today)
$selectedDate = trim($_GET['date'] ?? date('Y-m-d'));

// Summary metrics for the selected date
$dayTotal = 0.0;
$cashTotal = 0.0;
$digitalTotal = 0.0;
$bankTotal = 0.0;
$receiptCount = 0;

try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(paid_amount), 0), COUNT(*) FROM fee_invoices WHERE school_id = ? AND payment_date = ?");
    $stmt->execute([$schoolId, $selectedDate]);
    $res = $stmt->fetch();
    $dayTotal = (float)($res[0] ?? 0);
    $receiptCount = (int)($res[1] ?? 0);

    // Cash
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(paid_amount), 0) FROM fee_invoices WHERE school_id = ? AND payment_date = ? AND payment_mode LIKE '%Cash%'");
    $stmt->execute([$schoolId, $selectedDate]);
    $cashTotal = (float)$stmt->fetchColumn();

    // eSewa / Khalti
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(paid_amount), 0) FROM fee_invoices WHERE school_id = ? AND payment_date = ? AND (payment_mode LIKE '%eSewa%' OR payment_mode LIKE '%Khalti%')");
    $stmt->execute([$schoolId, $selectedDate]);
    $digitalTotal = (float)$stmt->fetchColumn();

    // Bank
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(paid_amount), 0) FROM fee_invoices WHERE school_id = ? AND payment_date = ? AND payment_mode LIKE '%Bank%'");
    $stmt->execute([$schoolId, $selectedDate]);
    $bankTotal = (float)$stmt->fetchColumn();

} catch (\Exception $e) {}

// Transactions on this date
$dayTransactions = [];
try {
    $stmt = $pdo->prepare("
        SELECT fi.*, s.name as student_name, s.student_code, s.roll_no, s.class_name, s.section_name
        FROM fee_invoices fi
        JOIN students s ON s.id = fi.student_id
        WHERE fi.school_id = ? AND fi.payment_date = ?
        ORDER BY fi.id DESC
    ");
    $stmt->execute([$schoolId, $selectedDate]);
    $dayTransactions = $stmt->fetchAll();
} catch (\Exception $e) {}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>

  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto space-y-6">
      
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Daily Collection Register</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Daily Cashier Drawer & Gateway Reconciliation</p>
        </div>
        <div class="flex items-center gap-2 no-print">
          <form method="GET" action="daily-collection.php" class="flex items-center gap-2">
            <input 
              type="date" 
              name="date" 
              value="<?php echo htmlspecialchars($selectedDate); ?>" 
              onchange="this.form.submit()"
              class="px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none focus:border-emerald-500 shadow-2xs"
            >
          </form>
          <button onclick="window.print()" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
            <span>Print Register</span>
          </button>
        </div>
      </div>

      <!-- Day Summary Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Day Total Collection</span>
          <div class="text-2xl font-black text-emerald-600 mt-2"><?php echo format_npr($dayTotal); ?></div>
          <span class="text-[11px] text-slate-400"><?php echo $receiptCount; ?> Receipts Issued</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Physical Counter Cash</span>
          <div class="text-2xl font-black text-slate-900 mt-2"><?php echo format_npr($cashTotal); ?></div>
          <span class="text-[11px] text-slate-400">Cashier Drawer Collection</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Digital Gateways (eSewa/Khalti)</span>
          <div class="text-2xl font-black text-purple-600 mt-2"><?php echo format_npr($digitalTotal); ?></div>
          <span class="text-[11px] text-slate-400">Online Wallet Settlements</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Bank Direct / ConnectIPS</span>
          <div class="text-2xl font-black text-blue-600 mt-2"><?php echo format_npr($bankTotal); ?></div>
          <span class="text-[11px] text-slate-400">Nabil Bank A/C Credit</span>
        </div>
      </div>

      <!-- Transactions Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden printable-area">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <div>
            <h3 class="font-bold text-slate-900 text-sm">Collection Register for <?php echo htmlspecialchars($selectedDate); ?></h3>
            <p class="text-xs text-slate-400">Reconciled double-entry daily scroll</p>
          </div>
          <span class="text-xs font-mono font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200">
            Total: <?php echo format_npr($dayTotal); ?>
          </span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Receipt #</th>
                <th class="py-3 px-3 font-semibold">Invoice #</th>
                <th class="py-3 px-4 font-semibold">Student Name & Roll</th>
                <th class="py-3 px-3 font-semibold">Class</th>
                <th class="py-3 px-3 font-semibold">Billing Particulars</th>
                <th class="py-3 px-3 font-semibold">Payment Mode</th>
                <th class="py-3 px-3 font-semibold text-right">Net Amount</th>
                <th class="py-3 px-4 font-semibold text-right no-print">Receipt</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($dayTransactions)): ?>
                <?php foreach ($dayTransactions as $txn): ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-mono font-bold text-emerald-700">
                      <?php echo htmlspecialchars($txn['receipt_no'] ?? 'REC-2083-0000'); ?>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-slate-800">
                      <?php echo htmlspecialchars($txn['invoice_no']); ?>
                    </td>
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($txn['student_name']); ?></div>
                      <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($txn['student_code']); ?> (Roll #<?php echo htmlspecialchars($txn['roll_no']); ?>)</div>
                    </td>
                    <td class="py-3 px-3 font-medium text-slate-700"><?php echo htmlspecialchars($txn['class_name'] . ' ' . $txn['section_name']); ?></td>
                    <td class="py-3 px-3 text-slate-600"><?php echo htmlspecialchars($txn['quarter']); ?></td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                        <?php echo htmlspecialchars($txn['payment_mode'] ?? 'Cash'); ?>
                      </span>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-right text-emerald-600 text-sm">
                      <?php echo format_npr((float)$txn['paid_amount']); ?>
                    </td>
                    <td class="py-3 px-4 text-right no-print">
                      <a href="fee-receipt.php?invoiceNo=<?php echo urlencode($txn['invoice_no']); ?>" class="text-xs font-bold text-emerald-600 hover:underline">
                        View
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="8" class="py-12 text-center text-slate-400">
                    No fee collections recorded on <?php echo htmlspecialchars($selectedDate); ?>.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
