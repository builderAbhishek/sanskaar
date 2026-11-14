<?php
// accountant/includes/sidebar.php - Accountant Navigation Sidebar Shell
$schoolId = get_school_id();

// Dynamic badges from MySQL
$sb_pending_count = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM fee_invoices WHERE school_id = ? AND status != 'Paid'");
    $stmt->execute([$schoolId]);
    $sb_pending_count = (int)$stmt->fetchColumn();
} catch (\Exception $e) {}

$sb_today_collected = 'रू 0';
try {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(paid_amount), 0) FROM fee_invoices WHERE school_id = ? AND payment_date = ?");
    $stmt->execute([$schoolId, $today]);
    $amt = (float)$stmt->fetchColumn();
    if ($amt > 0) {
        $sb_today_collected = 'रू ' . number_format($amt / 1000, 1) . 'k';
    }
} catch (\Exception $e) {}

$accountantNav = [
    [
      "titleKey" => "OVERVIEW",
      "items" => [
        [ "id" => "dashboard", "label" => "Financial Dashboard", "icon" => "layout-dashboard", "href" => "index.php" ]
      ]
    ],
    [
      "titleKey" => "FEE COLLECTION",
      "items" => [
        [ "id" => "fee-collection", "label" => "Fee Collection POS", "icon" => "wallet", "href" => "fee-collection.php" ],
        [ "id" => "daily-collection", "label" => "Daily Collection", "icon" => "calendar", "href" => "daily-collection.php", "badge" => ($sb_today_collected !== 'रू 0' ? $sb_today_collected : null), "badgeColor" => "emerald" ],
        [ "id" => "fee-receipts", "label" => "Fee Receipts", "icon" => "printer", "href" => "fee-receipts.php" ],
        [ "id" => "pending-fees", "label" => "Pending Dues", "icon" => "alert-circle", "href" => "pending-fees.php", "badge" => ($sb_pending_count > 0 ? (string)$sb_pending_count . " Due" : null), "badgeColor" => "rose" ]
      ]
    ],
    [
      "titleKey" => "FEE MANAGEMENT",
      "items" => [
        [ "id" => "fee-structure", "label" => "Fee Structure", "icon" => "list", "href" => "fee-structure.php" ],
        [ "id" => "fee-records", "label" => "Master Fee Ledger", "icon" => "file-text", "href" => "fee-records.php" ],
        [ "id" => "discounts", "label" => "Scholarships & Discounts", "icon" => "percent", "href" => "discounts.php" ],
        [ "id" => "fines", "label" => "Late Fines & Penalties", "icon" => "alert-triangle", "href" => "fines.php" ]
      ]
    ],
    [
      "titleKey" => "ACCOUNTING",
      "items" => [
        [ "id" => "accounting", "label" => "Cash Book & Accounts", "icon" => "pie-chart", "href" => "accounting.php" ],
        [ "id" => "income", "label" => "Other Income", "icon" => "trending-up", "href" => "income.php" ],
        [ "id" => "expenses", "label" => "Operating Expenses", "icon" => "arrow-up-right", "href" => "expenses.php" ],
        [ "id" => "ledger", "label" => "General Ledger", "icon" => "book", "href" => "ledger.php" ],
        [ "id" => "journal-entries", "label" => "Journal Entries", "icon" => "file-edit", "href" => "journal-entries.php" ],
        [ "id" => "vouchers", "label" => "Vouchers Registry", "icon" => "file", "href" => "vouchers.php" ]
      ]
    ],
    [
      "titleKey" => "BANKING",
      "items" => [
        [ "id" => "bank-transactions", "label" => "Bank Transactions", "icon" => "landmark", "href" => "bank-transactions.php" ],
        [ "id" => "bank-reconciliation", "label" => "Bank Reconciliation", "icon" => "refresh-cw", "href" => "bank-reconciliation.php" ]
      ]
    ],
    [
      "titleKey" => "PAYROLL",
      "items" => [
        [ "id" => "salary", "label" => "Salary Disbursement", "icon" => "banknote", "href" => "salary.php" ],
        [ "id" => "payroll", "label" => "Staff Payroll Master", "icon" => "users", "href" => "payroll.php" ]
      ]
    ],
    [
      "titleKey" => "REPORTS & AUDIT",
      "items" => [
        [ "id" => "financial-reports", "label" => "Financial Statements", "icon" => "bar-chart-3", "href" => "financial-reports.php" ],
        [ "id" => "audit-reports", "label" => "Audit Trail & Logs", "icon" => "shield-check", "href" => "audit-reports.php" ]
      ]
    ],
    [
      "titleKey" => "ADMINISTRATION",
      "items" => [
        [ "id" => "notices", "label" => "Notice Board", "icon" => "bell", "href" => "notices.php" ],
        [ "id" => "profile", "label" => "Official Profile", "icon" => "user", "href" => "profile.php" ],
        [ "id" => "settings", "label" => "Finance Settings", "icon" => "settings", "href" => "settings.php" ]
      ]
    ]
];

$activeNav = $activeNav ?? 'dashboard';
?>

<!-- Mobile Sidebar Backdrop -->
<div id="mobile-backdrop" onclick="Sanskaar.closeMobileNav()" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-40 lg:hidden hidden transition-opacity"></div>

<!-- Accountant Sidebar Shell -->
<aside id="app-sidebar" class="fixed lg:static inset-y-0 left-0 z-50 w-64 xl:w-72 bg-white border-r border-slate-200/80 flex flex-col shrink-0 transition-all duration-300 transform -translate-x-full lg:translate-x-0">
  
  <!-- Logo & Institutional Header -->
  <div class="h-16 px-4 flex items-center justify-between border-b border-slate-200/80 shrink-0 bg-white">
    <a href="index.php" class="flex items-center gap-3 overflow-hidden">
      <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#E8752F] to-[#F97316] flex items-center justify-center text-white font-black text-lg shadow-sm shrink-0">
        <span>S</span>
      </div>
      <div class="truncate">
        <div class="font-black text-slate-900 text-sm tracking-tight" data-i18n="brand_name">SANSKAAR ERP</div>
        <div class="text-[10px] font-medium text-slate-400 truncate" data-i18n="portal_accountant">Accountant Portal</div>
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
    <?php foreach ($accountantNav as $section): ?>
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
              <?php if (isset($item['badge']) && $item['badge'] !== null): ?>
                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-full ml-auto <?php 
                  $bColor = $item['badgeColor'] ?? 'slate';
                  if ($bColor === 'emerald') echo 'bg-emerald-50 text-emerald-700 border border-emerald-200';
                  elseif ($bColor === 'rose') echo 'bg-rose-50 text-rose-600 border border-rose-200';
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
          <div class="text-[9px] text-slate-400 truncate">Accountant • School • Admin</div>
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
