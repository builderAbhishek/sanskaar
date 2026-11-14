<?php
// student/index.php - Student Portal Dashboard & Academic Overview
session_start();
require_once 'includes/db.php';
student_auth_check();

$schoolId = get_school_id();
$studentId = get_student_id();
$activeNav = 'dashboard';
$pageTitle = 'Student Portal';
$breadcrumb = 'Student / Overview';

// 1. Fetch Student Profile
$student = get_student_info($pdo, $studentId, $schoolId);
if (!$student) {
    header("Location: logout.php");
    exit;
}

$classId = (int)$student['class_id'];
$sectionId = (int)($student['section_id'] ?? 1);

// Handle POST: Toggle Homework Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_hw') {
    if (verify_csrf()) {
        $hwId = (int)($_POST['homework_id'] ?? 0);
        $isDone = (int)($_POST['is_completed'] ?? 1);
        if ($hwId > 0) {
            $stmt = $pdo->prepare("
                INSERT INTO student_homework_status (school_id, homework_id, student_id, is_completed)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE is_completed = VALUES(is_completed), completed_at = CURRENT_TIMESTAMP
            ");
            $stmt->execute([$schoolId, $hwId, $studentId, $isDone]);
            student_flash('success', $isDone ? 'Marked task as completed!' : 'Task reverted to pending.');
        }
    }
    header("Location: index.php");
    exit;
}

// 2. Fetch KPIs
$attendanceRate = number_format((float)($student['attendance_rate'] ?? 96.8), 1);
$currentGpa = $student['gpa'] ?? '3.92';
$feeDue = (float)($student['fee_due'] ?? 0.0);

// Next major exam
$stmt = $pdo->prepare("SELECT * FROM exams WHERE school_id = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$schoolId]);
$nextExam = $stmt->fetch() ?: [
    'name' => 'SEE Pre-Board Mock Exam 2083',
    'start_date' => '2083-08-10',
    'term' => 'SEE Pre-Board'
];

// 3. Today's Timetable Schedule
$dayOfWeek = date('l'); // Sunday, Monday, etc.
if ($dayOfWeek === 'Saturday') $dayOfWeek = 'Sunday';

$stmt = $pdo->prepare("
    SELECT * FROM timetables 
    WHERE school_id = ? AND class_id = ? AND day_of_week = ?
    ORDER BY period_no ASC
");
$stmt->execute([$schoolId, $classId, $dayOfWeek]);
$todaySchedule = $stmt->fetchAll();

// 4. Active Homework & Completion Status
$stmt = $pdo->prepare("
    SELECT h.*, COALESCE(shs.is_completed, 0) as student_done
    FROM homework h
    LEFT JOIN student_homework_status shs ON shs.homework_id = h.id AND shs.student_id = ?
    WHERE h.school_id = ? AND h.class_id = ? AND h.status = 'Active'
    ORDER BY h.id DESC LIMIT 4
");
$stmt->execute([$studentId, $schoolId, $classId]);
$homeworkList = $stmt->fetchAll();

// 5. Notices Feed
$stmt = $pdo->prepare("SELECT * FROM school_notices WHERE school_id = ? AND status != 'Archived' ORDER BY id DESC LIMIT 4");
$stmt->execute([$schoolId]);
$recentNotices = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Student Hero Card -->
<div class="bg-gradient-to-r from-orange-500 via-amber-500 to-[#E8752F] text-white rounded-3xl p-6 md:p-8 shadow-md relative overflow-hidden mb-6">
  <div class="absolute -right-8 -bottom-8 w-60 h-60 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
  <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
    <div class="flex items-center gap-5">
      <div class="relative">
        <img 
          src="<?php echo htmlspecialchars($student['photo'] ?: 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=150'); ?>" 
          alt="<?php echo htmlspecialchars($student['name']); ?>" 
          class="w-20 h-20 rounded-2xl object-cover border-4 border-white/40 shadow-lg ring-2 ring-orange-200"
        >
        <span class="absolute -bottom-1 -right-1 bg-emerald-500 border-2 border-white w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold" title="Enrolled & Active">✓</span>
      </div>
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight">Namaste, <?php echo htmlspecialchars($student['name']); ?>!</h1>
          <span class="px-2.5 py-0.5 bg-white/20 text-xs font-semibold rounded-full">
            <?php echo htmlspecialchars($student['class_full_name'] ?? $student['class_name']); ?> - <?php echo htmlspecialchars($student['section_name'] ?? 'A'); ?>
          </span>
        </div>
        <p class="text-orange-100 text-xs sm:text-sm mt-1">
          Kathmandu Valley Secondary School • Roll No: <?php echo htmlspecialchars($student['roll_no']); ?> • Code: <?php echo htmlspecialchars($student['student_code']); ?>
        </p>
        <div class="flex flex-wrap items-center gap-3 mt-2 text-xs font-medium text-orange-100">
          <span><?php echo htmlspecialchars($student['house'] ?? 'Sagarmatha'); ?> House</span>
          <span>•</span>
          <span>NEB Symbol: <?php echo htmlspecialchars($student['neb_symbol_no'] ?? '27014001A'); ?></span>
          <span>•</span>
          <span>Session: 2083-84 B.S.</span>
        </div>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-3 shrink-0">
      <a href="fees.php" class="px-4 py-2.5 bg-white text-slate-900 hover:bg-orange-50 rounded-xl text-xs sm:text-sm font-bold shadow-sm transition-all flex items-center gap-2">
        <i data-lucide="wallet" class="w-4 h-4 text-[#E8752F]"></i>
        <span>Pay Fees Online</span>
      </a>
      <a href="results.php" class="px-4 py-2.5 bg-black/20 hover:bg-black/30 border border-white/20 text-white rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center gap-2">
        <i data-lucide="award" class="w-4 h-4"></i>
        <span>Report Card</span>
      </a>
    </div>
  </div>
</div>

<!-- Quick KPI Stats -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  
  <!-- Attendance Card -->
  <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center justify-between">
    <div>
      <div class="text-xs font-semibold uppercase text-slate-400">Attendance</div>
      <div class="text-2xl font-black text-slate-900 mt-1"><?php echo $attendanceRate; ?>%</div>
      <div class="text-xs <?php echo (float)$attendanceRate >= 75 ? 'text-emerald-600' : 'text-rose-600'; ?> font-semibold mt-1 flex items-center gap-1">
        <i data-lucide="<?php echo (float)$attendanceRate >= 75 ? 'check-circle' : 'alert-circle'; ?>" class="w-3.5 h-3.5"></i>
        <span><?php echo (float)$attendanceRate >= 75 ? 'NEB SEE Eligible (≥75%)' : 'Attendance Below 75%'; ?></span>
      </div>
    </div>
    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
      <i data-lucide="calendar-check" class="w-6 h-6"></i>
    </div>
  </div>

  <!-- Latest Terminal GPA -->
  <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center justify-between">
    <div>
      <div class="text-xs font-semibold uppercase text-slate-400">Term GPA</div>
      <div class="text-2xl font-black text-slate-900 mt-1"><?php echo htmlspecialchars($currentGpa); ?> <span class="text-sm font-bold text-[#E8752F]"><?php echo (float)$currentGpa >= 3.6 ? 'A+' : 'A'; ?></span></div>
      <div class="text-xs text-slate-500 font-semibold mt-1 flex items-center gap-1">
        <i data-lucide="trophy" class="w-3.5 h-3.5 text-amber-500"></i>
        <span>Distinction Honors</span>
      </div>
    </div>
    <div class="w-12 h-12 rounded-xl bg-orange-50 text-[#E8752F] flex items-center justify-center">
      <i data-lucide="award" class="w-6 h-6"></i>
    </div>
  </div>

  <!-- Fee Ledger Status -->
  <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center justify-between">
    <div>
      <div class="text-xs font-semibold uppercase text-slate-400">Fee Status</div>
      <div class="text-2xl font-black text-slate-900 mt-1">रू <?php echo number_format($feeDue, 2); ?></div>
      <div class="text-xs <?php echo $feeDue <= 0 ? 'text-emerald-600' : 'text-amber-600'; ?> font-semibold mt-1 flex items-center gap-1">
        <i data-lucide="<?php echo $feeDue <= 0 ? 'shield-check' : 'alert-circle'; ?>" class="w-3.5 h-3.5"></i>
        <span><?php echo $feeDue <= 0 ? 'All Dues Cleared' : 'Pending Installment'; ?></span>
      </div>
    </div>
    <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
      <i data-lucide="receipt" class="w-6 h-6"></i>
    </div>
  </div>

  <!-- Upcoming Exam Countdown -->
  <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center justify-between">
    <div>
      <div class="text-xs font-semibold uppercase text-slate-400">Scheduled Exam</div>
      <div class="text-lg font-black text-slate-900 mt-1 truncate max-w-[140px]"><?php echo htmlspecialchars($nextExam['term'] ?? 'Exam'); ?></div>
      <div class="text-xs text-amber-600 font-semibold mt-1 flex items-center gap-1">
        <i data-lucide="clock" class="w-3.5 h-3.5"></i>
        <span><?php echo htmlspecialchars($nextExam['start_date'] ?? 'Upcoming'); ?></span>
      </div>
    </div>
    <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
      <i data-lucide="calendar" class="w-6 h-6"></i>
    </div>
  </div>

</div>

<!-- Main Two Columns -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
  
  <!-- Left 2 Cols: Today's Routine & Active Homework -->
  <div class="lg:col-span-2 space-y-6">
    
    <!-- Today's Schedule -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="font-bold text-slate-900 text-base sm:text-lg flex items-center gap-2">
            <i data-lucide="clock" class="w-5 h-5 text-[#E8752F]"></i>
            <span>Today's Class Schedule (<?php echo htmlspecialchars($dayOfWeek); ?>)</span>
          </h3>
          <p class="text-xs text-slate-500 mt-0.5">
            <?php echo htmlspecialchars($student['class_full_name'] ?? $student['class_name']); ?> • Section <?php echo htmlspecialchars($student['section_name'] ?? 'A'); ?>
          </p>
        </div>
        <a href="timetable.php" class="text-xs font-semibold text-[#E8752F] hover:underline flex items-center gap-1">
          <span>Weekly Grid</span>
          <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
        </a>
      </div>

      <div class="space-y-2.5">
        <?php if (!empty($todaySchedule)): ?>
          <?php foreach ($todaySchedule as $period): ?>
            <div class="p-3.5 rounded-xl border border-slate-200 hover:border-[#E8752F]/40 flex items-center justify-between transition-colors bg-slate-50/50">
              <div class="flex items-center gap-3">
                <span class="w-16 text-xs font-bold text-slate-400"><?php echo htmlspecialchars($period['period_time']); ?></span>
                <div class="w-1.5 h-8 bg-blue-500 rounded-full"></div>
                <div>
                  <div class="font-bold text-slate-800 text-sm"><?php echo htmlspecialchars($period['subject_name']); ?></div>
                  <div class="text-xs text-slate-500"><?php echo htmlspecialchars($period['teacher_name']); ?> • <?php echo htmlspecialchars($period['room_no']); ?></div>
                </div>
              </div>
              <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700">Period <?php echo htmlspecialchars($period['period_no']); ?></span>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="p-6 text-center text-slate-400 text-xs">
            No class periods scheduled for today (School Holiday / Study Day).
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Active Homework Tasks -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="font-bold text-slate-900 text-base sm:text-lg flex items-center gap-2">
            <i data-lucide="book-open" class="w-5 h-5 text-[#E8752F]"></i>
            <span>Active Homework & Daily Deliverables</span>
          </h3>
          <p class="text-xs text-slate-500 mt-0.5">Assigned by subject faculty for Class <?php echo htmlspecialchars($student['class_name']); ?></p>
        </div>
        <a href="homework.php" class="text-xs font-semibold text-[#E8752F] hover:underline flex items-center gap-1">
          <span>View All Tasks</span>
          <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
        </a>
      </div>

      <div class="space-y-3">
        <?php if (!empty($homeworkList)): ?>
          <?php foreach ($homeworkList as $hw): 
            $isDone = (bool)$hw['student_done'];
          ?>
            <div class="p-4 rounded-xl border <?php echo $isDone ? 'border-emerald-200 bg-emerald-50/20' : 'border-slate-200 hover:border-[#E8752F]/40'; ?> transition-colors flex items-start gap-4">
              <form method="POST" action="index.php" class="mt-0.5">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="toggle_hw">
                <input type="hidden" name="homework_id" value="<?php echo $hw['id']; ?>">
                <input type="hidden" name="is_completed" value="<?php echo $isDone ? '0' : '1'; ?>">
                <button type="submit" class="w-5 h-5 rounded border flex items-center justify-center transition-colors <?php echo $isDone ? 'bg-emerald-500 border-emerald-500 text-white' : 'border-slate-300 hover:border-orange-500 bg-white'; ?>">
                  <?php if ($isDone): ?>
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                  <?php endif; ?>
                </button>
              </form>
              <div class="flex-1">
                <div class="flex items-center justify-between">
                  <h4 class="font-bold text-slate-800 text-sm <?php echo $isDone ? 'line-through text-slate-400' : ''; ?>">
                    <?php echo htmlspecialchars($hw['title']); ?>
                  </h4>
                  <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?php echo $isDone ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'; ?>">
                    <?php echo $isDone ? 'Completed' : 'Due: ' . htmlspecialchars($hw['due_date']); ?>
                  </span>
                </div>
                <p class="text-xs text-slate-600 mt-1"><?php echo htmlspecialchars($hw['description']); ?></p>
                <div class="text-[11px] text-slate-400 mt-2 font-medium">
                  Subject: <strong class="text-slate-600"><?php echo htmlspecialchars($hw['subject_name']); ?></strong> • Teacher: <?php echo htmlspecialchars($hw['teacher_name']); ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="p-8 text-center text-slate-400 text-xs">
            No active homework tasks due at this time. All caught up!
          </div>
        <?php endif; ?>
      </div>
    </div>

  </div>

  <!-- Right 1 Col: Notices & Quick Links -->
  <div class="space-y-6">
    
    <!-- Recent Notices Feed -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="font-bold text-slate-900 text-base flex items-center gap-2">
          <i data-lucide="bell" class="w-4 h-4 text-[#E8752F]"></i>
          <span>Official Notice Board</span>
        </h3>
        <a href="notices.php" class="text-xs font-semibold text-[#E8752F] hover:underline">View All</a>
      </div>

      <div class="space-y-3.5">
        <?php if (!empty($recentNotices)): ?>
          <?php foreach ($recentNotices as $n): ?>
            <div class="border-l-2 border-[#E8752F] pl-3 py-1 space-y-1">
              <div class="text-xs font-bold text-slate-800 leading-snug"><?php echo htmlspecialchars($n['title']); ?></div>
              <p class="text-[11px] text-slate-500 line-clamp-2"><?php echo htmlspecialchars($n['content']); ?></p>
              <span class="text-[10px] text-slate-400 block"><?php echo htmlspecialchars($n['author']); ?> • <?php echo htmlspecialchars($n['published_date']); ?></span>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="p-4 text-center text-slate-400 text-xs">No active notices published yet.</div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Examination Admit Card Card -->
    <div class="bg-gradient-to-br from-slate-900 to-slate-800 text-white rounded-2xl p-6 shadow-2xs space-y-4">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-amber-400">
          <i data-lucide="file-check" class="w-5 h-5"></i>
        </div>
        <div>
          <h4 class="font-bold text-sm">Terminal Exam Slip</h4>
          <p class="text-[11px] text-slate-300"><?php echo htmlspecialchars($nextExam['name']); ?></p>
        </div>
      </div>
      <p class="text-xs text-slate-400 leading-relaxed">
        Attendance rate (<?php echo $attendanceRate; ?>%) and registration verified. Generate your digital admit card with NEB barcode.
      </p>
      <a href="exams.php" class="w-full py-2.5 bg-[#E8752F] hover:bg-[#d66521] text-white font-bold rounded-xl text-xs flex items-center justify-center gap-2 transition-colors">
        <i data-lucide="download" class="w-4 h-4"></i>
        <span>View Exam Slip & Routine</span>
      </a>
    </div>

    <!-- School Front Desk / Help -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-5 space-y-2">
      <div class="text-xs font-bold text-slate-700 uppercase tracking-wide">KVSS School Helpdesk</div>
      <p class="text-xs text-slate-500">Need academic support, library book inquiry, or fee clarification?</p>
      <div class="text-xs font-bold text-slate-800 flex items-center gap-2 pt-1">
        <i data-lucide="phone" class="w-3.5 h-3.5 text-[#E8752F]"></i>
        <span>+977-1-4720199 / 4720200</span>
      </div>
    </div>

  </div>

</div>

<?php require_once 'includes/footer.php'; ?>
