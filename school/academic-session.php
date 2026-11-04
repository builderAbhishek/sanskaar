<?php
// school/academic-session.php - Academic Session & Rollover Configuration
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'academic-session';
$pageTitle = 'Academic Session & Rollover';
$breadcrumb = 'Administration & System';

// POST: Session Promotion Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'promote_students') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('academic-session.php');
    }

    $sourceClass = (int)($_POST['source_class_id'] ?? 12);
    $targetClass = (int)($_POST['target_class_id'] ?? 13);

    // Promote students from source to target class
    $stmt = $pdo->prepare("UPDATE students SET class_id = ? WHERE school_id = ? AND class_id = ? AND status = 'Active'");
    $stmt->execute([$targetClass, $schoolId, $sourceClass]);
    $count = $stmt->rowCount();

    school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Promoted $count students from Class #$sourceClass to Class #$targetClass", 'Academics');
    school_flash('success', "Session Rollover complete! Promoted $count students successfully.");
    school_redirect('academic-session.php');
}

// Student & Session stats from DB
$stCountStmt = $pdo->prepare("SELECT COUNT(id) as c FROM students WHERE school_id = ? AND status = 'Active'");
$stCountStmt->execute([$schoolId]);
$totalEnrolled = (int)($stCountStmt->fetch()['c'] ?? 105);

$classes = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$classes->execute([$schoolId]);
$classList = $classes->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">

      <!-- Page Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-bold text-slate-900" data-i18n="academic_session">Academic Session</h1>
          <p class="text-sm text-slate-500 mt-1">Configure Bikram Sambat (B.S.) academic years, term cutoffs, and student session promotions.</p>
        </div>
        <div class="flex items-center gap-3">
          <button onclick="document.getElementById('promoteModal').classList.remove('hidden')" class="inline-flex items-center gap-2 px-4 py-2 bg-[#E8752F] hover:bg-[#d66521] text-white rounded-xl text-xs font-bold transition-all shadow-sm">
            <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
            <span>Session Rollover & Promotion</span>
          </button>
        </div>
      </div>

      <!-- Current Session Spotlight Card -->
      <div class="bg-gradient-to-r from-orange-500 via-amber-500 to-[#E8752F] text-white rounded-2xl p-6 shadow-md relative overflow-hidden mb-6">
        <div class="absolute -right-6 -bottom-6 w-48 h-48 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
          <div class="space-y-2">
            <div class="inline-flex items-center gap-2 px-3 py-1 bg-white/20 backdrop-blur-md rounded-full text-xs font-bold tracking-wide uppercase">
              <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
              Current Active Session
            </div>
            <h2 class="text-3xl font-extrabold tracking-tight">Academic Year 2083-84 B.S.</h2>
            <p class="text-orange-100 text-xs">Corresponding Western Calendar: April 2026 – March 2027 A.D. (220 Prescribed Teaching Days)</p>
          </div>

          <div class="grid grid-cols-3 gap-4 bg-white/10 backdrop-blur-md p-4 rounded-xl border border-white/20 text-center">
            <div>
              <div class="text-[10px] uppercase text-orange-200 font-semibold">Active Students</div>
              <div class="text-xl font-black mt-0.5"><?php echo $totalEnrolled; ?></div>
            </div>
            <div class="border-x border-white/20 px-4">
              <div class="text-[10px] uppercase text-orange-200 font-semibold">Active Term</div>
              <div class="text-xl font-black mt-0.5">Term II</div>
            </div>
            <div>
              <div class="text-[10px] uppercase text-orange-200 font-semibold">Board Batch</div>
              <div class="text-xl font-black mt-0.5">Class 10</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Term Breakdown & Dates -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-6">
        <div class="flex items-center justify-between">
          <div>
            <h3 class="font-bold text-slate-900 text-sm">Term Schedule & Evaluation Cutoffs (2083 B.S.)</h3>
            <p class="text-xs text-slate-500 mt-0.5">Official CDC curriculum timeline for continuous assessment and terminal examinations.</p>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
          <!-- Term 1 -->
          <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-slate-500 uppercase">First Term</span>
              <span class="px-2 py-0.5 bg-slate-200 text-slate-700 rounded-full text-[10px] font-bold">Completed</span>
            </div>
            <div class="font-bold text-slate-900 text-xs">Baishakh 02 – Ashadh 31</div>
            <div class="text-xs text-slate-500 space-y-1">
              <div>Weightage: <strong class="text-slate-800">20%</strong></div>
              <div>Exams: Ashadh 22 – 30</div>
              <div>Status: Published</div>
            </div>
          </div>

          <!-- Term 2 -->
          <div class="p-4 rounded-xl border-2 border-[#E8752F]/40 bg-orange-50/40 space-y-3 relative">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-[#E8752F] uppercase">Mid-Term (Term II)</span>
              <span class="px-2 py-0.5 bg-[#E8752F] text-white rounded-full text-[10px] font-bold">Ongoing</span>
            </div>
            <div class="font-bold text-slate-900 text-xs">Shrawan 01 – Ashwin 28</div>
            <div class="text-xs text-slate-500 space-y-1">
              <div>Weightage: <strong class="text-slate-800">30%</strong></div>
              <div>SEE Pre-Board: Mangsir 22</div>
              <div>Status: In Progress</div>
            </div>
          </div>

          <!-- Term 3 -->
          <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-slate-500 uppercase">Third Term</span>
              <span class="px-2 py-0.5 bg-slate-100 text-slate-600 rounded-full text-[10px] font-bold">Scheduled</span>
            </div>
            <div class="font-bold text-slate-900 text-xs">Kartik 02 – Poush 29</div>
            <div class="text-xs text-slate-500 space-y-1">
              <div>Weightage: <strong class="text-slate-800">20%</strong></div>
              <div>Unit Assessment: Poush 15</div>
              <div>Status: Upcoming</div>
            </div>
          </div>

          <!-- Final SEE -->
          <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-slate-500 uppercase">Final NEB SEE</span>
              <span class="px-2 py-0.5 bg-slate-100 text-slate-600 rounded-full text-[10px] font-bold">National Board</span>
            </div>
            <div class="font-bold text-slate-900 text-xs">Magh 02 – Chaitra 30</div>
            <div class="text-xs text-slate-500 space-y-1">
              <div>Weightage: <strong class="text-slate-800">100% (CDC)</strong></div>
              <div>National Exams: Chaitra 15</div>
              <div>Status: Scheduled</div>
            </div>
          </div>
        </div>
      </div>

    </div>

<!-- Promote Modal -->
<div id="promoteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <h3 class="font-black text-slate-900 text-base">Session Rollover & Student Promotion</h3>
      <button onclick="document.getElementById('promoteModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" class="mt-4 space-y-4" onsubmit="return confirm('Promote all active students from source class to target class?');">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="promote_students">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Source Current Class *</label>
        <select name="source_class_id" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          <?php foreach ($classList as $c): ?>
            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Target Promotion Class *</label>
        <select name="target_class_id" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          <?php foreach ($classList as $c): ?>
            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('promoteModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Execute Promotion</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>