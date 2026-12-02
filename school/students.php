<?php
// school/students.php - Student Directory with Full Backend Database Integration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/db.php';
school_auth_check();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$schoolId = (int)(
    $_SESSION['school_id']
    ?? (function_exists('get_school_id') ? get_school_id() : 0)
);
$actorId = (int)($_SESSION['staff_id'] ?? ($_SESSION['manager_id'] ?? 0));

$activeNav = 'students';
$pageTitle = 'Student Directory';
$breadcrumb = 'Academics';

// Fetch active school details
$school = [];
try {
    $schStmt = $pdo->prepare("SELECT id, name, school_code, city, province FROM schools WHERE id = ? LIMIT 1");
    $schStmt->execute([$schoolId]);
    $school = $schStmt->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (\PDOException $e) {}

$schoolNameDisplay = $school['name'] ?? ($_SESSION['school_name'] ?? 'School Portal');
$schoolCodeDisplay = $school['school_code'] ?? ($_SESSION['school_code'] ?? '-');

// POST Actions (Deactivate / Reactivate student)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        school_flash('error', 'Security validation failed (Invalid CSRF).');
        school_redirect('students.php');
    }

    if ($action === 'delete' || $action === 'deactivate') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("UPDATE students SET status = 'Inactive', updated_at = NOW() WHERE id = ? AND school_id = ?");
                $stmt->execute([$id, $schoolId]);
                if ($stmt->rowCount() > 0 && function_exists('school_log')) {
                    school_log($pdo, $schoolId, $actorId, "Deactivated student ID #$id", 'Students');
                }
                school_flash('success', 'Student marked inactive.');
            } catch (\PDOException $e) {
                school_flash('error', 'Failed to update student status: ' . $e->getMessage());
            }
        }
        school_redirect('students.php');
    } elseif ($action === 'activate') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("UPDATE students SET status = 'Active', updated_at = NOW() WHERE id = ? AND school_id = ?");
                $stmt->execute([$id, $schoolId]);
                if ($stmt->rowCount() > 0 && function_exists('school_log')) {
                    school_log($pdo, $schoolId, $actorId, "Activated student ID #$id", 'Students');
                }
                school_flash('success', 'Student activated.');
            } catch (\PDOException $e) {
                school_flash('error', 'Failed to activate student: ' . $e->getMessage());
            }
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
$statusFilter = trim($_GET['status'] ?? 'Active');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;

// Build Query with live backend filters
$where = ["s.school_id = ?"];
$params = [$schoolId];

if (in_array($statusFilter, ['Active', 'Inactive', 'Graduated', 'Suspended', 'Transferred'], true)) {
    $where[] = "s.status = ?";
    $params[] = $statusFilter;
} else {
    $where[] = "s.status = 'Active'";
    $statusFilter = 'Active';
}

if ($search !== '') {
    $where[] = "(
        s.name LIKE ?
        OR s.nepali_name LIKE ?
        OR s.student_code LIKE ?
        OR s.admission_no LIKE ?
        OR s.roll_no LIKE ?
        OR s.neb_symbol_no LIKE ?
        OR s.parent_phone LIKE ?
    )";
    $term = "%{$search}%";
    for ($i = 0; $i < 7; $i++) {
        $params[] = $term;
    }
}

if ($classFilter !== 'ALL' && $classFilter !== '') {
    $where[] = "s.class_name LIKE ?";
    $params[] = "%{$classFilter}%";
}

if ($secFilter !== 'ALL' && $secFilter !== '') {
    $where[] = "s.section_name = ?";
    $params[] = $secFilter;
}

if ($genderFilter !== 'ALL' && $genderFilter !== '') {
    $where[] = "s.gender = ?";
    $params[] = $genderFilter;
}

if ($feeFilter !== 'ALL' && $feeFilter !== '') {
    $where[] = "s.fee_status = ?";
    $params[] = $feeFilter;
}

$whereSql = implode(' AND ', $where);

// Handle CSV Export request
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exportStmt = $pdo->prepare("
        SELECT
            s.student_code, s.admission_no, s.roll_no, s.name, s.nepali_name,
            s.gender, s.class_name, s.section_name, s.neb_symbol_no,
            COALESCE(NULLIF(s.guardian_name, ''), s.father_name) AS guardian,
            s.parent_phone, s.attendance_rate, s.fee_status, s.fee_due, s.status
        FROM students s
        WHERE {$whereSql}
        ORDER BY s.id ASC
    ");
    $exportStmt->execute($params);
    $exportRows = $exportStmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="students_' . preg_replace('/[^A-Za-z0-9_-]/', '', $schoolCodeDisplay) . '_' . date('Y-m-d') . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, [
        'Student Code', 'Admission No', 'Roll No', 'Name', 'Nepali Name',
        'Gender', 'Class', 'Section', 'NEB Symbol No', 'Guardian',
        'Phone', 'Attendance (%)', 'Fee Status', 'Fee Due (NPR)', 'Status'
    ]);
    foreach ($exportRows as $er) {
        fputcsv($out, $er);
    }
    fclose($out);
    exit;
}

// Total Count
$totalRecords = 0;
try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) AS total FROM students s WHERE {$whereSql}");
    $countStmt->execute($params);
    $totalRecords = (int)($countStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
} catch (\PDOException $e) {}

$totalPages = max(1, (int)ceil($totalRecords / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Fetch Students with live pending invoice due fallback
$students = [];
try {
    $listSql = "
        SELECT
            s.*,
            GREATEST(
                COALESCE(s.fee_due, 0),
                COALESCE((
                    SELECT SUM(fi.due_amount)
                    FROM fee_invoices fi
                    WHERE fi.school_id = s.school_id AND fi.student_id = s.id AND fi.status != 'Paid'
                ), 0)
            ) AS live_fee_due
        FROM students s
        WHERE {$whereSql}
        ORDER BY s.id ASC
        LIMIT ? OFFSET ?
    ";
    $listStmt = $pdo->prepare($listSql);
    $idx = 1;
    foreach ($params as $val) {
        $listStmt->bindValue($idx++, $val);
    }
    $listStmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
    $listStmt->bindValue($idx++, $offset, PDO::PARAM_INT);
    $listStmt->execute();
    $students = $listStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\PDOException $e) {
    $students = [];
}

// Classes & Sections list for dropdowns
$availableClasses = [];
$availableSections = [];
try {
    $classesStmt = $pdo->prepare("SELECT DISTINCT name, numeric_order FROM classes WHERE school_id = ? ORDER BY numeric_order ASC, name ASC");
    $classesStmt->execute([$schoolId]);
    $availableClasses = $classesStmt->fetchAll(PDO::FETCH_ASSOC);

    $secStmt = $pdo->prepare("SELECT DISTINCT name FROM sections WHERE school_id = ? AND name != '' ORDER BY name ASC");
    $secStmt->execute([$schoolId]);
    $availableSections = $secStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (\PDOException $e) {}

if (empty($availableSections)) {
    $availableSections = ['A', 'B', 'C'];
}

// Helper to build query string keeping active filters
$baseQueryParams = [];
if ($search !== '') $baseQueryParams['search'] = $search;
if ($classFilter !== 'ALL' && $classFilter !== '') $baseQueryParams['class'] = $classFilter;
if ($secFilter !== 'ALL' && $secFilter !== '') $baseQueryParams['section'] = $secFilter;
if ($genderFilter !== 'ALL' && $genderFilter !== '') $baseQueryParams['gender'] = $genderFilter;
if ($feeFilter !== 'ALL' && $feeFilter !== '') $baseQueryParams['fee_status'] = $feeFilter;
if ($statusFilter !== 'Active') $baseQueryParams['status'] = $statusFilter;

$buildUrl = function(array $extra) use ($baseQueryParams): string {
    $merged = array_merge($baseQueryParams, $extra);
    return 'students.php' . (!empty($merged) ? '?' . http_build_query($merged) : '');
};

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">
      
      <!-- One-Time Initial Student Credential Handover -->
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
          <button type="button" onclick="this.closest('.mb-6').remove()" class="text-slate-400 hover:text-slate-600 text-xs">Dismiss</button>
        </div>
        <p class="text-xs text-amber-800">
          Student <strong><?php echo htmlspecialchars($stCred['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></strong> (Student Code: <code><?php echo htmlspecialchars($stCred['student_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?></code>, Admission No: <code><?php echo htmlspecialchars($stCred['admission_no'] ?? '', ENT_QUOTES, 'UTF-8'); ?></code>) has been admitted. Please securely provide these initial login credentials to the student or their guardian. They will be required to change their temporary password upon first sign-in.
        </p>
        <div class="flex flex-wrap items-center gap-3 pt-1">
          <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-amber-300">
            <span class="text-slate-400">School Code:</span> <strong><?php echo htmlspecialchars($schoolCodeDisplay, ENT_QUOTES, 'UTF-8'); ?></strong>
          </div>
          <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-amber-300">
            <span class="text-slate-400">Login ID / Code:</span> <strong><?php echo htmlspecialchars($stCred['student_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?></strong> (or <code><?php echo htmlspecialchars($stCred['admission_no'] ?? '', ENT_QUOTES, 'UTF-8'); ?></code>)
          </div>
          <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-amber-300">
            <span class="text-slate-400">Temporary Password:</span> <strong class="font-mono text-slate-900 font-bold select-all"><?php echo htmlspecialchars($stCred['initial_password'] ?? '', ENT_QUOTES, 'UTF-8'); ?></strong>
          </div>
          <button type="button" onclick="navigator.clipboard.writeText('Student: <?php echo addslashes($stCred['name'] ?? ''); ?>\nSchool Code: <?php echo addslashes($schoolCodeDisplay); ?>\nStudent ID: <?php echo addslashes($stCred['student_code'] ?? ''); ?>\nAdmission No: <?php echo addslashes($stCred['admission_no'] ?? ''); ?>\nTemporary Password: <?php echo addslashes($stCred['initial_password'] ?? ''); ?>\nPortal: ' + window.location.origin + '/student/login.php'); if(window.Toast) Toast.success('Copied', 'Student credentials copied to clipboard');" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold transition-colors">
            Copy Credentials
          </button>
        </div>
      </div>
      <?php endif; ?>

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Student Directory</h1>
          <p class="text-xs text-slate-500 mt-1">
            <?php echo htmlspecialchars($schoolNameDisplay, ENT_QUOTES, 'UTF-8'); ?>
            (Code: <?php echo htmlspecialchars($schoolCodeDisplay, ENT_QUOTES, 'UTF-8'); ?>)
            • <?php echo number_format($totalRecords); ?> <?php echo htmlspecialchars($statusFilter, ENT_QUOTES, 'UTF-8'); ?> Students
          </p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
          <a href="admissions.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            <span>New Admission</span>
          </a>
          <a href="<?php echo htmlspecialchars($buildUrl(['export' => 'csv']), ENT_QUOTES, 'UTF-8'); ?>" class="px-3 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="download" class="w-4 h-4 text-slate-400"></i>
            <span>Export (.csv)</span>
          </a>
        </div>
      </div>

      <!-- Filters & Search Bar Form -->
      <form method="GET" action="students.php" class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <div class="flex-1 relative">
          <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
          <input 
            type="text" 
            name="search"
            value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
            placeholder="Search by student name, code, roll no, NEB symbol no, or phone..."
            class="w-full pl-10 pr-4 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F] text-slate-900"
          >
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <select name="class" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 text-slate-700 font-medium focus:outline-none">
            <option value="ALL">All Classes</option>
            <?php foreach ($availableClasses as $c): ?>
              <option value="<?php echo htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($classFilter === $c['name']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8'); ?>
              </option>
            <?php endforeach; ?>
          </select>

          <select name="section" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 text-slate-700 font-medium focus:outline-none">
            <option value="ALL">All Sections</option>
            <?php foreach ($availableSections as $secName): ?>
              <option value="<?php echo htmlspecialchars($secName, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($secFilter === $secName) ? 'selected' : ''; ?>>
                Section <?php echo htmlspecialchars($secName, ENT_QUOTES, 'UTF-8'); ?>
              </option>
            <?php endforeach; ?>
          </select>

          <select name="gender" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 text-slate-700 font-medium focus:outline-none">
            <option value="ALL">All Genders</option>
            <option value="Male" <?php echo ($genderFilter === 'Male') ? 'selected' : ''; ?>>Boys (Male)</option>
            <option value="Female" <?php echo ($genderFilter === 'Female') ? 'selected' : ''; ?>>Girls (Female)</option>
            <option value="Other" <?php echo ($genderFilter === 'Other') ? 'selected' : ''; ?>>Other</option>
          </select>

          <select name="fee_status" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 text-slate-700 font-medium focus:outline-none">
            <option value="ALL">Fee Status: All</option>
            <option value="Paid" <?php echo ($feeFilter === 'Paid') ? 'selected' : ''; ?>>Cleared (Paid)</option>
            <option value="Partial" <?php echo ($feeFilter === 'Partial') ? 'selected' : ''; ?>>Partial Dues</option>
            <option value="Overdue" <?php echo ($feeFilter === 'Overdue') ? 'selected' : ''; ?>>Overdue</option>
          </select>

          <select name="status" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 text-slate-700 font-medium focus:outline-none">
            <option value="Active" <?php echo ($statusFilter === 'Active') ? 'selected' : ''; ?>>Status: Active</option>
            <option value="Inactive" <?php echo ($statusFilter === 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
            <option value="Transferred" <?php echo ($statusFilter === 'Transferred') ? 'selected' : ''; ?>>Transferred</option>
            <option value="Graduated" <?php echo ($statusFilter === 'Graduated') ? 'selected' : ''; ?>>Graduated</option>
            <option value="Suspended" <?php echo ($statusFilter === 'Suspended') ? 'selected' : ''; ?>>Suspended</option>
          </select>

          <button type="submit" class="px-3 py-2 bg-slate-900 text-white rounded-xl text-xs font-bold hover:bg-slate-800">
            Filter
          </button>
          <?php if ($search !== '' || $classFilter !== 'ALL' || $secFilter !== 'ALL' || $genderFilter !== 'ALL' || $feeFilter !== 'ALL' || $statusFilter !== 'Active'): ?>
            <a href="students.php" class="px-2.5 py-2 text-xs text-rose-600 hover:underline">Reset</a>
          <?php endif; ?>
        </div>
      </form>

      <!-- Students Table Card -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between text-xs text-slate-500 font-medium">
          <span>Showing <?php echo count($students); ?> of <?php echo number_format($totalRecords); ?> students</span>
          <span>Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs border-collapse">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                <th class="py-3 px-4">Student Name & Roll</th>
                <th class="py-3 px-3">NEB Symbol No</th>
                <th class="py-3 px-3">Class & Section</th>
                <th class="py-3 px-3">Guardian & Phone</th>
                <th class="py-3 px-3">Attendance</th>
                <th class="py-3 px-3">Fee Status</th>
                <th class="py-3 px-4 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($students)): ?>
                <?php foreach ($students as $s): 
                  $dueAmt = (float)($s['live_fee_due'] ?? ($s['fee_due'] ?? 0));
                  $isPaid = ($s['fee_status'] === 'Paid' && $dueAmt <= 0);
                  $isPartial = ($s['fee_status'] === 'Partial');
                  $attRate = (float)($s['attendance_rate'] ?? 0);
                  $photoSrc = !empty($s['photo_path']) ? $s['photo_path'] : (!empty($s['photo']) ? $s['photo'] : 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=100');
                ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4">
                      <div class="flex items-center gap-2.5">
                        <img src="<?php echo htmlspecialchars($photoSrc, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($s['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-8 h-8 rounded-full object-cover shrink-0 border border-slate-200">
                        <div>
                          <a href="student-profile.php?id=<?php echo (int)$s['id']; ?>" class="font-bold text-slate-900 hover:text-[#E8752F] transition-colors">
                            <?php echo htmlspecialchars($s['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                          </a>
                          <div class="text-[11px] text-slate-400">
                            Roll: #<?php echo htmlspecialchars($s['roll_no'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                            • ID: <?php echo htmlspecialchars($s['student_code'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                          </div>
                        </div>
                      </div>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-slate-700">
                      <?php echo htmlspecialchars($s['neb_symbol_no'] ?: '-', ENT_QUOTES, 'UTF-8'); ?>
                    </td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded-md bg-slate-100 font-bold text-slate-700 text-[11px]">
                        <?php echo htmlspecialchars(trim(($s['class_name'] ?? '') . (!empty($s['section_name']) ? ' - ' . $s['section_name'] : '')), ENT_QUOTES, 'UTF-8'); ?>
                      </span>
                    </td>
                    <td class="py-3 px-3">
                      <div class="font-medium text-slate-800"><?php echo htmlspecialchars(!empty($s['guardian_name']) ? $s['guardian_name'] : ($s['father_name'] ?: '-'), ENT_QUOTES, 'UTF-8'); ?></div>
                      <div class="text-[11px] text-slate-400"><?php echo htmlspecialchars($s['parent_phone'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></div>
                    </td>
                    <td class="py-3 px-3 font-semibold">
                      <span class="<?php echo ($attRate >= 75) ? 'text-emerald-600' : 'text-rose-600 font-bold'; ?>">
                        <?php echo number_format($attRate, 1); ?>%
                      </span>
                    </td>
                    <td class="py-3 px-3">
                      <?php if ($isPaid): ?>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Cleared</span>
                      <?php elseif ($isPartial): ?>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Due: रू <?php echo number_format($dueAmt); ?></span>
                      <?php else: ?>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Overdue: रू <?php echo number_format($dueAmt); ?></span>
                      <?php endif; ?>
                    </td>
                    <td class="py-3 px-4 text-right">
                      <div class="flex items-center justify-end gap-1.5">
                        <a href="student-profile.php?id=<?php echo (int)$s['id']; ?>" class="p-1.5 rounded-lg text-slate-500 hover:text-[#E8752F] hover:bg-slate-100" title="360 Profile">
                          <i data-lucide="eye" class="w-4 h-4"></i>
                        </a>
                        <a href="fee-collection.php?studentId=<?php echo (int)$s['id']; ?>" class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 hover:bg-slate-100" title="Collect Fee">
                          <i data-lucide="credit-card" class="w-4 h-4"></i>
                        </a>
                        <?php if (($s['status'] ?? 'Active') === 'Active'): ?>
                          <form method="POST" action="students.php" onsubmit="return confirm('Are you sure you want to deactivate this student?');" class="inline">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="action" value="deactivate">
                            <input type="hidden" name="id" value="<?php echo (int)$s['id']; ?>">
                            <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50" title="Deactivate">
                              <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                          </form>
                        <?php else: ?>
                          <form method="POST" action="students.php" onsubmit="return confirm('Activate this student?');" class="inline">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="action" value="activate">
                            <input type="hidden" name="id" value="<?php echo (int)$s['id']; ?>">
                            <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-emerald-600 hover:bg-emerald-50" title="Activate">
                              <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                            </button>
                          </form>
                        <?php endif; ?>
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
                <a href="<?php echo htmlspecialchars($buildUrl(['page' => $page - 1]), ENT_QUOTES, 'UTF-8'); ?>" class="px-2.5 py-1 rounded border border-slate-200 text-slate-600 hover:bg-slate-50">Prev</a>
              <?php endif; ?>
              <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                <a href="<?php echo htmlspecialchars($buildUrl(['page' => $p]), ENT_QUOTES, 'UTF-8'); ?>" class="px-2.5 py-1 rounded <?php echo ($p === $page) ? 'bg-[#E8752F] text-white font-bold' : 'border border-slate-200 text-slate-600 hover:bg-slate-50'; ?>">
                  <?php echo $p; ?>
                </a>
              <?php endfor; ?>
              <?php if ($page < $totalPages): ?>
                <a href="<?php echo htmlspecialchars($buildUrl(['page' => $page + 1]), ENT_QUOTES, 'UTF-8'); ?>" class="px-2.5 py-1 rounded border border-slate-200 text-slate-600 hover:bg-slate-50">Next</a>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

      </div>

    </div>
<?php require_once 'includes/footer.php'; ?>