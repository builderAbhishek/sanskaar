<?php
// school/assignments.php - Projects & Practical Assignments
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'assignments';
$pageTitle = 'Projects & Practical Assignments';
$breadcrumb = 'Academics';

// POST: Create Assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_assignment') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('assignments.php');
    }

    $classId = (int)($_POST['class_id'] ?? 13);
    $subjectName = trim($_POST['subject_name'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $maxMarks = (int)($_POST['max_marks'] ?? 25);
    $dueDate = trim($_POST['due_date'] ?? date('Y-m-d', strtotime('+10 days')));

    if (!empty($title) && !empty($subjectName)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO assignments (school_id, class_id, subject_name, title, description, due_date, max_marks, submissions_count, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'Active')
            ");
            $stmt->execute([$schoolId, $classId, $subjectName, $title, $description, $dueDate, $maxMarks]);
            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Created practical assignment: $title", 'Academics');
            school_flash('success', "Practical assignment '$title' created successfully.");
        } catch (\Exception $e) {
            school_flash('error', 'Error creating assignment: ' . $e->getMessage());
        }
    } else {
        school_flash('error', 'Please fill in title and subject.');
    }
    school_redirect('assignments.php');
}

// POST: Delete Assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_assignment') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('assignments.php');
    }
    $assignId = (int)($_POST['assignment_id'] ?? 0);
    if ($assignId) {
        $stmt = $pdo->prepare("DELETE FROM assignments WHERE id = ? AND school_id = ?");
        $stmt->execute([$assignId, $schoolId]);
        school_flash('success', 'Assignment removed.');
    }
    school_redirect('assignments.php');
}

// Query classes
$classes = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$classes->execute([$schoolId]);
$classList = $classes->fetchAll();

$search = trim($_GET['search'] ?? '');
$sql = "
    SELECT a.*, c.name as class_name
    FROM assignments a
    JOIN classes c ON a.class_id = c.id
    WHERE a.school_id = ?
";
$params = [$schoolId];

if (!empty($search)) {
    $sql .= " AND (a.title LIKE ? OR a.subject_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY a.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$assignments = $stmt->fetchAll();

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_assignments">Projects & Practical Assignments</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • 25-Mark NEB Practical Assessment Projects</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addAssignModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Create Assignment</span>
          </button>
        </div>
      </div>

      <!-- Search -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6">
        <form method="GET" class="flex items-center gap-3">
          <div class="relative flex-1">
            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search project title or subject..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          </div>
          <?php if (!empty($search)): ?>
            <a href="assignments.php" class="px-3 py-2 text-xs font-medium text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Assignments Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3.5 px-4 font-semibold">Project Title</th>
                <th class="py-3.5 px-3 font-semibold">Curriculum Subject</th>
                <th class="py-3.5 px-3 font-semibold">Target Class</th>
                <th class="py-3.5 px-3 font-semibold">Weightage</th>
                <th class="py-3.5 px-3 font-semibold">Submission Deadline</th>
                <th class="py-3.5 px-3 font-semibold">Status</th>
                <th class="py-3.5 px-4 font-semibold text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (empty($assignments)): ?>
                <tr>
                  <td colspan="7" class="py-8 text-center text-slate-400">No project assignments found.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($assignments as $a): ?>
                  <tr class="hover:bg-slate-50">
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($a['title']); ?></div>
                      <div class="text-[11px] text-slate-400"><?php echo htmlspecialchars($a['description']); ?></div>
                    </td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded bg-purple-50 text-purple-700 font-bold text-[10px]">
                        <?php echo htmlspecialchars($a['subject_name']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-3 font-medium text-slate-700">
                      <?php echo htmlspecialchars($a['class_name']); ?>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-slate-800">
                      <?php echo (int)$a['max_marks']; ?> Practical Marks
                    </td>
                    <td class="py-3 px-3 font-semibold text-rose-600">
                      <?php echo htmlspecialchars($a['due_date']); ?>
                    </td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded text-[10px] font-bold <?php echo $a['status'] === 'Graded' ? 'bg-blue-50 text-blue-700' : 'bg-emerald-50 text-emerald-700'; ?>">
                        <?php echo htmlspecialchars($a['status']); ?> (<?php echo (int)$a['submissions_count']; ?> Turned In)
                      </span>
                    </td>
                    <td class="py-3 px-4 text-right">
                      <div class="flex items-center justify-end gap-2">
                        <form method="POST" onsubmit="return confirm('Delete this assignment?');" class="inline">
                          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                          <input type="hidden" name="action" value="delete_assignment">
                          <input type="hidden" name="assignment_id" value="<?php echo $a['id']; ?>">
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

<!-- Add Assignment Modal -->
<div id="addAssignModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <h3 class="font-black text-slate-900 text-base">Create Practical Project Assignment</h3>
      <button onclick="document.getElementById('addAssignModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="add_assignment">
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
          <label class="block text-xs font-bold text-slate-700 mb-1">Curriculum Subject *</label>
          <input type="text" name="subject_name" required placeholder="Science & Tech / Social Studies" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Project Title *</label>
        <input type="text" name="title" required placeholder="e.g. Hydraulic Crane / Pascal Principle Model" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Brief Description / Rubric</label>
        <textarea name="description" rows="2" placeholder="Physical prototype + 5-page report submission guidelines..." class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]"></textarea>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Practical Marks Weightage</label>
          <input type="number" name="max_marks" value="25" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Submission Deadline</label>
          <input type="date" name="due_date" value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('addAssignModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Create Project</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>