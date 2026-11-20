<?php
// accountant/notices.php - Financial Notices & Circulars
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'notices';
$pageTitle = 'Circulars & Notices';
$breadcrumb = 'Communication';

// Handle POST: Publish Fee Notice
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'publish_notice') {
    enforce_financial_write('Publish Fee Notice');

    if (!verify_csrf()) {
        accountant_flash('error', 'Security token expired.');
        accountant_redirect('notices.php');
    }

    $title = sanitize_input($_POST['title'] ?? '');
    $category = sanitize_input($_POST['category'] ?? 'Finance');
    $audience = sanitize_input($_POST['audience'] ?? 'Parents');
    $content = sanitize_input($_POST['content'] ?? '');
    $date = date('Y-m-d');

    if (!empty($title) && !empty($content)) {
        try {
            $noticeCode = 'NOT-2083-' . rand(100, 999);
            $stmt = $pdo->prepare("
                INSERT INTO school_notices (school_id, notice_code, title, category, audience, published_date, author, content, status)
                VALUES (?, ?, ?, ?, ?, ?, 'Accounts & Bursar Department', ?, 'Active')
            ");
            $stmt->execute([$schoolId, $noticeCode, $title, $category, $audience, $date, $content]);

            accountant_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Published notice: {$title} ({$noticeCode})", 'Communication', 'SUCCESS');
            accountant_flash('success', "Notice #{$noticeCode} successfully published to {$audience}.");
        } catch (\Exception $e) {
            accountant_flash('error', 'Database Error: ' . $e->getMessage());
        }
    } else {
        accountant_flash('error', 'Please provide a notice title and content.');
    }
    accountant_redirect('notices.php');
}

// Handle Archive
if (isset($_GET['archive_id'])) {
    $archId = (int)$_GET['archive_id'];
    try {
        $stmt = $pdo->prepare("UPDATE school_notices SET status = 'Archived' WHERE id = ? AND school_id = ?");
        $stmt->execute([$archId, $schoolId]);
        accountant_flash('success', 'Notice archived.');
    } catch (\Exception $e) {}
    accountant_redirect('notices.php');
}

// Fetch Notices
$notices = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM school_notices WHERE school_id = ? ORDER BY id DESC");
    $stmt->execute([$schoolId]);
    $notices = $stmt->fetchAll();
} catch (\Exception $e) {}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>

  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto space-y-6">
      
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Financial Circulars & Notice Board</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Official Fee Settlement Notices & Regulatory Circulars</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('modal-publish-notice').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="bell" class="w-4 h-4"></i>
            <span>Publish Fee Notice</span>
          </button>
        </div>
      </div>

      <!-- Notices Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (!empty($notices)): ?>
          <?php foreach ($notices as $n): 
            $isArchived = ($n['status'] === 'Archived');
          ?>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between space-y-4">
              <div>
                <div class="flex items-center justify-between mb-2">
                  <span class="text-[10px] font-mono font-bold text-slate-400"><?php echo htmlspecialchars($n['notice_code']); ?></span>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo ($n['category'] === 'Finance') ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-700'; ?>">
                    <?php echo htmlspecialchars($n['category']); ?>
                  </span>
                </div>
                <h3 class="font-bold text-slate-900 text-sm leading-snug"><?php echo htmlspecialchars($n['title']); ?></h3>
                <p class="text-xs text-slate-500 mt-2 line-clamp-3 leading-relaxed"><?php echo htmlspecialchars($n['content']); ?></p>
              </div>

              <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
                <span>Audience: <strong class="text-slate-700"><?php echo htmlspecialchars($n['audience']); ?></strong></span>
                <?php if (!$isArchived): ?>
                  <a href="notices.php?archive_id=<?php echo $n['id']; ?>" class="text-[11px] font-bold text-slate-400 hover:text-rose-600">
                    Archive
                  </a>
                <?php else: ?>
                  <span class="text-[10px] font-bold text-slate-400">Archived</span>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-span-3 p-12 text-center bg-white rounded-2xl border border-slate-200 text-slate-400">
            No institutional notices published yet.
          </div>
        <?php endif; ?>
      </div>

    </div>

<!-- Publish Notice Modal -->
<div id="modal-publish-notice" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <h3 class="font-bold text-slate-900 text-sm">Publish Financial Notice</h3>
      <button onclick="document.getElementById('modal-publish-notice').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="notices.php" class="space-y-3 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="publish_notice">

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Notice Title</label>
        <input type="text" name="title" required placeholder="e.g. Quarter 2 Fee Settlement Deadline..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Category</label>
          <select name="category" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
            <option value="Finance">Finance & Fee Deadline</option>
            <option value="Academic">Academic / Exam</option>
            <option value="Administrative">Administrative</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Target Audience</label>
          <select name="audience" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
            <option value="Parents">Parents & Guardians</option>
            <option value="Students & Parents">Students & Parents</option>
            <option value="All School">All School Staff</option>
          </select>
        </div>
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Notice Content</label>
        <textarea name="content" required rows="4" placeholder="Enter detailed notice message..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
      </div>

      <div class="pt-2 flex justify-end gap-2">
        <button type="button" onclick="document.getElementById('modal-publish-notice').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold">
          Publish Notice
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
