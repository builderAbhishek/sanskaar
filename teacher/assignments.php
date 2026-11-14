<?php
// teacher/assignments.php - Practical Projects & 25-Mark NEB Practical Assessments
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'assignments';
$pageTitle = 'Projects & Practical Assignments';
$breadcrumb = 'Assignments';

// POST: Toggle Status (Active / Graded / Closed)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    if (!verify_csrf()) {
        teacher_flash('error', 'Security token mismatch.');
        header("Location: assignments.php");
        exit;
    }
    $assignId = (int)($_POST['assignment_id'] ?? 0);
    $newStatus = in_array($_POST['new_status'], ['Active', 'Graded', 'Closed']) ? $_POST['new_status'] : 'Graded';
    if ($assignId > 0) {
        $stmt = $pdo->prepare("UPDATE assignments SET status = ? WHERE id = ? AND school_id = ?");
        $stmt->execute([$newStatus, $assignId, $schoolId]);
        teacher_log($pdo, $schoolId, $teacherId, "Updated assignment ID $assignId status to $newStatus", 'Assignments');
        teacher_flash('success', "Assignment status updated to $newStatus.");
    }
    header("Location: assignments.php");
    exit;
}

// Fetch Assignments with Class name and submission counts
$stmt = $pdo->prepare("
    SELECT a.*, c.name as class_name,
           (SELECT COUNT(*) FROM assignment_submissions sub WHERE sub.assignment_id = a.id AND sub.school_id = a.school_id) as actual_submissions
    FROM assignments a
    LEFT JOIN classes c ON c.id = a.class_id
    WHERE a.school_id = ?
    ORDER BY a.id DESC
");
$stmt->execute([$schoolId]);
$assignments = $stmt->fetchAll();

// Fetch submissions for a specific assignment if requested
$selectedAssignId = (int)($_GET['view_submissions'] ?? 0);
$selectedSubmissions = [];
$selectedAssignTitle = '';
if ($selectedAssignId > 0) {
    $stmt = $pdo->prepare("
        SELECT sub.*, s.name as student_name, s.student_code, s.roll_no, a.title as assign_title
        FROM assignment_submissions sub
        JOIN students s ON s.id = sub.student_id
        JOIN assignments a ON a.id = sub.assignment_id
        WHERE sub.assignment_id = ? AND sub.school_id = ?
        ORDER BY sub.submitted_at DESC
    ");
    $stmt->execute([$selectedAssignId, $schoolId]);
    $selectedSubmissions = $stmt->fetchAll();
    if (!empty($selectedSubmissions)) {
        $selectedAssignTitle = $selectedSubmissions[0]['assign_title'];
    } else {
        $stmtTitle = $pdo->prepare("SELECT title FROM assignments WHERE id = ? AND school_id = ?");
        $stmtTitle->execute([$selectedAssignId, $schoolId]);
        $selectedAssignTitle = $stmtTitle->fetchColumn() ?: 'Selected Assignment';
    }
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Projects & Practical Assignments</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • 25-Mark NEB Practical Assessment Projects</p>
  </div>
  <div class="flex items-center gap-2">
    <a href="create-assignment.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="plus-circle" class="w-4 h-4"></i>
      <span>Create Assignment</span>
    </a>
  </div>
</div>

<!-- Assignments Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
        <tr>
          <th class="py-3.5 px-4 font-semibold">Project Title</th>
          <th class="py-3.5 px-3 font-semibold">Subject</th>
          <th class="py-3.5 px-3 font-semibold">Target Cohort</th>
          <th class="py-3.5 px-3 font-semibold">Weightage</th>
          <th class="py-3.5 px-3 font-semibold">Deadline</th>
          <th class="py-3.5 px-3 font-semibold">Submissions</th>
          <th class="py-3.5 px-3 font-semibold">Status</th>
          <th class="py-3.5 px-4 font-semibold text-right">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php if (!empty($assignments)): ?>
          <?php foreach ($assignments as $a): ?>
            <tr class="hover:bg-slate-50/80 transition-colors">
              <td class="py-3 px-4">
                <div class="font-bold text-slate-900"><?php echo htmlspecialchars($a['title']); ?></div>
                <div class="text-[11px] text-slate-400 line-clamp-1"><?php echo htmlspecialchars($a['description'] ?? 'NEB Practical Project'); ?></div>
              </td>
              <td class="py-3 px-3">
                <span class="px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 font-bold text-[10px]">
                  <?php echo htmlspecialchars($a['subject_name']); ?>
                </span>
              </td>
              <td class="py-3 px-3 font-semibold text-slate-700">
                <?php echo htmlspecialchars($a['class_name'] ?? 'Class 10 (SEE)'); ?>
              </td>
              <td class="py-3 px-3 font-mono font-bold text-slate-900">
                <?php echo htmlspecialchars($a['max_marks'] ?? 25); ?> Marks
              </td>
              <td class="py-3 px-3 font-bold text-rose-600">
                <?php echo htmlspecialchars($a['due_date']); ?>
              </td>
              <td class="py-3 px-3">
                <span class="font-bold text-emerald-600"><?php echo htmlspecialchars((string)($a['actual_submissions'] ?? 0)); ?></span>
                <span class="text-slate-400"> Turned In</span>
              </td>
              <td class="py-3 px-3">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $a['status'] === 'Active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600'; ?>">
                  <?php echo htmlspecialchars($a['status']); ?>
                </span>
              </td>
              <td class="py-3 px-4 text-right">
                <a href="assignments.php?view_submissions=<?php echo $a['id']; ?>" class="px-2.5 py-1 rounded-lg bg-orange-50 hover:bg-orange-100 text-[#E8752F] font-semibold text-[11px] transition-colors border border-orange-200/80 mr-1.5 inline-flex items-center gap-1">
                  <i data-lucide="eye" class="w-3 h-3"></i>
                  <span>Submissions (<?php echo (int)($a['actual_submissions'] ?? 0); ?>)</span>
                </a>
                <form method="POST" action="assignments.php" class="inline-block">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="action" value="toggle_status">
                  <input type="hidden" name="assignment_id" value="<?php echo $a['id']; ?>">
                  <input type="hidden" name="new_status" value="<?php echo $a['status'] === 'Active' ? 'Graded' : 'Active'; ?>">
                  <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] transition-colors">
                    <?php echo $a['status'] === 'Active' ? 'Mark Graded' : 'Reopen'; ?>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="8" class="py-8 text-center text-slate-400 text-xs">No assignments or projects recorded yet.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($selectedAssignId > 0): ?>
<!-- Student Submissions Review Drawer / Section -->
<div class="mt-8 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
  <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
    <div>
      <div class="text-[11px] font-bold text-[#E8752F] uppercase tracking-wider">Submissions Review Console</div>
      <h3 class="text-base font-black text-slate-900 mt-0.5"><?php echo htmlspecialchars($selectedAssignTitle); ?></h3>
    </div>
    <a href="assignments.php" class="px-3 py-1.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 text-xs font-semibold flex items-center gap-1">
      <i data-lucide="x" class="w-4 h-4"></i>
      <span>Close Submissions</span>
    </a>
  </div>

  <div class="overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
        <tr>
          <th class="py-3 px-4 font-semibold">Student Name</th>
          <th class="py-3 px-3 font-semibold">Student Code</th>
          <th class="py-3 px-3 font-semibold">Roll No</th>
          <th class="py-3 px-3 font-semibold">Submitted Date</th>
          <th class="py-3 px-3 font-semibold">Student Notes</th>
          <th class="py-3 px-3 font-semibold">Coursework Attachment</th>
          <th class="py-3 px-4 font-semibold text-right">Download</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php if (!empty($selectedSubmissions)): ?>
          <?php foreach ($selectedSubmissions as $s): ?>
            <tr class="hover:bg-slate-50 transition-colors">
              <td class="py-3 px-4 font-bold text-slate-900">
                <?php echo htmlspecialchars($s['student_name']); ?>
              </td>
              <td class="py-3 px-3 font-mono text-slate-600">
                <?php echo htmlspecialchars($s['student_code']); ?>
              </td>
              <td class="py-3 px-3 font-semibold text-slate-700">
                <?php echo htmlspecialchars($s['roll_no'] ?? '-'); ?>
              </td>
              <td class="py-3 px-3 text-slate-500">
                <?php echo date('d M Y, h:i A', strtotime($s['submitted_at'])); ?>
              </td>
              <td class="py-3 px-3 text-slate-600 max-w-xs truncate">
                <?php echo htmlspecialchars($s['submission_text'] ?? '-'); ?>
              </td>
              <td class="py-3 px-3 font-medium text-slate-800">
                <?php if (!empty($s['file_path'])): ?>
                  <span class="inline-flex items-center gap-1 text-slate-700">
                    <i data-lucide="file-text" class="w-3.5 h-3.5 text-[#E8752F]"></i>
                    <span><?php echo htmlspecialchars($s['original_filename'] ?: basename($s['file_path'])); ?></span>
                  </span>
                <?php else: ?>
                  <span class="text-slate-400 italic">Text response only</span>
                <?php endif; ?>
              </td>
              <td class="py-3 px-4 text-right">
                <?php if (!empty($s['file_path'])): ?>
                  <a href="download-submission.php?id=<?php echo (int)$s['id']; ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-[#E8752F] hover:bg-[#D46320] text-white rounded-lg text-xs font-bold transition-all shadow-2xs">
                    <i data-lucide="download" class="w-3.5 h-3.5"></i>
                    <span>Download File</span>
                  </a>
                <?php else: ?>
                  <span class="text-slate-400 text-[11px]">-</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
              No students have submitted coursework for this project yet.
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
