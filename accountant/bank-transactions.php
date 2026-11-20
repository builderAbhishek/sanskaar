<?php
// accountant/bank-transactions.php - Bank Accounts & Transactions Register
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'bank-transactions';
$pageTitle = 'Bank Transactions';
$breadcrumb = 'Banking';

// Handle POST: Record Bank Transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'record_bank_txn') {
    enforce_financial_write('Record Bank Transaction');

    if (!verify_csrf()) {
        accountant_flash('error', 'Security token expired.');
        accountant_redirect('bank-transactions.php');
    }

    $bankAccountId = (int)($_POST['bank_account_id'] ?? 1);
    $txnType = sanitize_input($_POST['transaction_type'] ?? 'Deposit');
    $amount = (float)($_POST['amount'] ?? 0);
    $referenceNo = sanitize_input($_POST['reference_no'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $txnDate = sanitize_input($_POST['transaction_date'] ?? date('Y-m-d'));

    if ($bankAccountId > 0 && $amount > 0 && !empty($description)) {
        try {
            $pdo->beginTransaction();

            if (empty($referenceNo)) {
                $referenceNo = 'BNK/' . date('Ymd') . '/' . rand(1000, 9999);
            }

            // Insert into bank_transactions
            $stmt = $pdo->prepare("
                INSERT INTO bank_transactions (school_id, bank_account_id, transaction_type, amount, reference_no, description, transaction_date, reconciled)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1)
            ");
            $stmt->execute([$schoolId, $bankAccountId, $txnType, $amount, $referenceNo, $description, $txnDate]);

            // Update bank balance
            if ($txnType === 'Deposit') {
                $upStmt = $pdo->prepare("UPDATE bank_accounts SET current_balance = current_balance + ? WHERE id = ? AND school_id = ?");
                $upStmt->execute([$amount, $bankAccountId, $schoolId]);
            } else {
                $upStmt = $pdo->prepare("UPDATE bank_accounts SET current_balance = current_balance - ? WHERE id = ? AND school_id = ?");
                $upStmt->execute([$amount, $bankAccountId, $schoolId]);
            }

            accountant_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Recorded {$txnType} of NPR {$amount} in bank A/C #{$bankAccountId} ({$referenceNo})", 'Banking', 'SUCCESS');

            $pdo->commit();

            accountant_flash('success', "Bank transaction {$referenceNo} successfully posted.");
        } catch (\Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            accountant_flash('error', 'Database Error: ' . $e->getMessage());
        }
    } else {
        accountant_flash('error', 'Please provide valid bank transaction details.');
    }
    accountant_redirect('bank-transactions.php');
}

// Fetch Bank Accounts
$bankAccounts = [];
$totalBankBalance = 0.0;
try {
    $stmt = $pdo->prepare("SELECT * FROM bank_accounts WHERE school_id = ? ORDER BY id ASC");
    $stmt->execute([$schoolId]);
    $bankAccounts = $stmt->fetchAll();
    foreach ($bankAccounts as $b) {
        $totalBankBalance += (float)$b['current_balance'];
    }
} catch (\Exception $e) {}

$accountFilter = (int)($_GET['account_id'] ?? 0);
$typeFilter = trim($_GET['type'] ?? '');

$sql = "
    SELECT bt.*, ba.bank_name, ba.account_number
    FROM bank_transactions bt
    JOIN bank_accounts ba ON ba.id = bt.bank_account_id
    WHERE bt.school_id = ?
";
$params = [$schoolId];

if ($accountFilter > 0) {
    $sql .= " AND bt.bank_account_id = ?";
    $params[] = $accountFilter;
}

if (!empty($typeFilter)) {
    $sql .= " AND bt.transaction_type = ?";
    $params[] = $typeFilter;
}

$sql .= " ORDER BY bt.id DESC";

$transactions = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll();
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Institutional Bank Transactions</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Banking Ledger, Deposits & Clearing</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('modal-add-bank-txn').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Record Bank Entry</span>
          </button>
        </div>
      </div>

      <!-- Bank Accounts Cards Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <?php foreach ($bankAccounts as $ba): ?>
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 font-black flex items-center justify-center text-xs">
                  <i data-lucide="landmark" class="w-5 h-5"></i>
                </div>
                <div>
                  <h4 class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($ba['bank_name']); ?></h4>
                  <p class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($ba['account_number']); ?></p>
                </div>
              </div>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">
                <?php echo htmlspecialchars($ba['account_type']); ?>
              </span>
            </div>
            <div class="mt-4 flex items-baseline justify-between">
              <span class="text-2xl font-black text-slate-900"><?php echo format_npr((float)$ba['current_balance']); ?></span>
              <span class="text-[11px] text-slate-500"><?php echo htmlspecialchars($ba['branch']); ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Transactions Filter & Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
          <h3 class="font-bold text-slate-900 text-sm">Bank Ledger Statement (<?php echo count($transactions); ?> Records)</h3>
          
          <form method="GET" action="bank-transactions.php" class="flex items-center gap-2">
            <select name="account_id" onchange="this.form.submit()" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700">
              <option value="0">All Bank Accounts</option>
              <?php foreach ($bankAccounts as $ba): ?>
                <option value="<?php echo $ba['id']; ?>" <?php echo ($accountFilter === (int)$ba['id']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($ba['bank_name']); ?>
                </option>
              <?php endforeach; ?>
            </select>

            <select name="type" onchange="this.form.submit()" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700">
              <option value="">All Types</option>
              <option value="Deposit" <?php echo ($typeFilter === 'Deposit') ? 'selected' : ''; ?>>Deposit (Cr.)</option>
              <option value="Withdrawal" <?php echo ($typeFilter === 'Withdrawal') ? 'selected' : ''; ?>>Withdrawal (Dr.)</option>
            </select>
          </form>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Date</th>
                <th class="py-3 px-3 font-semibold">Bank Account</th>
                <th class="py-3 px-3 font-semibold">Type</th>
                <th class="py-3 px-4 font-semibold">Reference #</th>
                <th class="py-3 px-4 font-semibold">Particulars / Description</th>
                <th class="py-3 px-3 font-semibold text-right">Amount (NPR)</th>
                <th class="py-3 px-3 font-semibold">Reconciled</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
              <?php if (!empty($transactions)): ?>
                <?php foreach ($transactions as $txn): 
                  $isDep = ($txn['transaction_type'] === 'Deposit');
                ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 text-slate-500">
                      <?php echo htmlspecialchars($txn['transaction_date']); ?>
                    </td>
                    <td class="py-3 px-3 font-sans font-bold text-slate-900">
                      <?php echo htmlspecialchars($txn['bank_name']); ?>
                    </td>
                    <td class="py-3 px-3 font-sans">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $isDep ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'; ?>">
                        <?php echo htmlspecialchars($txn['transaction_type']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 font-bold text-slate-800">
                      <?php echo htmlspecialchars($txn['reference_no'] ?? '--'); ?>
                    </td>
                    <td class="py-3 px-4 font-sans text-slate-600 text-[11px]">
                      <?php echo htmlspecialchars($txn['description']); ?>
                    </td>
                    <td class="py-3 px-3 font-bold text-right text-sm <?php echo $isDep ? 'text-emerald-600' : 'text-slate-900'; ?>">
                      <?php echo ($isDep ? '+' : '-') . ' ' . format_npr((float)$txn['amount']); ?>
                    </td>
                    <td class="py-3 px-3 font-sans">
                      <span class="inline-flex items-center gap-1 text-emerald-600 font-bold text-[10px]">
                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                        <span>Cleared</span>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7" class="py-12 text-center text-slate-400 font-sans">
                    No bank transactions found.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<!-- Add Bank Txn Modal -->
<div id="modal-add-bank-txn" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <h3 class="font-bold text-slate-900 text-sm">Post Bank Transaction</h3>
      <button onclick="document.getElementById('modal-add-bank-txn').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="bank-transactions.php" class="space-y-3 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="record_bank_txn">

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Select Bank Account</label>
        <select name="bank_account_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
          <?php foreach ($bankAccounts as $ba): ?>
            <option value="<?php echo $ba['id']; ?>">
              <?php echo htmlspecialchars($ba['bank_name']); ?> (<?php echo htmlspecialchars($ba['account_number']); ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Transaction Type</label>
          <select name="transaction_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
            <option value="Deposit">Deposit (Inflow)</option>
            <option value="Withdrawal">Withdrawal (Outflow)</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Date</label>
          <input type="date" name="transaction_date" value="<?php echo date('Y-m-d'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold">
        </div>
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Amount (NPR / रू)</label>
        <input type="number" name="amount" required min="1" step="0.01" placeholder="50000" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-sm text-slate-900 font-bold">
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Reference / Slip Number</label>
        <input type="text" name="reference_no" placeholder="e.g. NABIL/DEP/2083/0912" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono">
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Description / Particulars</label>
        <textarea name="description" required rows="2" placeholder="e.g. Counter cash batch deposit at Maharajgunj branch..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
      </div>

      <div class="pt-2 flex justify-end gap-2">
        <button type="button" onclick="document.getElementById('modal-add-bank-txn').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold">
          Post Entry
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
