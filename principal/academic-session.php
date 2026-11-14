<?php
// principal/academic-session.php - Principal Academic Session & Term Rollover
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'academic-session';
$pageTitle = 'Academic Sessions';
$breadcrumb = 'Administration';

// POST: Session Promotion Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'promote_students') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('academic-session.php');
    }

    $sourceClass = (int)($_POST['source_class_id'] ?? 12);
    $targetClass = (int)($_POST['target_class_id'] ?? 13);

    // Promote students from source to target class
    $stmt = $pdo->prepare("UPDATE students SET class_id = ? WHERE school_id = ? AND class_id = ? AND status = 'Active'");
    $stmt->execute([$targetClass, $schoolId, $sourceClass]);
    $count = $stmt->rowCount();

    principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Promoted $count students from Class #$sourceClass to Class #$targetClass", 'Administration');
    principal_flash('success', "Session Rollover complete! Promoted $count students successfully.");
    principal_redirect('academic-session.php');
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
    <div class="max-w-4xl mx-auto w-full space-y-6">

      <!-- Page Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Academic Year & Session Rollover</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Active Session: 2083-84 BS (Bikram Sambat Calendar)</p>
        </div>
      </div>

      <!-- Current Session Info Banner -->
      <div class="p-6 rounded-3xl bg-gradient-to-r from-[#E8752F] to-amber-600 text-white shadow-lg space-y-2">
        <div class="flex items-center justify-between">
          <span class="text-[10px] font-black uppercase tracking-wider bg-white/20 px-2.5 py-0.5 rounded-full">Active Academic Year</span>
          <span class="text-xs font-mono">B.S. 2083-84 / A.D. 2026-27</span>
        </div>
        <h2 class="text-2xl font-black tracking-tight">Session 2083 B.S. (Nepal Academic Year)</h2>
        <p class="text-orange-100 text-xs">
          Annual cycle starts 01 Baishakh 2083 and concludes 30 Chaitra 2083. <?php echo number_format($totalEnrolled); ?> candidates active in current session.
        </p>
      </div>

      <!-- Session Promotion Form -->
      <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-2xs space-y-4">
        <h3 class="text-sm font-bold text-slate-900 pb-2 border-b border-slate-100 flex items-center gap-2">
          <i data-lucide="trending-up" class="w-4 h-4 text-[#E8752F]"></i>
          <span>Annual Academic Grade Promotion Tool</span>
        </h3>
        <p class="text-xs text-slate-500 leading-relaxed">
          Select source grade level to promote enrolled students en-bloc to the next sequential grade for the upcoming academic cycle.
        </p>

        <form method="POST" action="academic-session.php" onsubmit="return confirm('Execute batch student promotion?');" class="space-y-4 text-xs pt-2">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="promote_students">

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Promote From Grade *</label>
              <select name="source_class_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <?php foreach ($classList as $c): ?>
                  <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Promote To Target Grade *</label>
              <select name="target_class_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <?php foreach ($classList as $c): ?>
                  <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="pt-3 border-t border-slate-100 flex items-center justify-end">
            <button type="submit" class="px-6 py-2.5 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl shadow-sm transition-all flex items-center gap-2">
              <i data-lucide="check-circle" class="w-4 h-4"></i>
              <span>Execute Grade Promotion</span>
            </button>
          </div>
        </form>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
