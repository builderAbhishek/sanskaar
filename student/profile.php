<?php
// student/profile.php - Student Official Bio, Academic Credentials & Password Settings
session_start();
require_once 'includes/db.php';
student_auth_check();

$schoolId = get_school_id();
$studentId = get_student_id();
$activeNav = 'profile';
$pageTitle = 'My Profile';
$breadcrumb = 'Student / Profile';

$student = get_student_info($pdo, $studentId, $schoolId);
if (!$student) {
    header("Location: logout.php");
    exit;
}

// Handle POST: Update Contact or Change Password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        student_flash('error', 'Security token mismatch. Please try again.');
        header("Location: profile.php");
        exit;
    }

    $action = $_POST['action'] ?? '';

    // 1. Update Contact / Address
    if ($action === 'update_contact') {
        $phone = trim($_POST['parent_phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');

        try {
            $stmt = $pdo->prepare("UPDATE students SET parent_phone = ?, email = ?, address = ? WHERE id = ? AND school_id = ?");
            $stmt->execute([$phone, $email, $address, $studentId, $schoolId]);
            student_log($pdo, $schoolId, $studentId, 'Updated profile contact details', 'Profile');
            student_flash('success', 'Contact and address records updated successfully.');
        } catch (\PDOException $e) {
            student_flash('error', 'Error updating contact details: ' . $e->getMessage());
        }
        header("Location: profile.php");
        exit;
    }

    // 2. Change Password
    if ($action === 'change_password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (empty($newPass) || strlen($newPass) < 8) {
            student_flash('error', 'New password must be at least 8 characters long.');
        } elseif ($newPass !== $confirmPass) {
            student_flash('error', 'New password and confirmation do not match.');
        } else {
            $stmt = $pdo->prepare("SELECT password_hash FROM students WHERE id = ? AND school_id = ?");
            $stmt->execute([$studentId, $schoolId]);
            $currentHash = $stmt->fetchColumn();

            if (password_verify($currentPass, $currentHash)) {
                $newHash = password_hash($newPass, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE students SET password_hash = ? WHERE id = ? AND school_id = ?");
                $stmt->execute([$newHash, $studentId, $schoolId]);
                student_log($pdo, $schoolId, $studentId, 'Updated student portal password', 'Security');
                student_flash('success', 'Your password has been changed successfully.');
            } else {
                student_flash('error', 'Current password is incorrect.');
            }
        }
        header("Location: profile.php");
        exit;
    }
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Student Profile & Academic Bio</h1>
    <p class="text-xs text-slate-500 mt-1">Official institutional student record, parent & emergency contacts, and portal security.</p>
  </div>
  <div class="flex items-center gap-3 no-print">
    <button onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition-all shadow-2xs">
      <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
      <span>Print Biodata</span>
    </button>
  </div>
</div>

<!-- Main Profile Card Header -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 mb-6 relative overflow-hidden">
  <div class="flex flex-col md:flex-row items-start md:items-center gap-6">
    <div class="relative group">
      <img 
        src="<?php echo htmlspecialchars(($student['photo'] ?? '') ?: 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=160'); ?>" 
        alt="<?php echo htmlspecialchars((string)($student['name'] ?? 'Student')); ?>" 
        class="w-28 h-28 rounded-2xl object-cover border-4 border-white shadow-md ring-2 ring-orange-100"
      >
      <span class="absolute -bottom-2 -right-2 bg-emerald-500 text-white p-1.5 rounded-xl border-2 border-white shadow-sm" title="Active">
        <i data-lucide="check" class="w-3.5 h-3.5"></i>
      </span>
    </div>

    <div class="flex-1 space-y-2">
      <div class="flex flex-wrap items-center gap-3">
        <h2 class="text-2xl font-bold text-slate-900"><?php echo htmlspecialchars((string)($student['name'] ?? 'Student')); ?></h2>
        <?php if (!empty($student['nepali_name'])): ?>
          <span class="text-lg font-semibold text-slate-500">(<?php echo htmlspecialchars((string)$student['nepali_name']); ?>)</span>
        <?php endif; ?>
        <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#E8752F]/10 text-[#E8752F]">
          <?php echo htmlspecialchars((string)($student['class_full_name'] ?? $student['class_name'] ?? 'Class')); ?> - <?php echo htmlspecialchars((string)($student['section_name'] ?? 'A')); ?>
        </span>
        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700">Roll No: <?php echo htmlspecialchars((string)($student['roll_no'] ?? '01')); ?></span>
      </div>
      <p class="text-xs sm:text-sm text-slate-500">
        <?php echo htmlspecialchars((string)($student['school_name'] ?? 'School')); ?> • Admission ID: <strong class="text-slate-700"><?php echo htmlspecialchars((string)($student['admission_no'] ?? $student['student_code'] ?? 'N/A')); ?></strong> • NEB Symbol: <strong class="text-slate-700"><?php echo htmlspecialchars((string)($student['neb_symbol_no'] ?? 'N/A')); ?></strong>
      </p>
      <div class="flex flex-wrap items-center gap-4 text-xs font-semibold text-slate-600 pt-1">
        <span class="flex items-center gap-1.5"><i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#E8752F]"></i> <?php echo htmlspecialchars((string)($student['address'] ?? 'N/A')); ?></span>
        <span class="flex items-center gap-1.5"><i data-lucide="droplet" class="w-3.5 h-3.5 text-rose-500"></i> Blood Group: <?php echo htmlspecialchars((string)($student['blood_group'] ?? 'N/A')); ?></span>
        <span class="flex items-center gap-1.5"><i data-lucide="shield" class="w-3.5 h-3.5 text-amber-500"></i> <?php echo htmlspecialchars((string)($student['house'] ?? 'N/A')); ?> House</span>
      </div>
    </div>
  </div>
</div>

<!-- Information Grid -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
  
  <!-- Left 2 Cols: Detailed Sections -->
  <div class="lg:col-span-2 space-y-6">
    
    <!-- Basic Student Information -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-4">
      <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2 uppercase tracking-wide">
        <i data-lucide="user" class="w-4 h-4 text-[#E8752F]"></i>
        <span>Personal & Identity Details</span>
      </h3>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
        <div class="p-3 rounded-xl bg-slate-50">
          <span class="text-[10px] text-slate-400 uppercase font-semibold block">Full Name in Nepali</span>
          <span class="font-bold text-slate-800 text-sm"><?php echo htmlspecialchars((string)(($student['nepali_name'] ?? '') ?: ($student['name'] ?? 'N/A'))); ?></span>
        </div>
        <div class="p-3 rounded-xl bg-slate-50">
          <span class="text-[10px] text-slate-400 uppercase font-semibold block">Date of Birth (B.S. & A.D.)</span>
          <span class="font-bold text-slate-800 text-sm"><?php echo htmlspecialchars((string)($student['dob_bs'] ?? 'N/A')); ?> (<?php echo htmlspecialchars((string)($student['dob_ad'] ?? 'N/A')); ?>)</span>
        </div>
        <div class="p-3 rounded-xl bg-slate-50">
          <span class="text-[10px] text-slate-400 uppercase font-semibold block">Gender & Nationality</span>
          <span class="font-bold text-slate-800 text-sm"><?php echo htmlspecialchars((string)($student['gender'] ?? 'N/A')); ?> • <?php echo htmlspecialchars((string)($student['nationality'] ?? 'Nepali')); ?></span>
        </div>
        <div class="p-3 rounded-xl bg-slate-50">
          <span class="text-[10px] text-slate-400 uppercase font-semibold block">Student Code</span>
          <span class="font-mono font-bold text-slate-800 text-sm"><?php echo htmlspecialchars((string)($student['student_code'] ?? 'N/A')); ?></span>
        </div>
        <div class="p-3 rounded-xl bg-slate-50">
          <span class="text-[10px] text-slate-400 uppercase font-semibold block">Transportation Route</span>
          <span class="font-bold text-slate-800 text-sm"><?php echo htmlspecialchars((string)($student['transport_route'] ?? 'Self / Walk')); ?></span>
        </div>
        <div class="p-3 rounded-xl bg-slate-50">
          <span class="text-[10px] text-slate-400 uppercase font-semibold block">Registered Student Email</span>
          <span class="font-bold text-slate-800 text-sm"><?php echo htmlspecialchars((string)($student['email'] ?? 'N/A')); ?></span>
        </div>
      </div>
    </div>

    <!-- Parents & Guardians Information -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-4">
      <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2 uppercase tracking-wide">
        <i data-lucide="users" class="w-4 h-4 text-[#E8752F]"></i>
        <span>Parents & Guardian Credentials</span>
      </h3>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Father / Guardian -->
        <div class="border border-slate-200 rounded-xl p-4 space-y-2">
          <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase text-slate-400">Father / Guardian</span>
            <span class="px-2 py-0.5 bg-blue-50 text-blue-700 text-[10px] font-bold rounded-full">Primary</span>
          </div>
          <div class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($student['father_name'] ?: 'Not Specified'); ?></div>
          <div class="pt-2 text-xs font-semibold text-slate-700 space-y-1">
            <div class="flex items-center gap-2"><i data-lucide="phone" class="w-3.5 h-3.5 text-slate-400"></i> <?php echo htmlspecialchars($student['parent_phone']); ?></div>
            <div class="flex items-center gap-2"><i data-lucide="map-pin" class="w-3.5 h-3.5 text-slate-400"></i> <?php echo htmlspecialchars($student['address']); ?></div>
          </div>
        </div>

        <!-- Mother -->
        <div class="border border-slate-200 rounded-xl p-4 space-y-2">
          <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase text-slate-400">Mother</span>
            <span class="px-2 py-0.5 bg-pink-50 text-pink-700 text-[10px] font-bold rounded-full">Guardian</span>
          </div>
          <div class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($student['mother_name'] ?: 'Not Specified'); ?></div>
          <div class="pt-2 text-xs font-semibold text-slate-700 space-y-1">
            <div class="flex items-center gap-2"><i data-lucide="phone" class="w-3.5 h-3.5 text-slate-400"></i> <?php echo htmlspecialchars($student['parent_phone']); ?></div>
            <div class="flex items-center gap-2"><i data-lucide="home" class="w-3.5 h-3.5 text-slate-400"></i> Kathmandu Valley</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Update Contact Details Form -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-4 no-print">
      <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2 uppercase tracking-wide">
        <i data-lucide="edit-3" class="w-4 h-4 text-[#E8752F]"></i>
        <span>Update Contact & Residence</span>
      </h3>

      <form method="POST" action="profile.php" class="space-y-4 text-xs">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="update_contact">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block font-bold text-slate-700 mb-1">Parent Mobile Phone (For Sparrow SMS Alerts)</label>
            <input type="text" name="parent_phone" value="<?php echo htmlspecialchars((string)($student['parent_phone'] ?? '')); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>
          <div>
            <label class="block font-bold text-slate-700 mb-1">Student / Notification Email</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars((string)($student['email'] ?? '')); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>
        </div>

        <div>
          <label class="block font-bold text-slate-700 mb-1">Permanent / Residential Address</label>
          <input type="text" name="address" value="<?php echo htmlspecialchars((string)($student['address'] ?? '')); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>

        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold transition-colors shadow-2xs">
          Save Contact Updates
        </button>
      </form>
    </div>

  </div>

  <!-- Right 1 Col: Security Settings -->
  <div class="space-y-6 no-print">
    
    <!-- Change Password Card -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
      <div class="flex items-center gap-2 pb-3 border-b border-slate-100 mb-4">
        <i data-lucide="lock" class="w-4 h-4 text-[#E8752F]"></i>
        <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Change Portal Password</h3>
      </div>

      <form method="POST" action="profile.php" class="space-y-3.5 text-xs">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="change_password">

        <div>
          <label class="block font-bold text-slate-700 mb-1">Current Password</label>
          <input type="password" name="current_password" required placeholder="••••••••••••" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">New Password (Min. 8 chars)</label>
          <input type="password" name="new_password" required placeholder="New password" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">Confirm New Password</label>
          <input type="password" name="confirm_password" required placeholder="Repeat new password" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>

        <button type="submit" class="w-full py-2.5 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition-colors shadow-2xs mt-2">
          Update Password
        </button>
      </form>
    </div>

    <!-- Institutional ID Badge Summary -->
    <div class="bg-slate-900 text-white p-5 rounded-2xl shadow-2xs space-y-3">
      <div class="flex items-center justify-between">
        <span class="text-[10px] font-bold uppercase tracking-wider text-orange-400">Digital Student Card</span>
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
      </div>
      <div class="font-mono text-sm font-bold text-white"><?php echo htmlspecialchars($student['student_code']); ?></div>
      <div class="text-xs text-slate-300">NEB Code: 27014 • KVSS Kathmandu</div>
      <div class="pt-2 border-t border-slate-800 text-[11px] text-slate-400 flex items-center justify-between">
        <span>Session: 2083-84 B.S.</span>
        <span>Valid until Ashad 2084</span>
      </div>
    </div>

  </div>

</div>

<?php require_once 'includes/footer.php'; ?>
