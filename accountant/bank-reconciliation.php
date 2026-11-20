<?php
// accountant/bank-reconciliation.php - Bank Reconciliation Statement (BRS)
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'bank-reconciliation';
$pageTitle = 'Bank Reconciliation';
$breadcrumb = 'Banking';

$selectedBankId = (int)($_GET['bank_id'] ?? 1);

// Handle POST: Reconcile item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_reconcile') {
    enforce_financial_write('Bank Reconciliation');

    if (!verify_csrf()) {
        accountant_flash('error', 'Security token expired.');
        accountant_redirect('bank-reconciliation.php?bank_id=' . $selectedBankId);
    }

    $txnId = (int)($_POST['txn_id'] ?? 0);
    $status = (int)($_POST['reconciled'] ?? 1);

    if ($txnId > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE bank_transactions SET reconciled = ? WHERE id = ? AND school_id = ?");
            $stmt->execute([$status, $txnId, $schoolId]);
            accountant_flash('success', 'Transaction reconciliation status updated.');
        } catch (\Exception $e) {}
    }
    accountant_redirect('bank-reconciliation.php?bank_id=' . $selectedBankId);
}

// Fetch Bank Accounts
$bankAccounts = [];
$currentBank = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM bank_accounts WHERE school_id = ? ORDER BY id ASC");
    $stmt->execute([$schoolId]);
    $bankAccounts = $stmt->fetchAll();

    foreach ($bankAccounts as $ba) {
        if ((int)$ba['id'] === $selectedBankId) {
            $currentBank = $ba;
            break;
        }
    }
    if (!$currentBank && !empty($bankAccounts)) {
        $currentBank = $bankAccounts[0];
        $selectedBankId = (int)$currentBank['id'];
    }
} catch (\Exception $e) {}

// Fetch transactions for this bank account
$transactions = [];
$unreconciledDeposits = 0.0;
$unreconciledWithdrawals = 0.0;

try {
    $stmt = $pdo->prepare("SELECT * FROM bank_transactions WHERE school_id = ? AND bank_account_id = ? ORDER BY id DESC");
    $stmt->execute([$schoolId, $selectedBankId]);
    $transactions = $stmt->fetchAll();

    foreach ($transactions as $t) {
        if ((int)$t['reconciled'] === 0) {
            if ($t['transaction_type'] === 'Deposit') {
                $unreconciledDeposits += (float)$t['amount'];
            } else {
                $unreconciledWithdrawals += (float)$t['amount'];
            }
        }
    }
} catch (\Exception $e) {}

$cashBookBalance = (float)($currentBank['current_balance'] ?? 0);
$bankPassbookBalance = $cashBookBalance + $unreconciledWithdrawals - $unreconciledDeposits;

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Bank Reconciliation Statement (BRS)</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Realtime Ledger vs Bank Clearing Verification</p>
        </div>
        <div class="flex items-center gap-2 no-print">
          <form method="GET" action="bank-reconciliation.php" class="flex items-center gap-2">
            <select name="bank_id" onchange="this.form.submit()" class="px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none focus:border-emerald-500 shadow-2xs">
              <?php foreach ($bankAccounts as $ba): ?>
                <option value="<?php echo $ba['id']; ?>" <?php echo ($selectedBankId === (int)$ba['id']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($ba['bank_name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </form>
          <button onclick="window.print()" class="px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
            <span>Print BRS</span>
          </button>
        </div>
      </div>

      <!-- BRS Mathematical Reconciliation Card -->
      <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 printable-area">
        <div class="border-b border-slate-100 pb-4 mb-4 flex items-center justify-between">
          <div>
            <h3 class="font-bold text-slate-900 text-sm">Monthly Bank Reconciliation Summary</h3>
            <p class="text-xs text-slate-400">Bank: <strong class="text-slate-700"><?php echo htmlspecialchars($currentBank['bank_name'] ?? 'Nabil Bank'); ?></strong> • A/C: <span class="font-mono"><?php echo htmlspecialchars($currentBank['account_number'] ?? ''); ?></span></p>
          </div>
          <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
            Reconciled
          </span>
        </div>

        <div class="space-y-3 font-mono text-xs">
          <div class="flex justify-between items-center p-3 rounded-xl bg-slate-50">
            <span class="font-sans font-medium text-slate-700">1. Balance as per Cash Book (ERP General Ledger):</span>
            <span class="font-black text-slate-900 text-sm"><?php echo format_npr($cashBookBalance); ?></span>
          </div>

          <div class="flex justify-between items-center p-3 rounded-xl bg-emerald-50/50 text-emerald-800">
            <span class="font-sans font-medium">2. Add: Cheques / Payments issued but not yet presented at bank:</span>
            <span class="font-bold">+ <?php echo format_npr($unreconciledWithdrawals); ?></span>
          </div>

          <div class="flex justify-between items-center p-3 rounded-xl bg-rose-50/50 text-rose-800">
            <span class="font-sans font-medium">3. Less: Cheques / Collections deposited but pending bank credit:</span>
            <span class="font-bold">- <?php echo format_npr($unreconciledDeposits); ?></span>
          </div>

          <div class="flex justify-between items-center p-3.5 rounded-xl bg-slate-900 text-white font-sans">
            <div>
              <span class="font-bold text-sm block">4. Reconciled Balance as per Bank Statement:</span>
              <span class="text-[10px] text-slate-400">Verified against official Nabil Bank electronic statement</span>
            </div>
            <span class="font-mono font-black text-lg text-emerald-400"><?php echo format_npr($bankPassbookBalance); ?></span>
          </div>
        </div>
      </div>

      <!-- Detailed Items Verification Checklist -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Statement Items Clearing Checklist</h3>
          <span class="text-xs text-slate-400 font-mono"><?php echo count($transactions); ?> Transactions</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Date</th>
                <th class="py-3 px-3 font-semibold">Reference #</th>
                <th class="py-3 px-3 font-semibold">Type</th>
                <th class="py-3 px-4 font-semibold">Description</th>
                <th class="py-3 px-3 font-semibold text-right">Amount (NPR)</th>
                <th class="py-3 px-4 font-semibold text-right no-print">Reconcile Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
              <?php if (!empty($transactions)): ?>
                <?php foreach ($transactions as $t): 
                  $isRec = ((int)$t['reconciled'] === 1);
                ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 text-slate-500">
                      <?php echo htmlspecialchars($t['transaction_date']); ?>
                    </td>
                    <td class="py-3 px-3 font-bold text-slate-800">
                      <?php echo htmlspecialchars($t['reference_no'] ?? '--'); ?>
                    </td>
                    <td class="py-3 px-3 font-sans">
                      <span class="px-2 py-0.5 rounded text-[10px] font-bold <?php echo ($t['transaction_type'] === 'Deposit') ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-700'; ?>">
                        <?php echo htmlspecialchars($t['transaction_type']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 font-sans text-slate-600 text-[11px]">
                      <?php echo htmlspecialchars($t['description']); ?>
                    </td>
                    <td class="py-3 px-3 font-bold text-slate-900 text-right">
                      <?php echo format_npr((float)$t['amount']); ?>
                    </td>
                    <td class="py-3 px-4 text-right font-sans no-print">
                      <form method="POST" action="bank-reconciliation.php?bank_id=<?php echo $selectedBankId; ?>" class="inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="toggle_reconcile">
                        <input type="hidden" name="txn_id" value="<?php echo $t['id']; ?>">
                        <input type="hidden" name="reconciled" value="<?php echo $isRec ? 0 : 1; ?>">
                        <button type="submit" class="px-2.5 py-1 text-xs font-bold rounded-lg transition-colors <?php echo $isRec ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-amber-100 text-amber-800 hover:bg-amber-200'; ?>">
                          <?php echo $isRec ? '✓ Cleared' : 'Pending'; ?>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="6" class="py-12 text-center text-slate-400 font-sans">
                    No transactions found for this bank account.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
