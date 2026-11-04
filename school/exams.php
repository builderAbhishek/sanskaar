<?php
// school/exams.php - Examinations Management
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'exams';
$pageTitle = 'Examinations Management';
$breadcrumb = 'Examination';

// POST: Schedule New Exam
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_exam') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('exams.php');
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
            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Scheduled examination: $name ($term)", 'Examination');
            school_flash('success', "Examination cycle '$name' scheduled successfully.");
        } catch (\Exception $e) {
            school_flash('error', 'Error creating exam: ' . $e->getMessage());
        }
    } else {
        school_flash('error', 'Please enter examination title.');
    }
    school_redirect('exams.php');
}

// POST: Toggle Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_exam_status') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('exams.php');
    }

    $examId = (int)($_POST['exam_id'] ?? 0);
    $status = $_POST['status'] ?? 'Scheduled';
    if ($examId) {
        $stmt = $pdo->prepare("UPDATE exams SET status = ? WHERE id = ? AND school_id = ?");
        $stmt->execute([$status, $examId, $schoolId]);
        school_flash('success', "Exam status updated to $status.");
    }
    school_redirect('exams.php');
}

// Query exams from DB
$exams = $pdo->prepare("SELECT * FROM exams WHERE school_id = ? ORDER BY id DESC");
$exams->execute([$schoolId]);
$examList = $exams->fetchAll();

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_exams">Examinations Management</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • NEB SEE Board Standards & Terminal Assessments</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addExamModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Schedule New Exam</span>
          </button>
          <a href="exam-schedule.php" class="px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-2">
            <i data-lucide="calendar" class="w-4 h-4 text-slate-400"></i>
            <span data-i18n="nav_exam_schedule">Date Sheets</span>
          </a>
        </div>
      </div>

      <!-- Examination Cycles Grid -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <?php foreach ($examList as $ex): 
          $isPublished = $ex['status'] === 'Published';
          $isOngoing = $ex['status'] === 'Ongoing';
        ?>
          <div class="bg-white p-5 rounded-2xl border <?php echo $isOngoing ? 'border-2 border-[#E8752F] shadow-md' : 'border-slate-200/80 shadow-2xs'; ?>">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-slate-400 uppercase tracking-wider"><?php echo htmlspecialchars($ex['academic_year']); ?></span>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $isPublished ? 'bg-emerald-50 text-emerald-700' : ($isOngoing ? 'bg-orange-50 text-[#E8752F]' : 'bg-slate-100 text-slate-600'); ?>">
                <?php echo htmlspecialchars($ex['status']); ?>
              </span>
            </div>
            <h3 class="text-base font-bold text-slate-900 mt-2"><?php echo htmlspecialchars($ex['name']); ?></h3>
            <p class="text-xs text-slate-500 mt-1"><?php echo htmlspecialchars($ex['start_date']); ?> to <?php echo htmlspecialchars($ex['end_date']); ?> • <?php echo htmlspecialchars($ex['term']); ?></p>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
              <div class="flex items-center gap-2">
                <form method="POST" class="inline">
                  <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                  <input type="hidden" name="action" value="update_exam_status">
                  <input type="hidden" name="exam_id" value="<?php echo $ex['id']; ?>">
                  <select name="status" onchange="this.form.submit()" class="px-2 py-1 text-[10px] rounded border border-slate-200 bg-slate-50 font-bold">
                    <option value="Scheduled" <?php echo $ex['status'] === 'Scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                    <option value="Ongoing" <?php echo $ex['status'] === 'Ongoing' ? 'selected' : ''; ?>>Ongoing</option>
                    <option value="Completed" <?php echo $ex['status'] === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="Published" <?php echo $ex['status'] === 'Published' ? 'selected' : ''; ?>>Published</option>
                  </select>
                </form>
              </div>
              <a href="results.php?exam_id=<?php echo $ex['id']; ?>" class="font-bold text-[#E8752F] hover:underline">View Marksheets</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- NEB Letter Grading System Reference Card -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 bg-slate-50/80 border-b border-slate-200/80 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <i data-lucide="award" class="w-4 h-4 text-[#E8752F]"></i>
            <h3 class="text-sm font-bold text-slate-900">Nepal National Examinations Board (NEB) Letter Grading Scale</h3>
          </div>
          <span class="text-xs text-slate-400">Approved by Ministry of Education, Nepal</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
              <tr>
                <th class="py-2.5 px-4 font-semibold">Percentage Interval</th>
                <th class="py-2.5 px-4 font-semibold">Letter Grade</th>
                <th class="py-2.5 px-4 font-semibold">Grade Point (GP)</th>
                <th class="py-2.5 px-4 font-semibold">Performance Description</th>
                <th class="py-2.5 px-4 font-semibold">Passing Standard</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
              <tr class="hover:bg-slate-50">
                <td class="py-2.5 px-4">90% and above</td>
                <td class="py-2.5 px-4 font-bold text-emerald-600">A+</td>
                <td class="py-2.5 px-4 font-bold">4.0</td>
                <td class="py-2.5 px-4 font-sans text-slate-800">Outstanding</td>
                <td class="py-2.5 px-4 font-sans text-emerald-600 font-semibold">Qualified</td>
              </tr>
              <tr class="hover:bg-slate-50">
                <td class="py-2.5 px-4">80% to &lt; 90%</td>
                <td class="py-2.5 px-4 font-bold text-emerald-600">A</td>
                <td class="py-2.5 px-4 font-bold">3.6</td>
                <td class="py-2.5 px-4 font-sans text-slate-800">Excellent</td>
                <td class="py-2.5 px-4 font-sans text-emerald-600 font-semibold">Qualified</td>
              </tr>
              <tr class="hover:bg-slate-50">
                <td class="py-2.5 px-4">70% to &lt; 80%</td>
                <td class="py-2.5 px-4 font-bold text-blue-600">B+</td>
                <td class="py-2.5 px-4 font-bold">3.2</td>
                <td class="py-2.5 px-4 font-sans text-slate-800">Very Good</td>
                <td class="py-2.5 px-4 font-sans text-emerald-600 font-semibold">Qualified</td>
              </tr>
              <tr class="hover:bg-slate-50">
                <td class="py-2.5 px-4">60% to &lt; 70%</td>
                <td class="py-2.5 px-4 font-bold text-blue-600">B</td>
                <td class="py-2.5 px-4 font-bold">2.8</td>
                <td class="py-2.5 px-4 font-sans text-slate-800">Good</td>
                <td class="py-2.5 px-4 font-sans text-emerald-600 font-semibold">Qualified</td>
              </tr>
              <tr class="hover:bg-slate-50">
                <td class="py-2.5 px-4">50% to &lt; 60%</td>
                <td class="py-2.5 px-4 font-bold text-amber-600">C+</td>
                <td class="py-2.5 px-4 font-bold">2.4</td>
                <td class="py-2.5 px-4 font-sans text-slate-800">Satisfactory</td>
                <td class="py-2.5 px-4 font-sans text-emerald-600 font-semibold">Qualified</td>
              </tr>
              <tr class="hover:bg-slate-50">
                <td class="py-2.5 px-4">35% to &lt; 50%</td>
                <td class="py-2.5 px-4 font-bold text-amber-600">C</td>
                <td class="py-2.5 px-4 font-bold">2.0</td>
                <td class="py-2.5 px-4 font-sans text-slate-800">Acceptable</td>
                <td class="py-2.5 px-4 font-sans text-emerald-600 font-semibold">Qualified</td>
              </tr>
              <tr class="hover:bg-slate-50 bg-rose-50/20">
                <td class="py-2.5 px-4 text-rose-600 font-bold">Below 35%</td>
                <td class="py-2.5 px-4 font-bold text-rose-600">NG</td>
                <td class="py-2.5 px-4 font-bold text-rose-600">0.0</td>
                <td class="py-2.5 px-4 font-sans text-rose-700 font-semibold">Non-Graded</td>
                <td class="py-2.5 px-4 font-sans text-rose-600 font-bold">Retake Exam Required</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<!-- Add Exam Modal -->
<div id="addExamModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <h3 class="font-black text-slate-900 text-base">Schedule New Examination Cycle</h3>
      <button onclick="document.getElementById('addExamModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="add_exam">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Examination Title *</label>
        <input type="text" name="name" required placeholder="Second Terminal Examination 2083" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Term</label>
          <input type="text" name="term" value="Second Terminal" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Academic Year</label>
          <input type="text" name="academic_year" value="2083-84 BS" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Start Date</label>
          <input type="date" name="start_date" value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">End Date</label>
          <input type="date" name="end_date" value="<?php echo date('Y-m-d', strtotime('+17 days')); ?>" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Initial Status</label>
        <select name="status" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          <option value="Scheduled">Scheduled</option>
          <option value="Ongoing">Ongoing</option>
        </select>
      </div>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('addExamModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Schedule Exam</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>