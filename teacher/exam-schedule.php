<?php
// teacher/exam-schedule.php - Examination Timetable & Date Sheet
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'exam-schedule';
$pageTitle = 'Exam Schedule';
$breadcrumb = 'Examination';

// Fetch Active Exams
$stmt = $pdo->prepare("SELECT * FROM exams WHERE school_id = ? ORDER BY id DESC");
$stmt->execute([$schoolId]);
$exams = $stmt->fetchAll();

$selectedExamId = (int)($_GET['exam_id'] ?? ($exams[0]['id'] ?? 0));

// Find active exam details
$currentExam = null;
foreach ($exams as $e) {
    if ((int)$e['id'] === $selectedExamId) {
        $currentExam = $e;
        break;
    }
}
if (!$currentExam && !empty($exams)) {
    $currentExam = $exams[0];
}

// Fetch Classes & Subjects from DB
$cStmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC, id ASC");
$cStmt->execute([$schoolId]);
$classes = $cStmt->fetchAll();

$selectedClassId = (int)($_GET['class_id'] ?? ($classes[0]['id'] ?? 0));

$subStmt = $pdo->prepare("
    SELECT s.*, t.name as invigilator_name
    FROM subjects s
    LEFT JOIN teacher_allocations ta ON ta.subject_id = s.id AND ta.school_id = s.school_id AND ta.class_id = s.class_id
    LEFT JOIN teachers t ON t.id = ta.teacher_id AND t.school_id = s.school_id
    WHERE s.school_id = ? AND (? = 0 OR s.class_id = ?)
    ORDER BY s.numeric_order ASC, s.subject_code ASC
");
$subStmt->execute([$schoolId, $selectedClassId, $selectedClassId]);
$subjects = $subStmt->fetchAll();

$schoolInfo = $pdo->prepare("SELECT name FROM schools WHERE id = ? LIMIT 1");
$schoolInfo->execute([$schoolId]);
$schoolName = $schoolInfo->fetchColumn() ?: 'School Portal';

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Examination Timetable & Routine</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Class 10 (SEE) Model Date Sheet 2083</p>
  </div>
  <div class="flex items-center gap-2">
    <button onclick="window.print()" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
      <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
      <span>Print Date Sheet</span>
    </button>
    <a href="marks-entry.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-1.5">
      <i data-lucide="edit-3" class="w-4 h-4"></i>
      <span>Enter Marks</span>
    </a>
  </div>
</div>

<!-- Exam Banner Info -->
<div class="p-5 rounded-2xl bg-gradient-to-r from-orange-500 to-amber-600 text-white shadow-md mb-6 flex flex-col sm:flex-row items-center justify-between gap-4">
  <div>
    <span class="text-[10px] font-black uppercase tracking-wider bg-white/20 px-2.5 py-0.5 rounded-full">Official Board Routine</span>
    <h2 class="text-xl font-black mt-1"><?php echo htmlspecialchars($currentExam['name'] ?? 'Secondary Education Examination (SEE) Model Pre-Board 2083'); ?></h2>
    <p class="text-xs text-orange-100 mt-0.5">Examination Time: <strong>08:00 AM to 11:00 AM (3 Hours)</strong> • Center: Main Academic Hall</p>
  </div>
  <div class="text-right shrink-0">
    <span class="text-2xl font-black block"><?php echo htmlspecialchars($currentExam['start_date'] ?? '22 Mangsir 2083'); ?></span>
    <span class="text-[11px] text-orange-100">Commencing Date</span>
  </div>
</div>

<!-- Routine Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden mb-6 printable-area">
  <div class="overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
        <tr>
          <th class="py-3 px-4 font-semibold">Date & Day</th>
          <th class="py-3 px-4 font-semibold">Curriculum Subject</th>
          <th class="py-3 px-3 font-semibold">Examination Hours</th>
          <th class="py-3 px-3 font-semibold">Examination Hall</th>
          <th class="py-3 px-4 font-semibold text-right">Chief Invigilator</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php if (!empty($subjects)): ?>
          <?php $seq = 1; foreach ($subjects as $sub): ?>
            <tr class="hover:bg-slate-50/80 transition-colors">
              <td class="py-3 px-4">
                <div class="font-bold text-slate-900">Paper #<?php echo $seq++; ?></div>
                <div class="text-[11px] text-slate-400 font-semibold"><?php echo htmlspecialchars($currentExam['start_date'] ?? 'Scheduled'); ?></div>
              </td>
              <td class="py-3 px-4 font-bold text-slate-900">
                <?php echo htmlspecialchars($sub['name']); ?> (<?php echo htmlspecialchars($sub['subject_code']); ?>)
              </td>
              <td class="py-3 px-3 font-mono font-semibold text-slate-700">
                08:00 - 11:00 AM
              </td>
              <td class="py-3 px-3 text-slate-600 font-medium">
                Main Academic Hall
              </td>
              <td class="py-3 px-4 text-right font-medium text-slate-800">
                <?php echo htmlspecialchars($sub['invigilator_name'] ?? 'Assigned Faculty'); ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="5" class="py-8 text-center text-slate-400">No subjects or exam schedule configured for this class yet.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
