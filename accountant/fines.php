<?php
// accountant/fines.php - Late Payment Penalty & Fine Management
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'fines';
$pageTitle = 'Late Fines & Penalties';
$breadcrumb = 'Finance';

// Handle POST: Apply Fine
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply_fine') {
    enforce_financial_write('Apply Late Fine');

    if (!verify_csrf()) {
        accountant_flash('error', 'Security session expired.');
        accountant_redirect('fines.php');
    }

    $studentId = (int)($_POST['student_id'] ?? 0);
    $studentName = sanitize_input($_POST['student_name'] ?? '');
    $invoiceNo = sanitize_input($_POST['invoice_no'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    $reason = sanitize_input($_POST['reason'] ?? 'Late fee penalty');
    $date = date('Y-m-d');

    if ($studentId > 0 && $amount > 0) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO fee_fines (school_id, student_id, student_name, invoice_no, fine_reason, amount, applied_date, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')
            ");
            $stmt->execute([$schoolId, $studentId, $studentName, $invoiceNo, $reason, $amount, $date]);

            // Update invoice fine column if invoice exists
            if (!empty($invoiceNo)) {
                $stmtInv = $pdo->prepare("UPDATE fee_invoices SET fine = fine + ? WHERE school_id = ? AND invoice_no = ?");
                $stmtInv->execute([$amount, $schoolId, $invoiceNo]);
            }

            accountant_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Applied late fine of NPR {$amount} to {$studentName}", 'Finance', 'SUCCESS');
            accountant_flash('success', "Late fine of NPR {$amount} applied to {$studentName}.");
        } catch (\Exception $e) {
            accountant_flash('error', 'Database Error: ' . $e->getMessage());
        }
    } else {
        accountant_flash('error', 'Please enter a valid fine amount.');
    }
    accountant_redirect('fines.php');
}

// Handle Waive Fine
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'waive_fine') {
    enforce_financial_write('Waive Fine');

    if (!verify_csrf()) {
        accountant_flash('error', 'Security session expired.');
        accountant_redirect('fines.php');
    }

    $fineId = (int)($_POST['fine_id'] ?? 0);
    $waiverReason = sanitize_input($_POST['waiver_reason'] ?? 'Discretionary waiver by Chief Accountant');

    if ($fineId > 0) {
        try {
            // Fetch fine info
            $stmt = $pdo->prepare("SELECT * FROM fee_fines WHERE id = ? AND school_id = ? LIMIT 1");
            $stmt->execute([$fineId, $schoolId]);
            $fn = $stmt->fetch();

            if ($fn && $fn['status'] === 'Pending') {
                $stmt = $pdo->prepare("UPDATE fee_fines SET status = 'Waived', waived_by = ?, waiver_reason = ? WHERE id = ? AND school_id = ?");
                $stmt->execute([$_SESSION['staff_name'] ?? 'Chief Accountant', $waiverReason, $fineId, $schoolId]);

                // Deduct fine from invoice if linked
                if (!empty($fn['invoice_no'])) {
                    $stmtInv = $pdo->prepare("UPDATE fee_invoices SET fine = GREATEST(0, fine - ?) WHERE school_id = ? AND invoice_no = ?");
                    $stmtInv->execute([$fn['amount'], $schoolId, $fn['invoice_no']]);
                }

                accountant_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Waived fine #{$fineId} of NPR {$fn['amount']} for {$fn['student_name']}", 'Finance', 'SUCCESS');
                accountant_flash('success', "Fine of NPR {$fn['amount']} successfully waived.");
            }
        } catch (\Exception $e) {
            accountant_flash('error', 'Database Error: ' . $e->getMessage());
        }
    }
    accountant_redirect('fines.php');
}

// Fetch Fine Metrics
$totalFines = 0.0;
$pendingFines = 0.0;
$waivedFines = 0.0;

try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM fee_fines WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $totalFines = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM fee_fines WHERE school_id = ? AND status = 'Pending'");
    $stmt->execute([$schoolId]);
    $pendingFines = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM fee_fines WHERE school_id = ? AND status = 'Waived'");
    $stmt->execute([$schoolId]);
    $waivedFines = (float)$stmt->fetchColumn();
} catch (\Exception $e) {}

// Fetch Fines list
$fines = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM fee_fines WHERE school_id = ? ORDER BY id DESC");
    $stmt->execute([$schoolId]);
    $fines = $stmt->fetchAll();
} catch (\Exception $e) {}

// Overdue students for modal
$overdueStudents = [];
try {
    $stmt = $pdo->prepare("
        SELECT fi.invoice_no, s.id as student_id, s.name as student_name, s.class_name
        FROM fee_invoices fi
        JOIN students s ON s.id = fi.student_id
        WHERE fi.school_id = ? AND fi.status != 'Paid'
        ORDER BY s.name ASC
    ");
    $stmt->execute([$schoolId]);
    $overdueStudents = $stmt->fetchAll();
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Late Fines & Penalties</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Surcharge Policies, Recovery & Authorized Waivers</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('modal-apply-fine').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-rose-600 text-white rounded-xl hover:bg-rose-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="alert-triangle" class="w-4 h-4"></i>
            <span>Assess Late Fine</span>
          </button>
        </div>
      </div>

      <!-- Fines Summary Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Total Fines Assessed</span>
          <div class="text-2xl font-black text-slate-900 mt-2"><?php echo format_npr($totalFines); ?></div>
          <span class="text-[11px] text-slate-400">Total Cumulative Surcharges</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Active Pending Fines</span>
          <div class="text-2xl font-black text-rose-600 mt-2"><?php echo format_npr($pendingFines); ?></div>
          <span class="text-[11px] text-rose-600 font-medium">Awaiting Payment Settlement</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Authorized Waived Fines</span>
          <div class="text-2xl font-black text-emerald-600 mt-2"><?php echo format_npr($waivedFines); ?></div>
          <span class="text-[11px] text-emerald-700 font-bold">Discretionary Relief Granted</span>
        </div>
      </div>

      <!-- Fines Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Late Fine Records</h3>
          <span class="text-xs text-slate-400 font-mono">Policy: 5% Surcharge after 25th BS</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Student Name</th>
                <th class="py-3 px-3 font-semibold">Invoice #</th>
                <th class="py-3 px-4 font-semibold">Fine Justification</th>
                <th class="py-3 px-3 font-semibold text-right">Fine Amount</th>
                <th class="py-3 px-3 font-semibold">Applied Date</th>
                <th class="py-3 px-3 font-semibold">Status</th>
                <th class="py-3 px-4 font-semibold text-right">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($fines)): ?>
                <?php foreach ($fines as $f): 
                  $isPending = ($f['status'] === 'Pending');
                  $badge = $isPending ? 'bg-rose-50 text-rose-700' : (($f['status'] === 'Waived') ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-700');
                ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-bold text-slate-900">
                      <?php echo htmlspecialchars($f['student_name']); ?>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-slate-700">
                      <?php echo htmlspecialchars($f['invoice_no'] ?? '--'); ?>
                    </td>
                    <td class="py-3 px-4 text-slate-600">
                      <?php echo htmlspecialchars($f['fine_reason']); ?>
                      <?php if (!empty($f['waiver_reason'])): ?>
                        <span class="block text-[10px] text-emerald-700 font-medium">Waiver Note: <?php echo htmlspecialchars($f['waiver_reason']); ?></span>
                      <?php endif; ?>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-right text-rose-600 text-sm">
                      <?php echo format_npr((float)$f['amount']); ?>
                    </td>
                    <td class="py-3 px-3 font-mono text-slate-500">
                      <?php echo htmlspecialchars($f['applied_date']); ?>
                    </td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $badge; ?>">
                        <?php echo htmlspecialchars($f['status']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 text-right">
                      <?php if ($isPending): ?>
                        <button onclick="openWaiveModal(<?php echo $f['id']; ?>, '<?php echo htmlspecialchars(addslashes($f['student_name'])); ?>', <?php echo (float)$f['amount']; ?>)" class="text-xs text-emerald-700 font-bold hover:underline">
                          Waive Fine
                        </button>
                      <?php else: ?>
                        <span class="text-slate-400 text-xs">Settled</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7" class="py-12 text-center text-slate-400">
                    No late fines or penalty records found.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<!-- Assess Fine Modal -->
<div id="modal-apply-fine" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <h3 class="font-bold text-slate-900 text-sm">Assess Late Fee Surcharge</h3>
      <button onclick="document.getElementById('modal-apply-fine').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="fines.php" class="space-y-3 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="apply_fine">

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Select Defaulter Student</label>
        <select name="student_id" id="fine_stu_sel" onchange="updateFineStudent(this)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
          <?php foreach ($overdueStudents as $os): ?>
            <option value="<?php echo $os['student_id']; ?>" data-name="<?php echo htmlspecialchars($os['student_name']); ?>" data-inv="<?php echo htmlspecialchars($os['invoice_no']); ?>">
              <?php echo htmlspecialchars($os['student_name']); ?> (<?php echo htmlspecialchars($os['class_name']); ?>) • Inv: <?php echo htmlspecialchars($os['invoice_no']); ?>
            </option>
          <?php endforeach; ?>
        </select>
        <input type="hidden" name="student_name" id="fine_stu_name" value="<?php echo htmlspecialchars($overdueStudents[0]['student_name'] ?? ''); ?>">
        <input type="hidden" name="invoice_no" id="fine_inv_no" value="<?php echo htmlspecialchars($overdueStudents[0]['invoice_no'] ?? ''); ?>">
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Fine Penalty Amount (रू)</label>
        <input type="number" name="amount" value="500" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-sm text-slate-900 font-bold">
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Reason for Late Penalty</label>
        <textarea name="reason" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">Payment delayed past 25th of the billing month (5% late surcharge applied)</textarea>
      </div>

      <div class="pt-2 flex justify-end gap-2">
        <button type="button" onclick="document.getElementById('modal-apply-fine').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold">
          Assess Penalty
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Waive Fine Modal -->
<div id="modal-waive-fine" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <h3 class="font-bold text-slate-900 text-sm">Waive Late Penalty Surcharge</h3>
      <button onclick="document.getElementById('modal-waive-fine').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="fines.php" class="space-y-3 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="waive_fine">
      <input type="hidden" name="fine_id" id="waive_fine_id" value="">

      <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl">
        <span class="text-emerald-800 block font-bold" id="waive_target_text">Student</span>
        <span class="text-xs text-emerald-700" id="waive_amt_text">Penalty: रू 0</span>
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Reason for Administrative Waiver</label>
        <textarea name="waiver_reason" rows="2" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" placeholder="e.g. Granted upon parent medical leave representation..."></textarea>
      </div>

      <div class="pt-2 flex justify-end gap-2">
        <button type="button" onclick="document.getElementById('modal-waive-fine').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold">
          Confirm Waiver
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function updateFineStudent(sel) {
  const opt = sel.options[sel.selectedIndex];
  document.getElementById('fine_stu_name').value = opt.getAttribute('data-name');
  document.getElementById('fine_inv_no').value = opt.getAttribute('data-inv');
}

function openWaiveModal(id, name, amt) {
  document.getElementById('waive_fine_id').value = id;
  document.getElementById('waive_target_text').textContent = 'Waiving penalty for: ' + name;
  document.getElementById('waive_amt_text').textContent = 'Penalty Amount: रू ' + amt.toLocaleString('en-IN');
  document.getElementById('modal-waive-fine').classList.remove('hidden');
}
</script>

<?php require_once 'includes/footer.php'; ?>
