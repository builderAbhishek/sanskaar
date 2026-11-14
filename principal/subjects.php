<?php
// principal/subjects.php - Curriculum Subjects & Course Codes
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'subjects';
$pageTitle = 'Curriculum Subjects & Course Codes';
$breadcrumb = 'Academics';

// POST: Add Subject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_subject') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('subjects.php');
    }

    $classId = (int)($_POST['class_id'] ?? 0);
    $code = trim($_POST['subject_code'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $nepaliName = trim($_POST['nepali_name'] ?? '');
    $creditHours = (float)($_POST['credit_hours'] ?? 4.0);
    $thFull = (int)($_POST['theory_full_marks'] ?? 75);
    $prFull = (int)($_POST['practical_full_marks'] ?? 25);
    $thCutoff = (int)($_POST['theory_cutoff'] ?? 27);
    $isOptional = isset($_POST['is_optional']) ? 1 : 0;

    if ($classId && !empty($code) && !empty($name)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO subjects (school_id, class_id, subject_code, name, nepali_name, credit_hours, theory_cutoff, theory_full_marks, practical_full_marks, is_optional, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')
            ");
            $stmt->execute([$schoolId, $classId, $code, $name, $nepaliName, $creditHours, $thCutoff, $thFull, $prFull, $isOptional]);
            principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Added curriculum subject: $code - $name", 'Academics');
            principal_flash('success', "Subject '$name' ($code) added to curriculum successfully.");
        } catch (\Exception $e) {
            principal_flash('error', 'Error creating subject: ' . $e->getMessage());
        }
    } else {
        principal_flash('error', 'Please fill in all required fields.');
    }
    principal_redirect('subjects.php');
}

// POST: Delete Subject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_subject') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('subjects.php');
    }
    $subId = (int)($_POST['subject_id'] ?? 0);
    if ($subId) {
        $stmt = $pdo->prepare("DELETE FROM subjects WHERE id = ? AND school_id = ?");
        $stmt->execute([$subId, $schoolId]);
        principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Deleted subject #$subId", 'Academics');
        principal_flash('success', 'Subject removed successfully.');
    }
    principal_redirect('subjects.php');
}

// Fetch subjects joined with class
$subjects = [];
try {
    $stmt = $pdo->prepare("
        SELECT sub.*, c.name as class_name, c.wing
        FROM subjects sub
        JOIN classes c ON c.id = sub.class_id
        WHERE sub.school_id = ? AND sub.status = 'Active'
        ORDER BY c.numeric_order ASC, sub.subject_code ASC
    ");
    $stmt->execute([$schoolId]);
    $subjects = $stmt->fetchAll();
} catch (\Exception $e) {}

// Fetch classes for modal
$classes = [];
try {
    $cStmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? AND status = 'Active' ORDER BY numeric_order ASC");
    $cStmt->execute([$schoolId]);
    $classes = $cStmt->fetchAll();
} catch (\Exception $e) {}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full space-y-6">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Curriculum Subjects & Course Codes</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • <?php echo count($subjects); ?> CDC Approved Course Subjects</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addSubjectModal').classList.remove('hidden')" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl text-xs transition-all shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Add Course Subject</span>
          </button>
        </div>
      </div>

      <!-- Subjects Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-200">
              <tr>
                <th class="py-3 px-4">Subject Code</th>
                <th class="py-3 px-4">Subject Name & Details</th>
                <th class="py-3 px-4">Class Allotment</th>
                <th class="py-3 px-4">Credit Hours</th>
                <th class="py-3 px-4">Theory / Practical</th>
                <th class="py-3 px-4">Theory Cutoff</th>
                <th class="py-3 px-4 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($subjects)): ?>
                <?php foreach ($subjects as $sub): ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-mono font-bold text-[#E8752F]"><?php echo htmlspecialchars($sub['subject_code']); ?></td>
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($sub['name']); ?></div>
                      <?php if (!empty($sub['nepali_name'])): ?>
                        <div class="text-[10px] text-slate-400 font-medium"><?php echo htmlspecialchars($sub['nepali_name']); ?></div>
                      <?php endif; ?>
                    </td>
                    <td class="py-3 px-4">
                      <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                        <?php echo htmlspecialchars($sub['class_name']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 font-semibold text-slate-700"><?php echo htmlspecialchars($sub['credit_hours']); ?> CH</td>
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-800"><?php echo htmlspecialchars($sub['theory_full_marks']); ?> TH + <?php echo htmlspecialchars($sub['practical_full_marks']); ?> PR</div>
                      <div class="text-[10px] text-slate-400">Total: <?php echo (int)$sub['theory_full_marks'] + (int)$sub['practical_full_marks']; ?> Marks</div>
                    </td>
                    <td class="py-3 px-4">
                      <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                        Cutoff: <?php echo htmlspecialchars($sub['theory_cutoff']); ?> Marks (35%)
                      </span>
                    </td>
                    <td class="py-3 px-4 text-right">
                      <form method="POST" action="subjects.php" onsubmit="return confirm('Remove subject <?php echo htmlspecialchars($sub['name']); ?>?');" class="inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="delete_subject">
                        <input type="hidden" name="subject_id" value="<?php echo $sub['id']; ?>">
                        <button type="submit" class="text-rose-500 hover:text-rose-700 font-semibold text-[11px]">
                          Remove
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7" class="py-8 text-center text-slate-400">
                    No curriculum subjects found. Add a subject using the button above.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

    <!-- Add Subject Modal -->
    <div id="addSubjectModal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl p-6 max-w-lg w-full space-y-4 shadow-2xl border border-slate-200 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-sm font-bold text-slate-900">Add New Curriculum Course</h3>
          <button type="button" onclick="document.getElementById('addSubjectModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form method="POST" action="subjects.php" class="space-y-3">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="add_subject">

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Target Class *</label>
            <select name="class_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <?php foreach ($classes as $c): ?>
                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">CDC Course Code *</label>
              <input type="text" name="subject_code" required placeholder="e.g. NEP-001" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Subject Name (English) *</label>
              <input type="text" name="name" required placeholder="e.g. Compulsory Science" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">पाठ्यक्रम नाम (नेपालीमा)</label>
              <input type="text" name="nepali_name" placeholder="उदा. अनिवार्य नेपाली" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Credit Hours (CH)</label>
              <input type="number" step="0.5" name="credit_hours" value="4.0" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div class="grid grid-cols-3 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Theory Marks</label>
              <input type="number" name="theory_full_marks" value="75" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Practical Marks</label>
              <input type="number" name="practical_full_marks" value="25" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Pass Cutoff</label>
              <input type="number" name="theory_cutoff" value="27" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <button type="button" onclick="document.getElementById('addSubjectModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold shadow-sm">Save Subject</button>
          </div>
        </form>
      </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
