<?php
// accountant/profile.php - Accountant Official Profile & Security
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$accountantId = (int)($_SESSION['accountant_id'] ?? ($_SESSION['staff_id'] ?? 7));
$activeNav = 'profile';
$pageTitle = 'Accountant Profile';
$breadcrumb = 'Administration';

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    if (!verify_csrf()) {
        accountant_flash('error', 'Security token expired.');
        accountant_redirect('profile.php');
    }

    $name = sanitize_input($_POST['name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $qualification = sanitize_input($_POST['qualification'] ?? '');

    if (!empty($name) && !empty($email)) {
        try {
            $stmt = $pdo->prepare("UPDATE accountants SET name = ?, email = ?, phone = ?, updated_at = NOW() WHERE id = ? AND school_id = ?");
            $stmt->execute([$name, $email, $phone, $accountantId, $schoolId]);

            try {
                $cStmt = $pdo->prepare("SELECT employee_code FROM accountants WHERE id = ? AND school_id = ?");
                $cStmt->execute([$accountantId, $schoolId]);
                $aCode = $cStmt->fetchColumn();
                if ($aCode) {
                    $stmtLegacy = $pdo->prepare("UPDATE staff_members SET name = ?, email = ?, phone = ?, qualification = ? WHERE staff_code = ? AND school_id = ? AND role = 'Accountant'");
                    $stmtLegacy->execute([$name, $email, $phone, $qualification, $aCode, $schoolId]);
                }
            } catch (\Throwable $t) {}

            $_SESSION['staff_name'] = $name;
            accountant_log($pdo, $schoolId, $accountantId, "Updated profile information for {$name}", 'Administration', 'SUCCESS');
            accountant_flash('success', 'Profile information successfully updated.');
        } catch (\Exception $e) {
            accountant_flash('error', 'Update Error: ' . $e->getMessage());
        }
    } else {
        accountant_flash('error', 'Name and Email are required.');
    }
    accountant_redirect('profile.php');
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    if (!verify_csrf()) {
        accountant_flash('error', 'Security token expired.');
        accountant_redirect('profile.php');
    }

    $currentPass = trim($_POST['current_password'] ?? '');
    $newPass = trim($_POST['new_password'] ?? '');
    $confirmPass = trim($_POST['confirm_password'] ?? '');

    if (empty($currentPass) || empty($newPass) || empty($confirmPass)) {
        accountant_flash('error', 'All password fields are required.');
    } elseif (strlen($newPass) < 8) {
        accountant_flash('error', 'New password must be at least 8 characters in length.');
    } elseif ($newPass !== $confirmPass) {
        accountant_flash('error', 'New password and confirmation password do not match.');
    } elseif ($newPass === $currentPass) {
        accountant_flash('error', 'New password cannot be the same as your current password.');
    } else {
        // Verify current password from V2 accountants table
        $stmt = $pdo->prepare("SELECT password_hash FROM accountants WHERE id = ? AND school_id = ? LIMIT 1");
        $stmt->execute([$accountantId, $schoolId]);
        $userRow = $stmt->fetch();
        if (!$userRow) {
            $stmtLegacy = $pdo->prepare("SELECT password_hash FROM staff_members WHERE id = ? AND school_id = ? LIMIT 1");
            $stmtLegacy->execute([$accountantId, $schoolId]);
            $userRow = $stmtLegacy->fetch();
        }

        if (!$userRow || !password_verify($currentPass, $userRow['password_hash'])) {
            accountant_flash('error', 'The current password you entered is incorrect.');
            accountant_log($pdo, $schoolId, $accountantId, 'Failed password change - Invalid current password', 'Security', 'FAILED');
        } else {
            sanskaar_v2_change_password($pdo, 'Accountant', $accountantId, $schoolId, $newPass);

            $_SESSION['must_change_password'] = 0;
            accountant_log($pdo, $schoolId, $accountantId, "Changed master account password", 'Security', 'SUCCESS');
            accountant_flash('success', 'Password successfully changed and secured.');
        }
    }
    accountant_redirect('profile.php');
}

// Fetch Profile from V2 accountants table (with legacy fallback)
$profile = null;
try {
    $stmt = $pdo->prepare("
        SELECT a.*, a.employee_code as staff_code, 'Accountant' as role, 'Accounts & Finance' as department,
               s.name as school_name, s.school_code
        FROM accountants a
        JOIN schools s ON s.id = a.school_id
        WHERE a.id = ? AND a.school_id = ?
        LIMIT 1
    ");
    $stmt->execute([$accountantId, $schoolId]);
    $profile = $stmt->fetch();
    if (!$profile) {
        $stmtLegacy = $pdo->prepare("SELECT * FROM staff_members WHERE id = ? AND school_id = ? LIMIT 1");
        $stmtLegacy->execute([$accountantId, $schoolId]);
        $profile = $stmtLegacy->fetch();
    }
} catch (\Exception $e) {}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>

  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-4xl mx-auto space-y-6">
      
      <!-- Top Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Accountant Official Profile</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Bursar & Financial Administrator Credentials</p>
        </div>
      </div>

      <!-- Identity Card -->
      <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 relative overflow-hidden">
        <div class="flex flex-col sm:flex-row items-center gap-6">
          <div class="w-20 h-20 rounded-2xl bg-gradient-to-tr from-[#E8752F] to-emerald-600 text-white font-black text-2xl flex items-center justify-center shadow-lg shadow-emerald-500/20 shrink-0">
            AC
          </div>
          <div class="space-y-1 text-center sm:text-left">
            <h2 class="text-xl font-bold text-slate-900"><?php echo htmlspecialchars($profile['name'] ?? 'Gopal Krishna Shrestha'); ?></h2>
            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
              <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                <?php echo htmlspecialchars($profile['designation'] ?? 'Chief Accountant'); ?>
              </span>
              <span class="text-xs text-slate-400 font-mono">Code: <?php echo htmlspecialchars($profile['staff_code'] ?? 'ACC-001'); ?></span>
              <span class="text-xs text-slate-400">• <?php echo htmlspecialchars($profile['department'] ?? 'Accounts'); ?></span>
            </div>
            <p class="text-xs text-slate-500 pt-1">
              <?php echo htmlspecialchars($profile['qualification'] ?? 'M.Com, Chartered Accountant (Inter)'); ?> • Experience: <?php echo htmlspecialchars($profile['experience'] ?? '15 Years'); ?>
            </p>
          </div>
        </div>
      </div>

      <!-- Forms Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        
        <!-- Profile Info Form -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-4">
          <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2 border-b border-slate-100 pb-3">
            <i data-lucide="user" class="w-4 h-4 text-emerald-600"></i>
            <span>Personal & Official Details</span>
          </h3>

          <form method="POST" action="profile.php" class="space-y-3 text-xs">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="update_profile">

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Full Name</label>
              <input type="text" name="name" value="<?php echo htmlspecialchars($profile['name'] ?? ''); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Official Email</label>
              <input type="email" name="email" value="<?php echo htmlspecialchars($profile['email'] ?? ''); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Contact Phone</label>
              <input type="text" name="phone" value="<?php echo htmlspecialchars($profile['phone'] ?? '+977 9851098765'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Professional Qualification</label>
              <input type="text" name="qualification" value="<?php echo htmlspecialchars($profile['qualification'] ?? ''); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
            </div>

            <div class="pt-2">
              <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold transition-colors">
                Save Profile Changes
              </button>
            </div>
          </form>
        </div>

        <!-- Change Password Form -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-4">
          <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2 border-b border-slate-100 pb-3">
            <i data-lucide="lock" class="w-4 h-4 text-emerald-600"></i>
            <span>Change Master Password</span>
          </h3>

          <form method="POST" action="profile.php" class="space-y-3 text-xs">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="change_password">

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Current Password *</label>
              <input type="password" name="current_password" required placeholder="Enter current password" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-emerald-500">
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">New Password * (Min. 8 characters)</label>
              <input type="password" name="new_password" required minlength="8" placeholder="Enter secure new password" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-emerald-500">
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Confirm New Password *</label>
              <input type="password" name="confirm_password" required minlength="8" placeholder="Re-type new password" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-emerald-500">
            </div>

            <p class="text-[11px] text-slate-400">
              Passwords must be at least 8 characters long and will be hashed with bcrypt.
            </p>

            <div class="pt-4">
              <button type="submit" class="w-full py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl font-bold transition-colors shadow-sm">
                Update & Verify Password
              </button>
            </div>
              </button>
            </div>
          </form>
        </div>

      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
