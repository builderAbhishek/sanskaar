<?php
// accountant/discounts.php - Scholarships & Fee Concession Registry
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'discounts';
$pageTitle = 'Scholarships & Concessions';
$breadcrumb = 'Finance';

// Handle POST: Add new discount
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_discount') {
    enforce_financial_write('Add Student Discount');

    if (!verify_csrf()) {
        accountant_flash('error', 'Security token expired.');
        accountant_redirect('discounts.php');
    }

    $studentId = (int)($_POST['student_id'] ?? 0);
    $studentName = sanitize_input($_POST['student_name'] ?? '');
    $className = sanitize_input($_POST['class_name'] ?? 'General');
    $discountType = sanitize_input($_POST['discount_type'] ?? 'Merit Scholarship');
    $code = sanitize_input($_POST['code'] ?? 'SCHOLAR10');
    $percentage = (float)($_POST['percentage'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $reason = sanitize_input($_POST['reason'] ?? 'Approved concession');
    $approvedBy = sanitize_input($_POST['approved_by'] ?? 'Dr. Ram Bahadur Thapa (Principal)');

    if ($studentId > 0 && (!empty($percentage) || !empty($amount))) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO fee_discounts (school_id, student_id, student_name, class_name, discount_type, code, percentage, amount, reason, approved_by, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')
            ");
            $stmt->execute([$schoolId, $studentId, $studentName, $className, $discountType, $code, $percentage, $amount, $reason, $approvedBy]);

            accountant_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Allocated {$discountType} to {$studentName}", 'Finance', 'SUCCESS');
            accountant_flash('success', "Scholarship successfully granted to {$studentName}.");
        } catch (\Exception $e) {
            accountant_flash('error', 'Database Error: ' . $e->getMessage());
        }
    } else {
        accountant_flash('error', 'Please select a student and specify percentage or amount.');
    }
    accountant_redirect('discounts.php');
}

// Handle Revoke
if (isset($_GET['revoke_id'])) {
    $revId = (int)$_GET['revoke_id'];
    try {
        $stmt = $pdo->prepare("UPDATE fee_discounts SET status = 'Revoked' WHERE id = ? AND school_id = ?");
        $stmt->execute([$revId, $schoolId]);
        accountant_flash('success', 'Concession successfully revoked.');
    } catch (\Exception $e) {}
    accountant_redirect('discounts.php');
}

// Fetch Discounts
$discounts = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM fee_discounts WHERE school_id = ? ORDER BY id DESC");
    $stmt->execute([$schoolId]);
    $discounts = $stmt->fetchAll();
} catch (\Exception $e) {}

// Active Students for allocation modal
$students = [];
try {
    $stmt = $pdo->prepare("SELECT id, name, student_code, roll_no, class_name, section_name FROM students WHERE school_id = ? AND status = 'Active' ORDER BY class_name ASC, roll_no ASC");
    $stmt->execute([$schoolId]);
    $students = $stmt->fetchAll();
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Scholarships & Concessions</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Merit Scholarships, Sibling & Need-Based Concessions</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('modal-add-discount').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Allocate Scholarship</span>
          </button>
        </div>
      </div>

      <!-- Discounts Summary Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Active Recipients</span>
          <div class="text-2xl font-black text-slate-900 mt-2"><?php echo count($discounts); ?> Students</div>
          <span class="text-[11px] text-emerald-600 font-bold">Approved Institutional Waivers</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Merit Quota Allocation</span>
          <div class="text-2xl font-black text-emerald-600 mt-2">10% - 15%</div>
          <span class="text-[11px] text-slate-400">Class Toppers & Olympiad Winners</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Approval Authority</span>
          <div class="text-2xl font-black text-slate-900 mt-2">Principal & SMC</div>
          <span class="text-[11px] text-slate-400">School Management Committee verified</span>
        </div>
      </div>

      <!-- Discounts Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Approved Scholarships & Concessions</h3>
          <span class="text-xs text-slate-400">Fiscal Session 2083-84</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Student Name</th>
                <th class="py-3 px-3 font-semibold">Class</th>
                <th class="py-3 px-3 font-semibold">Scholarship Type</th>
                <th class="py-3 px-3 font-semibold">Promo / Code</th>
                <th class="py-3 px-3 font-semibold">Concession Value</th>
                <th class="py-3 px-4 font-semibold">Justification / Remarks</th>
                <th class="py-3 px-3 font-semibold">Approved By</th>
                <th class="py-3 px-3 font-semibold">Status</th>
                <th class="py-3 px-4 font-semibold text-right">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($discounts)): ?>
                <?php foreach ($discounts as $d): ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-bold text-slate-900">
                      <?php echo htmlspecialchars($d['student_name']); ?>
                    </td>
                    <td class="py-3 px-3 text-slate-600 font-medium">
                      <?php echo htmlspecialchars($d['class_name']); ?>
                    </td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800">
                        <?php echo htmlspecialchars($d['discount_type']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-slate-700">
                      <?php echo htmlspecialchars($d['code'] ?? 'MERIT'); ?>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-emerald-600">
                      <?php 
                        if ((float)$d['percentage'] > 0) echo htmlspecialchars($d['percentage']) . '% Off';
                        else echo format_npr((float)$d['amount']);
                      ?>
                    </td>
                    <td class="py-3 px-4 text-slate-500">
                      <?php echo htmlspecialchars($d['reason']); ?>
                    </td>
                    <td class="py-3 px-3 text-slate-700">
                      <?php echo htmlspecialchars($d['approved_by']); ?>
                    </td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo ($d['status'] === 'Active') ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'; ?>">
                        <?php echo htmlspecialchars($d['status']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 text-right">
                      <?php if ($d['status'] === 'Active'): ?>
                        <a href="discounts.php?revoke_id=<?php echo $d['id']; ?>" onclick="return confirm('Revoke scholarship for <?php echo htmlspecialchars($d['student_name']); ?>?');" class="text-xs text-rose-600 font-bold hover:underline">
                          Revoke
                        </a>
                      <?php else: ?>
                        <span class="text-slate-400 text-xs">--</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="9" class="py-12 text-center text-slate-400">
                    No scholarships or concessions recorded.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<!-- Add Discount Modal -->
<div id="modal-add-discount" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <h3 class="font-bold text-slate-900 text-sm">Allocate Student Scholarship</h3>
      <button onclick="document.getElementById('modal-add-discount').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="discounts.php" class="space-y-3 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="add_discount">

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Select Student</label>
        <select name="student_id" id="disc_stu_sel" onchange="updateStudentInfo(this)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
          <?php foreach ($students as $stu): ?>
            <option value="<?php echo $stu['id']; ?>" data-name="<?php echo htmlspecialchars($stu['name']); ?>" data-class="<?php echo htmlspecialchars($stu['class_name'] . ' ' . $stu['section_name']); ?>">
              <?php echo htmlspecialchars($stu['name']); ?> (<?php echo htmlspecialchars($stu['class_name']); ?> - Roll #<?php echo $stu['roll_no']; ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <input type="hidden" name="student_name" id="disc_stu_name" value="<?php echo htmlspecialchars($students[0]['name'] ?? ''); ?>">
        <input type="hidden" name="class_name" id="disc_class_name" value="<?php echo htmlspecialchars(($students[0]['class_name'] ?? '') . ' ' . ($students[0]['section_name'] ?? '')); ?>">
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Scholarship / Concession Type</label>
        <select name="discount_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
          <option value="Merit Scholarship">Merit Scholarship (Class Top 3 Rank)</option>
          <option value="Sibling Concession">Sibling Concession (15% on Tuition)</option>
          <option value="Need-based Scholarship">Need-based / EWS Concession</option>
          <option value="Martyr / Armed Forces Quota">Martyr / Armed Forces Quota</option>
          <option value="Sports & Extracurricular Excellence">Sports & Extracurricular Excellence</option>
        </select>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Percentage (% Off)</label>
          <input type="number" name="percentage" value="10" min="0" max="100" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Coupon / Code</label>
          <input type="text" name="code" value="MERIT10" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono uppercase">
        </div>
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Justification & SMC Minute Ref</label>
        <textarea name="reason" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" placeholder="e.g. Achieved GPA 3.96 in First Terminal Exam..."></textarea>
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Approved Authority</label>
        <input type="text" name="approved_by" value="Dr. Ram Bahadur Thapa (Principal)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
      </div>

      <div class="pt-2 flex justify-end gap-2">
        <button type="button" onclick="document.getElementById('modal-add-discount').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold">
          Confirm Grant
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function updateStudentInfo(sel) {
  const opt = sel.options[sel.selectedIndex];
  document.getElementById('disc_stu_name').value = opt.getAttribute('data-name');
  document.getElementById('disc_class_name').value = opt.getAttribute('data-class');
}
</script>

<?php require_once 'includes/footer.php'; ?>
