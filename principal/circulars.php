<?php
// principal/circulars.php - Principal Academic Circulars & Directives
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'circulars';
$pageTitle = 'Academic Circulars';
$breadcrumb = 'Communication';

// POST: Add Circular
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_circular') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('circulars.php');
    }

    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $category = trim($_POST['category'] ?? 'Faculty Directive');
    $author = trim($_POST['author'] ?? ($_SESSION['staff_name'] ?? 'Principal Office'));
    $code = 'CIR-2083-' . rand(100, 999);

    if (!empty($title) && !empty($content)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO school_notices (school_id, notice_code, title, category, audience, published_date, author, content, views, status)
                VALUES (?, ?, ?, ?, 'Staff & Faculty', ?, ?, ?, 78, 'Active')
            ");
            $stmt->execute([$schoolId, $code, $title, $category, date('d M Y'), $author, $content]);
            principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Issued staff circular: $title", 'Communication');
            principal_flash('success', "Academic Circular '$title' published to faculty intranet.");
        } catch (\Exception $e) {
            principal_flash('error', 'Error issuing circular: ' . $e->getMessage());
        }
    } else {
        principal_flash('error', 'Please fill in title and content.');
    }
    principal_redirect('circulars.php');
}

// POST: Delete Circular
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_circular') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('circulars.php');
    }
    $cId = (int)($_POST['circular_id'] ?? 0);
    if ($cId) {
        $stmt = $pdo->prepare("DELETE FROM school_notices WHERE id = ? AND school_id = ?");
        $stmt->execute([$cId, $schoolId]);
        principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Deleted circular #$cId", 'Communication');
        principal_flash('success', 'Circular archived.');
    }
    principal_redirect('circulars.php');
}

// Fetch circulars
$circulars = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM school_notices WHERE school_id = ? AND audience = 'Staff & Faculty' ORDER BY id DESC");
    $stmt->execute([$schoolId]);
    $circulars = $stmt->fetchAll();
    if (empty($circulars)) {
        $stmt2 = $pdo->prepare("SELECT * FROM school_notices WHERE school_id = ? ORDER BY id DESC LIMIT 5");
        $stmt2->execute([$schoolId]);
        $circulars = $stmt2->fetchAll();
    }
} catch (\Exception $e) {}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full space-y-6">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Academic Circulars & Faculty Directives</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Official Administrative Memos & Guidelines</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addCircularModal').classList.remove('hidden')" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl text-xs transition-all shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Issue Circular</span>
          </button>
        </div>
      </div>

      <!-- Circulars List -->
      <div class="space-y-4">
        <?php if (!empty($circulars)): ?>
          <?php foreach ($circulars as $c): ?>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col sm:flex-row sm:items-start justify-between gap-4">
              <div class="space-y-2 flex-1">
                <div class="flex items-center gap-2">
                  <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-purple-50 text-purple-700">
                    <?php echo htmlspecialchars($c['notice_code']); ?>
                  </span>
                  <span class="text-xs font-semibold text-slate-400">•</span>
                  <span class="text-xs font-semibold text-[#E8752F]"><?php echo htmlspecialchars($c['category']); ?></span>
                  <span class="text-xs font-semibold text-slate-400">•</span>
                  <span class="text-xs text-slate-400"><?php echo htmlspecialchars($c['published_date']); ?></span>
                </div>
                <h3 class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($c['title']); ?></h3>
                <p class="text-xs text-slate-600 leading-relaxed"><?php echo nl2br(htmlspecialchars($c['content'])); ?></p>
                <div class="text-[11px] text-slate-400 pt-1">
                  Issued By: <strong class="text-slate-700"><?php echo htmlspecialchars($c['author'] ?? 'Principal Office'); ?></strong>
                </div>
              </div>

              <div class="sm:text-right shrink-0">
                <form method="POST" action="circulars.php" onsubmit="return confirm('Archive this circular?');" class="inline">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="action" value="delete_circular">
                  <input type="hidden" name="circular_id" value="<?php echo $c['id']; ?>">
                  <button type="submit" class="text-rose-500 hover:text-rose-700 font-semibold text-xs flex items-center gap-1">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    <span>Archive</span>
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
            No active administrative circulars on record. Click above to issue a directive.
          </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- Issue Circular Modal -->
    <div id="addCircularModal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl p-6 max-w-lg w-full space-y-4 shadow-2xl border border-slate-200 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-sm font-bold text-slate-900">Issue Administrative Circular</h3>
          <button type="button" onclick="document.getElementById('addCircularModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form method="POST" action="circulars.php" class="space-y-3">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="add_circular">

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Circular Subject *</label>
            <input type="text" name="title" required placeholder="e.g. Mandatory CDC Syllabus Completion Deadline" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Directive Category</label>
            <select name="category" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <option value="Academic Directive">Academic Directive</option>
              <option value="Staff Meeting Notice">Staff Meeting Notice</option>
              <option value="Examination Oversight">Examination Oversight</option>
              <option value="Disciplinary Policy">Disciplinary Policy</option>
            </select>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Full Circular Text *</label>
            <textarea name="content" rows="4" required placeholder="Enter administrative instructions, deadlines, responsibilities and action items..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"></textarea>
          </div>

          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <button type="button" onclick="document.getElementById('addCircularModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold shadow-sm">Issue Directive</button>
          </div>
        </form>
      </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
