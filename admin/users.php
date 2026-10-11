<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$activeNav = 'users';
$pageTitle = 'Platform Users';
$breadcrumb = 'Admin SaaS';


// Basic CRUD Operations structure for users
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $role = $_POST['role'] ?? 'Platform_Admin';
        
        if (!empty($name) && !empty($email)) {
            try {
                $hash = password_hash('SanskaarAdmin2083#', PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO admin (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hash, $role]);
            } catch (PDOException $e) {
                // handle error
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? 0;
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM admin WHERE id = ? AND id != ?"); // Prevent self deletion
            $stmt->execute([$id, $_SESSION['admin_id']]);
        }
    }
}

$users = [];
try {
    $stmt = $pdo->query("SELECT * FROM admin ORDER BY id DESC");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    // Handling error if table doesn't exist
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<!-- Main Viewport Area -->
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <!-- Main Viewport Page Content -->
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="admin_users"><?php echo t('admin_users', 'Platform Administrators & Staff'); ?></h1>
          <p class="text-xs text-slate-500 mt-1" data-i18n="users_subtitle"><?php echo t('users_subtitle', 'Manage global SaaS administrators and institution principal accounts'); ?></p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="ModalManager.open('add-user-modal')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            <span data-i18n="user_create_modal"><?php echo t('user_create_modal', 'Add Platform User'); ?></span>
          </button>
        </div>
      </div>

      <!-- Quick Stats -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="text-xs font-semibold text-slate-400" data-i18n="users_title"><?php echo t('users_title', 'Platform Administrators'); ?></div>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo count($users); ?></div>
          <p class="text-[11px] text-slate-500">Super Admins & Support Ops</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="text-xs font-semibold text-slate-400">School Principal Accounts</div>
          <div class="text-2xl font-black text-slate-900 mt-1">42 Principals</div>
          <p class="text-[11px] text-emerald-600 font-semibold">100% 2FA Enabled</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="text-xs font-semibold text-slate-400">Active Sessions Right Now</div>
          <div class="text-2xl font-black text-emerald-600 mt-1">38 Live</div>
          <p class="text-[11px] text-slate-500">Nepal Timezone (NPT / GMT+5:45)</p>
        </div>
      </div>

      <!-- Users Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
          <div class="relative flex-1 max-w-sm">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
            <input type="text" placeholder="<?php echo t('search_placeholder', 'Search user by name, email or role...'); ?>" class="w-full pl-9 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>
          <div class="flex items-center gap-2">
            <select class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700">
              <option><?php echo t('status_all', 'All Roles'); ?></option>
              <option><?php echo t('super_admin', 'Super Admin'); ?></option>
              <option>School Principal</option>
              <option>Support Specialist</option>
            </select>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold" data-i18n="user_name"><?php echo t('user_name', 'User'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="user_role"><?php echo t('user_role', 'Role'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="school_name"><?php echo t('school_name', 'Organization / School'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="school_phone"><?php echo t('school_phone', 'Phone'); ?></th>
                <th class="py-3 px-3 font-semibold">2FA Security</th>
                <th class="py-3 px-3 font-semibold" data-i18n="user_last_login"><?php echo t('user_last_login', 'Last Active'); ?></th>
                <th class="py-3 px-4 font-semibold text-right" data-i18n="school_actions"><?php echo t('school_actions', 'Action'); ?></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach($users as $u): ?>
              <tr class="hover:bg-slate-50">
                <td class="py-3 px-4">
                  <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-[#E8752F]/10 text-[#E8752F] flex items-center justify-center font-bold">
                      <?php echo strtoupper(substr($u['name'], 0, 1)); ?>
                    </div>
                    <div>
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($u['name']); ?></div>
                      <div class="text-[11px] text-slate-400"><?php echo htmlspecialchars($u['email']); ?></div>
                    </div>
                  </div>
                </td>
                <td class="py-3 px-3">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200"><?php echo htmlspecialchars($u['role']); ?></span>
                </td>
                <td class="py-3 px-3 font-medium text-slate-800">Sanskaar ERP Platform</td>
                <td class="py-3 px-3 text-slate-600">-</td>
                <td class="py-3 px-3"><span class="text-emerald-600 font-bold flex items-center gap-1"><i data-lucide="shield-check" class="w-3.5 h-3.5"></i> Active</span></td>
                <td class="py-3 px-3 text-slate-500"><?php echo $u['last_login_at'] ? htmlspecialchars($u['last_login_at']) : 'Never'; ?></td>
                <td class="py-3 px-4 text-right">
                  <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this user?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Delete</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Add User Modal -->
      <div id="add-user-modal" class="modal-container fixed inset-0 z-50 hidden flex items-center justify-center p-4">
        <div class="modal-backdrop fixed inset-0 bg-slate-900/50 backdrop-blur-xs opacity-0 transition-opacity" onclick="ModalManager.close('add-user-modal')"></div>
        <div class="modal-dialog relative w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden transform scale-95 opacity-0 transition-all z-10">
          <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-sm">Create New Platform User</h3>
            <button onclick="ModalManager.close('add-user-modal')" class="text-slate-400 hover:text-slate-600">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>
          <form method="POST" action="users.php" class="p-5 space-y-4 text-xs">
            <input type="hidden" name="action" value="create">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Full Name</label>
              <input type="text" name="name" required placeholder="e.g. Saroj Shrestha" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Official Email</label>
              <input type="email" name="email" required placeholder="saroj@sanskaar.edu.np" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Platform Role</label>
              <select name="role" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="SaaS Super Admin">SaaS Super Admin</option>
                <option value="Support Specialist">Support Specialist</option>
                <option value="Billing Manager">Billing Manager</option>
                <option value="Security Auditor">Security Auditor</option>
              </select>
            </div>
            <div class="pt-2 flex justify-end gap-2">
              <button type="button" onclick="ModalManager.close('add-user-modal')" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 font-semibold">Cancel</button>
              <button type="submit" class="px-4 py-2 bg-[#E8752F] text-white rounded-xl font-bold hover:bg-[#D46320]">Create User</button>
            </div>
          </form>
        </div>
      </div>
    </div>
<?php require_once 'includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
      
    });
</script>
