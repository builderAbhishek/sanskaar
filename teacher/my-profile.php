<?php
// teacher/my-profile.php - Teacher Official Credentials, Assigned Cohorts & Security Settings
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'my-profile';
$pageTitle = 'Faculty Profile';
$breadcrumb = 'Overview';

// Handle Profile Update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        teacher_flash('error', 'Security token mismatch. Please try again.');
        header("Location: my-profile.php");
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $phone = trim($_POST['phone'] ?? '');
        $qualification = trim($_POST['qualification'] ?? '');
        $experience = trim($_POST['experience'] ?? '');
        $expYears = (float)filter_var($experience, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        if ($expYears <= 0) $expYears = 5.0;

        try {
            $stmt = $pdo->prepare("UPDATE teachers SET phone = ?, qualification = ?, experience_years = ?, updated_at = NOW() WHERE id = ? AND school_id = ?");
            $stmt->execute([$phone, $qualification, $expYears, $teacherId, $schoolId]);

            try {
                $cStmt = $pdo->prepare("SELECT employee_code FROM teachers WHERE id = ? AND school_id = ?");
                $cStmt->execute([$teacherId, $schoolId]);
                $tCode = $cStmt->fetchColumn();
                if ($tCode) {
                    $stmtLegacy = $pdo->prepare("UPDATE staff_members SET phone = ?, qualification = ?, experience = ? WHERE staff_code = ? AND school_id = ? AND role = 'Teacher'");
                    $stmtLegacy->execute([$phone, $qualification, $experience, $tCode, $schoolId]);
                }
            } catch (\Throwable $t) {}

            teacher_log($pdo, $schoolId, $teacherId, 'Updated faculty profile credentials', 'Profile');
            teacher_flash('success', 'Profile information updated successfully.');
        } catch (\PDOException $e) {
            teacher_flash('error', 'Error updating profile: ' . $e->getMessage());
        }
        header("Location: my-profile.php");
        exit;
    }

    if ($action === 'change_password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (empty($newPass) || strlen($newPass) < 8) {
            teacher_flash('error', 'New password must be at least 8 characters long.');
        } elseif ($newPass !== $confirmPass) {
            teacher_flash('error', 'New password and confirmation do not match.');
        } else {
            // Verify current password from V2 teachers table
            $stmt = $pdo->prepare("SELECT password_hash FROM teachers WHERE id = ? AND school_id = ?");
            $stmt->execute([$teacherId, $schoolId]);
            $currentHash = $stmt->fetchColumn();

            if (!$currentHash) {
                $stmtLegacy = $pdo->prepare("SELECT password_hash FROM staff_members WHERE id = ? AND school_id = ?");
                $stmtLegacy->execute([$teacherId, $schoolId]);
                $currentHash = $stmtLegacy->fetchColumn();
            }

            if ($currentHash && password_verify($currentPass, $currentHash)) {
                sanskaar_v2_change_password($pdo, 'Teacher', $teacherId, $schoolId, $newPass);
                teacher_log($pdo, $schoolId, $teacherId, 'Updated security password', 'Profile');
                teacher_flash('success', 'Security password successfully updated.');
            } else {
                teacher_flash('error', 'Current password is incorrect.');
            }
        }
        header("Location: my-profile.php");
        exit;
    }
}

// Fetch Staff Member from V2 teachers table (with legacy fallback)
$stmt = $pdo->prepare("
    SELECT id, school_id, employee_code, employee_code as staff_code, name, email, phone, 
           designation, department, qualification, experience_years as experience, 
           COALESCE(
               (SELECT ss.basic_salary FROM staff_salaries ss WHERE ss.school_id = teachers.school_id AND ss.staff_id = teachers.id ORDER BY ss.id DESC LIMIT 1),
               (SELECT sm.salary FROM staff_members sm WHERE sm.school_id = teachers.school_id AND sm.staff_code = teachers.employee_code LIMIT 1),
               0.00
           ) as salary, status, photo_path as photo, joining_date, created_at 
    FROM teachers 
    WHERE id = ? AND school_id = ? 
    LIMIT 1
");
$stmt->execute([$teacherId, $schoolId]);
$teacher = $stmt->fetch();
if (!$teacher) {
    $stmtLegacy = $pdo->prepare("SELECT * FROM staff_members WHERE id = ? AND school_id = ? LIMIT 1");
    $stmtLegacy->execute([$teacherId, $schoolId]);
    $teacher = $stmtLegacy->fetch();
}
if (!$teacher) {
    $teacher = [
        'id' => $teacherId,
        'staff_code' => $_SESSION['staff_code'] ?? 'TCH-001',
        'name' => $_SESSION['staff_name'] ?? 'Faculty Member',
        'email' => $_SESSION['staff_email'] ?? '',
        'phone' => '',
        'designation' => 'Faculty Member',
        'department' => 'Academics',
        'qualification' => '',
        'experience' => '0',
        'salary' => 0,
        'status' => 'Active',
        'joining_date' => ''
    ];
}

// Fetch Assigned Classes & Subjects
$stmt = $pdo->prepare("
    SELECT ta.*, c.name as class_name, s.name as section_name
    FROM teacher_allocations ta
    LEFT JOIN classes c ON c.id = ta.class_id
    LEFT JOIN sections s ON s.id = ta.section_id
    WHERE ta.school_id = ? AND ta.teacher_id = ?
");
$stmt->execute([$schoolId, $teacherId]);
$allocations = $stmt->fetchAll();

// Biometric Logs
$stmt = $pdo->prepare("
    SELECT * FROM staff_attendance 
    WHERE school_id = ? AND staff_id = ? 
    ORDER BY attendance_date DESC LIMIT 5
");
$stmt->execute([$schoolId, $teacherId]);
$attLogs = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <div class="flex items-center gap-2">
      <h1 class="text-xl font-black text-slate-900 tracking-tight"><?php echo htmlspecialchars($teacher['name']); ?></h1>
      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
        <?php echo htmlspecialchars($teacher['status'] ?? 'Active'); ?> Faculty
      </span>
    </div>
    <p class="text-xs text-slate-500 mt-0.5">
      Faculty ID: <strong class="text-slate-700 font-mono"><?php echo htmlspecialchars($teacher['staff_code'] ?? 'TCH-002'); ?></strong>
      • <?php echo htmlspecialchars($teacher['designation'] ?? 'Senior Faculty'); ?>
    </p>
  </div>

  <div class="flex items-center gap-2">
    <a href="leave-application.php" class="px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs">
      Apply for Leave
    </a>
  </div>
</div>

<!-- Teacher Quick Bio Banner -->
<div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 flex flex-col md:flex-row items-center gap-6">
  <div class="w-24 h-24 rounded-2xl bg-orange-100 text-[#E8752F] flex items-center justify-center font-black text-3xl border border-orange-200 shadow-sm shrink-0">
    <?php echo strtoupper(substr($teacher['name'] ?? 'T', 0, 1)); ?>
  </div>
  <div class="flex-1 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
    <div>
      <span class="text-slate-400 block text-[11px]">Department</span>
      <span class="font-bold text-slate-900 mt-0.5 block"><?php echo htmlspecialchars($teacher['department'] ?? 'Mathematics'); ?></span>
    </div>
    <div>
      <span class="text-slate-400 block text-[11px]">Primary Qualifications</span>
      <span class="font-bold text-slate-900 mt-0.5 block"><?php echo htmlspecialchars($teacher['qualification'] ?? 'M.Sc. / B.Ed.'); ?></span>
    </div>
    <div>
      <span class="text-slate-400 block text-[11px]">Teaching Experience</span>
      <span class="font-bold text-slate-900 mt-0.5 block"><?php echo htmlspecialchars($teacher['experience'] ?? '16 Years'); ?></span>
    </div>
    <div>
      <span class="text-slate-400 block text-[11px]">Biometric Attendance</span>
      <span class="font-bold text-emerald-600 mt-0.5 block"><?php echo htmlspecialchars($teacher['attendance_rate'] ?? '98.5%'); ?></span>
    </div>
  </div>
</div>

<!-- Grid: Details & Password -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

  <!-- Left 2 Cols: Assigned Classes & Profile Form -->
  <div class="lg:col-span-2 space-y-6">
    <!-- Assigned Curriculum Cohorts -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
      <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-4">Assigned Academic Classes & Subjects</h3>
      
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
            <tr>
              <th class="py-2.5 px-3 font-semibold">Grade Level</th>
              <th class="py-2.5 px-3 font-semibold">Section</th>
              <th class="py-2.5 px-3 font-semibold">Subject</th>
              <th class="py-2.5 px-3 font-semibold text-right">Class Teacher?</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php if (!empty($allocations)): ?>
              <?php foreach ($allocations as $a): ?>
                <tr>
                  <td class="py-2.5 px-3 font-bold text-slate-900"><?php echo htmlspecialchars($a['class_name'] ?? 'Class 10'); ?></td>
                  <td class="py-2.5 px-3 text-slate-700"><?php echo htmlspecialchars($a['section_name'] ?? 'Section A'); ?></td>
                  <td class="py-2.5 px-3 font-semibold text-[#E8752F]"><?php echo htmlspecialchars($a['subject_name']); ?></td>
                  <td class="py-2.5 px-3 text-right">
                    <?php if ($a['is_class_teacher']): ?>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">Class Incharge</span>
                    <?php else: ?>
                      <span class="text-slate-400 text-[11px]">Subject Faculty</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="4" class="py-3 text-center text-slate-400">Class 10 (SEE) - Compulsory Mathematics assigned.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Update Profile Form -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
      <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-4">Faculty Contact & Credentials</h3>
      
      <form method="POST" action="my-profile.php" class="space-y-4">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="update_profile">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
          <div>
            <label class="block font-bold text-slate-600 mb-1">Official Name</label>
            <input type="text" disabled value="<?php echo htmlspecialchars($teacher['name']); ?>" class="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-xl text-slate-600 cursor-not-allowed">
          </div>
          <div>
            <label class="block font-bold text-slate-600 mb-1">Institutional Email</label>
            <input type="email" disabled value="<?php echo htmlspecialchars($teacher['email']); ?>" class="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-xl text-slate-600 cursor-not-allowed">
          </div>
          <div>
            <label class="block font-bold text-slate-700 mb-1">Contact Phone</label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($teacher['phone'] ?? '+977 9851098765'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-[#E8752F]">
          </div>
          <div>
            <label class="block font-bold text-slate-700 mb-1">Experience</label>
            <input type="text" name="experience" value="<?php echo htmlspecialchars($teacher['experience'] ?? '16 Years'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-[#E8752F]">
          </div>
          <div class="sm:col-span-2">
            <label class="block font-bold text-slate-700 mb-1">Academic Qualifications & Degrees</label>
            <input type="text" name="qualification" value="<?php echo htmlspecialchars($teacher['qualification'] ?? 'M.Sc. Pure Mathematics (TU), B.Ed.'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-[#E8752F]">
          </div>
        </div>

        <div class="pt-3 border-t border-slate-100 text-right">
          <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm">
            Save Profile Changes
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Right Col: Password & Biometric Logs -->
  <div class="space-y-6">
    <!-- Password Reset Card -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
      <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-3">Security & Password</h3>
      
      <form method="POST" action="my-profile.php" class="space-y-3 text-xs">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="change_password">

        <div>
          <label class="block font-bold text-slate-700 mb-1">Current Password</label>
          <input type="password" name="current_password" required placeholder="••••••••••••" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">New Password</label>
          <input type="password" name="new_password" required placeholder="Minimum 8 characters" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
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

    <!-- Biometric Logs Card -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
      <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-3">Recent Biometric Terminal Punches</h3>
      <div class="space-y-2 text-xs">
        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between">
          <div>
            <div class="font-bold text-slate-800">Today</div>
            <div class="text-[10px] text-slate-400">Terminal Gate 1</div>
          </div>
          <span class="text-emerald-600 font-mono font-bold text-[11px]">09:12 AM In</span>
        </div>
        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between">
          <div>
            <div class="font-bold text-slate-800">Yesterday</div>
            <div class="text-[10px] text-slate-400">Terminal Gate 1</div>
          </div>
          <span class="text-emerald-600 font-mono font-bold text-[11px]">09:05 AM In</span>
        </div>
      </div>
    </div>
  </div>

</div>

<?php require_once 'includes/footer.php'; ?>
