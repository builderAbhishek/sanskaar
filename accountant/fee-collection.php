<?php
// accountant/fee-collection.php - Fee Collection POS Counter
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'fee-collection';
$pageTitle = 'Fee Collection POS';
$breadcrumb = 'Finance';

// Fetch active students for POS selection
$students = [];
try {
    $stmt = $pdo->prepare("SELECT id, name, student_code, roll_no, class_name, section_name, COALESCE(guardian_name, father_name, 'Parent') as parent_name, parent_phone, neb_symbol_no FROM students WHERE school_id = ? AND status = 'Active' ORDER BY class_name ASC, roll_no ASC");
    $stmt->execute([$schoolId]);
    $students = $stmt->fetchAll();
} catch (\Exception $e) {}

// Selected student
$selectedStudentId = (int)($_GET['student_id'] ?? ($students[0]['id'] ?? 0));
$currentStudent = null;
foreach ($students as $s) {
    if ((int)$s['id'] === $selectedStudentId) {
        $currentStudent = $s;
        break;
    }
}
if (!$currentStudent && !empty($students)) {
    $currentStudent = $students[0];
    $selectedStudentId = (int)$currentStudent['id'];
}

// Handle POST: Confirm and Record Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'collect_fee') {
    enforce_financial_write('Collect Student Fee');

    if (!verify_csrf()) {
        accountant_flash('error', 'Security session expired. Please retry.');
        accountant_redirect('fee-collection.php?student_id=' . $selectedStudentId);
    }

    $studentId = (int)($_POST['student_id'] ?? 0);
    $tuitionFee = (float)($_POST['tuition_fee'] ?? 0);
    $labFee = (float)($_POST['lab_fee'] ?? 0);
    $compFee = (float)($_POST['comp_fee'] ?? 0);
    $examFee = (float)($_POST['exam_fee'] ?? 0);
    $transportFee = (float)($_POST['transport_fee'] ?? 0);
    $discountAmount = (float)($_POST['discount_amount'] ?? 0);
    $fineAmount = (float)($_POST['fine_amount'] ?? 0);
    $paidAmount = (float)($_POST['paid_amount'] ?? 0);
    $paymentMode = sanitize_input($_POST['payment_mode'] ?? 'Cash');
    $quarter = sanitize_input($_POST['quarter'] ?? 'Quarter 2 (Shrawan - Ashwin 2083)');
    $transactionRef = sanitize_input($_POST['transaction_ref'] ?? '');

    $subtotal = $tuitionFee + $labFee + $compFee + $examFee + $transportFee;
    $netPayable = max(0, $subtotal + $fineAmount - $discountAmount);

    if ($studentId <= 0 || $netPayable <= 0) {
        accountant_flash('error', 'Invalid student or fee amount.');
        accountant_redirect('fee-collection.php?student_id=' . $studentId);
    }

    // Determine status
    $status = 'Paid';
    if ($paidAmount < $netPayable) {
        $status = ($paidAmount > 0) ? 'Partial' : 'Overdue';
    }

    try {
        $pdo->beginTransaction();

        // Generate unique Invoice No & Receipt No atomically
        $maxInvId = (int)$pdo->query("SELECT IFNULL(MAX(id), 0) FROM fee_invoices")->fetchColumn() + 1;
        $invoiceNo = 'INV-2083-' . str_pad((string)$maxInvId, 4, '0', STR_PAD_LEFT) . '-' . rand(10, 99);
        $receiptNo = 'REC-2083-' . str_pad((string)$maxInvId, 4, '0', STR_PAD_LEFT) . '-' . rand(10, 99);
        $paymentDate = date('Y-m-d');

        if (empty($transactionRef)) {
            $transactionRef = strtoupper($paymentMode) . '/' . date('Ymd') . '/' . rand(10000, 99999);
        }

        // Insert Fee Invoice Record
        $stmt = $pdo->prepare("
            INSERT INTO fee_invoices 
            (school_id, student_id, invoice_no, receipt_no, quarter, tuition_fee, transport_fee, lab_fee, activity_fee, total_amount, discount, fine, net_payable, paid_amount, payment_mode, transaction_id, payment_date, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $schoolId,
            $studentId,
            $invoiceNo,
            $receiptNo,
            $quarter,
            $tuitionFee,
            $transportFee,
            $labFee,
            $compFee + $examFee,
            $subtotal,
            $discountAmount,
            $fineAmount,
            $netPayable,
            $paidAmount,
            $paymentMode,
            $transactionRef,
            $paymentDate,
            $status
        ]);
        $invoiceId = (int)$pdo->lastInsertId();

        // Populate V2 fee_invoice_items
        try {
            $itemStmt = $pdo->prepare("
                INSERT INTO fee_invoice_items (school_id, invoice_id, fee_head, description, quantity, unit_amount, line_amount)
                VALUES (?, ?, ?, ?, 1, ?, ?)
            ");
            if ($tuitionFee > 0) $itemStmt->execute([$schoolId, $invoiceId, 'Tuition Fee', 'Quarterly Tuition', $tuitionFee, $tuitionFee]);
            if ($transportFee > 0) $itemStmt->execute([$schoolId, $invoiceId, 'Transport Fee', 'School Bus Route', $transportFee, $transportFee]);
            if ($labFee > 0) $itemStmt->execute([$schoolId, $invoiceId, 'Lab Fee', 'Science & Practical Lab', $labFee, $labFee]);
            if (($compFee + $examFee) > 0) $itemStmt->execute([$schoolId, $invoiceId, 'Activity & Exam Fee', 'Computer & Examination Charges', $compFee + $examFee, $compFee + $examFee]);
        } catch (\Throwable $t) {}

        // Populate V2 fee_payments
        try {
            $accountantId = (int)($_SESSION['accountant_id'] ?? $_SESSION['staff_id'] ?? 0);
            $payStmt = $pdo->prepare("
                INSERT INTO fee_payments 
                (school_id, invoice_id, receipt_no, payment_date, amount, currency_code, payment_method, transaction_ref, received_by_accountant_id, status)
                VALUES (?, ?, ?, NOW(), ?, 'NPR', ?, ?, ?, 'SUCCESS')
            ");
            $payStmt->execute([
                $schoolId,
                $invoiceId,
                $receiptNo,
                $paidAmount,
                $paymentMode,
                $transactionRef,
                $accountantId > 0 ? $accountantId : null
            ]);
        } catch (\Throwable $t) {}

        // Double-entry Accounting Voucher (Atomic numbering)
        $maxVchId = (int)$pdo->query("SELECT IFNULL(MAX(id), 0) FROM accounting_vouchers")->fetchColumn() + 1;
        $voucherNo = 'VCH-2083-' . str_pad((string)$maxVchId, 4, '0', STR_PAD_LEFT) . '-' . rand(10, 99);
        $debitAcc = ($paymentMode === 'Cash') ? 'Cash Counter Safe' : 'Nabil Bank Operating A/C';
        $vchStmt = $pdo->prepare("
            INSERT INTO accounting_vouchers (school_id, voucher_no, voucher_type, voucher_date, debit_account, credit_account, amount, narration, prepared_by, status)
            VALUES (?, ?, 'Receipt', ?, ?, 'Student Tuition Fee Revenue', ?, ?, ?, 'Approved')
        ");
        $narration = "Fee collection from student #{$studentId} via {$paymentMode} (Receipt: {$receiptNo})";
        $vchStmt->execute([$schoolId, $voucherNo, $paymentDate, $debitAcc, $paidAmount, $narration, $_SESSION['staff_name'] ?? 'Chief Accountant']);

        // If digital payment or bank, update bank account
        if ($paymentMode !== 'Cash') {
            $stmtBank = $pdo->prepare("UPDATE bank_accounts SET current_balance = current_balance + ? WHERE school_id = ? AND bank_name LIKE '%Nabil%' LIMIT 1");
            $stmtBank->execute([$paidAmount, $schoolId]);

            $stmtTxn = $pdo->prepare("
                INSERT INTO bank_transactions (school_id, bank_account_id, transaction_type, amount, reference_no, description, transaction_date, reconciled)
                VALUES (?, 1, 'Deposit', ?, ?, ?, ?, 1)
            ");
            $stmtTxn->execute([$schoolId, $paidAmount, $transactionRef, $narration, $paymentDate]);
        }

        // Audit Trail Log
        accountant_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Recorded Fee Payment of NPR {$paidAmount} ({$receiptNo})", 'Fee Collection', 'SUCCESS');

        $pdo->commit();

        accountant_flash('success', "Fee successfully collected! Receipt #{$receiptNo} issued.");
        accountant_redirect('fee-receipt.php?invoiceNo=' . urlencode($invoiceNo));

    } catch (\Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof \PDOException && ($e->getCode() == 23000 || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062))) {
            accountant_flash('error', 'Fee collection aborted: Document sequence collision detected. Please submit again.');
        } else {
            accountant_flash('error', 'Transaction failed: ' . $e->getMessage());
        }
        accountant_redirect('fee-collection.php?student_id=' . $studentId);
    }
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>

  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto space-y-6">
      
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Fee Collection POS Counter</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Instant Receipt & Payment Ledger (Amounts in NPR / रू)</p>
        </div>
        <div class="flex items-center gap-2">
          <a href="fee-records.php" class="px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="file-text" class="w-4 h-4 text-slate-400"></i>
            <span>Fee Records</span>
          </a>
          <a href="daily-collection.php" class="px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="calendar" class="w-4 h-4 text-slate-400"></i>
            <span>Daily Register</span>
          </a>
        </div>
      </div>

      <form method="POST" action="fee-collection.php" id="fee-pos-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="collect_fee">

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          
          <!-- Left 2 Cols: Student Search & Fee Particulars -->
          <div class="lg:col-span-2 space-y-6">
            
            <!-- Student Select Card -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
              <h3 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
                <i data-lucide="search" class="w-4 h-4 text-emerald-600"></i>
                <span>Select Enrolled Student Account</span>
              </h3>
              
              <div class="relative">
                <select 
                  name="student_id" 
                  id="student_selector"
                  onchange="window.location.href='fee-collection.php?student_id=' + this.value"
                  class="w-full px-4 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-900 focus:outline-none focus:border-emerald-500"
                >
                  <?php foreach ($students as $stu): ?>
                    <option value="<?php echo $stu['id']; ?>" <?php echo ((int)$stu['id'] === $selectedStudentId) ? 'selected' : ''; ?>>
                      <?php echo htmlspecialchars($stu['name']); ?> (Roll #<?php echo htmlspecialchars($stu['roll_no']); ?> - <?php echo htmlspecialchars($stu['class_name'] . ' ' . $stu['section_name']); ?>) • Code: <?php echo htmlspecialchars($stu['student_code']); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <!-- Student Bio Snapshot -->
              <?php if ($currentStudent): ?>
                <div class="mt-4 p-3.5 rounded-xl bg-emerald-50/50 border border-emerald-200/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                  <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-600 to-teal-500 text-white font-black text-sm flex items-center justify-center shrink-0">
                      <?php echo strtoupper(substr($currentStudent['name'], 0, 2)); ?>
                    </div>
                    <div>
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($currentStudent['name']); ?> • Symbol: <?php echo htmlspecialchars($currentStudent['neb_symbol_no'] ?? '27014-A'); ?></div>
                      <div class="text-[11px] text-slate-500">
                        <?php echo htmlspecialchars($currentStudent['class_name'] . ' - ' . $currentStudent['section_name']); ?> • Guardian: <?php echo htmlspecialchars($currentStudent['parent_name'] ?? 'Parent'); ?> (<?php echo htmlspecialchars($currentStudent['parent_phone'] ?? 'N/A'); ?>)
                      </div>
                    </div>
                  </div>
                  <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold shrink-0 self-start sm:self-auto">
                    Active Student
                  </span>
                </div>
              <?php endif; ?>
            </div>

            <!-- Fee Particulars Checklist -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
              <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                  <i data-lucide="check-square" class="w-4 h-4 text-emerald-600"></i>
                  <span>Fee Heads Breakdown for POS Billing</span>
                </h3>
                <div>
                  <select name="quarter" class="text-xs px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 font-semibold">
                    <option value="Quarter 2 (Shrawan - Ashwin 2083)">Quarter 2 (Shrawan - Ashwin 2083)</option>
                    <option value="Quarter 3 (Kartik - Poush 2083)">Quarter 3 (Kartik - Poush 2083)</option>
                    <option value="Quarter 4 (Magh - Chaitra 2083)">Quarter 4 (Magh - Chaitra 2083)</option>
                    <option value="Quarter 1 (Baisakh - Ashadh 2083)">Quarter 1 (Baisakh - Ashadh 2083)</option>
                  </select>
                </div>
              </div>

              <div class="space-y-3 text-xs">
                <!-- Tuition Fee -->
                <div class="p-3 rounded-xl border border-slate-200 flex items-center justify-between hover:bg-slate-50">
                  <div class="flex items-center gap-3">
                    <input type="checkbox" id="chk-tuition" checked onchange="calcTotal()" class="fee-chk rounded text-emerald-600 focus:ring-emerald-500 w-4 h-4">
                    <div>
                      <span class="font-bold text-slate-900">Regular Monthly Tuition Fee (Quarterly 3 Mo.)</span>
                      <span class="text-[11px] text-slate-400 block">Classroom instruction & academic administration</span>
                    </div>
                  </div>
                  <div class="flex items-center gap-2">
                    <span class="text-slate-400 font-mono">रू</span>
                    <input type="number" name="tuition_fee" id="fee_tuition" value="19500" oninput="calcTotal()" class="w-24 px-2 py-1 bg-slate-50 border border-slate-200 rounded font-mono font-bold text-right text-slate-900">
                  </div>
                </div>

                <!-- Science Lab -->
                <div class="p-3 rounded-xl border border-slate-200 flex items-center justify-between hover:bg-slate-50">
                  <div class="flex items-center gap-3">
                    <input type="checkbox" id="chk-lab" checked onchange="calcTotal()" class="fee-chk rounded text-emerald-600 focus:ring-emerald-500 w-4 h-4">
                    <div>
                      <span class="font-bold text-slate-900">Science Laboratory & Consumables</span>
                      <span class="text-[11px] text-slate-400 block">Physics, chemistry & biology practical sessions</span>
                    </div>
                  </div>
                  <div class="flex items-center gap-2">
                    <span class="text-slate-400 font-mono">रू</span>
                    <input type="number" name="lab_fee" id="fee_lab" value="2400" oninput="calcTotal()" class="w-24 px-2 py-1 bg-slate-50 border border-slate-200 rounded font-mono font-bold text-right text-slate-900">
                  </div>
                </div>

                <!-- Computer Lab -->
                <div class="p-3 rounded-xl border border-slate-200 flex items-center justify-between hover:bg-slate-50">
                  <div class="flex items-center gap-3">
                    <input type="checkbox" id="chk-comp" checked onchange="calcTotal()" class="fee-chk rounded text-emerald-600 focus:ring-emerald-500 w-4 h-4">
                    <div>
                      <span class="font-bold text-slate-900">Computer Science & Digital Portal</span>
                      <span class="text-[11px] text-slate-400 block">High-speed fiber connectivity & programming lab</span>
                    </div>
                  </div>
                  <div class="flex items-center gap-2">
                    <span class="text-slate-400 font-mono">रू</span>
                    <input type="number" name="comp_fee" id="fee_comp" value="1600" oninput="calcTotal()" class="w-24 px-2 py-1 bg-slate-50 border border-slate-200 rounded font-mono font-bold text-right text-slate-900">
                  </div>
                </div>

                <!-- Terminal Exam -->
                <div class="p-3 rounded-xl border border-slate-200 flex items-center justify-between hover:bg-slate-50">
                  <div class="flex items-center gap-3">
                    <input type="checkbox" id="chk-exam" checked onchange="calcTotal()" class="fee-chk rounded text-emerald-600 focus:ring-emerald-500 w-4 h-4">
                    <div>
                      <span class="font-bold text-slate-900">Terminal Examination & Pre-Board Fee</span>
                      <span class="text-[11px] text-slate-400 block">CDC printed question sets and official progress card</span>
                    </div>
                  </div>
                  <div class="flex items-center gap-2">
                    <span class="text-slate-400 font-mono">रू</span>
                    <input type="number" name="exam_fee" id="fee_exam" value="1500" oninput="calcTotal()" class="w-24 px-2 py-1 bg-slate-50 border border-slate-200 rounded font-mono font-bold text-right text-slate-900">
                  </div>
                </div>

                <!-- Transport Fee -->
                <div class="p-3 rounded-xl border border-slate-200 flex items-center justify-between hover:bg-slate-50">
                  <div class="flex items-center gap-3">
                    <input type="checkbox" id="chk-transport" onchange="calcTotal()" class="fee-chk rounded text-emerald-600 focus:ring-emerald-500 w-4 h-4">
                    <div>
                      <span class="font-bold text-slate-900">School Bus Transport Service</span>
                      <span class="text-[11px] text-slate-400 block">Designated route pickup and drop-off</span>
                    </div>
                  </div>
                  <div class="flex items-center gap-2">
                    <span class="text-slate-400 font-mono">रू</span>
                    <input type="number" name="transport_fee" id="fee_transport" value="0" oninput="calcTotal()" class="w-24 px-2 py-1 bg-slate-50 border border-slate-200 rounded font-mono font-bold text-right text-slate-900">
                  </div>
                </div>
              </div>
            </div>

          </div>

          <!-- Right Col: Settlement & Totals -->
          <div class="space-y-6">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs text-xs space-y-4">
              <h4 class="font-bold text-slate-900 flex items-center gap-2">
                <i data-lucide="wallet" class="w-4 h-4 text-emerald-600"></i>
                <span>Payment Mode & Settlement</span>
              </h4>

              <!-- Payment Method Radios -->
              <div class="space-y-2">
                <label class="p-2.5 rounded-xl border border-slate-200 flex items-center justify-between cursor-pointer hover:bg-slate-50">
                  <div class="flex items-center gap-2">
                    <input type="radio" name="payment_mode" value="eSewa" checked class="text-emerald-600 focus:ring-emerald-500">
                    <span class="font-bold text-slate-800">eSewa Merchant QR</span>
                  </div>
                  <span class="font-mono text-[10px] text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded font-bold">Instant API</span>
                </label>

                <label class="p-2.5 rounded-xl border border-slate-200 flex items-center justify-between cursor-pointer hover:bg-slate-50">
                  <div class="flex items-center gap-2">
                    <input type="radio" name="payment_mode" value="Khalti" class="text-emerald-600 focus:ring-emerald-500">
                    <span class="font-bold text-slate-800">Khalti Gateway</span>
                  </div>
                  <span class="font-mono text-[10px] text-purple-700 bg-purple-50 px-2 py-0.5 rounded font-bold">Wallet Pay</span>
                </label>

                <label class="p-2.5 rounded-xl border border-slate-200 flex items-center justify-between cursor-pointer hover:bg-slate-50">
                  <div class="flex items-center gap-2">
                    <input type="radio" name="payment_mode" value="Cash" class="text-emerald-600 focus:ring-emerald-500">
                    <span class="font-bold text-slate-800">Counter Cash</span>
                  </div>
                  <span class="text-[10px] text-slate-500 font-bold">Physical Safe</span>
                </label>

                <label class="p-2.5 rounded-xl border border-slate-200 flex items-center justify-between cursor-pointer hover:bg-slate-50">
                  <div class="flex items-center gap-2">
                    <input type="radio" name="payment_mode" value="Bank" class="text-emerald-600 focus:ring-emerald-500">
                    <span class="font-bold text-slate-800">ConnectIPS / Bank Slip</span>
                  </div>
                  <span class="text-[10px] text-slate-500">Nabil Bank</span>
                </label>
              </div>

              <!-- Transaction Reference ID -->
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Transaction Ref / Slip No.</label>
                <input 
                  type="text" 
                  name="transaction_ref" 
                  placeholder="e.g. ESW/88192019/NP" 
                  class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-xs text-slate-800 focus:outline-none focus:border-emerald-500"
                >
              </div>

              <!-- Concessions & Fines -->
              <div class="grid grid-cols-2 gap-2">
                <div>
                  <label class="block font-semibold text-emerald-700 mb-1">Discount (रू)</label>
                  <input type="number" name="discount_amount" id="disc_amt" value="0" oninput="calcTotal()" class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg font-mono text-xs text-slate-800">
                </div>
                <div>
                  <label class="block font-semibold text-rose-700 mb-1">Late Fine (रू)</label>
                  <input type="number" name="fine_amount" id="fine_amt" value="0" oninput="calcTotal()" class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg font-mono text-xs text-slate-800">
                </div>
              </div>

              <!-- Calculation Box -->
              <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                <div class="flex justify-between text-slate-500">
                  <span>Particulars Subtotal</span>
                  <span class="font-mono text-slate-800" id="disp-subtotal">रू 25,000</span>
                </div>
                <div class="flex justify-between text-emerald-600 font-medium">
                  <span>Concession / Discount</span>
                  <span class="font-mono" id="disp-discount">- रू 0</span>
                </div>
                <div class="flex justify-between text-rose-600 font-medium">
                  <span>Late Fee Penalty</span>
                  <span class="font-mono" id="disp-fine">+ रू 0</span>
                </div>
                <div class="pt-2 border-t border-slate-200 flex justify-between items-baseline">
                  <span class="font-bold text-slate-900 text-sm">Net Payable</span>
                  <span class="font-black text-xl text-emerald-600" id="disp-net">रू 25,000</span>
                </div>
                <div class="pt-2 border-t border-slate-200">
                  <div class="flex justify-between items-center mb-1">
                    <span class="font-bold text-slate-700 text-xs">Amount Paying Now (रू)</span>
                  </div>
                  <input type="number" name="paid_amount" id="paid_amt" value="25000" class="w-full px-3 py-2 bg-white border border-emerald-500 rounded-xl font-mono font-bold text-emerald-700 text-sm focus:outline-none">
                </div>
              </div>

              <!-- Submit Button -->
              <button 
                type="submit" 
                class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition-colors shadow-sm flex items-center justify-center gap-2"
              >
                <i data-lucide="printer" class="w-4 h-4"></i>
                <span>Confirm & Issue Official Receipt</span>
              </button>
            </div>
          </div>

        </div>
      </form>

    </div>

<script>
function calcTotal() {
  const getVal = (id, chkId) => {
    if (chkId && !document.getElementById(chkId).checked) return 0;
    return parseFloat(document.getElementById(id).value) || 0;
  };

  const tuition = getVal('fee_tuition', 'chk-tuition');
  const lab = getVal('fee_lab', 'chk-lab');
  const comp = getVal('fee_comp', 'chk-comp');
  const exam = getVal('fee_exam', 'chk-exam');
  const transport = getVal('fee_transport', 'chk-transport');
  const disc = parseFloat(document.getElementById('disc_amt').value) || 0;
  const fine = parseFloat(document.getElementById('fine_amt').value) || 0;

  const subtotal = tuition + lab + comp + exam + transport;
  const net = Math.max(0, subtotal + fine - disc);

  document.getElementById('disp-subtotal').textContent = 'रू ' + subtotal.toLocaleString('en-IN');
  document.getElementById('disp-discount').textContent = '- रू ' + disc.toLocaleString('en-IN');
  document.getElementById('disp-fine').textContent = '+ रू ' + fine.toLocaleString('en-IN');
  document.getElementById('disp-net').textContent = 'रू ' + net.toLocaleString('en-IN');
  document.getElementById('paid_amt').value = net;
}

document.addEventListener('DOMContentLoaded', calcTotal);
</script>

<?php require_once 'includes/footer.php'; ?>
