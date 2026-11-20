<?php
// principal/profile.php - Principal Official Profile & Security
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$principalId = (int)($_SESSION['principal_id'] ?? ($_SESSION['staff_id'] ?? 2));
$activeNav = 'profile';
$pageTitle = 'Principal Profile & Security';
$breadcrumb = 'Leadership';

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        principal_flash('error', 'Security token expired.');
        header('Location: profile.php');
        exit;
    }

    $name = sanitize_input($_POST['name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $qualification = sanitize_input($_POST['qualification'] ?? '');

    if (!empty($name) && !empty($email)) {
        try {
            $stmt = $pdo->prepare("UPDATE principals SET name = ?, email = ?, phone = ?, updated_at = NOW() WHERE id = ? AND school_id = ?");
            $stmt->execute([$name, $email, $phone, $principalId, $schoolId]);

            try {
                $cStmt = $pdo->prepare("SELECT employee_code FROM principals WHERE id = ? AND school_id = ?");
                $cStmt->execute([$principalId, $schoolId]);
                $pCode = $cStmt->fetchColumn();
                if ($pCode) {
                    $stmtLegacy = $pdo->prepare("UPDATE staff_members SET name = ?, email = ?, phone = ?, qualification = ? WHERE staff_code = ? AND school_id = ? AND role = 'Principal'");
                    $stmtLegacy->execute([$name, $email, $phone, $qualification, $pCode, $schoolId]);
                }
            } catch (\Throwable $t) {}

            $_SESSION['staff_name'] = $name;
            principal_log($pdo, $schoolId, $principalId, "Updated leadership profile details for {$name}", 'Administration');
            principal_flash('success', 'Profile information successfully updated.');
        } catch (\Exception $e) {
            if ($e instanceof \PDOException && ($e->getCode() == 23000 || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062))) {
                principal_flash('error', "Profile update failed: An account with email '{$email}' already exists.");
            } else {
                principal_flash('error', 'Update Error: ' . $e->getMessage());
            }
        }
    } else {
        principal_flash('error', 'Name and Email are mandatory fields.');
    }
    header('Location: profile.php');
    exit;
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        principal_flash('error', 'Security token expired.');
        header('Location: profile.php');
        exit;
    }

    $currentPass = trim($_POST['current_password'] ?? '');
    $newPass = trim($_POST['new_password'] ?? '');
    $confirmPass = trim($_POST['confirm_password'] ?? '');

    if (empty($currentPass) || empty($newPass) || empty($confirmPass)) {
        principal_flash('error', 'All password fields are required.');
    } elseif (strlen($newPass) < 8) {
        principal_flash('error', 'New password must be at least 8 characters in length.');
    } elseif ($newPass !== $confirmPass) {
        principal_flash('error', 'New password and confirmation password do not match.');
    } elseif ($newPass === $currentPass) {
        principal_flash('error', 'New password cannot be the same as your current password.');
    } else {
        // Verify current password from V2 principals table
        $stmt = $pdo->prepare("SELECT password_hash FROM principals WHERE id = ? AND school_id = ? LIMIT 1");
        $stmt->execute([$principalId, $schoolId]);
        $userRow = $stmt->fetch();
        if (!$userRow) {
            $stmtLegacy = $pdo->prepare("SELECT password_hash FROM staff_members WHERE id = ? AND school_id = ? LIMIT 1");
            $stmtLegacy->execute([$principalId, $schoolId]);
            $userRow = $stmtLegacy->fetch();
        }

        if (!$userRow || !password_verify($currentPass, $userRow['password_hash'])) {
            principal_flash('error', 'The current password you entered is incorrect.');
            principal_log($pdo, $schoolId, $principalId, 'Failed password change - Invalid current password', 'Security');
        } else {
            sanskaar_v2_change_password($pdo, 'Principal', $principalId, $schoolId, $newPass);

            $_SESSION['must_change_password'] = 0;
            principal_log($pdo, $schoolId, $principalId, 'Principal updated account password', 'Security');
            principal_flash('success', 'Password successfully changed and secured.');
        }
    }
    header('Location: profile.php');
    exit;
}

// Fetch Profile from V2 principals table (with legacy fallback)
$profile = null;
try {
    $stmt = $pdo->prepare("
        SELECT p.*, p.employee_code as staff_code, 'Principal' as role, 'Academic Leadership' as department,
               s.name as school_name, s.school_code
        FROM principals p
        JOIN schools s ON s.id = p.school_id
        WHERE p.id = ? AND p.school_id = ?
        LIMIT 1
    ");
    $stmt->execute([$principalId, $schoolId]);
    $profile = $stmt->fetch();
    if (!$profile) {
        $stmtLegacy = $pdo->prepare("SELECT sm.*, s.name as school_name, s.school_code FROM staff_members sm JOIN schools s ON s.id = sm.school_id WHERE sm.id = ? AND sm.school_id = ? LIMIT 1");
        $stmtLegacy->execute([$principalId, $schoolId]);
        $profile = $stmtLegacy->fetch();
    }
} catch (\Exception $e) {}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-5xl mx-auto w-full space-y-6">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Principal Profile & Security</h1>
          <p class="text-xs text-slate-500 mt-1"><?php echo htmlspecialchars($profile['school_name'] ?? 'Kathmandu Valley Secondary School'); ?> • Academic Leadership Console</p>
        </div>
      </div>

      <!-- Profile Overview Card -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 flex flex-col sm:flex-row items-center sm:items-start gap-6">
        <div class="w-20 h-20 rounded-2xl bg-blue-100 border-2 border-blue-200 text-blue-700 flex items-center justify-center font-black text-2xl shrink-0 shadow-inner">
          <?php echo strtoupper(substr($profile['name'] ?? 'P', 0, 1)); ?>
        </div>
        <div class="flex-1 text-center sm:text-left space-y-1">
          <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
            <h2 class="text-lg font-black text-slate-900"><?php echo htmlspecialchars($profile['name'] ?? 'Prof. Dr. Ram Bahadur Thapa'); ?></h2>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
              Principal
            </span>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
              Active Official
            </span>
          </div>
          <p class="text-xs text-slate-600 font-medium"><?php echo htmlspecialchars($profile['designation'] ?? 'Head of Institution'); ?> • <?php echo htmlspecialchars($profile['department'] ?? 'Academic Administration'); ?></p>
          <div class="flex flex-wrap items-center justify-center sm:justify-start gap-4 pt-2 text-xs text-slate-500">
            <span>Staff ID: <code class="text-slate-800 font-bold"><?php echo htmlspecialchars($profile['staff_code'] ?? 'PRN-001'); ?></code></span>
            <span>•</span>
            <span>Email: <strong class="text-slate-800"><?php echo htmlspecialchars($profile['email'] ?? 'principal@kvss.edu.np'); ?></strong></span>
            <span>•</span>
            <span>Phone: <strong class="text-slate-800"><?php echo htmlspecialchars($profile['phone'] ?? '+977 9851011223'); ?></strong></span>
          </div>
        </div>
      </div>

      <!-- Two-Column Settings Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        <!-- Personal & Official Information Form -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-4">
          <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2 border-b border-slate-100 pb-3">
            <i data-lucide="user-check" class="w-4 h-4 text-blue-600"></i>
            <span>Leadership Particulars & Contact Details</span>
          </h3>

          <form method="POST" action="profile.php" class="space-y-3.5 text-xs">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="update_profile">

            <div>
              <label class="block font-bold text-slate-700 mb-1">Full Name & Honorific *</label>
              <input type="text" name="name" value="<?php echo htmlspecialchars($profile['name'] ?? ''); ?>" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">Official Email Address *</label>
              <input type="email" name="email" value="<?php echo htmlspecialchars($profile['email'] ?? ''); ?>" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">Contact Phone Number</label>
              <input type="text" name="phone" value="<?php echo htmlspecialchars($profile['phone'] ?? '+977 9851011223'); ?>" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">Academic Credentials & Degrees</label>
              <input type="text" name="qualification" value="<?php echo htmlspecialchars($profile['qualification'] ?? 'M.Sc., Ph.D. in Education'); ?>" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>

            <div class="pt-2">
              <button type="submit" class="w-full py-2.5 bg-[#E8752F] hover:bg-[#D46320] text-white rounded-xl font-bold transition-colors shadow-sm flex items-center justify-center gap-2">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Save Profile Changes</span>
              </button>
            </div>
          </form>
        </div>

        <!-- Password Change & Security Form -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-4">
          <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2 border-b border-slate-100 pb-3">
            <i data-lucide="shield-lock" class="w-4 h-4 text-blue-600"></i>
            <span>Update Account Password</span>
          </h3>

          <form method="POST" action="profile.php" class="space-y-3.5 text-xs">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="change_password">

            <div>
              <label class="block font-bold text-slate-700 mb-1">Current Password *</label>
              <input type="password" name="current_password" required placeholder="Enter current password" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#E8752F]">
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">New Password * (Min. 8 characters)</label>
              <input type="password" name="new_password" required minlength="8" placeholder="Enter secure new password" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#E8752F]">
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">Confirm New Password *</label>
              <input type="password" name="confirm_password" required minlength="8" placeholder="Re-type new password" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#E8752F]">
            </div>

            <p class="text-[11px] text-slate-400">
              Passwords must be at least 8 characters. Bcrypt key derivation with per-user salt is enforced.
            </p>

            <div class="pt-2">
              <button type="submit" class="w-full py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl font-bold transition-colors shadow-sm flex items-center justify-center gap-2">
                <i data-lucide="key" class="w-4 h-4"></i>
                <span>Update & Secure Password</span>
              </button>
            </div>
          </form>
        </div>

      </div>

    </div>
  </main>
</div>

<?php require_once 'includes/footer.php'; ?>
