<?php
// principal/exam-schedule.php - Principal Examination Timetable & Routine
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'exam-schedule';
$pageTitle = 'Examination Routine';
$breadcrumb = 'Examination';

$selectedExamId = (int)($_GET['exam_id'] ?? 0);
$selectedClassId = (int)($_GET['class_id'] ?? 0);

// Fetch active examinations
$exams = [];
try {
    $eStmt = $pdo->prepare("SELECT id, name, term, start_date, end_date FROM exams WHERE school_id = ? ORDER BY id DESC");
    $eStmt->execute([$schoolId]);
    $exams = $eStmt->fetchAll();
    if ($selectedExamId === 0 && !empty($exams)) {
        $selectedExamId = (int)$exams[0]['id'];
    }
} catch (\Exception $e) {}

// Fetch classes
$classes = [];
try {
    $cStmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
    $cStmt->execute([$schoolId]);
    $classes = $cStmt->fetchAll();
    if ($selectedClassId === 0 && !empty($classes)) {
        $selectedClassId = (int)$classes[0]['id'];
    }
} catch (\Exception $e) {}

// Fetch subjects for selected class
$subjects = [];
try {
    $subStmt = $pdo->prepare("SELECT * FROM subjects WHERE school_id = ? AND class_id = ? ORDER BY subject_code ASC");
    $subStmt->execute([$schoolId, $selectedClassId]);
    $subjects = $subStmt->fetchAll();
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Examination Timetable & Routine</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Official Examination Date Sheet & Hall Allocations</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="window.print()" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
            <span>Print Date Sheet</span>
          </button>
          <a href="marks-entry.php" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl text-xs transition-all shadow-sm flex items-center gap-2">
            <i data-lucide="edit-3" class="w-4 h-4"></i>
            <span>Enter Marks</span>
          </a>
        </div>
      </div>

      <!-- Filter Controls -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
        <form method="GET" action="exam-schedule.php" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
          <div>
            <label class="block font-semibold text-slate-700 mb-1">Select Examination Cycle:</label>
            <select name="exam_id" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none focus:border-[#E8752F]">
              <?php foreach ($exams as $ex): ?>
                <option value="<?php echo $ex['id']; ?>" <?php if ($selectedExamId == $ex['id']) echo 'selected'; ?>>
                  <?php echo htmlspecialchars($ex['name'] . ' (' . $ex['term'] . ')'); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Select Target Grade Class:</label>
            <select name="class_id" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none focus:border-[#E8752F]">
              <?php foreach ($classes as $c): ?>
                <option value="<?php echo $c['id']; ?>" <?php if ($selectedClassId == $c['id']) echo 'selected'; ?>>
                  <?php echo htmlspecialchars($c['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </form>
      </div>

      <!-- Exam Schedule Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between text-xs">
          <span class="font-bold text-slate-900">National Board Paper Routine (Exam Time: 08:00 AM - 11:00 AM NPT)</span>
          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200">Official CDC Sheet</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-200">
              <tr>
                <th class="py-3 px-4">Subject Code</th>
                <th class="py-3 px-4">Paper Title & Details</th>
                <th class="py-3 px-4">Full Marks (TH + PR)</th>
                <th class="py-3 px-4">Theory Cutoff</th>
                <th class="py-3 px-4">Exam Hall</th>
                <th class="py-3 px-4 text-right">Invigilator Lead</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($subjects)): ?>
                <?php foreach ($subjects as $idx => $sub): ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-mono font-bold text-[#E8752F]"><?php echo htmlspecialchars($sub['subject_code']); ?></td>
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($sub['name']); ?></div>
                      <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($sub['nepali_name'] ?? ''); ?></div>
                    </td>
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-800"><?php echo htmlspecialchars($sub['theory_full_marks']); ?> TH + <?php echo htmlspecialchars($sub['practical_full_marks']); ?> PR</div>
                      <div class="text-[10px] text-slate-400">Total: <?php echo (int)$sub['theory_full_marks'] + (int)$sub['practical_full_marks']; ?></div>
                    </td>
                    <td class="py-3 px-4">
                      <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                        Cutoff: <?php echo htmlspecialchars($sub['theory_cutoff']); ?> Marks
                      </span>
                    </td>
                    <td class="py-3 px-4 font-mono font-semibold text-slate-700">Exam Hall <?php echo ($idx % 3) + 1; ?></td>
                    <td class="py-3 px-4 text-right font-semibold text-slate-800">Faculty Invigilator</td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="6" class="py-8 text-center text-slate-400">
                    No course routine registered for this class.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
