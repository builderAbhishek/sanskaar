<?php
// principal/homework.php - Principal Homework Oversight & Daily Tasks
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'homework';
$pageTitle = 'Homework Oversight';
$breadcrumb = 'Academics';

// POST: Add Homework
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_homework') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('homework.php');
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
            principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Assigned homework: $title ($subjectName)", 'Academics');
            principal_flash('success', "Homework '$title' assigned successfully.");
        } catch (\Exception $e) {
            principal_flash('error', 'Error assigning homework: ' . $e->getMessage());
        }
    } else {
        principal_flash('error', 'Please provide title and subject.');
    }
    principal_redirect('homework.php');
}

// POST: Toggle Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('homework.php');
    }
    $hwId = (int)($_POST['homework_id'] ?? 0);
    $newStatus = ($_POST['status'] === 'Active') ? 'Evaluated' : 'Active';
    if ($hwId) {
        $stmt = $pdo->prepare("UPDATE homework SET status = ? WHERE id = ? AND school_id = ?");
        $stmt->execute([$newStatus, $hwId, $schoolId]);
        principal_flash('success', "Homework status updated to $newStatus.");
    }
    principal_redirect('homework.php');
}

// Fetch homework items
$homework = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM homework WHERE school_id = ? ORDER BY id DESC");
    $stmt->execute([$schoolId]);
    $homework = $stmt->fetchAll();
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Homework Oversight & Curriculum Tracking</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Quality Monitoring of Daily Academic Assignments</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addHwModal').classList.remove('hidden')" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl text-xs transition-all shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Assign Homework</span>
          </button>
        </div>
      </div>

      <!-- Homework Cards Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (!empty($homework)): ?>
          <?php foreach ($homework as $hw): 
            $tot = (int)$hw['total_students'];
            $sub = (int)$hw['submitted_count'];
            $pct = $tot > 0 ? min(100, round(($sub / $tot) * 100)) : 0;
            $isEval = ($hw['status'] === 'Evaluated');
          ?>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
              <div>
                <div class="flex items-center justify-between">
                  <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-orange-50 text-[#E8752F]">
                    <?php echo htmlspecialchars($hw['homework_code']); ?>
                  </span>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $isEval ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'; ?>">
                    <?php echo htmlspecialchars($hw['status']); ?>
                  </span>
                </div>

                <div class="mt-3">
                  <h3 class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($hw['title']); ?></h3>
                  <div class="text-[11px] text-[#E8752F] font-semibold mt-0.5"><?php echo htmlspecialchars($hw['subject_name']); ?> • <?php echo htmlspecialchars($hw['class_name']); ?></div>
                  <p class="text-xs text-slate-500 mt-2 leading-relaxed"><?php echo htmlspecialchars($hw['description'] ?? 'Complete assigned chapter exercises.'); ?></p>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 space-y-1.5 text-xs">
                  <div class="flex justify-between text-slate-500 text-[11px]">
                    <span>Teacher: <strong class="text-slate-800"><?php echo htmlspecialchars($hw['teacher_name']); ?></strong></span>
                    <span>Due: <strong class="text-slate-800"><?php echo htmlspecialchars($hw['due_date']); ?></strong></span>
                  </div>
                  <div class="flex justify-between items-center text-[11px] pt-1">
                    <span class="text-slate-400">Submission Rate:</span>
                    <span class="font-bold text-slate-700"><?php echo $sub; ?> / <?php echo $tot; ?> (<?php echo $pct; ?>%)</span>
                  </div>
                  <div class="w-full bg-slate-100 h-1.5 rounded-full overflow-hidden">
                    <div class="bg-[#E8752F] h-full" style="width: <?php echo $pct; ?>%"></div>
                  </div>
                </div>
              </div>

              <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-[11px] text-slate-400">Assigned: <?php echo htmlspecialchars($hw['assigned_date']); ?></span>
                <form method="POST" action="homework.php" class="inline">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="action" value="toggle_status">
                  <input type="hidden" name="homework_id" value="<?php echo $hw['id']; ?>">
                  <input type="hidden" name="status" value="<?php echo $hw['status']; ?>">
                  <button type="submit" class="font-bold text-[#E8752F] hover:underline text-xs">
                    Mark <?php echo $isEval ? 'Active' : 'Evaluated'; ?>
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-span-3 py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
            No homework assignments found. Create an assignment using the button above.
          </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- Add Homework Modal -->
    <div id="addHwModal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl p-6 max-w-lg w-full space-y-4 shadow-2xl border border-slate-200 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-sm font-bold text-slate-900">Assign New Homework Task</h3>
          <button type="button" onclick="document.getElementById('addHwModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form method="POST" action="homework.php" class="space-y-3">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="add_homework">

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
            <input type="text" name="subject_name" required placeholder="e.g. Compulsory Science & Tech" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Homework Title *</label>
            <input type="text" name="title" required placeholder="e.g. Chapter 4 Force & Motion Numerical Set" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Instructions & Specific Questions</label>
            <textarea name="description" rows="3" placeholder="Enter problem sets, textbook page numbers, and submission instructions..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"></textarea>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Assigned Date</label>
              <input type="text" name="assigned_date" value="15 Mangsir 2083" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Submission Deadline</label>
              <input type="text" name="due_date" value="19 Mangsir 2083" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <button type="button" onclick="document.getElementById('addHwModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold shadow-sm">Assign Homework</button>
          </div>
        </form>
      </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
