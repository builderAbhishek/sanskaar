<?php
// principal/assignments.php - Principal Projects & Practical Assignments
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'assignments';
$pageTitle = 'Assignments & Projects';
$breadcrumb = 'Academics';

// POST: Create Assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_assignment') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('assignments.php');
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
            principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Created practical assignment: $title", 'Academics');
            principal_flash('success', "Practical assignment '$title' created successfully.");
        } catch (\Exception $e) {
            principal_flash('error', 'Error creating assignment: ' . $e->getMessage());
        }
    } else {
        principal_flash('error', 'Please fill in title and subject.');
    }
    principal_redirect('assignments.php');
}

// POST: Delete Assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_assignment') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('assignments.php');
    }
    $assignId = (int)($_POST['assignment_id'] ?? 0);
    if ($assignId) {
        $stmt = $pdo->prepare("DELETE FROM assignments WHERE id = ? AND school_id = ?");
        $stmt->execute([$assignId, $schoolId]);
        principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Removed assignment #$assignId", 'Academics');
        principal_flash('success', 'Assignment removed successfully.');
    }
    principal_redirect('assignments.php');
}

// Fetch assignments
$assignments = [];
try {
    $stmt = $pdo->prepare("
        SELECT a.*, c.name as class_name 
        FROM assignments a
        JOIN classes c ON c.id = a.class_id
        WHERE a.school_id = ?
        ORDER BY a.id DESC
    ");
    $stmt->execute([$schoolId]);
    $assignments = $stmt->fetchAll();
} catch (\Exception $e) {}

// Fetch classes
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Academic Projects & Practical Assignments</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • 25% CDC Internal Practical Evaluation Oversight</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addAssignModal').classList.remove('hidden')" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl text-xs transition-all shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Create Assignment</span>
          </button>
        </div>
      </div>

      <!-- Assignments Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (!empty($assignments)): ?>
          <?php foreach ($assignments as $a): 
            $isGraded = ($a['status'] === 'Graded');
          ?>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
              <div>
                <div class="flex items-center justify-between">
                  <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700">
                    <?php echo htmlspecialchars($a['class_name']); ?>
                  </span>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $isGraded ? 'bg-emerald-50 text-emerald-700' : 'bg-orange-50 text-[#E8752F]'; ?>">
                    <?php echo htmlspecialchars($a['status']); ?>
                  </span>
                </div>

                <div class="mt-3">
                  <h3 class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($a['title']); ?></h3>
                  <div class="text-[11px] text-[#E8752F] font-semibold mt-0.5"><?php echo htmlspecialchars($a['subject_name']); ?></div>
                  <p class="text-xs text-slate-500 mt-2 leading-relaxed"><?php echo htmlspecialchars($a['description'] ?? 'Curriculum project assignment.'); ?></p>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 space-y-1.5 text-xs">
                  <div class="flex justify-between items-center text-slate-600">
                    <span>Evaluation Weightage:</span>
                    <span class="font-bold text-slate-900"><?php echo htmlspecialchars($a['max_marks']); ?> Full Marks (PR)</span>
                  </div>
                  <div class="flex justify-between items-center text-slate-600">
                    <span>Final Submission:</span>
                    <span class="font-mono font-bold text-slate-800"><?php echo htmlspecialchars($a['due_date']); ?></span>
                  </div>
                </div>
              </div>

              <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-[11px] text-slate-400"><?php echo htmlspecialchars($a['submissions_count']); ?> Submissions</span>
                <form method="POST" action="assignments.php" onsubmit="return confirm('Remove assignment <?php echo htmlspecialchars($a['title']); ?>?');" class="inline">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="action" value="delete_assignment">
                  <input type="hidden" name="assignment_id" value="<?php echo $a['id']; ?>">
                  <button type="submit" class="text-rose-500 hover:text-rose-700 font-semibold text-[11px]">
                    Remove
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-span-3 py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
            No practical assignments found. Create an assignment using the button above.
          </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- Add Assignment Modal -->
    <div id="addAssignModal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl p-6 max-w-lg w-full space-y-4 shadow-2xl border border-slate-200 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-sm font-bold text-slate-900">Create Practical Project / Assignment</h3>
          <button type="button" onclick="document.getElementById('addAssignModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form method="POST" action="assignments.php" class="space-y-3">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="add_assignment">

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Target Class *</label>
            <select name="class_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <?php foreach ($classes as $c): ?>
                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Subject Name *</label>
            <input type="text" name="subject_name" required placeholder="e.g. Science & Technology" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Assignment Title *</label>
            <input type="text" name="title" required placeholder="e.g. Hydro-Solar Hybrid Prototype Model" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Project Scope & Rubric</label>
            <textarea name="description" rows="3" placeholder="Provide working guidelines, submission requirements and scoring rubrics..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"></textarea>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Max Marks (Practical)</label>
              <input type="number" name="max_marks" value="25" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Submission Deadline</label>
              <input type="date" name="due_date" value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <button type="button" onclick="document.getElementById('addAssignModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold shadow-sm">Create Project</button>
          </div>
        </form>
      </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
