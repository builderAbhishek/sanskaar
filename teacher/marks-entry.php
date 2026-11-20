<?php
// teacher/marks-entry.php - Subject Marks Entry Console & NEB GPA Compilation
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'marks-entry';
$pageTitle = 'Marks Entry Console';
$breadcrumb = 'Examination';

// Helper to determine Grade and Grade Point under Nepal CDC / NEB Standards
function compute_cdc_grade(float $theory, float $practical): array {
    $total = $theory + $practical;
    // CDC 2078: minimum 35% in theory (26.25 / 75, minimum 27) and minimum 35% total score
    if ($theory < 27.0 || $total < 35.0) {
        return ['grade' => 'NG', 'point' => 0.00, 'label' => 'Non-Graded (Fail)', 'status' => 'NG'];
    }
    if ($total >= 90) return ['grade' => 'A+', 'point' => 4.00, 'label' => 'Outstanding', 'status' => 'Pass'];
    if ($total >= 80) return ['grade' => 'A',  'point' => 3.60, 'label' => 'Excellent', 'status' => 'Pass'];
    if ($total >= 70) return ['grade' => 'B+', 'point' => 3.20, 'label' => 'Very Good', 'status' => 'Pass'];
    if ($total >= 60) return ['grade' => 'B',  'point' => 2.80, 'label' => 'Good', 'status' => 'Pass'];
    if ($total >= 50) return ['grade' => 'C+', 'point' => 2.40, 'label' => 'Satisfactory', 'status' => 'Pass'];
    if ($total >= 40) return ['grade' => 'C',  'point' => 2.00, 'label' => 'Acceptable', 'status' => 'Pass'];
    if ($total >= 35) return ['grade' => 'D',  'point' => 1.60, 'label' => 'Basic Pass', 'status' => 'Pass'];
    return ['grade' => 'NG', 'point' => 0.00, 'label' => 'Non-Graded', 'status' => 'NG'];
}

function compute_neb_grade(float $theory, float $practical = 0.0): array {
    return compute_cdc_grade($theory, $practical);
}

// Fetch Exams, Classes, Subjects
$stmt = $pdo->prepare("SELECT id, name FROM exams WHERE school_id = ? ORDER BY id DESC");
$stmt->execute([$schoolId]);
$exams = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$stmt->execute([$schoolId]);
$classes = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name, theory_full_marks, practical_full_marks FROM subjects WHERE school_id = ? ORDER BY name ASC");
$stmt->execute([$schoolId]);
$subjects = $stmt->fetchAll();

$selectedExamId = (int)($_GET['exam_id'] ?? ($exams[0]['id'] ?? 1));
$selectedClassId = (int)($_GET['class_id'] ?? 13); // Default Class 10
$selectedSubjId = (int)($_GET['subject_id'] ?? ($subjects[0]['id'] ?? 3));

// POST: Save Marks
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_marks') {
    if (!verify_csrf()) {
        teacher_flash('error', 'Security token mismatch.');
        header("Location: marks-entry.php?exam_id=$selectedExamId&class_id=$selectedClassId&subject_id=$selectedSubjId");
        exit;
    }

    $thMarks = $_POST['theory_marks'] ?? [];
    $prMarks = $_POST['practical_marks'] ?? [];
    $remarksList = $_POST['remarks'] ?? [];
    $savedCount = 0;

    if (!empty($thMarks)) {
        try {
            $pdo->beginTransaction();

            $insertStmt = $pdo->prepare("
                INSERT INTO exam_marks (school_id, exam_id, student_id, subject_id, theory_marks, practical_marks, total_marks, grade, grade_point, remarks)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    theory_marks = VALUES(theory_marks), 
                    practical_marks = VALUES(practical_marks),
                    total_marks = VALUES(total_marks),
                    grade = VALUES(grade),
                    grade_point = VALUES(grade_point),
                    remarks = VALUES(remarks)
            ");

            foreach ($thMarks as $stId => $thVal) {
                $stId = (int)$stId;
                $th = min(75.0, max(0.0, (float)$thVal));
                $pr = min(25.0, max(0.0, (float)($prMarks[$stId] ?? 0.0)));
                $tot = $th + $pr;
                $res = compute_cdc_grade($th, $pr);
                $rem = trim($remarksList[$stId] ?? 'Good performance');

                $insertStmt->execute([
                    $schoolId, $selectedExamId, $stId, $selectedSubjId,
                    $th, $pr, $tot, $res['grade'], $res['point'], $rem
                ]);
                $savedCount++;

                // Update student overall GPA estimate
                $avgStmt = $pdo->prepare("SELECT AVG(grade_point) FROM exam_marks WHERE school_id = ? AND student_id = ?");
                $avgStmt->execute([$schoolId, $stId]);
                $avgGpa = round((float)$avgStmt->fetchColumn(), 2);
                if ($avgGpa > 0) {
                    $upSt = $pdo->prepare("UPDATE students SET gpa = ? WHERE id = ? AND school_id = ?");
                    $upSt->execute([number_format($avgGpa, 2), $stId, $schoolId]);
                }
            }

            $pdo->commit();
            teacher_log($pdo, $schoolId, $teacherId, "Compiled and saved exam marks for $savedCount students in Exam ID $selectedExamId, Subj ID $selectedSubjId", 'Examination');
            teacher_flash('success', "Marks and NEB GPAs successfully compiled and saved for $savedCount students.");
        } catch (\Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            teacher_flash('error', 'Error compiling marks: ' . $e->getMessage());
        }
    }

    header("Location: marks-entry.php?exam_id=$selectedExamId&class_id=$selectedClassId&subject_id=$selectedSubjId");
    exit;
}

// Fetch Students with their existing marks for this exam & subject
$stmt = $pdo->prepare("
    SELECT s.*, 
           em.theory_marks, em.practical_marks, em.total_marks, em.grade, em.grade_point, em.remarks as mark_remarks
    FROM students s
    LEFT JOIN exam_marks em ON em.student_id = s.id AND em.exam_id = ? AND em.subject_id = ? AND em.school_id = s.school_id
    WHERE s.school_id = ? AND s.class_id = ? AND s.status = 'Active'
    ORDER BY CAST(s.roll_no AS UNSIGNED) ASC, s.id ASC
");
$stmt->execute([$selectedExamId, $selectedSubjId, $schoolId, $selectedClassId]);
$students = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Subject Marks Entry Console</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • NEB 75 Theory + 25 Practical Evaluation</p>
  </div>
  <div class="flex items-center gap-2">
    <a href="results.php?exam_id=<?php echo $selectedExamId; ?>" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
      <i data-lucide="award" class="w-4 h-4 text-slate-400"></i>
      <span>Class Merit Ledger</span>
    </a>
    <button type="button" onclick="document.getElementById('marks-form').submit()" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="save" class="w-4 h-4"></i>
      <span>Save & Compile GPAs</span>
    </button>
  </div>
</div>

<!-- Selectors Ribbon -->
<div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6">
  <form method="GET" action="marks-entry.php" class="flex flex-wrap items-center gap-3 text-xs">
    <div>
      <label class="block text-[10px] font-bold text-slate-400 uppercase mb-0.5">Examination Cycle</label>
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

    <div>
      <label class="block text-[10px] font-bold text-slate-400 uppercase mb-0.5">Curriculum Subject</label>
      <select name="subject_id" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl font-bold text-[#E8752F] focus:outline-none">
        <?php foreach ($subjects as $s): ?>
          <option value="<?php echo $s['id']; ?>" <?php echo $selectedSubjId === (int)$s['id'] ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($s['name']); ?> (75 Th + 25 Pr)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </form>
</div>

<!-- Marks Table -->
<form id="marks-form" method="POST" action="marks-entry.php?exam_id=<?php echo $selectedExamId; ?>&class_id=<?php echo $selectedClassId; ?>&subject_id=<?php echo $selectedSubjId; ?>">
  <?php echo csrf_field(); ?>
  <input type="hidden" name="action" value="save_marks">

  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
          <tr>
            <th class="py-3 px-4 font-semibold w-16">Roll</th>
            <th class="py-3 px-4 font-semibold">Student Name & NEB Symbol</th>
            <th class="py-3 px-3 font-semibold w-32">Theory (Max 75)</th>
            <th class="py-3 px-3 font-semibold w-32">Practical (Max 25)</th>
            <th class="py-3 px-3 font-semibold w-24">Total</th>
            <th class="py-3 px-3 font-semibold w-20">Grade</th>
            <th class="py-3 px-4 font-semibold">Teacher Remarks</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php if (!empty($students)): ?>
            <?php foreach ($students as $st): 
              $th = $st['theory_marks'] !== null ? (float)$st['theory_marks'] : 65.0;
              $pr = $st['practical_marks'] !== null ? (float)$st['practical_marks'] : 24.0;
              $tot = $th + $pr;
              $grade = $st['grade'] ?? compute_cdc_grade($th, $pr)['grade'];
            ?>
              <tr class="hover:bg-slate-50/80 transition-colors">
                <td class="py-3 px-4 font-mono font-bold text-slate-900">#<?php echo htmlspecialchars($st['roll_no']); ?></td>
                <td class="py-3 px-4">
                  <div class="font-bold text-slate-900"><?php echo htmlspecialchars($st['name']); ?></div>
                  <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($st['neb_symbol_no'] ?? $st['student_code']); ?></div>
                </td>
                <td class="py-3 px-3">
                  <input 
                    type="number" 
                    step="0.5" 
                    min="0" 
                    max="75" 
                    name="theory_marks[<?php echo $st['id']; ?>]" 
                    value="<?php echo $th; ?>"
                    class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg font-mono font-bold text-slate-800 text-center focus:outline-none focus:border-[#E8752F]"
                  >
                </td>
                <td class="py-3 px-3">
                  <input 
                    type="number" 
                    step="0.5" 
                    min="0" 
                    max="25" 
                    name="practical_marks[<?php echo $st['id']; ?>]" 
                    value="<?php echo $pr; ?>"
                    class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg font-mono font-bold text-slate-800 text-center focus:outline-none focus:border-[#E8752F]"
                  >
                </td>
                <td class="py-3 px-3 font-mono font-black text-slate-900 text-sm">
                  <?php echo $tot; ?>
                </td>
                <td class="py-3 px-3">
                  <span class="px-2 py-0.5 rounded font-black text-xs <?php 
                    if ($grade === 'NG') {
                      echo 'bg-rose-50 text-rose-700';
                    } elseif (in_array($grade, ['A+', 'A'])) {
                      echo 'bg-emerald-50 text-emerald-700';
                    } else {
                      echo 'bg-blue-50 text-blue-700';
                    }
                  ?>">
                    <?php echo $grade; ?>
                  </span>
                </td>
                <td class="py-3 px-4">
                  <input 
                    type="text" 
                    name="remarks[<?php echo $st['id']; ?>]" 
                    value="<?php echo htmlspecialchars($st['mark_remarks'] ?? 'Good performance'); ?>"
                    class="w-full px-2.5 py-1 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-[#E8752F]"
                  >
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="7" class="py-8 text-center text-slate-400 text-xs">No students available in this grade level.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="p-4 bg-slate-50 border-t border-slate-200/80 flex items-center justify-between">
      <span class="text-xs text-slate-500">Loaded <?php echo count($students); ?> students for marks evaluation</span>
      <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
        <i data-lucide="save" class="w-4 h-4"></i>
        <span>Save All Marks & Update GPAs</span>
      </button>
    </div>
  </div>
</form>

<?php require_once 'includes/footer.php'; ?>
