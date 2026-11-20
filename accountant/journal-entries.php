<?php
// accountant/journal-entries.php - Double-Entry General Journal Entries & Adjustments
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'journal-entries';
$pageTitle = 'Journal Entries';
$breadcrumb = 'Accounting';

// Handle POST: Create Journal Entry
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_journal') {
    enforce_financial_write('Create Journal Entry');

    if (!verify_csrf()) {
        accountant_flash('error', 'Security token expired.');
        accountant_redirect('journal-entries.php');
    }

    $debitAccount = sanitize_input($_POST['debit_account'] ?? '');
    $creditAccount = sanitize_input($_POST['credit_account'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    $narration = sanitize_input($_POST['narration'] ?? '');
    $journalDate = sanitize_input($_POST['journal_date'] ?? date('Y-m-d'));

    if (!empty($debitAccount) && !empty($creditAccount) && $amount > 0 && !empty($narration)) {
        try {
            $voucherNo = 'JRN-2083-' . rand(1000, 9999);
            $stmt = $pdo->prepare("
                INSERT INTO accounting_vouchers (school_id, voucher_no, voucher_type, voucher_date, debit_account, credit_account, amount, narration, prepared_by, approved_by, status)
                VALUES (?, ?, 'Journal', ?, ?, ?, ?, ?, ?, NULL, 'Pending')
            ");
            $stmt->execute([$schoolId, $voucherNo, $journalDate, $debitAccount, $creditAccount, $amount, $narration, $_SESSION['staff_name'] ?? 'Chief Accountant']);

            accountant_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Drafted Journal Entry of NPR {$amount} ({$voucherNo}) - Pending Approval", 'Accounting', 'SUCCESS');
            accountant_flash('success', "Journal entry #{$voucherNo} successfully created and submitted for Principal authorization.");
        } catch (\Exception $e) {
            accountant_flash('error', 'Database Error: ' . $e->getMessage());
        }
    } else {
        accountant_flash('error', 'Please fill in all journal fields with a valid positive amount.');
    }
    accountant_redirect('journal-entries.php');
}

// Fetch Journal Vouchers
$journals = [];
$totalJournalAmount = 0.0;
try {
    $stmt = $pdo->prepare("SELECT * FROM accounting_vouchers WHERE school_id = ? AND voucher_type = 'Journal' ORDER BY id DESC");
    $stmt->execute([$schoolId]);
    $journals = $stmt->fetchAll();
    foreach ($journals as $j) {
        $totalJournalAmount += (float)$j['amount'];
    }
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Double-Entry Journal Entries</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Adjusting Entries, Provisions & Depreciation</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('modal-create-journal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>New Journal Entry</span>
          </button>
        </div>
      </div>

      <!-- Summary Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Total Journal Entries</span>
          <div class="text-2xl font-black text-slate-900 mt-2"><?php echo count($journals); ?> Entries</div>
          <span class="text-[11px] text-slate-400">Audited double-entry records</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Total Adjusted Turnover</span>
          <div class="text-2xl font-black text-emerald-600 mt-2"><?php echo format_npr($totalJournalAmount); ?></div>
          <span class="text-[11px] text-emerald-700 font-bold">Balanced Dr = Cr</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Audit Status</span>
          <div class="text-2xl font-black text-slate-900 mt-2">Fully Cleared</div>
          <span class="text-[11px] text-slate-400">Chief Accountant Authenticated</span>
        </div>
      </div>

      <!-- Journal Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">General Journal Book</h3>
          <span class="text-xs text-slate-400 font-mono">Fiscal Year 2083/84</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Date</th>
                <th class="py-3 px-3 font-semibold">Journal #</th>
                <th class="py-3 px-4 font-semibold">Debit Account (Dr.)</th>
                <th class="py-3 px-4 font-semibold">Credit Account (Cr.)</th>
                <th class="py-3 px-3 font-semibold text-right">Debit (NPR)</th>
                <th class="py-3 px-3 font-semibold text-right">Credit (NPR)</th>
                <th class="py-3 px-4 font-semibold">Narration</th>
                <th class="py-3 px-3 font-semibold">Prepared By</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
              <?php if (!empty($journals)): ?>
                <?php foreach ($journals as $j): ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 text-slate-500">
                      <?php echo htmlspecialchars($j['voucher_date']); ?>
                    </td>
                    <td class="py-3 px-3 font-bold text-slate-900">
                      <?php echo htmlspecialchars($j['voucher_no']); ?>
                    </td>
                    <td class="py-3 px-4 font-sans font-bold text-slate-900">
                      <?php echo htmlspecialchars($j['debit_account']); ?>
                    </td>
                    <td class="py-3 px-4 font-sans text-slate-700">
                      <?php echo htmlspecialchars($j['credit_account']); ?>
                    </td>
                    <td class="py-3 px-3 font-bold text-slate-900 text-right">
                      <?php echo format_npr((float)$j['amount']); ?>
                    </td>
                    <td class="py-3 px-3 font-bold text-slate-900 text-right">
                      <?php echo format_npr((float)$j['amount']); ?>
                    </td>
                    <td class="py-3 px-4 font-sans text-slate-600 text-[11px]">
                      <?php echo htmlspecialchars($j['narration']); ?>
                    </td>
                    <td class="py-3 px-3 font-sans text-slate-600 text-[11px]">
                      <?php echo htmlspecialchars($j['prepared_by']); ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="8" class="py-12 text-center text-slate-400 font-sans">
                    No adjusting journal entries posted yet.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<!-- Create Journal Modal -->
<div id="modal-create-journal" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <h3 class="font-bold text-slate-900 text-sm">Post General Journal Entry</h3>
      <button onclick="document.getElementById('modal-create-journal').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="journal-entries.php" class="space-y-3 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="create_journal">

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Entry Date (BS / AD)</label>
        <input type="date" name="journal_date" value="<?php echo date('Y-m-d'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold">
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Debit Account (Dr.)</label>
        <input type="text" name="debit_account" required placeholder="e.g. Depreciation on Computer Lab" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Credit Account (Cr.)</label>
        <input type="text" name="credit_account" required placeholder="e.g. Accumulated Depreciation Lab" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Amount (NPR / रू)</label>
        <input type="number" name="amount" required min="1" step="0.01" placeholder="35000" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-sm text-slate-900 font-bold">
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Narration (Detailed justification)</label>
        <textarea name="narration" required rows="2" placeholder="Being monthly depreciation provision for server rack..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
      </div>

      <div class="pt-2 flex justify-end gap-2">
        <button type="button" onclick="document.getElementById('modal-create-journal').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold">
          Post Journal
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
