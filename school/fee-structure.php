<?php
// school/fee-structure.php - Institutional Fee Structure & Rates
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'fee-structure';
$pageTitle = 'Institutional Fee Structure';
$breadcrumb = 'Finance & Fees';

// POST: Update Class Tuition Fee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_class_fee') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('fee-structure.php');
    }

    $classId = (int)($_POST['class_id'] ?? 0);
    $tuitionFee = (float)($_POST['tuition_fee'] ?? 0);

    if ($classId && $tuitionFee > 0) {
        $stmt = $pdo->prepare("UPDATE classes SET tuition_fee = ? WHERE id = ? AND school_id = ?");
        $stmt->execute([$tuitionFee, $classId, $schoolId]);
        school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Updated tuition fee for Class #$classId to NPR $tuitionFee", 'Finance');
        school_flash('success', "Class tuition fee updated successfully.");
    }
    school_redirect('fee-structure.php');
}

// Fetch classes
$classes = $pdo->prepare("SELECT * FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$classes->execute([$schoolId]);
$classList = $classes->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_fee_structure">Institutional Fee Structure</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Approved Tuition, Lab & Transportation Fees (NPR / रू)</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="window.print()" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
            <span>Print Official Brochure</span>
          </button>
        </div>
      </div>

      <!-- Class-wise Fee Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden mb-6">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Academic Monthly & Quarterly Fee Heads</h3>
          <span class="text-xs text-[#E8752F] font-bold">Session 2083-84 BS</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Grade Level / Cohort</th>
                <th class="py-3 px-3 font-semibold">Wing</th>
                <th class="py-3 px-3 font-semibold">Quarterly Tuition (NPR)</th>
                <th class="py-3 px-3 font-semibold">Science & Lab</th>
                <th class="py-3 px-3 font-semibold">Computer & IT</th>
                <th class="py-3 px-3 font-semibold">Total Quarterly (NPR)</th>
                <th class="py-3 px-4 font-semibold text-right">Edit Rate</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
              <?php foreach ($classList as $c): 
                $tuition = (float)$c['tuition_fee'];
                $lab = strpos($c['name'], 'Science') !== false || strpos($c['name'], '10') !== false ? 2500.00 : 1000.00;
                $comp = 1500.00;
                $tot = $tuition + $lab + $comp;
              ?>
                <tr class="hover:bg-slate-50 <?php echo strpos($c['name'], '10') !== false ? 'bg-orange-50/20' : ''; ?>">
                  <td class="py-3 px-4 font-sans font-bold text-slate-900"><?php echo htmlspecialchars($c['name']); ?></td>
                  <td class="py-3 px-3 font-sans text-slate-500"><?php echo htmlspecialchars($c['wing']); ?></td>
                  <td class="py-3 px-3 font-bold text-slate-900">रू <?php echo number_format($tuition, 2); ?></td>
                  <td class="py-3 px-3">रू <?php echo number_format($lab, 2); ?></td>
                  <td class="py-3 px-3">रू <?php echo number_format($comp, 2); ?></td>
                  <td class="py-3 px-3 font-bold text-emerald-600 font-sans">रू <?php echo number_format($tot, 2); ?></td>
                  <td class="py-3 px-4 text-right font-sans">
                    <button onclick="editFee(<?php echo $c['id']; ?>, '<?php echo htmlspecialchars($c['name']); ?>', <?php echo $tuition; ?>)" class="text-xs font-bold text-[#E8752F] hover:underline">
                      Edit Fee
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<!-- Edit Fee Modal -->
<div id="editFeeModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-xl border border-slate-200">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 class="font-black text-slate-900 text-sm">Update Tuition Fee</h3>
      <button onclick="document.getElementById('editFeeModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
    <form method="POST" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="update_class_fee">
      <input type="hidden" id="modalClassId" name="class_id" value="">
      <div>
        <label id="modalClassName" class="block text-xs font-bold text-slate-700 mb-1"></label>
        <div class="relative">
          <span class="absolute left-3 top-1/2 -translate-y-1/2 font-bold text-xs text-slate-400">रू</span>
          <input type="number" step="100" id="modalTuition" name="tuition_fee" required class="w-full pl-8 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('editFeeModal').classList.add('hidden')" class="px-3 py-1.5 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Cancel</button>
        <button type="submit" class="px-3 py-1.5 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Save Rate</button>
      </div>
    </form>
  </div>
</div>

<script>
function editFee(classId, className, currentFee) {
  document.getElementById('modalClassId').value = classId;
  document.getElementById('modalClassName').innerText = className + ' Quarterly Fee (NPR)';
  document.getElementById('modalTuition').value = currentFee;
  document.getElementById('editFeeModal').classList.remove('hidden');
}
</script>

<?php require_once 'includes/footer.php'; ?>