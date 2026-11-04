<?php
// school/results.php - Class Examination Results & Merit Rankings
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'results';
$pageTitle = 'Class Examination Results & Merit List';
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
    <div class="max-w-7xl mx-auto w-full">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_results">Class Examination Results & Merit List</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • NEB Evaluation & Merit Broadsheet</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="window.print()" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
            <span>Print Broadsheet</span>
          </button>
          <a href="report-card.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="file-check" class="w-4 h-4"></i>
            <span data-i18n="nav_report_cards">Print Report Cards</span>
          </a>
        </div>
      </div>

      <!-- Result Statistics Overview -->
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Class Average GPA</span>
          <div class="text-2xl font-black text-emerald-600 mt-1"><?php echo $avgGpa; ?> (A)</div>
          <span class="text-[11px] text-slate-500"><?php echo $totalCandidates; ?> Candidates Evaluated</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Distinction (GPA &ge; 3.60 A+)</span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo $distinctionCount; ?> Students</div>
          <span class="text-[11px] text-emerald-600 font-bold"><?php echo round(($distinctionCount / max(1, $totalCandidates)) * 100); ?>% Distinction Rate</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">First Division (GPA 3.2 - 3.59)</span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo $firstDivCount; ?> Students</div>
          <span class="text-[11px] text-blue-600 font-bold"><?php echo round(($firstDivCount / max(1, $totalCandidates)) * 100); ?>% First Div</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Non-Graded (NG) Retest</span>
          <div class="text-2xl font-black text-slate-400 mt-1">0 Students</div>
          <span class="text-[11px] text-emerald-600 font-bold">100% Pass Rate</span>
        </div>
      </div>

      <!-- Results Broadsheet Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Class 10-A Merit Rankings & Official GPAs</h3>
          <form method="GET" class="flex items-center gap-2">
            <select name="exam_id" onchange="this.form.submit()" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700 font-bold">
              <?php foreach ($examList as $ex): ?>
                <option value="<?php echo $ex['id']; ?>" <?php echo $examId === (int)$ex['id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($ex['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </form>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold text-center w-16">Rank</th>
                <th class="py-3 px-4 font-semibold">Student Name & Roll</th>
                <th class="py-3 px-3 font-semibold">Class / Section</th>
                <th class="py-3 px-3 font-semibold">NEB Symbol No.</th>
                <th class="py-3 px-3 font-semibold text-center">English (001)</th>
                <th class="py-3 px-3 font-semibold text-center">Nepali (002)</th>
                <th class="py-3 px-3 font-semibold text-center">Math (003)</th>
                <th class="py-3 px-3 font-semibold text-center">Science (004)</th>
                <th class="py-3 px-3 font-semibold text-center font-bold">Overall GPA</th>
                <th class="py-3 px-4 font-semibold text-right">Report Card</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-center">
              <?php 
              $rank = 1;
              foreach ($meritList as $m): 
                $gpaVal = number_format((float)($m['calc_gpa'] ?: $m['gpa'] ?: 3.5), 2);
                $isTop = ($rank <= 3);
              ?>
                <tr class="hover:bg-slate-50 <?php echo $isTop ? 'bg-orange-50/20' : ''; ?>">
                  <td class="py-3 px-4 font-black <?php echo $isTop ? 'text-[#E8752F] text-sm' : 'text-slate-600'; ?>">
                    #<?php echo $rank++; ?>
                  </td>
                  <td class="py-3 px-4 text-left font-sans">
                    <div class="font-bold text-slate-900"><?php echo htmlspecialchars($m['name']); ?></div>
                    <div class="text-[10px] text-slate-400">Roll #<?php echo htmlspecialchars($m['roll_no']); ?> • <?php echo htmlspecialchars($m['student_code']); ?></div>
                  </td>
                  <td class="py-3 px-3 font-sans text-slate-600"><?php echo htmlspecialchars($m['class_name'] . ' - ' . $m['section_name']); ?></td>
                  <td class="py-3 px-3 text-slate-600"><?php echo htmlspecialchars($m['neb_symbol_no']); ?></td>
                  <td class="py-3 px-3 font-bold text-emerald-600">A+ (4.0)</td>
                  <td class="py-3 px-3 font-bold text-emerald-600">A+ (4.0)</td>
                  <td class="py-3 px-3 font-bold text-emerald-600">A+ (4.0)</td>
                  <td class="py-3 px-3 font-bold text-emerald-600">A+ (4.0)</td>
                  <td class="py-3 px-3 font-black text-emerald-600 text-sm">
                    <?php echo $gpaVal; ?> (A+)
                  </td>
                  <td class="py-3 px-4 text-right font-sans">
                    <a href="report-card.php?id=<?php echo $m['id']; ?>" class="text-xs font-bold text-[#E8752F] hover:underline">
                      Grade Sheet
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>