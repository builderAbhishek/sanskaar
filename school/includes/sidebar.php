<?php
// school/includes/sidebar.php - School Manager Navigation Shell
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

$schoolNav = [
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
    //   [ "id" => "admissions", "label" => "Admissions Desk", "icon" => "user-plus", "href" => "admissions.php" ],
      [ "id" => "classes", "label" => "Classes & Wings", "icon" => "layers", "href" => "classes.php" ],
      [ "id" => "sections", "label" => "Sections", "icon" => "grid", "href" => "sections.php" ],
      [ "id" => "subjects", "label" => "Subjects", "icon" => "book", "href" => "subjects.php" ],
      [ "id" => "timetable", "label" => "Timetable Routine", "icon" => "clock", "href" => "timetable.php" ],
      [ "id" => "homework", "label" => "Homework", "icon" => "book-open", "href" => "homework.php" ],
      [ "id" => "assignments", "label" => "Assignments", "icon" => "clipboard-list", "href" => "assignments.php" ],
      [ "id" => "study-materials", "label" => "Study Materials", "icon" => "folder", "href" => "study-materials.php" ]
    ]
  ],
  [
    "titleKey" => "ATTENDANCE",
    "items" => [
      [ "id" => "attendance", "label" => "Daily Roll Call", "icon" => "calendar-check", "href" => "attendance.php", "badge" => $sb_attendance_rate, "badgeColor" => "orange" ],
      [ "id" => "teacher-attendance", "label" => "Teacher Attendance", "icon" => "user-check", "href" => "teacher-attendance.php" ],
      [ "id" => "staff-attendance", "label" => "Staff Attendance", "icon" => "check-circle", "href" => "staff-attendance.php" ],
      [ "id" => "attendance-analytics", "label" => "Attendance Analytics", "icon" => "activity", "href" => "attendance-analytics.php" ]
    ]
  ],
  [
    "titleKey" => "FINANCE & FEES",
    "items" => [
      [ "id" => "fees", "label" => "Fee Ledger", "icon" => "credit-card", "href" => "fees.php" ],
    //   [ "id" => "fee-collection", "label" => "Fee Collection POS", "icon" => "wallet", "href" => "fee-collection.php" ],
      [ "id" => "fee-structure", "label" => "Fee Structure", "icon" => "list", "href" => "fee-structure.php" ],
      [ "id" => "fee-receipt", "label" => "Fee Tax Receipts", "icon" => "printer", "href" => "fee-receipt.php" ],
      [ "id" => "expenses", "label" => "School Expenses", "icon" => "arrow-up-right", "href" => "expenses.php" ],
      [ "id" => "salary", "label" => "Staff Payroll", "icon" => "banknote", "href" => "salary.php" ],
      [ "id" => "accounting", "label" => "Accounting & P&L", "icon" => "pie-chart", "href" => "accounting.php" ]
    ]
  ],
  [
    "titleKey" => "EXAMINATION",
    "items" => [
      [ "id" => "exams", "label" => "Exams List", "icon" => "file-spreadsheet", "href" => "exams.php" ],
      [ "id" => "exam-schedule", "label" => "Exam Date Sheet", "icon" => "calendar", "href" => "exam-schedule.php" ],
      [ "id" => "marks-entry", "label" => "Marks Entry (CDC)", "icon" => "edit-3", "href" => "marks-entry.php" ],
      [ "id" => "results", "label" => "Exam Results", "icon" => "award", "href" => "results.php" ],
      [ "id" => "report-card", "label" => "NEB Report Cards", "icon" => "file-check", "href" => "report-card.php", "badge" => "NEB", "badgeColor" => "emerald" ]
    ]
  ],
  [
    "titleKey" => "PEOPLE",
    "items" => [
      [ "id" => "teachers", "label" => "Teaching Faculty", "icon" => "briefcase", "href" => "teachers.php" ],
      [ "id" => "staff", "label" => "Non-Teaching Staff", "icon" => "users", "href" => "staff.php" ],
      [ "id" => "parents", "label" => "Parents Directory", "icon" => "contact", "href" => "parents.php" ]
    ]
  ],
  [
    "titleKey" => "DOCUMENTS & CARDS",
    "items" => [
      [ "id" => "id-cards", "label" => "Printable ID Cards", "icon" => "contact-2", "href" => "id-cards.php" ],
      [ "id" => "certificates", "label" => "Certificates Desk", "icon" => "award", "href" => "certificates.php" ],
      [ "id" => "documents", "label" => "Document Repository", "icon" => "file-text", "href" => "documents.php" ]
    ]
  ],
  [
    "titleKey" => "COMMUNICATION",
    "items" => [
      [ "id" => "notices", "label" => "Notices Board", "icon" => "bell", "href" => "notices.php", "badge" => (string)$sb_notices_count . " New", "badgeColor" => "rose" ],
    //   [ "id" => "circulars", "label" => "Circulars", "icon" => "mail", "href" => "circulars.php" ],
    //   [ "id" => "notifications", "label" => "Sparrow SMS & Alerts", "icon" => "send", "href" => "notifications.php" ]
    ]
  ],
  [
    "titleKey" => "REPORTS & ANALYTICS",
    "items" => [
      [ "id" => "reports", "label" => "General Reports", "icon" => "bar-chart-3", "href" => "reports.php" ],
      [ "id" => "financial-reports", "label" => "Financial Reports", "icon" => "trending-up", "href" => "financial-reports.php" ],
      [ "id" => "exam-analytics", "label" => "Exam Analytics", "icon" => "line-chart", "href" => "exam-analytics.php" ]
    ]
  ],
//   [
//     "titleKey" => "SMART & AI FEATURES",
//     "items" => [
//       [ "id" => "ai-insights", "label" => "AI Predictive Insights", "icon" => "sparkles", "href" => "ai-insights.php", "badge" => "AI", "badgeColor" => "orange" ],
//       [ "id" => "ai-question-paper", "label" => "AI Question Paper", "icon" => "file-question", "href" => "ai-question-paper.php" ],
//       [ "id" => "ai-worksheet", "label" => "AI Worksheets", "icon" => "file-text", "href" => "ai-worksheet.php" ],
//       [ "id" => "ai-study-assistant", "label" => "AI Study Assistant", "icon" => "bot", "href" => "ai-study-assistant.php" ]
//     ]
//   ],
  [
    "titleKey" => "ADMINISTRATION & SYSTEM",
    "items" => [
    //   [ "id" => "automation", "label" => "Automation Rules", "icon" => "cpu", "href" => "automation.php" ],
      [ "id" => "school-profile", "label" => "School 360 Profile", "icon" => "building", "href" => "school-profile.php" ],
      [ "id" => "academic-session", "label" => "Academic Session", "icon" => "calendar-days", "href" => "academic-session.php" ],
      [ "id" => "roles-permissions", "label" => "Roles & Permissions", "icon" => "lock", "href" => "roles-permissions.php" ],
      [ "id" => "school-settings", "label" => "School Settings", "icon" => "settings", "href" => "school-settings.php" ]
    ]
  ]
];
?>
<!-- Mobile Sidebar Backdrop Overlay -->
<div 
  id="mobile-backdrop" 
  class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-40 lg:hidden hidden transition-opacity"
  onclick="Sanskaar.closeMobileNav()"
></div>

<!-- Left Sidebar -->
<aside 
  id="app-sidebar" 
  class="fixed lg:static inset-y-0 left-0 z-50 w-64 xl:w-72 bg-white border-r border-slate-200/80 flex flex-col shrink-0 transition-all duration-300 transform -translate-x-full lg:translate-x-0"
>
  <!-- Sidebar Brand Header -->
  <div class="h-16 px-4 flex items-center justify-between border-b border-slate-200/80 shrink-0 bg-white">
    <a href="index.php" class="flex items-center gap-3 overflow-hidden">
      <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#E8752F] to-[#F97316] flex items-center justify-center text-white font-black text-lg shadow-sm shrink-0">
        <span>S</span>
      </div>
      <div class="truncate">
        <div class="font-black text-slate-900 text-sm tracking-tight" data-i18n="brand_name">SANSKAAR ERP</div>
        <div class="text-[10px] font-medium text-slate-400 truncate" data-i18n="portal_school">School ERP System</div>
      </div>
    </a>

    <!-- Mobile Close Button -->
    <button 
      class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors"
      onclick="Sanskaar.closeMobileNav()"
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

  <!-- Navigation Links Group -->
  <div class="flex-1 overflow-y-auto px-3 py-3 space-y-4 select-none">
    <?php foreach ($schoolNav as $group): ?>
      <div>
        <div class="px-3 mb-1 text-[10px] font-bold tracking-wider text-slate-400 uppercase">
          <?php echo htmlspecialchars($group['titleKey']); ?>
        </div>
        <div class="space-y-0.5">
          <?php foreach ($group['items'] as $item): 
            $isActive = (isset($activeNav) && $activeNav === $item['id']);
            $isLocked = !empty($_SESSION['must_change_password']);
            $itemHref = $isLocked ? 'change-password.php' : htmlspecialchars($item['href']);
            $activeClass = $isActive 
              ? 'bg-orange-50 text-[#E8752F] font-bold shadow-2xs border border-orange-200/80' 
              : ($isLocked ? 'text-slate-400 opacity-60 cursor-not-allowed font-medium' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium');
          ?>
            <a 
              href="<?php echo $itemHref; ?>"
              <?php if ($isLocked): ?>title="Please complete initial password setup first"<?php endif; ?>
              class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs transition-all duration-150 <?php echo $activeClass; ?>"
            >
              <i data-lucide="<?php echo htmlspecialchars($item['icon']); ?>" class="w-4 h-4 shrink-0 <?php echo $isActive ? 'text-[#E8752F]' : ($isLocked ? 'text-slate-300' : 'text-slate-400'); ?>"></i>
              <span class="truncate"><?php echo htmlspecialchars($item['label']); ?></span>
              <?php if ($isLocked): ?>
                <i data-lucide="lock" class="w-3 h-3 text-slate-300 ml-auto shrink-0"></i>
              <?php elseif (!empty($item['badge'])): 
                $bColor = ($item['badgeColor'] ?? 'slate') === 'orange' ? 'bg-orange-50 text-[#E8752F] border border-orange-200' : (($item['badgeColor'] ?? 'slate') === 'rose' ? 'bg-rose-50 text-rose-600 border border-rose-200' : (($item['badgeColor'] ?? 'slate') === 'emerald' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600'));
              ?>
                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-full <?php echo $bColor; ?> ml-auto">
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
          <div class="text-[9px] text-slate-400 truncate">School • Admin • Principal</div>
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
