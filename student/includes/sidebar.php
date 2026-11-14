<?php
// student/includes/sidebar.php - Student Portal Navigation Sidebar Shell
$schoolId = get_school_id();
$studentId = get_student_id();

// Query dynamic student badges from database
$sb_att_rate = '96.8%';
$sb_pending_hw = 0;
$sb_gpa = '3.92';
$sb_unpaid_invoices = 0;
$sb_notices_count = 0;

if (isset($pdo) && $studentId > 0) {
    try {
        // Attendance Rate
        $stmt = $pdo->prepare("SELECT attendance_rate, gpa, class_id FROM students WHERE id = ? AND school_id = ?");
        $stmt->execute([$studentId, $schoolId]);
        $stRow = $stmt->fetch();
        if ($stRow) {
            $sb_att_rate = number_format((float)($stRow['attendance_rate'] ?? 96.8), 1) . '%';
            $sb_gpa = 'GPA ' . ($stRow['gpa'] ?? '3.92');
            $studentClassId = (int)$stRow['class_id'];

            // Pending Homework
            $hwStmt = $pdo->prepare("
                SELECT COUNT(h.id) 
                FROM homework h
                LEFT JOIN student_homework_status shs ON shs.homework_id = h.id AND shs.student_id = ?
                WHERE h.school_id = ? AND h.class_id = ? AND h.status = 'Active' AND (shs.is_completed IS NULL OR shs.is_completed = 0)
            ");
            $hwStmt->execute([$studentId, $schoolId, $studentClassId]);
            $sb_pending_hw = (int)$hwStmt->fetchColumn();
        }

        // Unpaid / Partial Invoices
        $invStmt = $pdo->prepare("SELECT COUNT(*) FROM fee_invoices WHERE student_id = ? AND school_id = ? AND status != 'Paid'");
        $invStmt->execute([$studentId, $schoolId]);
        $sb_unpaid_invoices = (int)$invStmt->fetchColumn();

        // Notices
        $notStmt = $pdo->prepare("SELECT COUNT(*) FROM school_notices WHERE school_id = ? AND status = 'Active'");
        $notStmt->execute([$schoolId]);
        $sb_notices_count = (int)$notStmt->fetchColumn();

    } catch (\Exception $e) {}
}

$studentNav = [
    [
        "titleKey" => "OVERVIEW",
        "items" => [
            [ "id" => "dashboard", "label" => "Student Dashboard", "icon" => "layout-dashboard", "href" => "index.php" ],
            [ "id" => "profile", "label" => "My Profile", "icon" => "user", "href" => "profile.php" ]
        ]
    ],
    [
        "titleKey" => "ACADEMICS",
        "items" => [
            [ "id" => "attendance", "label" => "My Attendance", "icon" => "calendar-check", "href" => "attendance.php", "badge" => $sb_att_rate, "badgeColor" => "emerald" ],
            [ "id" => "timetable", "label" => "Class Routine", "icon" => "clock", "href" => "timetable.php" ],
            [ "id" => "homework", "label" => "Daily Homework", "icon" => "book-open", "href" => "homework.php", "badge" => ($sb_pending_hw > 0 ? "$sb_pending_hw Due" : null), "badgeColor" => "orange" ],
            [ "id" => "assignments", "label" => "Term Projects", "icon" => "clipboard-list", "href" => "assignments.php" ],
            [ "id" => "study-materials", "label" => "Study Materials", "icon" => "folder", "href" => "study-materials.php" ]
        ]
    ],
    [
        "titleKey" => "FINANCE",
        "items" => [
            [ "id" => "fees", "label" => "Fee Ledger & Pay", "icon" => "credit-card", "href" => "fees.php", "badge" => ($sb_unpaid_invoices > 0 ? "Dues" : "Cleared"), "badgeColor" => ($sb_unpaid_invoices > 0 ? "amber" : "emerald") ],
            [ "id" => "fee-receipts", "label" => "Fee Receipts", "icon" => "printer", "href" => "fee-receipts.php" ]
        ]
    ],
    [
        "titleKey" => "EXAMINATION",
        "items" => [
            [ "id" => "exams", "label" => "Exam Schedules", "icon" => "calendar", "href" => "exams.php" ],
            [ "id" => "results", "label" => "Terminal Results", "icon" => "award", "href" => "results.php", "badge" => $sb_gpa, "badgeColor" => "emerald" ]
        ]
    ],
    [
        "titleKey" => "COMMUNICATION",
        "items" => [
            [ "id" => "notices", "label" => "Notice Board", "icon" => "bell", "href" => "notices.php", "badge" => ($sb_notices_count > 0 ? (string)$sb_notices_count : null), "badgeColor" => "orange" ],
            [ "id" => "notifications", "label" => "SMS & Alerts", "icon" => "message-square", "href" => "notifications.php" ]
        ]
    ],
    [
        "titleKey" => "DOCUMENTS",
        "items" => [
            [ "id" => "certificates", "label" => "Certificates", "icon" => "file-check", "href" => "certificates.php" ]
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
        <div class="text-[10px] font-medium text-slate-400 truncate" data-i18n="portal_student">Student Portal</div>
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
    <?php foreach ($studentNav as $group): ?>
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
          <div class="text-[9px] text-slate-400 truncate">Student • School • Admin</div>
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
