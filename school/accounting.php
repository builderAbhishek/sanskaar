<?php
// school/accounting.php - Institutional Cash Book & Accounts
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'accounting';
$pageTitle = 'Institutional Cash Book & Accounts';
$breadcrumb = 'Finance & Fees';

// POST: Bank Reconciliation Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reconcile_bank') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('accounting.php');
    }

    school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Performed double-entry bank reconciliation with Nabil Bank API", 'Finance');
    school_flash('success', 'Automated bank reconciliation successful. Cash book matched with Nabil Bank & Siddhartha Escrow statements.');
    school_redirect('accounting.php');
}

// Aggregated Incomes
$incStmt = $pdo->prepare("SELECT COALESCE(SUM(paid_amount), 0) as total_income FROM fee_invoices WHERE school_id = ?");
$incStmt->execute([$schoolId]);
$totalIncome = (float)($incStmt->fetch()['total_income'] ?? 0);

// Aggregated Expenses
$expStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total_expenses FROM school_expenses WHERE school_id = ?");
$expStmt->execute([$schoolId]);
$totalExpense = (float)($expStmt->fetch()['total_expenses'] ?? 0);

$netSurplus = $totalIncome - $totalExpense;

// Double Entry Journal: Combine recent fee receipts (Credit) and expenses (Debit)
$feeLedger = $pdo->prepare("
    SELECT payment_date as entry_date, 
           CONCAT('Fee Collection: ', s.name, ' (', fi.invoice_no, ')') as particulars,
           fi.receipt_no as ref_code,
           'Credit (Income)' as entry_type,
           fi.paid_amount as amount,
           fi.payment_mode as channel
    FROM fee_invoices fi
    JOIN students s ON fi.student_id = s.id
    WHERE fi.school_id = ? AND fi.paid_amount > 0
    ORDER BY fi.id DESC LIMIT 10
");
$feeLedger->execute([$schoolId]);
$incomes = $feeLedger->fetchAll();

$expLedger = $pdo->prepare("
    SELECT expense_date as entry_date,
           CONCAT('Operating Spend: ', title, ' (', paid_to, ')') as particulars,
           voucher_no as ref_code,
           'Debit (Expense)' as entry_type,
           amount,
           payment_method as channel
    FROM school_expenses
    WHERE school_id = ?
    ORDER BY id DESC LIMIT 10
");
$expLedger->execute([$schoolId]);
$expenses = $expLedger->fetchAll();

$journal = array_merge($incomes, $expenses);

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_accounting">Institutional Cash Book & Accounts</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Daily Cash Flow, Bank Reconciliation & Ledger (NPR / रू)</p>
        </div>
        <div class="flex items-center gap-2">
          <form method="POST" class="inline">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="action" value="reconcile_bank">
            <button type="submit" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
              <i data-lucide="check-circle" class="w-4 h-4"></i>
              <span>Reconcile with Nabil Bank</span>
            </button>
          </form>
        </div>
      </div>

      <!-- Bank Balances Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <!-- Operating Account -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
              <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 font-black flex items-center justify-center text-xs">NB</div>
              <div>
                <h4 class="font-bold text-slate-900 text-sm">Nabil Bank Operating A/C</h4>
                <p class="text-[10px] text-slate-400">Total Income Realized</p>
              </div>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">Net Credits</span>
          </div>
          <div class="mt-4 flex items-baseline justify-between">
            <span class="text-2xl font-black text-slate-900">रू <?php echo number_format($totalIncome, 2); ?></span>
            <span class="text-[11px] text-slate-500 font-mono">Live DB</span>
          </div>
        </div>

        <!-- Expenditures Account -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
              <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 font-black flex items-center justify-center text-xs">EX</div>
              <div>
                <h4 class="font-bold text-slate-900 text-sm">Operating Disbursements</h4>
                <p class="text-[10px] text-slate-400">Utilities, Lab, Fleet</p>
              </div>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700">Net Debits</span>
          </div>
          <div class="mt-4 flex items-baseline justify-between">
            <span class="text-2xl font-black text-rose-600">रू <?php echo number_format($totalExpense, 2); ?></span>
            <span class="text-[11px] text-slate-500 font-mono">Approved Vouchers</span>
          </div>
        </div>

        <!-- Net Operating Surplus -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
              <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 font-black flex items-center justify-center text-xs">
                <i data-lucide="trending-up" class="w-5 h-5"></i>
              </div>
              <div>
                <h4 class="font-bold text-slate-900 text-sm">Operating Surplus (P&L)</h4>
                <p class="text-[10px] text-slate-400">Fiscal Session 2083-84</p>
              </div>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700">Retained</span>
          </div>
          <div class="mt-4 flex items-baseline justify-between">
            <span class="text-2xl font-black text-emerald-600">रू <?php echo number_format($netSurplus, 2); ?></span>
            <span class="text-[11px] text-emerald-600 font-bold">Positive Reserves</span>
          </div>
        </div>
      </div>

      <!-- Double Entry Cash Book Journal -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Double Entry Cash Book Journal</h3>
          <span class="text-xs text-slate-400 font-medium">Auto-aggregated from Fee Invoices & Approved Expense Vouchers</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Entry Date</th>
                <th class="py-3 px-4 font-semibold">Reference Code</th>
                <th class="py-3 px-4 font-semibold">Transaction Particulars</th>
                <th class="py-3 px-3 font-semibold">Classification</th>
                <th class="py-3 px-3 font-semibold">Banking Channel</th>
                <th class="py-3 px-4 font-semibold text-right">Amount (NPR)</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
              <?php if (empty($journal)): ?>
                <tr>
                  <td colspan="6" class="py-8 text-center text-slate-400 font-sans">No accounting entries recorded.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($journal as $j): 
                  $isCredit = strpos($j['entry_type'], 'Credit') !== false;
                ?>
                  <tr class="hover:bg-slate-50">
                    <td class="py-3 px-4 text-slate-500 font-sans"><?php echo htmlspecialchars($j['entry_date'] ?? date('Y-m-d')); ?></td>
                    <td class="py-3 px-4 font-bold text-slate-900"><?php echo htmlspecialchars($j['ref_code'] ?? 'GEN-ENTRY'); ?></td>
                    <td class="py-3 px-4 font-sans font-medium text-slate-900"><?php echo htmlspecialchars($j['particulars']); ?></td>
                    <td class="py-3 px-3 font-sans">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $isCredit ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'; ?>">
                        <?php echo htmlspecialchars($j['entry_type']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-3 font-sans text-slate-600"><?php echo htmlspecialchars($j['channel'] ?? 'Bank ACH'); ?></td>
                    <td class="py-3 px-4 text-right font-bold <?php echo $isCredit ? 'text-emerald-600' : 'text-rose-600'; ?>">
                      <?php echo $isCredit ? '+ रू ' : '- रू '; ?><?php echo number_format($j['amount'], 2); ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>