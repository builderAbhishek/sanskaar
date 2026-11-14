<?php
require_once __DIR__ . '/includes/db.php';
$student = student_auth_check();

$school_id = (int)$student['school_id'];
$class_id = (int)$student['class_id'];
$section_id = (int)$student['section_id'];

// Fetch class details and class teacher
$class_info = null;
try {
    $stmt = $pdo->prepare("
        SELECT c.class_name, s.section_name, t.full_name as class_teacher_name, t.phone as teacher_phone
        FROM classes c
        LEFT JOIN sections s ON s.id = ? AND s.school_id = c.school_id
        LEFT JOIN teachers t ON (t.id = s.class_teacher_id OR t.id = c.class_teacher_id) AND t.school_id = c.school_id
        WHERE c.id = ? AND c.school_id = ?
        LIMIT 1
    ");
    $stmt->execute([$section_id, $class_id, $school_id]);
    $class_info = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Fallback gracefully
}

$display_class = htmlspecialchars($class_info['class_name'] ?? $student['class_name'] ?? 'Class 10');
$display_section = htmlspecialchars($class_info['section_name'] ?? $student['section_name'] ?? 'A');
$class_teacher = htmlspecialchars($class_info['class_teacher_name'] ?? 'Mrs. Sunita Shrestha');

// Fetch timetable entries for this class/section
$timetable_grid = [];
try {
    $stmt = $pdo->prepare("
        SELECT tt.*, sub.subject_name, sub.subject_code, t.full_name as teacher_name
        FROM timetables tt
        LEFT JOIN subjects sub ON sub.id = tt.subject_id AND sub.school_id = tt.school_id
        LEFT JOIN teachers t ON t.id = tt.teacher_id AND t.school_id = tt.school_id
        WHERE tt.school_id = ? AND tt.class_id = ? AND (tt.section_id = ? OR tt.section_id = 0 OR tt.section_id IS NULL)
        ORDER BY FIELD(tt.day_of_week, 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'), tt.start_time ASC
    ");
    $stmt->execute([$school_id, $class_id, $section_id]);
    $raw_routine = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($raw_routine as $row) {
        $day = ucfirst(strtolower(trim($row['day_of_week'])));
        $timetable_grid[$day][] = $row;
    }
} catch (Exception $e) {
    $timetable_grid = [];
}

$days_order = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

// Default period structure if custom periods are not defined
$default_periods = [
    'Sunday' => [
        ['name' => 'Comp. Math', 'teacher' => 'Mrs. Sunita', 'color' => 'text-blue-700'],
        ['name' => 'Physics', 'teacher' => 'Lab 1', 'color' => 'text-emerald-700'],
        ['name' => 'English', 'teacher' => 'Mrs. Ananya', 'color' => 'text-purple-700'],
        ['name' => 'नेपाली', 'teacher' => 'Pt. Dilli', 'color' => 'text-slate-800'],
        ['name' => 'Opt. Math', 'teacher' => 'Mrs. Sunita', 'color' => 'text-blue-700'],
        ['name' => 'Computer / AI', 'teacher' => 'IT Lab', 'color' => 'text-[#E8752F]'],
        ['name' => 'Social Studies', 'teacher' => 'Mr. Deepak', 'color' => 'text-slate-800'],
    ],
    'Monday' => [
        ['name' => 'Chemistry', 'teacher' => 'Chem Lab', 'color' => 'text-emerald-700'],
        ['name' => 'Comp. Math', 'teacher' => 'Mrs. Sunita', 'color' => 'text-blue-700'],
        ['name' => 'नेपाली', 'teacher' => 'Pt. Dilli', 'color' => 'text-slate-800'],
        ['name' => 'English', 'teacher' => 'Mrs. Ananya', 'color' => 'text-purple-700'],
        ['name' => 'Social Studies', 'teacher' => 'Mr. Deepak', 'color' => 'text-slate-800'],
        ['name' => 'Opt. Math', 'teacher' => 'Mrs. Sunita', 'color' => 'text-blue-700'],
        ['name' => 'Library Research', 'teacher' => 'Library', 'color' => 'text-teal-700'],
    ],
    'Tuesday' => [
        ['name' => 'Comp. Math', 'teacher' => 'Mrs. Sunita', 'color' => 'text-blue-700'],
        ['name' => 'Biology', 'teacher' => 'Bio Lab', 'color' => 'text-emerald-700'],
        ['name' => 'English', 'teacher' => 'Mrs. Ananya', 'color' => 'text-purple-700'],
        ['name' => 'Computer / AI', 'teacher' => 'IT Lab', 'color' => 'text-[#E8752F]'],
        ['name' => 'Social Studies', 'teacher' => 'Mr. Deepak', 'color' => 'text-slate-800'],
        ['name' => 'नेपाली', 'teacher' => 'Pt. Dilli', 'color' => 'text-slate-800'],
        ['name' => 'Physical Ed / Games', 'teacher' => 'Ground', 'color' => 'text-rose-700'],
    ],
    'Wednesday' => [
        ['name' => 'Physics', 'teacher' => 'Lab 1', 'color' => 'text-emerald-700'],
        ['name' => 'Comp. Math', 'teacher' => 'Mrs. Sunita', 'color' => 'text-blue-700'],
        ['name' => 'Opt. Math', 'teacher' => 'Mrs. Sunita', 'color' => 'text-blue-700'],
        ['name' => 'English', 'teacher' => 'Mrs. Ananya', 'color' => 'text-purple-700'],
        ['name' => 'Social Studies', 'teacher' => 'Mr. Deepak', 'color' => 'text-slate-800'],
        ['name' => 'Chemistry', 'teacher' => 'Room 304', 'color' => 'text-emerald-700'],
        ['name' => 'Debate & Club', 'teacher' => 'Hall', 'color' => 'text-amber-700'],
    ],
    'Thursday' => [
        ['name' => 'Comp. Math', 'teacher' => 'Mrs. Sunita', 'color' => 'text-blue-700'],
        ['name' => 'Biology', 'teacher' => 'Bio Lab', 'color' => 'text-emerald-700'],
        ['name' => 'Computer / AI', 'teacher' => 'IT Lab', 'color' => 'text-[#E8752F]'],
        ['name' => 'नेपाली', 'teacher' => 'Pt. Dilli', 'color' => 'text-slate-800'],
        ['name' => 'Opt. Math', 'teacher' => 'Mrs. Sunita', 'color' => 'text-blue-700'],
        ['name' => 'English', 'teacher' => 'Mrs. Ananya', 'color' => 'text-purple-700'],
        ['name' => 'SEE Revision', 'teacher' => 'Room 304', 'color' => 'text-indigo-700'],
    ],
    'Friday' => [
        ['name' => 'SEE Mock Test', 'teacher' => 'Math / Eng', 'color' => 'text-amber-700'],
        ['name' => 'Science Mock', 'teacher' => 'Lab Practice', 'color' => 'text-emerald-700'],
        ['name' => 'ECA Arts', 'teacher' => 'Auditorium', 'color' => 'text-purple-700'],
        ['name' => 'Music & Vocal', 'teacher' => 'Mr. Subash', 'color' => 'text-rose-700'],
        ['name' => 'Clean Campus', 'teacher' => 'House Captains', 'color' => 'text-slate-700'],
        ['name' => 'Early Dispersal (02:30 PM)', 'teacher' => 'Weekend', 'color' => 'text-slate-500'],
        ['name' => 'Weekend Study', 'teacher' => 'Self Review', 'color' => 'text-slate-400'],
    ],
];

$page_title = "Class Routine & Timetable";
$current_page = "timetable";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="space-y-6">
  <!-- Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-slate-900" data-i18n="student_timetable">Class Routine & Timetable</h1>
      <p class="text-sm text-slate-500 mt-1">Weekly Sunday–Friday period allocations for <?= $display_class ?> - <?= $display_section ?> (Senior Wing).</p>
    </div>
    <div class="flex items-center gap-3">
      <button onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-semibold transition-all shadow-sm">
        <i data-lucide="printer" class="w-4 h-4"></i>
        <span>Print Routine</span>
      </button>
    </div>
  </div>

  <!-- Quick Summary Card -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
      <div class="w-12 h-12 rounded-xl bg-orange-50 text-[#E8752F] flex items-center justify-center font-bold">
        <i data-lucide="calendar" class="w-6 h-6"></i>
      </div>
      <div>
        <h3 class="font-bold text-slate-900"><?= $display_class ?> - <?= $display_section ?> Master Schedule</h3>
        <p class="text-xs text-slate-500">Class Teacher: <?= $class_teacher ?> • 7 Teaching Periods + 2 Breaks</p>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-slate-600 bg-slate-50 px-3.5 py-2 rounded-xl border border-slate-200">
      <span>Assembly: 11:30 AM</span>
      <span class="text-slate-300">|</span>
      <span>Tiffin Break: 01:15 PM</span>
      <span class="text-slate-300">|</span>
      <span>School Dispersal: 04:00 PM</span>
    </div>
  </div>

  <!-- Weekly Schedule Grid -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs border-collapse min-w-[950px]">
        <thead class="bg-slate-50 text-slate-600 font-bold uppercase border-b border-slate-200">
          <tr>
            <th class="p-3.5 w-28 bg-slate-100/70 border-r border-slate-200">Day</th>
            <th class="p-3 text-center border-r border-slate-200">P1 (10:00-10:45)</th>
            <th class="p-3 text-center border-r border-slate-200">P2 (10:45-11:30)</th>
            <th class="p-2 text-center bg-amber-50/60 text-amber-800 border-r border-slate-200 w-20">Assembly</th>
            <th class="p-3 text-center border-r border-slate-200">P3 (11:45-12:30)</th>
            <th class="p-3 text-center border-r border-slate-200">P4 (12:30-01:15)</th>
            <th class="p-2 text-center bg-orange-50/60 text-orange-800 border-r border-slate-200 w-20">Lunch</th>
            <th class="p-3 text-center border-r border-slate-200">P5 (01:50-02:35)</th>
            <th class="p-3 text-center border-r border-slate-200">P6 (02:35-03:20)</th>
            <th class="p-3 text-center">P7 (03:20-04:00)</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 font-medium">
          <?php foreach ($days_order as $idx => $day): ?>
            <?php
              $periods = $timetable_grid[$day] ?? [];
              $has_db_routine = !empty($periods);
              $fallback = $default_periods[$day] ?? [];
            ?>
            <tr class="hover:bg-slate-50/50">
              <td class="p-3.5 font-bold text-slate-900 bg-slate-50/60 border-r border-slate-200"><?= $day ?></td>
              
              <!-- P1 -->
              <td class="p-2 text-center border-r border-slate-100">
                <?php if ($has_db_routine && isset($periods[0])): ?>
                  <div class="font-bold text-blue-700"><?= htmlspecialchars($periods[0]['subject_name']) ?></div>
                  <div class="text-[10px] text-slate-400"><?= htmlspecialchars($periods[0]['teacher_name'] ?? 'Assigned') ?></div>
                <?php else: ?>
                  <div class="font-bold <?= $fallback[0]['color'] ?? 'text-blue-700' ?>"><?= $fallback[0]['name'] ?? '-' ?></div>
                  <div class="text-[10px] text-slate-400"><?= $fallback[0]['teacher'] ?? '' ?></div>
                <?php endif; ?>
              </td>

              <!-- P2 -->
              <td class="p-2 text-center border-r border-slate-100">
                <?php if ($has_db_routine && isset($periods[1])): ?>
                  <div class="font-bold text-emerald-700"><?= htmlspecialchars($periods[1]['subject_name']) ?></div>
                  <div class="text-[10px] text-slate-400"><?= htmlspecialchars($periods[1]['teacher_name'] ?? 'Assigned') ?></div>
                <?php else: ?>
                  <div class="font-bold <?= $fallback[1]['color'] ?? 'text-emerald-700' ?>"><?= $fallback[1]['name'] ?? '-' ?></div>
                  <div class="text-[10px] text-slate-400"><?= $fallback[1]['teacher'] ?? '' ?></div>
                <?php endif; ?>
              </td>

              <!-- Assembly Spanning Column -->
              <?php if ($idx === 0): ?>
                <td rowspan="6" class="p-2 text-center bg-amber-50/30 text-amber-700 font-bold border-r border-slate-200 [writing-mode:vertical-lr] rotate-180 select-none">
                  Daily Assembly (11:30 - 11:45)
                </td>
              <?php endif; ?>

              <!-- P3 -->
              <td class="p-2 text-center border-r border-slate-100">
                <?php if ($has_db_routine && isset($periods[2])): ?>
                  <div class="font-bold text-purple-700"><?= htmlspecialchars($periods[2]['subject_name']) ?></div>
                  <div class="text-[10px] text-slate-400"><?= htmlspecialchars($periods[2]['teacher_name'] ?? 'Assigned') ?></div>
                <?php else: ?>
                  <div class="font-bold <?= $fallback[2]['color'] ?? 'text-purple-700' ?>"><?= $fallback[2]['name'] ?? '-' ?></div>
                  <div class="text-[10px] text-slate-400"><?= $fallback[2]['teacher'] ?? '' ?></div>
                <?php endif; ?>
              </td>

              <!-- P4 -->
              <td class="p-2 text-center border-r border-slate-100">
                <?php if ($has_db_routine && isset($periods[3])): ?>
                  <div class="font-bold text-slate-800"><?= htmlspecialchars($periods[3]['subject_name']) ?></div>
                  <div class="text-[10px] text-slate-400"><?= htmlspecialchars($periods[3]['teacher_name'] ?? 'Assigned') ?></div>
                <?php else: ?>
                  <div class="font-bold <?= $fallback[3]['color'] ?? 'text-slate-800' ?>"><?= $fallback[3]['name'] ?? '-' ?></div>
                  <div class="text-[10px] text-slate-400"><?= $fallback[3]['teacher'] ?? '' ?></div>
                <?php endif; ?>
              </td>

              <!-- Lunch Spanning Column -->
              <?php if ($idx === 0): ?>
                <td rowspan="6" class="p-2 text-center bg-orange-50/30 text-orange-700 font-bold border-r border-slate-200 [writing-mode:vertical-lr] rotate-180 select-none">
                  Tiffin Break (01:15 - 01:50)
                </td>
              <?php endif; ?>

              <!-- P5 -->
              <td class="p-2 text-center border-r border-slate-100">
                <?php if ($has_db_routine && isset($periods[4])): ?>
                  <div class="font-bold text-blue-700"><?= htmlspecialchars($periods[4]['subject_name']) ?></div>
                  <div class="text-[10px] text-slate-400"><?= htmlspecialchars($periods[4]['teacher_name'] ?? 'Assigned') ?></div>
                <?php else: ?>
                  <div class="font-bold <?= $fallback[4]['color'] ?? 'text-blue-700' ?>"><?= $fallback[4]['name'] ?? '-' ?></div>
                  <div class="text-[10px] text-slate-400"><?= $fallback[4]['teacher'] ?? '' ?></div>
                <?php endif; ?>
              </td>

              <!-- P6 -->
              <td class="p-2 text-center border-r border-slate-100">
                <?php if ($has_db_routine && isset($periods[5])): ?>
                  <div class="font-bold text-[#E8752F]"><?= htmlspecialchars($periods[5]['subject_name']) ?></div>
                  <div class="text-[10px] text-slate-400"><?= htmlspecialchars($periods[5]['teacher_name'] ?? 'Assigned') ?></div>
                <?php else: ?>
                  <div class="font-bold <?= $fallback[5]['color'] ?? 'text-[#E8752F]' ?>"><?= $fallback[5]['name'] ?? '-' ?></div>
                  <div class="text-[10px] text-slate-400"><?= $fallback[5]['teacher'] ?? '' ?></div>
                <?php endif; ?>
              </td>

              <!-- P7 -->
              <td class="p-2 text-center">
                <?php if ($has_db_routine && isset($periods[6])): ?>
                  <div class="font-bold text-slate-800"><?= htmlspecialchars($periods[6]['subject_name']) ?></div>
                  <div class="text-[10px] text-slate-400"><?= htmlspecialchars($periods[6]['teacher_name'] ?? 'Assigned') ?></div>
                <?php else: ?>
                  <div class="font-bold <?= $fallback[6]['color'] ?? 'text-slate-800' ?>"><?= $fallback[6]['name'] ?? '-' ?></div>
                  <div class="text-[10px] text-slate-400"><?= $fallback[6]['teacher'] ?? '' ?></div>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Subject Teachers & Course Overview -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
    <h3 class="font-bold text-slate-900 mb-4 flex items-center gap-2">
      <i data-lucide="book-open" class="w-5 h-5 text-[#E8752F]"></i>
      <span>Enrolled Subjects & Faculty</span>
    </h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
      <?php
      try {
          $stmt = $pdo->prepare("
              SELECT sub.subject_name, sub.subject_code, sub.credit_hours, t.full_name as teacher_name, t.phone as teacher_phone
              FROM subjects sub
              LEFT JOIN teachers t ON t.id = sub.teacher_id AND t.school_id = sub.school_id
              WHERE sub.school_id = ? AND (sub.class_id = ? OR sub.class_id IS NULL OR sub.class_id = 0)
              ORDER BY sub.subject_name ASC
          ");
          $stmt->execute([$school_id, $class_id]);
          $enrolled_subs = $stmt->fetchAll(PDO::FETCH_ASSOC);
          if (empty($enrolled_subs)) {
              $enrolled_subs = [
                  ['subject_name' => 'Compulsory Mathematics', 'subject_code' => 'MTH-101', 'credit_hours' => 5, 'teacher_name' => 'Mrs. Sunita Shrestha', 'teacher_phone' => '9841234567'],
                  ['subject_name' => 'Science & Technology', 'subject_code' => 'SCI-102', 'credit_hours' => 5, 'teacher_name' => 'Mr. Ramesh Karki', 'teacher_phone' => '9851029384'],
                  ['subject_name' => 'English Language', 'subject_code' => 'ENG-103', 'credit_hours' => 4, 'teacher_name' => 'Mrs. Ananya Sharma', 'teacher_phone' => '9812345678'],
                  ['subject_name' => 'नेपाली (Nepali)', 'subject_code' => 'NEP-104', 'credit_hours' => 4, 'teacher_name' => 'Pt. Dilli Prasad', 'teacher_phone' => '9860123456'],
                  ['subject_name' => 'Social Studies', 'subject_code' => 'SOC-105', 'credit_hours' => 4, 'teacher_name' => 'Mr. Deepak Thapa', 'teacher_phone' => '9849876543'],
                  ['subject_name' => 'Optional Mathematics', 'subject_code' => 'OPT-106', 'credit_hours' => 4, 'teacher_name' => 'Mrs. Sunita Shrestha', 'teacher_phone' => '9841234567'],
                  ['subject_name' => 'Computer Science & AI', 'subject_code' => 'CS-107', 'credit_hours' => 4, 'teacher_name' => 'Er. Bikash Adhikari', 'teacher_phone' => '9801122334'],
              ];
          }
          foreach ($enrolled_subs as $s):
      ?>
        <div class="p-3.5 bg-slate-50 hover:bg-orange-50/30 rounded-xl border border-slate-200/80 transition-all flex flex-col justify-between">
          <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-[#E8752F] bg-orange-100/60 px-2 py-0.5 rounded-md">
              <?= htmlspecialchars($s['subject_code'] ?? 'SUB') ?>
            </span>
            <h4 class="font-bold text-slate-800 text-sm mt-1.5"><?= htmlspecialchars($s['subject_name']) ?></h4>
            <p class="text-xs text-slate-500 mt-1 flex items-center gap-1.5">
              <i data-lucide="user" class="w-3.5 h-3.5 text-slate-400"></i>
              <span><?= htmlspecialchars($s['teacher_name'] ?? 'Class Faculty') ?></span>
            </p>
          </div>
          <div class="mt-3 pt-2.5 border-t border-slate-200/60 flex items-center justify-between text-[11px] text-slate-500">
            <span><?= (int)($s['credit_hours'] ?? 4) ?> Hrs/Week</span>
            <span class="text-emerald-600 font-semibold flex items-center gap-1">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
            </span>
          </div>
        </div>
      <?php
          endforeach;
      } catch (Exception $e) {
          // ignore
      }
      ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
