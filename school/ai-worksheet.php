<?php
// school/ai-worksheet.php - AI Classroom Worksheet Studio
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'ai-worksheet';
$pageTitle = 'AI Classroom Worksheet Studio';
$breadcrumb = 'Smart & AI Features';

// Subjects
$subStmt = $pdo->prepare("SELECT * FROM subjects WHERE school_id = ? ORDER BY name ASC");
$subStmt->execute([$schoolId]);
$subjects = $subStmt->fetchAll();

$topic = trim($_GET['topic'] ?? 'Heredity & DNA Structure');
$subjectName = trim($_GET['subject'] ?? 'Science & Technology');

// POST: Regenerate Worksheet
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generate_worksheet') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('ai-worksheet.php');
    }

    $subjectName = trim($_POST['subject_name'] ?? 'Science & Technology');
    $topic = trim($_POST['topic'] ?? 'Compound Interest');
    school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Generated AI practice drill sheet for $topic ($subjectName)", 'AI');
    school_flash('success', "AI Worksheet for '$topic' generated and ready for student handout printing.");
    school_redirect('ai-worksheet.php?subject=' . urlencode($subjectName) . '&topic=' . urlencode($topic));
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">

      <!-- Header (No Print) -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 no-print">
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_ai_worksheet">AI Classroom Worksheet Studio</h1>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200 uppercase">
              Daily Practice Generator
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

      <!-- Generator Box (No Print) -->
      <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 no-print">
        <form method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <input type="hidden" name="action" value="generate_worksheet">
          <div>
            <label class="block font-bold text-slate-700 mb-1">Subject</label>
            <select name="subject_name" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800">
              <?php foreach ($subjects as $s): ?>
                <option value="<?php echo htmlspecialchars($s['name']); ?>" <?php echo $subjectName === $s['name'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($s['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block font-bold text-slate-700 mb-1">Chapter / Concept Topic</label>
            <input type="text" name="topic" value="<?php echo htmlspecialchars($topic); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-[#E8752F]">
          </div>
          <div class="flex items-end">
            <button type="submit" class="w-full py-2 px-4 rounded-xl bg-[#E8752F] text-white font-bold hover:bg-[#D46320] transition-colors shadow-sm flex items-center justify-center gap-2">
              <i data-lucide="sparkles" class="w-4 h-4"></i>
              <span>Generate New Drill</span>
            </button>
          </div>
        </form>
      </div>

      <!-- Generated Worksheet (Printable) -->
      <div class="max-w-3xl mx-auto bg-white p-8 md:p-10 rounded-3xl border border-slate-200 shadow-xl printable-area text-slate-900">
        <div class="border-b-2 border-slate-900 pb-4 mb-6">
          <div class="flex items-center justify-between">
            <div>
              <h2 class="text-lg font-black text-slate-900">KATHMANDU VALLEY SECONDARY SCHOOL</h2>
              <p class="text-xs font-bold text-slate-600">Daily Concept Drill Worksheet • Session 2083</p>
            </div>
            <div class="text-right text-xs">
              <span class="font-bold text-[#E8752F]"><?php echo htmlspecialchars($subjectName); ?></span>
              <div class="text-slate-400 text-[10px]">Topic: <?php echo htmlspecialchars($topic); ?></div>
            </div>
          </div>

          <div class="mt-4 pt-2 border-t border-slate-200 grid grid-cols-3 gap-2 text-xs font-mono">
            <div>Student Name: _______________________</div>
            <div>Class 10 - Sec: _____</div>
            <div>Roll No: _______</div>
          </div>
        </div>

        <div class="space-y-6 text-xs leading-relaxed">
          <!-- Section 1: MCQs -->
          <div>
            <h4 class="font-bold text-slate-900 mb-2 uppercase tracking-wider text-[11px]">Part A: Multiple Choice Questions (Select the single best answer)</h4>
            <div class="space-y-3 pl-2">
              <div>
                <p><strong>1.</strong> Which nitrogenous base is present in RNA but absent in DNA molecule?</p>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mt-1 text-slate-700 pl-3">
                  <label class="flex items-center gap-1.5"><input type="radio" name="q1"> (A) Adenine</label>
                  <label class="flex items-center gap-1.5"><input type="radio" name="q1"> (B) Thymine</label>
                  <label class="flex items-center gap-1.5"><input type="radio" name="q1"> (C) Uracil</label>
                  <label class="flex items-center gap-1.5"><input type="radio" name="q1"> (D) Guanine</label>
                </div>
              </div>

              <div>
                <p><strong>2.</strong> In a cross between pure tall pea plants (TT) and pure dwarf pea plants (tt), what will be the phenotypic ratio in the F2 generation?</p>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mt-1 text-slate-700 pl-3">
                  <label class="flex items-center gap-1.5"><input type="radio" name="q2"> (A) 1:2:1</label>
                  <label class="flex items-center gap-1.5"><input type="radio" name="q2"> (B) 3:1</label>
                  <label class="flex items-center gap-1.5"><input type="radio" name="q2"> (C) 9:3:3:1</label>
                  <label class="flex items-center gap-1.5"><input type="radio" name="q2"> (D) 2:1</label>
                </div>
              </div>
            </div>
          </div>

          <!-- Section 2: Fill in the Blanks -->
          <div>
            <h4 class="font-bold text-slate-900 mb-2 uppercase tracking-wider text-[11px]">Part B: Fill in the Blanks with Appropriate Scientific Terms</h4>
            <div class="space-y-2.5 pl-2">
              <p><strong>3.</strong> Gregor Johann Mendel conducted his classical genetic hybridization experiments on the plant named _______________________________.</p>
              <p><strong>4.</strong> In human somatic cells, there are exactly ____________ pairs of autosomes and ____________ pair of sex chromosomes.</p>
              <p><strong>5.</strong> The functional segments of DNA that determine specific biological traits are termed as ______________________.</p>
            </div>
          </div>

          <!-- Section 3: Short Diagram Question -->
          <div>
            <h4 class="font-bold text-slate-900 mb-2 uppercase tracking-wider text-[11px]">Part C: Conceptual Diagram & Cross</h4>
            <p><strong>6.</strong> Construct a Punnett Square demonstrating the inheritance of sex in human offspring. What is the mathematical probability of having a female child?</p>
            <div class="h-28 border border-dashed border-slate-300 rounded-xl my-2 flex items-center justify-center text-slate-400 italic">
              [Work Area / Punnett Square Grid]
            </div>
          </div>
        </div>

        <div class="mt-8 pt-4 border-t border-slate-200 text-center text-[10px] text-slate-400 font-mono">
          EVALUATED BY SUBJECT TEACHER • CDC SPECIFICATION DRILL
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>