<?php
// school/fee-receipt.php - Official Printable Fee Receipt & Tax Invoice
session_start();
require_once 'includes/db.php';
school_auth_check();

$schoolId = get_school_id();
$activeNav = 'fee-receipt';
$pageTitle = 'Printable Fee Receipt';
$breadcrumb = 'Finance & Fees';

$invoiceNo = trim($_GET['invoiceNo'] ?? '');

// Fetch Invoice details with student info
$stmt = $pdo->prepare("
    SELECT fi.*, s.name as student_name, s.student_code, s.roll_no, s.class_name, s.section_name, s.father_name, s.parent_phone, s.neb_symbol_no
    FROM fee_invoices fi
    JOIN students s ON s.id = fi.student_id
    WHERE fi.invoice_no = ? AND fi.school_id = ?
    LIMIT 1
");
$stmt->execute([$invoiceNo, $schoolId]);
$inv = $stmt->fetch();

if (!$inv) {
    // If not found, fetch latest
    $stmt = $pdo->prepare("
        SELECT fi.*, s.name as student_name, s.student_code, s.roll_no, s.class_name, s.section_name, s.father_name, s.parent_phone, s.neb_symbol_no
        FROM fee_invoices fi
        JOIN students s ON s.id = fi.student_id
        WHERE fi.school_id = ?
        ORDER BY fi.id DESC LIMIT 1
    ");
    $stmt->execute([$schoolId]);
    $inv = $stmt->fetch();
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-3xl mx-auto w-full">
      
      <!-- Top Action Bar -->
      <div class="flex items-center justify-between gap-4 mb-6 no-print">
        <a href="fee-collection.php" class="px-3 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
          <i data-lucide="arrow-left" class="w-4 h-4 text-slate-400"></i>
          <span>Back to POS Counter</span>
        </a>
        <div class="flex items-center gap-2">
          <button onclick="window.print()" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="printer" class="w-4 h-4"></i>
            <span>Print Tax Receipt</span>
          </button>
        </div>
      </div>

      <!-- Printable Invoice Voucher Card -->
      <?php if (!$inv): ?>
        <div class="bg-white p-10 rounded-3xl border border-slate-200 shadow-sm text-center space-y-3">
          <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
            <i data-lucide="receipt" class="w-6 h-6"></i>
          </div>
          <h2 class="text-lg font-bold text-slate-900">No Fee Receipt Found</h2>
          <p class="text-xs text-slate-500">No fee invoices or payment receipts have been recorded for this school yet. Issue an invoice from the POS Counter first.</p>
          <a href="fee-collection.php" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Go to POS Counter</a>
        </div>
      <?php else: ?>
      <div class="bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-6 print:border-none print:shadow-none print:p-0">
        
        <!-- Header -->
        <div class="flex items-center justify-between border-b-2 border-slate-900 pb-4">
          <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-xl bg-[#E8752F] text-white flex items-center justify-center font-black text-xl">
              KV
            </div>
            <div>
              <h1 class="text-lg font-black text-slate-900 uppercase tracking-tight">Kathmandu Valley Secondary School</h1>
              <p class="text-[11px] text-slate-500">Maharajgunj-3, Kathmandu • Phone: +977 1 4720911 • PAN: 301928471</p>
              <p class="text-[10px] text-slate-400">NEB School Code: 27014 • Official Student Fee Tax Invoice</p>
            </div>
          </div>
          <div class="text-right">
            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
              PAID RECEIPT
            </span>
            <div class="text-[11px] font-mono text-slate-400 mt-1">Receipt No: <strong><?php echo htmlspecialchars($inv['receipt_no'] ?? 'REC-2083-4412'); ?></strong></div>
          </div>
        </div>

        <!-- Student Particulars -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 rounded-2xl bg-slate-50 text-xs">
          <div>
            <span class="text-slate-400 block text-[10px]">Student Name:</span>
            <strong class="text-slate-900"><?php echo htmlspecialchars($inv['student_name']); ?></strong>
          </div>
          <div>
            <span class="text-slate-400 block text-[10px]">Roll & Class:</span>
            <strong class="text-slate-900">Roll #<?php echo htmlspecialchars($inv['roll_no']); ?> (<?php echo htmlspecialchars($inv['class_name'] . ' ' . $inv['section_name']); ?>)</strong>
          </div>
          <div>
            <span class="text-slate-400 block text-[10px]">Invoice / Date:</span>
            <strong class="text-slate-900 font-mono"><?php echo htmlspecialchars($inv['invoice_no']); ?></strong>
            <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($inv['payment_date'] ?? date('Y-m-d')); ?></div>
          </div>
          <div>
            <span class="text-slate-400 block text-[10px]">Payment Mode:</span>
            <strong class="text-emerald-700"><?php echo htmlspecialchars($inv['payment_mode']); ?></strong>
          </div>
        </div>

        <!-- Items Breakdown -->
        <table class="w-full text-left text-xs border-collapse">
          <thead>
            <tr class="border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
              <th class="py-2.5 px-2">SN</th>
              <th class="py-2.5 px-2">Fee Description Particulars</th>
              <th class="py-2.5 px-2 text-right">Amount (NPR रू)</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr>
              <td class="py-2.5 px-2 font-mono">1</td>
              <td class="py-2.5 px-2 font-medium">Monthly Tuition & Instruction Fee (<?php echo htmlspecialchars($inv['quarter']); ?>)</td>
              <td class="py-2.5 px-2 text-right font-mono font-semibold">रू <?php echo number_format($inv['tuition_fee']); ?></td>
            </tr>
            <tr>
              <td class="py-2.5 px-2 font-mono">2</td>
              <td class="py-2.5 px-2 font-medium">School Bus Transport Facility Charges</td>
              <td class="py-2.5 px-2 text-right font-mono font-semibold">रू <?php echo number_format($inv['transport_fee']); ?></td>
            </tr>
            <tr>
              <td class="py-2.5 px-2 font-mono">3</td>
              <td class="py-2.5 px-2 font-medium">Science & Computer IT Lab Maintenance</td>
              <td class="py-2.5 px-2 text-right font-mono font-semibold">रू <?php echo number_format($inv['lab_fee']); ?></td>
            </tr>
            <tr>
              <td class="py-2.5 px-2 font-mono">4</td>
              <td class="py-2.5 px-2 font-medium">Extracurricular Activities & Sports Club</td>
              <td class="py-2.5 px-2 text-right font-mono font-semibold">रू <?php echo number_format($inv['activity_fee']); ?></td>
            </tr>
          </tbody>
          <tfoot class="border-t-2 border-slate-200">
            <tr>
              <td colspan="2" class="py-2 px-2 font-bold text-slate-600 text-right">Gross Total:</td>
              <td class="py-2 px-2 text-right font-mono font-bold text-slate-800">रू <?php echo number_format($inv['total_amount']); ?></td>
            </tr>
            <?php if ($inv['discount'] > 0): ?>
              <tr>
                <td colspan="2" class="py-1 px-2 text-slate-500 text-right">Scholarship Waiver / Discount:</td>
                <td class="py-1 px-2 text-right font-mono text-emerald-600 font-bold">- रू <?php echo number_format($inv['discount']); ?></td>
              </tr>
            <?php endif; ?>
            <?php if ($inv['fine'] > 0): ?>
              <tr>
                <td colspan="2" class="py-1 px-2 text-slate-500 text-right">Late Payment Fine:</td>
                <td class="py-1 px-2 text-right font-mono text-rose-600 font-bold">+ रू <?php echo number_format($inv['fine']); ?></td>
              </tr>
            <?php endif; ?>
            <tr class="border-t border-slate-300">
              <td colspan="2" class="py-3 px-2 font-black text-slate-900 text-sm text-right">Total Amount Cleared (NPR):</td>
              <td class="py-3 px-2 text-right font-mono font-black text-emerald-600 text-base">रू <?php echo number_format($inv['paid_amount']); ?></td>
            </tr>
          </tfoot>
        </table>

        <!-- Signatures & Verification Row -->
        <div class="pt-8 border-t border-slate-100 flex items-end justify-between text-xs text-slate-500">
          <div>
            <div class="w-20 h-20 bg-slate-100 rounded-xl border border-slate-200 flex items-center justify-center font-mono text-[9px] text-slate-400 text-center p-1">
              [QR VERIFIED<br>TXN-NP-2083]
            </div>
            <div class="text-[10px] text-slate-400 mt-1 font-mono">Txn ID: <?php echo htmlspecialchars($inv['transaction_id'] ?? 'N/A'); ?></div>
          </div>
          <div class="text-center space-y-1">
            <div class="w-36 border-b border-slate-400 pb-6 text-[10px] font-script italic">Gopal Krishna Shrestha</div>
            <div class="font-bold text-slate-800 text-[11px]">Authorized Cashier / Accountant</div>
            <div class="text-[10px] text-slate-400">Kathmandu Valley Secondary School</div>
          </div>
        </div>

      </div>
      <?php endif; ?>

    </div>
<?php require_once 'includes/footer.php'; ?>
