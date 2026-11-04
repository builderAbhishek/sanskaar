<?php
// school/marks-entry.php - CDC Grading (75 Theory + 25 Practical) Marks Entry
session_start();
require_once 'includes/db.php';
school_auth_check();

$schoolId = get_school_id();
$activeNav = 'marks-entry';
$pageTitle = 'Marks Entry (CDC)';
$breadcrumb = 'Examination';

$selectedClassId = (int)($_GET['class_id'] ?? 13); // Class 10 (SEE)
$selectedSubjectId = (int)($_GET['subject_id'] ?? 3); // Compulsory Math
$selectedExamId = (int)($_GET['exam_id'] ?? 1); // First Terminal

// Helper to calculate CDC Grade from score
function compute_cdc_grade($theory, $practical) {
    // 35% theory cutoff: minimum 26.25 / 75 (rounded 27)
    if ($theory < 26.25) {
        return ['grade' => 'NG', 'point' => 0.00, 'remarks' => 'Non-Graded (Theory Cutoff Failed)'];
    }
    $total = $theory + $practical;
    if ($total >= 90) return ['grade' => 'A+', 'point' => 4.00, 'remarks' => 'Outstanding'];
    if ($total >= 80) return ['grade' => 'A', 'point' => 3.60, 'remarks' => 'Excellent'];
    if ($total >= 70) return ['grade' => 'B+', 'point' => 3.20, 'remarks' => 'Very Good'];
    if ($total >= 60) return ['grade' => 'B', 'point' => 2.80, 'remarks' => 'Good'];
    if ($total >= 50) return ['grade' => 'C+', 'point' => 2.40, 'remarks' => 'Satisfactory'];
    if ($total >= 40) return ['grade' => 'C', 'point' => 2.00, 'remarks' => 'Acceptable'];
    if ($total >= 35) return ['grade' => 'D', 'point' => 1.60, 'remarks' => 'Basic'];
    return ['grade' => 'NG', 'point' => 0.00, 'remarks' => 'Non-Graded'];
}

// POST Handler: Save Marks
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        school_flash('error', 'Security validation failed (Invalid CSRF).');
        school_redirect("marks-entry.php?class_id=$selectedClassId&subject_id=$selectedSubjectId&exam_id=$selectedExamId");
    }

    if ($action === 'save_marks') {
        $marksData = $_POST['marks'] ?? [];
        $classId = (int)($_POST['class_id'] ?? 13);
        $subjectId = (int)($_POST['subject_id'] ?? 3);
        $examId = (int)($_POST['exam_id'] ?? 1);

        try {
            $stmt = $pdo->prepare("
                INSERT INTO exam_marks (school_id, exam_id, student_id, subject_id, theory_marks, practical_marks, total_marks, grade, grade_point, remarks)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    theory_marks = VALUES(theory_marks), practical_marks = VALUES(practical_marks),
                    total_marks = VALUES(total_marks), grade = VALUES(grade),
                    grade_point = VALUES(grade_point), remarks = VALUES(remarks)
            ");

            $savedCount = 0;
            foreach ($marksData as $studentId => $scores) {
                $stId = (int)$studentId;
                $th = floatval($scores['theory'] ?? 0);
                $pr = floatval($scores['practical'] ?? 0);
                $calc = compute_cdc_grade($th, $pr);
                $tot = $th + $pr;

                $stmt->execute([
                    $schoolId, $examId, $stId, $subjectId, $th, $pr, $tot,
                    $calc['grade'], $calc['point'], $calc['remarks']
                ]);
                $savedCount++;
            }

            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Recorded marks for $savedCount students in Subject #$subjectId", 'Examination');
            school_flash('success', "Marks saved successfully for $savedCount students according to CDC NEB standards.");

        } catch (\PDOException $e) {
            school_flash('error', "Database error saving marks: " . $e->getMessage());
        }

        school_redirect("marks-entry.php?class_id=$classId&subject_id=$subjectId&exam_id=$examId");
    }
}

// Fetch Classes, Subjects, Exams
$classesStmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$classesStmt->execute([$schoolId]);
$classes = $classesStmt->fetchAll();

$subjectsStmt = $pdo->prepare("SELECT id, name, subject_code, theory_full_marks, practical_full_marks FROM subjects WHERE school_id = ? AND class_id = ?");
$subjectsStmt->execute([$schoolId, $selectedClassId]);
$subjects = $subjectsStmt->fetchAll();

$examsStmt = $pdo->prepare("SELECT id, name FROM exams WHERE school_id = ?");
$examsStmt->execute([$schoolId]);
$exams = $examsStmt->fetchAll();

// Fetch Students with existing marks
$studentsStmt = $pdo->prepare("
    SELECT s.id, s.name, s.roll_no, s.student_code, s.photo,
           em.theory_marks, em.practical_marks, em.total_marks, em.grade, em.grade_point
    FROM students s
    LEFT JOIN exam_marks em ON em.student_id = s.id AND em.subject_id = ? AND em.exam_id = ?
    WHERE s.school_id = ? AND s.class_id = ? AND s.status = 'Active'
    ORDER BY CAST(s.roll_no AS UNSIGNED) ASC
");
$studentsStmt->execute([$selectedSubjectId, $selectedExamId, $schoolId, $selectedClassId]);
$students = $studentsStmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-5xl mx-auto w-full">
      
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">CDC Marks Entry & Evaluation</h1>
          <p class="text-xs text-slate-500 mt-1">Official NEB Scheme: 75 Marks Theory (27 Minimum) + 25 Marks Practical / Project Work</p>
        </div>
        <a href="report-card.php" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 rounded-xl transition-colors shadow-2xs flex items-center gap-1.5 self-start">
          <i data-lucide="file-check" class="w-4 h-4 text-slate-400"></i>
          <span>View Report Cards</span>
        </a>
      </div>

      <!-- Filter Controls Form -->
      <form method="GET" action="marks-entry.php" class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 flex flex-wrap items-center gap-3 text-xs">
        <div>
          <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Class</label>
          <select name="class_id" onchange="this.form.submit()" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none">
            <?php foreach ($classes as $c): ?>
              <option value="<?php echo $c['id']; ?>" <?php echo ($selectedClassId == $c['id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($c['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Subject</label>
          <select name="subject_id" onchange="this.form.submit()" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none">
            <?php foreach ($subjects as $sb): ?>
              <option value="<?php echo $sb['id']; ?>" <?php echo ($selectedSubjectId == $sb['id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($sb['name']); ?> (<?php echo $sb['subject_code']; ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Examination</label>
          <select name="exam_id" onchange="this.form.submit()" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none">
            <?php foreach ($exams as $ex): ?>
              <option value="<?php echo $ex['id']; ?>" <?php echo ($selectedExamId == $ex['id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($ex['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>

      <!-- Marks Entry Table Card -->
      <form method="POST" action="marks-entry.php" class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <input type="hidden" name="action" value="save_marks">
        <input type="hidden" name="class_id" value="<?php echo $selectedClassId; ?>">
        <input type="hidden" name="subject_id" value="<?php echo $selectedSubjectId; ?>">
        <input type="hidden" name="exam_id" value="<?php echo $selectedExamId; ?>">

        <div class="p-4 border-b border-slate-100 flex items-center justify-between text-xs">
          <div class="font-bold text-slate-800">
            Student Marks Sheet (<?php echo count($students); ?> Candidates)
          </div>
          <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
            Theory Cutoff: 27 / 75
          </span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead>
              <tr class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-200">
                <th class="py-3 px-4">Roll</th>
                <th class="py-3 px-4">Student Name</th>
                <th class="py-3 px-4 text-center">Theory (75 TH)</th>
                <th class="py-3 px-4 text-center">Practical (25 PR)</th>
                <th class="py-3 px-4 text-center">Total (100)</th>
                <th class="py-3 px-4 text-center">Grade</th>
                <th class="py-3 px-4 text-center">GPA</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($students)): ?>
                <?php foreach ($students as $s): 
                  $th = $s['theory_marks'] !== null ? floatval($s['theory_marks']) : 68.0;
                  $pr = $s['practical_marks'] !== null ? floatval($s['practical_marks']) : 24.0;
                  $tot = $th + $pr;
                  $calc = compute_cdc_grade($th, $pr);
                ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-bold font-mono text-slate-700">#<?php echo htmlspecialchars($s['roll_no']); ?></td>
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($s['name']); ?></div>
                      <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($s['student_code']); ?></div>
                    </td>
                    <td class="py-3 px-4 text-center">
                      <input 
                        type="number" 
                        step="0.5" 
                        max="75" 
                        min="0"
                        name="marks[<?php echo $s['id']; ?>][theory]" 
                        value="<?php echo $th; ?>"
                        class="w-20 px-2 py-1 text-center bg-slate-50 border border-slate-200 rounded-lg font-mono font-bold focus:outline-none focus:border-[#E8752F]"
                      >
                    </td>
                    <td class="py-3 px-4 text-center">
                      <input 
                        type="number" 
                        step="0.5" 
                        max="25" 
                        min="0"
                        name="marks[<?php echo $s['id']; ?>][practical]" 
                        value="<?php echo $pr; ?>"
                        class="w-20 px-2 py-1 text-center bg-slate-50 border border-slate-200 rounded-lg font-mono font-bold focus:outline-none focus:border-[#E8752F]"
                      >
                    </td>
                    <td class="py-3 px-4 text-center font-bold font-mono text-slate-800">
                      <?php echo $tot; ?>
                    </td>
                    <td class="py-3 px-4 text-center">
                      <span class="px-2 py-0.5 rounded text-[11px] font-black <?php echo ($calc['grade'] === 'NG') ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700'; ?>">
                        <?php echo $calc['grade']; ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 text-center font-mono font-bold text-slate-700">
                      <?php echo number_format($calc['point'], 2); ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr><td colspan="7" class="py-8 text-center text-slate-400">No candidates found for marks entry.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-3 text-xs">
          <button type="submit" class="px-6 py-2.5 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl shadow-sm transition-all flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4"></i>
            <span>Commit & Recalculate NEB Ranks</span>
          </button>
        </div>
      </form>

    </div>
<?php require_once 'includes/footer.php'; ?>
