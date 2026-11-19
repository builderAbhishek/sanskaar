<?php
// school/staff.php - Non-Teaching Staff Directory
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'staff';
$pageTitle = 'Administrative & Operational Staff';
$breadcrumb = 'People';

// POST: Add Staff Member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_staff') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('staff.php');
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $department = trim($_POST['department'] ?? 'Administration');
    $designation = trim($_POST['designation'] ?? 'Staff Officer');
    $role = $_POST['role'] ?? 'Staff';
    $salary = (float)($_POST['salary'] ?? 35000);
    
    // Deterministic unique staff code
    $idStmt = $pdo->prepare("SELECT MAX(id) as max_id FROM staff_members");
    $idStmt->execute();
    $newId = (int)($idStmt->fetch()['max_id'] ?? 0) + 1;
    $prefix = ($role === 'Accountant') ? 'ACC-' : (($role === 'Principal') ? 'PRN-' : 'STF-');
    $code = $prefix . str_pad((string)$newId, 3, '0', STR_PAD_LEFT);

    if (!empty($name) && !empty($email)) {
        try {
            if ($role === 'Principal') {
                $tempPassword = 'Prn!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
                $hash = password_hash($tempPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO principals (school_id, employee_code, name, login_id, email, password_hash, phone, designation, must_change_password, status, joining_date, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 'ACTIVE', CURDATE(), NOW())
                ");
                $stmt->execute([$schoolId, $code, $name, $email, $email, $hash, $phone, $designation]);
                $_SESSION['new_staff_credentials'] = [
                    'name' => $name, 'staff_code' => $code, 'email' => $email, 'role' => $role, 'initial_password' => $tempPassword
                ];
                school_flash('success', "Principal '$name' provisioned successfully into principals table with initial credentials.");
            } elseif ($role === 'Accountant') {
                $tempPassword = 'Acc!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
                $hash = password_hash($tempPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO accountants (school_id, employee_code, name, login_id, email, password_hash, phone, designation, must_change_password, status, joining_date, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 'ACTIVE', CURDATE(), NOW())
                ");
                $stmt->execute([$schoolId, $code, $name, $email, $email, $hash, $phone, $designation]);
                $_SESSION['new_staff_credentials'] = [
                    'name' => $name, 'staff_code' => $code, 'email' => $email, 'role' => $role, 'initial_password' => $tempPassword
                ];
                school_flash('success', "Accountant '$name' provisioned successfully into accountants table with initial credentials.");
            } else {
                // Non-teaching Staff & Clerk (V2: STRICTLY NO LOGIN FUNCTIONALITY, NO PASSWORD)
                $staffType = ($role === 'Clerk') ? 'CLERK' : 'STAFF';
                $stmt = $pdo->prepare("
                    INSERT INTO staff (school_id, employee_code, staff_type, name, phone, email, designation, department, qualification, joining_date, salary_amount, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Secondary / Higher Secondary', CURDATE(), ?, 'ACTIVE', NOW())
                ");
                $stmt->execute([$schoolId, $code, $staffType, $name, $phone, $email, $designation, $department, $salary]);
                $_SESSION['new_staff_credentials'] = [
                    'name' => $name, 'staff_code' => $code, 'email' => $email, 'role' => $role, 'no_login' => true
                ];
                school_flash('success', "Operational support member '$name' enrolled in staff table (No portal login account as per V2 role rules).");
            }

            // Fallback mirror record in staff_members
            try {
                $fallbackPass = ($role === 'Principal' || $role === 'Accountant') ? $hash : password_hash('NoLoginStaff@2083', PASSWORD_DEFAULT);
                $stmtLegacy = $pdo->prepare("
                    INSERT INTO staff_members (school_id, staff_code, name, email, password_hash, phone, role, designation, department, salary, must_change_password, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'Active')
                ");
                $stmtLegacy->execute([$schoolId, $code, $name, $email, $fallbackPass, $phone, $role, $designation, $department, $salary]);
            } catch (\Throwable $t) {}

            school_log($pdo, $schoolId, (int)($_SESSION['manager_id'] ?? ($_SESSION['staff_id'] ?? 1)), "Added $role: $name ($designation)", 'People');
        } catch (\Exception $e) {
            if ($e instanceof \PDOException && ($e->getCode() == 23000 || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062))) {
                school_flash('error', "A staff member with email '{$email}' or code '{$code}' already exists.");
            } else {
                school_flash('error', 'Error adding staff: ' . $e->getMessage());
            }
        }
    } else {
        school_flash('error', 'Please enter staff name and email.');
    }
    school_redirect('staff.php');
}

// POST: Delete Staff
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_staff') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('staff.php');
    }
    $stfId = (int)($_POST['staff_id'] ?? 0);
    $staffCode = trim($_POST['staff_code'] ?? '');
    $sourceType = trim($_POST['source_type'] ?? '');

    // Strict server-side allowlist for permitted source tables (never interpolate client string into SQL)
    $allowedSourceMap = [
        'principal'     => ['table' => 'principals',    'code_col' => 'employee_code', 'role_label' => 'Principal'],
        'accountant'    => ['table' => 'accountants',   'code_col' => 'employee_code', 'role_label' => 'Accountant'],
        'staff'         => ['table' => 'staff',         'code_col' => 'employee_code', 'role_label' => 'Support Staff'],
        'staff_members' => ['table' => 'staff_members', 'code_col' => 'staff_code',    'role_label' => 'Staff Member']
    ];

    if ($stfId <= 0 || empty($staffCode)) {
        school_flash('error', 'Invalid staff member identifier or employee code.');
        school_redirect('staff.php');
    }

    if (!array_key_exists($sourceType, $allowedSourceMap)) {
        school_flash('error', 'Invalid staff source type specified.');
        school_redirect('staff.php');
    }

    $sourceConfig = $allowedSourceMap[$sourceType];
    $targetTable = $sourceConfig['table'];
    $codeCol = $sourceConfig['code_col'];
    $roleLabel = $sourceConfig['role_label'];

    // Atomic transaction around verification, primary deletion, mirror cleanup, and audit logging
    $startedTx = false;
    try {
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $startedTx = true;
        }

        // Step 1: Independently verify that the employee ID, employee code, and school_id match in the target table
        $findStmt = $pdo->prepare("SELECT {$codeCol} AS emp_code, name FROM `{$targetTable}` WHERE id = ? AND `{$codeCol}` = ? AND school_id = ?");
        $findStmt->execute([$stfId, $staffCode, $schoolId]);
        $emp = $findStmt->fetch();

        if (!$emp) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            school_flash('error', 'Staff member record not found or identity mismatch.');
            school_redirect('staff.php');
        }

        // Step 2: Delete primary record
        $delStmt = $pdo->prepare("DELETE FROM `{$targetTable}` WHERE id = ? AND `{$codeCol}` = ? AND school_id = ?");
        $delStmt->execute([$stfId, $staffCode, $schoolId]);
        if ($delStmt->rowCount() !== 1) {
            throw new \RuntimeException("Primary record deletion failed or affected unexpected row count.");
        }

        // Step 3: Delete exact unique mirror record in staff_members if target table is not staff_members itself
        if ($targetTable !== 'staff_members') {
            $chkMirror = $pdo->prepare("SELECT id FROM staff_members WHERE staff_code = ? AND school_id = ?");
            $chkMirror->execute([$staffCode, $schoolId]);
            $mirrorIds = $chkMirror->fetchAll(PDO::FETCH_COLUMN);

            if (count($mirrorIds) > 1) {
                // Ambiguous mapping: more than one record matches staff_code! Stop and roll back.
                throw new \RuntimeException("Ambiguous mirror mapping: multiple staff_members found for staff_code '{$staffCode}'.");
            } elseif (count($mirrorIds) === 1) {
                // Safely delete exact unique mirror record by primary key ID and school_id
                $delMirror = $pdo->prepare("DELETE FROM staff_members WHERE id = ? AND school_id = ?");
                $delMirror->execute([$mirrorIds[0], $schoolId]);
                if ($delMirror->rowCount() !== 1) {
                    throw new \RuntimeException("Mirror record deletion failed.");
                }
            }
        }

        // Step 4: Write audit log within the same database transaction
        school_log($pdo, $schoolId, (int)($_SESSION['manager_id'] ?? ($_SESSION['staff_id'] ?? 1)), "Removed {$roleLabel}: {$emp['name']} ({$emp['emp_code']})", 'People');

        // Step 5: Commit transaction
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->commit();
        }

        school_flash('success', 'Staff member removed.');
    } catch (\Throwable $e) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Staff deletion failed [School: {$schoolId}, ID: {$stfId}, Table: {$targetTable}, Code: {$staffCode}]: " . $e->getMessage());
        school_flash('error', 'Error removing staff member: ' . $e->getMessage());
    }
    school_redirect('staff.php');
}

// POST: Reset Staff / Subordinate Password (HIERARCHICAL AUTH)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_subordinate_password') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('staff.php');
    }

    $targetId = (int)($_POST['staff_id'] ?? 0);

    // Find target in V2 principals, accountants, or staff
    $targetStaff = null;

    $pStmt = $pdo->prepare("SELECT id, school_id, employee_code as staff_code, name, email, 'Principal' as role, designation FROM principals WHERE id = ? AND school_id = ?");
    $pStmt->execute([$targetId, $schoolId]);
    $targetStaff = $pStmt->fetch();

    if (!$targetStaff) {
        $aStmt = $pdo->prepare("SELECT id, school_id, employee_code as staff_code, name, email, 'Accountant' as role, designation FROM accountants WHERE id = ? AND school_id = ?");
        $aStmt->execute([$targetId, $schoolId]);
        $targetStaff = $aStmt->fetch();
    }

    if (!$targetStaff) {
        $stfStmt = $pdo->prepare("SELECT id, school_id, employee_code as staff_code, name, email, staff_type as role, designation FROM staff WHERE id = ? AND school_id = ?");
        $stfStmt->execute([$targetId, $schoolId]);
        $stfRow = $stfStmt->fetch();
        if ($stfRow) {
            school_flash('error', "Policy Constraint: Support staff & clerks ({$stfRow['name']}) have no portal login accounts under Sanskaar ERP V2 architecture.");
            school_redirect('staff.php');
        }
    }

    if (!$targetStaff) {
        // Fallback check in staff_members
        $stmtLegacy = $pdo->prepare("SELECT id, school_id, staff_code, name, email, role, designation FROM staff_members WHERE id = ? AND school_id = ?");
        $stmtLegacy->execute([$targetId, $schoolId]);
        $targetStaff = $stmtLegacy->fetch();
    }

    if (!$targetStaff) {
        school_flash('error', 'Staff member not found or does not belong to your institution.');
        school_redirect('staff.php');
    }

    // Role authorization: School Manager can manage Principal and Accountant credentials
    $allowedRoles = ['Principal', 'Accountant'];
    if (!in_array($targetStaff['role'], $allowedRoles, true)) {
        school_flash('error', 'Authorization Denied: You cannot modify credentials for this account role.');
        school_redirect('staff.php');
    }

    $mode = $_POST['mode'] ?? 'auto';
    $newPass = trim($_POST['new_password'] ?? '');
    $confirmPass = trim($_POST['confirm_password'] ?? '');

    if ($mode === 'manual') {
        if (strlen($newPass) < 8) {
            school_flash('error', 'Password must be at least 8 characters long.');
            school_redirect('staff.php');
        }
        if ($newPass !== $confirmPass) {
            school_flash('error', 'New password and confirmation password do not match.');
            school_redirect('staff.php');
        }
        $passwordToSet = $newPass;
    } else {
        $prefix = ($targetStaff['role'] === 'Principal') ? 'Prn!' : 'Acc!';
        $passwordToSet = $prefix . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
    }

    $hash = password_hash($passwordToSet, PASSWORD_DEFAULT);

    if ($targetStaff['role'] === 'Principal') {
        $upStmt = $pdo->prepare("UPDATE principals SET password_hash = ?, must_change_password = 1, password_changed_at = NOW(), updated_at = NOW() WHERE id = ? AND school_id = ?");
        $upStmt->execute([$hash, $targetId, $schoolId]);
    } else {
        $upStmt = $pdo->prepare("UPDATE accountants SET password_hash = ?, must_change_password = 1, password_changed_at = NOW(), updated_at = NOW() WHERE id = ? AND school_id = ?");
        $upStmt->execute([$hash, $targetId, $schoolId]);
    }

    try {
        $upStmt2 = $pdo->prepare("UPDATE staff_members SET password_hash = ?, must_change_password = 1 WHERE id = ? AND school_id = ?");
        $upStmt2->execute([$hash, $targetId, $schoolId]);
    } catch (\Throwable $t) {}

    school_log($pdo, $schoolId, (int)($_SESSION['manager_id'] ?? ($_SESSION['staff_id'] ?? 1)), "Reset credentials for {$targetStaff['role']}: {$targetStaff['name']} ({$targetStaff['staff_code']})", 'Security');

    $_SESSION['reset_password_credential'] = [
        'target_role' => $targetStaff['role'],
        'target_name' => $targetStaff['name'],
        'login_id' => $targetStaff['email'],
        'staff_code' => $targetStaff['staff_code'],
        'new_password' => $passwordToSet
    ];
    school_flash('success', "Credentials reset successfully for {$targetStaff['role']} '{$targetStaff['name']}'.");
    school_redirect('staff.php');
}

// Filter & search across V2 role tables
$search = trim($_GET['search'] ?? '');
$deptFilter = trim($_GET['department'] ?? '');

$staffUnionSql = "
    SELECT 'principal' as source_table, p.id, p.school_id, p.employee_code as staff_code, p.name, p.email, p.phone,
           'Principal' as role, p.designation, 'Academic Leadership' as department, 100000.00 as salary, p.status, p.photo_path as photo, p.created_at
    FROM principals p WHERE p.school_id = ?
    UNION ALL
    SELECT 'accountant' as source_table, a.id, a.school_id, a.employee_code as staff_code, a.name, a.email, a.phone,
           'Accountant' as role, a.designation, 'Accounts & Finance' as department, 65000.00 as salary, a.status, a.photo_path as photo, a.created_at
    FROM accountants a WHERE a.school_id = ?
    UNION ALL
    SELECT 'staff' as source_table, stf.id, stf.school_id, stf.employee_code as staff_code, stf.name, stf.email, stf.phone,
           COALESCE(stf.staff_type, 'Staff') as role, stf.designation, stf.department, COALESCE(stf.salary_amount, 35000.00) as salary, stf.status, stf.photo_path as photo, stf.created_at
    FROM staff stf WHERE stf.school_id = ?
";

$unionParams = [$schoolId, $schoolId, $schoolId];
$whereClauses = [];
$filterParams = [];

if (!empty($deptFilter)) {
    $whereClauses[] = "department = ?";
    $filterParams[] = $deptFilter;
}
if (!empty($search)) {
    $whereClauses[] = "(name LIKE ? OR designation LIKE ? OR phone LIKE ?)";
    $filterParams[] = "%$search%";
    $filterParams[] = "%$search%";
    $filterParams[] = "%$search%";
}

$finalSql = "SELECT * FROM ($staffUnionSql) AS all_support";
if (!empty($whereClauses)) {
    $finalSql .= " WHERE " . implode(' AND ', $whereClauses);
}
$finalSql .= " ORDER BY name ASC";

$stmt = $pdo->prepare($finalSql);
$stmt->execute(array_merge($unionParams, $filterParams));
$staffMembers = $stmt->fetchAll();

if (empty($staffMembers) && empty($search) && empty($deptFilter)) {
    // Fallback to staff_members if V2 tables empty
    $legacySql = "SELECT * FROM staff_members WHERE school_id = ? AND role NOT IN ('Teacher', 'School_Manager') ORDER BY name ASC";
    $legacyStmt = $pdo->prepare($legacySql);
    $legacyStmt->execute([$schoolId]);
    $staffMembers = $legacyStmt->fetchAll();
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">

      <!-- One-Time Initial Staff Credential Handover (DEF-003) -->
      <?php if (!empty($_SESSION['new_staff_credentials'])): 
          $sCred = $_SESSION['new_staff_credentials'];
          unset($_SESSION['new_staff_credentials']);
      ?>
      <div class="mb-6 p-4 rounded-2xl border-2 border-amber-300 bg-amber-50 text-slate-800 space-y-2 shadow-sm">
        <div class="flex items-center justify-between border-b border-amber-200 pb-2">
          <div class="flex items-center gap-2 text-xs font-bold text-amber-900 uppercase tracking-wider">
            <i data-lucide="key" class="w-4 h-4 text-amber-600"></i>
            <span>One-Time Initial Staff Credentials (Copy Now)</span>
          </div>
          <button onclick="this.closest('.mb-6').remove()" class="text-slate-400 hover:text-slate-600 text-xs">Dismiss</button>
        </div>
        <p class="text-xs text-amber-800">
          Staff member <strong><?php echo htmlspecialchars($sCred['name']); ?></strong> (Role: <strong><?php echo htmlspecialchars($sCred['role']); ?></strong>, ID: <code><?php echo htmlspecialchars($sCred['staff_code']); ?></code>) has been registered. Please securely deliver these initial credentials to the user. They will be required to change their temporary password on first login.
        </p>
        <div class="flex flex-wrap items-center gap-3 pt-1">
          <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-amber-300">
            <span class="text-slate-400">Login ID / Email:</span> <strong><?php echo htmlspecialchars($sCred['email']); ?></strong> (or <code><?php echo htmlspecialchars($sCred['staff_code']); ?></code>)
          </div>
          <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-amber-300">
            <span class="text-slate-400">Temporary Password:</span> <strong class="font-mono text-slate-900 font-bold select-all"><?php echo htmlspecialchars($sCred['initial_password']); ?></strong>
          </div>
          <button onclick="navigator.clipboard.writeText('Staff: <?php echo addslashes($sCred['name']); ?>\nRole: <?php echo addslashes($sCred['role']); ?>\nStaff ID: <?php echo addslashes($sCred['staff_code']); ?>\nEmail: <?php echo addslashes($sCred['email']); ?>\nTemporary Password: <?php echo addslashes($sCred['initial_password']); ?>'); Toast.success('Copied', 'Staff credentials copied to clipboard');" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold transition-colors">
            Copy Credentials
          </button>
        </div>
      </div>
      <?php endif; ?>

      <!-- One-Time Reset Password Handover Banner (School Manager Level) -->
      <?php if (!empty($_SESSION['reset_password_credential'])): 
          $rCred = $_SESSION['reset_password_credential'];
          unset($_SESSION['reset_password_credential']);
      ?>
      <div class="mb-6 p-4 rounded-2xl border-2 border-indigo-300 bg-indigo-50 text-slate-800 space-y-2 shadow-sm">
        <div class="flex items-center justify-between border-b border-indigo-200 pb-2">
          <div class="flex items-center gap-2 text-xs font-bold text-indigo-900 uppercase tracking-wider">
            <i data-lucide="key-round" class="w-4 h-4 text-indigo-600"></i>
            <span>One-Time Password Reset Credentials (Copy Now)</span>
          </div>
          <button onclick="this.closest('.mb-6').remove()" class="text-slate-400 hover:text-slate-600 text-xs font-semibold px-2 py-1 rounded-lg hover:bg-indigo-100">Dismiss</button>
        </div>
        <p class="text-xs text-indigo-900">
          Password for <strong><?php echo htmlspecialchars($rCred['target_name']); ?></strong> (Role: <strong><?php echo htmlspecialchars($rCred['target_role']); ?></strong>, ID: <code><?php echo htmlspecialchars($rCred['staff_code']); ?></code>) has been updated. They must change this password upon their next sign-in.
        </p>
        <div class="flex flex-wrap items-center gap-3 pt-1">
          <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-indigo-200">
            <span class="text-slate-400">Login ID (Email):</span> <strong><?php echo htmlspecialchars($rCred['login_id']); ?></strong>
          </div>
          <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-indigo-200">
            <span class="text-slate-400">New Temporary Password:</span> <strong class="font-mono text-indigo-700 font-black select-all text-sm"><?php echo htmlspecialchars($rCred['new_password']); ?></strong>
          </div>
          <button type="button" onclick="navigator.clipboard.writeText('Name: <?php echo addslashes($rCred['target_name']); ?>\nRole: <?php echo addslashes($rCred['target_role']); ?>\nStaff ID: <?php echo addslashes($rCred['staff_code']); ?>\nEmail: <?php echo addslashes($rCred['login_id']); ?>\nNew Password: <?php echo addslashes($rCred['new_password']); ?>'); Toast.success('Copied', 'Credentials copied to clipboard');" class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition-colors shadow-xs">
            Copy Credentials
          </button>
        </div>
      </div>
      <?php endif; ?>

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_staff">Administrative & Operational Staff</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Non-Teaching Professionals & Administration</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addStaffModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            <span>Add Staff Member</span>
          </button>
        </div>
      </div>

      <!-- Filters -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6">
        <form method="GET" class="flex items-center gap-3">
          <div class="relative flex-1">
            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search name, designation, or phone..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          </div>
          <?php if (!empty($search)): ?>
            <a href="staff.php" class="px-3 py-2 text-xs font-medium text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Staff Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3.5 px-4 font-semibold">Staff Member</th>
                <th class="py-3.5 px-3 font-semibold">Department & Role</th>
                <th class="py-3.5 px-3 font-semibold">Contact Details</th>
                <th class="py-3.5 px-3 font-semibold">Status</th>
                <th class="py-3.5 px-4 font-semibold text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (empty($staffMembers)): ?>
                <tr>
                  <td colspan="5" class="py-8 text-center text-slate-400">No staff members found.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($staffMembers as $s): ?>
                  <tr class="hover:bg-slate-50">
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($s['name']); ?></div>
                      <div class="text-[11px] text-slate-400">Code: <?php echo htmlspecialchars($s['staff_code']); ?></div>
                    </td>
                    <td class="py-3 px-3">
                      <div class="font-bold text-slate-800"><?php echo htmlspecialchars($s['designation']); ?></div>
                      <div class="text-[11px] text-slate-400"><?php echo htmlspecialchars($s['department']); ?></div>
                    </td>
                    <td class="py-3 px-3">
                      <div class="font-medium text-slate-800"><?php echo htmlspecialchars($s['phone'] ?? '+977 9800000000'); ?></div>
                      <div class="text-[11px] text-slate-400"><?php echo htmlspecialchars($s['email']); ?></div>
                    </td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">
                        <?php echo htmlspecialchars($s['status']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 text-right">
                      <div class="flex items-center justify-end gap-2">
                        <?php if (in_array($s['role'], ['Principal', 'Accountant', 'Staff']) && $s['id'] != (int)$_SESSION['staff_id']): ?>
                        <button type="button" 
                            onclick='openStaffPasswordModal(<?php echo json_encode([
                                "id" => (int)$s["id"],
                                "name" => $s["name"],
                                "role" => $s["role"],
                                "staff_code" => $s["staff_code"],
                                "email" => $s["email"],
                                "designation" => $s["designation"]
                            ]); ?>)' 
                            class="text-slate-400 hover:text-indigo-600 p-1 transition-colors" 
                            title="Manage Login & Password">
                          <i data-lucide="key-round" class="w-3.5 h-3.5"></i>
                        </button>
                        <?php endif; ?>
                        <form method="POST" onsubmit="return confirm('Remove this staff member?');" class="inline">
                          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                          <input type="hidden" name="action" value="delete_staff">
                          <input type="hidden" name="source_type" value="<?php echo htmlspecialchars($s['source_table'] ?? 'staff_members'); ?>">
                          <input type="hidden" name="staff_id" value="<?php echo $s['id']; ?>">
                          <input type="hidden" name="staff_code" value="<?php echo htmlspecialchars($s['staff_code']); ?>">
                          <button type="submit" class="text-slate-400 hover:text-rose-600 p-1">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<!-- Add Staff Modal -->
<div id="addStaffModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <h3 class="font-black text-slate-900 text-base">Add Non-Teaching Staff Member</h3>
      <button onclick="document.getElementById('addStaffModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="add_staff">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Full Name *</label>
        <input type="text" name="name" required placeholder="e.g. Bishnu Sharma" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Email *</label>
          <input type="email" name="email" required placeholder="accounts@kvss.edu.np" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Phone Number</label>
          <input type="text" name="phone" placeholder="+977 9851023941" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Department</label>
          <input type="text" name="department" value="Administration" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Designation</label>
          <input type="text" name="designation" value="Operations Officer" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Role</label>
          <select name="role" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
            <option value="Staff">Staff</option>
            <option value="Accountant">Accountant</option>
            <option value="Clerk">Clerk</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Monthly Salary (NPR)</label>
          <input type="number" name="salary" value="45000" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('addStaffModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Save Staff</button>
      </div>
    </form>
  </div>
</div>

<!-- Reset Staff Password Modal -->
<div id="staffPasswordModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">
          <i data-lucide="key-round" class="w-4 h-4"></i>
        </div>
        <div>
          <h3 class="font-bold text-slate-900 text-sm">Staff Credentials Management</h3>
          <p class="text-[11px] text-slate-500" id="stf-modal-subtitle">Subordinate Account</p>
        </div>
      </div>
      <button type="button" onclick="document.getElementById('staffPasswordModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="staff.php" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="reset_subordinate_password">
      <input type="hidden" name="staff_id" id="stf_modal_staff_id" value="">

      <!-- Staff Details Preview -->
      <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/80 space-y-1.5 text-xs">
        <div class="flex justify-between">
          <span class="text-slate-500">Full Name:</span>
          <span class="font-semibold text-slate-800" id="stf-modal-name">-</span>
        </div>
        <div class="flex justify-between">
          <span class="text-slate-500">Assigned Role:</span>
          <span class="font-bold text-indigo-700" id="stf-modal-role">-</span>
        </div>
        <div class="flex justify-between">
          <span class="text-slate-500">Staff Code (Login ID):</span>
          <span class="font-mono font-bold text-slate-800" id="stf-modal-code">-</span>
        </div>
        <div class="flex justify-between items-center">
          <span class="text-slate-500">Official Email:</span>
          <span class="font-mono text-slate-700 break-all" id="stf-modal-email">-</span>
        </div>
      </div>

      <!-- Password Options -->
      <div class="space-y-2">
        <label class="block text-xs font-bold text-slate-700">Password Action Mode</label>
        <div class="grid grid-cols-2 gap-2 text-xs">
          <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 has-checked:border-indigo-500 has-checked:bg-indigo-50/40">
            <input type="radio" name="mode" value="auto" checked onchange="toggleStaffPasswordMode(this.value)" class="text-indigo-600 focus:ring-0">
            <span class="font-semibold text-slate-800">Auto-Generate</span>
          </label>
          <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 has-checked:border-indigo-500 has-checked:bg-indigo-50/40">
            <input type="radio" name="mode" value="manual" onchange="toggleStaffPasswordMode(this.value)" class="text-indigo-600 focus:ring-0">
            <span class="font-semibold text-slate-800">Manual Entry</span>
          </label>
        </div>
      </div>

      <!-- Manual Password Inputs -->
      <div id="stf-manual-pass-inputs" class="space-y-3 hidden">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">New Password (min 8 chars) *</label>
          <input type="password" name="new_password" id="stf_new_password" placeholder="••••••••" minlength="8" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-500">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Confirm New Password *</label>
          <input type="password" name="confirm_password" id="stf_confirm_password" placeholder="••••••••" minlength="8" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-500">
        </div>
      </div>

      <div class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-[11px] text-amber-800 flex items-start gap-2">
        <i data-lucide="shield-alert" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
        <span>Resetting password invalidates current credentials. The user will be required to create their own new password upon first sign-in.</span>
      </div>

      <div class="flex items-center justify-end gap-2 pt-2">
        <button type="button" onclick="document.getElementById('staffPasswordModal').classList.add('hidden')" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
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
function openStaffPasswordModal(data) {
  if (!data) return;
  document.getElementById('stf_modal_staff_id').value = data.id;
  document.getElementById('stf-modal-name').innerText = data.name;
  document.getElementById('stf-modal-role').innerText = data.role + (data.designation ? ' (' + data.designation + ')' : '');
  document.getElementById('stf-modal-code').innerText = data.staff_code || '-';
  document.getElementById('stf-modal-email').innerText = data.email || '-';
  document.getElementById('stf-modal-subtitle').innerText = data.role + ' • ' + (data.staff_code || '');

  document.querySelector('#staffPasswordModal input[name="mode"][value="auto"]').checked = true;
  toggleStaffPasswordMode('auto');

  document.getElementById('staffPasswordModal').classList.remove('hidden');
  if (window.lucide) lucide.createIcons();
}

function toggleStaffPasswordMode(mode) {
  const manualBox = document.getElementById('stf-manual-pass-inputs');
  const passInp = document.getElementById('stf_new_password');
  const confInp = document.getElementById('stf_confirm_password');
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