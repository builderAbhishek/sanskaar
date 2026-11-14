<?php
// teacher/worksheets.php - AI Classroom Worksheet Studio & Printable Practice Handouts
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'worksheets';
$pageTitle = 'Classroom Worksheets';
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
$selectedTopic = trim($_GET['topic'] ?? 'Compound Interest & Exponential Growth');

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 no-print">
  <div>
    <div class="flex items-center gap-2">
      <h1 class="text-2xl font-black text-slate-900 tracking-tight">Classroom Worksheet Studio</h1>
      <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200 uppercase">
        Daily Practice Handout
      </span>
    </div>
    <p class="text-xs text-slate-500 mt-1">Generate tailored concept drill sheets, multiple choice items & homework handouts</p>
  </div>
  <div class="flex items-center gap-2">
    <button onclick="window.print()" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="printer" class="w-4 h-4"></i>
      <span>Print Student Handout</span>
    </button>
  </div>
</div>

<!-- Controls (No Print) -->
<div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 no-print">
  <form method="GET" action="worksheets.php" class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-xs">
    <div>
      <label class="block font-bold text-slate-700 mb-1">Target Class</label>
      <select name="class_id" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold">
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

    <div>
      <label class="block font-bold text-slate-700 mb-1">Core Topic</label>
      <input type="text" name="topic" value="<?php echo htmlspecialchars($selectedTopic); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold">
    </div>

    <div class="flex items-end">
      <button type="submit" class="w-full py-2.5 px-3 rounded-xl bg-slate-900 text-white font-bold text-xs hover:bg-slate-800 transition-colors">
        Regenerate Worksheet
      </button>
    </div>
  </form>
</div>

<!-- Generated Worksheet (Printable) -->
<div class="max-w-3xl mx-auto bg-white p-8 md:p-10 rounded-3xl border border-slate-300 shadow-xl printable-area text-slate-900">
  
  <div class="border-b-2 border-slate-900 pb-4 mb-6">
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-lg font-black text-slate-900">KATHMANDU VALLEY SECONDARY SCHOOL</h2>
        <p class="text-xs font-bold text-slate-600">Daily Concept Drill Worksheet • Session 2083</p>
      </div>
      <div class="text-right text-xs">
        <span class="font-bold text-[#E8752F]"><?php echo htmlspecialchars($selectedSubject); ?></span>
        <div class="text-slate-500 text-[10px]">Topic: <?php echo htmlspecialchars($selectedTopic); ?></div>
      </div>
    </div>

    <div class="mt-4 pt-2 border-t border-slate-200 grid grid-cols-3 gap-2 text-xs font-mono">
      <div>Student Name: _______________________</div>
      <div>Roll No: _______</div>
      <div>Date: <?php echo date('Y-m-d'); ?></div>
    </div>
  </div>

  <div class="space-y-6 text-xs leading-relaxed">
    
    <!-- Part 1 -->
    <div>
      <h3 class="font-bold text-slate-900 text-xs uppercase mb-2">Part 1: Quick Formula & Concept Derivation</h3>
      <ol class="list-decimal pl-5 space-y-2">
        <li>
          Define annual compounding versus semi-annual compounding. Write down their comparative equations:
          <div class="h-10 border-b border-dashed border-slate-300 mt-2"></div>
        </li>
        <li>
          What happens to the total interest accumulated when the frequency of compounding increases from annually to quarterly?
          <div class="h-10 border-b border-dashed border-slate-300 mt-2"></div>
        </li>
      </ol>
    </div>

    <!-- Part 2 -->
    <div>
      <h3 class="font-bold text-slate-900 text-xs uppercase mb-2">Part 2: Multiple Choice Concept Check</h3>
      <div class="space-y-3 pl-2">
        <div>
          <p>1. If $P = \text{Rs. } 10,000$, $R = 10\%$ p.a., and $T = 2$ years, what is the compound amount ($CA$)?</p>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mt-1.5 font-mono text-[11px]">
            <label class="flex items-center gap-1.5"><input type="checkbox" class="rounded"> (A) Rs. 12,000</label>
            <label class="flex items-center gap-1.5"><input type="checkbox" class="rounded"> (B) Rs. 12,100</label>
            <label class="flex items-center gap-1.5"><input type="checkbox" class="rounded"> (C) Rs. 11,000</label>
            <label class="flex items-center gap-1.5"><input type="checkbox" class="rounded"> (D) Rs. 12,250</label>
          </div>
        </div>

        <div>
          <p>2. The formula for the population $P_T$ after $T$ years with growth rate $R\%$ is given by:</p>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mt-1.5 font-mono text-[11px]">
            <label class="flex items-center gap-1.5"><input type="checkbox" class="rounded"> (A) $P(1 - R/100)^T$</label>
            <label class="flex items-center gap-1.5"><input type="checkbox" class="rounded"> (B) $P(1 + R/100)^T$</label>
            <label class="flex items-center gap-1.5"><input type="checkbox" class="rounded"> (C) $P(1 + TR/100)$</label>
            <label class="flex items-center gap-1.5"><input type="checkbox" class="rounded"> (D) $P(1 + R/1000)^T$</label>
          </div>
        </div>
      </div>
    </div>

    <!-- Part 3 -->
    <div>
      <h3 class="font-bold text-slate-900 text-xs uppercase mb-2">Part 3: Word Problems & Calculations</h3>
      <ol start="3" class="list-decimal pl-5 space-y-4">
        <li>
          A bank offers $12\%$ per annum compound interest compounded half-yearly. If a person deposits Rs. 50,000 for 1.5 years, find the compound interest received.
          <div class="h-20 border border-slate-200 rounded-xl bg-slate-50/50 mt-2 p-2 text-slate-400 italic">
            Show detailed working steps here...
          </div>
        </li>
      </ol>
    </div>

  </div>

  <div class="pt-6 border-t border-slate-200 mt-8 flex items-center justify-between text-[11px] text-slate-400">
    <span>Evaluated by: _______________________</span>
    <span>Score: _____ / 20</span>
  </div>

</div>

<?php require_once 'includes/footer.php'; ?>
