<?php
// principal/report-card.php - Official National Examinations Board (NEB) CDC Grade Sheet
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'report-card';
$pageTitle = 'Official NEB Report Card';
$breadcrumb = 'Examination';

$studentId = (int)($_GET['student_id'] ?? ($_GET['id'] ?? 1));

// Fetch Student Info
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ? AND school_id = ? LIMIT 1");
$stmt->execute([$studentId, $schoolId]);
$student = $stmt->fetch();

if (!$student) {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE school_id = ? LIMIT 1");
    $stmt->execute([$schoolId]);
    $student = $stmt->fetch();
    $studentId = (int)($student['id'] ?? 1);
}

// Fetch School Info
$schoolStmt = $pdo->prepare("SELECT * FROM schools WHERE id = ? LIMIT 1");
$schoolStmt->execute([$schoolId]);
$school = $schoolStmt->fetch();

// Fetch Marks breakdown
$subjectMarks = [];
if ($student) {
    $marksStmt = $pdo->prepare("
        SELECT em.*, s.name as subject_name, s.nepali_name as subject_nepali, s.subject_code, s.credit_hours
        FROM exam_marks em
        JOIN subjects s ON s.id = em.subject_id
        WHERE em.student_id = ? AND em.school_id = ?
        ORDER BY s.id ASC
    ");
    $marksStmt->execute([$studentId, $schoolId]);
    $subjectMarks = $marksStmt->fetchAll();
}

$totCredits = 0;
$weightedGp = 0;
foreach ($subjectMarks as $m) {
    $ch = floatval($m['credit_hours'] ?: 4.0);
    $totCredits += $ch;
    $weightedGp += ($ch * floatval($m['grade_point']));
}
$finalGpa = ($totCredits > 0) ? round($weightedGp / $totCredits, 2) : 0.00;

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-4xl mx-auto w-full space-y-6">

      <!-- Action Bar -->
      <div class="flex items-center justify-between no-print">
        <a href="results.php" class="text-xs font-semibold text-slate-500 hover:text-slate-800 flex items-center gap-1.5">
          <i data-lucide="arrow-left" class="w-4 h-4"></i>
          <span>Return to BroadSheet</span>
        </a>
        <button onclick="window.print()" class="px-5 py-2.5 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl text-xs transition-all shadow-md flex items-center gap-2">
          <i data-lucide="printer" class="w-4 h-4"></i>
          <span>Print Official NEB Grade Sheet</span>
        </button>
      </div>

      <!-- Printable Official NEB Card -->
      <?php if (!$student): ?>
        <div class="bg-white p-10 rounded-3xl border border-slate-200 shadow-sm text-center space-y-3">
          <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
            <i data-lucide="file-text" class="w-6 h-6"></i>
          </div>
          <h2 class="text-lg font-bold text-slate-900">No Student Record Found</h2>
          <p class="text-xs text-slate-500">There are no enrolled students in this school yet to generate a report card.</p>
          <a href="students.php" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Go to Students</a>
        </div>
      <?php else: ?>
      <div class="bg-white p-8 sm:p-12 rounded-3xl border border-slate-300 shadow-xl space-y-6 text-slate-900 printable-area relative">
        
        <!-- Header -->
        <div class="text-center border-b-2 border-slate-900 pb-5">
          <div class="w-16 h-16 rounded-2xl bg-[#E8752F] text-white font-black text-2xl flex items-center justify-center mx-auto shadow-md mb-2">
            KV
          </div>
          <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight uppercase">
            <?php echo htmlspecialchars($school['name'] ?? 'Kathmandu Valley Secondary School'); ?>
          </h2>
          <p class="text-xs font-bold text-slate-700"><?php echo htmlspecialchars($school['nepali_name'] ?? 'काठमाडौं भ्याली माध्यमिक विद्यालय'); ?></p>
          <p class="text-[11px] text-slate-500">Maharajgunj-3, Kathmandu, Nepal • NEB Code: <?php echo htmlspecialchars($school['school_code'] ?? '27014'); ?></p>
          <div class="mt-3 inline-block px-4 py-1 border-y border-slate-800 font-bold text-xs uppercase tracking-widest bg-slate-50">
            Progress Report Card • First Terminal Examination 2083
          </div>
        </div>

        <!-- Student Particulars -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs">
          <div>
            <span class="text-slate-400 block text-[10px]">Candidate Name:</span>
            <strong class="text-slate-900 font-bold"><?php echo htmlspecialchars($student['name']); ?></strong>
          </div>
          <div>
            <span class="text-slate-400 block text-[10px]">Symbol Number:</span>
            <strong class="font-mono text-slate-900 font-bold"><?php echo htmlspecialchars($student['neb_symbol_no'] ?? '27014001A'); ?></strong>
          </div>
          <div>
            <span class="text-slate-400 block text-[10px]">Class & Wing:</span>
            <strong class="text-slate-900 font-bold"><?php echo htmlspecialchars($student['class_name'] . ' (' . $student['section_name'] . ')'); ?></strong>
          </div>
          <div>
            <span class="text-slate-400 block text-[10px]">Roll Number:</span>
            <strong class="font-mono text-slate-900 font-bold">#<?php echo htmlspecialchars($student['roll_no']); ?></strong>
          </div>
        </div>

        <!-- Grades Table -->
        <div class="border border-slate-200 rounded-2xl overflow-hidden">
          <table class="w-full text-left text-xs border-collapse">
            <thead>
              <tr class="bg-slate-100 font-bold text-slate-700 border-b border-slate-200">
                <th class="py-2.5 px-3 border-r border-slate-200">Code</th>
                <th class="py-2.5 px-4 border-r border-slate-200">Subject Name</th>
                <th class="py-2.5 px-3 border-r border-slate-200 text-center">Credit (CH)</th>
                <th class="py-2.5 px-3 border-r border-slate-200 text-center">Theory (75)</th>
                <th class="py-2.5 px-3 border-r border-slate-200 text-center">Practical (25)</th>
                <th class="py-2.5 px-3 border-r border-slate-200 text-center">Grade</th>
                <th class="py-2.5 px-3 text-center">Grade Point</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($subjectMarks as $m): ?>
                <tr>
                  <td class="py-2.5 px-3 font-mono text-slate-500 border-r border-slate-200"><?php echo htmlspecialchars($m['subject_code']); ?></td>
                  <td class="py-2.5 px-4 font-bold text-slate-900 border-r border-slate-200">
                    <?php echo htmlspecialchars($m['subject_name']); ?>
                    <?php if (!empty($m['subject_nepali'])): ?>
                      <span class="text-[10px] text-slate-400 block font-normal"><?php echo htmlspecialchars($m['subject_nepali']); ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="py-2.5 px-3 text-center font-mono border-r border-slate-200"><?php echo htmlspecialchars($m['credit_hours']); ?></td>
                  <td class="py-2.5 px-3 text-center font-mono border-r border-slate-200"><?php echo htmlspecialchars($m['theory_marks']); ?></td>
                  <td class="py-2.5 px-3 text-center font-mono border-r border-slate-200"><?php echo htmlspecialchars($m['practical_marks']); ?></td>
                  <td class="py-2.5 px-3 text-center font-black border-r border-slate-200 text-emerald-700"><?php echo htmlspecialchars($m['grade']); ?></td>
                  <td class="py-2.5 px-3 text-center font-mono font-bold"><?php echo number_format($m['grade_point'], 2); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr class="bg-orange-50/60 font-black text-slate-900 border-t-2 border-slate-300">
                <td colspan="5" class="py-3 px-4 text-right">Grade Point Average (GPA):</td>
                <td colspan="2" class="py-3 px-4 text-center font-mono text-base text-[#E8752F]">
                  <?php echo number_format($finalGpa, 2); ?> (A+)
                </td>
              </tr>
            </tfoot>
          </table>
        </div>

        <!-- Remarks & Signatures -->
        <div class="space-y-4 pt-2">
          <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs">
            <span class="font-bold text-slate-700 block mb-0.5">Principal's Institutional Remarks:</span>
            <p class="text-slate-600 leading-relaxed italic">
              "<?php echo htmlspecialchars($student['name']); ?> demonstrates outstanding scholastic discipline, scientific inquiry, and civic responsibility. Well prepared for the upcoming National Board SEE Examinations."
            </p>
          </div>

          <div class="pt-8 flex items-end justify-between text-xs text-center">
            <div class="space-y-1">
              <div class="w-36 border-b border-slate-400 pb-4 text-[10px] font-script italic">Mrs. Sunita Shrestha</div>
              <div class="font-bold text-slate-800">Class Teacher</div>
            </div>

            <div class="space-y-1">
              <div class="w-20 h-20 rounded-full border-2 border-dashed border-slate-300 mx-auto flex items-center justify-center font-mono text-[9px] text-slate-400 uppercase">
                [School Seal]
              </div>
              <div class="text-[10px] text-slate-400">Issue Date: 15 Mangsir 2083</div>
            </div>

            <div class="space-y-1">
              <div class="w-36 border-b border-slate-400 pb-4 text-[10px] font-script italic">Prof. Dr. Ram B. Thapa</div>
              <div class="font-bold text-slate-800">Principal</div>
            </div>
          </div>
        </div>

      </div>
      <?php endif; ?>

    </div>

<?php require_once 'includes/footer.php'; ?>
