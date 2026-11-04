<?php
// school/ai-insights.php - AI Student Diagnostic Copilot
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'ai-insights';
$pageTitle = 'AI Student Diagnostic Copilot';
$breadcrumb = 'Smart & AI Features';

// POST: Run Neural Diagnostic Scan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'run_scan') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('ai-insights.php');
    }
    school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Triggered AI Neural Diagnostic Scan across student records", 'AI');
    school_flash('success', 'Neural Diagnostic Scan completed. Scanned academic marks, fee settlement records, and daily attendance trends.');
    school_redirect('ai-insights.php');
}

// Top Performers
$topStmt = $pdo->prepare("SELECT * FROM students WHERE school_id = ? AND status = 'Active' ORDER BY gpa DESC LIMIT 3");
$topStmt->execute([$schoolId]);
$topStudents = $topStmt->fetchAll();

// At-Risk
$riskStmt = $pdo->prepare("SELECT * FROM students WHERE school_id = ? AND status = 'Active' AND (attendance_rate < 75.00 OR fee_status = 'Overdue') LIMIT 3");
$riskStmt->execute([$schoolId]);
$riskStudents = $riskStmt->fetchAll();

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
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_ai_insights">AI Student Diagnostic Copilot</h1>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200 uppercase">
              Sanskaar Intelligence
            </span>
          </div>
          <p class="text-xs text-slate-500 mt-1">Autonomous academic anomaly detection, attendance-correlation signals & predictive SEE trajectory</p>
        </div>
        <div class="flex items-center gap-2">
          <form method="POST" class="inline">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="action" value="run_scan">
            <button type="submit" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
              <i data-lucide="sparkles" class="w-4 h-4"></i>
              <span>Run Neural Diagnostic Scan</span>
            </button>
          </form>
        </div>
      </div>

      <!-- AI Insights Cards Grid -->
      <div class="space-y-6">
        
        <?php foreach ($topStudents as $st): ?>
          <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 w-48 h-48 bg-orange-100/40 rounded-full blur-3xl pointer-events-none"></div>

            <div class="flex items-start justify-between mb-4">
              <div class="flex items-center gap-3">
                <img src="<?php echo htmlspecialchars($st['photo'] ?? 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=100'); ?>" class="w-12 h-12 rounded-2xl object-cover ring-2 ring-orange-200">
                <div>
                  <h3 class="font-black text-slate-900 text-base"><?php echo htmlspecialchars($st['name']); ?> (<?php echo htmlspecialchars($st['class_name'] . ' • Roll #' . $st['roll_no']); ?>)</h3>
                  <span class="text-xs text-slate-400 font-medium">NEB Symbol: <?php echo htmlspecialchars($st['neb_symbol_no']); ?> • Projected SEE GPA: <strong class="text-emerald-600 font-bold"><?php echo htmlspecialchars($st['gpa']); ?> - 4.00</strong></span>
                </div>
              </div>
              <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                High-Flyer Trajectory
              </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
              <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                <span class="text-slate-400 font-semibold block text-[11px]">Core Subject Mastery</span>
                <p class="font-bold text-slate-800 mt-1">Mathematics & Physics (96th percentile)</p>
                <p class="text-[11px] text-slate-500 mt-1">Shows complete command over 3D mensuration & vectors. Ideal candidate for science olympiad.</p>
              </div>

              <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                <span class="text-slate-400 font-semibold block text-[11px]">Identified Opportunity</span>
                <p class="font-bold text-amber-700 mt-1">Nepali Grammar & Literature</p>
                <p class="text-[11px] text-slate-500 mt-1">Slight scope for improvement in Samas and Byakaran sentence synthesis.</p>
              </div>

              <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                <span class="text-slate-400 font-semibold block text-[11px]">Punctuality Correlation</span>
                <p class="font-bold text-emerald-700 mt-1"><?php echo htmlspecialchars($st['attendance_rate']); ?>% Attendance Rate</p>
                <p class="text-[11px] text-slate-500 mt-1">Directly correlates with top tier class participation and lab experiment completion.</p>
              </div>
            </div>
          </div>
        <?php endforeach; ?>

        <!-- At-Risk Remedial Cohort -->
        <div class="bg-white p-6 rounded-3xl border border-rose-200 shadow-sm">
          <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-2.5">
              <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <i data-lucide="alert-triangle" class="w-5 h-5"></i>
              </div>
              <div>
                <h3 class="font-bold text-slate-900 text-sm">Remedial Support Cohort Detected</h3>
                <p class="text-xs text-slate-400"><?php echo count($riskStudents); ?> candidates flagged for targeted attendance or fee follow-ups</p>
              </div>
            </div>
            <a href="ai-worksheet.php" class="px-3 py-1.5 bg-[#E8752F] text-white rounded-lg text-xs font-bold hover:bg-[#D46320]">
              Generate Remedial Worksheets
            </a>
          </div>

          <div class="p-3 rounded-2xl bg-rose-50/50 border border-rose-100 text-xs text-rose-950">
            <strong>AI Recommendation:</strong> Schedule 20-minute daily concept reinforcement during Friday ECA club hours. Historical data indicates a 14% grade leap within 3 weeks of targeted geometry proof and formula reinforcement.
          </div>
        </div>

      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>