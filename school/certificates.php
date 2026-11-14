<?php
// school/certificates.php - Certificate Generation Studio
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'certificates';
$pageTitle = 'Certificate Generation Studio';
$breadcrumb = 'Documents & Cards';

// POST: Issue New Certificate
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'issue_certificate') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('certificates.php');
    }

    $studentId = (int)($_POST['student_id'] ?? 1);
    $certType = $_POST['cert_type'] ?? 'Character Certificate';
    $maxCertId = (int)$pdo->query("SELECT IFNULL(MAX(id), 0) FROM school_certificates")->fetchColumn() + 1;
    $certNo = 'CERT-2083-' . str_pad((string)$maxCertId, 4, '0', STR_PAD_LEFT) . '-' . rand(10, 99);
    $issueDate = trim($_POST['issue_date'] ?? date('Y-m-d'));
    $remarks = trim($_POST['remarks'] ?? 'Good moral character and academic diligence.');

    if ($studentId) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO school_certificates (school_id, student_id, cert_no, cert_type, certificate_type, issue_date, remarks, issued_by, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Issued')
            ");
            $stmt->execute([$schoolId, $studentId, $certNo, $certType, $certType, $issueDate, $remarks, $_SESSION['staff_name'] ?? 'Principal Office']);
            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Issued $certType #$certNo to student #$studentId", 'Documents');
            school_flash('success', "$certType (#$certNo) issued successfully.");
            school_redirect("certificates.php?student_id=$studentId&type=" . urlencode($certType));
        } catch (\Exception $e) {
            if ($e instanceof \PDOException && ($e->getCode() == 23000 || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062))) {
                school_flash('error', "Certificate issuance conflict: A certificate with number '$certNo' already exists.");
            } else {
                school_flash('error', 'Error issuing certificate: ' . $e->getMessage());
            }
        }
    }
    school_redirect('certificates.php');
}

// Student selector
$stQuery = $pdo->prepare("SELECT id, name, class_name, section_name, neb_symbol_no, roll_no, father_name, mother_name, dob_bs, address, attendance_rate FROM students WHERE school_id = ? ORDER BY roll_no ASC LIMIT 30");
$stQuery->execute([$schoolId]);
$studentsList = $stQuery->fetchAll();

$selectedStudentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : ($studentsList[0]['id'] ?? 1);
$selectedType = $_GET['type'] ?? 'Character Certificate';

// Fetch selected student
$studentStmt = $pdo->prepare("SELECT * FROM students WHERE id = ? AND school_id = ?");
$studentStmt->execute([$selectedStudentId, $schoolId]);
$currentStudent = $studentStmt->fetch() ?: ($studentsList[0] ?? []);

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">

      <!-- Header (No Print) -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 no-print">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_certificates">Certificate Generation Studio</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Character, Transfer (TC) & Bonafide Certificates</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('issueCertModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="award" class="w-4 h-4 text-slate-400"></i>
            <span>Issue New Certificate</span>
          </button>
          <button onclick="window.print()" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="printer" class="w-4 h-4"></i>
            <span>Print Certificate</span>
          </button>
        </div>
      </div>

      <!-- Generator Options (No Print) -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 flex flex-wrap items-center justify-between gap-3 text-xs no-print">
        <form method="GET" class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
          <div class="flex items-center gap-2">
            <span class="font-bold text-slate-700">Certificate Type:</span>
            <select name="type" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl font-bold text-[#E8752F]">
              <option value="Character Certificate" <?php echo $selectedType === 'Character Certificate' ? 'selected' : ''; ?>>Character Certificate (चारित्रिक प्रमाणपत्र)</option>
              <option value="Transfer Certificate (TC)" <?php echo $selectedType === 'Transfer Certificate (TC)' ? 'selected' : ''; ?>>School Leaving Transfer Certificate (TC)</option>
              <option value="Bonafide Certificate" <?php echo $selectedType === 'Bonafide Certificate' ? 'selected' : ''; ?>>Bonafide Student Certificate</option>
            </select>
          </div>
          <div class="flex items-center gap-2">
            <span class="font-bold text-slate-700">Student:</span>
            <select name="student_id" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800">
              <?php foreach ($studentsList as $st): ?>
                <option value="<?php echo $st['id']; ?>" <?php echo $selectedStudentId === (int)$st['id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($st['name']); ?> (<?php echo htmlspecialchars($st['class_name']); ?>, Roll #<?php echo htmlspecialchars($st['roll_no']); ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </form>
      </div>

      <!-- Printable Certificate with Ornate Border -->
      <div class="max-w-3xl mx-auto bg-amber-50/20 p-10 md:p-14 rounded-3xl border-8 border-double border-amber-800/60 shadow-2xl printable-area text-slate-900 relative">
        <!-- Header -->
        <div class="text-center border-b-2 border-amber-900/40 pb-5 mb-8">
          <div class="w-16 h-16 rounded-2xl bg-[#E8752F] text-white font-black text-2xl flex items-center justify-center mx-auto shadow-md mb-2">
            KV
          </div>
          <h2 class="text-2xl font-black text-slate-900 tracking-tight">KATHMANDU VALLEY SECONDARY SCHOOL</h2>
          <p class="text-xs font-bold text-slate-700">काठमाडौँ भ्याली माध्यमिक विद्यालय</p>
          <p class="text-xs text-slate-500">Maharajgunj-3, Kathmandu, Nepal • NEB Code: 27014</p>
          <div class="mt-4 inline-block px-6 py-1 border-y-2 border-amber-900 font-serif font-black text-lg text-amber-950 uppercase tracking-widest">
            <?php echo htmlspecialchars($selectedType); ?>
          </div>
        </div>

        <!-- Serial Info -->
        <div class="flex justify-between text-xs font-mono text-slate-600 mb-8">
          <span>Certificate Ref: <strong>CC-2083-<?php echo str_pad((string)$currentStudent['id'], 4, '0', STR_PAD_LEFT); ?></strong></span>
          <span>Date of Issue: <strong><?php echo date('Y-m-d'); ?> BS</strong></span>
        </div>

        <!-- Certificate Body Statement -->
        <div class="font-serif text-sm leading-loose text-slate-800 text-justify mb-12 space-y-4">
          <p>
            This is to certify that <strong>Master/Ms. <?php echo strtoupper(htmlspecialchars($currentStudent['name'] ?? 'Student')); ?></strong>, 
            child of <strong><?php echo htmlspecialchars($currentStudent['father_name'] ?? 'Father'); ?></strong> and 
            <strong><?php echo htmlspecialchars($currentStudent['mother_name'] ?? 'Mother'); ?></strong>, 
            permanent resident of <strong><?php echo htmlspecialchars($currentStudent['address'] ?? 'Kathmandu'); ?></strong>, 
            was a bona fide regular student of this institution studying in <strong><?php echo htmlspecialchars($currentStudent['class_name'] ?? 'Class 10'); ?></strong> 
            during the academic session <strong>2083-84 BS (2026-27 AD)</strong>.
          </p>
          <p>
            According to the official school records, date of birth is <strong><?php echo htmlspecialchars($currentStudent['dob_bs'] ?? '2067-05-14 BS'); ?></strong>. 
            NEB Examination Symbol Number is <strong><?php echo htmlspecialchars($currentStudent['neb_symbol_no'] ?? '27014001A'); ?></strong>.
          </p>
          <p>
            To the best of our institutional knowledge, the student bears an <strong>Exemplary Moral Character</strong>, maintained an institutional attendance rate of <strong><?php echo htmlspecialchars($currentStudent['attendance_rate'] ?? '96.8'); ?>%</strong>, and actively contributed to scientific and academic activities. We wish every success in future academic endeavors.
          </p>
        </div>

        <!-- Signatures & Official Stamp -->
        <div class="grid grid-cols-2 gap-12 pt-8 border-t border-amber-900/30 text-center text-xs font-sans">
          <div>
            <div class="w-16 h-16 rounded-full border-2 border-dashed border-[#E8752F] text-[#E8752F] font-bold text-[9px] flex items-center justify-center mx-auto opacity-70 uppercase leading-tight">
              School Seal<br>2083
            </div>
            <span class="block text-[10px] text-slate-400 mt-1">Official Institutional Seal</span>
          </div>

          <div class="space-y-1 text-right">
            <div class="h-10"></div>
            <div class="w-48 ml-auto border-b-2 border-slate-900"></div>
            <div class="font-bold text-slate-900">Prof. Dr. Ram Bahadur Thapa</div>
            <div class="text-[10px] text-slate-500">Head of Institution / Principal</div>
          </div>
        </div>
      </div>

    </div>

<!-- Issue Certificate Modal -->
<div id="issueCertModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4 no-print">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <h3 class="font-black text-slate-900 text-base">Issue New Official Certificate</h3>
      <button onclick="document.getElementById('issueCertModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="issue_certificate">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Select Student *</label>
        <select name="student_id" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          <?php foreach ($studentsList as $st): ?>
            <option value="<?php echo $st['id']; ?>"><?php echo htmlspecialchars($st['name']); ?> (Roll #<?php echo htmlspecialchars($st['roll_no']); ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Certificate Type *</label>
        <select name="cert_type" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          <option value="Character Certificate">Character Certificate</option>
          <option value="Transfer Certificate (TC)">Transfer Certificate (TC)</option>
          <option value="Bonafide Certificate">Bonafide Certificate</option>
          <option value="Merit Certificate">Merit Certificate</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Remarks / Statement</label>
        <textarea name="remarks" rows="2" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">Good moral conduct and regular attendance.</textarea>
      </div>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('issueCertModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Issue Certificate</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>