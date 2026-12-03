<?php
// teacher/report-cards.php - Official Printable NEB Grade Sheet & Report Card
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'report-cards';
$pageTitle = 'Official Grade Sheet';
$breadcrumb = 'Examination';

$studentId = (int)($_GET['student_id'] ?? 1);
$examId = (int)($_GET['exam_id'] ?? 1);

// Fetch Student Info
$stmt = $pdo->prepare("
    SELECT s.*, c.name as class_full_name, sec.name as section_full_name
    FROM students s
    LEFT JOIN classes c ON c.id = s.class_id
    LEFT JOIN sections sec ON sec.id = s.section_id
    WHERE s.id = ? AND s.school_id = ?
    LIMIT 1
");
$stmt->execute([$studentId, $schoolId]);
$student = $stmt->fetch();

if (!$student) {
    // Fallback to first student if not found
    $stmt = $pdo->prepare("SELECT * FROM students WHERE school_id = ? ORDER BY id ASC LIMIT 1");
    $stmt->execute([$schoolId]);
    $student = $stmt->fetch();
}

// Fetch Exam Info
$stmt = $pdo->prepare("SELECT * FROM exams WHERE id = ? AND school_id = ? LIMIT 1");
$stmt->execute([$examId, $schoolId]);
$exam = $stmt->fetch() ?: [
    'name' => 'First Terminal Examination 2083',
    'academic_year' => '2083-84 BS'
];

// Fetch Subject-wise marks for this student
$stmt = $pdo->prepare("
    SELECT em.*, sub.subject_code, sub.name as subject_name, sub.credit_hours, sub.theory_full_marks, sub.practical_full_marks
    FROM subjects sub
    LEFT JOIN exam_marks em ON em.subject_id = sub.id AND em.student_id = ? AND em.exam_id = ? AND em.school_id = ?
    WHERE sub.school_id = ? AND sub.class_id = ?
    ORDER BY sub.id ASC
");
$stmt->execute([$student['id'] ?? 0, $examId, $schoolId, $schoolId, $student['class_id'] ?? 0]);
$marks = $stmt->fetchAll();

// Fetch School Info
$schStmt = $pdo->prepare("SELECT name, address, phone, school_code FROM schools WHERE id = ? LIMIT 1");
$schStmt->execute([$schoolId]);
$schoolInfo = $schStmt->fetch() ?: [];

// Calculate Weighted GPA (only from entered marks)
$totalCredit = 0;
$weightedPoints = 0;
$hasAnyMarks = false;
foreach ($marks as $m) {
    if ($m['theory_marks'] !== null || $m['practical_marks'] !== null) {
        $hasAnyMarks = true;
        $ch = (float)($m['credit_hours'] ?? 4.0);
        $gp = (float)($m['grade_point'] ?? 0.0);
        $totalCredit += $ch;
        $weightedPoints += ($ch * $gp);
    }
}
$finalGpa = ($hasAnyMarks && $totalCredit > 0) ? round($weightedPoints / $totalCredit, 2) : 0.00;

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Top Action Bar (No Print) -->
<div class="flex items-center justify-between gap-4 mb-6 no-print">
  <div class="flex items-center gap-3">
    <a href="results.php" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 transition-colors shadow-2xs">
      <i data-lucide="arrow-left" class="w-4 h-4"></i>
    </a>
    <div>
      <h1 class="text-xl font-black text-slate-900 tracking-tight">Official Grade Sheet (NEB Format)</h1>
      <p class="text-xs text-slate-500">
        Candidate: <strong><?php echo htmlspecialchars($student['name'] ?? 'Aarav Shrestha'); ?></strong>
        • NEB Symbol: <strong class="font-mono"><?php echo htmlspecialchars($student['neb_symbol_no'] ?? '27014001A'); ?></strong>
      </p>
    </div>
  </div>

  <div class="flex items-center gap-2">
    <button onclick="window.print()" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="printer" class="w-4 h-4"></i>
      <span>Print Official Grade Sheet</span>
    </button>
  </div>
</div>

<!-- Printable NEB Report Card Document Container -->
<div class="max-w-4xl mx-auto bg-white p-8 md:p-12 rounded-3xl border-2 border-slate-900 shadow-2xl printable-area text-slate-900 relative">
  
  <!-- Institutional Header -->
  <div class="text-center border-b-2 border-slate-900 pb-6 mb-6">
    <div class="flex items-center justify-center gap-3 mb-2">
      <div class="w-14 h-14 rounded-2xl bg-[#E8752F] text-white font-black text-xl flex items-center justify-center shadow-md">
        KV
      </div>
      <div>
        <h2 class="text-2xl font-black text-slate-900 tracking-tight"><?php echo htmlspecialchars(strtoupper($schoolInfo['name'] ?? 'SANSKAAR SCHOOL')); ?></h2>
        <p class="text-xs font-bold text-slate-700"><?php echo htmlspecialchars($schoolInfo['address'] ?? 'Nepal'); ?></p>
      </div>
    </div>
    <p class="text-xs text-slate-500"><?php echo htmlspecialchars($schoolInfo['address'] ?? ''); ?> • Tel: <?php echo htmlspecialchars($schoolInfo['phone'] ?? 'N/A'); ?></p>
    <div class="text-[11px] text-slate-500 mt-1 font-semibold">
      <span>Affiliated to National Examinations Board (NEB)</span> • <span>Institution Code: <?php echo htmlspecialchars($schoolInfo['neb_code'] ?? 'N/A'); ?></span>
    </div>
    <div class="mt-3 inline-block px-4 py-1 rounded-full bg-slate-900 text-white font-bold text-xs uppercase tracking-wider">
      <?php echo htmlspecialchars($exam['name'] ?? 'First Terminal Examination 2083'); ?> • Academic Session <?php echo htmlspecialchars($exam['academic_year'] ?? '2083-84 BS'); ?>
    </div>
  </div>

  <!-- Student Particulars -->
  <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs mb-6 pb-6 border-b border-slate-200">
    <div>
      <span class="text-slate-400 block text-[11px]">Student's Name:</span>
      <strong class="text-slate-900 text-sm block"><?php echo htmlspecialchars($student['name'] ?? 'Aarav Shrestha'); ?></strong>
      <span class="text-[10px] text-slate-500"><?php echo htmlspecialchars($student['nepali_name'] ?? 'आरव श्रेष्ठ'); ?></span>
    </div>
    <div>
      <span class="text-slate-400 block text-[11px]">NEB Symbol Number:</span>
      <strong class="text-slate-900 font-mono text-sm block"><?php echo htmlspecialchars($student['neb_symbol_no'] ?? '27014001A'); ?></strong>
      <span class="text-[10px] text-slate-500">Adm: <?php echo htmlspecialchars($student['admission_no'] ?? 'ADM-1001'); ?></span>
    </div>
    <div>
      <span class="text-slate-400 block text-[11px]">Academic Grade & Sec:</span>
      <strong class="text-slate-900 block"><?php echo htmlspecialchars($student['class_name'] ?? 'Class 10 (SEE)'); ?></strong>
      <span class="text-[10px] text-slate-500">Roll No: #<?php echo htmlspecialchars($student['roll_no'] ?? '01'); ?></span>
    </div>
    <div>
      <span class="text-slate-400 block text-[11px]">Date of Birth:</span>
      <strong class="text-slate-900 block"><?php echo htmlspecialchars($student['dob_bs'] ?? '2067-01-12 BS'); ?></strong>
      <span class="text-[10px] text-slate-500"><?php echo htmlspecialchars($student['dob_ad'] ?? '2010-07-30 AD'); ?></span>
    </div>
  </div>

  <!-- Marks Table -->
  <div class="overflow-x-auto mb-6">
    <table class="w-full text-left text-xs border border-slate-900">
      <thead class="bg-slate-100 border-b border-slate-900 text-slate-900 font-bold">
        <tr>
          <th class="py-2.5 px-3 border-r border-slate-900">Code</th>
          <th class="py-2.5 px-3 border-r border-slate-900">Subjects</th>
          <th class="py-2.5 px-2 text-center border-r border-slate-900">Credit</th>
          <th class="py-2.5 px-2 text-center border-r border-slate-900">Theory (75)</th>
          <th class="py-2.5 px-2 text-center border-r border-slate-900">Practical (25)</th>
          <th class="py-2.5 px-2 text-center border-r border-slate-900">Total (100)</th>
          <th class="py-2.5 px-2 text-center border-r border-slate-900">Final Grade</th>
          <th class="py-2.5 px-2 text-center">Grade Point</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-300">
        <?php if (!empty($marks)): foreach ($marks as $m): 
          $isEntered = ($m['theory_marks'] !== null || $m['practical_marks'] !== null);
          $th = $isEntered ? (float)$m['theory_marks'] : 0;
          $pr = $isEntered ? (float)$m['practical_marks'] : 0;
          $tot = $th + $pr;
          $grd = $isEntered ? ($m['grade'] ?? 'NG') : 'Pending';
          $gp = $isEntered ? (float)($m['grade_point'] ?? 0.00) : 0.00;
        ?>
          <tr>
            <td class="py-2 px-3 border-r border-slate-300 font-mono font-bold"><?php echo htmlspecialchars($m['subject_code'] ?? 'MTH-103'); ?></td>
            <td class="py-2 px-3 border-r border-slate-300 font-semibold text-slate-900"><?php echo htmlspecialchars($m['subject_name'] ?? $m['name']); ?></td>
            <td class="py-2 px-2 text-center border-r border-slate-300 font-bold"><?php echo htmlspecialchars($m['credit_hours'] ?? '4.0'); ?></td>
            <td class="py-2 px-2 text-center border-r border-slate-300 font-mono"><?php echo $th; ?></td>
            <td class="py-2 px-2 text-center border-r border-slate-300 font-mono"><?php echo $pr; ?></td>
            <td class="py-2 px-2 text-center border-r border-slate-300 font-mono font-bold"><?php echo $tot; ?></td>
            <td class="py-2 px-2 text-center border-r border-slate-300 font-black text-slate-900"><?php echo $grd; ?></td>
            <td class="py-2 px-2 text-center font-mono font-bold"><?php echo number_format($gp, 2); ?></td>
          </tr>
        <?php endforeach; else: ?>
          <tr>
            <td colspan="8" class="py-6 text-center text-slate-400">No subjects or marks found for this student/exam.</td>
          </tr>
        <?php endif; ?>
      </tbody>
      <tfoot class="bg-slate-50 border-t-2 border-slate-900 font-bold">
        <tr>
          <td colspan="6" class="py-3 px-4 border-r border-slate-900 text-right uppercase tracking-wider text-xs">
            Grade Point Average (GPA):
          </td>
          <td colspan="2" class="py-3 px-4 text-center font-black font-mono text-base text-[#E8752F]">
            <?php echo number_format($finalGpa, 2); ?>
          </td>
        </tr>
      </tfoot>
    </table>
  </div>

  <!-- Grading Legend & Signatures -->
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-4 border-t border-slate-200 text-[10px] text-slate-500">
    <div>
      <span class="font-bold text-slate-700 block mb-1">NEB Grading Scale:</span>
      <p>90-100: A+ (Outstanding 4.0) • 80-89: A (Excellent 3.6) • 70-79: B+ (Very Good 3.2) • 60-69: B (Good 2.8) • 50-59: C+ (Satisfactory 2.4) • Below 35: NG (Non-Graded)</p>
    </div>
    <div class="flex items-end justify-between pt-8 sm:pt-12 text-center text-xs font-bold text-slate-900">
      <div class="border-t border-slate-900 pt-1 w-28">
        Class Teacher
      </div>
      <div class="border-t border-slate-900 pt-1 w-28">
        Exam Controller
      </div>
      <div class="border-t border-slate-900 pt-1 w-28">
        Principal
      </div>
    </div>
  </div>

</div>

<?php require_once 'includes/footer.php'; ?>
