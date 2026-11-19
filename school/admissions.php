<?php
// school/admissions.php - New Student Admission Form with Database Persistence
session_start();
require_once 'includes/db.php';
school_auth_check();

$schoolId = get_school_id();
$activeNav = 'admissions';
$pageTitle = 'New Admission';
$breadcrumb = 'Academics';

// Handle Admission Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        school_flash('error', 'Security validation failed (Invalid CSRF).');
        school_redirect('admissions.php');
    }

    $name = trim($_POST['name'] ?? '');
    $nepaliName = trim($_POST['nepali_name'] ?? '');
    $gender = trim($_POST['gender'] ?? 'Male');
    $dobBs = trim($_POST['dob_bs'] ?? '2068-04-12 BS');
    $dobAd = trim($_POST['dob_ad'] ?? date('Y-m-d'));
    $bloodGroup = trim($_POST['blood_group'] ?? 'A+');
    $className = trim($_POST['class_name'] ?? 'Class 10 (SEE)');
    $sectionName = trim($_POST['section_name'] ?? 'A');
    $fatherName = trim($_POST['father_name'] ?? '');
    $motherName = trim($_POST['mother_name'] ?? '');
    $parentPhone = trim($_POST['parent_phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $province = trim($_POST['province'] ?? 'Bagmati Province');
    $municipality = trim($_POST['municipality'] ?? 'Kathmandu');
    $ward = trim($_POST['ward'] ?? 'Ward 3');
    $house = trim($_POST['house'] ?? 'Sagarmatha');
    $transportRoute = trim($_POST['transport_route'] ?? 'Self / Walk');

    if (!empty($name) && !empty($parentPhone)) {
        try {
            // Find class_id
            $classStmt = $pdo->prepare("SELECT id FROM classes WHERE school_id = ? AND name = ? LIMIT 1");
            $classStmt->execute([$schoolId, $className]);
            $cRow = $classStmt->fetch();
            $classId = $cRow ? (int)$cRow['id'] : 13;

            // Find section_id
            $secStmt = $pdo->prepare("SELECT id FROM sections WHERE school_id = ? AND class_id = ? AND name LIKE ? LIMIT 1");
            $secStmt->execute([$schoolId, $classId, "%$sectionName%"]);
            $sRow = $secStmt->fetch();
            $sectionId = $sRow ? (int)$sRow['id'] : 1;

            // Generate next roll number & code
            $rollStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM students WHERE school_id = ? AND class_id = ?");
            $rollStmt->execute([$schoolId, $classId]);
            $nextRoll = str_pad((string)($rollStmt->fetch()['cnt'] + 1), 2, '0', STR_PAD_LEFT);

            $idStmt = $pdo->prepare("SELECT MAX(id) as max_id FROM students");
            $idStmt->execute();
            $newId = (int)($idStmt->fetch()['max_id'] ?? 0) + 1;
            $studentCode = "KVSS-2083-" . str_pad((string)$newId, 3, '0', STR_PAD_LEFT);
            $admissionNo = "ADM-2083-" . (1000 + $newId);
            $symbolNo = "27014" . str_pad((string)$newId, 3, '0', STR_PAD_LEFT) . "A";
            $fullAddress = "$ward, $municipality, $province";

            // Generate secure unique initial student password (DEF-003)
            $tempPassword = 'Stu!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
            $defaultPass = password_hash($tempPassword, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO students (
                    school_id, student_code, login_id, roll_no, name, nepali_name, gender, class_id, section_id,
                    class_name, section_name, admission_no, admission_year, dob_bs, dob_ad,
                    blood_group, house, father_name, mother_name, guardian_name, parent_phone,
                    email, password_hash, must_change_password, address, transport_route, attendance_rate, fee_status, fee_due,
                    gpa, neb_symbol_no, status
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, '2083 BS', ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, 1, ?, ?, 100.00, 'Paid', 0.00,
                    '4.00', ?, 'Active'
                )
            ");
            $stmt->execute([
                $schoolId, $studentCode, $studentCode, $nextRoll, $name, $nepaliName, $gender, $classId, $sectionId,
                $className, $sectionName, $admissionNo, $dobBs, $dobAd,
                $bloodGroup, $house, $fatherName, $motherName, $fatherName, $parentPhone,
                $email, $defaultPass, $fullAddress, $transportRoute, $symbolNo
            ]);

            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Enrolled new student $name ($studentCode)", 'Admissions');

            $_SESSION['new_student_credentials'] = [
                'name' => $name,
                'student_code' => $studentCode,
                'admission_no' => $admissionNo,
                'class' => $className . ' (' . $sectionName . ')',
                'email' => $email,
                'parent_phone' => $parentPhone,
                'initial_password' => $tempPassword
            ];

            school_flash('success', "Admission successfully completed! Student registered as $studentCode (Roll #$nextRoll).");
            school_redirect('students.php');

        } catch (\PDOException $e) {
            if ($e->getCode() == 23000 || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062)) {
                school_flash('error', "Admission could not be processed: A student with this student code ({$studentCode}) or admission number ({$admissionNo}) already exists.");
            } else {
                school_flash('error', "Database error during admission: " . $e->getMessage());
            }
        }
    } else {
        school_flash('error', "Please fill in all mandatory fields (Student Name and Parent Phone).");
    }
}

// Fetch available classes for dropdown
$classesStmt = $pdo->prepare("SELECT DISTINCT name, numeric_order FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$classesStmt->execute([$schoolId]);
$availableClasses = $classesStmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-4xl mx-auto w-full">
      
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Student Admission Desk</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Academic Session 2083-84 B.S.</p>
        </div>
        <a href="students.php" class="px-3 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5 self-start">
          <i data-lucide="arrow-left" class="w-4 h-4 text-slate-400"></i>
          <span>View Student Directory</span>
        </a>
      </div>

      <!-- Admission Multi-Section Form -->
      <form method="POST" action="admissions.php" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <input type="hidden" name="action" value="admit_student">

        <!-- Section 1: Basic Student Particulars -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
          <h3 class="text-sm font-bold text-slate-900 mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
            <span class="w-6 h-6 rounded-full bg-orange-100 text-[#E8752F] flex items-center justify-center font-bold text-xs">1</span>
            <span>Student Personal Details</span>
          </h3>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Full Student Name (English) *</label>
              <input type="text" name="name" required placeholder="e.g. Suman Bhattarai" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">विद्यार्थीको पूरा नाम (नेपालीमा)</label>
              <input type="text" name="nepali_name" placeholder="उदा. सुमन भट्टराई" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Gender *</label>
              <select name="gender" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="Male">Male (छात्र)</option>
                <option value="Female">Female (छात्रा)</option>
                <option value="Other">Other</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Date of Birth (Bikram Sambat BS) *</label>
              <input type="text" name="dob_bs" required placeholder="YYYY-MM-DD (e.g. 2068-04-12)" value="2068-04-12" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Date of Birth (Gregorian AD)</label>
              <input type="date" name="dob_ad" value="<?php echo date('Y-m-d'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Blood Group</label>
              <select name="blood_group" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="A+">A Positive (A+)</option>
                <option value="B+">B Positive (B+)</option>
                <option value="O+">O Positive (O+)</option>
                <option value="AB+">AB Positive (AB+)</option>
                <option value="A-">A Negative (A-)</option>
                <option value="B-">B Negative (B-)</option>
                <option value="O-">O Negative (O-)</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Section 2: Academic Enrollment Details -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
          <h3 class="text-sm font-bold text-slate-900 mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
            <span class="w-6 h-6 rounded-full bg-orange-100 text-[#E8752F] flex items-center justify-center font-bold text-xs">2</span>
            <span>Admission Class & Academic Group</span>
          </h3>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Admitting Class *</label>
              <select name="class_name" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <?php foreach ($availableClasses as $c): ?>
                  <option value="<?php echo htmlspecialchars($c['name']); ?>">
                    <?php echo htmlspecialchars($c['name']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Preferred Section</label>
              <select name="section_name" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="A">Section A</option>
                <option value="B">Section B</option>
                <option value="C">Section C</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">House Allocation</label>
              <select name="house" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="Sagarmatha">Sagarmatha (Blue)</option>
                <option value="Annapurna">Annapurna (Red)</option>
                <option value="Machhapuchhre">Machhapuchhre (Green)</option>
                <option value="Lhotse">Lhotse (Yellow)</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Section 3: Parent & Contact Information -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
          <h3 class="text-sm font-bold text-slate-900 mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
            <span class="w-6 h-6 rounded-full bg-orange-100 text-[#E8752F] flex items-center justify-center font-bold text-xs">3</span>
            <span>Parent & Guardian Information</span>
          </h3>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Father's Full Name *</label>
              <input type="text" name="father_name" required placeholder="e.g. Mr. Ramesh Bhattarai" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Mother's Full Name</label>
              <input type="text" name="mother_name" placeholder="e.g. Mrs. Gita Bhattarai" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Primary Mobile / SMS Alert Number *</label>
              <input type="text" name="parent_phone" required placeholder="+977 98XXXXXXXX" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Guardian Email</label>
              <input type="email" name="email" placeholder="parent@gmail.com" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Province *</label>
              <select name="province" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="Bagmati Province">Bagmati Province</option>
                <option value="Gandaki Province">Gandaki Province</option>
                <option value="Koshi Province">Koshi Province</option>
                <option value="Lumbini Province">Lumbini Province</option>
                <option value="Madhesh Province">Madhesh Province</option>
                <option value="Karnali Province">Karnali Province</option>
                <option value="Sudurpashchim Province">Sudurpashchim Province</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Municipality & Ward</label>
              <input type="text" name="municipality" placeholder="e.g. Kathmandu Metropolitan City, Ward 3" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>
        </div>

        <!-- Submit Button Row -->
        <div class="flex items-center justify-end gap-3 pt-2">
          <button type="reset" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
            Reset Form
          </button>
          <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#E8752F] text-white text-xs font-bold hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4"></i>
            <span>Register & Generate Student ID</span>
          </button>
        </div>

      </form>

    </div>
<?php require_once 'includes/footer.php'; ?>
