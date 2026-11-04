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
    $code = 'STF-' . rand(100, 999);
    $defaultPass = password_hash('SanskaarKVSS2083', PASSWORD_DEFAULT);

    if (!empty($name) && !empty($email)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO staff_members (school_id, staff_code, name, email, password_hash, phone, role, designation, department, salary, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')
            ");
            $stmt->execute([$schoolId, $code, $name, $email, $defaultPass, $phone, $role, $designation, $department, $salary]);
            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Added support staff: $name ($designation)", 'People');
            school_flash('success', "Staff member '$name' registered successfully.");
        } catch (\Exception $e) {
            school_flash('error', 'Error adding staff: ' . $e->getMessage());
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
    if ($stfId) {
        $stmt = $pdo->prepare("DELETE FROM staff_members WHERE id = ? AND school_id = ?");
        $stmt->execute([$stfId, $schoolId]);
        school_flash('success', 'Staff member removed.');
    }
    school_redirect('staff.php');
}

// Filter & search
$search = trim($_GET['search'] ?? '');
$deptFilter = trim($_GET['department'] ?? '');

$sql = "SELECT * FROM staff_members WHERE school_id = ? AND role NOT IN ('Teacher')";
$params = [$schoolId];

if (!empty($deptFilter)) {
    $sql .= " AND department = ?";
    $params[] = $deptFilter;
}
if (!empty($search)) {
    $sql .= " AND (name LIKE ? OR designation LIKE ? OR phone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$staffMembers = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">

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
                        <form method="POST" onsubmit="return confirm('Remove this staff member?');" class="inline">
                          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                          <input type="hidden" name="action" value="delete_staff">
                          <input type="hidden" name="staff_id" value="<?php echo $s['id']; ?>">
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

<?php require_once 'includes/footer.php'; ?>