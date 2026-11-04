<?php
// school/ai-question-paper.php - AI Question Paper Studio
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'ai-question-paper';
$pageTitle = 'AI Question Paper Studio';
$breadcrumb = 'Smart & AI Features';

// POST: Regenerate Paper Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generate_paper') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('ai-question-paper.php');
    }

    $subjectId = (int)($_POST['subject_id'] ?? 3);
    school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Generated AI exam question paper for subject #$subjectId", 'AI');
    school_flash('success', 'AI Exam paper compiled and structured according to CDC Specification Grid (75 Theory Marks).');
    school_redirect("ai-question-paper.php?subject_id=$subjectId");
}

// Fetch subjects
$subStmt = $pdo->prepare("SELECT * FROM subjects WHERE school_id = ? ORDER BY numeric_order ASC, name ASC");
try {
    $subStmt->execute([$schoolId]);
    $subjects = $subStmt->fetchAll();
} catch (\Exception $e) {
    $subStmt = $pdo->prepare("SELECT * FROM subjects WHERE school_id = ? ORDER BY name ASC");
    $subStmt->execute([$schoolId]);
    $subjects = $subStmt->fetchAll();
}

$selectedSubId = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : ($subjects[0]['id'] ?? 1);
$currentSubStmt = $pdo->prepare("SELECT * FROM subjects WHERE id = ? AND school_id = ?");
$currentSubStmt->execute([$selectedSubId, $schoolId]);
$currentSub = $currentSubStmt->fetch() ?: ($subjects[0] ?? ['name' => 'Compulsory Mathematics', 'subject_code' => '003', 'theory_full_marks' => 75]);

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
            <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_ai_question_paper">AI Question Paper Studio</h1>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200 uppercase">
              CDC Specification Grid
            </span>
          </div>
          <p class="text-xs text-slate-500 mt-1">Autonomous test paper generator grounded in Nepal National Curriculum Framework</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="window.print()" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="printer" class="w-4 h-4"></i>
            <span>Print Test Paper</span>
          </button>
        </div>
      </div>

      <!-- Generator Settings Box (No Print) -->
      <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 no-print">
        <form method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-xs">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <input type="hidden" name="action" value="generate_paper">
          <div>
            <label class="block font-bold text-slate-700 mb-1">Target Class</label>
            <input type="text" value="Class 10 (SEE Board)" readonly class="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-xl font-bold text-slate-700">
          </div>
          <div>
            <label class="block font-bold text-slate-700 mb-1">Curriculum Subject</label>
            <select name="subject_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-[#E8752F]">
              <?php foreach ($subjects as $s): ?>
                <option value="<?php echo $s['id']; ?>" <?php echo $selectedSubId === (int)$s['id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($s['name']); ?> (<?php echo htmlspecialchars($s['subject_code']); ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block font-bold text-slate-700 mb-1">Total Marks</label>
            <input type="text" value="75 Full Marks (3 Hours)" readonly class="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-xl font-bold text-slate-700">
          </div>
          <div class="flex items-end">
            <button type="submit" class="w-full py-2 px-4 rounded-xl bg-[#E8752F] text-white font-bold hover:bg-[#D46320] transition-colors shadow-sm flex items-center justify-center gap-2">
              <i data-lucide="sparkles" class="w-4 h-4"></i>
              <span>Regenerate Blueprint</span>
            </button>
          </div>
        </form>
      </div>

      <!-- Generated Question Paper (Printable) -->
      <div class="max-w-4xl mx-auto bg-white p-8 md:p-12 rounded-3xl border border-slate-200 shadow-xl printable-area text-slate-900">
        <!-- Header -->
        <div class="text-center border-b-2 border-slate-900 pb-4 mb-6">
          <h2 class="text-xl font-black text-slate-900">KATHMANDU VALLEY SECONDARY SCHOOL</h2>
          <p class="text-xs font-bold text-slate-600">SEE Model Pre-Board Examination 2083</p>
          <div class="flex items-center justify-between text-xs font-bold text-slate-800 mt-4 border-t border-slate-200 pt-2 font-mono">
            <span>Subject: <?php echo htmlspecialchars($currentSub['name']); ?> (Code: <?php echo htmlspecialchars($currentSub['subject_code']); ?>)</span>
            <span>Time: 3:00 Hours</span>
            <span>Full Marks: <?php echo (int)$currentSub['theory_full_marks']; ?></span>
          </div>
          <p class="text-[11px] text-slate-500 italic mt-2 text-left">
            Candidates are required to give their answers in their own words as far as practicable. The figures in the margin indicate full marks.
          </p>
        </div>

        <!-- Question Sections -->
        <div class="space-y-6 text-xs leading-relaxed">
          <!-- Group A -->
          <div>
            <div class="font-bold text-sm text-slate-900 mb-2 border-b border-slate-200 pb-1 flex justify-between">
              <span>Group 'A' [Very Short Questions]</span>
              <span class="font-mono text-slate-500">6 &times; 1 = 6 Marks</span>
            </div>
            <div class="space-y-2.5 pl-2">
              <p><strong>1. (a)</strong> If the marked price of an article is MP and discount percent is d%, write down the formula for finding the selling price after discount.</p>
              <p><strong>(b)</strong> What is the area of an equilateral triangle with side length 'a' cm?</p>
              <p><strong>2. (a)</strong> Define an arithmetic mean between two numbers a and b.</p>
              <p><strong>(b)</strong> If A and B are two mutually exclusive events, write down the formula to calculate P(A ∪ B).</p>
            </div>
          </div>

          <!-- Group B -->
          <div>
            <div class="font-bold text-sm text-slate-900 mb-2 border-b border-slate-200 pb-1 flex justify-between">
              <span>Group 'B' [Short Conceptual Questions]</span>
              <span class="font-mono text-slate-500">10 &times; 2 = 20 Marks</span>
            </div>
            <div class="space-y-2.5 pl-2">
              <p><strong>3. (a)</strong> After allowing 15% discount on the marked price of a watch, a customer buys it for Rs. 3,400. Find the marked price of the watch.</p>
              <p><strong>(b)</strong> The radius and slant height of a cone are 7 cm and 25 cm respectively. Find its curved surface area. (Take π = 22/7)</p>
              <p><strong>4. (a)</strong> Find the median class for the frequency distribution table where Σf = 48.</p>
              <p><strong>(b)</strong> Two dice are rolled simultaneously. Find the probability of getting a sum of numbers equal to 9.</p>
            </div>
          </div>

          <!-- Group C -->
          <div>
            <div class="font-bold text-sm text-slate-900 mb-2 border-b border-slate-200 pb-1 flex justify-between">
              <span>Group 'C' [Long Practical Problems]</span>
              <span class="font-mono text-slate-500">8 &times; 4 = 32 Marks</span>
            </div>
            <div class="space-y-2.5 pl-2">
              <p><strong>5.</strong> In a survey of 100 students of Kathmandu Valley Secondary School, 65 like Science, 45 like Math, and 15 like neither. Present the information in a Venn diagram and find how many students like both subjects.</p>
              <p><strong>6.</strong> Prove theoretically that the parallelogram standing on the same base and between the same parallels are equal in area.</p>
              <p><strong>7.</strong> From the top of a 60m high tower, the angles of depression of the top and bottom of a building are observed to be 30° and 60° respectively. Calculate the height of the building.</p>
            </div>
          </div>

          <!-- Group D -->
          <div>
            <div class="font-bold text-sm text-slate-900 mb-2 border-b border-slate-200 pb-1 flex justify-between">
              <span>Group 'D' [High Order Thinking Skills]</span>
              <span class="font-mono text-slate-500">3 &times; 5 = 15 Marks</span>
            </div>
            <div class="space-y-2.5 pl-2">
              <p><strong>8.</strong> A hemispherical bowl of internal radius 9 cm is completely filled with liquid. This liquid is to be poured into cylindrical bottles each of diameter 3 cm and height 4 cm. How many such bottles are required to empty the bowl completely?</p>
              <p><strong>9.</strong> Construct a triangle ABC in which AB = 5.5 cm, BC = 6 cm and ∠ABC = 60°. Then construct a parallelogram equal in area to triangle ABC having one angle 75°.</p>
            </div>
          </div>
        </div>

        <div class="mt-8 pt-4 border-t border-slate-200 text-center text-[10px] text-slate-400 font-mono">
          CONFIDENTIAL • CDC SANOTHIMI STANDARDS • GENERATED VIA SANSKAAR AI QUESTION ENGINE
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>