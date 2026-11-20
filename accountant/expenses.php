<?php
// accountant/expenses.php - School Operating Expenses & Expenditure Ledger
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'expenses';
$pageTitle = 'Operating Expenses';
$breadcrumb = 'Accounting';

// Handle POST: Record Expense Voucher
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'record_expense') {
    enforce_financial_write('Record Operating Expense');

    if (!verify_csrf()) {
        accountant_flash('error', 'Security session expired.');
        accountant_redirect('expenses.php');
    }

    $category = sanitize_input($_POST['category'] ?? 'Utilities');
    $title = sanitize_input($_POST['title'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    $paymentMethod = sanitize_input($_POST['payment_method'] ?? 'ConnectIPS / Bank Transfer');
    $paidTo = sanitize_input($_POST['paid_to'] ?? '');
    $date = date('Y-m-d');

    if (!empty($title) && !empty($paidTo) && $amount > 0) {
        try {
            $pdo->beginTransaction();

            $voucherNo = 'EXP-2083-' . rand(1000, 9999);

            // Insert into school_expenses
            $stmt = $pdo->prepare("
                INSERT INTO school_expenses (school_id, voucher_no, category, title, amount, payment_method, expense_date, paid_to, approved_by, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Chief Accountant', 'Pending')
            ");
            $stmt->execute([$schoolId, $voucherNo, $category, $title, $amount, $paymentMethod, $date, $paidTo]);

            // Insert into accounting_vouchers (Payment)
            $vchNo = 'VCH-2083-' . rand(1000, 9999);
            $creditAcc = (strpos($paymentMethod, 'Cash') !== false) ? 'Cash Counter Safe' : 'Nabil Bank Operating A/C';
            $vchStmt = $pdo->prepare("
                INSERT INTO accounting_vouchers (school_id, voucher_no, voucher_type, voucher_date, debit_account, credit_account, amount, narration, prepared_by, approved_by, status)
                VALUES (?, ?, 'Payment', ?, ?, ?, ?, ?, ?, NULL, 'Pending')
            ");
            $narration = "Operating expense for {$title} paid to {$paidTo} ({$voucherNo})";
            $vchStmt->execute([$schoolId, $vchNo, $date, $category . ' Expense', $creditAcc, $amount, $narration, $_SESSION['staff_name'] ?? 'Chief Accountant']);

            // Deduct from bank account if not cash
            if (strpos($paymentMethod, 'Cash') === false) {
                $stmtBank = $pdo->prepare("UPDATE bank_accounts SET current_balance = current_balance - ? WHERE school_id = ? AND bank_name LIKE '%Nabil%' LIMIT 1");
                $stmtBank->execute([$amount, $schoolId]);
            }

            accountant_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Recorded expense voucher of NPR {$amount} ({$voucherNo}) to {$paidTo}", 'Expenses', 'SUCCESS');

            $pdo->commit();

            accountant_flash('success', "Expense voucher #{$voucherNo} of NPR " . number_format($amount, 2) . " successfully recorded.");
        } catch (\Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            accountant_flash('error', 'Database Error: ' . $e->getMessage());
        }
    } else {
        accountant_flash('error', 'Please fill in all required expense fields.');
    }
    accountant_redirect('expenses.php');
}

// Summary Metrics
$totalExpenses = 0.0;
$utilExpenses = 0.0;
$fuelExpenses = 0.0;
$labExpenses = 0.0;

try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM school_expenses WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $totalExpenses = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM school_expenses WHERE school_id = ? AND category LIKE '%Utilities%'");
    $stmt->execute([$schoolId]);
    $utilExpenses = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM school_expenses WHERE school_id = ? AND category LIKE '%Fuel%'");
    $stmt->execute([$schoolId]);
    $fuelExpenses = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM school_expenses WHERE school_id = ? AND (category LIKE '%Lab%' OR category LIKE '%Supplies%')");
    $stmt->execute([$schoolId]);
    $labExpenses = (float)$stmt->fetchColumn();
} catch (\Exception $e) {}

// Expenses List
$expenses = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM school_expenses WHERE school_id = ? ORDER BY id DESC");
    $stmt->execute([$schoolId]);
    $expenses = $stmt->fetchAll();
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">School Operating Expenses</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Fiscal Year 2083/84 Expenditure Ledger (NPR / रू)</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('modal-add-expense').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Record Expense Voucher</span>
          </button>
        </div>
      </div>

      <!-- Expense Summary Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Total Operating Expenses</span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo format_npr($totalExpenses); ?></div>
          <span class="text-[11px] text-slate-500">Excluding Teacher Payroll</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Utilities (NEA / Water)</span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo format_npr($utilExpenses); ?></div>
          <span class="text-[11px] text-emerald-600 font-bold">Electricity & Internet</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Fleet Fuel & Maintenance</span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo format_npr($fuelExpenses); ?></div>
          <span class="text-[11px] text-slate-500">4 School Buses Active</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Lab Supplies & Academics</span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo format_npr($labExpenses); ?></div>
          <span class="text-[11px] text-slate-500">Chemicals, papers & tests</span>
        </div>
      </div>

      <!-- Expense Vouchers Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Operating Expense Vouchers (<?php echo count($expenses); ?> Entries)</h3>
          <span class="text-xs text-slate-400">Fiscal Session 2083/84</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Voucher No.</th>
                <th class="py-3 px-4 font-semibold">Category / Purpose</th>
                <th class="py-3 px-3 font-semibold">Vendor / Payee</th>
                <th class="py-3 px-3 font-semibold">Date</th>
                <th class="py-3 px-3 font-semibold text-right">Amount (NPR)</th>
                <th class="py-3 px-3 font-semibold">Payment Mode</th>
                <th class="py-3 px-3 font-semibold">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
              <?php if (!empty($expenses)): ?>
                <?php foreach ($expenses as $e): ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-bold text-slate-900">
                      <?php echo htmlspecialchars($e['voucher_no']); ?>
                    </td>
                    <td class="py-3 px-4 font-sans font-medium text-slate-900">
                      <div><?php echo htmlspecialchars($e['title']); ?></div>
                      <span class="text-[10px] text-slate-400"><?php echo htmlspecialchars($e['category']); ?></span>
                    </td>
                    <td class="py-3 px-3 font-sans text-slate-600">
                      <?php echo htmlspecialchars($e['paid_to']); ?>
                    </td>
                    <td class="py-3 px-3 font-sans text-slate-500">
                      <?php echo htmlspecialchars($e['expense_date']); ?>
                    </td>
                    <td class="py-3 px-3 font-bold text-slate-900 text-right text-sm">
                      <?php echo format_npr((float)$e['amount']); ?>
                    </td>
                    <td class="py-3 px-3 font-sans">
                      <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px]">
                        <?php echo htmlspecialchars($e['payment_method']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-3 font-sans">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                        <?php echo htmlspecialchars($e['status']); ?>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7" class="py-12 text-center text-slate-400 font-sans">
                    No operating expense vouchers recorded yet.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<!-- Add Expense Modal -->
<div id="modal-add-expense" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <h3 class="font-bold text-slate-900 text-sm">Record Operating Expense Voucher</h3>
      <button onclick="document.getElementById('modal-add-expense').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="expenses.php" class="space-y-3 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="record_expense">

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Expense Category</label>
        <select name="category" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
          <option value="Utilities">Utilities & Electricity (NEA / Water)</option>
          <option value="Internet & IT Cloud">Internet & Cloud (WorldLink / Fiber)</option>
          <option value="Fleet Fuel & Maintenance">Fleet Fuel & Bus Maintenance</option>
          <option value="Laboratories & Chemicals">Laboratories & Practical Consumables</option>
          <option value="Printing & Stationery">Printing, Answer Sheets & Paper</option>
          <option value="Facility Repairs">Campus Maintenance & Facility Repairs</option>
          <option value="Sports & Extracurricular">Sports Meet & Student Activities</option>
        </select>
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Title / Expense Particulars</label>
        <input type="text" name="title" required placeholder="e.g. NEA Transformer Monthly Tariff..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Amount (NPR / रू)</label>
          <input type="number" name="amount" required min="1" step="0.01" placeholder="48500" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-sm text-slate-900 font-bold">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Payment Method</label>
          <select name="payment_method" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
            <option value="ConnectIPS">ConnectIPS</option>
            <option value="Nabil Bank Cheque">Nabil Bank Cheque</option>
            <option value="Cash Counter Drawer">Physical Cash</option>
            <option value="eSewa Corporate">eSewa Corporate</option>
          </select>
        </div>
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Vendor / Payee Entity</label>
        <input type="text" name="paid_to" required placeholder="e.g. Nepal Electricity Authority, Maharajgunj" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
      </div>

      <div class="pt-2 flex justify-end gap-2">
        <button type="button" onclick="document.getElementById('modal-add-expense').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold">
          Record Voucher
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
