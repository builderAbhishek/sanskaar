<?php
// school/student-profile.php - Student 360 Profile & Full Details Management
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
$pageTitle = 'Student 360 Profile';
$breadcrumb = 'Academics';

$id = (int)($_GET['id'] ?? 0);

// Detect available columns on `students` table for safe compatibility
$studentColumns = [];
try {
    $colStmt = $pdo->query("SHOW COLUMNS FROM students");
    foreach ($colStmt->fetchAll(PDO::FETCH_ASSOC) as $cRow) {
        if (!empty($cRow['Field'])) {
            $studentColumns[$cRow['Field']] = true;
        }
    }
} catch (\PDOException $e) {}

// Handle Student Profile Update POST
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        school_flash('error', 'Security validation failed (Invalid CSRF).');
        school_redirect("student-profile.php?id={$id}");
    }

    if ($action === 'update_profile' && $id > 0) {
        $firstName = trim($_POST['first_name'] ?? '');
        $middleName = trim($_POST['middle_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            $name = trim(implode(' ', array_filter([$firstName, $middleName, $lastName])));
        }

        $nepaliName = trim($_POST['nepali_name'] ?? '');
        $gender = trim($_POST['gender'] ?? 'Male');
        $dobBs = trim($_POST['dob_bs'] ?? '');
        $dobAd = trim($_POST['dob_ad'] ?? '');
        $bloodGroup = trim($_POST['blood_group'] ?? 'A+');
        $disabilityStatus = trim($_POST['disability_status'] ?? 'None');
        $casteEthnicity = trim($_POST['caste_ethnicity'] ?? '');
        $nationality = trim($_POST['nationality'] ?? 'Nepali');
        $citizenshipNo = trim($_POST['citizenship_no'] ?? '');

        $fatherName = trim($_POST['father_name'] ?? '');
        $fatherPhone = trim($_POST['father_phone'] ?? '');
        $fatherOccupation = trim($_POST['father_occupation'] ?? '');
        $motherName = trim($_POST['mother_name'] ?? '');
        $motherPhone = trim($_POST['mother_phone'] ?? '');
        $motherOccupation = trim($_POST['mother_occupation'] ?? '');
        $guardianName = trim($_POST['guardian_name'] ?? '');
        $guardianRelation = trim($_POST['guardian_relation'] ?? '');
        $guardianPhone = trim($_POST['guardian_phone'] ?? '');
        $parentPhone = trim($_POST['parent_phone'] ?? '');
        if ($parentPhone === '') {
            $parentPhone = $fatherPhone !== '' ? $fatherPhone : $guardianPhone;
        }
        $email = trim($_POST['email'] ?? '');

        $address = trim($_POST['address'] ?? '');
        $tempAddress = trim($_POST['temp_address'] ?? '');
        $house = trim($_POST['house'] ?? 'Sagarmatha');
        $transportRoute = trim($_POST['transport_route'] ?? '');
        $nebSymbol = trim($_POST['neb_symbol_no'] ?? '');

        $registrationNo = trim($_POST['registration_no'] ?? '');
        $previousSchool = trim($_POST['previous_school'] ?? '');
        $previousClass = trim($_POST['previous_class'] ?? '');
        $ecdType = trim($_POST['ecd_type'] ?? 'Not Applicable');
        $scholarshipInfo = trim($_POST['scholarship_info'] ?? '');
        $documentRemarks = trim($_POST['document_remarks'] ?? '');

        $docsPosted = $_POST['docs'] ?? [];
        $docsVerifiedStr = is_array($docsPosted) ? implode(', ', $docsPosted) : '';

        if ($name !== '') {
            $fieldsToUpdate = [
                'name' => $name,
                'nepali_name' => $nepaliName,
                'gender' => $gender,
                'dob_bs' => $dobBs,
                'dob_ad' => $dobAd,
                'blood_group' => $bloodGroup,
                'house' => $house,
                'father_name' => $fatherName,
                'father_phone' => $fatherPhone,
                'mother_name' => $motherName,
                'mother_phone' => $motherPhone,
                'guardian_name' => $guardianName !== '' ? $guardianName : $fatherName,
                'guardian_relation' => $guardianRelation,
                'guardian_phone' => $guardianPhone !== '' ? $guardianPhone : $parentPhone,
                'parent_phone' => $parentPhone,
                'email' => $email,
                'address' => $address,
                'transport_route' => $transportRoute,
                'neb_symbol_no' => $nebSymbol,
            ];

            $optionalFields = [
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
                'disability_status' => $disabilityStatus,
                'caste_ethnicity' => $casteEthnicity,
                'nationality' => $nationality,
                'citizenship_no' => $citizenshipNo,
                'father_occupation' => $fatherOccupation,
                'mother_occupation' => $motherOccupation,
                'temp_address' => $tempAddress,
                'registration_no' => $registrationNo,
                'previous_school' => $previousSchool,
                'previous_class' => $previousClass,
                'ecd_type' => $ecdType,
                'scholarship_info' => $scholarshipInfo,
                'documents_verified' => $docsVerifiedStr,
                'document_remarks' => $documentRemarks,
            ];

            foreach ($optionalFields as $col => $val) {
                if (!empty($studentColumns[$col])) {
                    $fieldsToUpdate[$col] = $val;
                }
            }

            try {
                $setParts = [];
                $execParams = [];
                foreach ($fieldsToUpdate as $col => $val) {
                    $setParts[] = "`{$col}` = ?";
                    $execParams[] = $val;
                }
                if (!empty($studentColumns['updated_at'])) {
                    $setParts[] = "`updated_at` = NOW()";
                }
                $execParams[] = $id;
                $execParams[] = $schoolId;

                $sql = "UPDATE students SET " . implode(', ', $setParts) . " WHERE id = ? AND school_id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($execParams);

                if (function_exists('school_log')) {
                    school_log($pdo, $schoolId, $actorId, "Updated 360 profile for student #{$id} ({$name})", 'Students');
                }
                school_flash('success', 'Student 360 profile details successfully updated.');
            } catch (\PDOException $e) {
                school_flash('error', 'Failed to update student profile: ' . $e->getMessage());
            }
        } else {
            school_flash('error', 'Student full name is required.');
        }

        school_redirect("student-profile.php?id={$id}");
    }
}

// Fetch student from database
$student = false;
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ? AND school_id = ? LIMIT 1");
    $stmt->execute([$id, $schoolId]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$student) {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE school_id = ? ORDER BY id ASC LIMIT 1");
    $stmt->execute([$schoolId]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    $id = (int)($student['id'] ?? 0);
}

if (!$student || $id <= 0) {
    school_flash('error', 'No student record found for this institution.');
    school_redirect('students.php');
}

// Fetch live attendance summary from student_attendance if available
$liveAttRate = (float)($student['attendance_rate'] ?? 0);
try {
    $attStmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_days,
            SUM(CASE WHEN status IN ('Present', 'Late') THEN 1 ELSE 0 END) AS present_days
        FROM student_attendance
        WHERE student_id = ? AND school_id = ?
    ");
    $attStmt->execute([$id, $schoolId]);
    $attRow = $attStmt->fetch(PDO::FETCH_ASSOC);
    if ($attRow && (int)($attRow['total_days'] ?? 0) > 0) {
        $liveAttRate = round(((int)$attRow['present_days'] / (int)$attRow['total_days']) * 100, 1);
    }
} catch (\PDOException $e) {}

// Fetch live due amount from fee_invoices
$liveFeeDue = (float)($student['fee_due'] ?? 0);
try {
    $dueStmt = $pdo->prepare("
        SELECT COALESCE(SUM(due_amount), 0) AS due_sum
        FROM fee_invoices
        WHERE student_id = ? AND school_id = ? AND status != 'Paid'
    ");
    $dueStmt->execute([$id, $schoolId]);
    $dueSum = (float)($dueStmt->fetch(PDO::FETCH_ASSOC)['due_sum'] ?? 0);
    if ($dueSum > $liveFeeDue) {
        $liveFeeDue = $dueSum;
    }
} catch (\PDOException $e) {}

// Fetch Fee Invoices for this student
$invoices = [];
try {
    $feeStmt = $pdo->prepare("SELECT * FROM fee_invoices WHERE student_id = ? AND school_id = ? ORDER BY id DESC");
    $feeStmt->execute([$id, $schoolId]);
    $invoices = $feeStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\PDOException $e) {}

// Fetch Marks for this student
$marks = [];
try {
    $marksStmt = $pdo->prepare("
        SELECT em.*, s.name AS subject_name, s.subject_code, s.credit_hours, e.name AS exam_name
        FROM exam_marks em
        JOIN subjects s ON s.id = em.subject_id
        LEFT JOIN exams e ON e.id = em.exam_id
        WHERE em.student_id = ? AND em.school_id = ?
        ORDER BY em.id DESC
    ");
    $marksStmt->execute([$id, $schoolId]);
    $marks = $marksStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\PDOException $e) {}

$activeDocs = array_filter(array_map('trim', explode(',', (string)($student['documents_verified'] ?? ''))));

$docOptions = [
    'birth_cert' => 'Birth Registration Certificate (जन्मदर्ता)',
    'transfer_cert' => 'Previous School Transfer Certificate',
    'marksheet' => 'Previous Academic Marksheet',
    'student_photo' => 'Student Photograph',
    'guardian_contact' => 'Parent / Guardian Contact Details',
    'disability_cert' => 'Disability Certificate (यदि लागू हो)'
];

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full space-y-6">
      
      <!-- Back Navigation & Top Actions -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <a href="students.php" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 transition-colors shadow-2xs">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
          </a>
          <div>
            <div class="flex items-center gap-2 flex-wrap">
              <h1 class="text-xl font-black text-slate-900 tracking-tight"><?php echo htmlspecialchars($student['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h1>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <?php echo htmlspecialchars($student['status'] ?? 'Active', ENT_QUOTES, 'UTF-8'); ?>
              </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
              NEB Symbol No: <strong class="text-slate-700 font-mono"><?php echo htmlspecialchars($student['neb_symbol_no'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></strong>
              • Roll #<?php echo htmlspecialchars($student['roll_no'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
              • <?php echo htmlspecialchars(trim(($student['class_name'] ?? '') . (!empty($student['section_name']) ? ' - ' . $student['section_name'] : '')), ENT_QUOTES, 'UTF-8'); ?>
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
          <a href="report-card.php?id=<?php echo (int)$id; ?>" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
            <span>Print NEB Card</span>
          </a>
          <a href="fee-collection.php?studentId=<?php echo (int)$id; ?>" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="credit-card" class="w-4 h-4"></i>
            <span>Collect Fee</span>
          </a>
        </div>
      </div>

      <!-- Quick Metrics Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="text-[11px] font-bold text-slate-400 uppercase">Cumulative GPA</div>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo htmlspecialchars($student['gpa'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></div>
          <p class="text-[11px] text-slate-500 mt-1">Academic Session: <?php echo htmlspecialchars($student['admission_year'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="text-[11px] font-bold text-slate-400 uppercase">Attendance Rate</div>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo number_format($liveAttRate, 1); ?>%</div>
          <p class="text-[11px] <?php echo $liveAttRate >= 75 ? 'text-emerald-600' : 'text-rose-600'; ?> font-semibold mt-1">
            <?php echo $liveAttRate >= 75 ? 'NEB 75% Cutoff Compliant' : 'Below 75% Attendance Threshold'; ?>
          </p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="text-[11px] font-bold text-slate-400 uppercase">Fee Clearance</div>
          <div class="text-2xl font-black <?php echo ($liveFeeDue <= 0 && ($student['fee_status'] ?? 'Paid') === 'Paid') ? 'text-emerald-600' : 'text-rose-600'; ?> mt-1">
            रू <?php echo number_format($liveFeeDue); ?> Due
          </div>
          <p class="text-[11px] text-slate-500 mt-1">Status: <?php echo htmlspecialchars($student['fee_status'] ?? 'Paid', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="text-[11px] font-bold text-slate-400 uppercase">House & Transport</div>
          <div class="text-base font-bold text-slate-800 mt-1"><?php echo htmlspecialchars($student['house'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></div>
          <p class="text-[11px] text-slate-500 mt-0.5 truncate"><?php echo htmlspecialchars($student['transport_route'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
      </div>

      <!-- Main Profile & Edit Form Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left: Student Info Card -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-6 h-fit">
          <div class="text-center space-y-2">
            <?php $avatarUrl = !empty($student['photo_path']) ? $student['photo_path'] : ($student['photo'] ?? 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=150'); ?>
            <img src="<?php echo htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($student['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-24 h-24 rounded-2xl object-cover mx-auto ring-4 ring-orange-50 border border-slate-200">
            <h2 class="text-lg font-black text-slate-900"><?php echo htmlspecialchars($student['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h2>
            <p class="text-xs text-slate-400 font-mono"><?php echo htmlspecialchars($student['student_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
          </div>

          <div class="space-y-2.5 pt-4 border-t border-slate-100 text-xs">
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Nepali Name:</span>
              <span class="font-bold text-slate-700"><?php echo htmlspecialchars($student['nepali_name'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Gender:</span>
              <span class="font-bold text-slate-700"><?php echo htmlspecialchars($student['gender'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">DOB (BS / AD):</span>
              <span class="font-bold text-slate-700"><?php echo htmlspecialchars(($student['dob_bs'] ?? '-') . ' / ' . ($student['dob_ad'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Blood Group:</span>
              <span class="font-bold text-slate-700"><?php echo htmlspecialchars($student['blood_group'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Citizenship / ID:</span>
              <span class="font-mono font-semibold text-slate-700"><?php echo htmlspecialchars($student['citizenship_no'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Caste / Nationality:</span>
              <span class="font-semibold text-slate-700"><?php echo htmlspecialchars(implode(' • ', array_filter([$student['caste_ethnicity'] ?? '', $student['nationality'] ?? ''])) ?: '-', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Disability Status:</span>
              <span class="font-semibold text-slate-700"><?php echo htmlspecialchars($student['disability_status'] ?? 'None', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Admission / Reg No:</span>
              <span class="font-mono font-bold text-slate-700"><?php echo htmlspecialchars(($student['admission_no'] ?? '-') . (!empty($student['registration_no']) ? ' / ' . $student['registration_no'] : ''), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Father:</span>
              <span class="font-semibold text-slate-800 text-right"><?php echo htmlspecialchars($student['father_name'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Mother:</span>
              <span class="font-semibold text-slate-800 text-right"><?php echo htmlspecialchars($student['mother_name'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Guardian:</span>
              <span class="font-semibold text-slate-800 text-right"><?php echo htmlspecialchars(implode(' ', array_filter([$student['guardian_name'] ?? '', !empty($student['guardian_relation']) ? '(' . $student['guardian_relation'] . ')' : ''])) ?: '-', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Primary Phone:</span>
              <span class="font-bold text-[#E8752F]"><?php echo htmlspecialchars($student['parent_phone'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Permanent Address:</span>
              <span class="font-medium text-slate-700 text-right max-w-[180px]"><?php echo htmlspecialchars($student['address'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="flex justify-between py-1">
              <span class="text-slate-400">Temporary Address:</span>
              <span class="font-medium text-slate-700 text-right max-w-[180px]"><?php echo htmlspecialchars($student['temp_address'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
          </div>
        </div>

        <!-- Right: Edit Form, Marks & Invoices -->
        <div class="lg:col-span-2 space-y-6">
          
          <!-- Update Particulars Form -->
          <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
            <h3 class="text-sm font-bold text-slate-900 mb-4 pb-2 border-b border-slate-100 flex items-center justify-between">
              <span>Edit Student Particulars (Personal, Family, Address & Academic)</span>
              <span class="text-[11px] text-slate-400 font-normal">Live MySQL Sync</span>
            </h3>

            <form method="POST" action="student-profile.php?id=<?php echo (int)$id; ?>" class="space-y-5 text-xs">
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
              <input type="hidden" name="action" value="update_profile">

              <!-- Personal & Identity -->
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">First Name</label>
                  <input type="text" name="first_name" value="<?php echo htmlspecialchars($student['first_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Middle Name</label>
                  <input type="text" name="middle_name" value="<?php echo htmlspecialchars($student['middle_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Last Name</label>
                  <input type="text" name="last_name" value="<?php echo htmlspecialchars($student['last_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Full Name (English) *</label>
                  <input type="text" name="name" value="<?php echo htmlspecialchars($student['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">विद्यार्थीको पूरा नाम (नेपालीमा)</label>
                  <input type="text" name="nepali_name" value="<?php echo htmlspecialchars($student['nepali_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Gender</label>
                  <select name="gender" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                    <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                      <option value="<?php echo $g; ?>" <?php echo (($student['gender'] ?? 'Male') === $g) ? 'selected' : ''; ?>><?php echo $g; ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Date of Birth (BS)</label>
                  <input type="text" name="dob_bs" value="<?php echo htmlspecialchars($student['dob_bs'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Date of Birth (AD)</label>
                  <input type="date" name="dob_ad" value="<?php echo htmlspecialchars($student['dob_ad'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Blood Group</label>
                  <select name="blood_group" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                    <?php foreach (['A+', 'B+', 'O+', 'AB+', 'A-', 'B-', 'O-', 'AB-'] as $bg): ?>
                      <option value="<?php echo $bg; ?>" <?php echo (($student['blood_group'] ?? '') === $bg) ? 'selected' : ''; ?>><?php echo $bg; ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Citizenship / National ID No.</label>
                  <input type="text" name="citizenship_no" value="<?php echo htmlspecialchars($student['citizenship_no'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Caste / Ethnicity</label>
                  <input type="text" name="caste_ethnicity" value="<?php echo htmlspecialchars($student['caste_ethnicity'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Nationality & Disability</label>
                  <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="nationality" value="<?php echo htmlspecialchars($student['nationality'] ?? 'Nepali', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-2.5 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                    <input type="text" name="disability_status" value="<?php echo htmlspecialchars($student['disability_status'] ?? 'None', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-2.5 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                  </div>
                </div>
              </div>

              <!-- Family & Guardian -->
              <div class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Father's Name</label>
                  <input type="text" name="father_name" value="<?php echo htmlspecialchars($student['father_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Father Contact</label>
                  <input type="text" name="father_phone" value="<?php echo htmlspecialchars($student['father_phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Father Occupation</label>
                  <input type="text" name="father_occupation" value="<?php echo htmlspecialchars($student['father_occupation'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Mother's Name</label>
                  <input type="text" name="mother_name" value="<?php echo htmlspecialchars($student['mother_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Mother Contact</label>
                  <input type="text" name="mother_phone" value="<?php echo htmlspecialchars($student['mother_phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Mother Occupation</label>
                  <input type="text" name="mother_occupation" value="<?php echo htmlspecialchars($student['mother_occupation'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Guardian Name & Relation</label>
                  <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="guardian_name" value="<?php echo htmlspecialchars($student['guardian_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Guardian" class="w-full px-2.5 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                    <input type="text" name="guardian_relation" value="<?php echo htmlspecialchars($student['guardian_relation'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Relation" class="w-full px-2.5 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                  </div>
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Primary / SMS Phone *</label>
                  <input type="text" name="parent_phone" value="<?php echo htmlspecialchars($student['parent_phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Email</label>
                  <input type="email" name="email" value="<?php echo htmlspecialchars($student['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
              </div>

              <!-- Address & Academic -->
              <div class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                  <label class="block font-semibold text-slate-700 mb-1">Permanent Residential Address</label>
                  <input type="text" name="address" value="<?php echo htmlspecialchars($student['address'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">NEB Symbol No</label>
                  <input type="text" name="neb_symbol_no" value="<?php echo htmlspecialchars($student['neb_symbol_no'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#E8752F]">
                </div>

                <div class="sm:col-span-2">
                  <label class="block font-semibold text-slate-700 mb-1">Temporary Address</label>
                  <input type="text" name="temp_address" value="<?php echo htmlspecialchars($student['temp_address'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Registration No.</label>
                  <input type="text" name="registration_no" value="<?php echo htmlspecialchars($student['registration_no'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">House</label>
                  <select name="house" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                    <?php foreach (['Sagarmatha', 'Annapurna', 'Machhapuchhre', 'Lhotse'] as $h): ?>
                      <option value="<?php echo $h; ?>" <?php echo (($student['house'] ?? '') === $h) ? 'selected' : ''; ?>><?php echo $h; ?> House</option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Previous School</label>
                  <input type="text" name="previous_school" value="<?php echo htmlspecialchars($student['previous_school'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Previous Class</label>
                  <input type="text" name="previous_class" value="<?php echo htmlspecialchars($student['previous_class'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">ECD Type</label>
                  <input type="text" name="ecd_type" value="<?php echo htmlspecialchars($student['ecd_type'] ?? 'Not Applicable', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Scholarship Info</label>
                  <input type="text" name="scholarship_info" value="<?php echo htmlspecialchars($student['scholarship_info'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Transport Route</label>
                  <input type="text" name="transport_route" value="<?php echo htmlspecialchars($student['transport_route'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
              </div>

              <!-- Documents Checklist -->
              <div class="pt-3 border-t border-slate-100 space-y-2">
                <label class="block font-semibold text-slate-700">Verified Admission Documents</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                  <?php foreach ($docOptions as $dKey => $dLabel): ?>
                    <label class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200/70 cursor-pointer">
                      <input type="checkbox" name="docs[]" value="<?php echo htmlspecialchars($dKey, ENT_QUOTES, 'UTF-8'); ?>" <?php echo in_array($dKey, $activeDocs, true) ? 'checked' : ''; ?> class="rounded border-slate-300 text-[#E8752F] focus:ring-[#E8752F]">
                      <span class="text-slate-700 font-medium"><?php echo htmlspecialchars($dLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
                <div class="pt-2">
                  <label class="block font-semibold text-slate-700 mb-1">Document / Verification Remarks</label>
                  <input type="text" name="document_remarks" value="<?php echo htmlspecialchars($student['document_remarks'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
              </div>

              <div class="flex items-center justify-end gap-2 pt-2">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#E8752F] text-white font-bold hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-1.5">
                  <i data-lucide="save" class="w-4 h-4"></i>
                  <span>Save Changes</span>
                </button>
              </div>
            </form>
          </div>

          <!-- Examination Marks History -->
          <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
            <h3 class="text-sm font-bold text-slate-900 mb-4 pb-2 border-b border-slate-100 flex items-center justify-between">
              <span>Examination Marks & Grades</span>
              <a href="marks-entry.php" class="text-xs text-[#E8752F] hover:underline font-semibold">Enter Marks →</a>
            </h3>
            <div class="overflow-x-auto">
              <table class="w-full text-left text-xs">
                <thead>
                  <tr class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-100">
                    <th class="py-2.5 px-3">Subject</th>
                    <th class="py-2.5 px-3">Exam</th>
                    <th class="py-2.5 px-3">Theory</th>
                    <th class="py-2.5 px-3">Practical</th>
                    <th class="py-2.5 px-3">Total</th>
                    <th class="py-2.5 px-3">Grade / GPA</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  <?php if (!empty($marks)): ?>
                    <?php foreach ($marks as $m): ?>
                      <tr>
                        <td class="py-2.5 px-3 font-semibold text-slate-800"><?php echo htmlspecialchars($m['subject_name'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="py-2.5 px-3 text-slate-600"><?php echo htmlspecialchars($m['exam_name'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="py-2.5 px-3"><?php echo htmlspecialchars((string)($m['theory_marks'] ?? 0), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="py-2.5 px-3"><?php echo htmlspecialchars((string)($m['practical_marks'] ?? 0), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="py-2.5 px-3 font-bold text-slate-900"><?php echo htmlspecialchars((string)($m['total_marks'] ?? 0), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="py-2.5 px-3 font-bold text-emerald-700"><?php echo htmlspecialchars(($m['grade'] ?? '-') . ' (' . ($m['grade_point'] ?? '-') . ')', ENT_QUOTES, 'UTF-8'); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <tr><td colspan="6" class="py-4 text-center text-slate-400">No exam marks recorded yet.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Fee Invoices History -->
          <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
            <h3 class="text-sm font-bold text-slate-900 mb-4 pb-2 border-b border-slate-100 flex items-center justify-between">
              <span>Fee Settlement History</span>
              <a href="fee-collection.php?studentId=<?php echo (int)$id; ?>" class="text-xs text-emerald-600 hover:underline font-semibold">+ Collect Fee</a>
            </h3>

            <div class="overflow-x-auto">
              <table class="w-full text-left text-xs">
                <thead>
                  <tr class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-100">
                    <th class="py-2.5 px-3">Invoice No</th>
                    <th class="py-2.5 px-3">Quarter</th>
                    <th class="py-2.5 px-3">Net Payable</th>
                    <th class="py-2.5 px-3">Paid Amount</th>
                    <th class="py-2.5 px-3">Status</th>
                    <th class="py-2.5 px-3 text-right">Receipt</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  <?php if (!empty($invoices)): ?>
                    <?php foreach ($invoices as $inv): ?>
                      <tr>
                        <td class="py-2.5 px-3 font-mono font-bold"><?php echo htmlspecialchars($inv['invoice_no'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="py-2.5 px-3"><?php echo htmlspecialchars($inv['quarter'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="py-2.5 px-3 font-semibold">रू <?php echo number_format((float)($inv['net_payable'] ?? 0)); ?></td>
                        <td class="py-2.5 px-3 text-emerald-600 font-bold">रू <?php echo number_format((float)($inv['paid_amount'] ?? 0)); ?></td>
                        <td class="py-2.5 px-3">
                          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo (($inv['status'] ?? '') === 'Paid') ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'; ?>">
                            <?php echo htmlspecialchars($inv['status'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                          </span>
                        </td>
                        <td class="py-2.5 px-3 text-right">
                          <a href="fee-receipt.php?invoiceNo=<?php echo urlencode((string)($inv['invoice_no'] ?? '')); ?>" class="p-1 rounded text-slate-400 hover:text-slate-800">
                            <i data-lucide="printer" class="w-4 h-4 inline"></i>
                          </a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <tr><td colspan="6" class="py-4 text-center text-slate-400">No invoice records logged.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

        </div>

      </div>

    </div>
<?php require_once 'includes/footer.php'; ?>