<?php
$sb_school_count = 0;
$sb_mrr = 0;
$sb_support_open = 0;

try {
    if(isset($pdo)) {
        $st = $pdo->query("SELECT COUNT(id) as c, SUM(monthly_billing) as mrr FROM schools WHERE status = 'Active'");
        if($row = $st->fetch()) {
            $sb_school_count = (int)$row['c'];
            $sb_mrr = (float)$row['mrr'];
        }
        $st = $pdo->query("SELECT COUNT(id) as c FROM support_tickets WHERE status = 'Open'");
        if($row = $st->fetch()) {
            $sb_support_open = (int)$row['c'];
        }
    }
} catch (Exception $e) {}

$mrrFormatted = 'रू ' . number_format($sb_mrr / 100000, 2) . 'L';

$adminNav = [
    [
      "titleKey" => "nav_overview",
      "items" => [
        [ "id" => "dashboard", "labelKey" => "nav_dashboard", "icon" => "layout-dashboard", "href" => "index.php" ]
      ]
    ],
    [
      "titleKey" => "admin_schools",
      "items" => [
        [ "id" => "schools", "labelKey" => "admin_schools", "icon" => "building", "href" => "schools.php", "badge" => (string)$sb_school_count ],
        [ "id" => "school-details", "labelKey" => "admin_school_details", "icon" => "building-2", "href" => "school-details.php" ]
      ]
    ],
    [
      "titleKey" => "admin_users",
      "items" => [
        [ "id" => "users", "labelKey" => "admin_users", "icon" => "users", "href" => "users.php" ]
      ]
    ],
    [
      "titleKey" => "nav_finance",
      "items" => [
        [ "id" => "plans", "labelKey" => "admin_plans", "icon" => "layers", "href" => "plans.php" ],
        [ "id" => "subscriptions", "labelKey" => "admin_subscriptions", "icon" => "credit-card", "href" => "subscriptions.php", "badge" => $mrrFormatted, "badgeColor" => "emerald" ],
        [ "id" => "payments", "labelKey" => "admin_payments", "icon" => "wallet", "href" => "payments.php" ]
      ]
    ],
    [
      "titleKey" => "admin_support",
      "items" => [
        [ "id" => "support", "labelKey" => "admin_support", "icon" => "help-circle", "href" => "support.php", "badge" => $sb_support_open > 0 ? $sb_support_open . " Open" : "0 Open", "badgeColor" => $sb_support_open > 0 ? "rose" : "slate" ]
      ]
    ],
    [
      "titleKey" => "nav_reports",
      "items" => [
        [ "id" => "reports", "labelKey" => "admin_reports", "icon" => "bar-chart-3", "href" => "reports.php" ]
      ]
    ],
    [
      "titleKey" => "admin_system_settings",
      "items" => [
        [ "id" => "activity-logs", "labelKey" => "admin_activity_logs", "icon" => "activity", "href" => "activity-logs.php" ],
        [ "id" => "system-settings", "labelKey" => "admin_system_settings", "icon" => "settings", "href" => "system-settings.php" ]
      ]
    ]
];

$activeNav = isset($activeNav) ? $activeNav : 'dashboard';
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
        <div class="text-[10px] font-medium text-slate-400 truncate" data-i18n="portal_admin">Admin SaaS Panel</div>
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
    <?php foreach ($adminNav as $group): ?>
    <div>
      <div class="px-3 mb-1 text-[10px] font-bold tracking-wider text-slate-400 uppercase" data-i18n="<?php echo $group['titleKey']; ?>">
        <?php echo t($group['titleKey']); ?>
      </div>
      <div class="space-y-0.5">
        <?php foreach ($group['items'] as $item): 
            $isActive = ($item['id'] === $activeNav);
            $badgeHTML = '';
            if (isset($item['badge'])) {
                $bColors = 'bg-slate-100 text-slate-600';
                if (isset($item['badgeColor'])) {
                    if ($item['badgeColor'] === 'emerald') $bColors = 'bg-emerald-50 text-emerald-700 border border-emerald-200';
                    if ($item['badgeColor'] === 'orange') $bColors = 'bg-orange-50 text-[#E8752F] border border-orange-200 font-bold';
                    if ($item['badgeColor'] === 'rose') $bColors = 'bg-rose-50 text-rose-600 border border-rose-200';
                }
                $badgeHTML = '<span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-full ' . $bColors . ' ml-auto">' . $item['badge'] . '</span>';
            }
        ?>
        <a href="<?php echo $item['href']; ?>" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium transition-all <?php echo $isActive ? 'bg-orange-50 text-[#E8752F] font-bold shadow-2xs border border-orange-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900'; ?>">
          <i data-lucide="<?php echo $item['icon']; ?>" class="w-4 h-4 shrink-0 <?php echo $isActive ? 'text-[#E8752F]' : 'text-slate-400'; ?>"></i>
          <span class="truncate" data-i18n="<?php echo $item['labelKey']; ?>"><?php echo t($item['labelKey']); ?></span>
          <?php echo $badgeHTML; ?>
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
          <div class="text-[9px] text-slate-400 truncate">Admin • School • Student</div>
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
