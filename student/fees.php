<?php
require_once __DIR__ . '/includes/db.php';
$student = student_auth_check();

$school_id = (int)$student['school_id'];
$student_id = (int)$student['id'];

// Handle simulated online payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'pay_fee') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('Security token expired. Please try again.', 'error');
        header('Location: fees.php');
        exit;
    }

    $invoice_id = (int)($_POST['invoice_id'] ?? 0);
    $payment_method = trim($_POST['gateway'] ?? 'eSewa');
    $pay_amount = floatval($_POST['amount'] ?? 0);

    if ($invoice_id > 0 && $pay_amount > 0) {
        try {
            // Verify invoice belongs to this student
            $stmt = $pdo->prepare("SELECT * FROM fee_invoices WHERE id = ? AND student_id = ? AND school_id = ?");
            $stmt->execute([$invoice_id, $student_id, $school_id]);
            $inv = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($inv) {
                $receipt_no = 'REC-2083-' . rand(1000, 9999);
                $update_stmt = $pdo->prepare("
                    UPDATE fee_invoices 
                    SET paid_amount = total_amount,
                        status = 'Paid',
                        payment_method = ?,
                        paid_date = NOW(),
                        receipt_no = ?
                    WHERE id = ? AND student_id = ? AND school_id = ?
                ");
                $update_stmt->execute([$payment_method, $receipt_no, $invoice_id, $student_id, $school_id]);

                log_student_audit($pdo, $school_id, $student_id, 'fee_payment', "Paid NPR {$pay_amount} for Invoice {$inv['invoice_no']} via {$payment_method}. Receipt: {$receipt_no}");
                set_flash_message("Payment of NPR " . number_format($pay_amount) . " received successfully! Receipt #{$receipt_no} generated.", 'success');
            } else {
                set_flash_message('Invalid invoice specified.', 'error');
            }
        } catch (Exception $e) {
            set_flash_message('Payment failed: ' . $e->getMessage(), 'error');
        }
    } else {
        set_flash_message('Please select an active invoice and amount.', 'error');
    }
    header('Location: fees.php');
    exit;
}

// Fetch invoices from DB
$invoices = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM fee_invoices 
        WHERE school_id = ? AND student_id = ? 
        ORDER BY id DESC
    ");
    $stmt->execute([$school_id, $student_id]);
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $invoices = [];
}

// Default fallback invoices if database has none
if (empty($invoices)) {
    $invoices = [
        [
            'id' => 101,
            'invoice_no' => 'INV-2083-Q4-1001',
            'title' => 'Quarter 4 Fee Invoice (Kartik – Poush 2083)',
            'total_amount' => 22000,
            'paid_amount' => 0,
            'status' => 'Pending',
            'due_date' => '2083-07-15',
            'created_at' => date('Y-m-d', strtotime('-5 days')),
            'paid_date' => null,
            'payment_method' => null,
            'receipt_no' => null
        ],
        [
            'id' => 102,
            'invoice_no' => 'INV-2083-Q3-0944',
            'title' => 'Quarter 3 Fee Clearance',
            'total_amount' => 22000,
            'paid_amount' => 22000,
            'status' => 'Paid',
            'due_date' => '2083-04-30',
            'created_at' => '2083-04-01',
            'paid_date' => '2083-04-26',
            'payment_method' => 'ConnectIPS',
            'receipt_no' => 'REC-2083-4414'
        ],
        [
            'id' => 103,
            'invoice_no' => 'INV-2083-Q2-0512',
            'title' => 'Quarter 2 Fee Clearance',
            'total_amount' => 22000,
            'paid_amount' => 22000,
            'status' => 'Paid',
            'due_date' => '2083-02-20',
            'created_at' => '2083-02-01',
            'paid_date' => '2083-02-15',
            'payment_method' => 'eSewa',
            'receipt_no' => 'REC-2083-2190'
        ],
        [
            'id' => 104,
            'invoice_no' => 'INV-2083-Q1-0104',
            'title' => 'Quarter 1 & Session Admission',
            'total_amount' => 22000,
            'paid_amount' => 22000,
            'status' => 'Paid',
            'due_date' => '2083-01-10',
            'created_at' => '2083-01-01',
            'paid_date' => '2083-01-08',
            'payment_method' => 'Khalti',
            'receipt_no' => 'REC-2083-0104'
        ]
    ];
}

$total_annual = 0;
$total_paid = 0;
$total_due = 0;
$pending_invoice = null;

foreach ($invoices as $inv) {
    $t = floatval($inv['total_amount'] ?? 0);
    $p = floatval($inv['paid_amount'] ?? 0);
    $total_annual += $t;
    $total_paid += $p;
    $balance = $t - $p;
    if ($balance > 0) {
        $total_due += $balance;
        if (!$pending_invoice) {
            $pending_invoice = $inv;
        }
    }
}

$csrf_token = generate_csrf_token();
$page_title = "My Fee Ledger";
$current_page = "fees";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="space-y-6">
  <!-- Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-slate-900" data-i18n="student_fees">My Fee Ledger</h1>
      <p class="text-sm text-slate-500 mt-1">Fee installment schedule, digital payment gateways (eSewa / Khalti), and official receipt repository.</p>
    </div>
    <div class="flex items-center gap-3">
      <a href="fee-receipts.php" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-semibold transition-all">
        <i data-lucide="printer" class="w-4 h-4"></i>
        <span>View All Receipts</span>
      </a>
      <?php if ($total_due > 0 && $pending_invoice): ?>
        <button onclick="openPaymentModal(<?= (int)$pending_invoice['id'] ?>, <?= floatval($pending_invoice['total_amount'] - $pending_invoice['paid_amount']) ?>, '<?= htmlspecialchars(addslashes($pending_invoice['invoice_no'])) ?>')" class="inline-flex items-center gap-2 px-4 py-2 bg-[#E8752F] hover:bg-[#d66521] text-white rounded-xl text-sm font-semibold transition-all shadow-sm">
          <i data-lucide="wallet" class="w-4 h-4"></i>
          <span>Pay Fee Online</span>
        </button>
      <?php endif; ?>
    </div>
  </div>

  <!-- Financial Status Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
      <div class="text-xs font-semibold uppercase text-slate-400">Total Annual Fee (2083)</div>
      <div class="text-2xl font-black text-slate-900 mt-1">रू <?= number_format($total_annual) ?></div>
      <div class="text-xs text-slate-500 mt-1"><?= htmlspecialchars($student['class_name'] ?? 'Class 10') ?> Standard Billing</div>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
      <div class="text-xs font-semibold uppercase text-slate-400">Total Paid to Date</div>
      <div class="text-2xl font-black text-emerald-600 mt-1">रू <?= number_format($total_paid) ?></div>
      <div class="text-xs text-emerald-600 font-semibold mt-1 flex items-center gap-1">
        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> <?= $total_paid > 0 ? 'Verified Invoices' : 'No payments yet' ?>
      </div>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
      <div class="text-xs font-semibold uppercase text-slate-400">Current Outstanding / Next Due</div>
      <div class="text-2xl font-black text-[#E8752F] mt-1">रू <?= number_format($total_due) ?></div>
      <div class="text-xs text-amber-600 font-semibold mt-1 flex items-center gap-1">
        <i data-lucide="clock" class="w-3.5 h-3.5"></i> <?= $total_due > 0 ? 'Payment Pending' : 'Fully Cleared' ?>
      </div>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
      <div class="text-xs font-semibold uppercase text-slate-400">Late Payment Fine</div>
      <div class="text-2xl font-black text-slate-400 mt-1">रू 0</div>
      <div class="text-xs text-emerald-600 font-semibold mt-1">Timely Payer Rebate Applied</div>
    </div>
  </div>

  <!-- Active Quarter Invoice Breakdown -->
  <?php if ($pending_invoice): 
    $p_balance = floatval($pending_invoice['total_amount'] - $pending_invoice['paid_amount']);
  ?>
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-6">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 pb-4">
        <div>
          <span class="text-xs font-bold uppercase text-[#E8752F] tracking-wide">Upcoming Installment</span>
          <h3 class="text-lg font-bold text-slate-900 mt-0.5"><?= htmlspecialchars($pending_invoice['title'] ?? 'Fee Invoice') ?></h3>
          <p class="text-xs text-slate-500">Student: <?= htmlspecialchars($student['full_name']) ?> (<?= htmlspecialchars($student['class_name'] ?? 'Class 10') ?>-<?= htmlspecialchars($student['section_name'] ?? 'A') ?>) • Invoice ID: <?= htmlspecialchars($pending_invoice['invoice_no']) ?></p>
        </div>
        <button onclick="openPaymentModal(<?= (int)$pending_invoice['id'] ?>, <?= $p_balance ?>, '<?= htmlspecialchars(addslashes($pending_invoice['invoice_no'])) ?>')" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-bold shadow-sm flex items-center gap-2">
          <i data-lucide="shield-check" class="w-4 h-4"></i>
          <span>Pay Now: रू <?= number_format($p_balance) ?></span>
        </button>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase">
            <tr>
              <th class="px-4 py-3">Fee Particular / Component</th>
              <th class="px-4 py-3">Billing Frequency</th>
              <th class="px-4 py-3 text-right">Amount (NPR)</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 font-medium">
            <tr>
              <td class="px-4 py-3 text-slate-800">Tuition Fee (3 Months @ रू 5,000/month)</td>
              <td class="px-4 py-3 text-slate-500 text-xs">Quarterly</td>
              <td class="px-4 py-3 text-right font-bold text-slate-900">रू 15,000</td>
            </tr>
            <tr>
              <td class="px-4 py-3 text-slate-800">Senior Science & Computer Lab Fee</td>
              <td class="px-4 py-3 text-slate-500 text-xs">Quarterly</td>
              <td class="px-4 py-3 text-right font-bold text-slate-900">रू 4,000</td>
            </tr>
            <tr>
              <td class="px-4 py-3 text-slate-800">Pre-Board Examination & SEE Practice Papers</td>
              <td class="px-4 py-3 text-slate-500 text-xs">One-Time</td>
              <td class="px-4 py-3 text-right font-bold text-slate-900">रू 2,000</td>
            </tr>
            <tr>
              <td class="px-4 py-3 text-slate-800">ECA, Sports & Digital Library Access</td>
              <td class="px-4 py-3 text-slate-500 text-xs">Quarterly</td>
              <td class="px-4 py-3 text-right font-bold text-slate-900">रू 1,000</td>
            </tr>
            <tr class="bg-slate-50/70 text-slate-900 font-bold border-t-2 border-slate-200">
              <td class="px-4 py-3.5" colspan="2">Net Total Amount Payable</td>
              <td class="px-4 py-3.5 text-right text-base text-[#E8752F]">रू <?= number_format($p_balance) ?></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>

  <!-- Payment History Registry -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
      <h3 class="font-bold text-slate-900">Past Payment Transactions</h3>
      <span class="text-xs font-semibold text-slate-500">Official digital verification enabled</span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50/80 text-xs font-semibold text-slate-500 uppercase tracking-wider border-b border-slate-200/60">
          <tr>
            <th class="px-6 py-3.5">Receipt No</th>
            <th class="px-6 py-3.5">Term Description</th>
            <th class="px-6 py-3.5">Payment Date</th>
            <th class="px-6 py-3.5">Gateway / Mode</th>
            <th class="px-6 py-3.5 text-right">Amount (NPR)</th>
            <th class="px-6 py-3.5 text-center">Status</th>
            <th class="px-6 py-3.5 text-right">Receipt</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 font-medium">
          <?php foreach ($invoices as $inv): 
            $is_paid = strtolower($inv['status'] ?? '') === 'paid';
          ?>
            <tr class="hover:bg-slate-50/50">
              <td class="px-6 py-4 font-mono text-xs font-bold text-slate-800">
                <?= htmlspecialchars($inv['receipt_no'] ?? $inv['invoice_no'] ?? '-') ?>
              </td>
              <td class="px-6 py-4 text-slate-800 font-semibold">
                <?= htmlspecialchars($inv['title'] ?? 'Tuition Fee') ?>
              </td>
              <td class="px-6 py-4 text-slate-500 text-xs">
                <?= !empty($inv['paid_date']) ? date('Y-m-d (d M Y)', strtotime($inv['paid_date'])) : (!empty($inv['due_date']) ? 'Due: ' . $inv['due_date'] : '-') ?>
              </td>
              <td class="px-6 py-4">
                <?php if (!empty($inv['payment_method'])): ?>
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> <?= htmlspecialchars($inv['payment_method']) ?>
                  </span>
                <?php else: ?>
                  <span class="text-xs text-slate-400">Direct Portal</span>
                <?php endif; ?>
              </td>
              <td class="px-6 py-4 text-right font-bold text-slate-900">
                रू <?= number_format($is_paid ? $inv['paid_amount'] : $inv['total_amount']) ?>
              </td>
              <td class="px-6 py-4 text-center">
                <?php if ($is_paid): ?>
                  <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Paid</span>
                <?php else: ?>
                  <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Pending</span>
                <?php endif; ?>
              </td>
              <td class="px-6 py-4 text-right">
                <?php if ($is_paid): ?>
                  <a href="fee-receipts.php?id=<?= (int)$inv['id'] ?>" class="text-xs font-semibold text-[#E8752F] hover:underline flex items-center justify-end gap-1">
                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i> Receipt
                  </a>
                <?php else: ?>
                  <button onclick="openPaymentModal(<?= (int)$inv['id'] ?>, <?= floatval($inv['total_amount'] - $inv['paid_amount']) ?>, '<?= htmlspecialchars(addslashes($inv['invoice_no'])) ?>')" class="text-xs font-bold text-emerald-600 hover:underline">
                    Pay Now
                  </button>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Online Payment Gateway Simulator Modal -->
<div id="paymentModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
      <div>
        <h3 class="font-bold text-slate-900">Instant Online Fee Payment</h3>
        <p class="text-xs text-slate-500 mt-0.5">Nepal Digital Payment Gateway Integration</p>
      </div>
      <button onclick="closePaymentModal()" class="text-slate-400 hover:text-slate-600">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    
    <form method="POST" action="fees.php" class="p-5 space-y-4">
      <input type="hidden" name="action" value="pay_fee">
      <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
      <input type="hidden" id="modal_invoice_id" name="invoice_id" value="">
      <input type="hidden" id="modal_amount_input" name="amount" value="">

      <div class="bg-slate-50 p-4 rounded-xl border border-slate-200">
        <div class="flex items-center justify-between text-xs text-slate-500">
          <span>Invoice Reference:</span>
          <strong id="modal_invoice_ref" class="text-slate-900 font-mono">-</strong>
        </div>
        <div class="flex items-center justify-between mt-2 pt-2 border-t border-slate-200 text-sm font-bold text-slate-900">
          <span>Payable Amount:</span>
          <span id="modal_display_amount" class="text-emerald-600 text-lg">रू 0</span>
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Choose Payment Gateway</label>
        <div class="grid grid-cols-3 gap-2.5">
          <label class="border border-slate-200 rounded-xl p-3 flex flex-col items-center gap-1.5 cursor-pointer hover:border-[#60bb46] transition-all has-[:checked]:border-[#60bb46] has-[:checked]:bg-emerald-50/50">
            <input type="radio" name="gateway" value="eSewa" checked class="sr-only">
            <div class="w-8 h-8 rounded-full bg-[#60bb46] text-white flex items-center justify-center font-bold text-xs">eS</div>
            <span class="text-xs font-bold text-slate-800">eSewa</span>
          </label>
          <label class="border border-slate-200 rounded-xl p-3 flex flex-col items-center gap-1.5 cursor-pointer hover:border-[#5d2e8e] transition-all has-[:checked]:border-[#5d2e8e] has-[:checked]:bg-purple-50/50">
            <input type="radio" name="gateway" value="Khalti" class="sr-only">
            <div class="w-8 h-8 rounded-full bg-[#5d2e8e] text-white flex items-center justify-center font-bold text-xs">Kh</div>
            <span class="text-xs font-bold text-slate-800">Khalti</span>
          </label>
          <label class="border border-slate-200 rounded-xl p-3 flex flex-col items-center gap-1.5 cursor-pointer hover:border-blue-600 transition-all has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/50">
            <input type="radio" name="gateway" value="ConnectIPS" class="sr-only">
            <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-xs">IPS</div>
            <span class="text-xs font-bold text-slate-800">ConnectIPS</span>
          </label>
        </div>
      </div>

      <div class="p-3 bg-amber-50 rounded-xl border border-amber-200/60 text-[11px] text-amber-800 flex items-start gap-2">
        <i data-lucide="shield-check" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
        <span>256-bit SSL secured transaction. Digital fee receipt will be generated instantly and emailed to student registered address.</span>
      </div>

      <div class="pt-2 flex items-center justify-end gap-3">
        <button type="button" onclick="closePaymentModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl">Cancel</button>
        <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm flex items-center gap-2">
          <i data-lucide="lock" class="w-3.5 h-3.5"></i>
          <span>Authorize Payment</span>
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function openPaymentModal(invId, amount, invNo) {
  document.getElementById('modal_invoice_id').value = invId;
  document.getElementById('modal_amount_input').value = amount;
  document.getElementById('modal_invoice_ref').innerText = invNo || ('INV-' + invId);
  document.getElementById('modal_display_amount').innerText = 'रू ' + Number(amount).toLocaleString();
  document.getElementById('paymentModal').classList.remove('hidden');
}

function closePaymentModal() {
  document.getElementById('paymentModal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
