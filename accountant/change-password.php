<?php
// accountant/change-password.php - Accountant Password Management
require_once __DIR__ . '/../config/auth_service.php';
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$accountantId = (int)($_SESSION['accountant_id'] ?? ($_SESSION['staff_id'] ?? 0));
$isMustChange = !empty($_SESSION['must_change_password']);
$activeNav = 'settings';
$pageTitle = $isMustChange ? 'First-Time Password Setup' : 'Change Password';
$breadcrumb = 'Security';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $error = 'Security validation failed (Invalid CSRF). Please refresh and try again.';
    } else {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $error = 'All fields are required.';
        } elseif (strlen($newPassword) < 8) {
            $error = 'New password must be at least 8 characters in length.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'New password and confirmation password do not match.';
        } elseif ($newPassword === $currentPassword) {
            $error = 'New password cannot be the same as your temporary or current password.';
        } else {
            // Verify current password from V2 accountants table
            $stmt = $pdo->prepare("SELECT password_hash FROM accountants WHERE id = ? AND school_id = ? LIMIT 1");
            $stmt->execute([$accountantId, $schoolId]);
            $user = $stmt->fetch();
            if (!$user) {
                // Legacy fallback check
                $stmt = $pdo->prepare("SELECT password_hash FROM staff_members WHERE id = ? AND school_id = ? LIMIT 1");
                $stmt->execute([$accountantId, $schoolId]);
                $user = $stmt->fetch();
            }

            if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
                $error = 'The current password you entered is incorrect.';
                accountant_log($pdo, $schoolId, $accountantId, 'Failed password change - Invalid current password', 'Security');
            } else {
            if ($isMustChange) {
                sanskaar_v2_step_password_update($pdo, 'Accountant', $accountantId, $schoolId, $newPassword);
                accountant_log($pdo, $schoolId, $accountantId, 'Accountant completed initial password setup step', 'Security');
                accountant_flash('success', 'Initial password updated successfully. Please verify your bursar & financial oversight profile to complete onboarding.');
                accountant_redirect('onboarding-verify.php');
            } else {
                sanskaar_v2_change_password($pdo, 'Accountant', $accountantId, $schoolId, $newPassword);
                accountant_log($pdo, $schoolId, $accountantId, 'Accountant updated account password', 'Security');
                accountant_flash('success', 'Your password has been changed successfully. You now have full access.');
                accountant_redirect('index.php');
            }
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
    <div class="max-w-xl mx-auto w-full">

      <!-- Breadcrumb & Header -->
      <div class="mb-6">
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">
          <?php echo $isMustChange ? 'Initial Password Setup' : 'Change Password'; ?>
        </h1>
        <p class="text-xs text-slate-500 mt-1">
          <?php echo $isMustChange ? 'Please update your temporary password to access the finance and billing workspace.' : 'Manage your accountant account credentials.'; ?>
        </p>
      </div>

      <?php if ($isMustChange): ?>
      <!-- 4-Step Onboarding Progress Indicator -->
      <div class="mb-6 p-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between max-w-lg mx-auto text-xs font-semibold">
          <div class="flex items-center gap-1.5 text-emerald-600">
            <div class="w-6 h-6 rounded-full bg-emerald-100 flex items-center justify-center font-bold text-emerald-700">✓</div>
            <span class="hidden sm:inline">Account Activated</span>
          </div>
          <div class="h-0.5 w-6 sm:w-12 bg-emerald-200"></div>
          <div class="flex items-center gap-1.5 text-indigo-600 font-bold">
            <div class="w-6 h-6 rounded-full bg-indigo-600 text-white flex items-center justify-center font-bold">2</div>
            <span>Password Setup</span>
          </div>
          <div class="h-0.5 w-6 sm:w-12 bg-slate-200"></div>
          <div class="flex items-center gap-1.5 text-slate-400">
            <div class="w-6 h-6 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center font-bold">3</div>
            <span class="hidden sm:inline">Profile Verification</span>
          </div>
          <div class="h-0.5 w-6 sm:w-12 bg-slate-200"></div>
          <div class="flex items-center gap-1.5 text-slate-400">
            <div class="w-6 h-6 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center font-bold">4</div>
            <span class="hidden sm:inline">Complete</span>
          </div>
        </div>
      </div>

      <div class="mb-6 p-4 rounded-2xl border-2 border-amber-300 bg-amber-50 text-slate-800 space-y-1 shadow-sm">
        <div class="flex items-center gap-2 text-xs font-bold text-amber-900 uppercase tracking-wider">
          <i data-lucide="shield-alert" class="w-4 h-4 text-amber-600"></i>
          <span>Password Change Required</span>
        </div>
        <p class="text-xs text-amber-800">
          This account was provisioned with a temporary initial password. For security compliance, you must choose a secure personal password before continuing.
        </p>
      </div>
      <?php endif; ?>

      <?php if (!empty($error)): ?>
      <div class="mb-6 p-4 rounded-2xl border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium flex items-center gap-2">
        <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
        <span><?php echo htmlspecialchars($error); ?></span>
      </div>
      <?php endif; ?>

      <!-- Password Change Form Card -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6">
        <form method="POST" action="change-password.php" class="space-y-4">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Current / Temporary Password *</label>
            <div class="relative">
              <input type="password" name="current_password" required placeholder="Enter current password" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F] pr-10">
              <button type="button" onclick="togglePassword(this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                <i data-lucide="eye" class="w-4 h-4"></i>
              </button>
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">New Password * (Min. 8 characters)</label>
            <div class="relative">
              <input type="password" name="new_password" required minlength="8" placeholder="Enter secure new password" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F] pr-10">
              <button type="button" onclick="togglePassword(this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                <i data-lucide="eye" class="w-4 h-4"></i>
              </button>
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Confirm New Password *</label>
            <div class="relative">
              <input type="password" name="confirm_password" required minlength="8" placeholder="Re-type new password" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F] pr-10">
              <button type="button" onclick="togglePassword(this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                <i data-lucide="eye" class="w-4 h-4"></i>
              </button>
            </div>
          </div>

          <div class="pt-2 flex items-center justify-between">
            <?php if ($isMustChange): ?>
              <a href="logout.php" class="text-xs text-slate-500 hover:text-slate-700 font-semibold flex items-center gap-1">
                <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                <span>Sign Out</span>
              </a>
            <?php else: ?>
              <a href="index.php" class="text-xs text-slate-500 hover:text-slate-700 font-semibold flex items-center gap-1">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>Cancel & Return</span>
              </a>
            <?php endif; ?>
            <button type="submit" class="px-5 py-2.5 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
              <i data-lucide="check" class="w-4 h-4"></i>
              <span>Save & Update Password</span>
            </button>
          </div>
        </form>
      </div>

    </div>
  </main>
</div>
<script>
function togglePassword(btn) {
  const input = btn.previousElementSibling;
  if (input.type === 'password') {
    input.type = 'text';
    btn.innerHTML = '<i data-lucide="eye-off" class="w-4 h-4"></i>';
  } else {
    input.type = 'password';
    btn.innerHTML = '<i data-lucide="eye" class="w-4 h-4"></i>';
  }
  lucide.createIcons();
}
</script>
<?php require_once 'includes/footer.php'; ?>
