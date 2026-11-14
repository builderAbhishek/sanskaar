<?php
// teacher/question-papers.php - AI Question Paper Studio & CDC Specification Grid
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'question-papers';
$pageTitle = 'Question Paper Studio';
$breadcrumb = 'Resources';

// Fetch Classes & Subjects
$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$stmt->execute([$schoolId]);
$classes = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT DISTINCT name FROM subjects WHERE school_id = ? ORDER BY name ASC");
$stmt->execute([$schoolId]);
$subjects = $stmt->fetchAll();

$selectedClassId = (int)($_GET['class_id'] ?? 13);
$selectedSubject = trim($_GET['subject'] ?? 'Compulsory Mathematics');

// POST: Save Custom Test Paper
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_paper') {
    if (!verify_csrf()) {
        teacher_flash('error', 'Security token mismatch.');
        header("Location: question-papers.php");
        exit;
    }

    $cId = (int)($_POST['class_id'] ?? 13);
    $subName = trim($_POST['subject_name'] ?? 'Compulsory Mathematics');
    $examName = trim($_POST['exam_name'] ?? 'SEE Model Question Paper 2083');
    $marks = (int)($_POST['full_marks'] ?? 75);
    $time = trim($_POST['duration'] ?? '3 Hours');

    try {
        $stmt = $pdo->prepare("
            INSERT INTO question_papers (school_id, teacher_id, class_id, subject_name, exam_name, full_marks, pass_marks, duration)
            VALUES (?, ?, ?, ?, ?, ?, 27, ?)
        ");
        $stmt->execute([$schoolId, $teacherId, $cId, $subName, $examName, $marks, $time]);
        teacher_log($pdo, $schoolId, $teacherId, "Compiled question paper: $examName ($subName)", 'Examination');
        teacher_flash('success', "Question paper '$examName' saved successfully.");
    } catch (\PDOException $e) {
        teacher_flash('error', 'Error saving paper: ' . $e->getMessage());
    }
    header("Location: question-papers.php?class_id=$cId&subject=" . urlencode($subName));
    exit;
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 no-print">
  <div>
    <div class="flex items-center gap-2">
      <h1 class="text-2xl font-black text-slate-900 tracking-tight">Question Paper Studio</h1>
      <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200 uppercase">
        CDC Specification Grid
      </span>
    </div>
    <p class="text-xs text-slate-500 mt-1">Grounded in Nepal Curriculum Development Centre (CDC) & NEB Standards</p>
  </div>
  <div class="flex items-center gap-2">
    <button onclick="window.print()" class="px-4 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-2">
      <i data-lucide="printer" class="w-4 h-4"></i>
      <span>Print Test Paper</span>
    </button>
  </div>
</div>

<!-- Generator Settings Box (No Print) -->
<div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 no-print">
  <form method="GET" action="question-papers.php" class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
    <div>
      <label class="block font-bold text-slate-700 mb-1">Target Class</label>
      <select name="class_id" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800">
        <?php foreach ($classes as $c): ?>
          <option value="<?php echo $c['id']; ?>" <?php echo $selectedClassId === (int)$c['id'] ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($c['name']); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label class="block font-bold text-slate-700 mb-1">Subject</label>
      <select name="subject" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-[#E8752F]">
        <?php foreach ($subjects as $s): ?>
          <option value="<?php echo htmlspecialchars($s['name']); ?>" <?php echo $selectedSubject === $s['name'] ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($s['name']); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="flex items-end">
      <button type="submit" class="w-full py-2.5 px-3 rounded-xl bg-slate-900 text-white font-bold text-xs hover:bg-slate-800 transition-colors">
        Refresh Questions
      </button>
    </div>
  </form>
</div>

<!-- Printable Question Paper Layout -->
<div class="max-w-4xl mx-auto bg-white p-8 md:p-12 rounded-3xl border border-slate-300 shadow-xl printable-area text-slate-900">
  
  <div class="text-center border-b-2 border-slate-900 pb-4 mb-6">
    <h2 class="text-xl font-black uppercase tracking-tight">Kathmandu Valley Secondary School</h2>
    <p class="text-xs font-bold text-slate-700">SEE Model Pre-Board Examination 2083</p>
    <div class="flex items-center justify-between text-xs font-bold text-slate-800 mt-3 pt-2 border-t border-slate-300">
      <div>Subject: <span class="font-black text-[#E8752F]"><?php echo htmlspecialchars($selectedSubject); ?></span></div>
      <div>Class: 10 (SEE Candidates)</div>
      <div>Full Marks: 75 • Pass Marks: 27</div>
      <div>Time: 3 Hours</div>
    </div>
  </div>

  <div class="text-[11px] text-slate-500 italic mb-4">
    Candidates are required to give their answers in their own words as far as practicable. The figures in the margin indicate full marks.
  </div>

  <!-- Questions Body -->
  <div class="space-y-6 text-xs leading-relaxed">
    
    <!-- Group A -->
    <div>
      <div class="font-bold text-slate-900 bg-slate-100 p-2 rounded-lg mb-3">
        Group 'A' (Very Short Answer Questions) [6 × 1 = 6]
      </div>
      <ol class="list-decimal pl-5 space-y-2">
        <li>Write the formula to calculate semi-annual compound interest when principal $P$, rate $R\%$, and time $T$ years are given. <span class="float-right font-bold">[1]</span></li>
        <li>If a cone has radius $r$ and slant height $l$, write its curved surface area formula. <span class="float-right font-bold">[1]</span></li>
        <li>State the relationship between arithmetic mean ($AM$) and geometric mean ($GM$) for two positive numbers. <span class="float-right font-bold">[1]</span></li>
      </ol>
    </div>

    <!-- Group B -->
    <div>
      <div class="font-bold text-slate-900 bg-slate-100 p-2 rounded-lg mb-3">
        Group 'B' (Short Answer Questions) [10 × 2 = 20]
      </div>
      <ol start="4" class="list-decimal pl-5 space-y-2">
        <li>A sum of Rs. 40,000 becomes Rs. 48,400 in 2 years compounded annually. Find the rate of interest per annum. <span class="float-right font-bold">[2]</span></li>
        <li>The total surface area of a solid hemisphere is $462 \text{ cm}^2$. Find its diameter. $(\pi = \frac{22}{7})$. <span class="float-right font-bold">[2]</span></li>
        <li>If $A = \{1, 2, 3, 4, 5\}$ and $B = \{2, 4, 6, 8\}$, find $n(A \cup B)$ and illustrate it in a Venn diagram. <span class="float-right font-bold">[2]</span></li>
      </ol>
    </div>

    <!-- Group C -->
    <div>
      <div class="font-bold text-slate-900 bg-slate-100 p-2 rounded-lg mb-3">
        Group 'C' (Long Answer Questions) [7 × 4 = 28]
      </div>
      <ol start="7" class="list-decimal pl-5 space-y-3">
        <li>A solid combined toy is made of a cone mounted on a hemisphere with a common base radius of $7 \text{ cm}$. If the total height of the toy is $31 \text{ cm}$, calculate the volume and total surface area of the toy. <span class="float-right font-bold">[4]</span></li>
        <li>Prove theoretically that the parallelogram standing on the same base and between the same parallels are equal in area. <span class="float-right font-bold">[4]</span></li>
        <li>Solve the following pair of simultaneous equations graphically: $2x + y = 7$ and $x - y = 2$. <span class="float-right font-bold">[4]</span></li>
      </ol>
    </div>

    <!-- Group D -->
    <div>
      <div class="font-bold text-slate-900 bg-slate-100 p-2 rounded-lg mb-3">
        Group 'D' (Very Long / Higher Ability Questions) [3 × 5 = 15]
      </div>
      <ol start="10" class="list-decimal pl-5 space-y-3">
        <li>Mr. Gurung purchased a laptop for Rs. 1,20,000. Its value depreciates at the rate of $10\%$ per annum for 2 years and $15\%$ per annum in the third year. What will be the book value of the laptop at the end of 3 years? Also determine the total depreciation amount. <span class="float-right font-bold">[5]</span></li>
        <li>Construct a triangle $ABC$ in which $AB = 6 \text{ cm}$, $\angle B = 60^\circ$ and $BC = 7 \text{ cm}$. Then construct a parallelogram equal in area to $\triangle ABC$ having one angle $45^\circ$. <span class="float-right font-bold">[5]</span></li>
      </ol>
    </div>

  </div>

  <div class="text-center pt-8 border-t border-slate-200 mt-8 text-xs font-bold text-slate-400 uppercase tracking-widest">
    — Best of Luck • Department of Mathematics —
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
