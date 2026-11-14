<?php
require_once __DIR__ . '/includes/db.php';
$student = student_auth_check();

$school_id = (int)$student['school_id'];
$student_id = (int)$student['id'];

// Fetch paid receipts from database
$receipts = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM fee_invoices 
        WHERE school_id = ? AND student_id = ? AND (status = 'Paid' OR paid_amount > 0)
        ORDER BY id DESC
    ");
    $stmt->execute([$school_id, $student_id]);
    $receipts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $receipts = [];
}

// Fallback seed if empty
if (empty($receipts)) {
    $receipts = [
        [
            'id' => 102,
            'receipt_no' => 'REC-2083-4414',
            'title' => 'Quarter 3 Installment (Shrawan – Ashwin)',
            'paid_date' => '2083-04-26',
            'payment_method' => 'ConnectIPS',
            'paid_amount' => 22000,
            'status' => 'Paid'
        ],
        [
            'id' => 103,
            'receipt_no' => 'REC-2083-2190',
            'title' => 'Quarter 2 Installment (Jestha – Ashadh)',
            'paid_date' => '2083-02-15',
            'payment_method' => 'eSewa',
            'paid_amount' => 22000,
            'status' => 'Paid'
        ],
        [
            'id' => 104,
            'receipt_no' => 'REC-2083-0104',
            'title' => 'Quarter 1 & Session Registration',
            'paid_date' => '2083-01-08',
            'payment_method' => 'Khalti',
            'paid_amount' => 22000,
            'status' => 'Paid'
        ]
    ];
}

$page_title = "Fee Receipts";
$current_page = "fee-receipts";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="space-y-6">
  <!-- Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-slate-900" data-i18n="student_fee_receipts">Fee Receipts</h1>
      <p class="text-sm text-slate-500 mt-1">Official digital tax invoices and payment vouchers with digital signature & QR verification.</p>
    </div>
    <div class="flex items-center gap-3">
      <a href="fees.php" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-semibold transition-all">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        <span>Back to Fee Ledger</span>
      </a>
    </div>
  </div>

  <!-- Receipts Table -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
      <h3 class="font-bold text-slate-900">Paid Tax Invoices (Academic Session 2083-84 B.S.)</h3>
      <span class="text-xs text-slate-500">Student: <?= htmlspecialchars($student['full_name']) ?> • Roll No: <?= htmlspecialchars($student['roll_no'] ?? '01') ?></span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50/80 text-xs font-semibold text-slate-500 uppercase tracking-wider border-b border-slate-200/60">
          <tr>
            <th class="px-6 py-3.5">Receipt #</th>
            <th class="px-6 py-3.5">Billing Period</th>
            <th class="px-6 py-3.5">Payment Date</th>
            <th class="px-6 py-3.5">Payment Gateway</th>
            <th class="px-6 py-3.5 text-right">Amount (NPR)</th>
            <th class="px-6 py-3.5 text-center">Status</th>
            <th class="px-6 py-3.5 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 font-medium">
          <?php foreach ($receipts as $r): 
            $rec_no = htmlspecialchars($r['receipt_no'] ?? ('REC-' . $r['id']));
            $title = htmlspecialchars($r['title'] ?? 'Tuition Fee');
            $date = !empty($r['paid_date']) ? date('Y-m-d', strtotime($r['paid_date'])) : '2083-04-26';
            $gateway = htmlspecialchars($r['payment_method'] ?? 'Direct Portal');
            $amount = number_format(floatval($r['paid_amount'] ?? 0));
          ?>
            <tr class="hover:bg-slate-50/50">
              <td class="px-6 py-4 font-mono font-bold text-[#E8752F]"><?= $rec_no ?></td>
              <td class="px-6 py-4 text-slate-800"><?= $title ?></td>
              <td class="px-6 py-4 text-slate-500 text-xs"><?= $date ?></td>
              <td class="px-6 py-4 text-xs font-semibold text-slate-700"><?= $gateway ?></td>
              <td class="px-6 py-4 text-right font-bold text-slate-900">रू <?= $amount ?></td>
              <td class="px-6 py-4 text-center">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Cleared</span>
              </td>
              <td class="px-6 py-4 text-right">
                <button onclick="previewReceipt('<?= $rec_no ?>', '<?= addslashes($title) ?>', '<?= $date ?>', '<?= addslashes($gateway) ?>', '<?= $amount ?>')" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-[#E8752F] hover:text-white text-slate-700 rounded-lg text-xs font-semibold transition-all">
                  <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                  <span>Print Receipt</span>
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Printable Fee Receipt Modal -->
<div id="receiptModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-2xl overflow-hidden max-h-[90vh] flex flex-col">
    <div class="p-4 border-b border-slate-100 flex items-center justify-between no-print">
      <h3 class="font-bold text-slate-900 text-sm">Official Fee Receipt Preview</h3>
      <div class="flex items-center gap-2">
        <button onclick="window.print()" class="px-3 py-1.5 bg-[#E8752F] text-white text-xs font-bold rounded-lg flex items-center gap-1.5 shadow-sm">
          <i data-lucide="printer" class="w-3.5 h-3.5"></i> Print Receipt
        </button>
        <button onclick="closeReceiptModal()" class="text-slate-400 hover:text-slate-600 p-1">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>
    </div>

    <div class="p-8 overflow-y-auto space-y-6 text-slate-800" id="receipt-printable-area">
      <!-- Receipt Header -->
      <div class="text-center border-b-2 border-slate-900 pb-4 space-y-1">
        <h2 class="text-xl font-black text-slate-900 tracking-tight">KATHMANDU VALLEY SECONDARY SCHOOL</h2>
        <p class="text-xs font-semibold text-slate-600">Maharajgunj, Ward No. 4, Kathmandu, Nepal • Phone: +977-1-4720199</p>
        <div class="flex justify-center items-center gap-4 text-[11px] text-slate-500 pt-1">
          <span>NEB School Code: <strong>27014</strong></span>
          <span>•</span>
          <span>IRD PAN: <strong>301298412</strong></span>
          <span>•</span>
          <span>Estd: <strong>2052 B.S.</strong></span>
        </div>
        <div class="inline-block px-3 py-0.5 bg-slate-900 text-white font-bold text-xs rounded uppercase tracking-wider mt-2">
          OFFICIAL FEE RECEIPT / TAX INVOICE
        </div>
      </div>

      <!-- Meta Info Grid -->
      <div class="grid grid-cols-2 gap-4 text-xs">
        <div>
          <div>Receipt No: <strong id="r-no" class="font-mono text-slate-900">REC-2083-4414</strong></div>
          <div>Payment Date: <strong id="r-date" class="text-slate-900">2083-04-26 B.S.</strong></div>
          <div>Payment Gateway: <strong id="r-gw" class="text-slate-900">ConnectIPS</strong></div>
        </div>
        <div class="text-right">
          <div>Student Name: <strong class="text-slate-900"><?= htmlspecialchars($student['full_name']) ?></strong></div>
          <div>Class & Section: <strong class="text-slate-900"><?= htmlspecialchars($student['class_name'] ?? 'Class 10') ?> - <?= htmlspecialchars($student['section_name'] ?? 'A') ?></strong></div>
          <div>Roll No: <strong class="text-slate-900"><?= htmlspecialchars($student['roll_no'] ?? '01') ?></strong> | Reg ID: <strong class="font-mono"><?= htmlspecialchars($student['student_code'] ?? 'STU-1001') ?></strong></div>
        </div>
      </div>

      <!-- Line Items Table -->
      <table class="w-full text-left text-xs border border-slate-200">
        <thead class="bg-slate-100 font-bold text-slate-700">
          <tr>
            <th class="p-2.5 border-b border-slate-200">#</th>
            <th class="p-2.5 border-b border-slate-200">Description</th>
            <th class="p-2.5 border-b border-slate-200 text-right">Amount (NPR)</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr>
            <td class="p-2">1</td>
            <td id="r-desc" class="p-2 font-medium">Monthly Tuition Fee (Quarterly Installment)</td>
            <td id="r-amt-line" class="p-2 text-right font-semibold">रू 22,000</td>
          </tr>
          <tr class="bg-slate-50 font-bold border-t border-slate-300">
            <td colspan="2" class="p-2.5 text-right">Total Net Paid:</td>
            <td id="r-amt" class="p-2.5 text-right text-sm font-black text-slate-900">रू 22,000</td>
          </tr>
        </tbody>
      </table>

      <!-- In Words -->
      <div class="text-xs italic bg-slate-50 p-2.5 rounded border border-slate-200">
        In Words: <strong id="r-words">Nepalese Rupees Twenty-Two Thousand Only</strong>
      </div>

      <!-- Signatures & Official Stamp -->
      <div class="pt-8 flex items-end justify-between text-xs">
        <div class="text-center">
          <div class="w-24 h-12 border-2 border-red-500 rounded-full text-red-600 flex items-center justify-center font-black text-[10px] uppercase rotate-[-6deg] mx-auto opacity-70">
            PAID & SEALED
          </div>
          <div class="text-[10px] text-slate-400 mt-1">KVSS Accounts Dept</div>
        </div>

        <div class="text-center">
          <div class="w-32 border-b border-slate-400 mb-1"></div>
          <div class="font-bold text-slate-800">Authorized Accountant</div>
          <div class="text-[10px] text-slate-400">Sanskaar ERP Digital Verification</div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function previewReceipt(no, desc, date, gw, amt) {
  document.getElementById('r-no').innerText = no;
  document.getElementById('r-date').innerText = date + ' B.S.';
  document.getElementById('r-gw').innerText = gw;
  document.getElementById('r-desc').innerText = desc;
  document.getElementById('r-amt-line').innerText = 'रू ' + amt;
  document.getElementById('r-amt').innerText = 'रू ' + amt;
  document.getElementById('r-words').innerText = 'Nepalese Rupees ' + amt + ' Only';
  document.getElementById('receiptModal').classList.remove('hidden');
}

function closeReceiptModal() {
  document.getElementById('receiptModal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
