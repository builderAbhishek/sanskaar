<?php
// principal/timetable.php - Sunday to Friday Master Timetable Routine
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'timetable';
$pageTitle = 'Master Routine';
$breadcrumb = 'Academics';

$selectedClassId = (int)($_GET['class_id'] ?? 13);
$selectedSectionId = (int)($_GET['section_id'] ?? 1);

// POST: Add routine slot
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security validation failed (Invalid CSRF).');
        principal_redirect("timetable.php?class_id=$selectedClassId&section_id=$selectedSectionId");
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'create_slot') {
        $day = trim($_POST['day_of_week'] ?? 'Sunday');
        $periodNo = (int)($_POST['period_no'] ?? 1);
        $periodTime = trim($_POST['period_time'] ?? '10:00 - 10:45 AM');
        $subjectName = trim($_POST['subject_name'] ?? '');
        $teacherName = trim($_POST['teacher_name'] ?? '');
        $roomNo = trim($_POST['room_no'] ?? 'Room 401');

        if (!empty($subjectName)) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO timetables (school_id, class_id, section_id, day_of_week, period_no, period_time, subject_name, teacher_name, room_no)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$schoolId, $selectedClassId, $selectedSectionId, $day, $periodNo, $periodTime, $subjectName, $teacherName, $roomNo]);
                principal_flash('success', "Timetable period added for $day (Period $periodNo).");
            } catch (\PDOException $e) {
                principal_flash('error', "Database error adding timetable slot: " . $e->getMessage());
            }
        }
        principal_redirect("timetable.php?class_id=$selectedClassId&section_id=$selectedSectionId");
    }
}

// Fetch Classes
$classesStmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$classesStmt->execute([$schoolId]);
$availableClasses = $classesStmt->fetchAll();

if (!empty($availableClasses) && !in_array($selectedClassId, array_column($availableClasses, 'id'))) {
    $selectedClassId = (int)$availableClasses[0]['id'];
}

// Fetch Timetable Slots for selected class
$slotsStmt = $pdo->prepare("
    SELECT * FROM timetables 
    WHERE school_id = ? AND class_id = ?
    ORDER BY FIELD(day_of_week, 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'), period_no ASC
");
$slotsStmt->execute([$schoolId, $selectedClassId]);
$rawSlots = $slotsStmt->fetchAll();

$schedule = [];
$days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
foreach ($days as $d) {
    $schedule[$d] = [];
}
foreach ($rawSlots as $slot) {
    $schedule[$slot['day_of_week']][$slot['period_no']] = $slot;
}

$periods = [
    1 => '10:00 - 10:45 AM',
    2 => '10:45 - 11:30 AM',
    3 => '11:45 - 12:30 PM',
    4 => '12:30 - 01:15 PM',
    5 => '01:50 - 02:35 PM',
    6 => '02:35 - 03:20 PM',
    7 => '03:20 - 04:00 PM'
];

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Master Weekly Timetable Routine</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Sunday to Friday Academic Schedule (7 Periods Daily)</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addSlotModal').classList.remove('hidden')" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl text-xs transition-all shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Add Routine Period</span>
          </button>
        </div>
      </div>

      <!-- Class Selector -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center justify-between">
        <form method="GET" action="timetable.php" class="flex items-center gap-3 text-xs w-full sm:w-auto">
          <label class="font-bold text-slate-700 whitespace-nowrap">View Class Schedule:</label>
          <select name="class_id" onchange="this.form.submit()" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none focus:border-[#E8752F]">
            <?php foreach ($availableClasses as $ac): ?>
              <option value="<?php echo $ac['id']; ?>" <?php if ($selectedClassId == $ac['id']) echo 'selected'; ?>>
                <?php echo htmlspecialchars($ac['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>
        <span class="text-xs text-slate-400 hidden sm:inline">6 Working Days • Friday Half Day (4 Periods)</span>
      </div>

      <!-- Weekly Schedule Matrix -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs border-collapse">
            <thead>
              <tr class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-200">
                <th class="py-3 px-4 border-r border-slate-200 w-28">Day</th>
                <?php foreach ($periods as $pNum => $pTime): ?>
                  <th class="py-3 px-3 border-r border-slate-200 text-center">
                    <div>P<?php echo $pNum; ?></div>
                    <div class="text-[9px] text-slate-400 font-normal"><?php echo $pTime; ?></div>
                  </th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($days as $day): ?>
                <tr class="hover:bg-slate-50/50">
                  <td class="py-3 px-4 font-bold text-slate-900 border-r border-slate-200 bg-slate-50/30">
                    <?php echo $day; ?>
                  </td>
                  <?php foreach ($periods as $pNum => $pTime): 
                    $slot = $schedule[$day][$pNum] ?? null;
                  ?>
                    <td class="py-2.5 px-3 border-r border-slate-200 text-center align-top">
                      <?php if ($slot): ?>
                        <div class="p-2 rounded-xl bg-orange-50/80 border border-orange-200/70 text-left space-y-0.5">
                          <div class="font-bold text-slate-900 text-[11px] truncate"><?php echo htmlspecialchars($slot['subject_name']); ?></div>
                          <div class="text-[10px] text-slate-500 truncate"><?php echo htmlspecialchars($slot['teacher_name']); ?></div>
                          <div class="text-[9px] font-mono text-[#E8752F] font-semibold"><?php echo htmlspecialchars($slot['room_no']); ?></div>
                        </div>
                      <?php else: ?>
                        <span class="text-slate-300 text-[11px] font-mono">--</span>
                      <?php endif; ?>
                    </td>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

    <!-- Add Period Modal -->
    <div id="addSlotModal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl p-6 max-w-md w-full space-y-4 shadow-2xl border border-slate-200 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-sm font-bold text-slate-900">Add Master Timetable Period</h3>
          <button type="button" onclick="document.getElementById('addSlotModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form method="POST" action="timetable.php?class_id=<?php echo $selectedClassId; ?>" class="space-y-3">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="create_slot">

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Day of Week *</label>
              <select name="day_of_week" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <?php foreach ($days as $d): ?>
                  <option value="<?php echo $d; ?>"><?php echo $d; ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Period Number *</label>
              <select name="period_no" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <?php foreach ($periods as $pNum => $pTime): ?>
                  <option value="<?php echo $pNum; ?>">Period <?php echo $pNum; ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Subject Name *</label>
            <input type="text" name="subject_name" required placeholder="e.g. Compulsory Mathematics" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Teacher Name *</label>
            <input type="text" name="teacher_name" required placeholder="e.g. Mrs. Sunita Shrestha" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Room No</label>
            <input type="text" name="room_no" value="Room 401" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <button type="button" onclick="document.getElementById('addSlotModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold shadow-sm">Save Slot</button>
          </div>
        </form>
      </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
