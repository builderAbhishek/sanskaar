<?php
// school/roles-permissions.php - Roles & Permissions RBAC Matrix
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'roles-permissions';
$pageTitle = 'Roles & Permissions RBAC Matrix';
$breadcrumb = 'Administration & System';

// Ensure school_role_permissions table exists
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS school_role_permissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            role_name VARCHAR(50) NOT NULL,
            module_key VARCHAR(80) NOT NULL,
            can_read TINYINT(1) NOT NULL DEFAULT 1,
            can_create TINYINT(1) NOT NULL DEFAULT 0,
            can_edit TINYINT(1) NOT NULL DEFAULT 0,
            can_delete TINYINT(1) NOT NULL DEFAULT 0,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_school_role_mod (school_id, role_name, module_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
} catch (Exception $e) {}

// POST: Save Permissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_permissions') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('roles-permissions.php');
    }

    $targetRole = trim($_POST['role_name'] ?? 'Teacher');
    $postedPerms = $_POST['perms'] ?? [];
    $moduleKeys = $_POST['module_keys'] ?? [];

    try {
        $upsert = $pdo->prepare("
            INSERT INTO school_role_permissions (school_id, role_name, module_key, can_read, can_create, can_edit, can_delete)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                can_read = VALUES(can_read),
                can_create = VALUES(can_create),
                can_edit = VALUES(can_edit),
                can_delete = VALUES(can_delete)
        ");
        foreach ($moduleKeys as $modKey) {
            $p = $postedPerms[$modKey] ?? [];
            $upsert->execute([
                $schoolId,
                $targetRole,
                $modKey,
                isset($p['read']) ? 1 : 0,
                isset($p['create']) ? 1 : 0,
                isset($p['edit']) ? 1 : 0,
                isset($p['delete']) ? 1 : 0,
            ]);
        }
        school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Updated access control permissions matrix for role: $targetRole", 'Security');
        school_flash('success', "RBAC access control permissions for '$targetRole' saved to database.");
    } catch (Exception $e) {
        school_flash('error', 'Failed to save permissions: ' . $e->getMessage());
    }
    school_redirect('roles-permissions.php?role=' . urlencode($targetRole));
}

$selectedRole = $_GET['role'] ?? 'Teacher';

// Query counts per role from V2 role tables with backward compatible fallback
$roleCounts = [
    'Principal' => 0,
    'Teacher' => 0,
    'Accountant' => 0,
    'Staff' => 0
];

try {
    $pCnt = $pdo->prepare("SELECT COUNT(id) FROM principals WHERE school_id = ?");
    $pCnt->execute([$schoolId]);
    $roleCounts['Principal'] = (int)$pCnt->fetchColumn();

    $tCnt = $pdo->prepare("SELECT COUNT(id) FROM teachers WHERE school_id = ?");
    $tCnt->execute([$schoolId]);
    $roleCounts['Teacher'] = (int)$tCnt->fetchColumn();

    $aCnt = $pdo->prepare("SELECT COUNT(id) FROM accountants WHERE school_id = ?");
    $aCnt->execute([$schoolId]);
    $roleCounts['Accountant'] = (int)$aCnt->fetchColumn();

    $sCnt = $pdo->prepare("SELECT COUNT(id) FROM staff WHERE school_id = ?");
    $sCnt->execute([$schoolId]);
    $roleCounts['Staff'] = (int)$sCnt->fetchColumn();
} catch (Exception $e) {
    // Fallback if V2 tables not accessible
}

// Fallback to staff_members if counts are 0
if ($roleCounts['Principal'] === 0 && $roleCounts['Teacher'] === 0 && $roleCounts['Accountant'] === 0) {
    try {
        $countStmt = $pdo->prepare("SELECT role, COUNT(id) as count FROM staff_members WHERE school_id = ? GROUP BY role");
        $countStmt->execute([$schoolId]);
        while ($row = $countStmt->fetch()) {
            $roleCounts[$row['role']] = (int)$row['count'];
        }
    } catch (Exception $e) {}
}

$modules = [
    ['name' => 'Students Directory & Admissions Desk', 'desc' => 'Manage student biodata, CDC symbols, and enrollments'],
    ['name' => 'Academic Curriculum, Subjects & Routine', 'desc' => 'Configure subjects, timetable, homework, and study resources'],
    ['name' => 'Attendance (Students & Faculty Roll Call)', 'desc' => 'Daily attendance, biometric terminal logs, and SMS triggers'],
    ['name' => 'Financial Invoices, Cashier POS & Receipts', 'desc' => 'Fee POS collection, tax receipts, and payment realization'],
    ['name' => 'Operating Expenditures & Staff Payroll', 'desc' => 'Expense vouchers, bank transfer ACH, EPF, and CIT'],
    ['name' => 'Examinations, CDC Marks Entry & Report Cards', 'desc' => '75/25 theory practical marks, grade sheets, and transcripts'],
    ['name' => 'Sparrow SMS Broadcast & Communication Hub', 'desc' => 'Send SMS to parents, publish notices and circulars'],
    ['name' => 'System Administration & Security Settings', 'desc' => 'Configure payment gateway credentials, backups, and roles']
];

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">

      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-bold text-slate-900" data-i18n="roles_permissions">Roles & Permissions</h1>
          <p class="text-xs text-slate-500 mt-1">Manage Role-Based Access Control (RBAC) across KVSS administration modules.</p>
        </div>
      </div>

      <!-- Role Selector Tabs -->
      <div class="bg-white p-2 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-2 overflow-x-auto mb-6">
        <a href="roles-permissions.php?role=Principal" class="px-4 py-2 rounded-xl text-xs font-semibold transition-all flex items-center gap-2 shrink-0 <?php echo $selectedRole === 'Principal' ? 'bg-[#E8752F] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'; ?>">
          <i data-lucide="shield" class="w-4 h-4"></i>
          <span>Principal / Admin</span>
          <span class="text-[10px] bg-white/20 px-2 py-0.5 rounded-full"><?php echo $roleCounts['Principal'] ?? 1; ?></span>
        </a>
        <a href="roles-permissions.php?role=Teacher" class="px-4 py-2 rounded-xl text-xs font-semibold transition-all flex items-center gap-2 shrink-0 <?php echo $selectedRole === 'Teacher' ? 'bg-[#E8752F] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'; ?>">
          <i data-lucide="graduation-cap" class="w-4 h-4"></i>
          <span>Faculty / Teacher</span>
          <span class="text-[10px] bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full"><?php echo $roleCounts['Teacher'] ?? 78; ?></span>
        </a>
        <a href="roles-permissions.php?role=Accountant" class="px-4 py-2 rounded-xl text-xs font-semibold transition-all flex items-center gap-2 shrink-0 <?php echo $selectedRole === 'Accountant' ? 'bg-[#E8752F] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'; ?>">
          <i data-lucide="wallet" class="w-4 h-4"></i>
          <span>Accountant</span>
          <span class="text-[10px] bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full"><?php echo $roleCounts['Accountant'] ?? 1; ?></span>
        </a>
        <a href="roles-permissions.php?role=Staff" class="px-4 py-2 rounded-xl text-xs font-semibold transition-all flex items-center gap-2 shrink-0 <?php echo $selectedRole === 'Staff' ? 'bg-[#E8752F] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'; ?>">
          <i data-lucide="users" class="w-4 h-4"></i>
          <span>Support Staff / Clerk</span>
          <span class="text-[10px] bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full"><?php echo $roleCounts['Staff'] ?? 18; ?></span>
        </a>
      </div>

      <!-- Role Overview Banner -->
      <div class="bg-gradient-to-r from-orange-50 to-amber-50 border border-orange-200/60 p-5 rounded-2xl flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div class="flex items-start gap-3">
          <div class="w-10 h-10 rounded-xl bg-[#E8752F]/10 flex items-center justify-center text-[#E8752F] shrink-0 mt-0.5">
            <i data-lucide="shield-check" class="w-5 h-5"></i>
          </div>
          <div>
            <h3 class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($selectedRole); ?> Permission Profile</h3>
            <p class="text-xs text-slate-600 mt-0.5">Customized security rules and access boundaries enforced on all protected endpoints.</p>
          </div>
        </div>
        <div class="text-xs font-semibold text-slate-500 bg-white/80 px-3 py-1.5 rounded-xl border border-orange-200/60">
          <span>Active Users in KVSS: <strong class="text-slate-900"><?php echo $roleCounts[$selectedRole] ?? 1; ?> Accounts</strong></span>
        </div>
      </div>

      <!-- Permissions Matrix Form -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <input type="hidden" name="action" value="save_permissions">
          <input type="hidden" name="role_name" value="<?php echo htmlspecialchars($selectedRole); ?>">

          <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-sm">Module Permissions Matrix</h3>
            <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#E8752F] hover:bg-[#d66521] text-white rounded-xl text-xs font-bold transition-all shadow-sm">
              <i data-lucide="save" class="w-4 h-4"></i>
              <span>Save Changes</span>
            </button>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider border-b border-slate-200/60">
                <tr>
                  <th class="px-6 py-3 font-semibold">Module Name</th>
                  <th class="px-6 py-3 text-center font-semibold">View / Read</th>
                  <th class="px-6 py-3 text-center font-semibold">Create / Add</th>
                  <th class="px-6 py-3 text-center font-semibold">Edit / Update</th>
                  <th class="px-6 py-3 text-center font-semibold">Delete / Purge</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php
                // Load saved permissions for this school + role
                $savedPerms = [];
                try {
                    $pStmt = $pdo->prepare("SELECT module_key, can_read, can_create, can_edit, can_delete FROM school_role_permissions WHERE school_id = ? AND role_name = ?");
                    $pStmt->execute([$schoolId, $selectedRole]);
                    foreach ($pStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                        $savedPerms[$row['module_key']] = $row;
                    }
                } catch (Exception $e) {}

                foreach ($modules as $idx => $m): 
                  $modKey = 'mod_' . $idx;
                  $isFinance = strpos($m['name'], 'Financial') !== false || strpos($m['name'], 'Payroll') !== false;
                  $isSystem = strpos($m['name'], 'System') !== false;
                  if (isset($savedPerms[$modKey])) {
                      $checkedRead = !empty($savedPerms[$modKey]['can_read']);
                      $checkedCreate = !empty($savedPerms[$modKey]['can_create']);
                      $checkedEdit = !empty($savedPerms[$modKey]['can_edit']);
                      $checkedDelete = !empty($savedPerms[$modKey]['can_delete']);
                  } else {
                      $checkedRead = true;
                      $checkedCreate = ($selectedRole === 'Principal' || ($selectedRole === 'Teacher' && !$isFinance && !$isSystem) || ($selectedRole === 'Accountant' && $isFinance));
                      $checkedEdit = $checkedCreate;
                      $checkedDelete = ($selectedRole === 'Principal');
                  }
                ?>
                  <tr class="hover:bg-slate-50/70">
                    <td class="px-6 py-3.5">
                      <input type="hidden" name="module_keys[]" value="<?php echo $modKey; ?>">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($m['name']); ?></div>
                      <div class="text-[11px] text-slate-400"><?php echo htmlspecialchars($m['desc']); ?></div>
                    </td>
                    <td class="px-6 py-3.5 text-center">
                      <input type="checkbox" name="perms[<?php echo $modKey; ?>][read]" value="1" <?php echo $checkedRead ? 'checked' : ''; ?> class="rounded text-[#E8752F] focus:ring-[#E8752F]">
                    </td>
                    <td class="px-6 py-3.5 text-center">
                      <input type="checkbox" name="perms[<?php echo $modKey; ?>][create]" value="1" <?php echo $checkedCreate ? 'checked' : ''; ?> class="rounded text-[#E8752F] focus:ring-[#E8752F]">
                    </td>
                    <td class="px-6 py-3.5 text-center">
                      <input type="checkbox" name="perms[<?php echo $modKey; ?>][edit]" value="1" <?php echo $checkedEdit ? 'checked' : ''; ?> class="rounded text-[#E8752F] focus:ring-[#E8752F]">
                    </td>
                    <td class="px-6 py-3.5 text-center">
                      <input type="checkbox" name="perms[<?php echo $modKey; ?>][delete]" value="1" <?php echo $checkedDelete ? 'checked' : ''; ?> class="rounded text-[#E8752F] focus:ring-[#E8752F]">
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </form>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>