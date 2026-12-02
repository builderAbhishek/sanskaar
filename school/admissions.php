<?php
// school/admissions.php - Stepwise 5-Step Student Admission Form with Database Persistence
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
$activeNav = 'admissions';
$pageTitle = 'New Admission';
$breadcrumb = 'Academics';

$actorId = (int)($_SESSION['staff_id'] ?? ($_SESSION['manager_id'] ?? 0));

// Fetch active school details
$school = [];
try {
    $schStmt = $pdo->prepare("SELECT id, name, school_code, city, province FROM schools WHERE id = ? LIMIT 1");
    $schStmt->execute([$schoolId]);
    $school = $schStmt->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (\PDOException $e) {}

$schoolCodeClean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $school['school_code'] ?? ($_SESSION['school_code'] ?? 'SCH')));
if ($schoolCodeClean === '') {
    $schoolCodeClean = 'SCH';
}

// Handle Admission Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        school_flash('error', 'Security validation failed (Invalid CSRF).');
        school_redirect('admissions.php');
    }

    // 1. Personal Details
    $firstName = trim($_POST['first_name'] ?? '');
    $middleName = trim($_POST['middle_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $fullNameEn = trim($_POST['name'] ?? '');
    if ($fullNameEn === '') {
        $fullNameEn = trim(implode(' ', array_filter([$firstName, $middleName, $lastName])));
    }
    $nepaliName = trim($_POST['nepali_name'] ?? '');
    $gender = trim($_POST['gender'] ?? 'Male');
    $dobBs = trim($_POST['dob_bs'] ?? '');
    $dobAd = trim($_POST['dob_ad'] ?? date('Y-m-d'));
    $bloodGroup = trim($_POST['blood_group'] ?? 'A+');
    $disabilityStatus = trim($_POST['disability_status'] ?? 'None');
    $casteEthnicity = trim($_POST['caste_ethnicity'] ?? '');
    $nationality = trim($_POST['nationality'] ?? 'Nepali');
    $citizenshipNo = trim($_POST['citizenship_no'] ?? '');

    // 2. Family Details
    $fatherName = trim($_POST['father_name'] ?? '');
    $fatherPhone = trim($_POST['father_phone'] ?? '');
    $fatherOccupation = trim($_POST['father_occupation'] ?? '');
    $motherName = trim($_POST['mother_name'] ?? '');
    $motherPhone = trim($_POST['mother_phone'] ?? '');
    $motherOccupation = trim($_POST['mother_occupation'] ?? '');
    $guardianName = trim($_POST['guardian_name'] ?? '');
    $guardianRelation = trim($_POST['guardian_relation'] ?? '');
    $guardianPhone = trim($_POST['guardian_phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    $primaryPhone = trim($_POST['parent_phone'] ?? '');
    if ($primaryPhone === '') {
        $primaryPhone = $fatherPhone !== '' ? $fatherPhone : ($guardianPhone !== '' ? $guardianPhone : $motherPhone);
    }
    $effectiveGuardianName = $guardianName !== '' ? $guardianName : ($fatherName !== '' ? $fatherName : $motherName);

    // 3. Address Details (Permanent & Temporary)
    $permProvince = trim($_POST['perm_province'] ?? 'Bagmati Province');
    $permDistrict = trim($_POST['perm_district'] ?? '');
    $permMunicipality = trim($_POST['perm_municipality'] ?? '');
    $permWard = trim($_POST['perm_ward'] ?? '');
    $permTole = trim($_POST['perm_tole'] ?? '');
    $permHouseNo = trim($_POST['perm_house_no'] ?? '');

    $sameAsPerm = !empty($_POST['same_as_permanent']);
    if ($sameAsPerm) {
        $tempProvince = $permProvince;
        $tempDistrict = $permDistrict;
        $tempMunicipality = $permMunicipality;
        $tempWard = $permWard;
        $tempTole = $permTole;
        $tempHouseNo = $permHouseNo;
    } else {
        $tempProvince = trim($_POST['temp_province'] ?? '');
        $tempDistrict = trim($_POST['temp_district'] ?? '');
        $tempMunicipality = trim($_POST['temp_municipality'] ?? '');
        $tempWard = trim($_POST['temp_ward'] ?? '');
        $tempTole = trim($_POST['temp_tole'] ?? '');
        $tempHouseNo = trim($_POST['temp_house_no'] ?? '');
    }

    $permAddress = implode(', ', array_filter([
        $permHouseNo !== '' ? "House #{$permHouseNo}" : '',
        $permTole,
        $permWard !== '' ? "Ward {$permWard}" : '',
        $permMunicipality,
        $permDistrict,
        $permProvince
    ]));

    $tempAddress = implode(', ', array_filter([
        $tempHouseNo !== '' ? "House #{$tempHouseNo}" : '',
        $tempTole,
        $tempWard !== '' ? "Ward {$tempWard}" : '',
        $tempMunicipality,
        $tempDistrict,
        $tempProvince
    ]));

    // 4. Academic / Admission Details
    $academicYear = trim($_POST['admission_year'] ?? '2083-84 BS');
    $admissionDate = trim($_POST['admission_date'] ?? date('Y-m-d'));
    $customAdmissionNo = trim($_POST['admission_no'] ?? '');
    $registrationNo = trim($_POST['registration_no'] ?? '');
    $className = trim($_POST['class_name'] ?? 'Class 10 (SEE)');
    $sectionName = trim($_POST['section_name'] ?? 'A');
    $customRollNo = trim($_POST['roll_no'] ?? '');
    $previousSchool = trim($_POST['previous_school'] ?? '');
    $previousClass = trim($_POST['previous_class'] ?? '');
    $ecdType = trim($_POST['ecd_type'] ?? 'Not Applicable');
    $scholarshipInfo = trim($_POST['scholarship_info'] ?? 'None');
    $studentEnrollmentType = trim($_POST['student_enrollment_type'] ?? 'New');
    $house = trim($_POST['house'] ?? 'Sagarmatha');
    $transportRoute = trim($_POST['transport_route'] ?? 'Self / Walk');

    // 5. Documents & Verification
    $docsSubmitted = $_POST['docs'] ?? [];
    if (!is_array($docsSubmitted)) {
        $docsSubmitted = [];
    }
    $docRemarks = trim($_POST['doc_remarks'] ?? '');
    $verificationConfirmed = !empty($_POST['verify_documents']);

    // Map enrollment type to allowed enum in students.status if needed
    $dbStatus = match ($studentEnrollmentType) {
        'Transferred' => 'Transferred',
        'Inactive' => 'Inactive',
        default => 'Active'
    };

    // Handle optional Student Photo upload
    $photoPath = null;
    $photoUrl = 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=150';
    if (!empty($_FILES['student_photo']['name']) && ($_FILES['student_photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES['student_photo']['name'], PATHINFO_EXTENSION));
        $maxBytes = 2 * 1024 * 1024; // 2MB
        if (in_array($ext, $allowedExt, true) && (int)$_FILES['student_photo']['size'] <= $maxBytes) {
            $uploadDir = __DIR__ . '/uploads/students';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $fileName = 'stu_' . $schoolId . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
            $targetFile = $uploadDir . '/' . $fileName;
            if (move_uploaded_file($_FILES['student_photo']['tmp_name'], $targetFile)) {
                $photoPath = 'uploads/students/' . $fileName;
                $photoUrl = $photoPath;
            }
        }
    }

    if ($fullNameEn === '' || $primaryPhone === '') {
        school_flash('error', 'Please fill in mandatory fields: Student Name and Primary Contact Number.');
    } elseif (!$verificationConfirmed) {
        school_flash('error', 'Please verify and confirm the document checklist in Step 5 before completing admission.');
    } else {
        try {
            // Find class_id
            $classStmt = $pdo->prepare("SELECT id FROM classes WHERE school_id = ? AND name = ? LIMIT 1");
            $classStmt->execute([$schoolId, $className]);
            $cRow = $classStmt->fetch(PDO::FETCH_ASSOC);
            $classId = $cRow ? (int)$cRow['id'] : 1;

            // Find section_id
            $secStmt = $pdo->prepare("SELECT id FROM sections WHERE school_id = ? AND class_id = ? AND name LIKE ? LIMIT 1");
            $secStmt->execute([$schoolId, $classId, "%$sectionName%"]);
            $sRow = $secStmt->fetch(PDO::FETCH_ASSOC);
            $sectionId = $sRow ? (int)$sRow['id'] : null;

            // Next roll number
            if ($customRollNo !== '') {
                $nextRoll = $customRollNo;
            } else {
                $rollStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM students WHERE school_id = ? AND class_id = ?");
                $rollStmt->execute([$schoolId, $classId]);
                $nextRoll = str_pad((string)((int)($rollStmt->fetch()['cnt'] ?? 0) + 1), 2, '0', STR_PAD_LEFT);
            }

            // Next sequential ID & codes
            $idStmt = $pdo->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM students");
            $newId = (int)($idStmt->fetch()['next_id'] ?? 1);

            $studentCode = $schoolCodeClean . '-2083-' . str_pad((string)$newId, 3, '0', STR_PAD_LEFT);
            $admissionNo = $customAdmissionNo !== '' ? $customAdmissionNo : ('ADM-2083-' . (1000 + $newId));
            $symbolNo = "27014" . str_pad((string)$newId, 3, '0', STR_PAD_LEFT) . "A";

            $dobAdValid = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dobAd) ? $dobAd : null;

            // Generate secure unique initial student password
            $tempPassword = 'Stu!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
            $defaultPass = password_hash($tempPassword, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO students (
                    school_id, student_code, login_id, roll_no, name, nepali_name, gender,
                    class_id, section_id, class_name, section_name,
                    admission_no, admission_year, admission_date,
                    dob_bs, dob_ad, date_of_birth, date_of_birth_local,
                    blood_group, house,
                    father_name, father_phone, mother_name, mother_phone,
                    guardian_name, guardian_relation, guardian_phone, parent_phone,
                    email, password_hash, must_change_password,
                    address, transport_route, attendance_rate, fee_status, fee_due,
                    gpa, neb_symbol_no, status, photo_path, photo
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, 1,
                    ?, ?, 100.00, 'Paid', 0.00,
                    '4.00', ?, ?, ?, ?
                )
            ");

            $stmt->execute([
                $schoolId, $studentCode, $studentCode, $nextRoll, $fullNameEn, $nepaliName, $gender,
                $classId, $sectionId, $className, $sectionName,
                $admissionNo, $academicYear, preg_match('/^\d{4}-\d{2}-\d{2}$/', $admissionDate) ? $admissionDate : date('Y-m-d'),
                $dobBs, $dobAd, $dobAdValid, $dobBs,
                $bloodGroup, $house,
                $fatherName, $fatherPhone, $motherName, $motherPhone,
                $effectiveGuardianName, $guardianRelation, $guardianPhone ?: $primaryPhone, $primaryPhone,
                $email, $defaultPass,
                $permAddress, $transportRoute, $symbolNo, $dbStatus, $photoPath, $photoUrl
            ]);

            $docsSummary = !empty($docsSubmitted) ? implode(', ', $docsSubmitted) : 'None selected';
            $auditMeta = "Enrolled {$fullNameEn} ({$studentCode}, Adm: {$admissionNo}) | Type: {$studentEnrollmentType} | Citizenship/ID: {$citizenshipNo} | Disability: {$disabilityStatus} | Caste: {$casteEthnicity} | Father Occ: {$fatherOccupation} | Mother Occ: {$motherOccupation} | Temp Addr: {$tempAddress} | Reg No: {$registrationNo} | Prev: {$previousSchool} ({$previousClass}) | ECD: {$ecdType} | Scholarship: {$scholarshipInfo} | Docs: {$docsSummary}" . ($docRemarks !== '' ? " | Remarks: {$docRemarks}" : '');

            school_log($pdo, $schoolId, $actorId, mb_substr($auditMeta, 0, 250), 'Admissions');

            $_SESSION['new_student_credentials'] = [
                'name' => $fullNameEn,
                'student_code' => $studentCode,
                'admission_no' => $admissionNo,
                'class' => $className . ' (' . $sectionName . ')',
                'email' => $email,
                'parent_phone' => $primaryPhone,
                'initial_password' => $tempPassword
            ];

            school_flash('success', "Admission successfully completed! Student registered as $studentCode (Roll #$nextRoll).");
            school_redirect('students.php');

        } catch (\PDOException $e) {
            if ($e->getCode() == 23000 || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062)) {
                school_flash('error', "Admission could not be processed: Duplicate student code or admission number.");
            } else {
                school_flash('error', "Database error during admission: " . $e->getMessage());
            }
        }
    }
}

// Fetch available classes for dropdown
$availableClasses = [];
try {
    $classesStmt = $pdo->prepare("SELECT DISTINCT name, numeric_order FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
    $classesStmt->execute([$schoolId]);
    $availableClasses = $classesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\PDOException $e) {}

$nepalProvinces = [
    'Koshi Province',
    'Madhesh Province',
    'Bagmati Province',
    'Gandaki Province',
    'Lumbini Province',
    'Karnali Province',
    'Sudurpashchim Province'
];

$requiredDocumentsList = [
    'birth_cert' => 'Birth Registration Certificate (जन्मदर्ता)',
    'transfer_cert' => 'Previous School Transfer Certificate (यदि लागू हो)',
    'marksheet' => 'Previous Academic Marksheet (यदि लागू हो)',
    'student_photo' => 'Student Photograph (विद्यार्थीको फोटो)',
    'guardian_contact' => 'Parent / Guardian Contact Details (अभिभावक सम्पर्क विवरण)',
    'disability_cert' => 'Disability Certificate (दिव्यांगता प्रमाणपत्र — यदि लागू हो)'
];

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-5xl mx-auto w-full space-y-6">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Student Admission Desk (5-Step Wizard)</h1>
          <p class="text-xs text-slate-500 mt-1">
            <?php echo htmlspecialchars($school['name'] ?? ($_SESSION['school_name'] ?? 'School ERP'), ENT_QUOTES, 'UTF-8'); ?>
            • Code: <?php echo htmlspecialchars($school['school_code'] ?? ($_SESSION['school_code'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?>
          </p>
        </div>
        <a href="students.php" class="px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5 self-start">
          <i data-lucide="arrow-left" class="w-4 h-4 text-slate-400"></i>
          <span>View Student Directory</span>
        </a>
      </div>

      <!-- 5-Step Stepper Bar -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs overflow-x-auto">
        <div class="flex items-center justify-between min-w-[640px] gap-2 text-xs">
          <button type="button" onclick="goToStep(1)" data-step-tab="1" class="step-tab flex items-center gap-2 px-3 py-2 rounded-xl font-bold bg-[#E8752F] text-white transition-all">
            <span class="w-5 h-5 rounded-full bg-white/20 flex items-center justify-center text-[11px]">1</span>
            <span>Personal Details</span>
          </button>
          <div class="h-px flex-1 bg-slate-200"></div>
          <button type="button" onclick="goToStep(2)" data-step-tab="2" class="step-tab flex items-center gap-2 px-3 py-2 rounded-xl font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200/70 transition-all">
            <span class="w-5 h-5 rounded-full bg-slate-200 flex items-center justify-center text-[11px]">2</span>
            <span>Family Details</span>
          </button>
          <div class="h-px flex-1 bg-slate-200"></div>
          <button type="button" onclick="goToStep(3)" data-step-tab="3" class="step-tab flex items-center gap-2 px-3 py-2 rounded-xl font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200/70 transition-all">
            <span class="w-5 h-5 rounded-full bg-slate-200 flex items-center justify-center text-[11px]">3</span>
            <span>Address Details</span>
          </button>
          <div class="h-px flex-1 bg-slate-200"></div>
          <button type="button" onclick="goToStep(4)" data-step-tab="4" class="step-tab flex items-center gap-2 px-3 py-2 rounded-xl font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200/70 transition-all">
            <span class="w-5 h-5 rounded-full bg-slate-200 flex items-center justify-center text-[11px]">4</span>
            <span>Academic & Admission</span>
          </button>
          <div class="h-px flex-1 bg-slate-200"></div>
          <button type="button" onclick="goToStep(5)" data-step-tab="5" class="step-tab flex items-center gap-2 px-3 py-2 rounded-xl font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200/70 transition-all">
            <span class="w-5 h-5 rounded-full bg-slate-200 flex items-center justify-center text-[11px]">5</span>
            <span>Documents</span>
          </button>
        </div>
      </div>

      <!-- Multi-Step Admission Form -->
      <form method="POST" action="admissions.php" enctype="multipart/form-data" id="admissionWizardForm" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="action" value="admit_student">

        <!-- STEP 1: PERSONAL INFORMATION -->
        <div id="step-1" class="wizard-step bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
          <div class="pb-3 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
              <span class="w-6 h-6 rounded-full bg-orange-100 text-[#E8752F] flex items-center justify-center font-bold text-xs">1</span>
              <span>Personal Information (व्यक्तिगत विवरण)</span>
            </h3>
            <span class="text-[11px] font-semibold text-slate-400">Step 1 of 5</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">First Name (पहिलो नाम) *</label>
              <input type="text" id="first_name" name="first_name" required oninput="syncFullName()" placeholder="e.g. Suman" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Middle Name (बीचको नाम)</label>
              <input type="text" id="middle_name" name="middle_name" oninput="syncFullName()" placeholder="e.g. Prasad" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Last Name (थर / उपनाम) *</label>
              <input type="text" id="last_name" name="last_name" required oninput="syncFullName()" placeholder="e.g. Bhattarai" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>

            <div class="sm:col-span-2">
              <label class="block font-semibold text-slate-700 mb-1">Full Name in English *</label>
              <input type="text" id="full_name_en" name="name" required placeholder="e.g. Suman Prasad Bhattarai" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Full Name in Nepali (नेपालीमा पूरा नाम)</label>
              <input type="text" name="nepali_name" placeholder="उदा. सुमन प्रसाद भट्टराई" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Gender *</label>
              <select name="gender" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="Male">Male (पुरुष / छात्र)</option>
                <option value="Female">Female (महिला / छात्रा)</option>
                <option value="Other">Other (अन्य)</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Date of Birth (BS — वि.सं.) *</label>
              <input type="text" name="dob_bs" required placeholder="YYYY-MM-DD (e.g. 2068-04-12)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Date of Birth (AD — ई.सं.)</label>
              <input type="date" name="dob_ad" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Disability Status (दिव्यांगताको अवस्था)</label>
              <select name="disability_status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="None">None (सामान्य)</option>
                <option value="Physical">Physical (शारीरिक)</option>
                <option value="Visual">Visual (दृष्टि सम्बन्धी)</option>
                <option value="Hearing">Hearing (श्रवण सम्बन्धी)</option>
                <option value="Speech / Intellectual">Speech / Intellectual</option>
                <option value="Multiple">Multiple (बहु-अपाङ्गता)</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Caste / Ethnicity (जात / जनजाति)</label>
              <input type="text" name="caste_ethnicity" placeholder="e.g. Brahmin / Chhetri / Janajati / Dalit" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Nationality (राष्ट्रियता)</label>
              <input type="text" name="nationality" value="Nepali" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Citizenship / National ID No.</label>
              <input type="text" name="citizenship_no" placeholder="Birth Reg. / Citizenship / National ID" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Blood Group</label>
              <select name="blood_group" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="A+">A+</option>
                <option value="B+">B+</option>
                <option value="O+">O+</option>
                <option value="AB+">AB+</option>
                <option value="A-">A-</option>
                <option value="B-">B-</option>
                <option value="O-">O-</option>
                <option value="AB-">AB-</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Student Photo (विद्यार्थीको फोटो)</label>
              <input type="file" name="student_photo" accept="image/jpeg,image/png,image/webp" class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-[11px] file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:bg-orange-100 file:text-[#E8752F] file:font-semibold">
            </div>
          </div>

          <div class="pt-4 border-t border-slate-100 flex justify-end">
            <button type="button" onclick="nextStep(1)" class="px-5 py-2.5 rounded-xl bg-[#E8752F] text-white text-xs font-bold hover:bg-[#D46320] transition-colors flex items-center gap-1.5">
              <span>Next: Family Details</span>
              <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
          </div>
        </div>

        <!-- STEP 2: FAMILY INFORMATION -->
        <div id="step-2" class="wizard-step hidden bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
          <div class="pb-3 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
              <span class="w-6 h-6 rounded-full bg-orange-100 text-[#E8752F] flex items-center justify-center font-bold text-xs">2</span>
              <span>Family Information (पारिवारिक विवरण)</span>
            </h3>
            <span class="text-[11px] font-semibold text-slate-400">Step 2 of 5</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Father's Full Name (बुबाको नाम) *</label>
              <input type="text" name="father_name" required placeholder="e.g. Ramesh Bhattarai" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Father Contact / Mobile *</label>
              <input type="text" name="father_phone" required placeholder="+977 98XXXXXXXX" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Father's Occupation (बुबाको पेशा)</label>
              <input type="text" name="father_occupation" placeholder="e.g. Business / Agriculture / Service" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Mother's Full Name (आमाको नाम)</label>
              <input type="text" name="mother_name" placeholder="e.g. Gita Bhattarai" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Mother Contact / Mobile</label>
              <input type="text" name="mother_phone" placeholder="+977 98XXXXXXXX" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Mother's Occupation (आमाको पेशा)</label>
              <input type="text" name="mother_occupation" placeholder="e.g. Homemaker / Teacher / Business" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Guardian Name (अभिभावकको नाम)</label>
              <input type="text" name="guardian_name" placeholder="If different from father" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Guardian Relation (विद्यार्थीसँग नाता)</label>
              <input type="text" name="guardian_relation" placeholder="e.g. Father / Grandfather / Uncle" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Guardian Contact (अभिभावक फोन)</label>
              <input type="text" name="guardian_phone" placeholder="+977 98XXXXXXXX" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Primary SMS Alert Number *</label>
              <input type="text" name="parent_phone" required placeholder="+977 98XXXXXXXX" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div class="sm:col-span-2">
              <label class="block font-semibold text-slate-700 mb-1">Guardian / Student Email</label>
              <input type="email" name="email" placeholder="parent@example.com" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
            <button type="button" onclick="prevStep(2)" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 flex items-center gap-1.5">
              <i data-lucide="arrow-left" class="w-4 h-4"></i>
              <span>Previous</span>
            </button>
            <button type="button" onclick="nextStep(2)" class="px-5 py-2.5 rounded-xl bg-[#E8752F] text-white text-xs font-bold hover:bg-[#D46320] transition-colors flex items-center gap-1.5">
              <span>Next: Address Details</span>
              <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
          </div>
        </div>

        <!-- STEP 3: ADDRESS INFORMATION (PERMANENT & TEMPORARY) -->
        <div id="step-3" class="wizard-step hidden bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-5">
          <div class="pb-3 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
              <span class="w-6 h-6 rounded-full bg-orange-100 text-[#E8752F] flex items-center justify-center font-bold text-xs">3</span>
              <span>Address Information (ठेगाना विवरण)</span>
            </h3>
            <span class="text-[11px] font-semibold text-slate-400">Step 3 of 5</span>
          </div>

          <!-- Permanent Address -->
          <div class="space-y-3">
            <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Permanent Address (स्थायी ठेगाना) *</h4>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Province (प्रदेश)</label>
                <select id="perm_province" name="perm_province" onchange="if(document.getElementById('same_as_permanent').checked) copyPermanentToTemp();" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                  <?php foreach ($nepalProvinces as $prov): ?>
                    <option value="<?php echo htmlspecialchars($prov, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($prov, ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">District (जिल्ला) *</label>
                <input type="text" id="perm_district" name="perm_district" required oninput="if(document.getElementById('same_as_permanent').checked) copyPermanentToTemp();" placeholder="e.g. Kathmandu" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Municipality / Rural Municipality (पालिका) *</label>
                <input type="text" id="perm_municipality" name="perm_municipality" required oninput="if(document.getElementById('same_as_permanent').checked) copyPermanentToTemp();" placeholder="e.g. Kathmandu Metropolitan City" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Ward Number (वडा नं.)</label>
                <input type="text" id="perm_ward" name="perm_ward" oninput="if(document.getElementById('same_as_permanent').checked) copyPermanentToTemp();" placeholder="e.g. 3" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Tole / Village (टोल / गाउँ)</label>
                <input type="text" id="perm_tole" name="perm_tole" oninput="if(document.getElementById('same_as_permanent').checked) copyPermanentToTemp();" placeholder="e.g. Maharajgunj" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">House Number (घर नं.)</label>
                <input type="text" id="perm_house_no" name="perm_house_no" oninput="if(document.getElementById('same_as_permanent').checked) copyPermanentToTemp();" placeholder="e.g. 42/A" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>
            </div>
          </div>

          <!-- Temporary Address -->
          <div class="pt-4 border-t border-slate-100 space-y-3">
            <div class="flex items-center justify-between flex-wrap gap-2">
              <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Temporary Address (अस्थायी ठेगाना)</h4>
              <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                <input type="checkbox" id="same_as_permanent" name="same_as_permanent" value="1" onchange="toggleSameAddress()" class="rounded border-slate-300 text-[#E8752F] focus:ring-[#E8752F]">
                <span>Same as Permanent Address</span>
              </label>
            </div>

            <div id="temp-address-fields" class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Province (प्रदेश)</label>
                <select id="temp_province" name="temp_province" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                  <option value="">-- Select Province --</option>
                  <?php foreach ($nepalProvinces as $prov): ?>
                    <option value="<?php echo htmlspecialchars($prov, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($prov, ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">District (जिल्ला)</label>
                <input type="text" id="temp_district" name="temp_district" placeholder="e.g. Lalitpur" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Municipality / Rural Municipality (पालिका)</label>
                <input type="text" id="temp_municipality" name="temp_municipality" placeholder="e.g. Lalitpur Metropolitan City" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Ward Number (वडा नं.)</label>
                <input type="text" id="temp_ward" name="temp_ward" placeholder="e.g. 5" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Tole / Village (टोल / गाउँ)</label>
                <input type="text" id="temp_tole" name="temp_tole" placeholder="e.g. Kumaripati" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">House Number (घर नं.)</label>
                <input type="text" id="temp_house_no" name="temp_house_no" placeholder="e.g. 18" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>
            </div>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
            <button type="button" onclick="prevStep(3)" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 flex items-center gap-1.5">
              <i data-lucide="arrow-left" class="w-4 h-4"></i>
              <span>Previous</span>
            </button>
            <button type="button" onclick="nextStep(3)" class="px-5 py-2.5 rounded-xl bg-[#E8752F] text-white text-xs font-bold hover:bg-[#D46320] transition-colors flex items-center gap-1.5">
              <span>Next: Academic & Admission</span>
              <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
          </div>
        </div>

        <!-- STEP 4: ACADEMIC / ADMISSION INFORMATION -->
        <div id="step-4" class="wizard-step hidden bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
          <div class="pb-3 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
              <span class="w-6 h-6 rounded-full bg-orange-100 text-[#E8752F] flex items-center justify-center font-bold text-xs">4</span>
              <span>Academic & Admission Information (शैक्षिक तथा भर्ना विवरण)</span>
            </h3>
            <span class="text-[11px] font-semibold text-slate-400">Step 4 of 5</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Academic Year (शैक्षिक सत्र) *</label>
              <input type="text" name="admission_year" value="2083-84 BS" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Admission Date (प्रवेश मिति) *</label>
              <input type="date" name="admission_date" value="<?php echo date('Y-m-d'); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Admission Number (Auto if blank)</label>
              <input type="text" name="admission_no" placeholder="e.g. ADM-2083-1005" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Registration Number (दर्ता नं.)</label>
              <input type="text" name="registration_no" placeholder="e.g. REG-2083-001" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Grade / Class (कक्षा) *</label>
              <select name="class_name" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <?php if (!empty($availableClasses)): ?>
                  <?php foreach ($availableClasses as $c): ?>
                    <option value="<?php echo htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                <?php else: ?>
                  <option value="Nursery">Nursery</option>
                  <option value="Class 1">Class 1</option>
                  <option value="Class 8">Class 8</option>
                  <option value="Class 10 (SEE)">Class 10 (SEE)</option>
                <?php endif; ?>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Section (सेक्शन)</label>
              <select name="section_name" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="A">Section A</option>
                <option value="B">Section B</option>
                <option value="C">Section C</option>
                <option value="D">Section D</option>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Roll Number (Auto if blank)</label>
              <input type="text" name="roll_no" placeholder="e.g. 01" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Previous School (अघिल्लो विद्यालय)</label>
              <input type="text" name="previous_school" placeholder="Previous school name" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Previous Class (अघिल्लो कक्षा)</label>
              <input type="text" name="previous_class" placeholder="e.g. Class 9 / ECD" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">ECD Type (बालविकास प्रकार)</label>
              <select name="ecd_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="Not Applicable">Not Applicable</option>
                <option value="School Based">School Based (विद्यालय आधारित)</option>
                <option value="Community Based">Community Based (समुदाय आधारित)</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Scholarship (छात्रवृत्ति विवरण)</label>
              <input type="text" name="scholarship_info" placeholder="e.g. None / Merit 50% / Dalit / Girls" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Student Status (विद्यार्थी अवस्था)</label>
              <select name="student_enrollment_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="New">New (नयाँ भर्ना)</option>
                <option value="Continuing">Continuing (निरन्तर)</option>
                <option value="Transferred">Transferred (स्थानान्तरित)</option>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">House Allocation</label>
              <select name="house" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="Sagarmatha">Sagarmatha</option>
                <option value="Annapurna">Annapurna</option>
                <option value="Machhapuchhre">Machhapuchhre</option>
                <option value="Lhotse">Lhotse</option>
              </select>
            </div>
            <div class="sm:col-span-2">
              <label class="block font-semibold text-slate-700 mb-1">Transport Route</label>
              <input type="text" name="transport_route" value="Self / Walk" placeholder="e.g. Self / Walk or Bus Route #01" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
            <button type="button" onclick="prevStep(4)" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 flex items-center gap-1.5">
              <i data-lucide="arrow-left" class="w-4 h-4"></i>
              <span>Previous</span>
            </button>
            <button type="button" onclick="nextStep(4)" class="px-5 py-2.5 rounded-xl bg-[#E8752F] text-white text-xs font-bold hover:bg-[#D46320] transition-colors flex items-center gap-1.5">
              <span>Next: Documents & Verification</span>
              <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
          </div>
        </div>

        <!-- STEP 5: DOCUMENTS & VERIFICATION -->
        <div id="step-5" class="wizard-step hidden bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-5">
          <div class="pb-3 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
              <span class="w-6 h-6 rounded-full bg-orange-100 text-[#E8752F] flex items-center justify-center font-bold text-xs">5</span>
              <span>Documents & Verification (कागजात तथा प्रमाणीकरण)</span>
            </h3>
            <span class="text-[11px] font-semibold text-slate-400">Step 5 of 5</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
            <?php foreach ($requiredDocumentsList as $docKey => $docLabel): ?>
              <label class="flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 cursor-pointer hover:bg-orange-50/40">
                <input type="checkbox" name="docs[]" value="<?php echo htmlspecialchars($docKey, ENT_QUOTES, 'UTF-8'); ?>" class="rounded border-slate-300 text-[#E8752F] focus:ring-[#E8752F]">
                <span class="font-semibold text-slate-800"><?php echo htmlspecialchars($docLabel, ENT_QUOTES, 'UTF-8'); ?></span>
              </label>
            <?php endforeach; ?>
          </div>

          <div class="text-xs">
            <label class="block font-semibold text-slate-700 mb-1">Document / Verification Remarks</label>
            <textarea name="doc_remarks" rows="2" placeholder="Any notes on submitted certificates, pending documents, or verification..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"></textarea>
          </div>

          <div class="p-4 rounded-xl bg-orange-50/60 border border-orange-200/80 text-xs">
            <label class="flex items-start gap-2.5 cursor-pointer">
              <input type="checkbox" id="verify_documents" name="verify_documents" value="1" required class="mt-0.5 rounded border-slate-300 text-[#E8752F] focus:ring-[#E8752F]">
              <span class="font-semibold text-slate-800 leading-relaxed">
                I verify that the student's personal, family, address, academic details, and required admission documents have been checked and are accurate.
              </span>
            </label>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
            <button type="button" onclick="prevStep(5)" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 flex items-center gap-1.5">
              <i data-lucide="arrow-left" class="w-4 h-4"></i>
              <span>Previous</span>
            </button>
            <div class="flex items-center gap-2">
              <button type="reset" onclick="goToStep(1)" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                Reset
              </button>
              <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#E8752F] text-white text-xs font-bold hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
                <i data-lucide="check-circle" class="w-4 h-4"></i>
                <span>Complete Admission</span>
              </button>
            </div>
          </div>
        </div>

      </form>

    </div>

    <script>
      let currentWizardStep = 1;
      const totalWizardSteps = 5;

      function goToStep(stepNum) {
        if (stepNum < 1 || stepNum > totalWizardSteps) return;
        currentWizardStep = stepNum;

        document.querySelectorAll('.wizard-step').forEach((el, idx) => {
          el.classList.toggle('hidden', (idx + 1) !== stepNum);
        });

        document.querySelectorAll('.step-tab').forEach((btn) => {
          const tabStep = parseInt(btn.getAttribute('data-step-tab'), 10);
          const badge = btn.querySelector('span');
          if (tabStep === stepNum) {
            btn.className = 'step-tab flex items-center gap-2 px-3 py-2 rounded-xl font-bold bg-[#E8752F] text-white transition-all';
            if (badge) badge.className = 'w-5 h-5 rounded-full bg-white/20 flex items-center justify-center text-[11px]';
          } else if (tabStep < stepNum) {
            btn.className = 'step-tab flex items-center gap-2 px-3 py-2 rounded-xl font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 transition-all';
            if (badge) badge.className = 'w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-[11px]';
          } else {
            btn.className = 'step-tab flex items-center gap-2 px-3 py-2 rounded-xl font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200/70 transition-all';
            if (badge) badge.className = 'w-5 h-5 rounded-full bg-slate-200 flex items-center justify-center text-[11px]';
          }
        });

        if (window.lucide) lucide.createIcons();
      }

      function validateCurrentStep(stepNum) {
        const stepEl = document.getElementById('step-' + stepNum);
        if (!stepEl) return true;
        const requiredInputs = stepEl.querySelectorAll('[required]');
        for (const input of requiredInputs) {
          if (input.offsetParent === null) continue;
          if (!String(input.value || '').trim()) {
            input.focus();
            input.reportValidity();
            return false;
          }
        }
        return true;
      }

      function nextStep(stepNum) {
        if (!validateCurrentStep(stepNum)) return;
        goToStep(stepNum + 1);
      }

      function prevStep(stepNum) {
        goToStep(stepNum - 1);
      }

      function syncFullName() {
        const f = (document.getElementById('first_name')?.value || '').trim();
        const m = (document.getElementById('middle_name')?.value || '').trim();
        const l = (document.getElementById('last_name')?.value || '').trim();
        const fullInput = document.getElementById('full_name_en');
        if (fullInput) {
          fullInput.value = [f, m, l].filter(Boolean).join(' ');
        }
      }

      function copyPermanentToTemp() {
        const map = [
          ['perm_province', 'temp_province'],
          ['perm_district', 'temp_district'],
          ['perm_municipality', 'temp_municipality'],
          ['perm_ward', 'temp_ward'],
          ['perm_tole', 'temp_tole'],
          ['perm_house_no', 'temp_house_no']
        ];
        for (const [src, dst] of map) {
          const sEl = document.getElementById(src);
          const dEl = document.getElementById(dst);
          if (sEl && dEl) dEl.value = sEl.value;
        }
      }

      function toggleSameAddress() {
        const checked = document.getElementById('same_as_permanent')?.checked;
        const tempBox = document.getElementById('temp-address-fields');
        if (checked) {
          copyPermanentToTemp();
          if (tempBox) tempBox.classList.add('opacity-60');
        } else {
          if (tempBox) tempBox.classList.remove('opacity-60');
        }
      }

      document.addEventListener('DOMContentLoaded', () => {
        goToStep(1);
      });
    </script>

<?php require_once 'includes/footer.php'; ?>