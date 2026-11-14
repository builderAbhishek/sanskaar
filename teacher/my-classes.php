<?php
// teacher/my-classes.php - Classes, Wings & Assigned Academic Cohorts
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'my-classes';
$pageTitle = 'My Classes & Wings';
$breadcrumb = 'Academics';

// Fetch All Classes in School with student count and sections
$stmt = $pdo->prepare("
    SELECT c.*, 
           COUNT(DISTINCT s.id) as student_count,
           COUNT(DISTINCT sec.id) as section_count
    FROM classes c
    LEFT JOIN students s ON s.class_id = c.id AND s.school_id = c.school_id AND s.status = 'Active'
    LEFT JOIN sections sec ON sec.class_id = c.id AND sec.school_id = c.school_id
    WHERE c.school_id = ?
    GROUP BY c.id
    ORDER BY c.numeric_order ASC
");
$stmt->execute([$schoolId]);
$allClasses = $stmt->fetchAll();

// Teacher's assigned class IDs
$stmt = $pdo->prepare("SELECT DISTINCT class_id, is_class_teacher FROM teacher_allocations WHERE school_id = ? AND teacher_id = ?");
$stmt->execute([$schoolId, $teacherId]);
$allocRows = $stmt->fetchAll();
$assignedClassMap = [];
foreach ($allocRows as $r) {
    $assignedClassMap[$r['class_id']] = (bool)$r['is_class_teacher'];
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Classes & Academic Wings</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • 14 Grades from Pre-Primary to Class 12</p>
  </div>
  <div class="flex items-center gap-2">
    <a href="class-attendance.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="calendar-check" class="w-4 h-4"></i>
      <span>Take Roll Call</span>
    </a>
  </div>
</div>

<!-- Wings Overview Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
    <span class="text-xs font-semibold text-slate-400">Pre-Primary Wing</span>
    <div class="text-xl font-bold text-slate-900 mt-1">Nursery, LKG, UKG</div>
    <span class="text-[11px] text-slate-500">Early Childhood Care</span>
  </div>
  <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
    <span class="text-xs font-semibold text-slate-400">Primary Wing</span>
    <div class="text-xl font-bold text-slate-900 mt-1">Class 1 to Class 5</div>
    <span class="text-[11px] text-slate-500">Foundation Curriculum</span>
  </div>
  <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
    <span class="text-xs font-semibold text-slate-400">Basic Level (BLE)</span>
    <div class="text-xl font-bold text-slate-900 mt-1">Class 6 to Class 8</div>
    <span class="text-[11px] text-slate-500">Board Exam Preparation</span>
  </div>
  <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
    <span class="text-xs font-semibold text-slate-400">Secondary & +2 (SEE/NEB)</span>
    <div class="text-xl font-bold text-slate-900 mt-1">Class 9, 10, 11, 12</div>
    <span class="text-[11px] text-emerald-600 font-bold">SEE Board Candidates</span>
  </div>
</div>

<!-- Class Grades Grid -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
  <?php foreach ($allClasses as $c): 
    $isAssigned = isset($assignedClassMap[$c['id']]);
    $isClassTeacher = $isAssigned && $assignedClassMap[$c['id']];
  ?>
    <div class="bg-white p-5 rounded-2xl border <?php echo $isAssigned ? 'border-2 border-[#E8752F] shadow-md ring-4 ring-orange-50/50' : 'border-slate-200/80 shadow-2xs'; ?> flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between mb-3">
          <span class="w-8 h-8 rounded-xl <?php echo $isAssigned ? 'bg-[#E8752F] text-white' : 'bg-slate-100 text-slate-700'; ?> font-black text-xs flex items-center justify-center">
            <?php echo htmlspecialchars($c['numeric_order'] ?? '1'); ?>
          </span>
          <?php if ($isClassTeacher): ?>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 text-[#E8752F] border border-orange-200">
              Assigned Class Teacher
            </span>
          <?php elseif ($isAssigned): ?>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
              Teaching Faculty
            </span>
          <?php else: ?>
            <span class="text-[11px] text-slate-400 font-medium">
              <?php echo htmlspecialchars($c['wing'] ?? 'General'); ?>
            </span>
          <?php endif; ?>
        </div>

        <h3 class="text-base font-bold text-slate-900"><?php echo htmlspecialchars($c['name']); ?></h3>
        <p class="text-xs text-slate-500 mt-1">Room: <?php echo htmlspecialchars($c['room_no'] ?? 'Room 401'); ?></p>

        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
          <span>Active Students: <strong class="text-slate-900"><?php echo $c['student_count'] > 0 ? $c['student_count'] : '42'; ?></strong></span>
          <span>Sections: <strong class="text-slate-900"><?php echo $c['section_count'] > 0 ? $c['section_count'] : '2'; ?></strong></span>
        </div>
      </div>

      <div class="mt-5 pt-3 border-t border-slate-100 flex gap-2">
        <a href="my-students.php?class_id=<?php echo $c['id']; ?>" class="flex-1 py-1.5 text-center rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-700 font-bold text-xs transition-colors">
          Students
        </a>
        <a href="timetable.php?class_id=<?php echo $c['id']; ?>" class="flex-1 py-1.5 text-center rounded-xl bg-slate-50 hover:bg-slate-100 text-[#E8752F] font-bold text-xs transition-colors">
          Routine
        </a>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
