<?php
// principal/exams.php - Principal Term Examinations & Board Evaluations
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'exams';
$pageTitle = 'Term Examinations';
$breadcrumb = 'Examination';

// POST: Schedule New Exam
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_exam') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('exams.php');
    }

    $name = trim($_POST['name'] ?? '');
    $term = trim($_POST['term'] ?? 'First Terminal');
    $academicYear = trim($_POST['academic_year'] ?? '2083-84 BS');
    $startDate = trim($_POST['start_date'] ?? date('Y-m-d'));
    $endDate = trim($_POST['end_date'] ?? date('Y-m-d', strtotime('+10 days')));
    $status = $_POST['status'] ?? 'Scheduled';

    if (!empty($name)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO exams (school_id, name, term, academic_year, start_date, end_date, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$schoolId, $name, $term, $academicYear, $startDate, $endDate, $status]);
            principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Scheduled examination: $name ($term)", 'Examination');
            principal_flash('success', "Examination cycle '$name' scheduled successfully.");
        } catch (\Exception $e) {
            principal_flash('error', 'Error creating exam: ' . $e->getMessage());
        }
    } else {
        principal_flash('error', 'Please enter examination title.');
    }
    principal_redirect('exams.php');
}

// POST: Toggle Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_exam_status') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('exams.php');
    }

    $examId = (int)($_POST['exam_id'] ?? 0);
    $status = $_POST['status'] ?? 'Scheduled';
    if ($examId) {
        $stmt = $pdo->prepare("UPDATE exams SET status = ? WHERE id = ? AND school_id = ?");
        $stmt->execute([$status, $examId, $schoolId]);
        principal_flash('success', "Examination status updated to '$status'.");
    }
    principal_redirect('exams.php');
}

// Fetch Exams
$exams = [];
try {
    $stmt = $pdo->prepare("
        SELECT e.*,
               (SELECT COUNT(DISTINCT em.student_id) FROM exam_marks em WHERE em.exam_id = e.id AND em.school_id = e.school_id) as evaluated_candidates
        FROM exams e
        WHERE e.school_id = ?
        ORDER BY e.id DESC
    ");
    $stmt->execute([$schoolId]);
    $exams = $stmt->fetchAll();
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Terminal Examinations & Board Assessments</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • NEB SEE Board Readiness & Terminal Evaluation Cycles</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addExamModal').classList.remove('hidden')" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl text-xs transition-all shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Schedule Exam Cycle</span>
          </button>
        </div>
      </div>

      <!-- Exams Cards Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (!empty($exams)): ?>
          <?php foreach ($exams as $ex): 
            $isPub = ($ex['status'] === 'Published');
            $isComp = ($ex['status'] === 'Completed');
          ?>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
              <div>
                <div class="flex items-center justify-between">
                  <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700">
                    <?php echo htmlspecialchars($ex['term']); ?>
                  </span>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php 
                    echo $isPub ? 'bg-emerald-50 text-emerald-700' : ($isComp ? 'bg-blue-50 text-blue-700' : 'bg-amber-50 text-amber-700'); 
                  ?>">
                    <?php echo htmlspecialchars($ex['status']); ?>
                  </span>
                </div>

                <div class="mt-3">
                  <h3 class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($ex['name']); ?></h3>
                  <div class="text-[11px] text-[#E8752F] font-semibold mt-0.5">Session <?php echo htmlspecialchars($ex['academic_year']); ?></div>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 space-y-1.5 text-xs text-slate-500">
                  <div class="flex justify-between">
                    <span>Timeline:</span>
                    <span class="font-mono text-slate-800 font-semibold"><?php echo htmlspecialchars($ex['start_date']); ?> to <?php echo htmlspecialchars($ex['end_date']); ?></span>
                  </div>
                  <div class="flex justify-between">
                    <span>Candidates Evaluated:</span>
                    <span class="font-bold text-slate-900"><?php echo (int)$ex['evaluated_candidates'] > 0 ? (int)$ex['evaluated_candidates'] : 'All Grades'; ?></span>
                  </div>
                </div>
              </div>

              <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <a href="results.php?exam_id=<?php echo $ex['id']; ?>" class="font-bold text-[#E8752F] hover:underline">
                  BroadSheet →
                </a>
                <form method="POST" action="exams.php" class="inline">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="action" value="update_exam_status">
                  <input type="hidden" name="exam_id" value="<?php echo $ex['id']; ?>">
                  <select name="status" onchange="this.form.submit()" class="text-[10px] font-bold bg-slate-50 border border-slate-200 rounded px-1.5 py-0.5">
                    <option value="Scheduled" <?php if ($ex['status'] === 'Scheduled') echo 'selected'; ?>>Scheduled</option>
                    <option value="Ongoing" <?php if ($ex['status'] === 'Ongoing') echo 'selected'; ?>>Ongoing</option>
                    <option value="Completed" <?php if ($ex['status'] === 'Completed') echo 'selected'; ?>>Completed</option>
                    <option value="Published" <?php if ($ex['status'] === 'Published') echo 'selected'; ?>>Published</option>
                  </select>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-span-3 py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
            No examination cycles recorded. Click above to schedule an exam.
          </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- Add Exam Modal -->
    <div id="addExamModal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl p-6 max-w-lg w-full space-y-4 shadow-2xl border border-slate-200 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-sm font-bold text-slate-900">Schedule Examination Assessment</h3>
          <button type="button" onclick="document.getElementById('addExamModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form method="POST" action="exams.php" class="space-y-3">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="add_exam">

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Examination Title *</label>
            <input type="text" name="name" required placeholder="e.g. SEE Pre-Board Qualifying Exam 2083" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Academic Term</label>
              <select name="term" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="First Terminal">First Terminal</option>
                <option value="Second Terminal">Second Terminal</option>
                <option value="SEE Pre-Board">SEE Pre-Board Mock</option>
                <option value="Final Board">Final Annual Exam</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Academic Session</label>
              <input type="text" name="academic_year" value="2083-84 BS" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Start Date (BS/AD)</label>
              <input type="date" name="start_date" value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Conclusion Date</label>
              <input type="date" name="end_date" value="<?php echo date('Y-m-d', strtotime('+17 days')); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Initial Status</label>
            <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <option value="Scheduled">Scheduled</option>
              <option value="Ongoing">Ongoing</option>
              <option value="Completed">Completed</option>
              <option value="Published">Published</option>
            </select>
          </div>

          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <button type="button" onclick="document.getElementById('addExamModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold shadow-sm">Save Exam Schedule</button>
          </div>
        </form>
      </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
