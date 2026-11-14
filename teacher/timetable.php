<?php
// teacher/timetable.php - Master Timetable, Period Routine & Weekly Schedule
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'timetable';
$pageTitle = 'Master Routine';
$breadcrumb = 'Academics';

// Fetch classes
$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$stmt->execute([$schoolId]);
$classes = $stmt->fetchAll();

$selectedClassId = (int)($_GET['class_id'] ?? 13); // Default Class 10 (SEE)

// Days of the week in Nepal school system
$days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

// Fetch Timetable Slots for Selected Class
$stmt = $pdo->prepare("
    SELECT * FROM timetables 
    WHERE school_id = ? AND class_id = ? 
    ORDER BY period_no ASC
");
$stmt->execute([$schoolId, $selectedClassId]);
$slots = $stmt->fetchAll();

// Organize slots by day and period
$routine = [];
foreach ($slots as $s) {
    $routine[$s['day_of_week']][$s['period_no']] = $s;
}

// Fallback seed periods if empty
$periodsDef = [
    1 => ['time' => '10:00 - 10:45 AM'],
    2 => ['time' => '10:45 - 11:30 AM'],
    3 => ['time' => '11:30 - 12:15 PM'],
    4 => ['time' => '12:15 - 01:00 PM'],
    5 => ['time' => '01:30 - 02:15 PM'], // after lunch
    6 => ['time' => '02:15 - 03:00 PM'],
    7 => ['time' => '03:00 - 03:45 PM'],
];

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Institutional Master Timetable</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • 6-Day Academic Schedule (Sunday to Friday)</p>
  </div>
  <div class="flex items-center gap-2">
    <button onclick="window.print()" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
      <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
      <span>Print Routine</span>
    </button>
  </div>
</div>

<!-- Selector Bar -->
<div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 flex flex-wrap items-center justify-between gap-3 text-xs no-print">
  <form method="GET" action="timetable.php" class="flex items-center gap-2">
    <span class="font-bold text-slate-700">Select Grade Routine:</span>
    <select name="class_id" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl font-bold text-[#E8752F] focus:outline-none">
      <?php foreach ($classes as $c): ?>
        <option value="<?php echo $c['id']; ?>" <?php echo $selectedClassId === (int)$c['id'] ? 'selected' : ''; ?>>
          <?php echo htmlspecialchars($c['name']); ?>
        </option>
      <?php endforeach; ?>
    </select>
  </form>

  <div class="flex items-center gap-2 text-slate-500 text-[11px]">
    <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-orange-100 border border-orange-200"></span> Compulsory</span>
    <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-purple-100 border border-purple-200"></span> Practical / Elective</span>
    <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-emerald-100 border border-emerald-200"></span> Recess / Break</span>
  </div>
</div>

<!-- Timetable Grid -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden printable-area">
  <div class="overflow-x-auto">
    <table class="w-full text-left text-xs border-collapse">
      <thead class="bg-slate-50 text-slate-600 border-b border-slate-200 font-bold">
        <tr>
          <th class="py-3 px-4 border-r border-slate-200 w-28 bg-slate-100/70">Day / Period</th>
          <?php foreach ($periodsDef as $pNum => $pMeta): ?>
            <th class="py-3 px-3 text-center border-r border-slate-200">
              <div>Period <?php echo $pNum; ?></div>
              <div class="text-[10px] text-slate-400 font-normal"><?php echo $pMeta['time']; ?></div>
            </th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($days as $day): ?>
          <tr class="hover:bg-slate-50/50">
            <td class="py-3 px-4 font-bold text-slate-900 border-r border-slate-200 bg-slate-50/40">
              <?php echo $day; ?>
            </td>
            <?php foreach ($periodsDef as $pNum => $pMeta): 
              $slot = $routine[$day][$pNum] ?? null;
            ?>
              <td class="p-2 border-r border-slate-100 align-top text-center">
                <?php if ($slot): ?>
                  <div class="p-2 rounded-xl bg-orange-50/60 border border-orange-200/70">
                    <div class="font-bold text-slate-900 text-xs"><?php echo htmlspecialchars($slot['subject_name']); ?></div>
                    <div class="text-[10px] text-slate-500 mt-0.5"><?php echo htmlspecialchars($slot['teacher_name']); ?></div>
                    <div class="text-[9px] font-mono font-bold text-[#E8752F] mt-1"><?php echo htmlspecialchars($slot['room_no'] ?? 'Room 401'); ?></div>
                  </div>
                <?php else: 
                  // Default sample slot if not mapped
                  $defaultSubjs = [
                    1 => 'Compulsory Nepali',
                    2 => 'Compulsory English',
                    3 => 'Compulsory Mathematics',
                    4 => 'Science & Tech',
                    5 => 'Social Studies',
                    6 => 'Opt. Mathematics',
                    7 => 'Computer Science'
                  ];
                ?>
                  <div class="p-2 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="font-semibold text-slate-800 text-[11px]"><?php echo $defaultSubjs[$pNum] ?? 'Study Hall'; ?></div>
                    <div class="text-[10px] text-slate-400">Department Faculty</div>
                    <div class="text-[9px] font-mono text-slate-400 mt-0.5">Room 401</div>
                  </div>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
