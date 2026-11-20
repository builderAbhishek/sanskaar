<?php
// accountant/settings.php - Institutional Finance & Accounting Settings
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'settings';
$pageTitle = 'Finance Settings';
$breadcrumb = 'Administration';

// Handle Settings Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_settings') {
    enforce_financial_write('Save Accountant Settings');

    if (!verify_csrf()) {
        accountant_flash('error', 'Security token expired.');
        accountant_redirect('settings.php');
    }

    $receiptPrefix = sanitize_input($_POST['fee_receipt_prefix'] ?? 'KVSS-2083-REC-');
    $nextSeq = (int)($_POST['next_receipt_sequence'] ?? 1084);
    $sendSms = isset($_POST['send_fee_sms']) ? 1 : 0;
    $currency = sanitize_input($_POST['currency'] ?? 'NPR (रू) - Nepalese Rupee');
    $calendar = sanitize_input($_POST['academic_calendar'] ?? 'Bikram Sambat (B.S.) / वि.सं.');

    try {
        $stmt = $pdo->prepare("
            UPDATE school_settings 
            SET fee_receipt_prefix = ?, next_receipt_sequence = ?, send_fee_sms = ?, currency = ?, academic_calendar = ?
            WHERE school_id = ?
        ");
        $stmt->execute([$receiptPrefix, $nextSeq, $sendSms, $currency, $calendar, $schoolId]);

        accountant_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Updated Financial and Receipt Settings", 'Administration', 'SUCCESS');
        accountant_flash('success', 'Finance and billing preferences successfully updated.');
    } catch (\Exception $e) {
        accountant_flash('error', 'Update Error: ' . $e->getMessage());
    }
    accountant_redirect('settings.php');
}

// Fetch Settings
$settings = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM school_settings WHERE school_id = ? LIMIT 1");
    $stmt->execute([$schoolId]);
    $settings = $stmt->fetch();
} catch (\Exception $e) {}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>

  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-4xl mx-auto space-y-6">
      
      <!-- Top Action Bar -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Finance & Billing Settings</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Tax Receipt Sequence, Surcharges & Currency</p>
        </div>
      </div>

      <!-- Settings Form Card -->
      <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 space-y-6">
        <form method="POST" action="settings.php" class="space-y-6 text-xs">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="save_settings">

          <!-- Section 1: Invoicing & Receipt Sequence -->
          <div class="space-y-4">
            <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2 border-b border-slate-100 pb-3">
              <i data-lucide="receipt" class="w-4 h-4 text-emerald-600"></i>
              <span>Official Receipt Numbering & Prefix</span>
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Receipt Number Prefix</label>
                <input 
                  type="text" 
                  name="fee_receipt_prefix" 
                  value="<?php echo htmlspecialchars($settings['fee_receipt_prefix'] ?? 'KVSS-2083-REC-'); ?>" 
                  required 
                  class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono font-bold text-slate-900"
                >
                <span class="text-[10px] text-slate-400 mt-1 block">Prepended to all printed tax receipts</span>
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Next Sequential Receipt Number</label>
                <input 
                  type="number" 
                  name="next_receipt_sequence" 
                  value="<?php echo htmlspecialchars($settings['next_receipt_sequence'] ?? '1084'); ?>" 
                  required 
                  class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono font-bold text-slate-900"
                >
                <span class="text-[10px] text-slate-400 mt-1 block">Monotonically incremented sequence counter</span>
              </div>
            </div>
          </div>

          <!-- Section 2: Currency & Standard -->
          <div class="space-y-4">
            <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2 border-b border-slate-100 pb-3">
              <i data-lucide="globe" class="w-4 h-4 text-emerald-600"></i>
              <span>National Standards & Currency Configuration</span>
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">System Default Currency</label>
                <input 
                  type="text" 
                  name="currency" 
                  value="<?php echo htmlspecialchars($settings['currency'] ?? 'NPR (रू) - Nepalese Rupee'); ?>" 
                  readonly 
                  class="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-xl font-bold text-slate-700 cursor-not-allowed"
                >
                <span class="text-[10px] text-slate-400 mt-1 block">Standard Nepal Rastra Bank ISO Currency</span>
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Accounting Calendar</label>
                <select name="academic_calendar" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-medium">
                  <option value="Bikram Sambat (B.S.) / वि.सं." selected>Bikram Sambat (B.S.) / वि.सं.</option>
                  <option value="Gregorian Calendar (A.D.)">Gregorian Calendar (A.D.)</option>
                  <option value="Dual Calendar (B.S. Primary + A.D. Secondary)">Dual Calendar (B.S. + A.D.)</option>
                </select>
                <span class="text-[10px] text-slate-400 mt-1 block">Applied to financial billing cycles</span>
              </div>
            </div>
          </div>

          <!-- Section 3: SMS Alerts -->
          <div class="space-y-4">
            <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2 border-b border-slate-100 pb-3">
              <i data-lucide="send" class="w-4 h-4 text-emerald-600"></i>
              <span>Automated Sparrow SMS Triggers</span>
            </h3>

            <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
              <input 
                type="checkbox" 
                name="send_fee_sms" 
                value="1" 
                <?php echo ((int)($settings['send_fee_sms'] ?? 1) === 1) ? 'checked' : ''; ?> 
                class="rounded text-emerald-600 focus:ring-emerald-500 w-4 h-4"
              >
              <div>
                <span class="font-bold text-slate-900 block">Instant SMS Receipt Confirmation</span>
                <span class="text-[11px] text-slate-400">Send immediate payment confirmation SMS to student guardian upon counter collection</span>
              </div>
            </label>
          </div>

          <div class="pt-4 border-t border-slate-100 flex justify-end">
            <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold shadow-sm transition-colors">
              Save Finance Preferences
            </button>
          </div>
        </form>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
