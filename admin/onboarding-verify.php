<?php
// admin/onboarding-verify.php - Platform Administrator First-Time Profile Verification & Onboarding Completion
define('SANSKAAR_ONBOARDING_VERIFY_PAGE', true);
require_once __DIR__ . '/../config/auth_service.php';
require_once __DIR__ . '/includes/db.php';

admin_auth_check();

$adminId = (int)$_SESSION['admin_id'];

// If the account has already completed onboarding, redirect straight to dashboard
if (empty($_SESSION['must_change_password'])) {
    admin_redirect('index.php');
}

$activeNav = 'settings';
$pageTitle = 'Profile Verification & Setup';
$breadcrumb = 'Onboarding';
$error = '';

// Fetch current administrator profile from database
$stmt = $pdo->prepare("SELECT id, name, login_id, email, role, status, created_at, password_changed_at FROM admin WHERE id = ? LIMIT 1");
$stmt->execute([$adminId]);
$admin = $stmt->fetch();

if (!$admin) {
    admin_flash('error', 'Administrator record not found.');
    admin_redirect('login.php');
}

// Handle Verification Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $error = 'Security validation failed (Invalid CSRF). Please refresh and try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $ack = !empty($_POST['acknowledge_obligations']);

        if (empty($name)) {
            $error = 'Full Name is required.';
        } elseif (!$ack) {
            $error = 'Please acknowledge your platform administrative security obligations before proceeding.';
        } else {
            try {
                // Update verified name
                $upStmt = $pdo->prepare("UPDATE admin SET name = ?, updated_at = NOW() WHERE id = ?");
                $upStmt->execute([$name, $adminId]);
                $_SESSION['admin_name'] = $name;

                // Complete onboarding
                sanskaar_v2_complete_onboarding($pdo, 'Platform_Admin', $adminId, null);

                // Audit log
                admin_log($pdo, $adminId, null, "Platform Administrator '$name' completed first-time profile verification & onboarding", 'Onboarding', 'SUCCESS');

                admin_flash('success', "Welcome to Sanskaar ERP! Your administrator onboarding is complete, and full system access is now unlocked.");
                admin_redirect('index.php');
            } catch (\PDOException $e) {
                $error = 'Database error completing profile verification: ' . $e->getMessage();
            }
        }
    }
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-3xl mx-auto w-full space-y-6">

      <!-- Header -->
      <div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Profile Verification & Account Onboarding</h1>
        <p class="text-xs text-slate-500 mt-1">Step 3 of 4: Review and verify your platform administrator particulars.</p>
      </div>

      <!-- 4-Step Onboarding Progress Indicator -->
      <div class="p-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between max-w-lg mx-auto text-xs font-semibold">
          <div class="flex items-center gap-1.5 text-emerald-600">
            <div class="w-6 h-6 rounded-full bg-emerald-100 flex items-center justify-center font-bold text-emerald-700">✓</div>
            <span class="hidden sm:inline">Account Activated</span>
          </div>
          <div class="h-0.5 w-6 sm:w-12 bg-emerald-200"></div>
          <div class="flex items-center gap-1.5 text-emerald-600">
            <div class="w-6 h-6 rounded-full bg-emerald-100 flex items-center justify-center font-bold text-emerald-700">✓</div>
            <span>Password Setup</span>
          </div>
          <div class="h-0.5 w-6 sm:w-12 bg-indigo-200"></div>
          <div class="flex items-center gap-1.5 text-indigo-600 font-bold">
            <div class="w-6 h-6 rounded-full bg-indigo-600 text-white flex items-center justify-center font-bold">3</div>
            <span>Profile Verification</span>
          </div>
          <div class="h-0.5 w-6 sm:w-12 bg-slate-200"></div>
          <div class="flex items-center gap-1.5 text-slate-400">
            <div class="w-6 h-6 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center font-bold">4</div>
            <span class="hidden sm:inline">Complete</span>
          </div>
        </div>
      </div>

      <?php if (!empty($error)): ?>
      <div class="p-4 rounded-2xl border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium flex items-center gap-2">
        <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
        <span><?php echo htmlspecialchars($error); ?></span>
      </div>
      <?php endif; ?>

      <!-- Verification Form -->
      <form method="POST" action="onboarding-verify.php" class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-6">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

        <div class="border-b border-slate-100 pb-4">
          <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
            <i data-lucide="user-check" class="w-4 h-4 text-indigo-600"></i>
            <span>Administrator Identity Verification</span>
          </h2>
          <p class="text-xs text-slate-500 mt-0.5">Please confirm your personal identification details.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
              Full Legal Name <span class="text-rose-500">*</span>
            </label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($admin['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required
                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
              Official Email Address <span class="text-slate-400 font-normal">(Immutable)</span>
            </label>
            <input type="email" value="<?php echo htmlspecialchars($admin['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" disabled
                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-500 cursor-not-allowed">
          </div>
        </div>

        <!-- Role & Privilege Checklist -->
        <div class="border-t border-slate-100 pt-5">
          <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 flex items-center gap-2">
            <i data-lucide="shield" class="w-4 h-4 text-indigo-600"></i>
            <span>Account Privileges & Security Overview</span>
          </h2>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100">
              <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Assigned Role</span>
              <span class="text-xs font-bold text-indigo-700 mt-1 inline-flex items-center gap-1">
                <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                <?php echo htmlspecialchars($admin['role'] ?? 'Platform_Admin'); ?>
              </span>
            </div>

            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100">
              <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Account State</span>
              <span class="text-xs font-bold text-emerald-700 mt-1 inline-flex items-center gap-1">
                <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                <?php echo htmlspecialchars($admin['status'] ?? 'Active'); ?>
              </span>
            </div>

            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100">
              <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Password Last Changed</span>
              <span class="text-xs font-bold text-slate-700 mt-1 inline-flex items-center gap-1">
                <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                <?php echo htmlspecialchars($admin['password_changed_at'] ?? 'Just Now'); ?>
              </span>
            </div>
          </div>
        </div>

        <!-- Security Agreement & Confirmation -->
        <div class="p-4 rounded-2xl bg-indigo-50/50 border border-indigo-100 space-y-3">
          <div class="flex items-start gap-3">
            <input type="checkbox" id="acknowledge_obligations" name="acknowledge_obligations" value="1" required
                   class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
            <label for="acknowledge_obligations" class="text-xs text-slate-700 leading-relaxed font-medium">
              I verify that my administrator particulars are accurate. I acknowledge my responsibility to safeguard sensitive institutional data, uphold platform security policies, and maintain audit integrity across Sanskaar ERP.
            </label>
          </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
          <a href="logout.php" class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition">
            Sign Out
          </a>
          <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700 transition shadow-sm flex items-center gap-2">
            <span>Confirm & Complete Onboarding</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </button>
        </div>
      </form>
    </div>
  </main>
</div>
<?php require_once 'includes/footer.php'; ?>
