<?php
// school/includes/topbar.php - School Manager Sticky Topbar
$pageTitle = isset($pageTitle) ? $pageTitle : 'Dashboard';
$breadcrumb = isset($breadcrumb) ? $breadcrumb : 'Overview';
$userRole = $_SESSION['staff_name'] ?? 'School Manager';
$userSub = $_SESSION['staff_role'] ?? 'Operations Director';
$userAvatar = 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=150&auto=format&fit=crop&q=80';
?>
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
      <span><?php echo htmlspecialchars($breadcrumb); ?></span>
      <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300"></i>
      <span class="text-slate-900 font-bold text-sm truncate"><?php echo htmlspecialchars($pageTitle); ?></span>
    </div>
    <div class="sm:hidden text-slate-900 font-bold text-base truncate">
      <?php echo htmlspecialchars($pageTitle); ?>
    </div>
  </div>

  <!-- Center Search Bar -->
  <div class="flex-1 max-w-md hidden md:block">
    <button 
      onclick="Sanskaar.openCommandPalette()"
      class="w-full flex items-center justify-between px-3.5 py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100/90 border border-slate-200 text-slate-400 text-xs transition-all group"
    >
      <div class="flex items-center gap-2 truncate">
        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 group-hover:text-slate-600 transition-colors"></i>
        <span class="text-slate-500 font-medium truncate">Search students, faculty, fee invoices (Ctrl + K)...</span>
      </div>
      <kbd class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-500 shadow-2xs shrink-0">Ctrl K</kbd>
    </button>
  </div>

  <!-- Right Controls: Language, Switcher, Notifications, User -->
  <div class="flex items-center gap-2 sm:gap-3">
    <!-- Quick Add Dropdown -->
    <div class="relative hidden sm:block" id="quick-add-container">
      <button 
        onclick="Sanskaar.toggleQuickAdd()"
        class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-orange-50 hover:bg-orange-100 text-[#E8752F] text-xs font-bold transition-colors border border-orange-200"
      >
        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
        <span>Quick Add</span>
      </button>

      <div id="quick-add-menu" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-2xl shadow-xl border border-slate-200 py-1.5 z-50 animate-slide-down text-xs">
        <a href="admissions.php" class="px-3.5 py-2 flex items-center gap-2.5 text-slate-700 hover:bg-orange-50 hover:text-[#E8752F] transition-colors">
          <i data-lucide="user-plus" class="w-4 h-4 text-[#E8752F]"></i>
          <span>New Admission</span>
        </a>
        <a href="fee-collection.php" class="px-3.5 py-2 flex items-center gap-2.5 text-slate-700 hover:bg-orange-50 hover:text-[#E8752F] transition-colors">
          <i data-lucide="wallet" class="w-4 h-4 text-emerald-600"></i>
          <span>Collect Fee POS</span>
        </a>
        <a href="attendance.php" class="px-3.5 py-2 flex items-center gap-2.5 text-slate-700 hover:bg-orange-50 hover:text-[#E8752F] transition-colors">
          <i data-lucide="calendar-check" class="w-4 h-4 text-orange-500"></i>
          <span>Mark Attendance</span>
        </a>
      </div>
    </div>

    <!-- Panel Switcher Button -->
    <div class="relative" id="panel-switcher-container">
      <button 
        onclick="Sanskaar.togglePanelMenu()"
        class="hidden sm:flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-slate-700 text-xs font-bold transition-colors"
      >
        <i data-lucide="grid" class="w-3.5 h-3.5 text-slate-500"></i>
        <span>Switch Panel</span>
      </button>

      <div id="panel-switcher-menu" class="hidden absolute right-0 mt-2 w-64 bg-white rounded-2xl shadow-2xl border border-slate-200 py-2 z-50 animate-slide-down">
        <div class="px-3 py-1.5 border-b border-slate-100">
          <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Nepal Multi-Panel Portal</div>
        </div>
        <a href="../admin/index.php" class="px-4 py-2.5 flex items-center gap-3 hover:bg-orange-50 transition-colors text-slate-700">
          <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
            <i data-lucide="shield" class="w-4 h-4"></i>
          </div>
          <div>
            <div class="text-xs font-bold leading-tight">Admin SaaS Panel</div>
            <div class="text-[10px] text-slate-400">Platform Management</div>
          </div>
        </a>
        <a href="index.php" class="px-4 py-2.5 flex items-center gap-3 bg-orange-50/60 font-bold text-[#E8752F]">
          <div class="w-8 h-8 rounded-lg bg-orange-50 text-[#E8752F] flex items-center justify-center shrink-0">
            <i data-lucide="school" class="w-4 h-4"></i>
          </div>
          <div>
            <div class="text-xs font-bold leading-tight">School ERP System</div>
            <div class="text-[10px] text-slate-400">Operations & Management</div>
          </div>
        </a>
        <a href="../student/index.html" class="px-4 py-2.5 flex items-center gap-3 hover:bg-orange-50 transition-colors text-slate-700">
          <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
            <i data-lucide="smartphone" class="w-4 h-4"></i>
          </div>
          <div>
            <div class="text-xs font-bold leading-tight">Student Portal</div>
            <div class="text-[10px] text-slate-400">Learner & Parent Experience</div>
          </div>
        </a>
      </div>
    </div>

    <!-- User Profile Dropdown -->
    <div class="flex items-center gap-2 pl-2 border-l border-slate-200">
      <img src="<?php echo htmlspecialchars($userAvatar); ?>" class="w-8 h-8 rounded-full object-cover ring-2 ring-slate-100">
      <div class="hidden lg:block text-left">
        <div class="text-xs font-bold text-slate-800 leading-tight"><?php echo htmlspecialchars($userRole); ?></div>
        <div class="text-[10px] text-slate-400 leading-tight"><?php echo htmlspecialchars($userSub); ?></div>
      </div>
      <a href="logout.php" title="Sign Out" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors">
        <i data-lucide="log-out" class="w-4 h-4"></i>
      </a>
    </div>

  </div>
</header>

<?php if (isset($_SESSION['school_flash'])): 
  $f = $_SESSION['school_flash'];
  unset($_SESSION['school_flash']);
  $isErr = ($f['type'] === 'error');
?>
  <div class="mx-6 mt-4 p-3 rounded-xl <?php echo $isErr ? 'bg-rose-50 text-rose-800 border border-rose-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200'; ?> flex items-center justify-between text-xs font-semibold">
    <div class="flex items-center gap-2">
      <i data-lucide="<?php echo $isErr ? 'alert-circle' : 'check-circle'; ?>" class="w-4 h-4"></i>
      <span><?php echo htmlspecialchars($f['message']); ?></span>
    </div>
    <button onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600">
      <i data-lucide="x" class="w-3.5 h-3.5"></i>
    </button>
  </div>
<?php endif; ?>
