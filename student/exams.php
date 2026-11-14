<?php
require_once __DIR__ . '/includes/db.php';
$student = student_auth_check();

$school_id = (int)$student['school_id'];
$class_id = (int)$student['class_id'];

// Query active exams
$active_exam = null;
try {
    $stmt = $pdo->prepare("
        SELECT * FROM exams 
        WHERE school_id = ? 
        ORDER BY start_date DESC 
        LIMIT 1
    ");
    $stmt->execute([$school_id]);
    $active_exam = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $active_exam = null;
}

$exam_title = htmlspecialchars($active_exam['exam_name'] ?? 'Class 10 Comprehensive Pre-Board Examination');
$exam_start = !empty($active_exam['start_date']) ? date('d M Y', strtotime($active_exam['start_date'])) : '14 Magh 2083';

// Pre-board routine schedule
$exam_routine = [
    [
        'date' => '14 Magh 2083',
        'day' => 'Wednesday',
        'subject' => 'Compulsory English',
        'code' => 'ENG-102',
        'time' => '11:00 AM – 02:00 PM',
        'scheme' => '75 TH + 25 PR',
        'badge' => 'bg-blue-50 text-blue-700'
    ],
    [
        'date' => '15 Magh 2083',
        'day' => 'Thursday',
        'subject' => 'अनिवार्य नेपाली (Compulsory Nepali)',
        'code' => 'NEP-101',
        'time' => '11:00 AM – 02:00 PM',
        'scheme' => '75 TH + 25 PR',
        'badge' => 'bg-blue-50 text-blue-700'
    ],
    [
        'date' => '17 Magh 2083',
        'day' => 'Saturday',
        'subject' => 'Compulsory Mathematics',
        'code' => 'MTH-103',
        'time' => '11:00 AM – 02:00 PM',
        'scheme' => '75 TH + 25 PR',
        'badge' => 'bg-blue-50 text-blue-700'
    ],
    [
        'date' => '18 Magh 2083',
        'day' => 'Sunday',
        'subject' => 'Science & Technology (विज्ञान)',
        'code' => 'SCI-104',
        'time' => '11:00 AM – 02:00 PM',
        'scheme' => '75 TH + 25 PR',
        'badge' => 'bg-blue-50 text-blue-700'
    ],
    [
        'date' => '20 Magh 2083',
        'day' => 'Tuesday',
        'subject' => 'Social Studies & Human Values',
        'code' => 'SOC-105',
        'time' => '11:00 AM – 02:00 PM',
        'scheme' => '75 TH + 25 PR',
        'badge' => 'bg-blue-50 text-blue-700'
    ],
    [
        'date' => '21 Magh 2083',
        'day' => 'Wednesday',
        'subject' => 'Optional I: Additional Mathematics',
        'code' => 'OPM-106',
        'time' => '11:00 AM – 02:00 PM',
        'scheme' => '75 TH + 25 PR',
        'badge' => 'bg-blue-50 text-blue-700'
    ],
    [
        'date' => '23 Magh 2083',
        'day' => 'Friday',
        'subject' => 'Optional II: Computer Science & AI',
        'code' => 'CSC-107',
        'time' => '11:00 AM – 01:00 PM',
        'scheme' => '50 TH + 50 PR',
        'badge' => 'bg-purple-50 text-purple-700'
    ],
];

$page_title = "Examinations & Routines";
$current_page = "exams";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="space-y-6">
  <!-- Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-slate-900" data-i18n="student_exams">Examinations & Routines</h1>
      <p class="text-sm text-slate-500 mt-1">National Examination Board (NEB) SEE Pre-Board time-table, syllabus blueprint, and seat allocations.</p>
    </div>
    <div class="flex items-center gap-3">
      <button onclick="openAdmitModal()" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-semibold transition-all">
        <i data-lucide="badge-check" class="w-4 h-4"></i>
        <span>Digital Admit Card</span>
      </button>
      <a href="results.php" class="inline-flex items-center gap-2 px-4 py-2 bg-[#E8752F] hover:bg-[#d66521] text-white rounded-xl text-sm font-semibold transition-all shadow-sm">
        <i data-lucide="award" class="w-4 h-4"></i>
        <span>View Terminal Results</span>
      </a>
    </div>
  </div>

  <!-- Exam Banner -->
  <div class="bg-gradient-to-r from-amber-500 to-orange-600 text-white rounded-2xl p-6 shadow-md relative overflow-hidden">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
      <div class="space-y-2">
        <span class="px-3 py-1 bg-white/20 rounded-full text-xs font-bold uppercase tracking-wider">Secondary Education Examination (SEE) Pre-Board 2083</span>
        <h2 class="text-2xl md:text-3xl font-black"><?= $exam_title ?></h2>
        <p class="text-amber-100 text-sm">Full CDC Nepal Blueprint: 75 Marks Theory + 25 Marks Practical / Continuous Assessment</p>
      </div>
      <div class="bg-white/10 backdrop-blur-md p-4 rounded-xl border border-white/20 text-center shrink-0">
        <div class="text-xs uppercase text-amber-200 font-bold">Exam Starts On</div>
        <div class="text-2xl font-black mt-0.5"><?= $exam_start ?></div>
        <div class="text-xs text-amber-100 mt-1">Reporting Time: 10:30 AM</div>
      </div>
    </div>
  </div>

  <!-- Exam Routine Table -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
      <h3 class="font-bold text-slate-900">Official Pre-Board Date Sheet</h3>
      <span class="text-xs font-semibold text-slate-500">Hall: Senior Wing Examination Hall A (Desk #<?= htmlspecialchars($student['roll_no'] ?? '01') ?>)</span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50/80 text-xs font-semibold text-slate-500 uppercase tracking-wider border-b border-slate-200/60">
          <tr>
            <th class="px-6 py-3.5">Date (B.S.)</th>
            <th class="px-6 py-3.5">Day</th>
            <th class="px-6 py-3.5">Subject</th>
            <th class="px-6 py-3.5">Time</th>
            <th class="px-6 py-3.5 text-center">Marks Scheme</th>
            <th class="px-6 py-3.5 text-right">Syllabus</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 font-medium">
          <?php foreach ($exam_routine as $r): ?>
            <tr class="hover:bg-slate-50/50">
              <td class="px-6 py-4 font-bold text-slate-900"><?= $r['date'] ?></td>
              <td class="px-6 py-4 text-slate-600"><?= $r['day'] ?></td>
              <td class="px-6 py-4">
                <div class="font-bold text-slate-900"><?= $r['subject'] ?></div>
                <div class="text-xs text-slate-400">Code: <?= $r['code'] ?></div>
              </td>
              <td class="px-6 py-4 text-slate-600 text-xs font-semibold"><?= $r['time'] ?></td>
              <td class="px-6 py-4 text-center">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $r['badge'] ?>"><?= $r['scheme'] ?></span>
              </td>
              <td class="px-6 py-4 text-right">
                <button onclick="downloadSyllabus('<?= htmlspecialchars(addslashes($r['subject'])) ?>')" class="text-xs font-semibold text-[#E8752F] hover:underline">
                  Download
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Exam Instructions & Rules -->
  <div class="bg-amber-50/60 border border-amber-200/80 rounded-2xl p-6 space-y-3">
    <h4 class="font-bold text-amber-900 text-sm flex items-center gap-2">
      <i data-lucide="alert-circle" class="w-4 h-4 text-amber-600"></i>
      <span>Official Candidate Instructions (NEB Code of Conduct)</span>
    </h4>
    <ul class="text-xs text-amber-900/80 space-y-1.5 list-disc pl-5">
      <li>Candidates must produce their signed Examination Admit Card at the entrance of the examination hall.</li>
      <li>Entry will close precisely 15 minutes after paper commencement (11:15 AM). No extra time will be allotted for late arrival.</li>
      <li>Electronic devices including smartwatches, cellular phones, and programmable calculators are strictly prohibited. Non-programmable scientific calculators are permitted for Mathematics & Science papers.</li>
      <li>Pass marks threshold: A minimum of 35% (27 out of 75 marks) in theory is mandatory to prevent Non-Graded (NG) classification under CDC letter grading regulations.</li>
    </ul>
  </div>
</div>

<!-- Digital Admit Card Modal -->
<div id="admitModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden max-h-[90vh] flex flex-col">
    <div class="p-4 border-b border-slate-100 flex items-center justify-between no-print">
      <h3 class="font-bold text-slate-900 text-sm">Digital Examination Admit Card</h3>
      <div class="flex items-center gap-2">
        <button onclick="window.print()" class="px-3 py-1.5 bg-[#E8752F] text-white text-xs font-bold rounded-lg flex items-center gap-1.5 shadow-sm">
          <i data-lucide="printer" class="w-3.5 h-3.5"></i> Print Admit Card
        </button>
        <button onclick="closeAdmitModal()" class="text-slate-400 hover:text-slate-600 p-1">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>
    </div>

    <div class="p-8 overflow-y-auto space-y-6 text-slate-800">
      <div class="text-center border-b-2 border-slate-900 pb-3 space-y-1">
        <h2 class="text-lg font-black text-slate-900">KATHMANDU VALLEY SECONDARY SCHOOL</h2>
        <p class="text-xs font-medium text-slate-600">Maharajgunj-4, Kathmandu • National Examination Board Affiliation #27014</p>
        <div class="inline-block px-3 py-0.5 bg-slate-900 text-white font-bold text-xs rounded uppercase tracking-wider mt-1">
          OFFICIAL EXAMINATION ADMIT CARD (2083)
        </div>
      </div>

      <div class="flex items-center justify-between gap-4 p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs">
        <div class="space-y-1">
          <div>Candidate Name: <strong class="text-slate-900"><?= htmlspecialchars($student['full_name']) ?></strong></div>
          <div>Class & Section: <strong class="text-slate-900"><?= htmlspecialchars($student['class_name'] ?? 'Class 10') ?> - <?= htmlspecialchars($student['section_name'] ?? 'A') ?></strong></div>
          <div>Roll Number: <strong class="text-slate-900"><?= htmlspecialchars($student['roll_no'] ?? '01') ?></strong></div>
          <div>Exam Registration No: <strong class="font-mono text-slate-900"><?= htmlspecialchars($student['student_code'] ?? 'KVSS-2083-1001') ?></strong></div>
        </div>
        <div class="w-20 h-24 bg-slate-200 border border-slate-300 rounded-lg flex items-center justify-center text-[10px] text-slate-500 font-bold uppercase text-center p-1">
          Student Photo
        </div>
      </div>

      <div class="text-xs space-y-2">
        <div class="font-bold text-slate-900">Assigned Center & Desk:</div>
        <div class="p-3 bg-orange-50/50 rounded-xl border border-orange-200/60 flex items-center justify-between">
          <span>Center: <strong>KVSS Senior Wing Block B</strong></span>
          <span>Room: <strong>Room 304</strong></span>
          <span>Desk: <strong>#<?= htmlspecialchars($student['roll_no'] ?? '01') ?></strong></span>
        </div>
      </div>

      <div class="pt-6 flex items-end justify-between text-xs">
        <div class="text-center">
          <div class="w-20 border-b border-slate-400 mb-1"></div>
          <span class="text-[10px] text-slate-500">Student Signature</span>
        </div>
        <div class="text-center">
          <div class="w-24 border-b border-slate-400 mb-1"></div>
          <strong class="text-slate-800">Exam Controller</strong>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function downloadSyllabus(sub) {
  if (typeof SanskaarToast !== 'undefined') {
    SanskaarToast.show(`Downloading official CDC blueprint for "${sub}"...`, 'info');
  }
}

function openAdmitModal() {
  document.getElementById('admitModal').classList.remove('hidden');
}

function closeAdmitModal() {
  document.getElementById('admitModal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
