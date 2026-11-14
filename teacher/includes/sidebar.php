<?php
// teacher/includes/sidebar.php - Teacher Navigation Sidebar Shell
$schoolId = get_school_id();
$teacherId = get_teacher_id();

// Dynamic badges from MySQL
$sb_pending_hw = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM homework WHERE school_id = ? AND status = 'Active'");
    $stmt->execute([$schoolId]);
    $sb_pending_hw = (int)$stmt->fetchColumn();
} catch (\Exception $e) {}

$sb_today_att_done = false;
try {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM student_attendance WHERE school_id = ? AND attendance_date = ?");
    $stmt->execute([$schoolId, $today]);
    $sb_today_att_done = ((int)$stmt->fetchColumn()) > 0;
} catch (\Exception $e) {}

$teacherNav = [
    [
      "titleKey" => "OVERVIEW",
      "items" => [
        [ "id" => "dashboard", "label" => "Teacher Dashboard", "icon" => "layout-dashboard", "href" => "index.php" ],
        [ "id" => "my-profile", "label" => "Faculty Profile", "icon" => "user", "href" => "my-profile.php" ]
      ]
    ],
    [
      "titleKey" => "ACADEMICS",
      "items" => [
        [ "id" => "my-classes", "label" => "My Classes", "icon" => "layers", "href" => "my-classes.php" ],
        [ "id" => "my-subjects", "label" => "My Subjects", "icon" => "book", "href" => "my-subjects.php" ],
        [ "id" => "my-students", "label" => "My Students", "icon" => "users", "href" => "my-students.php" ],
        [ "id" => "timetable", "label" => "Timetable / Routine", "icon" => "clock", "href" => "timetable.php" ]
      ]
    ],
    [
      "titleKey" => "ATTENDANCE",
      "items" => [
        [ "id" => "class-attendance", "label" => "Daily Roll Call", "icon" => "calendar-check", "href" => "class-attendance.php", "badge" => ($sb_today_att_done ? "Done" : "Pending"), "badgeColor" => ($sb_today_att_done ? "emerald" : "amber") ],
        [ "id" => "attendance-history", "label" => "Attendance History", "icon" => "history", "href" => "attendance-history.php" ]
      ]
    ],
    [
      "titleKey" => "ASSIGNMENTS",
      "items" => [
        [ "id" => "assignments", "label" => "Practical Projects", "icon" => "clipboard-list", "href" => "assignments.php" ],
        [ "id" => "create-assignment", "label" => "Create Project", "icon" => "plus-circle", "href" => "create-assignment.php" ],
        [ "id" => "homework", "label" => "Daily Homework", "icon" => "book-open", "href" => "homework.php", "badge" => ($sb_pending_hw > 0 ? (string)$sb_pending_hw . " Active" : null), "badgeColor" => "orange" ],
        [ "id" => "create-homework", "label" => "Assign Homework", "icon" => "plus-square", "href" => "create-homework.php" ]
      ]
    ],
    [
      "titleKey" => "EXAMINATION",
      "items" => [
        [ "id" => "exams", "label" => "Exams Overview", "icon" => "file-spreadsheet", "href" => "exams.php" ],
        [ "id" => "exam-schedule", "label" => "Exam Schedule", "icon" => "calendar", "href" => "exam-schedule.php" ],
        [ "id" => "marks-entry", "label" => "Marks Entry", "icon" => "edit-3", "href" => "marks-entry.php" ],
        [ "id" => "results", "label" => "Class Results", "icon" => "award", "href" => "results.php" ],
        [ "id" => "report-cards", "label" => "Print Grade Sheets", "icon" => "file-check", "href" => "report-cards.php" ]
      ]
    ],
    [
      "titleKey" => "RESOURCES",
      "items" => [
        [ "id" => "study-materials", "label" => "Study Materials", "icon" => "folder", "href" => "study-materials.php" ],
        [ "id" => "lesson-plans", "label" => "Lesson Plans", "icon" => "file-text", "href" => "lesson-plans.php" ],
        [ "id" => "question-papers", "label" => "Question Papers", "icon" => "file-question", "href" => "question-papers.php" ],
        [ "id" => "worksheets", "label" => "Class Worksheets", "icon" => "layout", "href" => "worksheets.php" ]
      ]
    ],
    [
      "titleKey" => "COMMUNICATION",
      "items" => [
        [ "id" => "notices", "label" => "Notice Board", "icon" => "bell", "href" => "notices.php" ],
        [ "id" => "notifications", "label" => "SMS & Logs", "icon" => "message-square", "href" => "notifications.php" ],
        [ "id" => "parent-communication", "label" => "Parent Directory", "icon" => "contact", "href" => "parent-communication.php" ]
      ]
    ],
    [
      "titleKey" => "ADMINISTRATION",
      "items" => [
        [ "id" => "leave-application", "label" => "Leave & Attendance", "icon" => "calendar-minus", "href" => "leave-application.php" ],
        [ "id" => "certificates", "label" => "Student Certificates", "icon" => "award", "href" => "certificates.php" ]
      ]
    ]
];

$activeNav = $activeNav ?? 'dashboard';
?>

<!-- Mobile Sidebar Backdrop -->
<div 
  id="mobile-backdrop" 
  onclick="Sanskaar.closeMobileNav()" 
  class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-xs hidden transition-opacity lg:hidden"
></div>

<!-- Main Navigation Sidebar Shell -->
<aside 
  id="app-sidebar" 
  class="fixed lg:static inset-y-0 left-0 z-50 w-64 xl:w-72 bg-white border-r border-slate-200/80 flex flex-col shrink-0 transition-all duration-300 transform -translate-x-full lg:translate-x-0"
>
  <!-- Brand Header -->
  <div class="h-16 px-4 flex items-center justify-between border-b border-slate-200/80 shrink-0 bg-white">
    <a href="index.php" class="flex items-center gap-3 overflow-hidden">
      <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#E8752F] to-[#F97316] flex items-center justify-center text-white font-black text-lg shadow-sm shrink-0">
        <span>S</span>
      </div>
      <div class="truncate">
        <div class="font-black text-slate-900 text-sm tracking-tight" data-i18n="brand_name">SANSKAAR ERP</div>
        <div class="text-[10px] font-medium text-slate-400 truncate" data-i18n="portal_teacher">Teacher Portal</div>
      </div>
    </a>
    <button 
      onclick="Sanskaar.closeMobileNav()" 
      class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors"
    >
      <i data-lucide="x" class="w-5 h-5"></i>
    </button>
  </div>

  <!-- Academic Session Badge -->
  <div class="px-4 py-2 bg-slate-50/90 border-b border-slate-100 flex items-center justify-between text-xs">
    <span class="text-slate-500 font-medium flex items-center gap-1.5">
      <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
      <span data-i18n="session"><?php echo t('session'); ?></span>
    </span>
    <span class="font-bold text-slate-700 bg-white px-2 py-0.5 rounded border border-slate-200 text-[11px]" data-i18n="active_session">
      <?php echo t('active_session'); ?>
    </span>
  </div>

  <!-- Scrollable Navigation Items -->
  <div class="flex-1 overflow-y-auto px-3 py-3 space-y-4 select-none">
    <?php foreach ($teacherNav as $group): ?>
      <div>
        <div class="px-3 mb-1 text-[10px] font-bold tracking-wider text-slate-400 uppercase">
          <?php echo htmlspecialchars($group['titleKey']); ?>
        </div>
        <div class="space-y-0.5">
          <?php foreach ($group['items'] as $item): 
            $isActive = (isset($activeNav) && $activeNav === $item['id']);
            $activeClass = $isActive 
              ? 'bg-orange-50 text-[#E8752F] font-bold shadow-2xs border border-orange-200/80' 
              : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium';
          ?>
            <a 
              href="<?php echo htmlspecialchars($item['href']); ?>" 
              class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs transition-all duration-150 <?php echo $activeClass; ?>"
            >
              <i 
                data-lucide="<?php echo htmlspecialchars($item['icon']); ?>" 
                class="w-4 h-4 shrink-0 <?php echo $isActive ? 'text-[#E8752F]' : 'text-slate-400'; ?>"
              ></i>
              <span class="truncate"><?php echo htmlspecialchars($item['label']); ?></span>
              <?php if (!empty($item['badge'])): ?>
                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-full ml-auto <?php 
                  $bColor = $item['badgeColor'] ?? 'slate';
                  if ($bColor === 'emerald') echo 'bg-emerald-50 text-emerald-700 border border-emerald-200';
                  elseif ($bColor === 'amber') echo 'bg-amber-50 text-amber-700 border border-amber-200';
                  elseif ($bColor === 'orange') echo 'bg-orange-50 text-[#E8752F] border border-orange-200';
                  else echo 'bg-slate-100 text-slate-600';
                ?>">
                  <?php echo htmlspecialchars($item['badge']); ?>
                </span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Sidebar Footer: Panel Switcher Widget -->
  <div class="p-3 border-t border-slate-200/80 bg-slate-50/60 shrink-0">
    <div class="p-2.5 rounded-xl bg-gradient-to-br from-orange-50 to-amber-50/40 border border-orange-200/60 flex items-center justify-between">
      <div class="flex items-center gap-2 min-w-0">
        <div class="w-7 h-7 rounded-lg bg-orange-100 text-[#E8752F] flex items-center justify-center shrink-0">
          <i data-lucide="layers" class="w-4 h-4"></i>
        </div>
        <div class="truncate">
          <div class="text-[11px] font-bold text-slate-800 leading-tight" data-i18n="switch_panel"><?php echo t('switch_panel'); ?></div>
          <div class="text-[9px] text-slate-400 truncate">Teacher • School • Principal</div>
        </div>
      </div>
      <button 
        onclick="Sanskaar.togglePanelMenu()"
        class="px-2 py-1 text-[11px] font-bold bg-[#E8752F] text-white rounded-md hover:bg-[#D46320] transition-colors shadow-2xs shrink-0"
        data-i18n="btn_switch"
      >
        <?php echo t('btn_switch', 'Switch'); ?>
      </button>
    </div>
  </div>
</aside>
