<?php
// accountant/fee-receipt.php - Official Printable Fee Receipt & Tax Invoice
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'fee-receipts';
$pageTitle = 'Official Fee Receipt';
$breadcrumb = 'Finance';

$invoiceNo = trim($_GET['invoiceNo'] ?? '');

// Fetch Invoice details with student info
$stmt = $pdo->prepare("
    SELECT fi.*, s.name as student_name, s.student_code, s.roll_no, s.class_name, s.section_name, s.father_name, COALESCE(s.guardian_name, s.father_name, 'Guardian') as parent_name, s.parent_phone, s.neb_symbol_no
    FROM fee_invoices fi
    JOIN students s ON s.id = fi.student_id
    WHERE fi.invoice_no = ? AND fi.school_id = ?
    LIMIT 1
");
$stmt->execute([$invoiceNo, $schoolId]);
$inv = $stmt->fetch();

if (!$inv) {
    // If not found by invoiceNo, fetch the latest invoice
    $stmt = $pdo->prepare("
        SELECT fi.*, s.name as student_name, s.student_code, s.roll_no, s.class_name, s.section_name, s.father_name, COALESCE(s.guardian_name, s.father_name, 'Guardian') as parent_name, s.parent_phone, s.neb_symbol_no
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
      
      <!-- Top Action Bar (Hidden when Printing) -->
      <div class="flex items-center justify-between gap-4 mb-6 no-print">
        <div class="flex items-center gap-3">
          <a href="fee-records.php" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 transition-colors shadow-2xs">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
          </a>
          <div>
            <h1 class="text-xl font-black text-slate-900 tracking-tight">Official Fee Receipt</h1>
            <p class="text-xs text-slate-500">
              Receipt #: <strong class="text-slate-800 font-mono"><?php echo htmlspecialchars($inv['receipt_no'] ?? 'REC-2083-0000'); ?></strong> • <?php echo htmlspecialchars($inv['student_name'] ?? 'Student'); ?>
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <a href="fee-collection.php" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="wallet" class="w-4 h-4 text-emerald-600"></i>
            <span>New POS Bill</span>
          </a>
          <button onclick="window.print()" class="px-4 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="printer" class="w-4 h-4"></i>
            <span>Print Receipt</span>
          </button>
        </div>
      </div>

      <?php if ($inv): ?>
        <!-- Printable Receipt Voucher Card -->
        <div class="bg-white p-8 rounded-3xl border border-slate-200 shadow-lg text-slate-900 printable-area">
          
          <!-- School Header -->
          <div class="flex items-start justify-between border-b-2 border-slate-900 pb-5 mb-6">
            <div class="flex items-center gap-4">
              <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-[#E8752F] to-emerald-600 text-white font-black text-2xl flex items-center justify-center shadow-md">
                KV
              </div>
              <div>
                <h2 class="text-xl font-black text-slate-900 tracking-tight">KATHMANDU VALLEY SECONDARY SCHOOL</h2>
                <p class="text-xs font-semibold text-slate-600">काठमाडौं भ्याली माध्यमिक विद्यालय</p>
                <p class="text-xs text-slate-500 mt-0.5">Maharajgunj-3, Kathmandu, Bagmati Province, Nepal</p>
                <div class="flex items-center gap-3 text-[11px] text-slate-500 mt-1">
                  <span>NEB Code: <strong>27014</strong></span>
                  <span>•</span>
                  <span>PAN: <strong>301298412</strong></span>
                  <span>•</span>
                  <span>Tel: +977 1 4720911</span>
                </div>
              </div>
            </div>

            <div class="text-right">
              <span class="inline-block px-3 py-1 rounded-full text-xs font-black bg-emerald-50 text-emerald-700 border border-emerald-300">
                ORIGINAL TAX RECEIPT
              </span>
              <div class="mt-2 font-mono text-xs text-slate-700">
                <div>Receipt #: <strong><?php echo htmlspecialchars($inv['receipt_no'] ?? 'REC-2083-0000'); ?></strong></div>
                <div>Invoice #: <strong><?php echo htmlspecialchars($inv['invoice_no']); ?></strong></div>
                <div>Date (BS): <strong><?php echo htmlspecialchars($inv['payment_date'] ?? date('Y-m-d')); ?></strong></div>
              </div>
            </div>
          </div>

          <!-- Student Particulars Sub-header -->
          <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs mb-6">
            <div>
              <span class="text-slate-400 block text-[10px] font-bold uppercase">Student Name</span>
              <span class="font-black text-slate-900 text-sm mt-0.5 block"><?php echo htmlspecialchars($inv['student_name']); ?></span>
            </div>
            <div>
              <span class="text-slate-400 block text-[10px] font-bold uppercase">Class & Roll</span>
              <span class="font-bold text-slate-800 mt-0.5 block"><?php echo htmlspecialchars($inv['class_name'] . ' ' . $inv['section_name']); ?> (Roll: #<?php echo htmlspecialchars($inv['roll_no']); ?>)</span>
            </div>
            <div>
              <span class="text-slate-400 block text-[10px] font-bold uppercase">NEB Symbol No</span>
              <span class="font-mono font-bold text-slate-800 mt-0.5 block"><?php echo htmlspecialchars($inv['neb_symbol_no'] ?? '27014001A'); ?></span>
            </div>
            <div>
              <span class="text-slate-400 block text-[10px] font-bold uppercase">Parent / Guardian</span>
              <span class="font-bold text-slate-800 mt-0.5 block"><?php echo htmlspecialchars($inv['parent_name'] ?? $inv['father_name'] ?? 'Guardian'); ?></span>
            </div>
          </div>

          <!-- Billing Period -->
          <div class="text-xs mb-4 text-slate-600 flex items-center justify-between">
            <span>Fee Billing Period: <strong class="text-slate-900"><?php echo htmlspecialchars($inv['quarter']); ?></strong></span>
            <span>Payment Mode: <strong class="text-emerald-700"><?php echo htmlspecialchars($inv['payment_mode'] ?? 'Cash Counter'); ?></strong></span>
          </div>

          <!-- Detailed Fee Heads Table -->
          <div class="border border-slate-200 rounded-2xl overflow-hidden mb-6">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                <tr>
                  <th class="py-2.5 px-4">Fee Particulars & Description</th>
                  <th class="py-2.5 px-3">Billing Cycle</th>
                  <th class="py-2.5 px-4 text-right">Net Amount (NPR)</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 font-mono text-slate-800">
                <?php if ((float)$inv['tuition_fee'] > 0): ?>
                  <tr>
                    <td class="py-2.5 px-4 font-sans font-medium">Class Tuition & Regular Academic Instruction</td>
                    <td class="py-2.5 px-3 text-slate-500">Quarterly</td>
                    <td class="py-2.5 px-4 text-right"><?php echo format_npr((float)$inv['tuition_fee']); ?></td>
                  </tr>
                <?php endif; ?>
                <?php if ((float)$inv['lab_fee'] > 0): ?>
                  <tr>
                    <td class="py-2.5 px-4 font-sans font-medium">Science Practical Lab & Consumables</td>
                    <td class="py-2.5 px-3 text-slate-500">Quarterly</td>
                    <td class="py-2.5 px-4 text-right"><?php echo format_npr((float)$inv['lab_fee']); ?></td>
                  </tr>
                <?php endif; ?>
                <?php if ((float)$inv['activity_fee'] > 0): ?>
                  <tr>
                    <td class="py-2.5 px-4 font-sans font-medium">Computer IT, Examination & Activity Charges</td>
                    <td class="py-2.5 px-3 text-slate-500">Term Fee</td>
                    <td class="py-2.5 px-4 text-right"><?php echo format_npr((float)$inv['activity_fee']); ?></td>
                  </tr>
                <?php endif; ?>
                <?php if ((float)$inv['transport_fee'] > 0): ?>
                  <tr>
                    <td class="py-2.5 px-4 font-sans font-medium">Designated School Bus Transportation Service</td>
                    <td class="py-2.5 px-3 text-slate-500">Quarterly</td>
                    <td class="py-2.5 px-4 text-right"><?php echo format_npr((float)$inv['transport_fee']); ?></td>
                  </tr>
                <?php endif; ?>
              </tbody>
              <tfoot class="bg-slate-50 border-t border-slate-200 font-mono text-xs">
                <tr>
                  <td colspan="2" class="py-2 px-4 text-right font-sans text-slate-600">Total Particulars Subtotal:</td>
                  <td class="py-2 px-4 text-right font-bold text-slate-900"><?php echo format_npr((float)$inv['total_amount']); ?></td>
                </tr>
                <?php if ((float)$inv['discount'] > 0): ?>
                  <tr class="text-emerald-700">
                    <td colspan="2" class="py-2 px-4 text-right font-sans">Approved Scholarship / Concession:</td>
                    <td class="py-2 px-4 text-right font-bold">- <?php echo format_npr((float)$inv['discount']); ?></td>
                  </tr>
                <?php endif; ?>
                <?php if ((float)$inv['fine'] > 0): ?>
                  <tr class="text-rose-700">
                    <td colspan="2" class="py-2 px-4 text-right font-sans">Late Payment Surcharge / Fine:</td>
                    <td class="py-2 px-4 text-right font-bold">+ <?php echo format_npr((float)$inv['fine']); ?></td>
                  </tr>
                <?php endif; ?>
                <tr class="bg-emerald-50 text-slate-900 border-t-2 border-emerald-600 font-bold text-sm">
                  <td colspan="2" class="py-3 px-4 text-right font-sans text-emerald-900">Total Net Amount Paid:</td>
                  <td class="py-3 px-4 text-right text-emerald-700"><?php echo format_npr((float)$inv['paid_amount']); ?></td>
                </tr>
              </tfoot>
            </table>
          </div>

          <!-- Transaction Footer & Signature Block -->
          <div class="grid grid-cols-2 gap-6 pt-4 border-t border-slate-200 text-xs">
            <div>
              <div class="text-[11px] text-slate-500 font-mono space-y-1">
                <div>Txn Ref: <strong><?php echo htmlspecialchars($inv['transaction_id'] ?? 'COUNTER-CASH'); ?></strong></div>
                <div>Cleared via: <strong><?php echo htmlspecialchars($inv['payment_mode'] ?? 'Cash Counter'); ?></strong></div>
                <div>Issued by: <strong>Chief Accountant Office</strong></div>
              </div>
              <div class="mt-4 flex items-center gap-1.5 text-emerald-600 font-bold text-[11px]">
                <i data-lucide="shield-check" class="w-4 h-4"></i>
                <span>Digitally Authenticated by Sanskaar Financial Core</span>
              </div>
            </div>

            <div class="text-right space-y-1">
              <div class="h-12 flex items-center justify-end">
                <span class="font-script text-slate-600 italic text-base pr-4">Gopal Krishna Shrestha</span>
              </div>
              <div class="w-48 ml-auto border-b border-slate-900"></div>
              <div class="font-bold text-slate-900">Authorized Bursar / Accountant</div>
              <div class="text-[10px] text-slate-400">Kathmandu Valley Secondary School</div>
            </div>
          </div>

        </div>
      <?php else: ?>
        <div class="p-12 text-center bg-white rounded-2xl border border-slate-200 text-slate-500">
          No fee invoices found. Please issue a fee invoice from the POS counter first.
        </div>
      <?php endif; ?>

    </div>

<?php require_once 'includes/footer.php'; ?>
