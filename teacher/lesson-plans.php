<?php
// teacher/lesson-plans.php - Teacher Lesson Plans & Pedagogical Curriculum Syllabus
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'lesson-plans';
$pageTitle = 'Lesson Plans';
$breadcrumb = 'Resources';

// POST: Add Lesson Plan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_lesson_plan') {
    if (!verify_csrf()) {
        teacher_flash('error', 'Security token mismatch.');
        header("Location: lesson-plans.php");
        exit;
    }

    $classId = (int)($_POST['class_id'] ?? 13);
    $subjectName = trim($_POST['subject_name'] ?? '');
    $chapterNo = trim($_POST['chapter_no'] ?? 'Unit 1');
    $chapterTitle = trim($_POST['chapter_title'] ?? '');
    $objectives = trim($_POST['learning_objectives'] ?? '');
    $teachingAids = trim($_POST['teaching_aids'] ?? 'Smart Board, CDC Textbook');
    $duration = (int)($_POST['duration_periods'] ?? 4);

    if (!empty($chapterTitle) && !empty($subjectName)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO lesson_plans (school_id, teacher_id, class_id, subject_name, chapter_no, chapter_title, learning_objectives, teaching_aids, duration_periods, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Approved')
            ");
            $stmt->execute([$schoolId, $teacherId, $classId, $subjectName, $chapterNo, $chapterTitle, $objectives, $teachingAids, $duration]);
            teacher_log($pdo, $schoolId, $teacherId, "Created lesson plan: $chapterNo - $chapterTitle", 'Pedagogy');
            teacher_flash('success', "Lesson plan '$chapterTitle' saved successfully.");
        } catch (\PDOException $e) {
            teacher_flash('error', 'Error creating lesson plan: ' . $e->getMessage());
        }
    } else {
        teacher_flash('error', 'Please provide chapter title and subject.');
    }
    header("Location: lesson-plans.php");
    exit;
}

// Fetch Classes & Subjects
$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$stmt->execute([$schoolId]);
$classes = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT DISTINCT name FROM subjects WHERE school_id = ? ORDER BY name ASC");
$stmt->execute([$schoolId]);
$subjects = $stmt->fetchAll();

// Fetch Lesson Plans from DB
$stmt = $pdo->prepare("
    SELECT lp.*, c.name as class_name
    FROM lesson_plans lp
    LEFT JOIN classes c ON c.id = lp.class_id
    WHERE lp.school_id = ?
    ORDER BY lp.id DESC
");
$stmt->execute([$schoolId]);
$plans = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Pedagogical Lesson Plans</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • CDC Aligned Teaching Modules & Objectives</p>
  </div>
  <div class="flex items-center gap-2">
    <button onclick="document.getElementById('plan-modal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="plus-circle" class="w-4 h-4"></i>
      <span>New Lesson Plan</span>
    </button>
  </div>
</div>

<!-- Lesson Plans Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
  <?php if (!empty($plans)): ?>
    <?php foreach ($plans as $p): ?>
      <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-3 flex flex-col justify-between">
        <div>
          <div class="flex items-center justify-between mb-2">
            <div class="flex items-center gap-2">
              <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200">
                <?php echo htmlspecialchars($p['chapter_no'] ?? 'Unit'); ?>
              </span>
              <span class="text-xs font-bold text-slate-700"><?php echo htmlspecialchars($p['subject_name']); ?></span>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">
              <?php echo htmlspecialchars($p['status'] ?? 'Approved'); ?>
            </span>
          </div>

          <h3 class="text-sm font-bold text-slate-900"><?php echo htmlspecialchars($p['chapter_title']); ?></h3>
          <p class="text-xs text-slate-600 leading-relaxed mt-1">
            <strong>Objectives: </strong><?php echo nl2br(htmlspecialchars($p['learning_objectives'])); ?>
          </p>

          <div class="mt-3 text-[11px] text-slate-500 bg-slate-50 p-2.5 rounded-xl border border-slate-100">
            <div>Teaching Aids: <strong><?php echo htmlspecialchars($p['teaching_aids'] ?? 'Smart Board, CDC Textbook'); ?></strong></div>
            <div class="mt-0.5">Estimated Duration: <strong><?php echo htmlspecialchars($p['duration_periods'] ?? 4); ?> Periods</strong></div>
          </div>
        </div>

        <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
          <span>Target: <strong><?php echo htmlspecialchars($p['class_name'] ?? 'Class 10 (SEE)'); ?></strong></span>
          <span class="font-mono"><?php echo date('Y-m-d', strtotime($p['created_at'] ?? 'now')); ?></span>
        </div>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="col-span-2 p-12 text-center bg-white rounded-2xl border border-dashed border-slate-200">
      <i data-lucide="file-text" class="w-10 h-10 text-slate-300 mx-auto mb-2"></i>
      <h3 class="text-sm font-bold text-slate-700">No Lesson Plans Configured</h3>
      <p class="text-xs text-slate-400 mt-1">Click "New Lesson Plan" to create teaching modules.</p>
    </div>
  <?php endif; ?>
</div>

<!-- Add Lesson Plan Modal -->
<div id="plan-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
  <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl">
    <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
      <h3 class="text-sm font-bold text-slate-900">Add Pedagogical Lesson Plan</h3>
      <button onclick="document.getElementById('plan-modal').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-700 rounded-lg">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="lesson-plans.php" class="space-y-4 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="add_lesson_plan">

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-bold text-slate-700 mb-1">Target Class</label>
          <select name="class_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold">
            <?php foreach ($classes as $c): ?>
              <option value="<?php echo $c['id']; ?>" <?php echo $c['id'] == 13 ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($c['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">Subject</label>
          <select name="subject_name" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-[#E8752F]">
            <?php foreach ($subjects as $s): ?>
              <option value="<?php echo htmlspecialchars($s['name']); ?>">
                <?php echo htmlspecialchars($s['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-3 gap-3">
        <div>
          <label class="block font-bold text-slate-700 mb-1">Chapter / Unit</label>
          <input type="text" name="chapter_no" value="Unit 4" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
        </div>
        <div class="col-span-2">
          <label class="block font-bold text-slate-700 mb-1">Chapter Title</label>
          <input type="text" name="chapter_title" required placeholder="e.g. Mensuration: Volume of Combined Solids" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
        </div>
      </div>

      <div>
        <label class="block font-bold text-slate-700 mb-1">Specific Pedagogical Learning Objectives</label>
        <textarea name="learning_objectives" rows="3" required placeholder="Students will derive formulas for volume and total surface area of cylinder and hemisphere..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-bold text-slate-700 mb-1">Teaching Aids & Tech</label>
          <input type="text" name="teaching_aids" value="GeoGebra, Smart Board, 3D Models" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">Duration (Periods)</label>
          <input type="number" name="duration_periods" value="4" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold">
        </div>
      </div>

      <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
        <button type="button" onclick="document.getElementById('plan-modal').classList.add('hidden')" class="px-4 py-2 text-slate-600 font-semibold hover:bg-slate-50 rounded-xl">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl transition-colors shadow-sm">
          Save Lesson Plan
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
