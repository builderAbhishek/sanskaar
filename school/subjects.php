<?php
// school/subjects.php - Curriculum Subjects & Course Codes
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'subjects';
$pageTitle = 'Curriculum Subjects & Course Codes';
$breadcrumb = 'Academics';

// POST: Add Subject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_subject') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('subjects.php');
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
            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Added curriculum subject: $code - $name", 'Academics');
            school_flash('success', "Subject '$name' ($code) added to curriculum successfully.");
        } catch (\Exception $e) {
            school_flash('error', 'Error creating subject: ' . $e->getMessage());
        }
    } else {
        school_flash('error', 'Please fill in all required fields.');
    }
    school_redirect('subjects.php');
}

// POST: Delete Subject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_subject') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('subjects.php');
    }
    $subId = (int)($_POST['subject_id'] ?? 0);
    if ($subId) {
        $stmt = $pdo->prepare("DELETE FROM subjects WHERE id = ? AND school_id = ?");
        $stmt->execute([$subId, $schoolId]);
        school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Deleted subject #$subId", 'Academics');
        school_flash('success', 'Subject removed from curriculum.');
    }
    school_redirect('subjects.php');
}

// Query classes for filter
$classes = $pdo->prepare("SELECT id, name, wing FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$classes->execute([$schoolId]);
$classList = $classes->fetchAll();

$selectedClass = isset($_GET['class_id']) && $_GET['class_id'] !== '' ? (int)$_GET['class_id'] : null;
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT s.*, c.name as class_name, c.wing as class_wing
    FROM subjects s
    JOIN classes c ON s.class_id = c.id
    WHERE s.school_id = ?
";
$params = [$schoolId];

if ($selectedClass) {
    $sql .= " AND s.class_id = ?";
    $params[] = $selectedClass;
}
if (!empty($search)) {
    $sql .= " AND (s.name LIKE ? OR s.subject_code LIKE ? OR s.nepali_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY c.numeric_order ASC, s.subject_code ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$subjects = $stmt->fetchAll();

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_subjects">Curriculum Subjects & Course Codes</h1>
          <p class="text-xs text-slate-500 mt-1">Nepal Curriculum Development Centre (CDC) & NEB Standards</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addSubjectModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Add Subject</span>
          </button>
        </div>
      </div>

      <!-- Filters -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6">
        <form method="GET" class="flex flex-col sm:flex-row items-center gap-3">
          <div class="relative flex-1 w-full">
            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search subject code, English or Nepali title..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          </div>
          <div class="w-full sm:w-64">
            <select name="class_id" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
              <option value="">All Classes</option>
              <?php foreach ($classList as $c): ?>
                <option value="<?php echo $c['id']; ?>" <?php echo $selectedClass === (int)$c['id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['wing']); ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php if (!empty($search) || $selectedClass): ?>
            <a href="subjects.php" class="px-3 py-2 text-xs font-medium text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Subjects Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Subject Code</th>
                <th class="py-3 px-4 font-semibold">Subject Name (Eng & Nep)</th>
                <th class="py-3 px-3 font-semibold">Class / Wing</th>
                <th class="py-3 px-3 font-semibold">Classification</th>
                <th class="py-3 px-3 font-semibold">Credit Hours</th>
                <th class="py-3 px-3 font-semibold">Theory / Practical</th>
                <th class="py-3 px-3 font-semibold">Theory Cutoff</th>
                <th class="py-3 px-4 font-semibold text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (empty($subjects)): ?>
                <tr>
                  <td colspan="8" class="py-8 text-center text-slate-400">No subjects found for this selection.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($subjects as $sub): ?>
                  <tr class="hover:bg-slate-50/70">
                    <td class="py-3 px-4 font-mono font-bold text-slate-800">
                      <?php echo htmlspecialchars($sub['subject_code']); ?>
                    </td>
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($sub['name']); ?></div>
                      <?php if (!empty($sub['nepali_name'])): ?>
                        <div class="text-[11px] text-slate-400"><?php echo htmlspecialchars($sub['nepali_name']); ?></div>
                      <?php endif; ?>
                    </td>
                    <td class="py-3 px-3">
                      <div class="font-medium text-slate-800"><?php echo htmlspecialchars($sub['class_name']); ?></div>
                      <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($sub['class_wing']); ?></div>
                    </td>
                    <td class="py-3 px-3">
                      <?php if ($sub['is_optional']): ?>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Optional</span>
                      <?php else: ?>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">Compulsory</span>
                      <?php endif; ?>
                    </td>
                    <td class="py-3 px-3 font-semibold text-slate-800">
                      <?php echo htmlspecialchars($sub['credit_hours']); ?> CH
                    </td>
                    <td class="py-3 px-3 font-mono text-slate-600">
                      <?php echo (int)$sub['theory_full_marks']; ?> TH + <?php echo (int)$sub['practical_full_marks']; ?> PR
                    </td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-bold text-[10px]">
                        Pass: <?php echo (int)$sub['theory_cutoff']; ?>/<?php echo (int)$sub['theory_full_marks']; ?> (35%)
                      </span>
                    </td>
                    <td class="py-3 px-4 text-right">
                      <div class="flex items-center justify-end gap-2">
                        <a href="marks-entry.php?class_id=<?php echo $sub['class_id']; ?>&subject_id=<?php echo $sub['id']; ?>" class="text-xs font-bold text-[#E8752F] hover:underline">Marks Entry</a>
                        <form method="POST" onsubmit="return confirm('Remove this subject from curriculum?');" class="inline">
                          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                          <input type="hidden" name="action" value="delete_subject">
                          <input type="hidden" name="subject_id" value="<?php echo $sub['id']; ?>">
                          <button type="submit" class="text-slate-400 hover:text-rose-600 p-1">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<!-- Add Subject Modal -->
<div id="addSubjectModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <h3 class="font-black text-slate-900 text-base">Add Curriculum Subject</h3>
      <button onclick="document.getElementById('addSubjectModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="add_subject">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Target Class *</label>
        <select name="class_id" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          <?php foreach ($classList as $c): ?>
            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['wing']); ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Subject Code * (e.g. MTH-103)</label>
          <input type="text" name="subject_code" required placeholder="003 / MTH-103" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Credit Hours</label>
          <input type="number" step="0.5" name="credit_hours" value="4.0" min="1" max="10" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Subject Name (English) *</label>
        <input type="text" name="name" required placeholder="Compulsory Mathematics" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Subject Name (Nepali)</label>
        <input type="text" name="nepali_name" placeholder="अनिवार्य गणित" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div class="grid grid-cols-3 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Theory Marks</label>
          <input type="number" name="theory_full_marks" value="75" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Practical Marks</label>
          <input type="number" name="practical_full_marks" value="25" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Pass Cutoff (TH)</label>
          <input type="number" name="theory_cutoff" value="27" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div class="flex items-center gap-2">
        <input type="checkbox" id="is_optional" name="is_optional" class="rounded text-[#E8752F] focus:ring-[#E8752F]">
        <label for="is_optional" class="text-xs font-medium text-slate-700">This is an Optional / Elective Subject</label>
      </div>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('addSubjectModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Save Subject</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>