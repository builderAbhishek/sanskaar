<?php
// school/fee-collection.php - School Fee POS Counter & Collection System
session_start();
require_once 'includes/db.php';
school_auth_check();

$schoolId = get_school_id();
$activeNav = 'fee-collection';
$pageTitle = 'Fee Collection POS';
$breadcrumb = 'Finance & Fees';

$studentIdParam = (int)($_GET['studentId'] ?? 0);

// POST Handler: Collect Fee
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        school_flash('error', 'Security validation failed (Invalid CSRF).');
        school_redirect('fee-collection.php');
    }

    if ($action === 'collect_fee') {
        $studentId = (int)($_POST['student_id'] ?? 0);
        $quarter = trim($_POST['quarter'] ?? 'Quarter 2 (Shrawan - Ashwin 2083)');
        $tuitionFee = (float)($_POST['tuition_fee'] ?? 18000);
        $transportFee = (float)($_POST['transport_fee'] ?? 4500);
        $labFee = (float)($_POST['lab_fee'] ?? 2000);
        $activityFee = (float)($_POST['activity_fee'] ?? 1500);
        $discount = (float)($_POST['discount'] ?? 0);
        $fine = (float)($_POST['fine'] ?? 0);
        $amountPaid = (float)($_POST['amount_paid'] ?? 0);
        $paymentMode = trim($_POST['payment_mode'] ?? 'Cash Counter');
        $transactionId = trim($_POST['transaction_id'] ?? '');

        $totalAmount = $tuitionFee + $transportFee + $labFee + $activityFee;
        $netPayable = $totalAmount - $discount + $fine;

        if ($studentId > 0 && $amountPaid > 0) {
            try {
                // Generate invoice & receipt numbers
                $invNo = 'INV-2083-' . rand(1000, 9999);
                $recNo = 'REC-2083-' . rand(1000, 9999);
                $paymentDate = date('Y-m-d');
                $status = ($amountPaid >= $netPayable) ? 'Paid' : 'Partial';

                $stmt = $pdo->prepare("
                    INSERT INTO fee_invoices (
                        school_id, student_id, invoice_no, receipt_no, quarter,
                        tuition_fee, transport_fee, lab_fee, activity_fee, total_amount,
                        discount, fine, net_payable, paid_amount, payment_mode,
                        transaction_id, payment_date, status
                    ) VALUES (
                        ?, ?, ?, ?, ?,
                        ?, ?, ?, ?, ?,
                        ?, ?, ?, ?, ?,
                        ?, ?, ?
                    )
                ");
                $stmt->execute([
                    $schoolId, $studentId, $invNo, $recNo, $quarter,
                    $tuitionFee, $transportFee, $labFee, $activityFee, $totalAmount,
                    $discount, $fine, $netPayable, $amountPaid, $paymentMode,
                    $transactionId ?: ($paymentMode . '/' . rand(100000, 999999)), $paymentDate, $status
                ]);

                // Update student fee status & due balance
                $remainingDue = max(0, $netPayable - $amountPaid);
                $upStmt = $pdo->prepare("UPDATE students SET fee_status = ?, fee_due = ? WHERE id = ? AND school_id = ?");
                $upStmt->execute([$status, $remainingDue, $studentId, $schoolId]);

                school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Collected fee रू " . number_format($amountPaid) . " for student ID #$studentId via $paymentMode ($recNo)", 'Finance');
                school_flash('success', "Payment of रू " . number_format($amountPaid) . " successfully recorded! Receipt No: $recNo");
                school_redirect("fee-receipt.php?invoiceNo=" . urlencode($invNo));

            } catch (\PDOException $e) {
                school_flash('error', "Database error recording fee: " . $e->getMessage());
            }
        } else {
            school_flash('error', "Please select a student and enter a valid paid amount.");
        }
    }
}

// Fetch all students for dropdown
$studentsStmt = $pdo->prepare("SELECT id, name, roll_no, class_name, section_name, student_code, fee_due, fee_status FROM students WHERE school_id = ? ORDER BY name ASC");
$studentsStmt->execute([$schoolId]);
$studentsList = $studentsStmt->fetchAll();

// Pre-selected student
$selectedStudent = null;
if ($studentIdParam > 0) {
    foreach ($studentsList as $st) {
        if ((int)$st['id'] === $studentIdParam) {
            $selectedStudent = $st;
            break;
        }
    }
}
if (!$selectedStudent && !empty($studentsList)) {
    $selectedStudent = $studentsList[0];
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-5xl mx-auto w-full">
      
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Fee Collection POS Counter</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Instant Tax Receipt & Digital Gateway Clearance</p>
        </div>
        <div class="flex items-center gap-2">
          <a href="fees.php" class="px-3 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="list" class="w-4 h-4 text-slate-400"></i>
            <span>View Fee Ledger</span>
          </a>
          <a href="fee-structure.php" class="px-3 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="settings" class="w-4 h-4 text-slate-400"></i>
            <span>Fee Structures</span>
          </a>
        </div>
      </div>

      <!-- POS Terminal Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        
        <!-- Left: Student Selection & Dues Summary -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-5">
          <h3 class="text-sm font-bold text-slate-900 pb-2 border-b border-slate-100 flex items-center gap-2">
            <i data-lucide="user" class="w-4 h-4 text-[#E8752F]"></i>
            <span>Select Payer Student</span>
          </h3>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Search or Select Student</label>
            <select id="studentSelect" onchange="window.location.href='fee-collection.php?studentId=' + this.value" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-[#E8752F]">
              <?php foreach ($studentsList as $st): ?>
                <option value="<?php echo $st['id']; ?>" <?php echo ($selectedStudent && $selectedStudent['id'] == $st['id']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($st['name']); ?> (Roll: <?php echo $st['roll_no']; ?> • <?php echo htmlspecialchars($st['class_name']); ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <?php if ($selectedStudent): ?>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 space-y-2 text-xs">
              <div class="flex justify-between">
                <span class="text-slate-400">Student Code:</span>
                <span class="font-mono font-bold text-slate-800"><?php echo htmlspecialchars($selectedStudent['student_code']); ?></span>
              </div>
              <div class="flex justify-between">
                <span class="text-slate-400">Class & Section:</span>
                <span class="font-bold text-slate-800"><?php echo htmlspecialchars($selectedStudent['class_name'] . ' - ' . $selectedStudent['section_name']); ?></span>
              </div>
              <div class="flex justify-between">
                <span class="text-slate-400">Current Balance:</span>
                <span class="font-black <?php echo ($selectedStudent['fee_status'] === 'Paid') ? 'text-emerald-600' : 'text-rose-600'; ?>">
                  रू <?php echo number_format($selectedStudent['fee_due']); ?>
                </span>
              </div>
              <div class="flex justify-between">
                <span class="text-slate-400">Fee Status:</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold <?php echo ($selectedStudent['fee_status'] === 'Paid') ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'; ?>">
                  <?php echo htmlspecialchars($selectedStudent['fee_status']); ?>
                </span>
              </div>
            </div>
          <?php endif; ?>

          <div class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-[11px] text-amber-800 flex items-start gap-2">
            <i data-lucide="info" class="w-4 h-4 shrink-0 text-amber-600 mt-0.5"></i>
            <span>All collections generate an official VAT/PAN compliant educational receipt in Nepali Rupees (NPR).</span>
          </div>
        </div>

        <!-- Right: POS Fee Calculation & Billing Form -->
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
          <h3 class="text-sm font-bold text-slate-900 pb-2 border-b border-slate-100 mb-4 flex items-center justify-between">
            <span>Bill Particulars & Payment Gateway</span>
            <span class="text-[11px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded">eSewa • Khalti • Cash</span>
          </h3>

          <form method="POST" action="fee-collection.php" class="space-y-4 text-xs">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="action" value="collect_fee">
            <input type="hidden" name="student_id" value="<?php echo $selectedStudent['id'] ?? 1; ?>">

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Fee Term / Quarter *</label>
              <select name="quarter" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="Quarter 2 (Shrawan - Ashwin 2083)">Quarter 2 (Shrawan - Ashwin 2083 B.S.)</option>
                <option value="Quarter 3 (Kartik - Poush 2083)">Quarter 3 (Kartik - Poush 2083 B.S.)</option>
                <option value="Quarter 4 (Magh - Chaitra 2083)">Quarter 4 (Magh - Chaitra 2083 B.S.)</option>
                <option value="Quarter 1 (Baishakh - Ashadh 2083)">Quarter 1 (Baishakh - Ashadh 2083 B.S.)</option>
              </select>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Tuition Fee (रू)</label>
                <input type="number" id="inp_tuition" name="tuition_fee" value="18000" oninput="calcTotal()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono">
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Transport (रू)</label>
                <input type="number" id="inp_transport" name="transport_fee" value="4500" oninput="calcTotal()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono">
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Science Lab (रू)</label>
                <input type="number" id="inp_lab" name="lab_fee" value="2000" oninput="calcTotal()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono">
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Activity/ECA (रू)</label>
                <input type="number" id="inp_activity" name="activity_fee" value="1500" oninput="calcTotal()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono">
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-100">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Scholarship / Discount (रू)</label>
                <input type="number" id="inp_discount" name="discount" value="1000" oninput="calcTotal()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-emerald-600 font-bold">
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Late Fine / Penalty (रू)</label>
                <input type="number" id="inp_fine" name="fine" value="0" oninput="calcTotal()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-rose-600 font-bold">
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Net Payable Amount</label>
                <input type="text" id="inp_net" readonly value="रू 25,000" class="w-full px-3 py-2 bg-orange-50 border border-orange-200 rounded-xl font-mono font-black text-[#E8752F]">
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-100">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Payment Mode *</label>
                <select name="payment_mode" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                  <option value="eSewa Wallet (Digital Pay)">eSewa Wallet (Digital Pay)</option>
                  <option value="Khalti Wallet">Khalti Wallet</option>
                  <option value="Cash Counter">Cash at Counter</option>
                  <option value="ConnectIPS / Bank Transfer">ConnectIPS / Bank Deposit</option>
                </select>
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Transaction Ref / Txn ID</label>
                <input type="text" name="transaction_id" placeholder="e.g. ESEWA-99218274" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono">
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Amount Collecting Now (रू) *</label>
                <input type="number" id="inp_paying" name="amount_paid" value="25000" required class="w-full px-3 py-2 bg-white border-2 border-emerald-500 rounded-xl font-mono font-bold text-slate-900 text-sm focus:outline-none">
              </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
              <button type="button" onclick="window.location.reload()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold">
                Reset
              </button>
              <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold transition-all shadow-md flex items-center gap-2">
                <i data-lucide="check-circle" class="w-4 h-4"></i>
                <span>Complete Transaction & Print Receipt</span>
              </button>
            </div>
          </form>
        </div>

      </div>

    </div>

    <script>
      function calcTotal() {
        const tuition = parseFloat(document.getElementById('inp_tuition').value) || 0;
        const transport = parseFloat(document.getElementById('inp_transport').value) || 0;
        const lab = parseFloat(document.getElementById('inp_lab').value) || 0;
        const act = parseFloat(document.getElementById('inp_activity').value) || 0;
        const disc = parseFloat(document.getElementById('inp_discount').value) || 0;
        const fine = parseFloat(document.getElementById('inp_fine').value) || 0;

        const total = (tuition + transport + lab + act) - disc + fine;
        document.getElementById('inp_net').value = 'रू ' + total.toLocaleString('en-IN');
        document.getElementById('inp_paying').value = total;
      }
    </script>
<?php require_once 'includes/footer.php'; ?>
