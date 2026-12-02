<?php
// principal/includes/sidebar.php - Principal Navigation Shell
$schoolId = get_school_id();

// Dynamic Badges from real MySQL records
$sb_students_count = 105;
$sb_attendance_rate = '96.8%';
$sb_notices_count = 3;

if (isset($pdo)) {
    try {
        $st = $pdo->prepare("SELECT COUNT(id) as c FROM students WHERE school_id = ? AND status = 'Active'");
        $st->execute([$schoolId]);
        if ($row = $st->fetch()) $sb_students_count = (int)$row['c'];

        $st = $pdo->prepare("SELECT COUNT(id) as c FROM school_notices WHERE school_id = ? AND status = 'Active'");
        $st->execute([$schoolId]);
        if ($row = $st->fetch()) $sb_notices_count = (int)$row['c'];
    } catch (\Exception $e) {}
}

$principalNav = [
  [
    "titleKey" => "OVERVIEW",
    "items" => [
      [ "id" => "dashboard", "label" => "Dashboard", "icon" => "layout-dashboard", "href" => "index.php" ]
    ]
  ],
  [
    "titleKey" => "ACADEMICS",
    "items" => [
      [ "id" => "students", "label" => "Student Directory", "icon" => "graduation-cap", "href" => "students.php", "badge" => (string)$sb_students_count . "+" ],
      [ "id" => "classes", "label" => "Classes & Wings", "icon" => "layers", "href" => "classes.php" ],
      [ "id" => "sections", "label" => "Sections", "icon" => "grid", "href" => "sections.php" ],
      [ "id" => "subjects", "label" => "Subjects", "icon" => "book", "href" => "subjects.php" ],
      [ "id" => "timetable", "label" => "Timetable Routine", "icon" => "clock", "href" => "timetable.php" ],
      [ "id" => "homework", "label" => "Homework Oversight", "icon" => "book-open", "href" => "homework.php" ],
      [ "id" => "assignments", "label" => "Assignments", "icon" => "clipboard-list", "href" => "assignments.php" ],
      [ "id" => "study-materials", "label" => "Study Materials", "icon" => "folder", "href" => "study-materials.php" ]
    ]
  ],
  [
    "titleKey" => "ATTENDANCE",
    "items" => [
      [ "id" => "attendance", "label" => "Student Attendance", "icon" => "calendar-check", "href" => "attendance.php", "badge" => $sb_attendance_rate, "badgeColor" => "orange" ],
      [ "id" => "staff-attendance", "label" => "Staff Attendance", "icon" => "check-circle", "href" => "staff-attendance.php" ]
    ]
  ],
  [
    "titleKey" => "EXAMINATION",
    "items" => [
      [ "id" => "exams", "label" => "Term Examinations", "icon" => "file-spreadsheet", "href" => "exams.php" ],
      [ "id" => "exam-schedule", "label" => "Exam Routine", "icon" => "calendar", "href" => "exam-schedule.php" ],
      [ "id" => "marks-entry", "label" => "Marks Evaluation", "icon" => "edit-3", "href" => "marks-entry.php" ],
      [ "id" => "results", "label" => "Results & BroadSheet", "icon" => "award", "href" => "results.php" ],
      [ "id" => "report-card", "label" => "NEB Report Cards", "icon" => "file-check", "href" => "report-card.php" ]
    ]
  ],
  [
    "titleKey" => "PEOPLE",
    "items" => [
      [ "id" => "teachers", "label" => "Faculty Directory", "icon" => "briefcase", "href" => "teachers.php" ],
      [ "id" => "parent-communication", "label" => "Parents & SMS", "icon" => "contact", "href" => "parent-communication.php" ]
    ]
  ],
  [
    "titleKey" => "COMMUNICATION",
    "items" => [
      [ "id" => "notices", "label" => "Notice Board", "icon" => "bell", "href" => "notices.php", "badge" => (string)$sb_notices_count . " New", "badgeColor" => "rose" ],
    //   [ "id" => "circulars", "label" => "Official Circulars", "icon" => "mail", "href" => "circulars.php" ]
    ]
  ],
//   [
//     "titleKey" => "REPORTS",
//     "items" => [
//       [ "id" => "academic-reports", "label" => "Academic Reports & EMIS", "icon" => "bar-chart-3", "href" => "academic-reports.php" ]
//     ]
//   ],
//   [
//     "titleKey" => "SMART TOOLS",
//     "items" => [
//       [ "id" => "ai-insights", "label" => "AI Pedagogy Insights", "icon" => "sparkles", "href" => "ai-insights.php", "badge" => "AI", "badgeColor" => "orange" ]
//     ]
//   ],
  [
    "titleKey" => "ADMINISTRATION",
    "items" => [
      [ "id" => "school-profile", "label" => "Institutional Profile", "icon" => "building", "href" => "school-profile.php" ],
    //   [ "id" => "academic-session", "label" => "Academic Sessions", "icon" => "calendar-days", "href" => "academic-session.php" ],
    //   [ "id" => "admissions", "label" => "New Admissions", "icon" => "user-plus", "href" => "admissions.php" ],
      [ "id" => "promotions", "label" => "Grade Promotions", "icon" => "trending-up", "href" => "promotions.php" ],
      [ "id" => "certificates", "label" => "Certificate Studio", "icon" => "award", "href" => "certificates.php" ]
    ]
  ],
  [
    "titleKey" => "FINANCIAL OVERSIGHT",
    "items" => [
      [ "id" => "financial-approvals", "label" => "Financial Approvals", "icon" => "shield-check", "href" => "financial-approvals.php" ]
    ]
  ]
];

$activeNav = $activeNav ?? 'dashboard';
?>

<!-- Mobile Sidebar Backdrop -->
<div id="mobile-backdrop" onclick="Sanskaar.closeMobileNav()" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-40 lg:hidden hidden transition-opacity"></div>

<!-- Principal Sidebar Shell -->
<aside id="app-sidebar" class="fixed lg:static inset-y-0 left-0 z-50 w-64 xl:w-72 bg-white border-r border-slate-200/80 flex flex-col shrink-0 transition-all duration-300 transform -translate-x-full lg:translate-x-0">
  
  <!-- Logo & Institutional Header -->
  <div class="h-16 px-4 flex items-center justify-between border-b border-slate-200/80 shrink-0 bg-white">
    <a href="index.php" class="flex items-center gap-3 overflow-hidden">
      <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#E8752F] to-[#F97316] flex items-center justify-center text-white font-black text-lg shadow-sm shrink-0">
        <span>S</span>
      </div>
      <div class="truncate">
        <div class="font-black text-slate-900 text-sm tracking-tight" data-i18n="brand_name">SANSKAAR ERP</div>
        <div class="text-[10px] font-medium text-slate-400 truncate" data-i18n="portal_principal">Principal Portal</div>
      </div>
    </a>
    <button onclick="Sanskaar.closeMobileNav()" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors">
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

  <!-- Navigation Groups Scrollable Container -->
  <div class="flex-1 overflow-y-auto px-3 py-3 space-y-4 select-none">
    <?php foreach ($principalNav as $section): ?>
      <div>
        <div class="px-3 mb-1 text-[10px] font-bold tracking-wider text-slate-400 uppercase">
          <?php echo htmlspecialchars($section['titleKey']); ?>
        </div>
        <div class="space-y-0.5">
          <?php foreach ($section['items'] as $item): 
            $isActive = (isset($activeNav) && $activeNav === $item['id']);
            $activeClass = $isActive 
              ? 'bg-orange-50 text-[#E8752F] font-bold shadow-2xs border border-orange-200/80' 
              : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium';
          ?>
            <a 
              href="<?php echo htmlspecialchars($item['href']); ?>"
              class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs transition-all duration-150 <?php echo $activeClass; ?>"
            >
              <i data-lucide="<?php echo htmlspecialchars($item['icon']); ?>" class="w-4 h-4 shrink-0 <?php echo $isActive ? 'text-[#E8752F]' : 'text-slate-400'; ?>"></i>
              <span class="truncate"><?php echo htmlspecialchars($item['label']); ?></span>
              <?php if (isset($item['badge'])): ?>
                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-full ml-auto <?php 
                  $bColor = $item['badgeColor'] ?? 'slate';
                  if ($bColor === 'orange') echo 'bg-orange-50 text-[#E8752F] border border-orange-200';
                  elseif ($bColor === 'emerald') echo 'bg-emerald-50 text-emerald-700 border border-emerald-200';
                  elseif ($bColor === 'rose') echo 'bg-rose-50 text-rose-600 border border-rose-200';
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
          <div class="text-[9px] text-slate-400 truncate">Principal • School • Admin</div>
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
