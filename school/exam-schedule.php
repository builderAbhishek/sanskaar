<?php
// school/exam-schedule.php - Examination Timetable & Routine
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'exam-schedule';
$pageTitle = 'Examination Timetable & Routine';
$breadcrumb = 'Examination';

// Fetch active examination
$examStmt = $pdo->prepare("SELECT * FROM exams WHERE school_id = ? ORDER BY id DESC LIMIT 1");
$examStmt->execute([$schoolId]);
$currentExam = $examStmt->fetch();

// Fetch classes dynamically
$cStmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC, id ASC");
$cStmt->execute([$schoolId]);
$classes = $cStmt->fetchAll();

$selectedClassId = (int)($_GET['class_id'] ?? ($classes[0]['id'] ?? 0));

// Fetch subjects for selected class
$subStmt = $pdo->prepare("SELECT * FROM subjects WHERE school_id = ? AND (? = 0 OR class_id = ?) ORDER BY subject_code ASC");
$subStmt->execute([$schoolId, $selectedClassId, $selectedClassId]);
$subjects = $subStmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_exam_schedule">Examination Timetable & Routine</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Class 10 (SEE) Date Sheet 2083</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="window.print()" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
            <span>Print Date Sheet</span>
          </button>
          <a href="marks-entry.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="edit-3" class="w-4 h-4"></i>
            <span data-i18n="nav_marks_entry">Enter Marks</span>
          </a>
        </div>
      </div>

      <!-- Exam Banner Info -->
      <div class="p-5 rounded-2xl bg-gradient-to-r from-[#E8752F] to-amber-600 text-white shadow-md mb-6 flex flex-col sm:flex-row items-center justify-between gap-4">
        <div>
          <span class="text-[10px] font-black uppercase tracking-wider bg-white/20 px-2.5 py-0.5 rounded-full">Official Board Routine</span>
          <h2 class="text-xl font-black mt-1"><?php echo htmlspecialchars($currentExam['name'] ?? 'SEE Pre-Board Examination 2083'); ?></h2>
          <p class="text-xs text-orange-100 mt-0.5">Examination Time: <strong>08:00 AM to 11:00 AM (3 Hours)</strong> • Center: Main Academic Hall</p>
        </div>
        <div class="text-right shrink-0">
          <span class="text-2xl font-black block"><?php echo htmlspecialchars($currentExam['start_date'] ?? '22 Mangsir 2083'); ?></span>
          <span class="text-[11px] text-orange-100">Commencing Date</span>
        </div>
      </div>

      <!-- Routine Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden mb-6">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Day & Sequence</th>
                <th class="py-3 px-4 font-semibold">Subject Code & Name</th>
                <th class="py-3 px-3 font-semibold">Time Slot</th>
                <th class="py-3 px-3 font-semibold">Full / Cutoff Marks</th>
                <th class="py-3 px-3 font-semibold">Examination Hall</th>
                <th class="py-3 px-3 font-semibold">Status</th>
                <th class="py-3 px-4 font-semibold text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php 
              $dayNum = 1;
              foreach ($subjects as $s): 
              ?>
                <tr class="hover:bg-slate-50">
                  <td class="py-3 px-4">
                    <div class="font-bold text-slate-900">Day <?php echo $dayNum++; ?> of Board Routine</div>
                    <div class="text-[10px] text-slate-400">Regular Session</div>
                  </td>
                  <td class="py-3 px-4">
                    <div class="font-bold text-slate-900"><?php echo htmlspecialchars($s['name']); ?> (<?php echo htmlspecialchars($s['subject_code']); ?>)</div>
                    <?php if (!empty($s['nepali_name'])): ?>
                      <div class="text-[11px] text-slate-400"><?php echo htmlspecialchars($s['nepali_name']); ?></div>
                    <?php endif; ?>
                  </td>
                  <td class="py-3 px-3 font-mono font-medium text-slate-700">08:00 AM - 11:00 AM</td>
                  <td class="py-3 px-3 font-mono text-slate-700">
                    TH: <?php echo (int)$s['theory_full_marks']; ?> (Pass: <?php echo (int)$s['theory_cutoff']; ?>)
                  </td>
                  <td class="py-3 px-3 font-medium text-slate-800">Main Academic Hall A</td>
                  <td class="py-3 px-3">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">Ready</span>
                  </td>
                  <td class="py-3 px-4 text-right">
                    <a href="marks-entry.php?class_id=13&subject_id=<?php echo $s['id']; ?>" class="text-xs font-bold text-[#E8752F] hover:underline">Enter Marks</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>