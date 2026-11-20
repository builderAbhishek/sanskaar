<?php
// accountant/fee-structure.php - Institutional Fee Structure & Transportation Tiers
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'fee-structure';
$pageTitle = 'Institutional Fee Structure';
$breadcrumb = 'Finance';

// Handle POST: Add or Update Class Fee Structure
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_fee_structure') {
    enforce_financial_write('Save Fee Structure');

    if (!verify_csrf()) {
        accountant_flash('error', 'Security token expired.');
        accountant_redirect('fee-structure.php');
    }

    $classId = (int)($_POST['class_id'] ?? 1);
    $className = sanitize_input($_POST['class_name'] ?? '');
    $monthlyTuition = (float)($_POST['monthly_tuition'] ?? 0);
    $quarterlyTuition = (float)($_POST['quarterly_tuition'] ?? ($monthlyTuition * 3));
    $labFee = (float)($_POST['lab_fee'] ?? 0);
    $compFee = (float)($_POST['comp_fee'] ?? 0);
    $examFee = (float)($_POST['exam_fee'] ?? 0);
    $sportsFee = (float)($_POST['sports_fee'] ?? 0);
    $totalQuarterly = $quarterlyTuition + $labFee + $compFee + $examFee + $sportsFee;

    if (!empty($className)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO fee_structures (school_id, class_id, class_name, monthly_tuition, quarterly_tuition, lab_fee, computer_fee, exam_fee, sports_fee, total_quarterly, academic_session)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '2083-84 BS')
                ON DUPLICATE KEY UPDATE 
                    class_name = VALUES(class_name),
                    monthly_tuition = VALUES(monthly_tuition),
                    quarterly_tuition = VALUES(quarterly_tuition),
                    lab_fee = VALUES(lab_fee),
                    computer_fee = VALUES(computer_fee),
                    exam_fee = VALUES(exam_fee),
                    sports_fee = VALUES(sports_fee),
                    total_quarterly = VALUES(total_quarterly)
            ");
            $stmt->execute([$schoolId, $classId, $className, $monthlyTuition, $quarterlyTuition, $labFee, $compFee, $examFee, $sportsFee, $totalQuarterly]);

            accountant_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Updated Fee Structure for {$className} (Total: NPR {$totalQuarterly})", 'Finance', 'SUCCESS');
            accountant_flash('success', "Fee structure for {$className} successfully saved.");
        } catch (\Exception $e) {
            accountant_flash('error', 'Database Error: ' . $e->getMessage());
        }
    } else {
        accountant_flash('error', 'Please provide a valid class name.');
    }
    accountant_redirect('fee-structure.php');
}

// Fetch Fee Structures
$structures = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM fee_structures WHERE school_id = ? ORDER BY class_id ASC, id ASC");
    $stmt->execute([$schoolId]);
    $structures = $stmt->fetchAll();
} catch (\Exception $e) {}

// Fetch active classes for dropdown
$classes = [];
try {
    $stmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC, id ASC");
    $stmt->execute([$schoolId]);
    $classes = $stmt->fetchAll();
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Institutional Fee Structure</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Approved Tuition, Lab & Transportation Fees (NPR / रू)</p>
        </div>
        <div class="flex items-center gap-2 no-print">
          <button onclick="document.getElementById('modal-add-structure').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Configure Grade Fee</span>
          </button>
          <button onclick="window.print()" class="px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
            <span>Print Official Brochure</span>
          </button>
        </div>
      </div>

      <!-- Class-wise Fee Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden printable-area">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Academic Monthly & Quarterly Fee Heads</h3>
          <span class="text-xs text-emerald-700 font-bold bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
            Approved Session 2083-84 BS
          </span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Grade Level / Cohort</th>
                <th class="py-3 px-3 font-semibold">Monthly Tuition</th>
                <th class="py-3 px-3 font-semibold">Quarterly Tuition</th>
                <th class="py-3 px-3 font-semibold">Science & Lab</th>
                <th class="py-3 px-3 font-semibold">Computer & IT</th>
                <th class="py-3 px-3 font-semibold">Exam & Test</th>
                <th class="py-3 px-4 font-semibold text-right">Quarterly Total (NPR)</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
              <?php if (!empty($structures)): ?>
                <?php foreach ($structures as $st): ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-sans font-bold text-slate-900">
                      <?php echo htmlspecialchars($st['class_name']); ?>
                    </td>
                    <td class="py-3 px-3">
                      <?php echo format_npr((float)$st['monthly_tuition']); ?>
                    </td>
                    <td class="py-3 px-3 font-bold text-slate-900">
                      <?php echo format_npr((float)$st['quarterly_tuition']); ?>
                    </td>
                    <td class="py-3 px-3">
                      <?php echo ((float)$st['lab_fee'] > 0) ? format_npr((float)$st['lab_fee']) : '<span class="text-slate-400">--</span>'; ?>
                    </td>
                    <td class="py-3 px-3">
                      <?php echo ((float)$st['computer_fee'] > 0) ? format_npr((float)$st['computer_fee']) : '<span class="text-slate-400">--</span>'; ?>
                    </td>
                    <td class="py-3 px-3">
                      <?php echo ((float)$st['exam_fee'] > 0) ? format_npr((float)$st['exam_fee']) : '<span class="text-slate-400">--</span>'; ?>
                    </td>
                    <td class="py-3 px-4 text-right font-bold text-emerald-600 font-sans text-sm">
                      <?php echo format_npr((float)$st['total_quarterly']); ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7" class="py-12 text-center text-slate-400 font-sans">
                    No fee structures defined yet.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Transportation & Policies Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        
        <!-- Transportation Routes -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs text-xs space-y-3">
          <h4 class="font-bold text-slate-900 flex items-center gap-2">
            <i data-lucide="bus" class="w-4 h-4 text-emerald-600"></i>
            <span>School Bus Transportation Tiers (Monthly NPR)</span>
          </h4>
          <div class="space-y-2">
            <div class="flex justify-between p-2.5 rounded-xl bg-slate-50">
              <span class="font-medium text-slate-800">Route 1: Chabahil / Gaushala / Mitrapark</span>
              <span class="font-mono font-bold text-slate-900">रू 2,200 / mo</span>
            </div>
            <div class="flex justify-between p-2.5 rounded-xl bg-slate-50">
              <span class="font-medium text-slate-800">Route 2: Kalanki / Balkhu / Kuleshwor</span>
              <span class="font-mono font-bold text-slate-900">रू 2,800 / mo</span>
            </div>
            <div class="flex justify-between p-2.5 rounded-xl bg-slate-50">
              <span class="font-medium text-slate-800">Route 3: Koteshwor / Baneshwor / Tinkune</span>
              <span class="font-mono font-bold text-slate-900">रू 2,600 / mo</span>
            </div>
            <div class="flex justify-between p-2.5 rounded-xl bg-emerald-50/60 border border-emerald-200/60">
              <span class="font-bold text-slate-900">Route 4: Maharajgunj / Baluwatar / Lazimpat</span>
              <span class="font-mono font-bold text-emerald-700">रू 2,500 / mo</span>
            </div>
          </div>
        </div>

        <!-- Payment Deadlines & Policies -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs text-xs space-y-3">
          <h4 class="font-bold text-slate-900 flex items-center gap-2">
            <i data-lucide="calendar" class="w-4 h-4 text-emerald-600"></i>
            <span>Payment Schedule & Late Policies</span>
          </h4>
          <div class="space-y-2 text-slate-600">
            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
              <span class="font-bold text-slate-800 block">Due Date: 15th of Every Nepali Month</span>
              <span class="text-[11px] text-slate-500">Fees payable via eSewa, Khalti or school cash counter.</span>
            </div>
            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
              <span class="font-bold text-slate-800 block">Late Fee Fine: 5% Surcharge</span>
              <span class="text-[11px] text-slate-500">Applied automatically if fee remains unsettled after 25th of the billing month.</span>
            </div>
            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
              <span class="font-bold text-slate-800 block">Sibling Concession: 15% on Tuition</span>
              <span class="text-[11px] text-slate-500">Applicable to younger sibling enrolled simultaneously.</span>
            </div>
          </div>
        </div>

      </div>

    </div>

<!-- Add Fee Structure Modal -->
<div id="modal-add-structure" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <h3 class="font-bold text-slate-900 text-sm">Configure Grade Fee Schedule</h3>
      <button onclick="document.getElementById('modal-add-structure').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="fee-structure.php" class="space-y-3 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="save_fee_structure">

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Select Academic Class</label>
        <select name="class_id" id="modal_class_select" onchange="updateModalClassName(this)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
          <?php foreach ($classes as $c): ?>
            <option value="<?php echo $c['id']; ?>" data-name="<?php echo htmlspecialchars($c['name']); ?>">
              <?php echo htmlspecialchars($c['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
        <input type="hidden" name="class_name" id="modal_class_name" value="<?php echo htmlspecialchars($classes[0]['name'] ?? 'Class'); ?>">
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Monthly Tuition (रू)</label>
          <input type="number" name="monthly_tuition" value="6500" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Quarterly Tuition (रू)</label>
          <input type="number" name="quarterly_tuition" value="19500" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono">
        </div>
      </div>

      <div class="grid grid-cols-3 gap-2">
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Science Lab</label>
          <input type="number" name="lab_fee" value="2400" class="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg font-mono">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Computer IT</label>
          <input type="number" name="comp_fee" value="1600" class="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg font-mono">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Exam & Test</label>
          <input type="number" name="exam_fee" value="1500" class="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg font-mono">
        </div>
      </div>

      <div class="pt-2 flex justify-end gap-2">
        <button type="button" onclick="document.getElementById('modal-add-structure').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold">
          Save Fee Schedule
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function updateModalClassName(sel) {
  const opt = sel.options[sel.selectedIndex];
  document.getElementById('modal_class_name').value = opt.getAttribute('data-name');
}
</script>

<?php require_once 'includes/footer.php'; ?>
