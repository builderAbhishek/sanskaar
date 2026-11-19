<?php
// school/homework.php - Homework & Daily Tasks
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'homework';
$pageTitle = 'Homework & Daily Tasks';
$breadcrumb = 'Academics';

// POST: Assign Homework
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_homework') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('homework.php');
    }

    $classId = (int)($_POST['class_id'] ?? 13);
    $sectionId = (int)($_POST['section_id'] ?? 1);
    $subjectName = trim($_POST['subject_name'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $teacherName = trim($_POST['teacher_name'] ?? ($_SESSION['staff_name'] ?? 'Faculty'));
    $assignedDate = trim($_POST['assigned_date'] ?? date('Y-m-d'));
    $dueDate = trim($_POST['due_date'] ?? date('Y-m-d', strtotime('+3 days')));
    $code = 'HW-' . rand(100, 999);

    if (!empty($title) && !empty($subjectName)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO homework (school_id, homework_code, class_id, section_id, class_name, subject_name, title, description, teacher_name, assigned_date, due_date, total_students, submitted_count, pending_count, status)
                VALUES (?, ?, ?, ?, 'Class 10-A (SEE)', ?, ?, ?, ?, ?, ?, 42, 0, 42, 'Active')
            ");
            $stmt->execute([$schoolId, $code, $classId, $sectionId, $subjectName, $title, $description, $teacherName, $assignedDate, $dueDate]);
            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Assigned homework: $title ($subjectName)", 'Academics');
            school_flash('success', "Homework '$title' assigned successfully.");
        } catch (\Exception $e) {
            school_flash('error', 'Error assigning homework: ' . $e->getMessage());
        }
    } else {
        school_flash('error', 'Please provide title and subject.');
    }
    school_redirect('homework.php');
}

// POST: Toggle Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('homework.php');
    }
    $hwId = (int)($_POST['homework_id'] ?? 0);
    $newStatus = $_POST['new_status'] === 'Evaluated' ? 'Evaluated' : 'Active';
    if ($hwId) {
        $stmt = $pdo->prepare("UPDATE homework SET status = ? WHERE id = ? AND school_id = ?");
        $stmt->execute([$newStatus, $hwId, $schoolId]);
        school_flash('success', "Homework marked as $newStatus.");
    }
    school_redirect('homework.php');
}

// Query classes & subjects
$classes = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$classes->execute([$schoolId]);
$classList = $classes->fetchAll();

$subjects = $pdo->prepare("SELECT DISTINCT name FROM subjects WHERE school_id = ? ORDER BY name ASC");
$subjects->execute([$schoolId]);
$subjectList = $subjects->fetchAll();

$teacherList = [];
try {
    $teachers = $pdo->prepare("
        SELECT name FROM teachers WHERE school_id = ? AND status = 'Active'
        UNION
        SELECT name FROM principals WHERE school_id = ? AND status = 'Active'
        ORDER BY name ASC
    ");
    $teachers->execute([$schoolId, $schoolId]);
    $teacherList = $teachers->fetchAll();
} catch (Exception $e) {}

if (empty($teacherList)) {
    try {
        $teachers = $pdo->prepare("SELECT name FROM staff_members WHERE school_id = ? AND role IN ('Teacher', 'Principal') ORDER BY name ASC");
        $teachers->execute([$schoolId]);
        $teacherList = $teachers->fetchAll();
    } catch (Exception $e) {}
}

// Filter
$statusFilter = trim($_GET['status'] ?? '');
$search = trim($_GET['search'] ?? '');

$sql = "SELECT * FROM homework WHERE school_id = ?";
$params = [$schoolId];

if (!empty($statusFilter)) {
    $sql .= " AND status = ?";
    $params[] = $statusFilter;
}
if (!empty($search)) {
    $sql .= " AND (title LIKE ? OR subject_name LIKE ? OR teacher_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$homeworkList = $stmt->fetchAll();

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_homework">Homework & Daily Tasks</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Daily Assignment & Evaluation Tracker</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addHwModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Assign Homework</span>
          </button>
        </div>
      </div>

      <!-- Filters -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6">
        <form method="GET" class="flex flex-col sm:flex-row items-center gap-3">
          <div class="relative flex-1 w-full">
            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search homework title, subject, or assigned faculty..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          </div>
          <div class="w-full sm:w-48">
            <select name="status" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
              <option value="">All Statuses</option>
              <option value="Active" <?php echo $statusFilter === 'Active' ? 'selected' : ''; ?>>Active Only</option>
              <option value="Evaluated" <?php echo $statusFilter === 'Evaluated' ? 'selected' : ''; ?>>Evaluated</option>
            </select>
          </div>
          <?php if (!empty($search) || !empty($statusFilter)): ?>
            <a href="homework.php" class="px-3 py-2 text-xs font-medium text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Homework Cards Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <?php if (empty($homeworkList)): ?>
          <div class="col-span-2 bg-white p-12 rounded-2xl border border-slate-200/80 text-center text-slate-400">
            <i data-lucide="book-open" class="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
            <p>No homework tasks found matching your filters.</p>
          </div>
        <?php else: ?>
          <?php foreach ($homeworkList as $hw): ?>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-3 flex flex-col justify-between">
              <div>
                <div class="flex items-center justify-between mb-2">
                  <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200">
                    <?php echo htmlspecialchars($hw['subject_name']); ?>
                  </span>
                  <span class="text-xs font-bold <?php echo $hw['status'] === 'Evaluated' ? 'text-emerald-600' : 'text-rose-600'; ?>">
                    <?php echo $hw['status'] === 'Evaluated' ? '✓ Evaluated' : 'Due: ' . htmlspecialchars($hw['due_date']); ?>
                  </span>
                </div>

                <h3 class="text-sm font-bold text-slate-900"><?php echo htmlspecialchars($hw['title']); ?></h3>
                <p class="text-xs text-slate-600 leading-relaxed mt-1">
                  <?php echo nl2br(htmlspecialchars($hw['description'])); ?>
                </p>
              </div>

              <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Teacher: <strong><?php echo htmlspecialchars($hw['teacher_name']); ?></strong></span>
                <div class="flex items-center gap-3">
                  <span class="text-emerald-600 font-bold"><?php echo (int)$hw['submitted_count']; ?> / <?php echo (int)$hw['total_students']; ?> Submitted</span>
                  <form method="POST" class="inline">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="homework_id" value="<?php echo $hw['id']; ?>">
                    <input type="hidden" name="new_status" value="<?php echo $hw['status'] === 'Active' ? 'Evaluated' : 'Active'; ?>">
                    <button type="submit" class="text-[11px] font-bold text-[#E8752F] hover:underline">
                      <?php echo $hw['status'] === 'Active' ? 'Mark Evaluated' : 'Reopen'; ?>
                    </button>
                  </form>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

    </div>

<!-- Add Homework Modal -->
<div id="addHwModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <h3 class="font-black text-slate-900 text-base">Assign Homework Task</h3>
      <button onclick="document.getElementById('addHwModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="add_homework">
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Target Class *</label>
          <select name="class_id" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
            <?php foreach ($classList as $c): ?>
              <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Subject *</label>
          <input type="text" name="subject_name" required placeholder="e.g. Compulsory Mathematics" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Homework Title / Chapter *</label>
        <input type="text" name="title" required placeholder="e.g. Chapter 4 Quadratic Equations Problem Set" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Detailed Instructions / CDC Questions</label>
        <textarea name="description" rows="3" placeholder="Solve exercise 4.2 in school registers..." class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]"></textarea>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Faculty In-Charge</label>
          <select name="teacher_name" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
            <?php foreach ($teacherList as $t): ?>
              <option value="<?php echo htmlspecialchars($t['name']); ?>"><?php echo htmlspecialchars($t['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Due Date</label>
          <input type="date" name="due_date" value="<?php echo date('Y-m-d', strtotime('+2 days')); ?>" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('addHwModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Publish Homework</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>