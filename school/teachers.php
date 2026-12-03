<?php
// school/teachers.php - Teaching Faculty Directory & Management
session_start();
require_once 'includes/db.php';
school_auth_check();

$schoolId = get_school_id();
$activeNav = 'teachers';
$pageTitle = 'Teaching Faculty';
$breadcrumb = 'People';

// POST Action: Add Teacher or Deactivate
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        school_flash('error', 'Security validation failed (Invalid CSRF).');
        school_redirect('teachers.php');
    }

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

                // Generate secure unique initial password (DEF-003)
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

                school_log($pdo, $schoolId, (int)($_SESSION['manager_id'] ?? ($_SESSION['staff_id'] ?? 1)), "Enrolled new faculty member $name ($staffCode)", 'People');

                // Save one-time credential handover in session
                $_SESSION['new_teacher_credentials'] = [
                    'name' => $name,
                    'staff_code' => $staffCode,
                    'email' => $email,
                    'initial_password' => $tempPassword
                ];

                school_flash('success', "Faculty member $name successfully added as $staffCode with a secure temporary password.");

            } catch (\PDOException $e) {
                if ($e->getCode() == 23000 || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062)) {
                    school_flash('error', "A faculty member with email '{$email}' or staff code '{$staffCode}' already exists.");
                } else {
                    school_flash('error', "Database error adding faculty: " . $e->getMessage());
                }
            }
        } else {
            school_flash('error', "Please enter both Teacher Name and Email.");
        }
        school_redirect('teachers.php');

    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE teachers SET status = 'INACTIVE' WHERE id = ? AND school_id = ?");
            $stmt->execute([$id, $schoolId]);
            try {
                $stmt2 = $pdo->prepare("UPDATE staff_members SET status = 'Inactive' WHERE id = ? AND school_id = ?");
                $stmt2->execute([$id, $schoolId]);
            } catch (\Throwable $t) {}
            school_log($pdo, $schoolId, (int)($_SESSION['manager_id'] ?? ($_SESSION['staff_id'] ?? 1)), "Deactivated faculty ID #$id", 'People');
            school_flash('success', "Faculty member marked inactive.");
        }
        school_redirect('teachers.php');
    }
}

// Search & Filters
$search = trim($_GET['search'] ?? '');
$deptFilter = trim($_GET['department'] ?? 'ALL');

$where = ["school_id = ?", "status IN ('ACTIVE', 'Active')"];
$params = [$schoolId];

if ($search !== '') {
    $where[] = "(name LIKE ? OR designation LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $term = "%$search%";
    $params[] = $term; $params[] = $term; $params[] = $term; $params[] = $term;
}

if ($deptFilter !== 'ALL' && $deptFilter !== '') {
    $where[] = "department = ?";
    $params[] = $deptFilter;
}

$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("
    SELECT id, school_id, employee_code, employee_code as staff_code, name, email, phone, 
           designation, department, qualification, experience_years as experience, 
           (SELECT ss.basic_salary FROM staff_salaries ss WHERE ss.school_id = teachers.school_id AND ss.staff_id = teachers.id ORDER BY ss.id DESC LIMIT 1) as salary,
           status, photo_path as photo, created_at 
    FROM teachers 
    WHERE $whereSql 
    ORDER BY id ASC
");
$stmt->execute($params);
$teachers = $stmt->fetchAll();

if (empty($teachers) && $deptFilter === 'ALL' && $search === '') {
    // Legacy fallback check
    $stmtLegacy = $pdo->prepare("SELECT * FROM staff_members WHERE school_id = ? AND role = 'Teacher' AND status = 'Active' ORDER BY id ASC");
    $stmtLegacy->execute([$schoolId]);
    $teachers = $stmtLegacy->fetchAll();
}

// Distinct departments
$deptsStmt = $pdo->prepare("SELECT DISTINCT department FROM teachers WHERE school_id = ? AND department IS NOT NULL AND department != ''");
$deptsStmt->execute([$schoolId]);
$departments = $deptsStmt->fetchAll();
if (empty($departments)) {
    $deptsStmt2 = $pdo->prepare("SELECT DISTINCT department FROM staff_members WHERE school_id = ? AND role = 'Teacher'");
    $deptsStmt2->execute([$schoolId]);
    $departments = $deptsStmt2->fetchAll();
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">
      
      <!-- One-Time Initial Faculty Credential Handover (DEF-003) -->
      <?php if (!empty($_SESSION['new_teacher_credentials'])): 
          $tCred = $_SESSION['new_teacher_credentials'];
          unset($_SESSION['new_teacher_credentials']);
      ?>
      <div class="mb-6 p-4 rounded-2xl border-2 border-amber-300 bg-amber-50 text-slate-800 space-y-2 shadow-sm">
        <div class="flex items-center justify-between border-b border-amber-200 pb-2">
          <div class="flex items-center gap-2 text-xs font-bold text-amber-900 uppercase tracking-wider">
            <i data-lucide="key" class="w-4 h-4 text-amber-600"></i>
            <span>One-Time Initial Faculty Credentials (Copy Now)</span>
          </div>
          <button onclick="this.closest('.mb-6').remove()" class="text-slate-400 hover:text-slate-600 text-xs">Dismiss</button>
        </div>
        <p class="text-xs text-amber-800">
          Faculty member <strong><?php echo htmlspecialchars($tCred['name']); ?></strong> (Staff ID: <code><?php echo htmlspecialchars($tCred['staff_code']); ?></code>) has been registered. Please securely deliver these initial credentials to the teacher. They will be required to change their temporary password on first login.
        </p>
        <div class="flex flex-wrap items-center gap-3 pt-1">
          <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-amber-300">
            <span class="text-slate-400">Login ID / Email:</span> <strong><?php echo htmlspecialchars($tCred['email']); ?></strong> (or <code><?php echo htmlspecialchars($tCred['staff_code']); ?></code>)
          </div>
          <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-amber-300">
            <span class="text-slate-400">Temporary Password:</span> <strong class="font-mono text-slate-900 font-bold select-all"><?php echo htmlspecialchars($tCred['initial_password']); ?></strong>
          </div>
          <button onclick="navigator.clipboard.writeText('Faculty: <?php echo addslashes($tCred['name']); ?>\nStaff ID: <?php echo addslashes($tCred['staff_code']); ?>\nEmail: <?php echo addslashes($tCred['email']); ?>\nTemporary Password: <?php echo addslashes($tCred['initial_password']); ?>\nLogin URL: http://' + window.location.host + '/teacher/login.php'); Toast.success('Copied', 'Faculty credentials copied to clipboard');" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold transition-colors">
            Copy Credentials
          </button>
        </div>
      </div>
      <?php endif; ?>
      
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Teaching Faculty Roster</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • <?php echo count($teachers); ?> Active Teachers across Academic Departments</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addTeacherModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            <span>Add Faculty Member</span>
          </button>
        </div>
      </div>

      <!-- Search & Department Filters -->
      <form method="GET" action="teachers.php" class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="flex-1 relative w-full sm:w-auto">
          <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
          <input 
            type="text" 
            name="search"
            value="<?php echo htmlspecialchars($search); ?>"
            placeholder="Search faculty by name, department, or subject..."
            class="w-full pl-10 pr-4 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]"
          >
        </div>
        <div class="flex items-center gap-2 w-full sm:w-auto">
          <select name="department" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-700 focus:outline-none">
            <option value="ALL">All Departments</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?php echo htmlspecialchars($d['department']); ?>" <?php echo ($deptFilter === $d['department']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($d['department']); ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="px-3 py-2 bg-slate-900 text-white rounded-xl text-xs font-bold hover:bg-slate-800">Filter</button>
        </div>
      </form>

      <!-- Faculty Grid Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
        <?php if (!empty($teachers)): ?>
          <?php foreach ($teachers as $tch): ?>
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between space-y-4">
              <div class="flex items-start gap-3">
                <img src="<?php echo htmlspecialchars($tch['photo'] ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150'); ?>" class="w-12 h-12 rounded-xl object-cover ring-2 ring-orange-50 border border-slate-200 shrink-0">
                <div class="flex-1 min-w-0">
                  <div class="flex items-center justify-between">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200">
                      <?php echo htmlspecialchars($tch['department']); ?>
                    </span>
                    <span class="font-mono text-[10px] text-slate-400"><?php echo htmlspecialchars($tch['staff_code']); ?></span>
                  </div>
                  <h3 class="font-black text-slate-900 text-sm mt-1 truncate"><?php echo htmlspecialchars($tch['name']); ?></h3>
                  <p class="text-xs text-slate-500 truncate"><?php echo htmlspecialchars($tch['designation']); ?></p>
                </div>
              </div>

              <div class="space-y-1.5 pt-3 border-t border-slate-100 text-xs">
                <div class="flex justify-between">
                  <span class="text-slate-400">Qualification:</span>
                  <span class="font-semibold text-slate-700 truncate"><?php echo htmlspecialchars($tch['qualification']); ?></span>
                </div>
                <div class="flex justify-between">
                  <span class="text-slate-400">Experience:</span>
                  <span class="font-semibold text-slate-700"><?php echo htmlspecialchars($tch['experience']); ?></span>
                </div>
                <div class="flex justify-between">
                  <span class="text-slate-400">Attendance:</span>
                  <span class="font-bold text-emerald-600"><?php echo htmlspecialchars((string)($tch['attendance_rate'] ?? 'N/A')); ?></span>
                </div>
                <?php if (!empty($tch['salary']) && (float)$tch['salary'] > 0): ?>
                <div class="flex justify-between">
                  <span class="text-slate-400">Monthly Salary:</span>
                  <span class="font-bold text-slate-800">रू <?php echo number_format((float)$tch['salary']); ?></span>
                </div>
                <?php endif; ?>
              </div>

              <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-[11px] text-slate-400 font-mono"><?php echo htmlspecialchars($tch['phone'] ?? '+977 98XXXXXXXX'); ?></span>
                <form method="POST" action="teachers.php" onsubmit="return confirm('Deactivate faculty member?');" class="inline">
                  <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?php echo $tch['id']; ?>">
                  <button type="submit" class="text-rose-500 hover:text-rose-700 font-semibold text-xs flex items-center gap-1">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    <span>Deactivate</span>
                  </button>
                </form>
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
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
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
<?php require_once 'includes/footer.php'; ?>
