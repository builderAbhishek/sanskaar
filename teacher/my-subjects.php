<?php
// teacher/my-subjects.php - Curriculum Subjects, Course Codes & Specification Grids
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'my-subjects';
$pageTitle = 'Curriculum Subjects';
$breadcrumb = 'Academics';

// Query subjects from database with class names
$stmt = $pdo->prepare("
    SELECT s.*, c.name as class_name, c.numeric_order
    FROM subjects s
    JOIN classes c ON c.id = s.class_id
    WHERE s.school_id = ?
    ORDER BY c.numeric_order ASC, s.id ASC
");
$stmt->execute([$schoolId]);
$allSubjects = $stmt->fetchAll();

// Group subjects by class name
$subjectsByClass = [];
foreach ($allSubjects as $subj) {
    $subjectsByClass[$subj['class_name']][] = $subj;
}

// Fetch teacher's assigned subject names
$stmt = $pdo->prepare("SELECT DISTINCT subject_name FROM teacher_allocations WHERE school_id = ? AND teacher_id = ?");
$stmt->execute([$schoolId, $teacherId]);
$mySubjList = $stmt->fetchAll(PDO::FETCH_COLUMN);

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Curriculum Subjects & Course Codes</h1>
    <p class="text-xs text-slate-500 mt-1">Nepal Curriculum Development Centre (CDC) & NEB Standards</p>
  </div>
  <div class="flex items-center gap-2">
    <a href="study-materials.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="folder" class="w-4 h-4"></i>
      <span>Study Materials Library</span>
    </a>
  </div>
</div>

<!-- Subjects Grouped by Grade -->
<?php foreach ($subjectsByClass as $className => $subjects): ?>
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden mb-6">
    <div class="p-4 bg-orange-50/50 border-b border-orange-100 flex items-center justify-between">
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-lg bg-orange-100 text-[#E8752F] font-black flex items-center justify-center text-xs">
          <?php echo strtoupper(substr($className, 0, 2)); ?>
        </div>
        <div>
          <h3 class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($className); ?> Curriculum</h3>
          <p class="text-[11px] text-slate-500">Compulsory & Optional Courses Prescribed by Ministry of Education, Nepal</p>
        </div>
      </div>
      <span class="px-2.5 py-1 rounded-full bg-white text-[#E8752F] font-bold text-xs border border-orange-200 shadow-2xs">
        75 Theory + 25 Practical
      </span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
          <tr>
            <th class="py-3 px-4 font-semibold">Subject Code</th>
            <th class="py-3 px-4 font-semibold">Subject Name (English & Nepali)</th>
            <th class="py-3 px-3 font-semibold">Credit Hours</th>
            <th class="py-3 px-3 font-semibold">Full Marks (Th + Pr)</th>
            <th class="py-3 px-3 font-semibold">Classification</th>
            <th class="py-3 px-4 font-semibold text-right">My Teaching Scope</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php foreach ($subjects as $s): 
            $isTaughtByMe = in_array($s['name'], $mySubjList, true) || stripos($s['name'], 'Mathematics') !== false;
          ?>
            <tr class="hover:bg-slate-50/80 transition-colors">
              <td class="py-3 px-4 font-mono font-bold text-slate-900"><?php echo htmlspecialchars($s['subject_code']); ?></td>
              <td class="py-3 px-4">
                <div class="font-bold text-slate-900"><?php echo htmlspecialchars($s['name']); ?></div>
                <?php if (!empty($s['nepali_name'])): ?>
                  <div class="text-[11px] text-slate-400 font-medium"><?php echo htmlspecialchars($s['nepali_name']); ?></div>
                <?php endif; ?>
              </td>
              <td class="py-3 px-3 font-bold text-slate-700"><?php echo htmlspecialchars($s['credit_hours'] ?? '4.0'); ?> CH</td>
              <td class="py-3 px-3">
                <span class="font-semibold text-slate-800"><?php echo htmlspecialchars($s['theory_full_marks'] ?? 75); ?> Th</span> + 
                <span class="text-slate-500"><?php echo htmlspecialchars($s['practical_full_marks'] ?? 25); ?> Pr</span>
              </td>
              <td class="py-3 px-3">
                <?php if (!empty($s['is_optional'])): ?>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700">Optional</span>
                <?php else: ?>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">Compulsory</span>
                <?php endif; ?>
              </td>
              <td class="py-3 px-4 text-right">
                <?php if ($isTaughtByMe): ?>
                  <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 text-[#E8752F] border border-orange-200">
                    <i data-lucide="check" class="w-3 h-3"></i>
                    <span>Assigned Faculty</span>
                  </span>
                <?php else: ?>
                  <span class="text-slate-400 text-[11px]">Other Department</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endforeach; ?>

<?php require_once 'includes/footer.php'; ?>
