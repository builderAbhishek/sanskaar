<?php
// accountant/vouchers.php - Voucher Registry (Payment, Receipt, Journal, Contra)
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'vouchers';
$pageTitle = 'Voucher Registry';
$breadcrumb = 'Accounting';

// Handle POST: Create Voucher
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_voucher') {
    enforce_financial_write('Create Voucher');

    if (!verify_csrf()) {
        accountant_flash('error', 'Security token expired.');
        accountant_redirect('vouchers.php');
    }

    $vchType = sanitize_input($_POST['voucher_type'] ?? 'Payment');
    $vchDate = sanitize_input($_POST['voucher_date'] ?? date('Y-m-d'));
    $debitAcc = sanitize_input($_POST['debit_account'] ?? '');
    $creditAcc = sanitize_input($_POST['credit_account'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    $narration = sanitize_input($_POST['narration'] ?? '');

    if (!empty($debitAcc) && !empty($creditAcc) && $amount > 0 && !empty($narration)) {
        try {
            $prefix = ($vchType === 'Payment') ? 'PV' : (($vchType === 'Receipt') ? 'RV' : (($vchType === 'Contra') ? 'CV' : 'JV'));
            $voucherNo = $prefix . '-2083-' . rand(1000, 9999);

            $stmt = $pdo->prepare("
                INSERT INTO accounting_vouchers (school_id, voucher_no, voucher_type, voucher_date, debit_account, credit_account, amount, narration, prepared_by, approved_by, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, 'Pending')
            ");
            $stmt->execute([$schoolId, $voucherNo, $vchType, $vchDate, $debitAcc, $creditAcc, $amount, $narration, $_SESSION['staff_name'] ?? 'Chief Accountant']);

            accountant_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Drafted {$vchType} Voucher {$voucherNo} for NPR {$amount} (Pending Principal Approval)", 'Accounting', 'SUCCESS');
            accountant_flash('success', "Voucher #{$voucherNo} successfully created and submitted for Principal authorization.");
        } catch (\Exception $e) {
            accountant_flash('error', 'Database Error: ' . $e->getMessage());
        }
    } else {
        accountant_flash('error', 'Please fill in all voucher details with a positive amount.');
    }
    accountant_redirect('vouchers.php');
}

$typeFilter = trim($_GET['type'] ?? '');
$search = trim($_GET['search'] ?? '');

// Summary counts
$totalVouchers = 0;
$paymentVouchersTotal = 0.0;
$receiptVouchersTotal = 0.0;
$contraVouchersTotal = 0.0;

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM accounting_vouchers WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $totalVouchers = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM accounting_vouchers WHERE school_id = ? AND voucher_type = 'Payment'");
    $stmt->execute([$schoolId]);
    $paymentVouchersTotal = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM accounting_vouchers WHERE school_id = ? AND voucher_type = 'Receipt'");
    $stmt->execute([$schoolId]);
    $receiptVouchersTotal = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM accounting_vouchers WHERE school_id = ? AND voucher_type = 'Contra'");
    $stmt->execute([$schoolId]);
    $contraVouchersTotal = (float)$stmt->fetchColumn();
} catch (\Exception $e) {}

// Query Vouchers
$sql = "SELECT * FROM accounting_vouchers WHERE school_id = ?";
$params = [$schoolId];

if (!empty($typeFilter)) {
    $sql .= " AND voucher_type = ?";
    $params[] = $typeFilter;
}

if (!empty($search)) {
    $sql .= " AND (voucher_no LIKE ? OR debit_account LIKE ? OR credit_account LIKE ? OR narration LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Accounting Voucher Registry</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Payment, Receipt, Journal & Contra Vouchers</p>
        </div>
        <div class="flex items-center gap-2">
          <?php if (accountant_can_write()): ?>
          <button onclick="document.getElementById('modal-create-voucher').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Create New Voucher</span>
          </button>
          <?php else: ?>
          <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 text-xs font-semibold">
            <i data-lucide="shield" class="w-4 h-4"></i>
            <span>Read-Only Financial Oversight</span>
          </span>
          <?php endif; ?>
        </div>
      </div>

      <!-- Voucher Type Summary Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Total Vouchers Registered</span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo $totalVouchers; ?></div>
          <span class="text-[11px] text-slate-500">All Four Standard Classes</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Payment Vouchers (PV)</span>
          <div class="text-2xl font-black text-purple-600 mt-1"><?php echo format_npr($paymentVouchersTotal); ?></div>
          <span class="text-[11px] text-slate-500">Bank & Cash Outflows</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Receipt Vouchers (RV)</span>
          <div class="text-2xl font-black text-emerald-600 mt-1"><?php echo format_npr($receiptVouchersTotal); ?></div>
          <span class="text-[11px] text-emerald-700 font-bold">Total Inflows Verified</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Contra Vouchers (CV)</span>
          <div class="text-2xl font-black text-blue-600 mt-1"><?php echo format_npr($contraVouchersTotal); ?></div>
          <span class="text-[11px] text-slate-500">Cash-Bank Inter Transfers</span>
        </div>
      </div>

      <!-- Search & Filters -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
        <form method="GET" action="vouchers.php" class="flex flex-col sm:flex-row gap-3">
          <div class="flex-1 relative">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
            <input 
              type="text" 
              name="search" 
              value="<?php echo htmlspecialchars($search); ?>" 
              placeholder="Search by Voucher #, Account Name, Narration..." 
              class="w-full pl-10 pr-4 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-emerald-500"
            >
          </div>

          <div class="w-full sm:w-44">
            <select name="type" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700 focus:outline-none focus:border-emerald-500">
              <option value="">All Voucher Types</option>
              <option value="Payment" <?php echo ($typeFilter === 'Payment') ? 'selected' : ''; ?>>Payment Voucher</option>
              <option value="Receipt" <?php echo ($typeFilter === 'Receipt') ? 'selected' : ''; ?>>Receipt Voucher</option>
              <option value="Contra" <?php echo ($typeFilter === 'Contra') ? 'selected' : ''; ?>>Contra Voucher</option>
              <option value="Journal" <?php echo ($typeFilter === 'Journal') ? 'selected' : ''; ?>>Journal Voucher</option>
            </select>
          </div>

          <button type="submit" class="px-4 py-2 bg-slate-900 text-white rounded-xl text-xs font-bold hover:bg-slate-800 transition-colors">
            Filter
          </button>
          <?php if (!empty($search) || !empty($typeFilter)): ?>
            <a href="vouchers.php" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold flex items-center justify-center">
              Clear
            </a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Vouchers Registry Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Voucher Registry (<?php echo count($vouchers); ?> Vouchers)</h3>
          <span class="text-xs text-slate-400 font-mono">Session 2083-84 BS</span>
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
                    <td class="py-3 px-4 font-sans font-bold text-slate-900">
                      <?php echo htmlspecialchars($v['debit_account']); ?>
                    </td>
                    <td class="py-3 px-4 font-sans font-medium text-slate-700">
                      <?php echo htmlspecialchars($v['credit_account']); ?>
                    </td>
                    <td class="py-3 px-3 font-bold text-slate-900 text-right text-sm">
                      <?php echo format_npr((float)$v['amount']); ?>
                    </td>
                    <td class="py-3 px-4 font-sans text-slate-600 text-[11px]">
                      <?php echo htmlspecialchars($v['narration']); ?>
                    </td>
                    <td class="py-3 px-3 font-sans">
                      <?php 
                        $st = $v['status'] ?? 'Pending';
                        $sb = ($st === 'Approved') ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : (($st === 'Rejected') ? 'bg-rose-100 text-rose-800 border-rose-200' : 'bg-amber-100 text-amber-800 border-amber-200');
                      ?>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border <?php echo $sb; ?>">
                        <?php echo htmlspecialchars($st); ?>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="8" class="py-12 text-center text-slate-400 font-sans">
                    No vouchers found matching your filter criteria.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<!-- Create Voucher Modal -->
<div id="modal-create-voucher" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <h3 class="font-bold text-slate-900 text-sm">Create New Accounting Voucher</h3>
      <button onclick="document.getElementById('modal-create-voucher').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="vouchers.php" class="space-y-3 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="create_voucher">

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Voucher Type</label>
          <select name="voucher_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
            <option value="Payment">Payment Voucher (PV)</option>
            <option value="Receipt">Receipt Voucher (RV)</option>
            <option value="Contra">Contra Voucher (CV)</option>
            <option value="Journal">Journal Voucher (JV)</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Date</label>
          <input type="date" name="voucher_date" value="<?php echo date('Y-m-d'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold">
        </div>
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Debit Account (Dr.)</label>
        <input type="text" name="debit_account" required placeholder="e.g. Science Lab Consumables" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Credit Account (Cr.)</label>
        <input type="text" name="credit_account" required placeholder="e.g. Nabil Bank Operating A/C" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Amount (NPR / रू)</label>
        <input type="number" name="amount" required min="1" step="0.01" placeholder="25000" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-sm text-slate-900 font-bold">
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Particulars / Narration</label>
        <textarea name="narration" required rows="2" placeholder="Being payment released for laboratory supplies..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
      </div>

      <div class="pt-2 flex justify-end gap-2">
        <button type="button" onclick="document.getElementById('modal-create-voucher').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold">
          Register Voucher
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
