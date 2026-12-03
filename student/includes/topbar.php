<?php
// student/includes/topbar.php - Student Sticky Topbar & Wrapper
$pageTitle = isset($pageTitle) ? $pageTitle : 'Student Dashboard';
$breadcrumb = isset($breadcrumb) ? $breadcrumb : 'Student';
$userName = $_SESSION['student_name'] ?? 'Student';
$userCode = $_SESSION['student_code'] ?? 'STU-001';
$rawAvatar = $_SESSION['student_photo'] ?? '';
if (!empty($rawAvatar) && strpos($rawAvatar, 'http') !== 0) {
    $relPath = ltrim($rawAvatar, '/');
    if (file_exists(__DIR__ . '/../../' . $relPath)) {
        $userAvatar = '../' . $relPath;
    } elseif (file_exists(__DIR__ . '/../' . $relPath)) {
        $userAvatar = $relPath;
    } else {
        $userAvatar = '';
    }
} else {
    $userAvatar = $rawAvatar;
}
$userClass = $_SESSION['student_class_name'] ?? 'Class';
$rootPrefix = '../';
$activeLang = function_exists('get_current_lang') ? get_current_lang() : 'en';
?>

<!-- Main Content Column Wrapper -->
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  
  <!-- Sticky Topbar Header -->
  <header class="h-16 px-4 md:px-6 flex items-center justify-between gap-4 border-b border-slate-200/80 bg-white/95 backdrop-blur-md sticky top-0 z-30 shrink-0">
    
    <!-- Left: Mobile Menu & Breadcrumbs -->
    <div class="flex items-center gap-3 min-w-0">
      <button 
        onclick="Sanskaar.toggleMobileNav()" 
        class="lg:hidden p-2 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors"
        title="Toggle Navigation"
      >
        <i data-lucide="menu" class="w-5 h-5"></i>
      </button>

      <div class="hidden sm:flex items-center gap-2 text-xs font-medium text-slate-400">
        <span><?php echo t($breadcrumb, $breadcrumb); ?></span>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300"></i>
        <span class="text-slate-900 font-bold text-sm truncate"><?php echo t($pageTitle, $pageTitle); ?></span>
      </div>
      <div class="sm:hidden text-slate-900 font-bold text-base truncate">
        <?php echo t($pageTitle, $pageTitle); ?>
      </div>
    </div>

    <!-- Center Search Bar (Command Palette Trigger) -->
    <div class="flex-1 max-w-md hidden md:block">
      <button 
        onclick="Sanskaar.openCommandPalette()"
        class="w-full flex items-center justify-between px-3.5 py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100/90 border border-slate-200 text-slate-400 text-xs transition-all group"
      >
        <div class="flex items-center gap-2 truncate">
          <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 group-hover:text-slate-600 transition-colors"></i>
          <span class="text-slate-500 font-medium truncate" data-i18n="search_placeholder"><?php echo t('search_placeholder'); ?></span>
        </div>
        <kbd class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-500 shadow-2xs shrink-0">Ctrl K</kbd>
      </button>
    </div>

    <!-- Right Controls: Quick Actions, Language, Panel Switcher, Notifications, User -->
    <div class="flex items-center gap-2 md:gap-3 shrink-0">
      <!-- Quick Pay Fee Button -->
      <a href="fees.php" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold text-xs transition-colors shadow-2xs">
        <i data-lucide="wallet" class="w-3.5 h-3.5"></i>
        <span data-i18n="fee_ledger"><?php echo t('fee_ledger', 'Fee Ledger'); ?></span>
      </a>

      <!-- Language Switcher: English | नेपाली -->
      <div class="flex items-center p-1 bg-slate-100 rounded-lg border border-slate-200/80" data-active-lang="<?php echo $activeLang; ?>">
        <button 
          id="btn-lang-en" 
          type="button"
          onclick="SanskaarLanguage.setLang('en_np')"
          class="px-2 py-0.5 rounded text-[11px] font-bold transition-all <?php echo $activeLang === 'en' ? 'bg-[#E8752F] text-white shadow-2xs' : 'text-slate-500 hover:text-slate-900'; ?>"
        >
          English
        </button>
        <button 
          id="btn-lang-ne" 
          type="button"
          onclick="SanskaarLanguage.setLang('np_en')"
          class="px-2 py-0.5 rounded text-[11px] font-bold transition-all <?php echo $activeLang === 'ne' ? 'bg-[#E8752F] text-white shadow-2xs' : 'text-slate-500 hover:text-slate-900'; ?>"
        >
          नेपाली
        </button>
      </div>

      <!-- Panel Switcher Dropdown -->
      <div class="relative" id="panel-switcher-dropdown-container">
        <button 
          onclick="Sanskaar.togglePanelMenu()"
          class="hidden sm:flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200/80 text-slate-700 rounded-lg text-xs font-semibold transition-colors border border-slate-200"
          title="Switch Application Panel"
        >
          <i data-lucide="layers" class="w-3.5 h-3.5 text-[#E8752F]"></i>
          <span class="capitalize" data-i18n="portal_student"><?php echo t('portal_student', 'Student'); ?></span>
          <i data-lucide="chevron-down" class="w-3 h-3 opacity-60"></i>
        </button>

        <!-- Panel Menu Dropdown -->
        <div id="panel-switcher-menu" class="hidden absolute right-0 mt-2 w-64 bg-white rounded-2xl shadow-xl border border-slate-200 py-2 z-50 animate-slide-down">
          <div class="px-4 py-2 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase tracking-wider" data-i18n="switch_panel">
            <?php echo t('switch_panel'); ?>
          </div>
          <a href="<?php echo $rootPrefix; ?>admin/index.php" class="px-4 py-2 flex items-center gap-3 hover:bg-orange-50 transition-colors text-slate-700">
            <div class="w-7 h-7 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
              <i data-lucide="shield" class="w-3.5 h-3.5"></i>
            </div>
            <div>
              <div class="text-xs font-bold leading-tight" data-i18n="portal_admin"><?php echo t('portal_admin'); ?></div>
              <div class="text-[9px] text-slate-400">Platform SaaS Admin</div>
            </div>
          </a>
          <a href="<?php echo $rootPrefix; ?>school/index.php" class="px-4 py-2 flex items-center gap-3 hover:bg-orange-50 transition-colors text-slate-700">
            <div class="w-7 h-7 rounded-lg bg-orange-50 text-[#E8752F] flex items-center justify-center shrink-0">
              <i data-lucide="school" class="w-3.5 h-3.5"></i>
            </div>
            <div>
              <div class="text-xs font-bold leading-tight" data-i18n="portal_school"><?php echo t('portal_school'); ?></div>
              <div class="text-[9px] text-slate-400">Operations & Management</div>
            </div>
          </a>
          <a href="<?php echo $rootPrefix; ?>principal/index.php" class="px-4 py-2 flex items-center gap-3 hover:bg-orange-50 transition-colors text-slate-700">
            <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
              <i data-lucide="award" class="w-3.5 h-3.5"></i>
            </div>
            <div>
              <div class="text-xs font-bold leading-tight" data-i18n="portal_principal"><?php echo t('portal_principal'); ?></div>
              <div class="text-[9px] text-slate-400">Academic Leadership & CDC</div>
            </div>
          </a>
          <a href="<?php echo $rootPrefix; ?>accountant/index.php" class="px-4 py-2 flex items-center gap-3 hover:bg-orange-50 transition-colors text-slate-700">
            <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
              <i data-lucide="wallet" class="w-3.5 h-3.5"></i>
            </div>
            <div>
              <div class="text-xs font-bold leading-tight" data-i18n="portal_accountant"><?php echo t('portal_accountant'); ?></div>
              <div class="text-[9px] text-slate-400">Fee Ledger & Accounts</div>
            </div>
          </a>
          <a href="<?php echo $rootPrefix; ?>teacher/index.php" class="px-4 py-2 flex items-center gap-3 hover:bg-orange-50 transition-colors text-slate-700">
            <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
              <i data-lucide="book-open" class="w-3.5 h-3.5"></i>
            </div>
            <div>
              <div class="text-xs font-bold leading-tight" data-i18n="portal_teacher"><?php echo t('portal_teacher'); ?></div>
              <div class="text-[9px] text-slate-400">Classroom & Marks Entry</div>
            </div>
          </a>
          <a href="<?php echo $rootPrefix; ?>student/index.php" class="px-4 py-2 flex items-center gap-3 hover:bg-orange-50 transition-colors bg-orange-50/60 font-bold text-[#E8752F]">
            <div class="w-7 h-7 rounded-lg bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
              <i data-lucide="graduation-cap" class="w-3.5 h-3.5"></i>
            </div>
            <div>
              <div class="text-xs font-bold leading-tight" data-i18n="portal_student"><?php echo t('portal_student'); ?></div>
              <div class="text-[9px] text-slate-400">Learner & Parent Portal</div>
            </div>
          </a>
        </div>
      </div>

      <!-- Notification Bell -->
      <div class="relative" id="notifications-container">
        <button 
          onclick="Sanskaar.toggleNotifications()"
          class="relative p-2 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors"
          title="Notifications"
        >
          <i data-lucide="bell" class="w-5 h-5"></i>
          <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-[#E8752F] ring-2 ring-white"></span>
        </button>

        <div id="notifications-menu" class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-2xl border border-slate-200 py-3 z-50 animate-slide-down">
          <div class="px-4 pb-2 border-b border-slate-100 flex items-center justify-between">
            <div>
              <h4 class="font-bold text-slate-900 text-sm" data-i18n="notifications"><?php echo t('notifications'); ?></h4>
              <p class="text-[11px] text-slate-400">School Notices & Homework</p>
            </div>
            <button onclick="Toast.info('Marked Read', 'All updates cleared')" class="text-xs text-[#E8752F] font-semibold hover:underline" data-i18n="mark_all_read"><?php echo t('mark_all_read'); ?></button>
          </div>
<?php
  $topbar_notifications = [];
  try {
      if(isset($pdo)) {
          $sId = function_exists('get_school_id') ? get_school_id() : 1;
          $top_stmt = $pdo->prepare("SELECT title as action_performed, created_at, notice_type as security_state FROM school_notices WHERE school_id = ? ORDER BY id DESC LIMIT 5");
          $top_stmt->execute([$sId]);
          $topbar_notifications = $top_stmt->fetchAll();
      }
  } catch (Exception $e) {}
?>
          <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 text-xs">
            <?php if(empty($topbar_notifications)): ?>
              <div class="p-4 text-center text-slate-400">No new notices.</div>
            <?php else: ?>
              <?php foreach($topbar_notifications as $notif): 
                  $icon = 'bell';
                  $iconColor = 'text-[#E8752F] bg-orange-50';
              ?>
              <div class="p-3.5 hover:bg-slate-50 flex gap-3 cursor-pointer">
                <div class="w-8 h-8 rounded-full <?php echo $iconColor; ?> flex items-center justify-center shrink-0">
                  <i data-lucide="<?php echo $icon; ?>" class="w-4 h-4"></i>
                </div>
                <div>
                  <div class="font-bold text-slate-900"><?php echo htmlspecialchars($notif['security_state'] ?? 'School Notice'); ?></div>
                  <p class="text-[11px] text-slate-500 mt-0.5"><?php echo htmlspecialchars($notif['action_performed']); ?></p>
                  <span class="text-[10px] text-slate-400"><?php echo htmlspecialchars($notif['created_at']); ?></span>
                </div>
              </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- User Profile Menu -->
      <div class="relative" id="user-profile-container">
        <button 
          onclick="Sanskaar.toggleUserMenu()"
          class="flex items-center gap-2 p-1 rounded-xl hover:bg-slate-100 transition-colors"
        >
          <?php if (!empty($userAvatar)): ?>
            <img src="<?php echo htmlspecialchars($userAvatar); ?>" alt="User" class="w-8 h-8 rounded-full object-cover ring-2 ring-slate-200">
          <?php else: ?>
            <div class="w-8 h-8 rounded-full bg-orange-100 text-[#E8752F] font-bold text-xs flex items-center justify-center ring-2 ring-slate-200">
              <?php echo mb_strtoupper(mb_substr($userName ?: 'S', 0, 1, 'UTF-8'), 'UTF-8'); ?>
            </div>
          <?php endif; ?>
          <div class="hidden md:block text-left">
            <div class="text-xs font-bold text-slate-800 leading-tight"><?php echo htmlspecialchars($userName); ?></div>
            <div class="text-[10px] font-medium text-slate-400"><?php echo htmlspecialchars($userClass); ?></div>
          </div>
          <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 hidden md:block"></i>
        </button>

        <div id="user-profile-menu" class="hidden absolute right-0 mt-2 w-64 bg-white rounded-2xl shadow-xl border border-slate-200 py-2 z-50 animate-slide-down">
          <div class="px-4 py-2 border-b border-slate-100">
            <div class="font-bold text-sm text-slate-900"><?php echo htmlspecialchars($userName); ?></div>
            <div class="text-xs text-slate-400"><?php echo htmlspecialchars($userCode); ?> • <?php echo htmlspecialchars($userClass); ?></div>
            <span class="inline-block mt-1.5 px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold" data-i18n="session_active">Session Active</span>
          </div>
          <div class="py-1">
            <a href="profile.php" class="w-full px-4 py-2 text-left text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2.5">
              <i data-lucide="user" class="w-4 h-4 text-slate-400"></i>
              <span data-i18n="my_profile">My Profile</span>
            </a>
            <a href="results.php" class="w-full px-4 py-2 text-left text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2.5">
              <i data-lucide="award" class="w-4 h-4 text-slate-400"></i>
              <span>Terminal Results</span>
            </a>
          </div>
          <div class="border-t border-slate-100 pt-1">
            <a href="logout.php" class="w-full px-4 py-2 text-left text-xs text-rose-600 hover:bg-rose-50 flex items-center gap-2.5">
              <i data-lucide="log-out" class="w-4 h-4 text-rose-500"></i>
              <span data-i18n="logout"><?php echo t('logout'); ?></span>
            </a>
          </div>
        </div>
      </div>

    </div>
  </header>

  <!-- Flash Alerts Container -->
  <?php 
  $flash = function_exists('get_student_flash') ? get_student_flash() : ($_SESSION['student_flash'] ?? null);
  if ($flash): 
      $alertColor = $flash['type'] === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 
                   ($flash['type'] === 'warning' ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-rose-50 border-rose-200 text-rose-800');
  ?>
    <div class="mx-4 sm:mx-6 mt-4 p-4 rounded-xl border <?php echo $alertColor; ?> flex items-center justify-between text-xs font-semibold shadow-xs">
      <div class="flex items-center gap-2.5">
        <i data-lucide="<?php echo $flash['type'] === 'success' ? 'check-circle' : 'alert-circle'; ?>" class="w-4 h-4 shrink-0"></i>
        <span><?php echo htmlspecialchars($flash['message']); ?></span>
      </div>
      <button onclick="this.parentElement.remove()" class="p-1 hover:opacity-75">
        <i data-lucide="x" class="w-3.5 h-3.5"></i>
      </button>
    </div>
  <?php endif; ?>

  <!-- Scrollable Main Content -->
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">