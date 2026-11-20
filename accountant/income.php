<?php
// accountant/income.php - Other Institutional Income & Revenue Heads
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'income';
$pageTitle = 'Institutional Income';
$breadcrumb = 'Accounting';

// Handle POST: Record Other Income
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'record_income') {
    enforce_financial_write('Record Other Income');

    if (!verify_csrf()) {
        accountant_flash('error', 'Security token expired.');
        accountant_redirect('income.php');
    }

    $sourceHead = sanitize_input($_POST['source_head'] ?? 'Prospectus & Form Sales');
    $title = sanitize_input($_POST['title'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    $paymentMode = sanitize_input($_POST['payment_mode'] ?? 'Cash');
    $receivedFrom = sanitize_input($_POST['received_from'] ?? 'Counter Sales');
    $remarks = sanitize_input($_POST['remarks'] ?? '');
    $incomeDate = date('Y-m-d');

    if (!empty($title) && $amount > 0) {
        try {
            $pdo->beginTransaction();

            $receiptNo = 'INC-2083-' . rand(1000, 9999);

            // Insert into school_income
            $stmt = $pdo->prepare("
                INSERT INTO school_income (school_id, receipt_no, source_head, title, amount, payment_mode, income_date, received_from, remarks, recorded_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$schoolId, $receiptNo, $sourceHead, $title, $amount, $paymentMode, $incomeDate, $receivedFrom, $remarks, $_SESSION['staff_name'] ?? 'Chief Accountant']);

            // Double-entry Voucher
            $vchNo = 'VCH-2083-' . rand(1000, 9999);
            $debitAcc = ($paymentMode === 'Cash') ? 'Cash Counter Safe' : 'Nabil Bank Operating A/C';
            $vchStmt = $pdo->prepare("
                INSERT INTO accounting_vouchers (school_id, voucher_no, voucher_type, voucher_date, debit_account, credit_account, amount, narration, prepared_by, approved_by, status)
                VALUES (?, ?, 'Receipt', ?, ?, ?, ?, ?, ?, NULL, 'Pending')
            ");
            $narration = "Other income from {$receivedFrom} for {$title} ({$receiptNo})";
            $vchStmt->execute([$schoolId, $vchNo, $incomeDate, $debitAcc, $sourceHead, $amount, $narration, $_SESSION['staff_name'] ?? 'Chief Accountant']);

            // Update bank balance if not cash
            if ($paymentMode !== 'Cash') {
                $stmtBank = $pdo->prepare("UPDATE bank_accounts SET current_balance = current_balance + ? WHERE school_id = ? AND bank_name LIKE '%Nabil%' LIMIT 1");
                $stmtBank->execute([$amount, $schoolId]);
            }

            accountant_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Recorded other income of NPR {$amount} ({$receiptNo})", 'Income', 'SUCCESS');

            $pdo->commit();

            accountant_flash('success', "Income receipt #{$receiptNo} of NPR " . number_format($amount, 2) . " successfully recorded.");
        } catch (\Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            accountant_flash('error', 'Database Error: ' . $e->getMessage());
        }
    } else {
        accountant_flash('error', 'Please provide a valid title and positive amount.');
    }
    accountant_redirect('income.php');
}

// Fetch total other income
$totalIncome = 0.0;
try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM school_income WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $totalIncome = (float)$stmt->fetchColumn();
} catch (\Exception $e) {}

// Fetch income items
$incomeRecords = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM school_income WHERE school_id = ? ORDER BY id DESC");
    $stmt->execute([$schoolId]);
    $incomeRecords = $stmt->fetchAll();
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Institutional Income</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Non-Tuition Revenue Streams (NPR / रू)</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('modal-record-income').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Record Income Voucher</span>
          </button>
        </div>
      </div>

      <!-- Summary Metric Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Total Non-Tuition Income</span>
          <div class="text-2xl font-black text-emerald-600 mt-2"><?php echo format_npr($totalIncome); ?></div>
          <span class="text-[11px] text-slate-400">All External Sources Combined</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Commercial Leases</span>
          <div class="text-2xl font-black text-slate-900 mt-2">रू 65,000 / mo</div>
          <span class="text-[11px] text-slate-400">Campus Cafeteria & Book Depot</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Prospectus & Brochure Sales</span>
          <div class="text-2xl font-black text-purple-600 mt-2">रू 1,25,000</div>
          <span class="text-[11px] text-slate-400">Admission Season Intake</span>
        </div>
      </div>

      <!-- Income Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Income Receipts Registry (<?php echo count($incomeRecords); ?> Records)</h3>
          <span class="text-xs text-slate-400 font-mono">Fiscal Year 2083/84</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Receipt #</th>
                <th class="py-3 px-4 font-semibold">Revenue Source Head</th>
                <th class="py-3 px-4 font-semibold">Description / Particulars</th>
                <th class="py-3 px-3 font-semibold">Received From</th>
                <th class="py-3 px-3 font-semibold text-right">Amount (NPR)</th>
                <th class="py-3 px-3 font-semibold">Mode</th>
                <th class="py-3 px-3 font-semibold">Date</th>
                <th class="py-3 px-3 font-semibold">Recorded By</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
              <?php if (!empty($incomeRecords)): ?>
                <?php foreach ($incomeRecords as $inc): ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-bold text-emerald-700">
                      <?php echo htmlspecialchars($inc['receipt_no']); ?>
                    </td>
                    <td class="py-3 px-4 font-sans font-medium text-slate-900">
                      <?php echo htmlspecialchars($inc['source_head']); ?>
                    </td>
                    <td class="py-3 px-4 font-sans text-slate-700">
                      <?php echo htmlspecialchars($inc['title']); ?>
                    </td>
                    <td class="py-3 px-3 font-sans text-slate-600">
                      <?php echo htmlspecialchars($inc['received_from']); ?>
                    </td>
                    <td class="py-3 px-3 font-bold text-emerald-600 text-right text-sm">
                      <?php echo format_npr((float)$inc['amount']); ?>
                    </td>
                    <td class="py-3 px-3 font-sans">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                        <?php echo htmlspecialchars($inc['payment_mode']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-3 text-slate-500">
                      <?php echo htmlspecialchars($inc['income_date']); ?>
                    </td>
                    <td class="py-3 px-3 font-sans text-slate-600 text-[11px]">
                      <?php echo htmlspecialchars($inc['recorded_by'] ?? 'Accountant'); ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="8" class="py-12 text-center text-slate-400 font-sans">
                    No other institutional income recorded yet.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<!-- Record Income Modal -->
<div id="modal-record-income" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <h3 class="font-bold text-slate-900 text-sm">Record Institutional Income</h3>
      <button onclick="document.getElementById('modal-record-income').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="income.php" class="space-y-3 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="record_income">

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Income Head</label>
        <select name="source_head" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
          <option value="Prospectus & Admission Forms">Prospectus & Admission Form Sales</option>
          <option value="Canteen Lease & Rent">Campus Canteen Commercial Lease</option>
          <option value="Auditorium & Grounds Rental">Auditorium & Grounds Rental</option>
          <option value="Bookstore & Uniform Depot">Bookstore & Uniform Royalties</option>
          <option value="Alumni & Trust Donation">Alumni & Trust Endowments</option>
          <option value="Bank Interest on Fixed Deposit">Bank Interest on FD</option>
          <option value="Miscellaneous Revenue">Miscellaneous Revenue</option>
        </select>
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Particulars / Title</label>
        <input type="text" name="title" required placeholder="e.g. Canteen lease for Mangsir 2083..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Amount (NPR / रू)</label>
          <input type="number" name="amount" required min="1" step="0.01" placeholder="65000" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-sm text-slate-900 font-bold">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Payment Mode</label>
          <select name="payment_mode" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
            <option value="Cash">Cash Counter</option>
            <option value="Nabil Bank Cheque">Cheque</option>
            <option value="ConnectIPS">ConnectIPS / Bank</option>
            <option value="eSewa Corporate">eSewa</option>
          </select>
        </div>
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Received From (Payee / Entity)</label>
        <input type="text" name="received_from" required placeholder="e.g. Himalayan Food Services Pvt. Ltd." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Remarks & Reference</label>
        <textarea name="remarks" rows="2" placeholder="Additional audit notes..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
      </div>

      <div class="pt-2 flex justify-end gap-2">
        <button type="button" onclick="document.getElementById('modal-record-income').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold">
          Record Income
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
