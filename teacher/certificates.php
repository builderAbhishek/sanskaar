<?php
// teacher/certificates.php - Certificate Studio (Character, TC & Bonafide Certificates)
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'certificates';
$pageTitle = 'Certificate Studio';
$breadcrumb = 'Administration';

// Fetch Students
$stmt = $pdo->prepare("SELECT id, name, student_code, roll_no, class_name, section_name, neb_symbol_no, father_name, address FROM students WHERE school_id = ? ORDER BY class_id DESC, CAST(roll_no AS UNSIGNED) ASC LIMIT 50");
$stmt->execute([$schoolId]);
$students = $stmt->fetchAll();

$selectedStudentId = (int)($_GET['student_id'] ?? ($students[0]['id'] ?? 1));
$selectedCertType = trim($_GET['cert_type'] ?? 'Character Certificate');

// Find active student
$currentStudent = null;
foreach ($students as $st) {
    if ((int)$st['id'] === $selectedStudentId) {
        $currentStudent = $st;
        break;
    }
}
if (!$currentStudent && !empty($students)) {
    $currentStudent = $students[0];
}

$certNo = 'CERT-2083-' . str_pad((string)($currentStudent['id'] ?? 1), 4, '0', STR_PAD_LEFT);

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 no-print">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Certificate Studio</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Character, Transfer (TC) & Bonafide Certificates</p>
  </div>
  <div class="flex items-center gap-2">
    <button onclick="window.print()" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="printer" class="w-4 h-4"></i>
      <span>Print Certificate</span>
    </button>
  </div>
</div>

<!-- Generator Options (No Print) -->
<div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 flex flex-wrap items-center justify-between gap-3 text-xs no-print">
  <form method="GET" action="certificates.php" class="flex flex-wrap items-center gap-3">
    <div class="flex items-center gap-2">
      <span class="font-bold text-slate-700">Certificate Type:</span>
      <select name="cert_type" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl font-bold text-[#E8752F]">
        <option <?php echo $selectedCertType === 'Character Certificate' ? 'selected' : ''; ?>>Character Certificate</option>
        <option <?php echo $selectedCertType === 'Transfer Certificate (TC)' ? 'selected' : ''; ?>>Transfer Certificate (TC)</option>
        <option <?php echo $selectedCertType === 'Bonafide Student Certificate' ? 'selected' : ''; ?>>Bonafide Student Certificate</option>
      </select>
    </div>

    <div class="flex items-center gap-2">
      <span class="font-bold text-slate-700">Student:</span>
      <select name="student_id" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800">
        <?php foreach ($students as $st): ?>
          <option value="<?php echo $st['id']; ?>" <?php echo $selectedStudentId === (int)$st['id'] ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($st['name']); ?> (<?php echo htmlspecialchars($st['class_name'] ?? 'Class 10'); ?> #<?php echo htmlspecialchars($st['roll_no']); ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </form>
</div>

<!-- Printable Certificate Layout with Ornate Border -->
<div class="max-w-3xl mx-auto bg-amber-50/20 p-10 md:p-14 rounded-3xl border-8 border-double border-amber-800/60 shadow-2xl printable-area text-slate-900 relative">
  
  <div class="text-center pb-6 border-b-2 border-amber-900/30 mb-8">
    <h2 class="text-2xl font-black tracking-tight text-amber-950 uppercase">Kathmandu Valley Secondary School</h2>
    <p class="text-xs font-bold text-amber-800">काठमाडौं भ्याली माध्यमिक विद्यालय</p>
    <p class="text-[11px] text-slate-500 mt-0.5">Maharajgunj-3, Kathmandu, Bagmati Province, Nepal • Tel: +977 1 4720911</p>
    <div class="text-[10px] text-slate-400 font-semibold mt-1">
      Affiliated to National Examinations Board (NEB) • Code: 27014
    </div>

    <div class="mt-6 inline-block px-6 py-1.5 rounded-full border-2 border-amber-800 bg-amber-100/60 text-amber-950 font-black text-sm uppercase tracking-wider">
      <?php echo htmlspecialchars($selectedCertType); ?>
    </div>
  </div>

  <div class="text-right text-xs font-mono text-slate-500 mb-6 flex items-center justify-between">
    <span>Certificate No: <strong class="text-slate-900"><?php echo $certNo; ?></strong></span>
    <span>Date of Issue: <strong class="text-slate-900"><?php echo date('d F Y'); ?></strong></span>
  </div>

  <div class="text-sm leading-loose text-justify text-slate-800 space-y-4 mb-12">
    <p>
      This is to certify that <strong><?php echo htmlspecialchars($currentStudent['name'] ?? 'Aarav Shrestha'); ?></strong>,
      Son / Daughter of <strong><?php echo htmlspecialchars($currentStudent['father_name'] ?? 'Mr. Rajesh Shrestha'); ?></strong>,
      permanent resident of <strong><?php echo htmlspecialchars($currentStudent['address'] ?? 'Maharajgunj-3, Kathmandu'); ?></strong>,
      was a bonafide student of this institution studying in <strong><?php echo htmlspecialchars($currentStudent['class_name'] ?? 'Class 10 (SEE)'); ?></strong>,
      bearing Registration / NEB Symbol Number <strong><?php echo htmlspecialchars($currentStudent['neb_symbol_no'] ?? '27014001A'); ?></strong>.
    </p>
    <p>
      During his / her academic tenure at this school, he / she has maintained diligent academic commitment, cooperative social demeanor, and commendable personal discipline. To the best of our knowledge, he / she bears a good moral character and took an active part in co-curricular disciplines.
    </p>
    <p>
      We wish him / her every success in all future academic pursuits and career aspirations.
    </p>
  </div>

  <div class="pt-10 flex items-end justify-between text-xs font-bold text-slate-900 text-center">
    <div class="border-t border-slate-900 pt-1 w-36">
      Class Teacher
      <div class="text-[10px] text-slate-400 font-normal">Department of Pedagogy</div>
    </div>
    <div class="w-24 h-24 rounded-full border-2 border-dashed border-amber-700/40 flex items-center justify-center text-[10px] text-amber-800/60 uppercase font-serif tracking-widest text-center">
      School Seal
    </div>
    <div class="border-t border-slate-900 pt-1 w-36">
      Headmaster / Principal
      <div class="text-[10px] text-slate-400 font-normal">Prof. Dr. Ram B. Thapa</div>
    </div>
  </div>

</div>

<?php require_once 'includes/footer.php'; ?>
