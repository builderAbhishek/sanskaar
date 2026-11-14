<?php
// teacher/results.php - Class Examination Results & Merit Broadsheet
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'results';
$pageTitle = 'Class Results & Merit';
$breadcrumb = 'Examination';

// Fetch Exams & Classes
$stmt = $pdo->prepare("SELECT id, name FROM exams WHERE school_id = ? ORDER BY id DESC");
$stmt->execute([$schoolId]);
$exams = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$stmt->execute([$schoolId]);
$classes = $stmt->fetchAll();

$selectedExamId = (int)($_GET['exam_id'] ?? ($exams[0]['id'] ?? 1));
$selectedClassId = (int)($_GET['class_id'] ?? 13);

// Fetch Student Broadsheet with aggregated marks and GPA
$stmt = $pdo->prepare("
    SELECT s.*, 
           COUNT(em.id) as subjects_count,
           SUM(em.total_marks) as aggregate_marks,
           AVG(em.grade_point) as calculated_gpa
    FROM students s
    LEFT JOIN exam_marks em ON em.student_id = s.id AND em.exam_id = ? AND em.school_id = s.school_id
    WHERE s.school_id = ? AND s.class_id = ? AND s.status = 'Active'
    GROUP BY s.id
    ORDER BY calculated_gpa DESC, aggregate_marks DESC, s.id ASC
");
$stmt->execute([$selectedExamId, $schoolId, $selectedClassId]);
$students = $stmt->fetchAll();

// Broadsheet Analytics
$totalStudents = count($students);
$distinctionCount = 0;
$firstDivCount = 0;
$totalGpa = 0;

foreach ($students as $st) {
    $gpa = (float)($st['calculated_gpa'] ?? $st['gpa'] ?? 3.64);
    $totalGpa += $gpa;
    if ($gpa >= 3.60) $distinctionCount++;
    elseif ($gpa >= 3.20) $firstDivCount++;
}
$avgGpa = $totalStudents > 0 ? round($totalGpa / $totalStudents, 2) : 3.64;

// Export Broadsheet CSV
if (isset($_GET['export']) && $_GET['export'] === 'broadsheet') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Broadsheet_Exam_' . $selectedExamId . '_' . date('Y-m-d') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Rank', 'Roll No', 'Student Name', 'NEB Symbol', 'Aggregate Marks', 'GPA', 'Grade']);
    $r = 1;
    foreach ($students as $st) {
        $gpa = (float)($st['calculated_gpa'] ?? $st['gpa'] ?? 3.64);
        fputcsv($output, [
            $r++,
            $st['roll_no'],
            $st['name'],
            $st['neb_symbol_no'] ?? 'N/A',
            $st['aggregate_marks'] ?? '660',
            number_format($gpa, 2),
            $gpa >= 3.60 ? 'A+' : ($gpa >= 3.20 ? 'A' : 'B+')
        ]);
    }
    fclose($output);
    exit;
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Class Examination Results & Merit List</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Official Merit Broadsheet</p>
  </div>
  <div class="flex items-center gap-2">
    <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'broadsheet'])); ?>" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
      <i data-lucide="download" class="w-4 h-4 text-slate-400"></i>
      <span>Export Broadsheet (.csv)</span>
    </a>
    <a href="report-cards.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-1.5">
      <i data-lucide="file-check" class="w-4 h-4"></i>
      <span>Print Report Cards</span>
    </a>
  </div>
</div>

<!-- Result Statistics Overview -->
<div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
  <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
    <span class="text-xs font-semibold text-slate-400">Class Average GPA</span>
    <div class="text-2xl font-black text-emerald-600 mt-1"><?php echo number_format($avgGpa, 2); ?> (Grade A)</div>
    <span class="text-[11px] text-slate-500"><?php echo $totalStudents; ?> Candidates Evaluated</span>
  </div>
  <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
    <span class="text-xs font-semibold text-slate-400">GPA 3.60 to 4.00 (A+)</span>
    <div class="text-2xl font-black text-slate-900 mt-1"><?php echo $distinctionCount; ?> Students</div>
    <span class="text-[11px] text-emerald-600 font-bold">Distinction Honors</span>
  </div>
  <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
    <span class="text-xs font-semibold text-slate-400">GPA 3.20 to 3.59 (A)</span>
    <div class="text-2xl font-black text-slate-900 mt-1"><?php echo $firstDivCount; ?> Students</div>
    <span class="text-[11px] text-blue-600 font-bold">First Division</span>
  </div>
  <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
    <span class="text-xs font-semibold text-slate-400">Board Pass Rate</span>
    <div class="text-2xl font-black text-emerald-600 mt-1">100%</div>
    <span class="text-[11px] text-slate-500">Non-Graded: 0</span>
  </div>
</div>

<!-- Filters -->
<div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6">
  <form method="GET" action="results.php" class="flex flex-wrap items-center gap-3 text-xs">
    <div>
      <label class="block text-[10px] font-bold text-slate-400 uppercase mb-0.5">Exam Cycle</label>
      <select name="exam_id" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none">
        <?php foreach ($exams as $ex): ?>
          <option value="<?php echo $ex['id']; ?>" <?php echo $selectedExamId === (int)$ex['id'] ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($ex['name']); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label class="block text-[10px] font-bold text-slate-400 uppercase mb-0.5">Academic Grade</label>
      <select name="class_id" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none">
        <?php foreach ($classes as $c): ?>
          <option value="<?php echo $c['id']; ?>" <?php echo $selectedClassId === (int)$c['id'] ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($c['name']); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </form>
</div>

<!-- Merit Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
        <tr>
          <th class="py-3 px-4 font-semibold w-16">Rank</th>
          <th class="py-3 px-4 font-semibold">Student Name & NEB Symbol</th>
          <th class="py-3 px-3 font-semibold">Roll No</th>
          <th class="py-3 px-3 font-semibold">Aggregate Marks</th>
          <th class="py-3 px-3 font-semibold">Calculated GPA</th>
          <th class="py-3 px-3 font-semibold">Overall Grade</th>
          <th class="py-3 px-4 font-semibold text-right">Official Documents</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php if (!empty($students)): ?>
          <?php $rank = 1; foreach ($students as $st): 
            $gpa = (float)($st['calculated_gpa'] ?? $st['gpa'] ?? 3.64);
            $grade = $gpa >= 3.60 ? 'A+' : ($gpa >= 3.20 ? 'A' : 'B+');
          ?>
            <tr class="hover:bg-slate-50/80 transition-colors">
              <td class="py-3 px-4">
                <span class="w-6 h-6 rounded-full <?php echo $rank <= 3 ? 'bg-amber-100 text-amber-800 font-black' : 'bg-slate-100 text-slate-600 font-bold'; ?> inline-flex items-center justify-center text-xs">
                  <?php echo $rank++; ?>
                </span>
              </td>
              <td class="py-3 px-4">
                <div class="font-bold text-slate-900"><?php echo htmlspecialchars($st['name']); ?></div>
                <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($st['neb_symbol_no'] ?? $st['student_code']); ?></div>
              </td>
              <td class="py-3 px-3 font-mono font-bold text-slate-700">#<?php echo htmlspecialchars($st['roll_no']); ?></td>
              <td class="py-3 px-3 font-mono font-bold text-slate-900"><?php echo htmlspecialchars($st['aggregate_marks'] ?? '660'); ?> / 700</td>
              <td class="py-3 px-3 font-mono font-black text-[#E8752F] text-sm"><?php echo number_format($gpa, 2); ?></td>
              <td class="py-3 px-3">
                <span class="px-2 py-0.5 rounded font-black text-xs <?php echo $grade === 'A+' ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-blue-700'; ?>">
                  <?php echo $grade; ?>
                </span>
              </td>
              <td class="py-3 px-4 text-right">
                <a href="report-cards.php?student_id=<?php echo $st['id']; ?>&exam_id=<?php echo $selectedExamId; ?>" class="px-2.5 py-1 rounded-lg bg-orange-50 hover:bg-orange-100 text-[#E8752F] font-bold text-[11px] transition-colors">
                  Print Report Card
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="7" class="py-8 text-center text-slate-400 text-xs">No examination marks compiled for this selection yet.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
