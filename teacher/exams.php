<?php
// teacher/exams.php - Examination Cycles & Assessment Management
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'exams';
$pageTitle = 'Examinations';
$breadcrumb = 'Examination';

// Fetch Exams from DB
$stmt = $pdo->prepare("SELECT * FROM exams WHERE school_id = ? ORDER BY id DESC");
$stmt->execute([$schoolId]);
$exams = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Examinations Management</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • NEB SEE Board Standards & Terminal Assessments</p>
  </div>
  <div class="flex items-center gap-2">
    <a href="exam-schedule.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="calendar" class="w-4 h-4"></i>
      <span>Exam Schedules</span>
    </a>
    <a href="marks-entry.php" class="px-3 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
      <i data-lucide="edit-3" class="w-4 h-4 text-slate-400"></i>
      <span>Marks Entry</span>
    </a>
  </div>
</div>

<!-- Examination Cycles Grid -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
  <?php if (!empty($exams)): ?>
    <?php foreach ($exams as $ex): 
      $isPublished = ($ex['status'] === 'Published');
      $isOngoing = ($ex['status'] === 'Ongoing');
    ?>
      <div class="bg-white p-5 rounded-2xl border <?php echo $isOngoing ? 'border-2 border-[#E8752F] shadow-md ring-4 ring-orange-50' : 'border-slate-200/80 shadow-2xs'; ?> flex flex-col justify-between">
        <div>
          <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider"><?php echo htmlspecialchars($ex['academic_year'] ?? '2083-84 BS'); ?></span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $isPublished ? 'bg-emerald-50 text-emerald-700' : ($isOngoing ? 'bg-orange-50 text-[#E8752F]' : 'bg-blue-50 text-blue-700'); ?>">
              <?php echo htmlspecialchars($ex['status']); ?>
            </span>
          </div>

          <h3 class="text-base font-bold text-slate-900"><?php echo htmlspecialchars($ex['name']); ?></h3>
          <p class="text-xs text-slate-500 mt-1">Term: <?php echo htmlspecialchars($ex['term'] ?? 'Terminal Assessment'); ?></p>
          <div class="text-[11px] text-slate-400 mt-2 font-mono">
            Date: <?php echo htmlspecialchars($ex['start_date']); ?> to <?php echo htmlspecialchars($ex['end_date']); ?>
          </div>
        </div>

        <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
          <a href="marks-entry.php?exam_id=<?php echo $ex['id']; ?>" class="font-bold text-[#E8752F] hover:underline flex items-center gap-1">
            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
            <span>Enter Marks</span>
          </a>
          <a href="results.php?exam_id=<?php echo $ex['id']; ?>" class="text-slate-600 font-semibold hover:text-slate-900 flex items-center gap-1">
            <i data-lucide="award" class="w-3.5 h-3.5"></i>
            <span>View Results</span>
          </a>
        </div>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="col-span-3 p-12 text-center bg-white rounded-2xl border border-dashed border-slate-200">
      <i data-lucide="file-spreadsheet" class="w-10 h-10 text-slate-300 mx-auto mb-2"></i>
      <h3 class="text-sm font-bold text-slate-700">No Examinations Scheduled</h3>
      <p class="text-xs text-slate-400 mt-1">Exams are configured according to the academic calendar.</p>
    </div>
  <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
