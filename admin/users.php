<?php
// admin/users.php - Comprehensive Platform User Directory & Administrator Management
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/db.php';

admin_auth_check();

$activeNav = 'users';
$pageTitle = 'Platform Users';
$breadcrumb = 'Admin SaaS';

// Initialize CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// -----------------------------------------------------------------------------
// POST Request Handlers: Platform Admin Provisioning & Management
// -----------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $postedCsrf = $_POST['csrf_token'] ?? '';
    if (empty($postedCsrf) || !hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        admin_flash('error', 'Security validation failed (Invalid or missing CSRF token). Please try again.');
        admin_redirect('users.php');
    }

    $action = $_POST['action'] ?? '';
    
    // 1. CREATE PLATFORM ADMINISTRATOR
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = trim($_POST['role'] ?? 'Platform_Admin');
        
        if (!empty($name) && !empty($email)) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                admin_flash('error', 'Invalid email address format.');
                admin_redirect('users.php');
            }

            // Check if email already exists in admin
            $checkStmt = $pdo->prepare("SELECT id FROM admin WHERE LOWER(email) = LOWER(?) LIMIT 1");
            $checkStmt->execute([$email]);
            if ($checkStmt->fetch()) {
                admin_flash('error', 'An administrator account with this email already exists.');
                admin_redirect('users.php');
            }

            try {
                // Generate a secure unique initial password (DEF-003)
                $tempPassword = 'Adm!' . bin2hex(random_bytes(4)) . '#' . rand(100, 999);
                $hash = password_hash($tempPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO admin (name, email, password_hash, role, status, must_change_password, created_at) VALUES (?, ?, ?, ?, 'Active', 1, NOW())");
                $stmt->execute([$name, $email, $hash, $role]);

                // Store one-time credential flash for the Super Admin
                $_SESSION['created_admin_credential'] = [
                    'name' => $name,
                    'email' => $email,
                    'role' => $role,
                    'initial_password' => $tempPassword
                ];

                admin_log($pdo, (int)$_SESSION['admin_id'], null, "Created Platform Administrator '$name' ($email)", 'Users', 'Success');
                admin_flash('success', "Platform Administrator '$name' created successfully!");
            } catch (PDOException $e) {
                if ($e->getCode() == 23000 || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062)) {
                    admin_flash('error', "An administrator account with email '{$email}' already exists.");
                } else {
                    admin_flash('error', 'Database error creating user: ' . $e->getMessage());
                }
            }
        } else {
            admin_flash('error', 'Please provide both Full Name and Official Email.');
        }
        admin_redirect('users.php');
    } 
    // 2. DELETE PLATFORM ADMINISTRATOR (Super Admin can only delete other admin accounts)
    elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            if ($id === (int)$_SESSION['admin_id']) {
                admin_flash('error', 'Security rule: You cannot delete your own active administrator account.');
            } else {
                $checkStmt = $pdo->prepare("SELECT name, email FROM admin WHERE id = ?");
                $checkStmt->execute([$id]);
                $targetAdmin = $checkStmt->fetch(PDO::FETCH_ASSOC);

                if ($targetAdmin) {
                    $stmt = $pdo->prepare("DELETE FROM admin WHERE id = ?");
                    $stmt->execute([$id]);
                    admin_log($pdo, (int)$_SESSION['admin_id'], null, "Deleted Platform Administrator ID #$id ({$targetAdmin['email']})", 'Users', 'Success');
                    admin_flash('success', "Platform administrator account for '{$targetAdmin['name']}' was removed.");
                } else {
                    admin_flash('error', 'User account not found or cannot be removed from here.');
                }
            }
        }
        admin_redirect('users.php');
    }
}

// -----------------------------------------------------------------------------
// Real Metric Queries for Quick Stats (Genuine Database Records)
// -----------------------------------------------------------------------------
$platformAdminCount = 0;
$institutionalStaffCount = 0;
$enrolledStudentCount = 0;

try {
    $platformAdminCount = (int)$pdo->query("SELECT COUNT(*) FROM admin")->fetchColumn();
} catch (PDOException $e) {}

try {
    $institutionalStaffCount = (int)$pdo->query("SELECT 
        (SELECT COUNT(*) FROM managers) + 
        (SELECT COUNT(*) FROM principals) + 
        (SELECT COUNT(*) FROM teachers) + 
        (SELECT COUNT(*) FROM accountants) + 
        (SELECT COUNT(*) FROM staff)")->fetchColumn();
    if ($institutionalStaffCount === 0) {
        $institutionalStaffCount = (int)$pdo->query("SELECT COUNT(*) FROM staff_members")->fetchColumn();
    }
} catch (PDOException $e) {}

try {
    $enrolledStudentCount = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
} catch (PDOException $e) {}

// Fetch active schools for the organization filter dropdown
$schoolsList = [];
try {
    $schoolsList = $pdo->query("SELECT id, name, school_code FROM schools ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// -----------------------------------------------------------------------------
// Server-Side Search, Filtering & Pagination
// -----------------------------------------------------------------------------
$search = trim($_GET['search'] ?? '');
$roleFilter = trim($_GET['role'] ?? 'ALL');
$statusFilter = trim($_GET['status'] ?? 'ALL');
$schoolFilter = (int)($_GET['school_id'] ?? 0);

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Base unified directory subquery
$baseDirectorySql = "
    SELECT 
        'admin' AS source_table,
        a.id,
        a.name,
        COALESCE(a.login_id, a.email) AS login_identifier,
        a.role,
        'Sanskaar ERP Platform' AS organization,
        0 AS school_id,
        '' AS school_code,
        '' AS phone,
        COALESCE(a.status, 'ACTIVE') AS status,
        a.must_change_password,
        a.created_at,
        a.last_login_at
    FROM admin a

    UNION ALL

    SELECT 
        'managers' AS source_table,
        m.id,
        m.name,
        COALESCE(m.login_id, m.email) AS login_identifier,
        'School_Manager' AS role,
        COALESCE(s.name, 'Unassigned Institution') AS organization,
        m.school_id,
        COALESCE(s.school_code, '') AS school_code,
        COALESCE(m.phone, '') AS phone,
        COALESCE(m.status, 'ACTIVE') AS status,
        m.must_change_password,
        m.created_at,
        m.last_login_at
    FROM managers m
    LEFT JOIN schools s ON s.id = m.school_id

    UNION ALL

    SELECT 
        'principals' AS source_table,
        p.id,
        p.name,
        COALESCE(p.login_id, p.email) AS login_identifier,
        'Principal' AS role,
        COALESCE(s.name, 'Unassigned Institution') AS organization,
        p.school_id,
        COALESCE(s.school_code, '') AS school_code,
        COALESCE(p.phone, '') AS phone,
        COALESCE(p.status, 'ACTIVE') AS status,
        p.must_change_password,
        p.created_at,
        p.last_login_at
    FROM principals p
    LEFT JOIN schools s ON s.id = p.school_id

    UNION ALL

    SELECT 
        'teachers' AS source_table,
        t.id,
        t.name,
        COALESCE(t.login_id, t.email) AS login_identifier,
        'Teacher' AS role,
        COALESCE(s.name, 'Unassigned Institution') AS organization,
        t.school_id,
        COALESCE(s.school_code, '') AS school_code,
        COALESCE(t.phone, '') AS phone,
        COALESCE(t.status, 'ACTIVE') AS status,
        t.must_change_password,
        t.created_at,
        t.last_login_at
    FROM teachers t
    LEFT JOIN schools s ON s.id = t.school_id

    UNION ALL

    SELECT 
        'accountants' AS source_table,
        a.id,
        a.name,
        COALESCE(a.login_id, a.email) AS login_identifier,
        'Accountant' AS role,
        COALESCE(s.name, 'Unassigned Institution') AS organization,
        a.school_id,
        COALESCE(s.school_code, '') AS school_code,
        COALESCE(a.phone, '') AS phone,
        COALESCE(a.status, 'ACTIVE') AS status,
        a.must_change_password,
        a.created_at,
        a.last_login_at
    FROM accountants a
    LEFT JOIN schools s ON s.id = a.school_id

    UNION ALL

    SELECT 
        'staff' AS source_table,
        stf.id,
        stf.name,
        COALESCE(stf.email, stf.employee_code) AS login_identifier,
        COALESCE(stf.staff_type, 'Staff') AS role,
        COALESCE(s.name, 'Unassigned Institution') AS organization,
        stf.school_id,
        COALESCE(s.school_code, '') AS school_code,
        COALESCE(stf.phone, '') AS phone,
        COALESCE(stf.status, 'ACTIVE') AS status,
        0 AS must_change_password,
        stf.created_at,
        NULL AS last_login_at
    FROM staff stf
    LEFT JOIN schools s ON s.id = stf.school_id

    UNION ALL

    SELECT 
        'student' AS source_table,
        st.id,
        st.name,
        COALESCE(st.login_id, st.admission_no, st.student_code) AS login_identifier,
        'Student' AS role,
        COALESCE(s.name, 'Unassigned Institution') AS organization,
        st.school_id,
        COALESCE(s.school_code, '') AS school_code,
        COALESCE(st.parent_phone, '') AS phone,
        COALESCE(st.status, 'Active') AS status,
        st.must_change_password,
        st.created_at,
        st.last_login_at
    FROM students st
    LEFT JOIN schools s ON s.id = st.school_id
";

$whereClauses = [];
$params = [];

if ($search !== '') {
    $whereClauses[] = "(name LIKE ? OR login_identifier LIKE ? OR organization LIKE ? OR school_code LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($roleFilter !== 'ALL' && $roleFilter !== '') {
    if ($roleFilter === 'Platform_Admin') {
        $whereClauses[] = "(role = 'Platform_Admin' OR role = 'SaaS Super Admin' OR role = 'Super Admin')";
    } else {
        $whereClauses[] = "role = ?";
        $params[] = $roleFilter;
    }
}

if ($statusFilter !== 'ALL' && $statusFilter !== '') {
    if ($statusFilter === 'Pending') {
        $whereClauses[] = "must_change_password = 1";
    } else {
        $whereClauses[] = "status = ?";
        $params[] = $statusFilter;
    }
}

if ($schoolFilter > 0) {
    $whereClauses[] = "school_id = ?";
    $params[] = $schoolFilter;
}

$whereSql = !empty($whereClauses) ? ' WHERE ' . implode(' AND ', $whereClauses) : '';

// 1. Total matching records count
$totalRecords = 0;
try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM ($baseDirectorySql) AS dir $whereSql");
    $countStmt->execute($params);
    $totalRecords = (int)$countStmt->fetchColumn();
} catch (PDOException $e) {
    $totalRecords = 0;
}

$totalPages = max(1, (int)ceil($totalRecords / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

// 2. Fetch paginated records
$users = [];
try {
    $dataStmt = $pdo->prepare("
        SELECT * FROM ($baseDirectorySql) AS dir 
        $whereSql 
        ORDER BY created_at DESC, id DESC 
        LIMIT $perPage OFFSET $offset
    ");
    $dataStmt->execute($params);
    $users = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $users = [];
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<!-- Main Viewport Area -->
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>

  <!-- Flash Notification Banner -->
  <?php if (!empty($_SESSION['admin_flash'])): 
      $flash = $_SESSION['admin_flash'];
      unset($_SESSION['admin_flash']);
      $isSuccess = ($flash['type'] === 'success');
      $isWarning = ($flash['type'] === 'warning');
      $bgClass = $isSuccess ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : ($isWarning ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-rose-50 border-rose-200 text-rose-800');
      $iconName = $isSuccess ? 'check-circle' : ($isWarning ? 'alert-triangle' : 'alert-circle');
  ?>
  <div class="px-4 sm:px-6 lg:px-8 pt-4">
    <div class="p-3.5 rounded-xl border flex items-center justify-between <?php echo $bgClass; ?>">
      <div class="flex items-center gap-2.5 text-xs font-semibold">
        <i data-lucide="<?php echo $iconName; ?>" class="w-4 h-4 shrink-0"></i>
        <span><?php echo htmlspecialchars($flash['message']); ?></span>
      </div>
      <button onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
  </div>
  <?php endif; ?>

  <!-- One-Time Initial Credential Handover Notice (DEF-003) -->
  <?php if (!empty($_SESSION['created_admin_credential'])): 
      $cred = $_SESSION['created_admin_credential'];
      unset($_SESSION['created_admin_credential']);
  ?>
  <div class="px-4 sm:px-6 lg:px-8 pt-4">
    <div class="p-4 rounded-2xl border border-amber-200 bg-amber-50 text-slate-800 space-y-2 shadow-sm">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-2 text-xs font-bold text-amber-900 uppercase tracking-wider">
          <i data-lucide="key" class="w-4 h-4 text-amber-600"></i>
          <span>One-Time Initial Security Credentials (Copy Now)</span>
        </div>
        <button onclick="this.closest('.p-4').remove()" class="text-slate-400 hover:text-slate-600 text-xs">Dismiss</button>
      </div>
      <p class="text-xs text-amber-800">
        Administrator <strong><?php echo htmlspecialchars($cred['name']); ?></strong> (<?php echo htmlspecialchars($cred['email']); ?>) has been created with a secure temporary password. This temporary password will <strong>not be displayed again</strong>. The user will be required to change this password on their first login.
      </p>
      <div class="flex items-center gap-2 pt-1">
        <div class="px-3 py-1.5 bg-white border border-amber-300 rounded-xl font-mono text-xs font-bold text-slate-900 select-all">
          <?php echo htmlspecialchars($cred['initial_password']); ?>
        </div>
        <button onclick="navigator.clipboard.writeText('<?php echo addslashes($cred['initial_password']); ?>'); Toast.success('Copied', 'Temporary password copied to clipboard');" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold transition-colors">
          Copy Password
        </button>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Main Viewport Page Content -->
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="admin_users"><?php echo t('admin_users', 'Platform Users & Accounts Directory'); ?></h1>
          <p class="text-xs text-slate-500 mt-1">Real-time multi-tenant user registry across central administration, school staff, and student accounts.</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="ModalManager.open('add-user-modal')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            <span data-i18n="user_create_modal"><?php echo t('user_create_modal', 'Add Platform Admin'); ?></span>
          </button>
        </div>
      </div>

      <!-- Quick Stats (100% Genuine Database Counts) -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <div class="text-xs font-semibold text-slate-400">Platform Administrators</div>
            <span class="w-7 h-7 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center">
              <i data-lucide="shield" class="w-4 h-4"></i>
            </span>
          </div>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo number_format($platformAdminCount); ?></div>
          <p class="text-[11px] text-slate-500">Core SaaS Governance Accounts</p>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <div class="text-xs font-semibold text-slate-400">Institutional Faculty & Staff</div>
            <span class="w-7 h-7 rounded-lg bg-orange-50 text-[#E8752F] flex items-center justify-center">
              <i data-lucide="building" class="w-4 h-4"></i>
            </span>
          </div>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo number_format($institutionalStaffCount); ?></div>
          <p class="text-[11px] text-slate-500">Managers, Principals, Accountants & Teachers</p>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <div class="text-xs font-semibold text-slate-400">Enrolled Student Accounts</div>
            <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
              <i data-lucide="graduation-cap" class="w-4 h-4"></i>
            </span>
          </div>
          <div class="text-2xl font-black text-emerald-600 mt-1"><?php echo number_format($enrolledStudentCount); ?></div>
          <p class="text-[11px] text-slate-500">Student Portal Credentials Registered</p>
        </div>
      </div>

      <!-- Users Table Card with Search & Filters -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <!-- Search & Filter Controls (Server-Side) -->
        <form method="GET" action="users.php" class="p-4 border-b border-slate-100 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
          <div class="relative flex-1 max-w-sm">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
            <input 
              type="text" 
              name="search" 
              value="<?php echo htmlspecialchars($search); ?>" 
              placeholder="<?php echo t('search_placeholder', 'Search user by name, login ID, school...'); ?>" 
              class="w-full pl-9 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"
            >
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <!-- Role Filter -->
            <select name="role" onchange="this.form.submit()" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700">
              <option value="ALL" <?php echo $roleFilter === 'ALL' ? 'selected' : ''; ?>>All Roles</option>
              <option value="Platform_Admin" <?php echo ($roleFilter === 'Platform_Admin' || $roleFilter === 'SaaS Super Admin') ? 'selected' : ''; ?>>Platform Admin</option>
              <option value="School_Manager" <?php echo $roleFilter === 'School_Manager' ? 'selected' : ''; ?>>School Manager</option>
              <option value="Principal" <?php echo $roleFilter === 'Principal' ? 'selected' : ''; ?>>Principal</option>
              <option value="Accountant" <?php echo $roleFilter === 'Accountant' ? 'selected' : ''; ?>>Accountant</option>
              <option value="Teacher" <?php echo $roleFilter === 'Teacher' ? 'selected' : ''; ?>>Teacher</option>
              <option value="Student" <?php echo $roleFilter === 'Student' ? 'selected' : ''; ?>>Student</option>
            </select>

            <!-- Status Filter -->
            <select name="status" onchange="this.form.submit()" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700">
              <option value="ALL" <?php echo $statusFilter === 'ALL' ? 'selected' : ''; ?>>All Statuses</option>
              <option value="Active" <?php echo $statusFilter === 'Active' ? 'selected' : ''; ?>>Active</option>
              <option value="Inactive" <?php echo $statusFilter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
              <option value="Pending" <?php echo $statusFilter === 'Pending' ? 'selected' : ''; ?>>Pending First Login</option>
            </select>

            <!-- School Filter -->
            <?php if (!empty($schoolsList)): ?>
            <select name="school_id" onchange="this.form.submit()" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700 max-w-[200px] truncate">
              <option value="0" <?php echo $schoolFilter === 0 ? 'selected' : ''; ?>>All Organizations</option>
              <?php foreach ($schoolsList as $sch): ?>
                <option value="<?php echo (int)$sch['id']; ?>" <?php echo $schoolFilter === (int)$sch['id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($sch['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?php endif; ?>

            <button type="submit" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition-colors">
              Filter
            </button>

            <?php if ($search !== '' || $roleFilter !== 'ALL' || $statusFilter !== 'ALL' || $schoolFilter > 0): ?>
              <a href="users.php" class="px-2.5 py-1.5 text-rose-600 hover:bg-rose-50 rounded-xl text-xs font-semibold transition-colors flex items-center gap-1">
                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                <span>Reset</span>
              </a>
            <?php endif; ?>
          </div>
        </form>

        <!-- User Accounts Table -->
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold" data-i18n="user_name"><?php echo t('user_name', 'User Name & Login ID'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="user_role"><?php echo t('user_role', 'System Role'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="school_name"><?php echo t('school_name', 'Organization / Tenant'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="school_phone"><?php echo t('school_phone', 'Phone'); ?></th>
                <th class="py-3 px-3 font-semibold">First-Login Setup</th>
                <th class="py-3 px-3 font-semibold">Account Status</th>
                <th class="py-3 px-4 font-semibold text-right" data-i18n="school_actions"><?php echo t('school_actions', 'Action / Governance'); ?></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (empty($users)): ?>
                <tr>
                  <td colspan="7" class="py-12 px-4 text-center">
                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                      <i data-lucide="users-2" class="w-6 h-6"></i>
                    </div>
                    <div class="font-bold text-slate-700 text-sm">No User Accounts Found</div>
                    <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                      <?php if ($search !== '' || $roleFilter !== 'ALL' || $statusFilter !== 'ALL' || $schoolFilter > 0): ?>
                        No records match the current filter criteria. Try clearing filters or searching with a different keyword.
                      <?php else: ?>
                        There are currently no matching accounts registered in the database.
                      <?php endif; ?>
                    </p>
                    <?php if ($search !== '' || $roleFilter !== 'ALL' || $statusFilter !== 'ALL' || $schoolFilter > 0): ?>
                      <div class="mt-4">
                        <a href="users.php" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-[#E8752F] text-white font-bold rounded-xl text-xs hover:bg-[#D46320] transition-colors">
                          <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                          <span>Clear Search & Filters</span>
                        </a>
                      </div>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($users as $u): 
                    $isSelf = ($u['source_table'] === 'admin' && (int)$u['id'] === (int)$_SESSION['admin_id']);
                    
                    // Role Badge Color Mapping
                    $roleLabel = str_replace('_', ' ', $u['role']);
                    $roleBadgeClass = 'bg-slate-100 text-slate-700 border-slate-200';
                    if (str_contains($u['role'], 'Admin')) {
                        $roleBadgeClass = 'bg-purple-50 text-purple-700 border-purple-200';
                    } elseif ($u['role'] === 'School_Manager') {
                        $roleBadgeClass = 'bg-orange-50 text-[#E8752F] border-orange-200 font-bold';
                    } elseif ($u['role'] === 'Principal') {
                        $roleBadgeClass = 'bg-indigo-50 text-indigo-700 border-indigo-200';
                    } elseif ($u['role'] === 'Accountant') {
                        $roleBadgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    } elseif ($u['role'] === 'Teacher') {
                        $roleBadgeClass = 'bg-sky-50 text-sky-700 border-sky-200';
                    } elseif ($u['role'] === 'Student') {
                        $roleBadgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                    }

                    // Status Badge Color Mapping
                    $statusBadgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    if ($u['status'] === 'Inactive' || $u['status'] === 'Suspended') {
                        $statusBadgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                    } elseif ($u['status'] === 'On_Leave') {
                        $statusBadgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                    }
                ?>
                <tr class="hover:bg-slate-50 transition-colors">
                  <!-- User Name & Login ID -->
                  <td class="py-3 px-4">
                    <div class="flex items-center gap-2.5">
                      <div class="w-8 h-8 rounded-full bg-[#E8752F]/10 text-[#E8752F] flex items-center justify-center font-black text-xs shrink-0">
                        <?php echo mb_strtoupper(mb_substr($u['name'] ?: 'U', 0, 1, 'UTF-8'), 'UTF-8'); ?>
                      </div>
                      <div class="min-w-0">
                        <div class="font-bold text-slate-900 truncate flex items-center gap-1.5">
                          <span><?php echo htmlspecialchars($u['name']); ?></span>
                          <?php if ($isSelf): ?>
                            <span class="px-1.5 py-0.2 bg-slate-200 text-slate-700 rounded text-[9px] font-bold">You</span>
                          <?php endif; ?>
                        </div>
                        <div class="text-[11px] text-slate-400 font-mono truncate"><?php echo htmlspecialchars($u['login_identifier']); ?></div>
                      </div>
                    </div>
                  </td>

                  <!-- Role Badge -->
                  <td class="py-3 px-3">
                    <span class="px-2 py-0.5 rounded-full text-[10px] border <?php echo $roleBadgeClass; ?>">
                      <?php echo htmlspecialchars($roleLabel); ?>
                    </span>
                  </td>

                  <!-- Organization / School -->
                  <td class="py-3 px-3">
                    <?php if ($u['source_table'] === 'admin'): ?>
                      <span class="font-semibold text-slate-800 flex items-center gap-1.5">
                        <i data-lucide="globe" class="w-3.5 h-3.5 text-slate-400"></i>
                        <span>Sanskaar Core Platform</span>
                      </span>
                    <?php else: ?>
                      <div>
                        <a href="school-details.php?id=<?php echo (int)$u['school_id']; ?>" class="font-semibold text-[#E8752F] hover:underline flex items-center gap-1.5">
                          <i data-lucide="building" class="w-3.5 h-3.5 shrink-0"></i>
                          <span class="truncate"><?php echo htmlspecialchars($u['organization']); ?></span>
                        </a>
                        <?php if (!empty($u['school_code'])): ?>
                          <span class="text-[10px] text-slate-400 font-mono">Code: <?php echo htmlspecialchars($u['school_code']); ?></span>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                  </td>

                  <!-- Phone -->
                  <td class="py-3 px-3 text-slate-600 font-mono text-[11px]">
                    <?php echo !empty($u['phone']) ? htmlspecialchars($u['phone']) : '—'; ?>
                  </td>

                  <!-- First-Login Setup -->
                  <td class="py-3 px-3">
                    <?php if (!empty($u['must_change_password'])): ?>
                      <span class="text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full font-bold flex items-center gap-1 text-[10px] w-fit">
                        <i data-lucide="clock" class="w-3 h-3"></i>
                        <span>Pending Setup</span>
                      </span>
                    <?php else: ?>
                      <span class="text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full font-bold flex items-center gap-1 text-[10px] w-fit">
                        <i data-lucide="shield-check" class="w-3 h-3"></i>
                        <span>Configured</span>
                      </span>
                    <?php endif; ?>
                  </td>

                  <!-- Status -->
                  <td class="py-3 px-3">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border <?php echo $statusBadgeClass; ?>">
                      <?php echo htmlspecialchars($u['status']); ?>
                    </span>
                  </td>

                  <!-- Action / Governance (RBAC Enforced) -->
                  <td class="py-3 px-4 text-right">
                    <?php if ($u['source_table'] === 'admin'): ?>
                      <?php if ($isSelf): ?>
                        <span class="text-[11px] text-slate-400 font-semibold italic">Current Session</span>
                      <?php else: ?>
                        <form method="POST" action="users.php" class="inline m-0" onsubmit="return confirm('Are you sure you want to permanently delete platform administrator <?php echo htmlspecialchars(addslashes($u['name'])); ?>?');">
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                          <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                          <button type="submit" class="text-xs font-bold text-rose-600 hover:text-rose-800 hover:underline">
                            Delete Admin
                          </button>
                        </form>
                      <?php endif; ?>
                    <?php elseif ($u['role'] === 'School_Manager'): ?>
                      <a href="schools.php?search=<?php echo urlencode($u['school_code'] ?: $u['name']); ?>" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 hover:underline inline-flex items-center gap-1">
                        <i data-lucide="key-round" class="w-3 h-3"></i>
                        <span>Manage Login</span>
                      </a>
                    <?php else: ?>
                      <span class="text-[11px] text-slate-400 font-medium" title="Managed by School Principal & School Manager via institutional portal">
                        School Managed
                      </span>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Server-Side Pagination Footer -->
        <div class="p-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
          <div>
            Showing <span class="font-bold text-slate-900"><?php echo $totalRecords > 0 ? ($offset + 1) : 0; ?></span> 
            to <span class="font-bold text-slate-900"><?php echo min($totalRecords, $offset + count($users)); ?></span> 
            of <span class="font-bold text-slate-900"><?php echo $totalRecords; ?></span> registered accounts
          </div>

          <?php if ($totalPages > 1): 
              $queryString = http_build_query([
                  'search'    => $search,
                  'role'      => $roleFilter,
                  'status'    => $statusFilter,
                  'school_id' => $schoolFilter
              ]);
          ?>
          <div class="flex items-center gap-1.5">
            <?php if ($page > 1): ?>
              <a href="users.php?page=<?php echo ($page - 1); ?>&<?php echo $queryString; ?>" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 font-semibold text-slate-700 transition-colors">
                Previous
              </a>
            <?php else: ?>
              <span class="px-2.5 py-1.5 rounded-lg border border-slate-100 bg-slate-50 text-slate-300 font-semibold cursor-not-allowed">
                Previous
              </span>
            <?php endif; ?>

            <span class="px-3 py-1.5 font-bold text-slate-900 bg-slate-100 rounded-lg">
              Page <?php echo $page; ?> of <?php echo $totalPages; ?>
            </span>

            <?php if ($page < $totalPages): ?>
              <a href="users.php?page=<?php echo ($page + 1); ?>&<?php echo $queryString; ?>" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 font-semibold text-slate-700 transition-colors">
                Next
              </a>
            <?php else: ?>
              <span class="px-2.5 py-1.5 rounded-lg border border-slate-100 bg-slate-50 text-slate-300 font-semibold cursor-not-allowed">
                Next
              </span>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Add Platform Admin Modal (DEF-002, DEF-003 Compliant) -->
      <div id="add-user-modal" class="modal-container fixed inset-0 z-50 hidden flex items-center justify-center p-4">
        <div class="modal-backdrop fixed inset-0 bg-slate-900/50 backdrop-blur-xs opacity-0 transition-opacity" onclick="ModalManager.close('add-user-modal')"></div>
        <div class="modal-dialog relative w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden transform scale-95 opacity-0 transition-all z-10">
          <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-sm">Provision Platform Administrator</h3>
            <button onclick="ModalManager.close('add-user-modal')" class="text-slate-400 hover:text-slate-600">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>
          <form method="POST" action="users.php" class="p-5 space-y-4 text-xs">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Full Name *</label>
              <input type="text" name="name" required placeholder="e.g. Ramesh Karki" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Official Administrator Email *</label>
              <input type="email" name="email" required placeholder="ramesh@sanskaar.io" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Platform Administrative Role *</label>
              <select name="role" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="Platform_Admin">Platform Administrator (Full Access)</option>
                <option value="Support_Specialist">Support Specialist (Ticketing & Auditing)</option>
                <option value="Billing_Manager">Billing Manager (Finance & Invoices)</option>
                <option value="Security_Auditor">Security Auditor (Read-Only Activity Logs)</option>
              </select>
            </div>
            <div class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-[11px] text-amber-800 flex items-start gap-2">
              <i data-lucide="shield-alert" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
              <span>A secure, random initial password will be generated automatically and displayed once for credential handover. The administrator will be required to change their password at first login.</span>
            </div>
            <div class="pt-2 flex justify-end gap-2">
              <button type="button" onclick="ModalManager.close('add-user-modal')" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 font-semibold hover:bg-slate-50 transition-colors">
                Cancel
              </button>
              <button type="submit" class="px-4 py-2 bg-[#E8752F] text-white rounded-xl font-bold hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-1.5">
                <i data-lucide="shield-plus" class="w-3.5 h-3.5"></i>
                <span>Provision Administrator</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
<?php require_once 'includes/footer.php'; ?>
