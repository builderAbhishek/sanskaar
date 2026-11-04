<?php
// school/timetable.php - Sunday to Friday Master Timetable Routine
session_start();
require_once 'includes/db.php';
school_auth_check();

$schoolId = get_school_id();
$activeNav = 'timetable';
$pageTitle = 'Master Routine';
$breadcrumb = 'Academics';

$selectedClassId = (int)($_GET['class_id'] ?? 13); // Default Class 10 (SEE)
$selectedSectionId = (int)($_GET['section_id'] ?? 1);

// POST: Add or update routine slot
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        school_flash('error', 'Security validation failed (Invalid CSRF).');
        school_redirect("timetable.php?class_id=$selectedClassId&section_id=$selectedSectionId");
    }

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
                school_flash('success', "Timetable period added for $day (Period $periodNo).");
            } catch (\PDOException $e) {
                school_flash('error', "Database error adding timetable slot: " . $e->getMessage());
            }
        }
        school_redirect("timetable.php?class_id=$selectedClassId&section_id=$selectedSectionId");
    }
}

// Fetch Classes
$classesStmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$classesStmt->execute([$schoolId]);
$classes = $classesStmt->fetchAll();

// Fetch Timetable records
$days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
$timetableData = [];

foreach ($days as $d) {
    $stmt = $pdo->prepare("
        SELECT * FROM timetables 
        WHERE school_id = ? AND class_id = ? AND section_id = ? AND day_of_week = ?
        ORDER BY period_no ASC
    ");
    $stmt->execute([$schoolId, $selectedClassId, $selectedSectionId, $d]);
    $timetableData[$d] = $stmt->fetchAll();
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">
      
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Sunday–Friday Master Routine</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • 7 Periods Daily Schedule (10:00 AM - 04:00 PM)</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addSlotModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Add Period Slot</span>
          </button>
          <button onclick="window.print()" class="px-3 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
            <span>Print Routine</span>
          </button>
        </div>
      </div>

      <!-- Class & Section Selector -->
      <form method="GET" action="timetable.php" class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div>
            <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Class</label>
            <select name="class_id" onchange="this.form.submit()" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none">
              <?php foreach ($classes as $c): ?>
                <option value="<?php echo $c['id']; ?>" <?php echo ($selectedClassId == $c['id']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($c['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Section</label>
            <select name="section_id" onchange="this.form.submit()" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none">
              <option value="1" <?php echo ($selectedSectionId == 1) ? 'selected' : ''; ?>>Section A</option>
              <option value="2" <?php echo ($selectedSectionId == 2) ? 'selected' : ''; ?>>Section B</option>
            </select>
          </div>
        </div>

        <div class="text-xs text-slate-500 font-semibold flex items-center gap-2">
          <i data-lucide="calendar" class="w-4 h-4 text-emerald-500"></i>
          <span>Nepal School Week: Sunday to Friday</span>
        </div>
      </form>

      <!-- Routine Schedule Grid -->
      <div class="space-y-6 mb-6">
        <?php foreach ($days as $day): 
          $slots = $timetableData[$day] ?? [];
        ?>
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100">
              <h3 class="font-black text-slate-900 text-sm flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#E8752F]"></span>
                <span><?php echo $day; ?></span>
              </h3>
              <span class="text-xs font-mono text-slate-400"><?php echo count($slots); ?> Periods Scheduled</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3 text-xs">
              <?php if (!empty($slots)): ?>
                <?php foreach ($slots as $slot): ?>
                  <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1 hover:border-[#E8752F]/40 transition-colors">
                    <div class="flex items-center justify-between text-[10px] text-slate-400 font-bold">
                      <span>P<?php echo $slot['period_no']; ?></span>
                      <span><?php echo htmlspecialchars($slot['period_time']); ?></span>
                    </div>
                    <div class="font-bold text-slate-900 line-clamp-1"><?php echo htmlspecialchars($slot['subject_name']); ?></div>
                    <div class="text-[11px] text-slate-500 truncate"><?php echo htmlspecialchars($slot['teacher_name']); ?></div>
                    <div class="text-[10px] font-mono text-orange-600 bg-orange-50 px-1.5 py-0.5 rounded w-max"><?php echo htmlspecialchars($slot['room_no']); ?></div>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="col-span-7 py-3 text-center text-slate-400 text-xs">No periods configured for this day. Click 'Add Period Slot' to add.</div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    </div>

    <!-- Add Slot Modal -->
    <div id="addSlotModal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl p-6 max-w-md w-full space-y-4 shadow-2xl border border-slate-200 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-sm font-bold text-slate-900">Add Routine Period Slot</h3>
          <button type="button" onclick="document.getElementById('addSlotModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form method="POST" action="timetable.php?class_id=<?php echo $selectedClassId; ?>&section_id=<?php echo $selectedSectionId; ?>" class="space-y-3">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <input type="hidden" name="action" value="create_slot">

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Day of Week *</label>
            <select name="day_of_week" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <?php foreach ($days as $d): ?>
                <option value="<?php echo $d; ?>"><?php echo $d; ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Period No (1-7) *</label>
              <input type="number" name="period_no" min="1" max="7" value="1" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Time Slot *</label>
              <input type="text" name="period_time" value="10:00 - 10:45 AM" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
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
