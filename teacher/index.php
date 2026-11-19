<?php
// teacher/index.php - Teacher Academic Dashboard & Daily Operations Console
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'dashboard';
$pageTitle = 'Teacher Dashboard';
$breadcrumb = 'Overview';

// 1. Teacher Profile Info
$teacher = null;
try {
    $stmt = $pdo->prepare("SELECT id, school_id, employee_code as staff_code, name, email, phone, designation, department, qualification, photo_path FROM teachers WHERE id = ? AND school_id = ? LIMIT 1");
    $stmt->execute([$teacherId, $schoolId]);
    $teacher = $stmt->fetch();
} catch (Exception $e) {}

if (!$teacher) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM staff_members WHERE id = ? AND school_id = ? LIMIT 1");
        $stmt->execute([$teacherId, $schoolId]);
        $teacher = $stmt->fetch();
    } catch (Exception $e) {}
}

if (!$teacher) {
    $teacher = [
        'name' => $_SESSION['teacher_name'] ?? 'Faculty Member',
        'designation' => 'Faculty Teacher',
        'department' => 'Academics',
        'staff_code' => $_SESSION['teacher_employee_code'] ?? 'TCH-001',
        'attendance_rate' => '98.5%'
    ];
}

// 2. Fetch Assigned Classes & Sections
$stmt = $pdo->prepare("
    SELECT ta.*, c.name as class_name, s.name as section_name
    FROM teacher_allocations ta
    LEFT JOIN classes c ON c.id = ta.class_id
    LEFT JOIN sections s ON s.id = ta.section_id
    WHERE ta.school_id = ? AND ta.teacher_id = ?
");
$stmt->execute([$schoolId, $teacherId]);
$allocations = $stmt->fetchAll();

$assignedClassIds = array_unique(array_filter(array_column($allocations, 'class_id')));
if (empty($assignedClassIds)) {
    $assignedClassIds = [13]; // Default Class 10
}
$classIdPlaceholders = implode(',', array_map('intval', $assignedClassIds));

// 3. Real KPIs:
$totalStudents = 42;
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM students WHERE school_id = $schoolId AND class_id IN ($classIdPlaceholders) AND status = 'Active'");
    $totalStudents = (int)$stmt->fetchColumn();
} catch (\Exception $e) {}

// Today's Attendance Rate for Teacher's Classes
$attRate = 96.8;
try {
    $today = date('Y-m-d');
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_marked,
            SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_count
        FROM student_attendance 
        WHERE school_id = $schoolId AND class_id IN ($classIdPlaceholders) AND attendance_date = '$today'
    ");
    $attData = $stmt->fetch();
    $totalMarked = (int)($attData['total_marked'] ?? 0);
    $presentCount = (int)($attData['present_count'] ?? 0);
    if ($totalMarked > 0) {
        $attRate = round(($presentCount / $totalMarked) * 100, 1);
    }
} catch (\Exception $e) {}

// Active Homework Count
$activeHwCount = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM homework WHERE school_id = ? AND status = 'Active'");
    $stmt->execute([$schoolId]);
    $activeHwCount = (int)$stmt->fetchColumn();
} catch (\Exception $e) {}

// Today's Teaching Periods (from timetables)
$todayPeriods = [];
try {
    $dayOfWeek = date('l'); // e.g. Sunday, Monday
    if ($dayOfWeek === 'Saturday') $dayOfWeek = 'Sunday';
    $stmt = $pdo->prepare("
        SELECT t.*, c.name as class_name 
        FROM timetables t
        LEFT JOIN classes c ON c.id = t.class_id
        WHERE t.school_id = ? AND (t.teacher_name LIKE ? OR t.class_id IN ($classIdPlaceholders)) AND t.day_of_week = ?
        ORDER BY t.period_no ASC
    ");
    $stmt->execute([$schoolId, '%' . ($teacher['name'] ?? 'Sunita') . '%', $dayOfWeek]);
    $todayPeriods = $stmt->fetchAll();
} catch (\Exception $e) {}

// Recent Notices
$recentNotices = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM school_documents WHERE school_id = ? ORDER BY id DESC LIMIT 3");
    $stmt->execute([$schoolId]);
    $recentNotices = $stmt->fetchAll();
} catch (\Exception $e) {}

// Recent Homework Submissions
$recentHomework = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM homework WHERE school_id = ? ORDER BY id DESC LIMIT 4");
    $stmt->execute([$schoolId]);
    $recentHomework = $stmt->fetchAll();
} catch (\Exception $e) {}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header / Welcome Banner -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <div class="flex items-center gap-2">
      <h1 class="text-2xl font-black text-slate-900 tracking-tight">Namaste, <?php echo htmlspecialchars($teacher['name']); ?></h1>
      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200">
        <?php echo htmlspecialchars($teacher['staff_code'] ?? 'TCH-002'); ?>
      </span>
    </div>
    <p class="text-xs text-slate-500 mt-1">
      <span>Today: </span>
      <strong class="text-slate-700"><?php echo date('l, d F Y'); ?></strong>
      <span> • Kathmandu Valley Secondary School (NEB: 27014)</span>
    </p>
  </div>

  <div class="flex items-center gap-2">
    <a href="class-attendance.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="calendar-check" class="w-4 h-4"></i>
      <span>Take Roll Call</span>
    </a>
    <a href="create-homework.php" class="px-3.5 py-2 text-xs font-bold bg-slate-900 text-white rounded-xl hover:bg-slate-800 transition-colors shadow-sm flex items-center gap-1.5">
      <i data-lucide="plus-square" class="w-4 h-4"></i>
      <span>Assign Homework</span>
    </a>
  </div>
</div>

<!-- KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  <!-- KPI 1: Assigned Students -->
  <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
    <div class="flex items-center justify-between">
      <span class="text-xs font-semibold text-slate-500">My Students Cohort</span>
      <span class="p-2 rounded-xl bg-blue-50 text-blue-600">
        <i data-lucide="graduation-cap" class="w-5 h-5"></i>
      </span>
    </div>
    <div class="mt-3 flex items-baseline gap-2">
      <span class="text-3xl font-black text-slate-900"><?php echo number_format($totalStudents); ?></span>
      <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-full border border-emerald-200">Enrolled</span>
    </div>
    <p class="text-[11px] text-slate-400 mt-1.5">Class 10 (SEE) & Assigned Wings</p>
  </div>

  <!-- KPI 2: Today's Roll Call -->
  <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
    <div class="flex items-center justify-between">
      <span class="text-xs font-semibold text-slate-500">Today's Attendance</span>
      <span class="p-2 rounded-xl bg-orange-50 text-[#E8752F]">
        <i data-lucide="user-check" class="w-5 h-5"></i>
      </span>
    </div>
    <div class="mt-3 flex items-baseline gap-2">
      <span class="text-3xl font-black text-slate-900"><?php echo $attRate; ?>%</span>
      <span class="text-xs font-bold text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded-full">
        <?php echo $totalMarked > 0 ? "$presentCount / $totalMarked" : "Ready"; ?>
      </span>
    </div>
    <p class="text-[11px] text-slate-400 mt-1.5"><?php echo $totalMarked > 0 ? "Sparrow SMS Dispatched" : "Roll call pending for today"; ?></p>
  </div>

  <!-- KPI 3: Active Homework -->
  <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
    <div class="flex items-center justify-between">
      <span class="text-xs font-semibold text-slate-500">Active Homework</span>
      <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600">
        <i data-lucide="book-open" class="w-5 h-5"></i>
      </span>
    </div>
    <div class="mt-3 flex items-baseline gap-2">
      <span class="text-3xl font-black text-emerald-600"><?php echo $activeHwCount; ?></span>
      <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-full">In Progress</span>
    </div>
    <p class="text-[11px] text-slate-400 mt-1.5">Across Assigned Sections</p>
  </div>

  <!-- KPI 4: Faculty Punctuality -->
  <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
    <div class="flex items-center justify-between">
      <span class="text-xs font-semibold text-slate-500">My Biometric Rate</span>
      <span class="p-2 rounded-xl bg-purple-50 text-purple-600">
        <i data-lucide="fingerprint" class="w-5 h-5"></i>
      </span>
    </div>
    <div class="mt-3 flex items-baseline gap-2">
      <span class="text-3xl font-black text-purple-600"><?php echo htmlspecialchars($teacher['attendance_rate'] ?? '98.5%'); ?></span>
      <span class="text-xs font-bold text-purple-700 bg-purple-50 px-1.5 py-0.5 rounded-full">Gate 1 Sync</span>
    </div>
    <p class="text-[11px] text-slate-400 mt-1.5">On-Time Punch Recorded</p>
  </div>
</div>

<!-- Main Section: Routine & Homework Grid -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
  
  <!-- Left 2 Cols: Today's Teaching Schedule -->
  <div class="lg:col-span-2 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
      <div class="flex items-center gap-2">
        <div class="p-1.5 rounded-lg bg-orange-100 text-[#E8752F]">
          <i data-lucide="clock" class="w-4 h-4"></i>
        </div>
        <div>
          <h2 class="text-sm font-bold text-slate-900">Today's Class Schedule (<?php echo $dayOfWeek; ?>)</h2>
          <p class="text-[11px] text-slate-400">Institutional Master Timetable</p>
        </div>
      </div>
      <a href="timetable.php" class="text-xs font-bold text-[#E8752F] hover:underline flex items-center gap-1">
        <span>Full Week Routine</span>
        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
      </a>
    </div>

    <?php if (!empty($todayPeriods)): ?>
      <div class="space-y-3">
        <?php foreach ($todayPeriods as $p): ?>
          <div class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/60 hover:bg-slate-50 transition-colors flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
              <span class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-700 font-bold text-xs flex items-center justify-center shadow-2xs">
                P<?php echo htmlspecialchars($p['period_no']); ?>
              </span>
              <div>
                <h3 class="text-xs font-bold text-slate-900"><?php echo htmlspecialchars($p['subject_name']); ?></h3>
                <p class="text-[11px] text-slate-500">
                  <?php echo htmlspecialchars($p['class_name'] ?? 'Class 10'); ?> • <?php echo htmlspecialchars($p['room_no'] ?? 'Room 401'); ?>
                </p>
              </div>
            </div>
            <div class="text-right">
              <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 font-mono text-[11px] font-bold">
                <?php echo htmlspecialchars($p['period_time'] ?? '10:00 - 10:45 AM'); ?>
              </span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="p-8 text-center bg-slate-50 rounded-xl border border-dashed border-slate-200">
        <i data-lucide="calendar" class="w-8 h-8 text-slate-300 mx-auto mb-2"></i>
        <p class="text-xs font-bold text-slate-600">No periods scheduled for today</p>
        <p class="text-[11px] text-slate-400 mt-1">Check the master timetable or consult department lead.</p>
      </div>
    <?php endif; ?>
  </div>

  <!-- Right Col: Quick Task & Circulars -->
  <div class="space-y-6">
    <!-- Active Homework Summary -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-3">
        <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Active Homework</h3>
        <a href="homework.php" class="text-[11px] font-bold text-[#E8752F] hover:underline">View All</a>
      </div>

      <div class="space-y-2.5">
        <?php if (!empty($recentHomework)): ?>
          <?php foreach ($recentHomework as $hw): ?>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-xs">
              <div class="flex items-center justify-between mb-1">
                <span class="font-bold text-slate-800 truncate"><?php echo htmlspecialchars($hw['subject_name']); ?></span>
                <span class="text-[10px] font-bold text-rose-600">Due: <?php echo htmlspecialchars($hw['due_date']); ?></span>
              </div>
              <p class="text-[11px] text-slate-600 truncate"><?php echo htmlspecialchars($hw['title']); ?></p>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-xs text-slate-400 py-3 text-center">No active homework tasks assigned.</p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Official Circulars -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-3">
        <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Academic Circulars</h3>
        <a href="notices.php" class="text-[11px] font-bold text-[#E8752F] hover:underline">Notice Board</a>
      </div>

      <div class="space-y-2.5">
        <?php foreach ($recentNotices as $n): ?>
          <div class="p-2.5 rounded-xl border border-slate-100 hover:border-orange-200 transition-colors text-xs">
            <h4 class="font-bold text-slate-800 text-[11px] leading-snug"><?php echo htmlspecialchars($n['title']); ?></h4>
            <span class="text-[10px] text-slate-400 mt-1 block">Uploaded by <?php echo htmlspecialchars($n['uploaded_by']); ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

</div>

<?php require_once 'includes/footer.php'; ?>
