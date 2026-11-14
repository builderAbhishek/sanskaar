<?php
// teacher/my-students.php - Student Directory, Cohort Filter & Class Roster
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'my-students';
$pageTitle = 'Student Directory';
$breadcrumb = 'Academics';

// Fetch teacher's assigned classes (MySQL 8 compatible query without DISTINCT conflict)
$stmt = $pdo->prepare("
    SELECT c.id, c.name, c.numeric_order 
    FROM classes c
    WHERE c.school_id = ?
      AND c.id IN (
          SELECT ta.class_id 
          FROM teacher_allocations ta 
          WHERE ta.school_id = ? AND ta.teacher_id = ?
      )
    ORDER BY c.numeric_order ASC
");
$stmt->execute([$schoolId, $schoolId, $teacherId]);
$assignedClasses = $stmt->fetchAll();

// If no specific allocation found, default to all classes in school
if (empty($assignedClasses)) {
    $stmt = $pdo->prepare("SELECT id, name, numeric_order FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
    $stmt->execute([$schoolId]);
    $assignedClasses = $stmt->fetchAll();
}

// POST: Reset Student Password (HIERARCHICAL AUTH - TEACHER TO ASSIGNED STUDENT)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_student_password') {
    if (!verify_csrf()) {
        teacher_flash('error', 'Security validation failed (Invalid CSRF).');
        teacher_redirect('my-students.php');
    }

    $studentId = (int)($_POST['student_id'] ?? 0);
    if ($studentId <= 0) {
        teacher_flash('error', 'Invalid student identifier.');
        teacher_redirect('my-students.php');
    }

    // Strict Authorization Check:
    // 1. Student must belong to teacher's school ($schoolId)
    // 2. Student's class_id must be in teacher_allocations for this teacher
    $authStmt = $pdo->prepare("
        SELECT s.id, s.name, s.student_code, s.admission_no, s.class_id, s.section_id, c.name as class_name, sec.name as section_name
        FROM students s
        JOIN classes c ON c.id = s.class_id
        LEFT JOIN sections sec ON sec.id = s.section_id
        WHERE s.id = ? 
          AND s.school_id = ?
          AND s.class_id IN (
              SELECT ta.class_id 
              FROM teacher_allocations ta 
              WHERE ta.school_id = ? AND ta.teacher_id = ?
          )
        LIMIT 1
    ");
    $authStmt->execute([$studentId, $schoolId, $schoolId, $teacherId]);
    $targetStudent = $authStmt->fetch();

    if (!$targetStudent) {
        teacher_flash('error', 'Authorization Denied: You can only reset passwords for students in your assigned classes and within your institution.');
        teacher_redirect('my-students.php');
    }

    $mode = $_POST['mode'] ?? 'auto';
    $newPass = trim($_POST['new_password'] ?? '');
    $confirmPass = trim($_POST['confirm_password'] ?? '');

    if ($mode === 'manual') {
        if (strlen($newPass) < 8) {
            teacher_flash('error', 'Password must be at least 8 characters long.');
            teacher_redirect('my-students.php');
        }
        if ($newPass !== $confirmPass) {
            teacher_flash('error', 'New password and confirmation password do not match.');
            teacher_redirect('my-students.php');
        }
        $passwordToSet = $newPass;
    } else {
        $passwordToSet = 'Std!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
    }

    $hash = password_hash($passwordToSet, PASSWORD_DEFAULT);
    $upStmt = $pdo->prepare("UPDATE students SET password_hash = ?, must_change_password = 1 WHERE id = ? AND school_id = ?");
    $upStmt->execute([$hash, $studentId, $schoolId]);

    teacher_log($pdo, $schoolId, $teacherId, "Teacher reset credentials for Student {$targetStudent['name']} ({$targetStudent['student_code']})", 'Security');

    $_SESSION['reset_password_credential'] = [
        'target_role' => 'Student',
        'target_name' => $targetStudent['name'],
        'login_id' => $targetStudent['student_code'],
        'admission_no' => $targetStudent['admission_no'],
        'class_name' => $targetStudent['class_name'] . ' - ' . ($targetStudent['section_name'] ?? 'A'),
        'new_password' => $passwordToSet
    ];
    teacher_flash('success', "Credentials reset successfully for Student '{$targetStudent['name']}' ({$targetStudent['student_code']}).");
    teacher_redirect('my-students.php');
}

$selectedClassId = (int)($_GET['class_id'] ?? 0);
$search = trim($_GET['search'] ?? '');

// Build Query
$query = "SELECT * FROM students WHERE school_id = :school_id";
$params = [':school_id' => $schoolId];

if ($selectedClassId > 0) {
    $query .= " AND class_id = :class_id";
    $params[':class_id'] = $selectedClassId;
}

if (!empty($search)) {
    $query .= " AND (name LIKE :search OR student_code LIKE :search OR roll_no LIKE :search OR neb_symbol_no LIKE :search)";
    $params[':search'] = "%$search%";
}

$query .= " ORDER BY class_id ASC, CAST(roll_no AS UNSIGNED) ASC, id ASC LIMIT 100";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Total count
$totalCount = count($students);

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Students_Cohort_' . date('Y-m-d') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Student Code', 'Roll No', 'Name', 'Class', 'Section', 'Parent Contact', 'Attendance Rate', 'GPA', 'NEB Symbol']);
    foreach ($students as $st) {
        fputcsv($output, [
            $st['student_code'],
            $st['roll_no'],
            $st['name'],
            $st['class_name'],
            $st['section_name'],
            $st['parent_phone'],
            $st['attendance_rate'] . '%',
            $st['gpa'],
            $st['neb_symbol_no']
        ]);
    }
    fclose($output);
    exit;
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- One-Time Reset Password Handover Banner (Teacher Level) -->
<?php if (!empty($_SESSION['reset_password_credential'])): 
    $rCred = $_SESSION['reset_password_credential'];
    unset($_SESSION['reset_password_credential']);
?>
<div class="mb-6 p-4 rounded-2xl border-2 border-indigo-300 bg-indigo-50 text-slate-800 space-y-2 shadow-sm">
  <div class="flex items-center justify-between border-b border-indigo-200 pb-2">
    <div class="flex items-center gap-2 text-xs font-bold text-indigo-900 uppercase tracking-wider">
      <i data-lucide="key-round" class="w-4 h-4 text-indigo-600"></i>
      <span>Student Credentials Updated (Copy Now)</span>
    </div>
    <button onclick="this.closest('.mb-6').remove()" class="text-slate-400 hover:text-slate-600 text-xs font-semibold px-2 py-1 rounded-lg hover:bg-indigo-100">Dismiss</button>
  </div>
  <p class="text-xs text-indigo-900">
    Password for Student <strong><?php echo htmlspecialchars($rCred['target_name']); ?></strong> (Class: <strong><?php echo htmlspecialchars($rCred['class_name'] ?? ''); ?></strong>) has been reset. The student must change this password upon their next sign-in.
  </p>
  <div class="flex flex-wrap items-center gap-3 pt-1">
    <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-indigo-200">
      <span class="text-slate-400">Student Code (Login ID):</span> <strong class="font-mono text-slate-900 font-bold"><?php echo htmlspecialchars($rCred['login_id']); ?></strong>
    </div>
    <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-indigo-200">
      <span class="text-slate-400">Admission No:</span> <strong class="font-mono text-slate-700"><?php echo htmlspecialchars($rCred['admission_no'] ?? '-'); ?></strong>
    </div>
    <div class="text-xs bg-white px-3 py-1.5 rounded-xl border border-indigo-200">
      <span class="text-slate-400">New Temporary Password:</span> <strong class="font-mono text-indigo-700 font-black select-all text-sm"><?php echo htmlspecialchars($rCred['new_password']); ?></strong>
    </div>
    <button type="button" onclick="navigator.clipboard.writeText('Student: <?php echo addslashes($rCred['target_name']); ?>\nStudent Code (Login ID): <?php echo addslashes($rCred['login_id']); ?>\nAdmission No: <?php echo addslashes($rCred['admission_no'] ?? ''); ?>\nTemporary Password: <?php echo addslashes($rCred['new_password']); ?>'); Toast.success('Copied', 'Student credentials copied to clipboard');" class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition-colors shadow-xs">
      Copy Credentials
    </button>
  </div>
</div>
<?php endif; ?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Student Directory & Cohort Roster</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • <?php echo $totalCount; ?> Active Students in Scope</p>
  </div>
  <div class="flex items-center gap-2">
    <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'csv'])); ?>" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
      <i data-lucide="download" class="w-4 h-4 text-slate-400"></i>
      <span>Export Roster (CSV)</span>
    </a>
    <a href="class-attendance.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-1.5">
      <i data-lucide="calendar-check" class="w-4 h-4"></i>
      <span>Take Roll Call</span>
    </a>
  </div>
</div>

<!-- Filters & Search Bar -->
<div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
  <form method="GET" action="my-students.php" class="flex-1 flex flex-col sm:flex-row items-center gap-3">
    <div class="flex-1 relative w-full">
      <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
      <input 
        type="text" 
        name="search"
        value="<?php echo htmlspecialchars($search); ?>"
        placeholder="Search by student name, roll number, or NEB symbol number..."
        class="w-full pl-10 pr-4 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F] text-slate-900"
      >
    </div>

    <div class="flex items-center gap-2 w-full sm:w-auto">
      <select name="class_id" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 text-slate-700 font-medium focus:outline-none">
        <option value="0">All Scope Classes</option>
        <?php foreach ($assignedClasses as $ac): ?>
          <option value="<?php echo $ac['id']; ?>" <?php echo $selectedClassId === (int)$ac['id'] ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($ac['name']); ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="px-3 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition-colors">
        Filter
      </button>
    </div>
  </form>
</div>

<!-- Student Roster Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
        <tr>
          <th class="py-3 px-4 font-semibold">Student Code & Roll</th>
          <th class="py-3 px-4 font-semibold">Student Name</th>
          <th class="py-3 px-3 font-semibold">Grade & Sec</th>
          <th class="py-3 px-3 font-semibold">Parent Contact</th>
          <th class="py-3 px-3 font-semibold">Attendance</th>
          <th class="py-3 px-3 font-semibold">GPA</th>
          <th class="py-3 px-4 font-semibold text-right">Academic Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php if (!empty($students)): ?>
          <?php foreach ($students as $st): ?>
            <tr class="hover:bg-slate-50/80 transition-colors">
              <td class="py-3 px-4">
                <div class="font-mono font-bold text-slate-900"><?php echo htmlspecialchars($st['student_code']); ?></div>
                <div class="text-[11px] text-slate-400">Roll: #<?php echo htmlspecialchars($st['roll_no']); ?></div>
              </td>
              <td class="py-3 px-4">
                <div class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($st['name']); ?></div>
                <?php if (!empty($st['nepali_name'])): ?>
                  <div class="text-[11px] text-slate-400"><?php echo htmlspecialchars($st['nepali_name']); ?></div>
                <?php endif; ?>
              </td>
              <td class="py-3 px-3 font-semibold text-slate-700">
                <?php echo htmlspecialchars($st['class_name'] ?? 'Class 10'); ?> - <?php echo htmlspecialchars($st['section_name'] ?? 'A'); ?>
              </td>
              <td class="py-3 px-3">
                <div class="font-semibold text-slate-800"><?php echo htmlspecialchars($st['parent_phone'] ?? '+977 9851000000'); ?></div>
                <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($st['father_name'] ?? $st['guardian_name'] ?? 'Guardian'); ?></div>
              </td>
              <td class="py-3 px-3">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo ((float)$st['attendance_rate']) >= 75 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'; ?>">
                  <?php echo htmlspecialchars($st['attendance_rate'] ?? '96.8'); ?>%
                </span>
              </td>
              <td class="py-3 px-3 font-mono font-bold text-[#E8752F]">
                <?php echo htmlspecialchars($st['gpa'] ?? '3.80'); ?>
              </td>
              <td class="py-3 px-4 text-right">
                <div class="inline-flex items-center gap-1.5">
                  <a href="report-cards.php?student_id=<?php echo $st['id']; ?>" class="px-2.5 py-1 rounded-lg bg-orange-50 hover:bg-orange-100 text-[#E8752F] font-bold text-[11px] transition-colors">
                    Report Card
                  </a>
                  <?php 
                  // Authorization check: Teacher can only reset password for students in classes they are assigned to
                  $canManageStudent = teacher_has_class_access($pdo, $schoolId, $teacherId, (int)$st['class_id']);
                  if ($canManageStudent):
                  ?>
                  <button type="button" 
                      onclick='openStudentPasswordModal(<?php echo json_encode([
                          "id" => (int)$st["id"],
                          "name" => $st["name"],
                          "student_code" => $st["student_code"],
                          "admission_no" => $st["admission_no"],
                          "class_name" => ($st["class_name"] ?? "Class") . " - " . ($st["section_name"] ?? "A")
                      ]); ?>)' 
                      class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-[11px] transition-colors flex items-center gap-1" 
                      title="Manage Student Login & Password">
                    <i data-lucide="key-round" class="w-3.5 h-3.5"></i>
                    <span>Password</span>
                  </button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
              No students found matching current filter criteria.
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Reset Student Password Modal -->
<div id="studentPasswordModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">
          <i data-lucide="key-round" class="w-4 h-4"></i>
        </div>
        <div>
          <h3 class="font-bold text-slate-900 text-sm">Student Password Management</h3>
          <p class="text-[11px] text-slate-500" id="std-modal-subtitle">Enrolled Student</p>
        </div>
      </div>
      <button type="button" onclick="document.getElementById('studentPasswordModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="my-students.php" class="mt-4 space-y-4">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="reset_student_password">
      <input type="hidden" name="student_id" id="std_modal_student_id" value="">

      <!-- Student Details Preview -->
      <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/80 space-y-1.5 text-xs">
        <div class="flex justify-between">
          <span class="text-slate-500">Student Name:</span>
          <span class="font-semibold text-slate-800" id="std-modal-name">-</span>
        </div>
        <div class="flex justify-between">
          <span class="text-slate-500">Class & Section:</span>
          <span class="font-semibold text-slate-800" id="std-modal-class">-</span>
        </div>
        <div class="flex justify-between">
          <span class="text-slate-500">Student Code (Login ID):</span>
          <span class="font-mono font-bold text-indigo-700" id="std-modal-code">-</span>
        </div>
        <div class="flex justify-between">
          <span class="text-slate-500">Admission No:</span>
          <span class="font-mono text-slate-700" id="std-modal-adm">-</span>
        </div>
      </div>

      <!-- Password Options -->
      <div class="space-y-2">
        <label class="block text-xs font-bold text-slate-700">Password Action Mode</label>
        <div class="grid grid-cols-2 gap-2 text-xs">
          <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 has-checked:border-indigo-500 has-checked:bg-indigo-50/40">
            <input type="radio" name="mode" value="auto" checked onchange="toggleStudentPasswordMode(this.value)" class="text-indigo-600 focus:ring-0">
            <span class="font-semibold text-slate-800">Auto-Generate</span>
          </label>
          <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 has-checked:border-indigo-500 has-checked:bg-indigo-50/40">
            <input type="radio" name="mode" value="manual" onchange="toggleStudentPasswordMode(this.value)" class="text-indigo-600 focus:ring-0">
            <span class="font-semibold text-slate-800">Manual Entry</span>
          </label>
        </div>
      </div>

      <!-- Manual Password Inputs -->
      <div id="std-manual-pass-inputs" class="space-y-3 hidden">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">New Password (min 8 chars) *</label>
          <input type="password" name="new_password" id="std_new_password" placeholder="••••••••" minlength="8" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-500">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Confirm New Password *</label>
          <input type="password" name="confirm_password" id="std_confirm_password" placeholder="••••••••" minlength="8" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-500">
        </div>
      </div>

      <div class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-[11px] text-amber-800 flex items-start gap-2">
        <i data-lucide="shield-alert" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
        <span>Resetting password invalidates current credentials. The student will be prompted to create their own password on next login.</span>
      </div>

      <div class="flex items-center justify-end gap-2 pt-2">
        <button type="button" onclick="document.getElementById('studentPasswordModal').classList.add('hidden')" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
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
function openStudentPasswordModal(data) {
  if (!data) return;
  document.getElementById('std_modal_student_id').value = data.id;
  document.getElementById('std-modal-name').innerText = data.name;
  document.getElementById('std-modal-class').innerText = data.class_name || '-';
  document.getElementById('std-modal-code').innerText = data.student_code || '-';
  document.getElementById('std-modal-adm').innerText = data.admission_no || '-';
  document.getElementById('std-modal-subtitle').innerText = (data.student_code || 'Student') + ' • ' + (data.class_name || '');

  document.querySelector('#studentPasswordModal input[name="mode"][value="auto"]').checked = true;
  toggleStudentPasswordMode('auto');

  document.getElementById('studentPasswordModal').classList.remove('hidden');
  if (window.lucide) lucide.createIcons();
}

function toggleStudentPasswordMode(mode) {
  const manualBox = document.getElementById('std-manual-pass-inputs');
  const passInp = document.getElementById('std_new_password');
  const confInp = document.getElementById('std_confirm_password');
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
