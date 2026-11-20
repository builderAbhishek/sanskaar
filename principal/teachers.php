<?php
// principal/teachers.php - Teaching Faculty Directory & Academic Oversight
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'teachers';
$pageTitle = 'Faculty Directory';
$breadcrumb = 'People';

// POST Action: Add Teacher or Deactivate
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security validation failed (Invalid CSRF).');
        principal_redirect('teachers.php');
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'create_teacher') {
        $name = trim($_POST['name'] ?? '');
        $designation = trim($_POST['designation'] ?? 'Teacher');
        $department = trim($_POST['department'] ?? 'Science');
        $qualification = trim($_POST['qualification'] ?? 'M.Sc. / M.Ed.');
        $experience = trim($_POST['experience'] ?? '5 Years');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $salary = (float)($_POST['salary'] ?? 65000);

        if (!empty($name) && !empty($email)) {
            try {
                $idStmt = $pdo->prepare("SELECT MAX(id) as max_id FROM teachers");
                $idStmt->execute();
                $newId = (int)($idStmt->fetch()['max_id'] ?? 0) + 1;
                $staffCode = 'TCH-' . str_pad((string)$newId, 3, '0', STR_PAD_LEFT);
                $tempPassword = 'Tch!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
                $hash = password_hash($tempPassword, PASSWORD_DEFAULT);

                $expYears = (float)filter_var($experience, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
                if ($expYears <= 0) $expYears = 5.0;

                // Insert into V2 teachers table
                $stmt = $pdo->prepare("
                    INSERT INTO teachers (school_id, employee_code, name, login_id, email, password_hash, designation, department, qualification, experience_years, phone, must_change_password, status, joining_date, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'ACTIVE', CURDATE(), NOW())
                ");
                $stmt->execute([$schoolId, $staffCode, $name, $email, $email, $hash, $designation, $department, $qualification, $expYears, $phone]);

                try {
                    $stmtLegacy = $pdo->prepare("
                        INSERT INTO staff_members (school_id, staff_code, name, email, password_hash, role, designation, department, qualification, experience, salary, phone, must_change_password, status)
                        VALUES (?, ?, ?, ?, ?, 'Teacher', ?, ?, ?, ?, ?, ?, 1, 'Active')
                    ");
                    $stmtLegacy->execute([$schoolId, $staffCode, $name, $email, $hash, $designation, $department, $qualification, $experience, $salary, $phone]);
                } catch (\Throwable $t) {}

                principal_log($pdo, $schoolId, (int)($_SESSION['principal_id'] ?? ($_SESSION['staff_id'] ?? 1)), "Enrolled new faculty member $name ($staffCode)", 'People');
                $_SESSION['new_teacher_credentials'] = [
                    'name' => $name,
                    'staff_code' => $staffCode,
                    'email' => $email,
                    'initial_password' => $tempPassword
                ];
                principal_flash('success', "Faculty member $name successfully added as $staffCode with a secure temporary password.");

            } catch (\PDOException $e) {
                principal_flash('error', "Database error adding faculty: " . $e->getMessage());
            }
        }
        principal_redirect('teachers.php');

    } elseif ($action === 'reset_teacher_password') {
        $teacherId = (int)($_POST['teacher_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT id, school_id, employee_code as staff_code, name, email, designation FROM teachers WHERE id = ? AND school_id = ?");
        $stmt->execute([$teacherId, $schoolId]);
        $targetTeacher = $stmt->fetch();

        if (!$targetTeacher) {
            $stmtLegacy = $pdo->prepare("SELECT id, school_id, staff_code, name, email, role, designation FROM staff_members WHERE id = ? AND school_id = ?");
            $stmtLegacy->execute([$teacherId, $schoolId]);
            $targetTeacher = $stmtLegacy->fetch();
        }

        if (!$targetTeacher) {
            principal_flash('error', 'Faculty member not found or does not belong to your institution.');
            principal_redirect('teachers.php');
        }

        // Authorization: Principal can only reset passwords for Teachers
        if ($targetTeacher['role'] !== 'Teacher') {
            principal_flash('error', 'Authorization Denied: You can only reset passwords for Teaching Faculty.');
            principal_redirect('teachers.php');
        }

        $mode = $_POST['mode'] ?? 'auto';
        $newPass = trim($_POST['new_password'] ?? '');
        $confirmPass = trim($_POST['confirm_password'] ?? '');

        if ($mode === 'manual') {
            if (strlen($newPass) < 8) {
                principal_flash('error', 'Password must be at least 8 characters long.');
                principal_redirect('teachers.php');
            }
            if ($newPass !== $confirmPass) {
                principal_flash('error', 'New password and confirmation password do not match.');
                principal_redirect('teachers.php');
            }
            $passwordToSet = $newPass;
        } else {
            $passwordToSet = 'Tch!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
        }

        $hash = password_hash($passwordToSet, PASSWORD_DEFAULT);
        $upStmt = $pdo->prepare("UPDATE teachers SET password_hash = ?, must_change_password = 1, password_changed_at = NOW(), updated_at = NOW() WHERE id = ? AND school_id = ?");
        $upStmt->execute([$hash, $teacherId, $schoolId]);

        try {
            $tCode = $targetTeacher['staff_code'] ?? '';
            if ($tCode !== '') {
                $upStmt2 = $pdo->prepare("UPDATE staff_members SET password_hash = ?, must_change_password = 1 WHERE staff_code = ? AND school_id = ? AND role = 'Teacher'");
                $upStmt2->execute([$hash, $tCode, $schoolId]);
            }
        } catch (\Throwable $t) {}

        principal_log($pdo, $schoolId, (int)($_SESSION['principal_id'] ?? ($_SESSION['staff_id'] ?? 1)), "Principal reset credentials for Teacher {$targetTeacher['name']} ({$targetTeacher['staff_code']})", 'Security');

        $_SESSION['reset_password_credential'] = [
            'target_role' => 'Teacher',
            'target_name' => $targetTeacher['name'],
            'login_id' => $targetTeacher['email'],
            'staff_code' => $targetTeacher['staff_code'],
            'new_password' => $passwordToSet
        ];
        principal_flash('success', "Credentials reset successfully for Faculty member '{$targetTeacher['name']}'.");
        principal_redirect('teachers.php');

    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $cStmt = $pdo->prepare("SELECT employee_code FROM teachers WHERE id = ? AND school_id = ?");
            $cStmt->execute([$id, $schoolId]);
            $tCode = $cStmt->fetchColumn();

            $stmt = $pdo->prepare("UPDATE teachers SET status = 'INACTIVE' WHERE id = ? AND school_id = ?");
            $stmt->execute([$id, $schoolId]);
            try {
                if ($tCode) {
                    $stmt2 = $pdo->prepare("UPDATE staff_members SET status = 'Inactive' WHERE staff_code = ? AND school_id = ? AND role = 'Teacher'");
                    $stmt2->execute([$tCode, $schoolId]);
                }
            } catch (\Throwable $t) {}
            principal_log($pdo, $schoolId, (int)($_SESSION['principal_id'] ?? ($_SESSION['staff_id'] ?? 1)), "Deactivated faculty ID #$id", 'People');
            principal_flash('success', "Faculty member marked inactive.");
        }
        principal_redirect('teachers.php');
    }
}

// Search and Department filter
$search = trim($_GET['search'] ?? '');
$deptFilter = trim($_GET['dept'] ?? 'ALL');

$where = ["school_id = ?", "status IN ('ACTIVE', 'Active')"];
$params = [$schoolId];

if ($search !== '') {
    $where[] = "(name LIKE ? OR designation LIKE ? OR employee_code LIKE ? OR email LIKE ?)";
    $term = "%$search%";
    $params[] = $term; $params[] = $term; $params[] = $term; $params[] = $term;
}

if ($deptFilter !== 'ALL' && $deptFilter !== '') {
    $where[] = "department = ?";
    $params[] = $deptFilter;
}

$whereSql = implode(' AND ', $where);

// Fetch Faculty List from V2 teachers table
$teachers = [];
try {
    $stmt = $pdo->prepare("
        SELECT id, school_id, employee_code, employee_code as staff_code, name, email, phone, 
               designation, department, qualification, experience_years as experience, 
               basic_salary as salary, status, photo_path as photo, 'Teacher' as role, created_at 
        FROM teachers 
        WHERE $whereSql 
        ORDER BY name ASC
    ");
    $stmt->execute($params);
    $teachers = $stmt->fetchAll();
    if (empty($teachers) && empty($search) && $deptFilter === 'ALL') {
        // Fallback to legacy staff_members
        $stmtLegacy = $pdo->prepare("SELECT * FROM staff_members WHERE school_id = ? AND role IN ('Teacher', 'Principal') AND status = 'Active' ORDER BY name ASC");
        $stmtLegacy->execute([$schoolId]);
        $teachers = $stmtLegacy->fetchAll();
    }
} catch (\Exception $e) {}

$totalFacultyCount = count($teachers);

// Distinct Departments
$deptList = [];
try {
    $dStmt = $pdo->prepare("SELECT DISTINCT department FROM teachers WHERE school_id = ? AND department IS NOT NULL AND department != ''");
    $dStmt->execute([$schoolId]);
    $deptList = $dStmt->fetchAll();
    if (empty($deptList)) {
        $dStmt2 = $pdo->prepare("SELECT DISTINCT department FROM staff_members WHERE school_id = ? AND role IN ('Teacher', 'Principal')");
        $dStmt2->execute([$schoolId]);
        $deptList = $dStmt2->fetchAll();
    }
} catch (\Exception $e) {}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full space-y-6">

      <!-- One-Time Reset Password Handover Banner (Principal Level) -->
      <?php if (!empty($_SESSION['reset_password_credential'])): 
          $rCred = $_SESSION['reset_password_credential'];
          unset($_SESSION['reset_password_credential']);
      ?>
      <div class="p-4 rounded-2xl border-2 border-indigo-300 bg-indigo-50 text-slate-800 space-y-2 shadow-sm">
        <div class="flex items-center justify-between border-b border-indigo-200 pb-2">
          <div class="flex items-center gap-2 text-xs font-bold text-indigo-900 uppercase tracking-wider">
            <i data-lucide="key-round" class="w-4 h-4 text-indigo-600"></i>
            <span>One-Time Password Reset Credentials (Copy Now)</span>
          </div>
          <button onclick="this.closest('.p-4').remove()" class="text-slate-400 hover:text-slate-600 text-xs font-semibold px-2 py-1 rounded-lg hover:bg-indigo-100">Dismiss</button>
        </div>
        <p class="text-xs text-indigo-900">
          Credentials for Faculty Member <strong><?php echo htmlspecialchars($rCred['target_name']); ?></strong> (ID: <code><?php echo htmlspecialchars($rCred['staff_code']); ?></code>) have been updated. The teacher must change this password upon their next sign-in.
        </p>
        <div class="flex flex-wrap items-center gap-3 pt-1">
          <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-indigo-200">
            <span class="text-slate-400">Login ID (Email):</span> <strong><?php echo htmlspecialchars($rCred['login_id']); ?></strong>
          </div>
          <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-indigo-200">
            <span class="text-slate-400">New Temporary Password:</span> <strong class="font-mono text-indigo-700 font-black select-all text-sm"><?php echo htmlspecialchars($rCred['new_password']); ?></strong>
          </div>
          <button type="button" onclick="navigator.clipboard.writeText('Faculty: <?php echo addslashes($rCred['target_name']); ?>\nStaff ID: <?php echo addslashes($rCred['staff_code']); ?>\nEmail: <?php echo addslashes($rCred['login_id']); ?>\nTemporary Password: <?php echo addslashes($rCred['new_password']); ?>'); Toast.success('Copied', 'Faculty credentials copied to clipboard');" class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition-colors shadow-xs">
            Copy Credentials
          </button>
        </div>
      </div>
      <?php endif; ?>

      <!-- One-Time Initial Teacher Credential Handover (Principal Level) -->
      <?php if (!empty($_SESSION['new_teacher_credentials'])): 
          $tCred = $_SESSION['new_teacher_credentials'];
          unset($_SESSION['new_teacher_credentials']);
      ?>
      <div class="p-4 rounded-2xl border-2 border-amber-300 bg-amber-50 text-slate-800 space-y-2 shadow-sm">
        <div class="flex items-center justify-between border-b border-amber-200 pb-2">
          <div class="flex items-center gap-2 text-xs font-bold text-amber-900 uppercase tracking-wider">
            <i data-lucide="key" class="w-4 h-4 text-amber-600"></i>
            <span>New Faculty Registered: One-Time Initial Credentials</span>
          </div>
          <button onclick="this.closest('.p-4').remove()" class="text-slate-400 hover:text-slate-600 text-xs">Dismiss</button>
        </div>
        <p class="text-xs text-amber-900">
          Faculty Member <strong><?php echo htmlspecialchars($tCred['name']); ?></strong> (ID: <code><?php echo htmlspecialchars($tCred['staff_code']); ?></code>) has been enrolled.
        </p>
        <div class="flex flex-wrap items-center gap-3 pt-1">
          <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-amber-200">
            <span class="text-slate-400">Login Email:</span> <strong><?php echo htmlspecialchars($tCred['email']); ?></strong>
          </div>
          <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-amber-200">
            <span class="text-slate-400">Temporary Password:</span> <strong class="font-mono text-amber-700 font-bold select-all text-sm"><?php echo htmlspecialchars($tCred['initial_password']); ?></strong>
          </div>
          <button type="button" onclick="navigator.clipboard.writeText('Faculty: <?php echo addslashes($tCred['name']); ?>\nStaff ID: <?php echo addslashes($tCred['staff_code']); ?>\nEmail: <?php echo addslashes($tCred['email']); ?>\nTemporary Password: <?php echo addslashes($tCred['initial_password']); ?>'); Toast.success('Copied', 'Faculty credentials copied to clipboard');" class="px-3.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold transition-colors">
            Copy Credentials
          </button>
        </div>
      </div>
      <?php endif; ?>

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Teaching Faculty & Academic Leads</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • <?php echo $totalFacultyCount; ?> Certified Teaching Faculty</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addTeacherModal').classList.remove('hidden')" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl text-xs transition-all shadow-sm flex items-center gap-2">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            <span>Add Faculty Member</span>
          </button>
        </div>
      </div>

      <!-- Filters & Search -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
        <form method="GET" action="teachers.php" class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
          <div class="relative sm:col-span-2">
            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-2.5 text-slate-400"></i>
            <input 
              type="text" 
              name="search" 
              value="<?php echo htmlspecialchars($search); ?>" 
              placeholder="Search faculty by name, designation, teacher code, or email..."
              class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"
            >
          </div>

          <div class="flex items-center gap-2">
            <select name="dept" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <option value="ALL">All Departments</option>
              <?php foreach ($deptList as $d): ?>
                <option value="<?php echo htmlspecialchars($d['department']); ?>" <?php if ($deptFilter === $d['department']) echo 'selected'; ?>>
                  <?php echo htmlspecialchars($d['department']); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?php if ($search !== '' || $deptFilter !== 'ALL'): ?>
              <a href="teachers.php" class="p-2 rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200" title="Reset">
                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
              </a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <!-- Faculty Grid Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (!empty($teachers)): ?>
          <?php foreach ($teachers as $tch): ?>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
              <div>
                <div class="flex items-center gap-3">
                  <div class="w-12 h-12 rounded-xl bg-orange-100 text-[#E8752F] font-bold text-base flex items-center justify-center shrink-0">
                    <?php echo strtoupper(substr($tch['name'], 0, 1)); ?>
                  </div>
                  <div>
                    <h3 class="font-bold text-slate-900 text-sm leading-tight"><?php echo htmlspecialchars($tch['name']); ?></h3>
                    <div class="text-[11px] text-[#E8752F] font-semibold mt-0.5"><?php echo htmlspecialchars($tch['designation']); ?></div>
                    <span class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($tch['staff_code']); ?></span>
                  </div>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 space-y-1.5 text-xs">
                  <div class="flex justify-between">
                    <span class="text-slate-400">Department:</span>
                    <span class="font-semibold text-slate-800"><?php echo htmlspecialchars($tch['department']); ?></span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-slate-400">Qualification:</span>
                    <span class="text-slate-600 truncate max-w-[160px]"><?php echo htmlspecialchars($tch['qualification']); ?></span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-slate-400">Attendance:</span>
                    <span class="font-bold text-emerald-600"><?php echo htmlspecialchars($tch['attendance_rate']); ?></span>
                  </div>
                </div>
              </div>

              <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-[11px] text-slate-400 font-mono"><?php echo htmlspecialchars($tch['phone'] ?? '+977 98XXXXXXXX'); ?></span>
                <div class="flex items-center gap-2">
                  <?php if ($tch['role'] === 'Teacher'): ?>
                  <button type="button" 
                      onclick='openTeacherPasswordModal(<?php echo json_encode([
                          "id" => (int)$tch["id"],
                          "name" => $tch["name"],
                          "staff_code" => $tch["staff_code"],
                          "email" => $tch["email"],
                          "department" => $tch["department"]
                      ]); ?>)' 
                      class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-semibold text-xs flex items-center gap-1 transition-colors" 
                      title="Manage Login & Password">
                    <i data-lucide="key-round" class="w-3.5 h-3.5"></i>
                    <span>Password</span>
                  </button>
                  <?php endif; ?>
                  <form method="POST" action="teachers.php" onsubmit="return confirm('Deactivate faculty member?');" class="inline">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo $tch['id']; ?>">
                    <button type="submit" class="text-rose-500 hover:text-rose-700 font-semibold text-xs flex items-center gap-1">
                      <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                      <span>Deactivate</span>
                    </button>
                  </form>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-span-3 py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
            No faculty members found matching your search.
          </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- Add Teacher Modal -->
    <div id="addTeacherModal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl p-6 max-w-lg w-full space-y-4 shadow-2xl border border-slate-200 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-sm font-bold text-slate-900">Add New Teaching Faculty</h3>
          <button type="button" onclick="document.getElementById('addTeacherModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form method="POST" action="teachers.php" class="space-y-3">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="create_teacher">

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Full Teacher Name *</label>
            <input type="text" name="name" required placeholder="e.g. Dr. Hemant Joshi" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Designation *</label>
              <input type="text" name="designation" required placeholder="e.g. PGT Biology" value="Senior Faculty" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Department</label>
              <select name="department" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="Science">Science</option>
                <option value="Mathematics">Mathematics</option>
                <option value="Languages">Languages</option>
                <option value="Information Technology">Information Technology</option>
                <option value="Social Studies">Social Studies</option>
                <option value="Nepali Studies">Nepali Studies</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Email ID *</label>
              <input type="email" name="email" required placeholder="teacher@kvss.edu.np" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Mobile Phone *</label>
              <input type="text" name="phone" required placeholder="+977 98XXXXXXXX" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Qualification</label>
              <input type="text" name="qualification" value="M.Sc. / B.Ed. (TU)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Monthly Salary (NPR)</label>
              <input type="number" name="salary" value="75000" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <button type="button" onclick="document.getElementById('addTeacherModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold shadow-sm">Save Faculty</button>
          </div>
        </form>
      </div>
    </div>

<!-- Reset Teacher Password Modal -->
<div id="teacherPasswordModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">
          <i data-lucide="key-round" class="w-4 h-4"></i>
        </div>
        <div>
          <h3 class="font-bold text-slate-900 text-sm">Faculty Password Management</h3>
          <p class="text-[11px] text-slate-500" id="tch-modal-subtitle">Teaching Faculty Account</p>
        </div>
      </div>
      <button type="button" onclick="document.getElementById('teacherPasswordModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="teachers.php" class="mt-4 space-y-4">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="reset_teacher_password">
      <input type="hidden" name="teacher_id" id="tch_modal_teacher_id" value="">

      <!-- Details Preview -->
      <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/80 space-y-1.5 text-xs">
        <div class="flex justify-between">
          <span class="text-slate-500">Teacher Name:</span>
          <span class="font-semibold text-slate-800" id="tch-modal-name">-</span>
        </div>
        <div class="flex justify-between">
          <span class="text-slate-500">Staff Code (Login ID):</span>
          <span class="font-mono font-bold text-slate-800" id="tch-modal-code">-</span>
        </div>
        <div class="flex justify-between items-center">
          <span class="text-slate-500">Official Email:</span>
          <span class="font-mono text-slate-700 break-all" id="tch-modal-email">-</span>
        </div>
      </div>

      <!-- Password Options -->
      <div class="space-y-2">
        <label class="block text-xs font-bold text-slate-700">Password Action Mode</label>
        <div class="grid grid-cols-2 gap-2 text-xs">
          <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 has-checked:border-indigo-500 has-checked:bg-indigo-50/40">
            <input type="radio" name="mode" value="auto" checked onchange="toggleTeacherPasswordMode(this.value)" class="text-indigo-600 focus:ring-0">
            <span class="font-semibold text-slate-800">Auto-Generate</span>
          </label>
          <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 has-checked:border-indigo-500 has-checked:bg-indigo-50/40">
            <input type="radio" name="mode" value="manual" onchange="toggleTeacherPasswordMode(this.value)" class="text-indigo-600 focus:ring-0">
            <span class="font-semibold text-slate-800">Manual Entry</span>
          </label>
        </div>
      </div>

      <!-- Manual Password Inputs -->
      <div id="tch-manual-pass-inputs" class="space-y-3 hidden">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">New Password (min 8 chars) *</label>
          <input type="password" name="new_password" id="tch_new_password" placeholder="••••••••" minlength="8" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-500">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Confirm New Password *</label>
          <input type="password" name="confirm_password" id="tch_confirm_password" placeholder="••••••••" minlength="8" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-500">
        </div>
      </div>

      <div class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-[11px] text-amber-800 flex items-start gap-2">
        <i data-lucide="shield-alert" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
        <span>Resetting password invalidates the faculty member's existing password. They will be forced to change password upon their next sign-in.</span>
      </div>

      <div class="flex items-center justify-end gap-2 pt-2">
        <button type="button" onclick="document.getElementById('teacherPasswordModal').classList.add('hidden')" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl transition-colors shadow-xs flex items-center gap-1.5">
          <i data-lucide="key-round" class="w-3.5 h-3.5"></i>
          <span>Save & Reset Credentials</span>
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function openTeacherPasswordModal(data) {
  if (!data) return;
  document.getElementById('tch_modal_teacher_id').value = data.id;
  document.getElementById('tch-modal-name').innerText = data.name;
  document.getElementById('tch-modal-code').innerText = data.staff_code || '-';
  document.getElementById('tch-modal-email').innerText = data.email || '-';
  document.getElementById('tch-modal-subtitle').innerText = 'Teacher • ' + (data.staff_code || '');

  document.querySelector('#teacherPasswordModal input[name="mode"][value="auto"]').checked = true;
  toggleTeacherPasswordMode('auto');

  document.getElementById('teacherPasswordModal').classList.remove('hidden');
  if (window.lucide) lucide.createIcons();
}

function toggleTeacherPasswordMode(mode) {
  const manualBox = document.getElementById('tch-manual-pass-inputs');
  const passInp = document.getElementById('tch_new_password');
  const confInp = document.getElementById('tch_confirm_password');
  if (mode === 'manual') {
    manualBox.classList.remove('hidden');
    passInp.required = true;
    confInp.required = true;
  } else {
    manualBox.classList.add('hidden');
    passInp.required = false;
    confInp.required = false;
    passInp.value = '';
    confInp.value = '';
  }
}
</script>

<?php require_once 'includes/footer.php'; ?>
