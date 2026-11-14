<?php
// teacher/homework.php - Daily Homework & Task Tracker
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'homework';
$pageTitle = 'Daily Homework';
$breadcrumb = 'Assignments';

// POST: Toggle Status (Active / Evaluated)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    if (!verify_csrf()) {
        teacher_flash('error', 'Security token mismatch.');
        header("Location: homework.php");
        exit;
    }
    $hwId = (int)($_POST['homework_id'] ?? 0);
    $newStatus = $_POST['new_status'] === 'Evaluated' ? 'Evaluated' : 'Active';
    if ($hwId > 0) {
        $stmt = $pdo->prepare("UPDATE homework SET status = ? WHERE id = ? AND school_id = ?");
        $stmt->execute([$newStatus, $hwId, $schoolId]);
        teacher_log($pdo, $schoolId, $teacherId, "Updated homework ID $hwId status to $newStatus", 'Homework');
        teacher_flash('success', "Homework marked as $newStatus.");
    }
    header("Location: homework.php");
    exit;
}

// Fetch Homework List from DB
$stmt = $pdo->prepare("
    SELECT h.*, c.name as class_display_name
    FROM homework h
    LEFT JOIN classes c ON c.id = h.class_id
    WHERE h.school_id = ?
    ORDER BY h.id DESC
");
$stmt->execute([$schoolId]);
$homeworkList = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Homework & Daily Tasks</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Daily Academic Assignment Tracker</p>
  </div>
  <div class="flex items-center gap-2">
    <a href="create-homework.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="plus-circle" class="w-4 h-4"></i>
      <span>Assign Homework</span>
    </a>
  </div>
</div>

<!-- Homework Tasks Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
  <?php if (!empty($homeworkList)): ?>
    <?php foreach ($homeworkList as $hw): ?>
      <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-3 flex flex-col justify-between">
        <div>
          <div class="flex items-center justify-between mb-2">
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200">
              <?php echo htmlspecialchars($hw['subject_name']); ?>
            </span>
            <span class="text-xs font-bold <?php echo $hw['status'] === 'Active' ? 'text-rose-600' : 'text-emerald-600'; ?>">
              Due: <?php echo htmlspecialchars($hw['due_date']); ?>
            </span>
          </div>

          <h3 class="text-sm font-bold text-slate-900"><?php echo htmlspecialchars($hw['title']); ?></h3>
          <p class="text-xs text-slate-600 leading-relaxed mt-1">
            <?php echo nl2br(htmlspecialchars($hw['description'] ?? '')); ?>
          </p>
        </div>

        <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
          <div>
            <span class="text-slate-400">Class: <strong><?php echo htmlspecialchars($hw['class_display_name'] ?? $hw['class_name'] ?? 'Class 10'); ?></strong></span>
            <div class="text-[10px] text-slate-400">Assigned by: <?php echo htmlspecialchars($hw['teacher_name'] ?? 'Faculty'); ?></div>
          </div>
          
          <div class="flex items-center gap-2">
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $hw['status'] === 'Active' ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700'; ?>">
              <?php echo htmlspecialchars($hw['status'] ?? 'Active'); ?>
            </span>
            
            <form method="POST" action="homework.php" class="inline-block">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="toggle_status">
              <input type="hidden" name="homework_id" value="<?php echo $hw['id']; ?>">
              <input type="hidden" name="new_status" value="<?php echo $hw['status'] === 'Active' ? 'Evaluated' : 'Active'; ?>">
              <button type="submit" class="p-1 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-900" title="Toggle Evaluation Status">
                <i data-lucide="<?php echo $hw['status'] === 'Active' ? 'check' : 'rotate-ccw'; ?>" class="w-4 h-4"></i>
              </button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="col-span-2 p-12 text-center bg-white rounded-2xl border border-dashed border-slate-200">
      <i data-lucide="book-open" class="w-10 h-10 text-slate-300 mx-auto mb-2"></i>
      <h3 class="text-sm font-bold text-slate-700">No Homework Assigned Yet</h3>
      <p class="text-xs text-slate-400 mt-1">Click "Assign Homework" to post daily practice questions.</p>
    </div>
  <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
