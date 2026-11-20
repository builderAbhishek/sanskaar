<?php
// principal/admissions.php - Principal Student Admission Desk
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'admissions';
$pageTitle = 'New Admission Desk';
$breadcrumb = 'Administration';

// Handle Admission Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security validation failed (Invalid CSRF).');
        principal_redirect('admissions.php');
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

            // Next roll number
            $rollStmt = $pdo->prepare("SELECT MAX(roll_no + 0) as max_roll FROM students WHERE school_id = ? AND class_id = ?");
            $rollStmt->execute([$schoolId, $classId]);
            $nextRoll = (int)($rollStmt->fetch()['max_roll'] ?? 0) + 1;

            // Generate Student Code
            $countStmt = $pdo->prepare("SELECT MAX(id) as max_id FROM students");
            $countStmt->execute();
            $newId = (int)($countStmt->fetch()['max_id'] ?? 0) + 1;
            $studentCode = 'KVSS-2083-' . str_pad((string)$newId, 4, '0', STR_PAD_LEFT);
            $nebSymbol = '27014' . str_pad((string)$nextRoll, 3, '0', STR_PAD_LEFT) . 'A';
            $fullAddress = "$house, $ward, $municipality, $province";
            $guardianName = !empty($fatherName) ? $fatherName : (!empty($motherName) ? $motherName : 'Parent/Guardian');

            // Generate secure unique initial student password (DEF-003)
            $tempPassword = 'Stu!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
            $defaultPass = password_hash($tempPassword, PASSWORD_DEFAULT);

            $insertStudent = $pdo->prepare("
                INSERT INTO students (
                    school_id, class_id, section_id, student_code, login_id, roll_no, neb_symbol_no,
                    name, nepali_name, gender, dob_bs, dob_ad, blood_group, class_name, section_name,
                    father_name, guardian_name, parent_phone, guardian_phone, email, password_hash, must_change_password, address, house, transport_route,
                    admission_date, status, fee_status, gpa, attendance_rate
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, 1, ?, ?, ?,
                    ?, 'Active', 'Paid', 3.80, '98.5%'
                )
            ");
            $insertStudent->execute([
                $schoolId, $classId, $sectionId, $studentCode, $studentCode, $nextRoll, $nebSymbol,
                $name, $nepaliName, $gender, $dobBs, $dobAd, $bloodGroup, $className, $sectionName,
                $guardianName, $guardianName, $parentPhone, $parentPhone, $email, $defaultPass, $fullAddress, $house, $transportRoute,
                date('Y-m-d')
            ]);
            $createdStudentId = $pdo->lastInsertId();

            // Insert into admissions
            $admStmt = $pdo->prepare("
                INSERT INTO admissions (school_id, student_id, application_no, applicant_name, applying_class, parent_phone, status, payment_status, interview_status)
                VALUES (?, ?, ?, ?, ?, ?, 'Approved', 'Paid', 'Cleared')
            ");
            $appNo = 'APP-2083-' . rand(1000, 9999);
            $admStmt->execute([$schoolId, $createdStudentId, $appNo, $name, $className, $parentPhone]);

            principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Enrolled new student: $name ($studentCode) in $className", 'Admissions');

            $_SESSION['new_student_credentials'] = [
                'name' => $name,
                'student_code' => $studentCode,
                'admission_no' => $studentCode,
                'class' => $className . ' (' . $sectionName . ')',
                'email' => $email,
                'initial_password' => $tempPassword
            ];

            principal_flash('success', "Admission successfully registered! Enrolled $name (Roll #$nextRoll, Code: $studentCode) with initial login credentials.");
            principal_redirect('students.php');

        } catch (\PDOException $e) {
            principal_flash('error', "Database error saving admission: " . $e->getMessage());
            principal_redirect('admissions.php');
        }
    } else {
        principal_flash('error', "Please enter all required student particulars.");
        principal_redirect('admissions.php');
    }
}

// Fetch classes for dropdown (MySQL 8 compliant)
$classList = [];
try {
    $cStmt = $pdo->prepare("SELECT DISTINCT name, numeric_order FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
    $cStmt->execute([$schoolId]);
    $classList = $cStmt->fetchAll();
} catch (\Exception $e) {}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-4xl mx-auto w-full space-y-6">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">New Student Admission Desk</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Academic Session 2083-84 BS (2026-27 AD)</p>
        </div>
        <div class="flex items-center gap-2">
          <a href="students.php" class="px-3 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors">
            Cancel & Return
          </a>
        </div>
      </div>

      <!-- Main Admission Form -->
      <form method="POST" action="admissions.php" class="space-y-6 text-xs">
        <?php echo csrf_field(); ?>

        <!-- Section 1: Personal Particulars -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-2xs space-y-4">
          <h3 class="text-sm font-bold text-slate-900 pb-2 border-b border-slate-100 flex items-center gap-2">
            <span class="w-6 h-6 rounded-full bg-orange-100 text-[#E8752F] flex items-center justify-center font-bold text-xs">1</span>
            <span>Student Personal Details</span>
          </h3>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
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
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Date of Birth (B.S.) *</label>
              <input type="text" name="dob_bs" value="2068-04-12 BS" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Date of Birth (A.D.)</label>
              <input type="date" name="dob_ad" value="<?php echo date('Y-m-d', strtotime('-14 years')); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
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

        <!-- Section 2: Class Enrollment -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-2xs space-y-4">
          <h3 class="text-sm font-bold text-slate-900 pb-2 border-b border-slate-100 flex items-center gap-2">
            <span class="w-6 h-6 rounded-full bg-orange-100 text-[#E8752F] flex items-center justify-center font-bold text-xs">2</span>
            <span>Admission Class & Section Allocation</span>
          </h3>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Admitting Class Grade *</label>
              <select name="class_name" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <?php foreach ($classList as $c): ?>
                  <option value="<?php echo htmlspecialchars($c['name']); ?>">
                    <?php echo htmlspecialchars($c['name']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Preferred Section</label>
              <select name="section_name" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="A">Section A (Sagarmatha)</option>
                <option value="B">Section B (Lhotse)</option>
                <option value="C">Section C (Makalu)</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Transport Route</label>
              <select name="transport_route" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="Self / Walk">Self Commute / Pedestrian</option>
                <option value="Route 1 (Chabahil - Kapan)">Route 1 (Chabahil - Kapan)</option>
                <option value="Route 2 (Baluwatar - Lazimpat)">Route 2 (Baluwatar - Lazimpat)</option>
                <option value="Route 3 (Budhanilkantha)">Route 3 (Budhanilkantha)</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Section 3: Parent & Contact Details -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-2xs space-y-4">
          <h3 class="text-sm font-bold text-slate-900 pb-2 border-b border-slate-100 flex items-center gap-2">
            <span class="w-6 h-6 rounded-full bg-orange-100 text-[#E8752F] flex items-center justify-center font-bold text-xs">3</span>
            <span>Family & Guardian Particulars</span>
          </h3>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Father's Full Name</label>
              <input type="text" name="father_name" placeholder="e.g. Mr. Kedar Bhattarai" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Mother's Full Name</label>
              <input type="text" name="mother_name" placeholder="e.g. Mrs. Sarita Bhattarai" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Parent Mobile (Sparrow SMS) *</label>
              <input type="text" name="parent_phone" required placeholder="+977 98XXXXXXXX" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Emergency Email</label>
              <input type="email" name="email" placeholder="parent@gmail.com" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Municipality & Ward</label>
              <input type="text" name="municipality" value="Kathmandu Metropolitan, Ward 3" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
          <a href="students.php" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold">
            Cancel
          </a>
          <button type="submit" class="px-7 py-2.5 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl shadow-md transition-all flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4"></i>
            <span>Register & Enroll Candidate</span>
          </button>
        </div>
      </form>

    </div>

<?php require_once 'includes/footer.php'; ?>
