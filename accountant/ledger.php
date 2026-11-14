<?php
// accountant/ledger.php - General Ledger Account Statements
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'ledger';
$pageTitle = 'General Ledger';
$breadcrumb = 'Accounting';

$selectedAccount = trim($_GET['account'] ?? 'Nabil Bank Operating A/C');

// Available GL Accounts
$glAccounts = [
    'Nabil Bank Operating A/C' => ['type' => 'Asset', 'normal' => 'Dr'],
    'Cash Counter Safe' => ['type' => 'Asset', 'normal' => 'Dr'],
    'Student Tuition Fee Revenue' => ['type' => 'Revenue', 'normal' => 'Cr'],
    'Utilities & Electricity Expense' => ['type' => 'Expense', 'normal' => 'Dr'],
    'Fleet Fuel & Maintenance' => ['type' => 'Expense', 'normal' => 'Dr'],
    'Laboratories & Chemicals' => ['type' => 'Expense', 'normal' => 'Dr'],
    'Staff Salary & Payroll Expenditure' => ['type' => 'Expense', 'normal' => 'Dr']
];

// Query Vouchers for this account
$vouchers = [];
$totalDr = 0.0;
$totalCr = 0.0;

try {
    $stmt = $pdo->prepare("
        SELECT * FROM accounting_vouchers 
        WHERE school_id = ? AND (debit_account LIKE ? OR credit_account LIKE ?)
        ORDER BY id ASC
    ");
    $like = "%$selectedAccount%";
    $stmt->execute([$schoolId, $like, $like]);
    $vouchers = $stmt->fetchAll();

    foreach ($vouchers as $v) {
        if (strpos($v['debit_account'], $selectedAccount) !== false) {
            $totalDr += (float)$v['amount'];
        }
        if (strpos($v['credit_account'], $selectedAccount) !== false) {
            $totalCr += (float)$v['amount'];
        }
    }
} catch (\Exception $e) {}

$netBalance = abs($totalDr - $totalCr);
$balanceSide = ($totalDr >= $totalCr) ? 'Dr' : 'Cr';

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">General Ledger Statement</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Individual Account Ledger & Running Balances</p>
        </div>
        <div class="flex items-center gap-2 no-print">
          <form method="GET" action="ledger.php" class="flex items-center gap-2">
            <select name="account" onchange="this.form.submit()" class="px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none focus:border-emerald-500 shadow-2xs">
              <?php foreach ($glAccounts as $accName => $info): ?>
                <option value="<?php echo htmlspecialchars($accName); ?>" <?php echo ($selectedAccount === $accName) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($accName); ?> (<?php echo $info['type']; ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </form>
          <button onclick="window.print()" class="px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
            <span>Print Ledger</span>
          </button>
        </div>
      </div>

      <!-- Account Summary Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Selected Ledger Account</span>
          <div class="text-lg font-black text-slate-900 mt-2 truncate"><?php echo htmlspecialchars($selectedAccount); ?></div>
          <span class="text-[11px] text-emerald-700 font-bold"><?php echo $glAccounts[$selectedAccount]['type'] ?? 'General'; ?> Account</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Total Debit (Dr)</span>
          <div class="text-2xl font-black text-slate-900 mt-2"><?php echo format_npr($totalDr); ?></div>
          <span class="text-[11px] text-slate-400">Total Inflow / Charge</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Closing Balance (<?php echo $balanceSide; ?>)</span>
          <div class="text-2xl font-black text-emerald-600 mt-2"><?php echo format_npr($netBalance); ?></div>
          <span class="text-[11px] text-emerald-700 font-bold"><?php echo $balanceSide; ?> Balance Reconciled</span>
        </div>
      </div>

      <!-- Ledger Statement Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden printable-area">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Account Ledger: <?php echo htmlspecialchars($selectedAccount); ?></h3>
          <span class="text-xs text-slate-400 font-mono">Fiscal Session 2083-84</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Date</th>
                <th class="py-3 px-3 font-semibold">Voucher #</th>
                <th class="py-3 px-3 font-semibold">Vch Type</th>
                <th class="py-3 px-4 font-semibold">Contra Account</th>
                <th class="py-3 px-4 font-semibold">Particulars / Narration</th>
                <th class="py-3 px-3 font-semibold text-right">Debit (Dr)</th>
                <th class="py-3 px-3 font-semibold text-right">Credit (Cr)</th>
                <th class="py-3 px-3 font-semibold text-right">Running Balance</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
              <?php if (!empty($vouchers)): 
                $running = 0.0;
                foreach ($vouchers as $v):
                  $isDebit = (strpos($v['debit_account'], $selectedAccount) !== false);
                  $drAmt = $isDebit ? (float)$v['amount'] : 0.0;
                  $crAmt = !$isDebit ? (float)$v['amount'] : 0.0;
                  $contraAcc = $isDebit ? $v['credit_account'] : $v['debit_account'];

                  $running += ($drAmt - $crAmt);
              ?>
                <tr class="hover:bg-slate-50 transition-colors">
                  <td class="py-3 px-4 text-slate-500">
                    <?php echo htmlspecialchars($v['voucher_date']); ?>
                  </td>
                  <td class="py-3 px-3 font-bold text-slate-900">
                    <?php echo htmlspecialchars($v['voucher_no']); ?>
                  </td>
                  <td class="py-3 px-3 font-sans">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">
                      <?php echo htmlspecialchars($v['voucher_type']); ?>
                    </span>
                  </td>
                  <td class="py-3 px-4 font-sans font-medium text-slate-800">
                    <?php echo htmlspecialchars($contraAcc); ?>
                  </td>
                  <td class="py-3 px-4 font-sans text-slate-600 text-[11px]">
                    <?php echo htmlspecialchars($v['narration']); ?>
                  </td>
                  <td class="py-3 px-3 font-bold text-slate-900 text-right">
                    <?php echo ($drAmt > 0) ? format_npr($drAmt) : '--'; ?>
                  </td>
                  <td class="py-3 px-3 font-bold text-slate-900 text-right">
                    <?php echo ($crAmt > 0) ? format_npr($crAmt) : '--'; ?>
                  </td>
                  <td class="py-3 px-3 font-bold text-emerald-600 text-right">
                    <?php echo format_npr(abs($running)) . ' ' . (($running >= 0) ? 'Dr' : 'Cr'); ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="8" class="py-12 text-center text-slate-400 font-sans">
                    No ledger entries recorded for this account.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
            <tfoot class="bg-slate-50 border-t border-slate-200 font-bold">
              <tr>
                <td colspan="5" class="py-3 px-4 text-right font-sans text-slate-700">Account Totals:</td>
                <td class="py-3 px-3 text-right font-mono text-slate-900"><?php echo format_npr($totalDr); ?></td>
                <td class="py-3 px-3 text-right font-mono text-slate-900"><?php echo format_npr($totalCr); ?></td>
                <td class="py-3 px-3 text-right font-mono text-emerald-700"><?php echo format_npr($netBalance) . ' ' . $balanceSide; ?></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
