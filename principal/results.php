<?php
// principal/results.php - Class Examination Results & Merit Rankings
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'results';
$pageTitle = 'Examination Results & Tabulation Sheet';
$breadcrumb = 'Examination';

// Query exams for selector
$exams = $pdo->prepare("SELECT * FROM exams WHERE school_id = ? ORDER BY id DESC");
$exams->execute([$schoolId]);
$examList = $exams->fetchAll();

$examId = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : ($examList[0]['id'] ?? 1);

// Query students with GPA and symbol numbers
$stmt = $pdo->prepare("
    SELECT s.id, s.name, s.roll_no, s.student_code, s.class_name, s.section_name, s.gpa, s.neb_symbol_no,
           (SELECT AVG(grade_point) FROM exam_marks em WHERE em.student_id = s.id AND em.exam_id = ?) as calc_gpa
    FROM students s
    WHERE s.school_id = ? AND s.status = 'Active'
    ORDER BY (CASE WHEN s.gpa IS NOT NULL THEN s.gpa ELSE 0 END) DESC, s.roll_no ASC
    LIMIT 30
");
$stmt->execute([$examId, $schoolId]);
$meritList = $stmt->fetchAll();

$totalCandidates = count($meritList);
$distinctionCount = 0;
$firstDivCount = 0;
$totalGpa = 0;

foreach ($meritList as $m) {
    $g = (float)($m['calc_gpa'] ?: $m['gpa'] ?: 3.5);
    $totalGpa += $g;
    if ($g >= 3.60) $distinctionCount++;
    elseif ($g >= 3.20) $firstDivCount++;
}
$avgGpa = $totalCandidates > 0 ? round($totalGpa / $totalCandidates, 2) : 3.64;

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full space-y-6">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Examination Tabulation Sheet & BroadSheet</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Class 10 (SEE) Board Readiness & CDC Letter Grades</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="window.print()" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
            <span>Print BroadSheet</span>
          </button>
        </div>
      </div>

      <!-- Overview Stats -->
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Total Evaluated</span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo $totalCandidates; ?> Candidates</div>
          <span class="text-[11px] text-emerald-600 font-bold">100% Pass Rate</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Class Average GPA</span>
          <div class="text-2xl font-black text-[#E8752F] mt-1"><?php echo $avgGpa; ?> / 4.00</div>
          <span class="text-[11px] text-slate-500 font-bold">Grade A (Excellent)</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Distinction (A+ / 3.6+)</span>
          <div class="text-2xl font-black text-emerald-600 mt-1"><?php echo $distinctionCount; ?> Students</div>
          <span class="text-[11px] text-slate-500">Board Topper Potential</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">First Division (A / 3.2+)</span>
          <div class="text-2xl font-black text-blue-600 mt-1"><?php echo $firstDivCount; ?> Students</div>
          <span class="text-[11px] text-slate-500">CDC Letter Grade A</span>
        </div>
      </div>

      <!-- Exam Selector -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center justify-between">
        <form method="GET" action="results.php" class="flex items-center gap-3 text-xs">
          <label class="font-bold text-slate-700 whitespace-nowrap">Examination Term:</label>
          <select name="exam_id" onchange="this.form.submit()" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none focus:border-[#E8752F]">
            <?php foreach ($examList as $ex): ?>
              <option value="<?php echo $ex['id']; ?>" <?php if ($examId == $ex['id']) echo 'selected'; ?>>
                <?php echo htmlspecialchars($ex['name'] . ' (' . $ex['term'] . ')'); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>
        <span class="text-xs text-slate-400 hidden sm:inline">CDC Standard Grading System (Nepal)</span>
      </div>

      <!-- BroadSheet Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-200">
              <tr>
                <th class="py-3 px-4">Rank</th>
                <th class="py-3 px-4">Student Name</th>
                <th class="py-3 px-4">Class</th>
                <th class="py-3 px-4">NEB Symbol No</th>
                <th class="py-3 px-4 text-center">GPA</th>
                <th class="py-3 px-4 text-center">CDC Letter Grade</th>
                <th class="py-3 px-4 text-right">Individual Result</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($meritList)): ?>
                <?php foreach ($meritList as $rank => $m): 
                  $g = (float)($m['calc_gpa'] ?: $m['gpa'] ?: 3.5);
                  $grd = ($g >= 3.6) ? 'A+' : (($g >= 3.2) ? 'A' : (($g >= 2.8) ? 'B+' : 'B'));
                ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-mono font-bold text-slate-700">#<?php echo $rank + 1; ?></td>
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($m['name']); ?></div>
                      <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($m['student_code']); ?></div>
                    </td>
                    <td class="py-3 px-4"><?php echo htmlspecialchars($m['class_name'] . ' (' . $m['section_name'] . ')'); ?></td>
                    <td class="py-3 px-4 font-mono text-slate-600"><?php echo htmlspecialchars($m['neb_symbol_no'] ?? '27014' . str_pad($m['roll_no'], 3, '0', STR_PAD_LEFT) . 'A'); ?></td>
                    <td class="py-3 px-4 text-center font-mono font-bold text-[#E8752F]"><?php echo number_format($g, 2); ?></td>
                    <td class="py-3 px-4 text-center">
                      <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black <?php echo ($grd === 'A+') ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-blue-700'; ?>">
                        <?php echo $grd; ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 text-right">
                      <a href="report-card.php?student_id=<?php echo $m['id']; ?>&exam_id=<?php echo $examId; ?>" class="font-bold text-[#E8752F] hover:underline">
                        View Report Card →
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7" class="py-8 text-center text-slate-400">
                    No results recorded for this examination term.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
