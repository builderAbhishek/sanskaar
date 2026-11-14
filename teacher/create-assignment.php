<?php
// teacher/create-assignment.php - Create Practical Project / Assignment Form
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'create-assignment';
$pageTitle = 'Create Assignment';
$breadcrumb = 'Assignments';

// POST: Save Assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        teacher_flash('error', 'Security token mismatch.');
        header("Location: create-assignment.php");
        exit;
    }

    $classId = (int)($_POST['class_id'] ?? 13);
    $subjectName = trim($_POST['subject_name'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $maxMarks = (int)($_POST['max_marks'] ?? 25);
    $assignedDate = trim($_POST['assigned_date'] ?? date('Y-m-d'));
    $dueDate = trim($_POST['due_date'] ?? date('Y-m-d', strtotime('+7 days')));

    if (!empty($title) && !empty($subjectName)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO assignments (school_id, class_id, subject_name, title, description, assigned_date, due_date, max_marks, submissions_count, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 'Active')
            ");
            $stmt->execute([$schoolId, $classId, $subjectName, $title, $description, $assignedDate, $dueDate, $maxMarks]);
            teacher_log($pdo, $schoolId, $teacherId, "Created practical assignment: $title ($subjectName)", 'Assignments');
            teacher_flash('success', "Practical assignment '$title' created successfully.");
            header("Location: assignments.php");
            exit;
        } catch (\PDOException $e) {
            teacher_flash('error', 'Error creating assignment: ' . $e->getMessage());
        }
    } else {
        teacher_flash('error', 'Please provide project title and curriculum subject.');
    }
}

// Fetch Classes & Subjects
$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$stmt->execute([$schoolId]);
$classes = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT DISTINCT name FROM subjects WHERE school_id = ? ORDER BY name ASC");
$stmt->execute([$schoolId]);
$subjects = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Create Practical Assignment / Project</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • 25-Mark Internal Assessment Project Studio</p>
  </div>
  <div class="flex items-center gap-2">
    <a href="assignments.php" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
      <i data-lucide="arrow-left" class="w-4 h-4 text-slate-400"></i>
      <span>Back to Projects</span>
    </a>
  </div>
</div>

<!-- Form Card -->
<div class="max-w-3xl bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
  <form method="POST" action="create-assignment.php" class="space-y-4 text-xs">
    <?php echo csrf_field(); ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="block font-bold text-slate-700 mb-1">Target Academic Class</label>
        <select name="class_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none focus:border-[#E8752F]">
          <?php foreach ($classes as $c): ?>
            <option value="<?php echo $c['id']; ?>" <?php echo $c['id'] == 13 ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($c['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="block font-bold text-slate-700 mb-1">Curriculum Subject</label>
        <select name="subject_name" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-[#E8752F] focus:outline-none focus:border-[#E8752F]">
          <?php foreach ($subjects as $s): ?>
            <option value="<?php echo htmlspecialchars($s['name']); ?>">
              <?php echo htmlspecialchars($s['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div>
      <label class="block font-bold text-slate-700 mb-1">Project / Practical Title</label>
      <input 
        type="text" 
        name="title" 
        required 
        placeholder="e.g. Hydraulic Crane Model / Pascal's Principle Working Prototype"
        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl font-medium text-slate-800 focus:outline-none focus:border-[#E8752F]"
      >
    </div>

    <div>
      <label class="block font-bold text-slate-700 mb-1">Detailed Rubric & Submission Guidelines</label>
      <textarea 
        name="description" 
        rows="4" 
        placeholder="Specify required project elements, file upload formats, viva components, or lab apparatus guidelines..."
        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl font-medium text-slate-800 focus:outline-none focus:border-[#E8752F]"
      ></textarea>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <div>
        <label class="block font-bold text-slate-700 mb-1">Assessment Weightage (Marks)</label>
        <input 
          type="number" 
          name="max_marks" 
          value="25" 
          required 
          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none focus:border-[#E8752F]"
        >
      </div>
      <div>
        <label class="block font-bold text-slate-700 mb-1">Assigned Date</label>
        <input 
          type="date" 
          name="assigned_date" 
          value="<?php echo date('Y-m-d'); ?>" 
          required 
          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-[#E8752F]"
        >
      </div>
      <div>
        <label class="block font-bold text-slate-700 mb-1">Final Submission Deadline</label>
        <input 
          type="date" 
          name="due_date" 
          value="<?php echo date('Y-m-d', strtotime('+10 days')); ?>" 
          required 
          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-[#E8752F]"
        >
      </div>
    </div>

    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
      <a href="assignments.php" class="px-4 py-2 rounded-xl text-slate-600 font-semibold hover:bg-slate-50 transition-colors">
        Cancel
      </a>
      <button 
        type="submit" 
        class="px-5 py-2.5 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold transition-colors shadow-sm flex items-center gap-2"
      >
        <i data-lucide="check" class="w-4 h-4"></i>
        <span>Publish Practical Project</span>
      </button>
    </div>
  </form>
</div>

<?php require_once 'includes/footer.php'; ?>
