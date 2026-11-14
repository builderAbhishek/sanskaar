<?php
// accountant/accounting.php - Institutional Cash Book & Accounts
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'accounting';
$pageTitle = 'Cash Book & Accounts';
$breadcrumb = 'Accounting';

$typeFilter = trim($_GET['type'] ?? '');

// Bank Accounts Balances
$bankAccounts = [];
$totalLiquidity = 0.0;
try {
    $stmt = $pdo->prepare("SELECT * FROM bank_accounts WHERE school_id = ? ORDER BY id ASC");
    $stmt->execute([$schoolId]);
    $bankAccounts = $stmt->fetchAll();
    foreach ($bankAccounts as $acc) {
        $totalLiquidity += (float)$acc['current_balance'];
    }
} catch (\Exception $e) {}

// Cash Book Journal Vouchers
$sql = "SELECT * FROM accounting_vouchers WHERE school_id = ?";
$params = [$schoolId];
if (!empty($typeFilter)) {
    $sql .= " AND voucher_type = ?";
    $params[] = $typeFilter;
}
$sql .= " ORDER BY id DESC";

$vouchers = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $vouchers = $stmt->fetchAll();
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Institutional Cash Book & Accounts</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Daily Cash Flow, Bank Reconciliation & Ledger (NPR / रू)</p>
        </div>
        <div class="flex items-center gap-2">
          <a href="vouchers.php" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Create Voucher</span>
          </a>
          <a href="bank-reconciliation.php" class="px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="refresh-cw" class="w-4 h-4 text-slate-400"></i>
            <span>Bank Reconciliation</span>
          </a>
        </div>
      </div>

      <!-- Bank Balances Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <?php if (!empty($bankAccounts)): ?>
          <?php foreach ($bankAccounts as $acc): ?>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                  <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 font-black flex items-center justify-center text-xs">
                    <i data-lucide="landmark" class="w-5 h-5"></i>
                  </div>
                  <div>
                    <h4 class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($acc['bank_name']); ?></h4>
                    <p class="text-[10px] text-slate-400 font-mono">A/C: <?php echo htmlspecialchars($acc['account_number']); ?></p>
                  </div>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">
                  <?php echo htmlspecialchars($acc['account_type']); ?>
                </span>
              </div>
              <div class="mt-4 flex items-baseline justify-between">
                <span class="text-2xl font-black text-slate-900"><?php echo format_npr((float)$acc['current_balance']); ?></span>
                <span class="text-[11px] text-slate-500 font-medium">Reconciled</span>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <!-- Cash Counter Drawer -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
              <div class="w-9 h-9 rounded-xl bg-orange-50 text-[#E8752F] font-black flex items-center justify-center text-xs">
                <i data-lucide="wallet" class="w-5 h-5"></i>
              </div>
              <div>
                <h4 class="font-bold text-slate-900 text-sm">Cash Counter Safe</h4>
                <p class="text-[10px] text-slate-400">Front Desk Cashier Drawer</p>
              </div>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-50 text-[#E8752F]">Physical Safe</span>
          </div>
          <div class="mt-4 flex items-baseline justify-between">
            <span class="text-2xl font-black text-slate-900">रू 1,25,400</span>
            <span class="text-[11px] text-slate-500">Verified Today</span>
          </div>
        </div>
      </div>

      <!-- Cash Book Journal Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
          <div>
            <h3 class="font-bold text-slate-900 text-sm">Double Entry Cash Book Journal</h3>
            <p class="text-xs text-slate-400">Session 2083-84 General Ledger Transactions</p>
          </div>
          <div class="flex items-center gap-2">
            <a href="accounting.php" class="px-2.5 py-1 text-xs rounded-lg font-bold <?php echo empty($typeFilter) ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600'; ?>">All</a>
            <a href="accounting.php?type=Receipt" class="px-2.5 py-1 text-xs rounded-lg font-bold <?php echo ($typeFilter === 'Receipt') ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600'; ?>">Receipts</a>
            <a href="accounting.php?type=Payment" class="px-2.5 py-1 text-xs rounded-lg font-bold <?php echo ($typeFilter === 'Payment') ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600'; ?>">Payments</a>
            <a href="accounting.php?type=Contra" class="px-2.5 py-1 text-xs rounded-lg font-bold <?php echo ($typeFilter === 'Contra') ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600'; ?>">Contra</a>
            <a href="accounting.php?type=Journal" class="px-2.5 py-1 text-xs rounded-lg font-bold <?php echo ($typeFilter === 'Journal') ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600'; ?>">Journal</a>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Voucher #</th>
                <th class="py-3 px-3 font-semibold">Date</th>
                <th class="py-3 px-3 font-semibold">Type</th>
                <th class="py-3 px-4 font-semibold">Debit Account (Dr.)</th>
                <th class="py-3 px-4 font-semibold">Credit Account (Cr.)</th>
                <th class="py-3 px-3 font-semibold text-right">Amount (NPR)</th>
                <th class="py-3 px-4 font-semibold">Narration</th>
                <th class="py-3 px-3 font-semibold">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
              <?php if (!empty($vouchers)): ?>
                <?php foreach ($vouchers as $v): 
                  $typeBadge = ($v['voucher_type'] === 'Receipt') ? 'bg-emerald-50 text-emerald-700' : (($v['voucher_type'] === 'Payment') ? 'bg-purple-50 text-purple-700' : 'bg-blue-50 text-blue-700');
                ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-bold text-slate-900">
                      <?php echo htmlspecialchars($v['voucher_no']); ?>
                    </td>
                    <td class="py-3 px-3 text-slate-500">
                      <?php echo htmlspecialchars($v['voucher_date']); ?>
                    </td>
                    <td class="py-3 px-3 font-sans">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $typeBadge; ?>">
                        <?php echo htmlspecialchars($v['voucher_type']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 font-sans font-medium text-slate-900">
                      <?php echo htmlspecialchars($v['debit_account']); ?>
                    </td>
                    <td class="py-3 px-4 font-sans font-medium text-slate-700">
                      <?php echo htmlspecialchars($v['credit_account']); ?>
                    </td>
                    <td class="py-3 px-3 font-bold text-slate-900 text-right text-sm">
                      <?php echo format_npr((float)$v['amount']); ?>
                    </td>
                    <td class="py-3 px-4 font-sans text-slate-500 text-[11px]">
                      <?php echo htmlspecialchars($v['narration']); ?>
                    </td>
                    <td class="py-3 px-3 font-sans">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                        <?php echo htmlspecialchars($v['status']); ?>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="8" class="py-12 text-center text-slate-400 font-sans">
                    No cash book transactions found.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
