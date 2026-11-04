<?php
// school/circulars.php - Administrative Circulars & Directives
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'circulars';
$pageTitle = 'Administrative Circulars & Directives';
$breadcrumb = 'Communication';

// POST: Add Circular
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_circular') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('circulars.php');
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
            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Issued staff circular: $title", 'Communication');
            school_flash('success', "Circular '$title' published to faculty intranet.");
        } catch (\Exception $e) {
            school_flash('error', 'Error issuing circular: ' . $e->getMessage());
        }
    } else {
        school_flash('error', 'Please fill in title and content.');
    }
    school_redirect('circulars.php');
}

// POST: Delete Circular
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_circular') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('circulars.php');
    }
    $cId = (int)($_POST['circular_id'] ?? 0);
    if ($cId) {
        $stmt = $pdo->prepare("DELETE FROM school_notices WHERE id = ? AND school_id = ?");
        $stmt->execute([$cId, $schoolId]);
        school_flash('success', 'Circular removed.');
    }
    school_redirect('circulars.php');
}

// Fetch circulars
$stmt = $pdo->prepare("
    SELECT * FROM school_notices 
    WHERE school_id = ? AND (audience LIKE '%Staff%' OR audience LIKE '%Faculty%' OR category LIKE '%Directive%' OR category LIKE '%Circular%')
    ORDER BY id DESC
");
$stmt->execute([$schoolId]);
$circulars = $stmt->fetchAll();

// If empty, fetch all notices as fallback
if (empty($circulars)) {
    $stmt = $pdo->prepare("SELECT * FROM school_notices WHERE school_id = ? ORDER BY id DESC");
    $stmt->execute([$schoolId]);
    $circulars = $stmt->fetchAll();
}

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_circulars">Administrative Circulars & Directives</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Internal Faculty Memorandums & Operational Directives</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addCircModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Issue Staff Circular</span>
          </button>
        </div>
      </div>

      <!-- Circulars List -->
      <div class="space-y-4 text-xs">
        <?php if (empty($circulars)): ?>
          <div class="bg-white p-12 rounded-2xl border border-slate-200/80 text-center text-slate-400">
            <i data-lucide="mail" class="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
            <p>No circulars issued yet.</p>
          </div>
        <?php else: ?>
          <?php foreach ($circulars as $c): ?>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
              <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-2">
                  <span class="font-mono font-bold text-slate-500"><?php echo htmlspecialchars($c['notice_code']); ?></span>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700">
                    <?php echo htmlspecialchars($c['category']); ?>
                  </span>
                </div>
                <span class="text-slate-400">Date: <?php echo htmlspecialchars($c['published_date']); ?></span>
              </div>
              <h3 class="text-sm font-bold text-slate-900"><?php echo htmlspecialchars($c['title']); ?></h3>
              <p class="text-slate-600 mt-1 leading-relaxed">
                <?php echo nl2br(htmlspecialchars($c['content'])); ?>
              </p>
              <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                <span>Signed: <strong><?php echo htmlspecialchars($c['author']); ?></strong></span>
                <div class="flex items-center gap-3">
                  <span class="text-emerald-600 font-bold">Acknowledged by <?php echo (int)$c['views']; ?> Faculty</span>
                  <form method="POST" onsubmit="return confirm('Remove circular?');" class="inline">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="action" value="delete_circular">
                    <input type="hidden" name="circular_id" value="<?php echo $c['id']; ?>">
                    <button type="submit" class="text-slate-400 hover:text-rose-600 p-0.5">
                      <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    </button>
                  </form>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

    </div>

<!-- Add Circular Modal -->
<div id="addCircModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <h3 class="font-black text-slate-900 text-base">Issue Administrative Circular</h3>
      <button onclick="document.getElementById('addCircModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="add_circular">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Circular Subject / Title *</label>
        <input type="text" name="title" required placeholder="e.g. Moderation of SEE Model Pre-Board Question Papers" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Classification</label>
          <select name="category" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
            <option value="Faculty Directive">Faculty Directive</option>
            <option value="Administrative Directive">Administrative Directive</option>
            <option value="Emergency Protocol">Emergency Protocol</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Authorized By</label>
          <input type="text" name="author" value="<?php echo htmlspecialchars($_SESSION['staff_name'] ?? 'Principal Office'); ?>" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Directive Details & Instructions *</label>
        <textarea name="content" rows="4" required placeholder="Enter full details..." class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]"></textarea>
      </div>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('addCircModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Dispatch Circular</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>