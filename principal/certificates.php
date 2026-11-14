<?php
// principal/certificates.php - Certificate Studio (Character, TC & Bonafide)
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'certificates';
$pageTitle = 'Certificate Studio';
$breadcrumb = 'Administration';

$selectedStudentId = (int)($_GET['student_id'] ?? 1);
$certType = trim($_GET['type'] ?? 'Character Certificate');

// Fetch Students for dropdown
$studentsStmt = $pdo->prepare("SELECT id, name, class_name, roll_no, neb_symbol_no FROM students WHERE school_id = ? AND status = 'Active' ORDER BY name ASC");
$studentsStmt->execute([$schoolId]);
$studentList = $studentsStmt->fetchAll();

if (!in_array($selectedStudentId, array_column($studentList, 'id')) && !empty($studentList)) {
    $selectedStudentId = (int)$studentList[0]['id'];
}

// Fetch Candidate Info
$stStmt = $pdo->prepare("SELECT * FROM students WHERE id = ? AND school_id = ? LIMIT 1");
$stStmt->execute([$selectedStudentId, $schoolId]);
$candidate = $stStmt->fetch();

// Fetch School Info
$scStmt = $pdo->prepare("SELECT * FROM schools WHERE id = ? LIMIT 1");
$scStmt->execute([$schoolId]);
$school = $scStmt->fetch();

$certNo = 'CC-2083-' . str_pad((string)$selectedStudentId, 4, '0', STR_PAD_LEFT);
$issueDate = '2083-08-15 BS';

// Log certificate generation in unified school_certificates and student_certificates
try {
    $certLog = $pdo->prepare("
        INSERT INTO student_certificates (school_id, student_id, certificate_type, certificate_no, issue_date, conduct)
        VALUES (?, ?, ?, ?, ?, 'Good Moral Character')
    ");
    $certLog->execute([$schoolId, $selectedStudentId, $certType, $certNo, $issueDate]);

    // Master Unified School Certificates Record
    $stmtCheck = $pdo->prepare("SELECT id FROM school_certificates WHERE school_id = ? AND cert_no = ? LIMIT 1");
    $stmtCheck->execute([$schoolId, $certNo]);
    if (!$stmtCheck->fetch()) {
        $unifiedCert = $pdo->prepare("
            INSERT INTO school_certificates (school_id, student_id, cert_no, cert_type, certificate_type, issue_date, conduct, remarks, issued_by, status)
            VALUES (?, ?, ?, ?, ?, ?, 'Good Moral Character', 'Official Certificate Issued by Principal', 'Principal Dr. Ram Bahadur Thapa', 'Issued')
        ");
        $unifiedCert->execute([$schoolId, $selectedStudentId, $certType, $certType, $issueDate]);
    }
} catch (\Exception $e) {}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-4xl mx-auto w-full space-y-6">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 no-print">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Institutional Certificate Studio</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Official Character, Transfer (TC) & Bonafide Documents</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="window.print()" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="printer" class="w-4 h-4"></i>
            <span>Print Official Certificate</span>
          </button>
        </div>
      </div>

      <!-- Generator Options (No Print) -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-wrap items-center justify-between gap-3 text-xs no-print">
        <form method="GET" action="certificates.php" class="flex flex-wrap items-center gap-4 w-full sm:w-auto">
          <div class="flex items-center gap-2">
            <span class="font-bold text-slate-700">Certificate Type:</span>
            <select name="type" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl font-bold text-[#E8752F]">
              <option value="Character Certificate" <?php if ($certType === 'Character Certificate') echo 'selected'; ?>>Character Certificate (चारित्रिक प्रमाणपत्र)</option>
              <option value="School Leaving Certificate (TC)" <?php if ($certType === 'School Leaving Certificate (TC)') echo 'selected'; ?>>School Leaving Transfer Certificate (TC)</option>
              <option value="Bonafide Student Certificate" <?php if ($certType === 'Bonafide Student Certificate') echo 'selected'; ?>>Bonafide Student Certificate</option>
            </select>
          </div>
          <div class="flex items-center gap-2">
            <span class="font-bold text-slate-700">Candidate:</span>
            <select name="student_id" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800">
              <?php foreach ($studentList as $st): ?>
                <option value="<?php echo $st['id']; ?>" <?php if ($selectedStudentId == $st['id']) echo 'selected'; ?>>
                  <?php echo htmlspecialchars($st['name'] . ' (' . $st['class_name'] . ', Roll #' . $st['roll_no'] . ')'); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </form>
      </div>

      <!-- Printable Certificate with Ornate Border -->
      <div class="bg-amber-50/20 p-10 md:p-14 rounded-3xl border-8 border-double border-amber-800/60 shadow-2xl printable-area text-slate-900 relative">
        
        <!-- Header -->
        <div class="text-center border-b-2 border-amber-900/40 pb-5 mb-8">
          <div class="w-16 h-16 rounded-2xl bg-[#E8752F] text-white font-black text-2xl flex items-center justify-center mx-auto shadow-md mb-2">
            KV
          </div>
          <h2 class="text-2xl font-black text-slate-900 tracking-tight uppercase">
            <?php echo htmlspecialchars($school['name'] ?? 'Kathmandu Valley Secondary School'); ?>
          </h2>
          <p class="text-xs font-bold text-slate-700"><?php echo htmlspecialchars($school['nepali_name'] ?? 'काठमाडौं भ्याली माध्यमिक विद्यालय'); ?></p>
          <p class="text-xs text-slate-500">Maharajgunj-3, Kathmandu, Nepal • NEB Code: <?php echo htmlspecialchars($school['school_code'] ?? '27014'); ?></p>
          <div class="mt-4 inline-block px-6 py-1 border-y-2 border-amber-900 font-serif font-black text-lg text-amber-950 uppercase tracking-widest">
            <?php echo htmlspecialchars($certType); ?>
          </div>
        </div>

        <!-- Serial Info -->
        <div class="flex justify-between text-xs font-mono text-slate-600 mb-8">
          <span>Certificate Ref: <strong><?php echo htmlspecialchars($certNo); ?></strong></span>
          <span>Date of Issue: <strong><?php echo htmlspecialchars($issueDate); ?></strong></span>
        </div>

        <!-- Certificate Body Statement -->
        <div class="font-serif text-sm leading-loose text-slate-800 text-justify mb-12 space-y-4">
          <p>
            This is to certify that <strong>Master/Miss <?php echo strtoupper(htmlspecialchars($candidate['name'] ?? 'Aarav Shrestha')); ?></strong>, child of <strong><?php echo htmlspecialchars($candidate['parent_name'] ?? 'Mr. Bikram Shrestha'); ?></strong>, permanent resident of <?php echo htmlspecialchars($candidate['address'] ?? 'Ward No. 3, Maharajgunj, Kathmandu'); ?>, was a bona fide regular student of this institution studying in <strong><?php echo htmlspecialchars($candidate['class_name'] ?? 'Class 10 (Secondary SEE Wing)'); ?></strong> during the academic session <strong>2083-84 BS (2026-27 AD)</strong>.
          </p>
          <p>
            According to the official school records, date of birth is <strong><?php echo htmlspecialchars($candidate['dob_bs'] ?? '2067-05-14 B.S.'); ?></strong>. The National Board Examination Symbol Number is <strong><?php echo htmlspecialchars($candidate['neb_symbol_no'] ?? '27014001A'); ?></strong>.
          </p>
          <p>
            To the best of our institutional knowledge, the student bears a <strong>Good Moral Character</strong>, maintained an outstanding attendance record of <strong><?php echo htmlspecialchars($candidate['attendance_rate'] ?? '96.8%'); ?></strong>, and actively participated in co-curricular scientific and literary clubs. We wish all success in future academic endeavors.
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
            <div class="font-bold text-slate-900"><?php echo htmlspecialchars($school['principal_name'] ?? 'Prof. Dr. Ram Bahadur Thapa'); ?></div>
            <div class="text-[10px] text-slate-500">Head of Institution / Principal</div>
          </div>
        </div>

      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
