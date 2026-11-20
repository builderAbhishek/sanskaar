<?php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}
require_once 'includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$activeNav = 'system-settings';
$pageTitle = 'Platform Settings';
$breadcrumb = 'Settings';

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// -------------------------------------------------------------
// POST Request Handlers: Update Settings
// -------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    // Verify CSRF token
    if (!hash_equals($_SESSION['csrf_token'], $postedCsrf)) {
        admin_flash('error', 'Security validation failed (Invalid CSRF token). Please try again.');
        admin_redirect('system-settings.php');
    }

    if ($action === 'update_settings') {
        $expected_keys = [
            'currency', 'timezone', 'academic_calendar', 'ui_language',
            'esewa_merchant_code', 'khalti_secret_key', 'sparrow_sms_key',
            'enforce_2fa', 'audit_log_fee_deletions', 'auto_daily_snapshot'
        ];

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) 
                                   VALUES (?, ?) 
                                   ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");

            foreach ($expected_keys as $k) {
                // Checkboxes are '0' when unchecked
                $val = isset($_POST[$k]) ? trim((string)$_POST[$k]) : '0';
                $stmt->execute([$k, $val]);
            }

            // Synchronize active language across session & cookie
            $savedLang = $_POST['ui_language'] ?? 'en_np';
            $activeLang = ($savedLang === 'np_en' || $savedLang === 'ne') ? 'ne' : 'en';
            $_SESSION['app_language'] = $activeLang;
            setcookie('sanskaar_lang', $activeLang, time() + 31536000, '/', '', false, false);
            set_runtime_lang($activeLang);

            $pdo->commit();

            // Log action in audit logs
            admin_log($pdo, (int)$_SESSION['admin_id'], null, 'Updated platform system configuration', 'Settings', 'SUCCESS');
            admin_flash('success', 'Platform environment variables updated successfully.');
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Settings update error: " . $e->getMessage());
            admin_flash('error', 'Database error updating settings: ' . $e->getMessage());
        }

        admin_redirect('system-settings.php');
    }
}

// -------------------------------------------------------------
// Load All Settings from Database (Source of Truth)
// -------------------------------------------------------------
$settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    error_log("Settings load error: " . $e->getMessage());
}

// Determine active language from DB
$currentUiLang = $settings['ui_language'] ?? 'en_np';
$activeLang = ($currentUiLang === 'np_en' || $currentUiLang === 'ne') ? 'ne' : 'en';
$_SESSION['app_language'] = $activeLang;

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<!-- Main Viewport Area -->
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>

  <!-- Main Viewport Page Content -->
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">

      <!-- Flash Notification Banner -->
      <?php if (!empty($_SESSION['admin_flash'])): 
          $flash = $_SESSION['admin_flash'];
          unset($_SESSION['admin_flash']);
          $isSuccess = ($flash['type'] === 'success');
      ?>
      <div class="mb-6 p-3.5 rounded-xl border flex items-center justify-between <?php echo $isSuccess ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'; ?>">
        <div class="flex items-center gap-2.5 text-xs font-semibold">
          <i data-lucide="<?php echo $isSuccess ? 'check-circle' : 'alert-circle'; ?>" class="w-4 h-4 shrink-0"></i>
          <span><?php echo htmlspecialchars($flash['message']); ?></span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>
      <?php endif; ?>

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="admin_system_settings"><?php echo t('admin_system_settings', 'SaaS Platform Configuration'); ?></h1>
          <p class="text-xs text-slate-500 mt-1" data-i18n="settings_subtitle"><?php echo t('settings_subtitle', 'Multi-tenant environment parameters, Nepal payment gateways and system policies'); ?></p>
        </div>
        <div class="flex items-center gap-2">
          <!-- Reset / Reload Button -->
          <a href="system-settings.php" class="px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5" title="Discard unsaved changes">
            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5 text-slate-400"></i>
            <span data-i18n="settings_reset_btn"><?php echo t('settings_reset_btn', 'Reset Changes'); ?></span>
          </a>
          <!-- Save Button -->
          <button type="submit" form="settings-form" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="save" class="w-4 h-4"></i>
            <span data-i18n="settings_save_btn"><?php echo t('settings_save_btn', 'Save Configuration'); ?></span>
          </button>
        </div>
      </div>

      <form id="settings-form" method="POST" action="system-settings.php" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <input type="hidden" name="action" value="update_settings">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
        
        <!-- Left 2 Cols: Settings Forms -->
        <div class="lg:col-span-2 space-y-6">
          
          <!-- Nepal Localization Parameters -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <h3 class="text-sm font-bold text-slate-900 mb-4 flex items-center gap-2">
              <i data-lucide="globe" class="w-4 h-4 text-[#E8752F]"></i>
              <span data-i18n="settings_localization"><?php echo t('settings_localization', 'Nepal Localization & Calendar Standards'); ?></span>
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
              <div>
                <label class="block font-semibold text-slate-700 mb-1" data-i18n="settings_currency"><?php echo t('settings_currency', 'Standard Currency'); ?></label>
                <input type="text" name="currency" value="<?php echo htmlspecialchars($settings['currency'] ?? 'Nepalese Rupee (रू / NPR)'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 focus:border-[#E8752F] focus:outline-none">
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1" data-i18n="settings_timezone"><?php echo t('settings_timezone', 'Timezone'); ?></label>
                <input type="text" name="timezone" value="<?php echo htmlspecialchars($settings['timezone'] ?? 'Asia/Kathmandu'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 focus:border-[#E8752F] focus:outline-none">
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1" data-i18n="settings_calendar"><?php echo t('settings_calendar', 'Primary Academic Calendar'); ?></label>
                <select name="academic_calendar" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 font-medium focus:outline-none focus:border-[#E8752F]">
                  <option value="bs_ad" <?php echo (!isset($settings['academic_calendar']) || $settings['academic_calendar'] == 'bs_ad') ? 'selected' : ''; ?>>Bikram Sambat (B.S.) with Gregorian (A.D.) dual display</option>
                  <option value="ad_only" <?php echo (isset($settings['academic_calendar']) && $settings['academic_calendar'] == 'ad_only') ? 'selected' : ''; ?>>Gregorian (A.D.) only</option>
                </select>
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1" data-i18n="settings_language"><?php echo t('settings_language', 'Default UI Language'); ?></label>
                <select name="ui_language" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 font-medium focus:outline-none focus:border-[#E8752F]">
                  <option value="en_np" <?php echo ($currentUiLang === 'en_np' || $currentUiLang === 'en') ? 'selected' : ''; ?>>English (Primary) + नेपाली (Secondary)</option>
                  <option value="np_en" <?php echo ($currentUiLang === 'np_en' || $currentUiLang === 'ne') ? 'selected' : ''; ?>>नेपाली (Primary) + English (Secondary)</option>
                </select>
              </div>
            </div>
          </div>

          <!-- Payment Gateway Credentials -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <h3 class="text-sm font-bold text-slate-900 mb-4 flex items-center gap-2">
              <i data-lucide="key" class="w-4 h-4 text-emerald-600"></i>
              <span data-i18n="settings_gateways"><?php echo t('settings_gateways', 'API Gateways & Master Credentials'); ?></span>
            </h3>
            <div class="space-y-4 text-xs">
              <div>
                <div class="flex items-center justify-between mb-1">
                  <label class="font-semibold text-slate-700" data-i18n="settings_esewa"><?php echo t('settings_esewa', 'eSewa Merchant Code (SC_CODE)'); ?></label>
                  <span class="text-[10px] text-emerald-600 font-bold">Live Production</span>
                </div>
                <input type="text" name="esewa_merchant_code" value="<?php echo htmlspecialchars($settings['esewa_merchant_code'] ?? ''); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-slate-800 focus:border-[#E8752F] focus:outline-none">
              </div>

              <div>
                <div class="flex items-center justify-between mb-1">
                  <label class="font-semibold text-slate-700" data-i18n="settings_khalti"><?php echo t('settings_khalti', 'Khalti Secret Key (Live)'); ?></label>
                  <span class="text-[10px] text-emerald-600 font-bold">Verified</span>
                </div>
                <input type="password" name="khalti_secret_key" value="<?php echo htmlspecialchars($settings['khalti_secret_key'] ?? ''); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-slate-800 focus:border-[#E8752F] focus:outline-none">
              </div>

              <div>
                <div class="flex items-center justify-between mb-1">
                  <label class="font-semibold text-slate-700" data-i18n="settings_sparrow"><?php echo t('settings_sparrow', 'Sparrow SMS Nepal API Key'); ?></label>
                  <span class="text-[10px] text-emerald-600 font-bold">Token Config</span>
                </div>
                <input type="password" name="sparrow_sms_key" value="<?php echo htmlspecialchars($settings['sparrow_sms_key'] ?? ''); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-slate-800 focus:border-[#E8752F] focus:outline-none">
              </div>
            </div>
          </div>

        </div>

        <!-- Right Col: Security Policies & Infrastructure -->
        <div class="space-y-6">
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs text-xs">
            <h4 class="font-bold text-slate-900 mb-3 flex items-center gap-2">
              <i data-lucide="shield" class="w-4 h-4 text-blue-600"></i>
              <span data-i18n="settings_security"><?php echo t('settings_security', 'Platform Security Policies'); ?></span>
            </h4>
            <div class="space-y-3">
              <label class="flex items-center gap-2.5 text-slate-700 cursor-pointer">
                <input type="checkbox" name="enforce_2fa" value="1" <?php echo (!isset($settings['enforce_2fa']) || $settings['enforce_2fa'] == '1') ? 'checked' : ''; ?> class="rounded text-[#E8752F] focus:ring-[#E8752F]">
                <span class="font-medium" data-i18n="settings_enforce_2fa"><?php echo t('settings_enforce_2fa', 'Enforce Two-Factor Auth for all Principals'); ?></span>
              </label>
              <label class="flex items-center gap-2.5 text-slate-700 cursor-pointer">
                <input type="checkbox" name="audit_log_fee_deletions" value="1" <?php echo (!isset($settings['audit_log_fee_deletions']) || $settings['audit_log_fee_deletions'] == '1') ? 'checked' : ''; ?> class="rounded text-[#E8752F] focus:ring-[#E8752F]">
                <span class="font-medium" data-i18n="settings_audit_fees"><?php echo t('settings_audit_fees', 'Mandatory Audit Log for Student Fee Deletions'); ?></span>
              </label>
              <label class="flex items-center gap-2.5 text-slate-700 cursor-pointer">
                <input type="checkbox" name="auto_daily_snapshot" value="1" <?php echo (!isset($settings['auto_daily_snapshot']) || $settings['auto_daily_snapshot'] == '1') ? 'checked' : ''; ?> class="rounded text-[#E8752F] focus:ring-[#E8752F]">
                <span class="font-medium" data-i18n="settings_daily_snapshot"><?php echo t('settings_daily_snapshot', 'Automatic daily snapshot at 02:00 AM NPT'); ?></span>
              </label>
            </div>
          </div>

          <div class="bg-slate-900 text-white p-5 rounded-2xl shadow-lg text-xs">
            <h4 class="font-bold mb-2 flex items-center gap-2 text-emerald-400">
              <i data-lucide="check-circle" class="w-4 h-4"></i>
              <span data-i18n="settings_data_residency_title"><?php echo t('settings_data_residency_title', 'Nepal Data Residency'); ?></span>
            </h4>
            <p class="text-slate-300 text-[11px] leading-relaxed" data-i18n="settings_data_residency_desc">
              <?php echo t('settings_data_residency_desc', 'All student records, exam marksheets, and biometric timestamps are encrypted and hosted with multi-region redundancy adhering to Nepal Ministry of Education IT Directives.'); ?>
            </p>
          </div>
        </div>

      </form>
    </div>
<?php require_once 'includes/footer.php'; ?>
