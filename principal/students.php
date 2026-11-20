<?php
// principal/students.php - Principal Student Directory & Academic Overview
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'students';
$pageTitle = 'Student Directory';
$breadcrumb = 'Academics';

// POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security validation failed (Invalid CSRF).');
        principal_redirect('students.php');
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE students SET status = 'Inactive' WHERE id = ? AND school_id = ?");
            $stmt->execute([$id, $schoolId]);
            principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Deactivated student ID #$id", 'Students');
            principal_flash('success', 'Student record moved to archive.');
        }
        principal_redirect('students.php');
    }
}

// Search & Filter Parameters
$search = trim($_GET['search'] ?? '');
$classFilter = trim($_GET['class'] ?? 'ALL');
$secFilter = trim($_GET['section'] ?? 'ALL');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

$where = ["school_id = ?", "status = 'Active'"];
$params = [$schoolId];

if ($search !== '') {
    $where[] = "(name LIKE ? OR student_code LIKE ? OR roll_no LIKE ? OR neb_symbol_no LIKE ? OR parent_phone LIKE ?)";
    $term = "%$search%";
    $params[] = $term; $params[] = $term; $params[] = $term; $params[] = $term; $params[] = $term;
}

if ($classFilter !== 'ALL' && $classFilter !== '') {
    $where[] = "class_name LIKE ?";
    $params[] = "%$classFilter%";
}

if ($secFilter !== 'ALL' && $secFilter !== '') {
    $where[] = "section_name = ?";
    $params[] = $secFilter;
}

$whereSql = implode(' AND ', $where);

// Total Records Count
$totalCount = 0;
try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE $whereSql");
    $countStmt->execute($params);
    $totalCount = (int)$countStmt->fetchColumn();
} catch (\Exception $e) {}

$totalPages = max(1, ceil($totalCount / $perPage));

// Fetch Student List
$students = [];
try {
    $sql = "SELECT * FROM students WHERE $whereSql ORDER BY (roll_no + 0) ASC, roll_no ASC, id ASC LIMIT $perPage OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $students = $stmt->fetchAll();
} catch (\Exception $e) {}

// Distinct Class List (MySQL 8 compliant)
$classList = [];
try {
    $clsStmt = $pdo->prepare("SELECT DISTINCT name, numeric_order FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
    $clsStmt->execute([$schoolId]);
    $classList = $clsStmt->fetchAll();
} catch (\Exception $e) {}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full space-y-6">

      <!-- One-Time Initial Student Credential Handover -->
      <?php if (!empty($_SESSION['new_student_credentials'])): 
          $stCred = $_SESSION['new_student_credentials'];
          unset($_SESSION['new_student_credentials']);
      ?>
      <div class="p-4 rounded-2xl border-2 border-amber-300 bg-amber-50 text-slate-800 space-y-2 shadow-sm">
        <div class="flex items-center justify-between border-b border-amber-200 pb-2">
          <div class="flex items-center gap-2 text-xs font-bold text-amber-900 uppercase tracking-wider">
            <i data-lucide="key" class="w-4 h-4 text-amber-600"></i>
            <span>One-Time Initial Student Portal Credentials (Copy Now)</span>
          </div>
          <button onclick="this.closest('.border-2').remove()" class="text-slate-400 hover:text-slate-600 text-xs">Dismiss</button>
        </div>
        <p class="text-xs text-amber-800">
          Student <strong><?php echo htmlspecialchars($stCred['name']); ?></strong> (Student Code: <code><?php echo htmlspecialchars($stCred['student_code']); ?></code>, Admission No: <code><?php echo htmlspecialchars($stCred['admission_no']); ?></code>) has been admitted. Please securely provide these initial login credentials to the student or their guardian. They will be required to change their temporary password upon first sign-in.
        </p>
        <div class="flex flex-wrap items-center gap-3 pt-1">
          <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-amber-300">
            <span class="text-slate-400">School Code:</span> <strong>KVSS-27014</strong>
          </div>
          <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-amber-300">
            <span class="text-slate-400">Login ID / Code:</span> <strong><?php echo htmlspecialchars($stCred['student_code']); ?></strong> (or <code><?php echo htmlspecialchars($stCred['admission_no']); ?></code>)
          </div>
          <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-amber-300">
            <span class="text-slate-400">Temporary Password:</span> <strong class="font-mono text-slate-900 font-bold select-all"><?php echo htmlspecialchars($stCred['initial_password']); ?></strong>
          </div>
          <button onclick="navigator.clipboard.writeText('Student: <?php echo addslashes($stCred['name']); ?>\nSchool Code: KVSS-27014\nStudent ID: <?php echo addslashes($stCred['student_code']); ?>\nAdmission No: <?php echo addslashes($stCred['admission_no']); ?>\nTemporary Password: <?php echo addslashes($stCred['initial_password']); ?>\nPortal: http://' + window.location.host + '/student/login.php'); if(window.Toast) Toast.success('Copied', 'Student credentials copied to clipboard'); else alert('Copied to clipboard');" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold transition-colors">
            Copy Credentials
          </button>
        </div>
      </div>
      <?php endif; ?>

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Student Directory & Academic Enrollment</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • <?php echo number_format($totalCount); ?> Active Candidates</p>
        </div>
        <div class="flex items-center gap-2">
          <a href="admissions.php" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl text-xs transition-all shadow-sm flex items-center gap-2">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            <span>New Student Admission</span>
          </a>
        </div>
      </div>

      <!-- Filters & Search Bar -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
        <form method="GET" action="students.php" class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
          <div class="sm:col-span-2 relative">
            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-2.5 text-slate-400"></i>
            <input 
              type="text" 
              name="search" 
              value="<?php echo htmlspecialchars($search); ?>" 
              placeholder="Search by student name, roll number, symbol number, or parent mobile..."
              class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"
            >
          </div>

          <div>
            <select name="class" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <option value="ALL">All Classes & Wings</option>
              <?php foreach ($classList as $c): ?>
                <option value="<?php echo htmlspecialchars($c['name']); ?>" <?php if ($classFilter === $c['name']) echo 'selected'; ?>>
                  <?php echo htmlspecialchars($c['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="flex items-center gap-2">
            <button type="submit" class="flex-1 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl transition-all">
              Filter List
            </button>
            <?php if ($search !== '' || $classFilter !== 'ALL'): ?>
              <a href="students.php" class="p-2 rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200" title="Reset Filters">
                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
              </a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <!-- Student Records Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-200">
              <tr>
                <th class="py-3 px-4">Roll</th>
                <th class="py-3 px-4">Student Particulars</th>
                <th class="py-3 px-4">Class & Wing</th>
                <th class="py-3 px-4">NEB Symbol No</th>
                <th class="py-3 px-4">Parent / Guardian Contact</th>
                <th class="py-3 px-4">Status</th>
                <th class="py-3 px-4 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($students)): ?>
                <?php foreach ($students as $s): ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-mono font-bold text-slate-700">#<?php echo htmlspecialchars($s['roll_no']); ?></td>
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($s['name']); ?></div>
                      <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($s['student_code']); ?></div>
                    </td>
                    <td class="py-3 px-4">
                      <span class="px-2.5 py-0.5 rounded-full font-bold text-[10px] bg-orange-50 text-[#E8752F] border border-orange-200">
                        <?php echo htmlspecialchars($s['class_name'] . ' (' . $s['section_name'] . ')'); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 font-mono text-slate-600"><?php echo htmlspecialchars($s['neb_symbol_no'] ?? 'N/A'); ?></td>
                    <td class="py-3 px-4">
                      <div class="font-medium text-slate-800"><?php echo htmlspecialchars($s['parent_name'] ?? 'Guardian'); ?></div>
                      <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($s['parent_phone'] ?? '+977 98XXXXXXXX'); ?></div>
                    </td>
                    <td class="py-3 px-4">
                      <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <?php echo htmlspecialchars($s['status']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 text-right space-x-2">
                      <a href="report-card.php?student_id=<?php echo $s['id']; ?>" class="text-[#E8752F] hover:underline font-semibold" title="NEB Report Card">
                        Report Card
                      </a>
                      <form method="POST" action="students.php" onsubmit="return confirm('Archive student record?');" class="inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                        <button type="submit" class="text-rose-500 hover:text-rose-700 font-semibold" title="Deactivate">
                          Archive
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7" class="py-8 text-center text-slate-400">
                    No active student records found matching specified criteria.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
          <div class="p-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
            <div>Page <?php echo $page; ?> of <?php echo $totalPages; ?></div>
            <div class="flex gap-1">
              <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>&class=<?php echo urlencode($classFilter); ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1 rounded bg-slate-100 hover:bg-slate-200">Prev</a>
              <?php endif; ?>
              <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?>&class=<?php echo urlencode($classFilter); ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1 rounded bg-slate-100 hover:bg-slate-200">Next</a>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
