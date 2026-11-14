<?php
// school/students.php - Student Directory with Full Database Integration
session_start();
require_once 'includes/db.php';
school_auth_check();

$schoolId = get_school_id();
$activeNav = 'students';
$pageTitle = 'Student Directory';
$breadcrumb = 'Academics';

// POST Actions (Delete student, update status)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        school_flash('error', 'Security validation failed (Invalid CSRF).');
        school_redirect('students.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE students SET status = 'Inactive' WHERE id = ? AND school_id = ?");
            $stmt->execute([$id, $schoolId]);
            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Deactivated student ID #$id", 'Students');
            school_flash('success', 'Student marked inactive.');
        }
        school_redirect('students.php');
    }
}

// Search & Filter Parameters
$search = trim($_GET['search'] ?? '');
$classFilter = trim($_GET['class'] ?? 'ALL');
$secFilter = trim($_GET['section'] ?? 'ALL');
$genderFilter = trim($_GET['gender'] ?? 'ALL');
$feeFilter = trim($_GET['fee_status'] ?? 'ALL');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

// Build Query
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

if ($genderFilter !== 'ALL' && $genderFilter !== '') {
    $where[] = "gender = ?";
    $params[] = $genderFilter;
}

if ($feeFilter !== 'ALL' && $feeFilter !== '') {
    $where[] = "fee_status = ?";
    $params[] = $feeFilter;
}

$whereSql = implode(' AND ', $where);

// Total Count
$countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM students WHERE $whereSql");
$countStmt->execute($params);
$totalRecords = (int)($countStmt->fetch()['total'] ?? 0);
$totalPages = ceil($totalRecords / $perPage);

// Fetch Students
$paramsWithLimit = $params;
$paramsWithLimit[] = $perPage;
$paramsWithLimit[] = $offset;

$listStmt = $pdo->prepare("SELECT * FROM students WHERE $whereSql ORDER BY id ASC LIMIT ? OFFSET ?");
foreach ($params as $k => $val) {
    $listStmt->bindValue($k + 1, $val);
}
$listStmt->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
$listStmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
$listStmt->execute();
$students = $listStmt->fetchAll();

// Classes list for dropdown
$classesStmt = $pdo->prepare("SELECT DISTINCT name, numeric_order FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$classesStmt->execute([$schoolId]);
$availableClasses = $classesStmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">
      
      <!-- One-Time Initial Student Credential Handover (DEF-003) -->
      <?php if (!empty($_SESSION['new_student_credentials'])): 
          $stCred = $_SESSION['new_student_credentials'];
          unset($_SESSION['new_student_credentials']);
      ?>
      <div class="mb-6 p-4 rounded-2xl border-2 border-amber-300 bg-amber-50 text-slate-800 space-y-2 shadow-sm">
        <div class="flex items-center justify-between border-b border-amber-200 pb-2">
          <div class="flex items-center gap-2 text-xs font-bold text-amber-900 uppercase tracking-wider">
            <i data-lucide="key" class="w-4 h-4 text-amber-600"></i>
            <span>One-Time Initial Student Portal Credentials (Copy Now)</span>
          </div>
          <button onclick="this.closest('.mb-6').remove()" class="text-slate-400 hover:text-slate-600 text-xs">Dismiss</button>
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
          <button onclick="navigator.clipboard.writeText('Student: <?php echo addslashes($stCred['name']); ?>\nSchool Code: KVSS-27014\nStudent ID: <?php echo addslashes($stCred['student_code']); ?>\nAdmission No: <?php echo addslashes($stCred['admission_no']); ?>\nTemporary Password: <?php echo addslashes($stCred['initial_password']); ?>\nPortal: http://' + window.location.host + '/student/login.php'); Toast.success('Copied', 'Student credentials copied to clipboard');" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold transition-colors">
            Copy Credentials
          </button>
        </div>
      </div>
      <?php endif; ?>

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Student Directory</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • <?php echo number_format($totalRecords); ?> Enrolled Students (NEB Affiliation)</p>
        </div>
        <div class="flex items-center gap-2">
          <a href="admissions.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            <span>New Admission</span>
          </a>
          <button onclick="Toast.success('Exporting', 'Student database exported in Excel format (.xlsx)')" class="px-3 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="download" class="w-4 h-4 text-slate-400"></i>
            <span>Export (.xlsx)</span>
          </button>
        </div>
      </div>

      <!-- Filters & Search Bar Form -->
      <form method="GET" action="students.php" class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <div class="flex-1 relative">
          <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
          <input 
            type="text" 
            name="search"
            value="<?php echo htmlspecialchars($search); ?>"
            placeholder="Search by student name, roll number, or NEB symbol number..."
            class="w-full pl-10 pr-4 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F] text-slate-900"
          >
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <select name="class" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 text-slate-700 font-medium focus:outline-none">
            <option value="ALL">All Classes</option>
            <?php foreach ($availableClasses as $c): ?>
              <option value="<?php echo htmlspecialchars($c['name']); ?>" <?php echo ($classFilter === $c['name']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($c['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>

          <select name="section" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 text-slate-700 font-medium focus:outline-none">
            <option value="ALL" <?php echo ($secFilter === 'ALL') ? 'selected' : ''; ?>>All Sections</option>
            <option value="A" <?php echo ($secFilter === 'A') ? 'selected' : ''; ?>>Section A</option>
            <option value="B" <?php echo ($secFilter === 'B') ? 'selected' : ''; ?>>Section B</option>
            <option value="C" <?php echo ($secFilter === 'C') ? 'selected' : ''; ?>>Section C</option>
          </select>

          <select name="gender" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 text-slate-700 font-medium focus:outline-none">
            <option value="ALL" <?php echo ($genderFilter === 'ALL') ? 'selected' : ''; ?>>All Genders</option>
            <option value="Male" <?php echo ($genderFilter === 'Male') ? 'selected' : ''; ?>>Boys (छात्र)</option>
            <option value="Female" <?php echo ($genderFilter === 'Female') ? 'selected' : ''; ?>>Girls (छात्रा)</option>
          </select>

          <select name="fee_status" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 text-slate-700 font-medium focus:outline-none">
            <option value="ALL" <?php echo ($feeFilter === 'ALL') ? 'selected' : ''; ?>>Fee Status: All</option>
            <option value="Paid" <?php echo ($feeFilter === 'Paid') ? 'selected' : ''; ?>>Cleared (Paid)</option>
            <option value="Partial" <?php echo ($feeFilter === 'Partial') ? 'selected' : ''; ?>>Partial Dues</option>
            <option value="Overdue" <?php echo ($feeFilter === 'Overdue') ? 'selected' : ''; ?>>Overdue</option>
          </select>

          <button type="submit" class="px-3 py-2 bg-slate-900 text-white rounded-xl text-xs font-bold hover:bg-slate-800">
            Filter
          </button>
          <?php if ($search !== '' || $classFilter !== 'ALL' || $secFilter !== 'ALL' || $genderFilter !== 'ALL' || $feeFilter !== 'ALL'): ?>
            <a href="students.php" class="px-2.5 py-2 text-xs text-rose-600 hover:underline">Reset</a>
          <?php endif; ?>
        </div>
      </form>

      <!-- Students Table Card -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between text-xs text-slate-500 font-medium">
          <span>Showing <?php echo count($students); ?> of <?php echo number_format($totalRecords); ?> students</span>
          <span>Academic Session: 2083-84 BS</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs border-collapse">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                <th class="py-3 px-4">Student Name & Roll</th>
                <th class="py-3 px-3">NEB Symbol No</th>
                <th class="py-3 px-3">Class & Wing</th>
                <th class="py-3 px-3">Guardian & Phone</th>
                <th class="py-3 px-3">Attendance</th>
                <th class="py-3 px-3">Fee Status</th>
                <th class="py-3 px-4 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($students)): ?>
                <?php foreach ($students as $s): 
                  $isPaid = ($s['fee_status'] === 'Paid');
                  $isPartial = ($s['fee_status'] === 'Partial');
                ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4">
                      <div class="flex items-center gap-2.5">
                        <img src="<?php echo htmlspecialchars($s['photo'] ?? 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=100'); ?>" class="w-8 h-8 rounded-full object-cover shrink-0 border border-slate-200">
                        <div>
                          <a href="student-profile.php?id=<?php echo $s['id']; ?>" class="font-bold text-slate-900 hover:text-[#E8752F] transition-colors">
                            <?php echo htmlspecialchars($s['name']); ?>
                          </a>
                          <div class="text-[11px] text-slate-400">Roll: #<?php echo htmlspecialchars($s['roll_no']); ?> • ID: <?php echo htmlspecialchars($s['student_code']); ?></div>
                        </div>
                      </div>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-slate-700">
                      <?php echo htmlspecialchars($s['neb_symbol_no'] ?? '27014001A'); ?>
                    </td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded-md bg-slate-100 font-bold text-slate-700 text-[11px]">
                        <?php echo htmlspecialchars($s['class_name'] . ' - ' . $s['section_name']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-3">
                      <div class="font-medium text-slate-800"><?php echo htmlspecialchars($s['guardian_name'] ?? $s['father_name'] ?? 'Guardian'); ?></div>
                      <div class="text-[11px] text-slate-400"><?php echo htmlspecialchars($s['parent_phone'] ?? '+977 98XXXXXXXX'); ?></div>
                    </td>
                    <td class="py-3 px-3 font-semibold">
                      <span class="<?php echo ($s['attendance_rate'] >= 75) ? 'text-emerald-600' : 'text-rose-600 font-bold'; ?>">
                        <?php echo htmlspecialchars($s['attendance_rate']); ?>%
                      </span>
                    </td>
                    <td class="py-3 px-3">
                      <?php if ($isPaid): ?>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Cleared</span>
                      <?php elseif ($isPartial): ?>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Due: रू <?php echo number_format($s['fee_due']); ?></span>
                      <?php else: ?>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Overdue: रू <?php echo number_format($s['fee_due']); ?></span>
                      <?php endif; ?>
                    </td>
                    <td class="py-3 px-4 text-right">
                      <div class="flex items-center justify-end gap-1.5">
                        <a href="student-profile.php?id=<?php echo $s['id']; ?>" class="p-1.5 rounded-lg text-slate-500 hover:text-[#E8752F] hover:bg-slate-100" title="360 Profile">
                          <i data-lucide="eye" class="w-4 h-4"></i>
                        </a>
                        <a href="fee-collection.php?studentId=<?php echo $s['id']; ?>" class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 hover:bg-slate-100" title="Collect Fee">
                          <i data-lucide="credit-card" class="w-4 h-4"></i>
                        </a>
                        <form method="POST" action="students.php" onsubmit="return confirm('Are you sure you want to deactivate this student?');" class="inline">
                          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                          <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50" title="Deactivate">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7" class="py-8 text-center text-slate-400">
                    No students found matching your search and filter criteria.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination Bar -->
        <?php if ($totalPages > 1): ?>
          <div class="p-4 border-t border-slate-100 flex items-center justify-between text-xs">
            <span class="text-slate-500">Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>
            <div class="flex items-center gap-1.5">
              <?php if ($page > 1): ?>
                <a href="students.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&class=<?php echo urlencode($classFilter); ?>" class="px-2.5 py-1 rounded border border-slate-200 text-slate-600 hover:bg-slate-50">Prev</a>
              <?php endif; ?>
              <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                <a href="students.php?page=<?php echo $p; ?>&search=<?php echo urlencode($search); ?>&class=<?php echo urlencode($classFilter); ?>" class="px-2.5 py-1 rounded <?php echo ($p === $page) ? 'bg-[#E8752F] text-white font-bold' : 'border border-slate-200 text-slate-600 hover:bg-slate-50'; ?>">
                  <?php echo $p; ?>
                </a>
              <?php endfor; ?>
              <?php if ($page < $totalPages): ?>
                <a href="students.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&class=<?php echo urlencode($classFilter); ?>" class="px-2.5 py-1 rounded border border-slate-200 text-slate-600 hover:bg-slate-50">Next</a>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

      </div>

    </div>
<?php require_once 'includes/footer.php'; ?>
