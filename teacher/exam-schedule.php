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

$selectedExamId = (int)($_GET['exam_id'] ?? ($exams[0]['id'] ?? 1));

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

// Pre-board routine schedule items
$scheduleItems = [
    ['date' => '2083-08-22', 'day' => 'Sunday', 'subject' => 'Compulsory Nepali (Code 101)', 'time' => '08:00 - 11:00 AM', 'room' => 'Main Hall A', 'invigilator' => 'Pandit Dilli Dahal'],
    ['date' => '2083-08-23', 'day' => 'Monday', 'subject' => 'Compulsory English (Code 102)', 'time' => '08:00 - 11:00 AM', 'room' => 'Main Hall A', 'invigilator' => 'Mrs. Ananya Bhattarai'],
    ['date' => '2083-08-24', 'day' => 'Tuesday', 'subject' => 'Compulsory Mathematics (Code 103)', 'time' => '08:00 - 11:00 AM', 'room' => 'Main Hall A', 'invigilator' => 'Mrs. Sunita Shrestha'],
    ['date' => '2083-08-25', 'day' => 'Wednesday', 'subject' => 'Science and Technology (Code 104)', 'time' => '08:00 - 11:00 AM', 'room' => 'Main Hall A', 'invigilator' => 'Mr. Rajesh Adhikari'],
    ['date' => '2083-08-26', 'day' => 'Thursday', 'subject' => 'Social Studies & Human Values (Code 105)', 'time' => '08:00 - 11:00 AM', 'room' => 'Main Hall A', 'invigilator' => 'Mr. Keshav Nepal'],
    ['date' => '2083-08-28', 'day' => 'Friday', 'subject' => 'Optional I: Additional Mathematics (Code 106)', 'time' => '08:00 - 11:00 AM', 'room' => 'Main Hall B', 'invigilator' => 'Mrs. Sunita Shrestha'],
    ['date' => '2083-08-29', 'day' => 'Sunday', 'subject' => 'Optional II: Computer Science & AI (Code 107)', 'time' => '08:00 - 10:00 AM (Th)', 'room' => 'Computer Lab Wing', 'invigilator' => 'Mr. Bikram Gurung']
];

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
        <?php foreach ($scheduleItems as $item): ?>
          <tr class="hover:bg-slate-50/80 transition-colors">
            <td class="py-3 px-4">
              <div class="font-bold text-slate-900"><?php echo htmlspecialchars($item['date']); ?></div>
              <div class="text-[11px] text-slate-400 font-semibold"><?php echo htmlspecialchars($item['day']); ?></div>
            </td>
            <td class="py-3 px-4 font-bold text-slate-900">
              <?php echo htmlspecialchars($item['subject']); ?>
            </td>
            <td class="py-3 px-3 font-mono font-semibold text-slate-700">
              <?php echo htmlspecialchars($item['time']); ?>
            </td>
            <td class="py-3 px-3 text-slate-600 font-medium">
              <?php echo htmlspecialchars($item['room']); ?>
            </td>
            <td class="py-3 px-4 text-right font-medium text-slate-800">
              <?php echo htmlspecialchars($item['invigilator']); ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
