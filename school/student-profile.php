<?php
// school/student-profile.php - Student 360 Profile & Details Management
session_start();
require_once 'includes/db.php';
school_auth_check();

$schoolId = get_school_id();
$activeNav = 'students';
$pageTitle = 'Student 360 Profile';
$breadcrumb = 'Academics';

$id = (int)($_GET['id'] ?? 1);

// Handle Student Profile Update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        school_flash('error', 'Security validation failed (Invalid CSRF).');
        school_redirect("student-profile.php?id=$id");
    }

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $nepaliName = trim($_POST['nepali_name'] ?? '');
        $gender = trim($_POST['gender'] ?? 'Male');
        $bloodGroup = trim($_POST['blood_group'] ?? 'A+');
        $house = trim($_POST['house'] ?? 'Sagarmatha');
        $fatherName = trim($_POST['father_name'] ?? '');
        $motherName = trim($_POST['mother_name'] ?? '');
        $parentPhone = trim($_POST['parent_phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $transportRoute = trim($_POST['transport_route'] ?? '');
        $nebSymbol = trim($_POST['neb_symbol_no'] ?? '');

        if (!empty($name)) {
            $stmt = $pdo->prepare("
                UPDATE students SET 
                    name = ?, nepali_name = ?, gender = ?, blood_group = ?, house = ?,
                    father_name = ?, mother_name = ?, parent_phone = ?, email = ?,
                    address = ?, transport_route = ?, neb_symbol_no = ?
                WHERE id = ? AND school_id = ?
            ");
            $stmt->execute([
                $name, $nepaliName, $gender, $bloodGroup, $house,
                $fatherName, $motherName, $parentPhone, $email,
                $address, $transportRoute, $nebSymbol, $id, $schoolId
            ]);
            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Updated profile for student #$id ($name)", 'Students');
            school_flash('success', 'Student profile details successfully updated.');
        }
        school_redirect("student-profile.php?id=$id");
    }
}

// Fetch student from database
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ? AND school_id = ? LIMIT 1");
$stmt->execute([$id, $schoolId]);
$student = $stmt->fetch();

if (!$student) {
    // If id not found, fetch first student
    $stmt = $pdo->prepare("SELECT * FROM students WHERE school_id = ? LIMIT 1");
    $stmt->execute([$schoolId]);
    $student = $stmt->fetch();
    $id = (int)($student['id'] ?? 1);
}

// Fetch Fee Invoices for this student
$feeStmt = $pdo->prepare("SELECT * FROM fee_invoices WHERE student_id = ? AND school_id = ? ORDER BY id DESC");
$feeStmt->execute([$id, $schoolId]);
$invoices = $feeStmt->fetchAll();

// Fetch Marks for this student
$marksStmt = $pdo->prepare("
    SELECT em.*, s.name as subject_name, s.subject_code, s.credit_hours 
    FROM exam_marks em 
    JOIN subjects s ON s.id = em.subject_id 
    WHERE em.student_id = ? AND em.school_id = ?
");
$marksStmt->execute([$id, $schoolId]);
$marks = $marksStmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">
      
      <!-- Back Navigation & Top Actions -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div class="flex items-center gap-3">
          <a href="students.php" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 transition-colors shadow-2xs">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
          </a>
          <div>
            <div class="flex items-center gap-2">
              <h1 class="text-xl font-black text-slate-900 tracking-tight"><?php echo htmlspecialchars($student['name']); ?></h1>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Active Student</span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">NEB Symbol No: <strong class="text-slate-700 font-mono"><?php echo htmlspecialchars($student['neb_symbol_no'] ?? '27014001A'); ?></strong> • Roll #<?php echo htmlspecialchars($student['roll_no']); ?> • <?php echo htmlspecialchars($student['class_name'] . ' - ' . $student['section_name']); ?></p>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <a href="report-card.php?id=<?php echo $id; ?>" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
            <span>Print NEB Card</span>
          </a>
          <a href="fee-collection.php?studentId=<?php echo $id; ?>" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="credit-card" class="w-4 h-4"></i>
            <span>Collect Fee</span>
          </a>
        </div>
      </div>

      <!-- Quick Metrics Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="text-[11px] font-bold text-slate-400 uppercase">Cumulative GPA</div>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo htmlspecialchars($student['gpa'] ?? '3.92'); ?></div>
          <p class="text-[11px] text-emerald-600 font-semibold mt-1">Distinction (A+)</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="text-[11px] font-bold text-slate-400 uppercase">Attendance Rate</div>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo htmlspecialchars($student['attendance_rate']); ?>%</div>
          <p class="text-[11px] text-emerald-600 font-semibold mt-1">NEB 75% Cutoff Compliant</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="text-[11px] font-bold text-slate-400 uppercase">Fee Clearance</div>
          <div class="text-2xl font-black <?php echo ($student['fee_status'] === 'Paid') ? 'text-emerald-600' : 'text-rose-600'; ?> mt-1">
            <?php echo ($student['fee_status'] === 'Paid') ? 'रू 0 Due' : 'रू ' . number_format($student['fee_due']); ?>
          </div>
          <p class="text-[11px] text-slate-500 mt-1">Status: <?php echo htmlspecialchars($student['fee_status']); ?></p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="text-[11px] font-bold text-slate-400 uppercase">House & Transport</div>
          <div class="text-base font-bold text-slate-800 mt-1"><?php echo htmlspecialchars($student['house']); ?> House</div>
          <p class="text-[11px] text-slate-500 mt-0.5 truncate"><?php echo htmlspecialchars($student['transport_route']); ?></p>
        </div>
      </div>

      <!-- Main Profile & Edit Form Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        
        <!-- Left: Student Info Card -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-6">
          <div class="text-center space-y-2">
            <img src="<?php echo htmlspecialchars($student['photo'] ?? 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=150'); ?>" class="w-24 h-24 rounded-2xl object-cover mx-auto ring-4 ring-orange-50 border border-slate-200">
            <h2 class="text-lg font-black text-slate-900"><?php echo htmlspecialchars($student['name']); ?></h2>
            <p class="text-xs text-slate-400 font-mono"><?php echo htmlspecialchars($student['student_code']); ?></p>
          </div>

          <div class="space-y-3 pt-4 border-t border-slate-100 text-xs">
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Nepali Name:</span>
              <span class="font-bold text-slate-700"><?php echo htmlspecialchars($student['nepali_name'] ?? 'आरव श्रेष्ठ'); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Date of Birth (BS):</span>
              <span class="font-bold text-slate-700"><?php echo htmlspecialchars($student['dob_bs']); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Blood Group:</span>
              <span class="font-bold text-slate-700"><?php echo htmlspecialchars($student['blood_group']); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Admission No:</span>
              <span class="font-mono font-bold text-slate-700"><?php echo htmlspecialchars($student['admission_no']); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Father's Name:</span>
              <span class="font-semibold text-slate-800"><?php echo htmlspecialchars($student['father_name']); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Mother's Name:</span>
              <span class="font-semibold text-slate-800"><?php echo htmlspecialchars($student['mother_name']); ?></span>
            </div>
            <div class="flex justify-between py-1 border-b border-slate-50">
              <span class="text-slate-400">Emergency Phone:</span>
              <span class="font-bold text-[#E8752F]"><?php echo htmlspecialchars($student['parent_phone']); ?></span>
            </div>
            <div class="flex justify-between py-1">
              <span class="text-slate-400">Permanent Address:</span>
              <span class="font-medium text-slate-700 text-right"><?php echo htmlspecialchars($student['address']); ?></span>
            </div>
          </div>
        </div>

        <!-- Right: Edit Form & Invoices Tabs -->
        <div class="lg:col-span-2 space-y-6">
          
          <!-- Update Particulars Form -->
          <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
            <h3 class="text-sm font-bold text-slate-900 mb-4 pb-2 border-b border-slate-100 flex items-center justify-between">
              <span>Edit Student Particulars</span>
              <span class="text-[11px] text-slate-400 font-normal">Real-time MySQL Sync</span>
            </h3>

            <form method="POST" action="student-profile.php?id=<?php echo $id; ?>" class="space-y-4 text-xs">
              <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
              <input type="hidden" name="action" value="update_profile">

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Full Name (English) *</label>
                  <input type="text" name="name" value="<?php echo htmlspecialchars($student['name']); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">विद्यार्थीको पूरा नाम (नेपालीमा)</label>
                  <input type="text" name="nepali_name" value="<?php echo htmlspecialchars($student['nepali_name'] ?? ''); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">NEB Symbol No</label>
                  <input type="text" name="neb_symbol_no" value="<?php echo htmlspecialchars($student['neb_symbol_no'] ?? ''); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Blood Group</label>
                  <select name="blood_group" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                    <?php foreach (['A+', 'B+', 'O+', 'AB+', 'A-', 'B-', 'O-', 'AB-'] as $bg): ?>
                      <option value="<?php echo $bg; ?>" <?php echo ($student['blood_group'] === $bg) ? 'selected' : ''; ?>><?php echo $bg; ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">House</label>
                  <select name="house" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                    <?php foreach (['Sagarmatha', 'Annapurna', 'Machhapuchhre', 'Lhotse'] as $h): ?>
                      <option value="<?php echo $h; ?>" <?php echo ($student['house'] === $h) ? 'selected' : ''; ?>><?php echo $h; ?> House</option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Parent Phone *</label>
                  <input type="text" name="parent_phone" value="<?php echo htmlspecialchars($student['parent_phone']); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Father's Name</label>
                  <input type="text" name="father_name" value="<?php echo htmlspecialchars($student['father_name']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Mother's Name</label>
                  <input type="text" name="mother_name" value="<?php echo htmlspecialchars($student['mother_name']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                </div>
                <div class="sm:col-span-2">
                  <label class="block font-semibold text-slate-700 mb-1">Permanent Residential Address</label>
                  <input type="text" name="address" value="<?php echo htmlspecialchars($student['address']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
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

          <!-- Fee Invoices History -->
          <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
            <h3 class="text-sm font-bold text-slate-900 mb-4 pb-2 border-b border-slate-100 flex items-center justify-between">
              <span>Fee Settlement History</span>
              <a href="fee-collection.php?studentId=<?php echo $id; ?>" class="text-xs text-emerald-600 hover:underline font-semibold">+ Collect Fee</a>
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
                        <td class="py-2.5 px-3 font-mono font-bold"><?php echo htmlspecialchars($inv['invoice_no']); ?></td>
                        <td class="py-2.5 px-3"><?php echo htmlspecialchars($inv['quarter']); ?></td>
                        <td class="py-2.5 px-3 font-semibold">रू <?php echo number_format($inv['net_payable']); ?></td>
                        <td class="py-2.5 px-3 text-emerald-600 font-bold">रू <?php echo number_format($inv['paid_amount']); ?></td>
                        <td class="py-2.5 px-3">
                          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo ($inv['status'] === 'Paid') ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'; ?>">
                            <?php echo htmlspecialchars($inv['status']); ?>
                          </span>
                        </td>
                        <td class="py-2.5 px-3 text-right">
                          <a href="fee-receipt.php?invoiceNo=<?php echo urlencode($inv['invoice_no']); ?>" class="p-1 rounded text-slate-400 hover:text-slate-800">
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
