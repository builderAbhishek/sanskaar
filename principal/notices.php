<?php
// principal/notices.php - Principal School Notices Board & Broadcast System
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'notices';
$pageTitle = 'Notice Board';
$breadcrumb = 'Communication';

// POST: Create or Delete Notice
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security validation failed (Invalid CSRF).');
        principal_redirect('notices.php');
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'create_notice') {
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? 'Academic / Exam');
        $audience = trim($_POST['audience'] ?? 'Students & Parents');
        $content = trim($_POST['content'] ?? '');
        $status = trim($_POST['status'] ?? 'Active');
        $publishedDate = date('d M Y') . ' (' . date('Y-m-d') . ')';

        if (!empty($title) && !empty($content)) {
            try {
                $code = 'NOT-2083-' . rand(100, 999);
                $stmt = $pdo->prepare("
                    INSERT INTO school_notices (school_id, notice_code, title, category, audience, published_date, author, content, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'Principal Office', ?, ?)
                ");
                $stmt->execute([$schoolId, $code, $title, $category, $audience, $publishedDate, $content, $status]);
                principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Published notice $title ($code)", 'Communication');
                principal_flash('success', "Notice '$title' successfully published!");
            } catch (\PDOException $e) {
                principal_flash('error', "Database error publishing notice: " . $e->getMessage());
            }
        } else {
            principal_flash('error', "Please enter notice title and body content.");
        }
        principal_redirect('notices.php');

    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE school_notices SET status = 'Inactive' WHERE id = ? AND school_id = ?");
            $stmt->execute([$id, $schoolId]);
            principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Removed notice ID #$id", 'Communication');
            principal_flash('success', "Notice record archived.");
        }
        principal_redirect('notices.php');
    }
}

// Fetch notices from real database
$notices = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM school_notices WHERE school_id = ? AND status != 'Inactive' ORDER BY id DESC");
    $stmt->execute([$schoolId]);
    $notices = $stmt->fetchAll();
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Institutional Notice Board & Bulletins</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Official Student, Parent & Faculty Directives</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('newNoticeModal').classList.remove('hidden')" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl text-xs transition-all shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Publish Notice</span>
          </button>
        </div>
      </div>

      <!-- Notices Cards Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (!empty($notices)): ?>
          <?php foreach ($notices as $n): 
            $isUrgent = ($n['status'] === 'Urgent');
          ?>
            <div class="bg-white p-5 rounded-2xl border <?php echo $isUrgent ? 'border-rose-200' : 'border-slate-200/80'; ?> shadow-2xs flex flex-col justify-between">
              <div>
                <div class="flex items-center justify-between">
                  <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-orange-50 text-[#E8752F]">
                    <?php echo htmlspecialchars($n['notice_code']); ?>
                  </span>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $isUrgent ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600'; ?>">
                    <?php echo htmlspecialchars($n['status']); ?>
                  </span>
                </div>

                <div class="mt-3">
                  <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1"><?php echo htmlspecialchars($n['category']); ?></span>
                  <h3 class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($n['title']); ?></h3>
                  <p class="text-xs text-slate-600 mt-2 leading-relaxed"><?php echo nl2br(htmlspecialchars($n['content'])); ?></p>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 space-y-1 text-xs text-slate-400">
                  <div class="flex justify-between">
                    <span>Target Audience:</span>
                    <span class="font-bold text-slate-700"><?php echo htmlspecialchars($n['audience']); ?></span>
                  </div>
                  <div class="flex justify-between">
                    <span>Published Date:</span>
                    <span class="text-slate-600"><?php echo htmlspecialchars($n['published_date']); ?></span>
                  </div>
                </div>
              </div>

              <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-[11px] text-slate-400 font-semibold"><?php echo htmlspecialchars($n['author'] ?? 'Principal'); ?></span>
                <form method="POST" action="notices.php" onsubmit="return confirm('Archive notice?');" class="inline">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?php echo $n['id']; ?>">
                  <button type="submit" class="text-rose-500 hover:text-rose-700 font-semibold text-xs flex items-center gap-1">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    <span>Archive</span>
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-span-3 py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
            No published notices found. Click above to broadcast a notice.
          </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- New Notice Modal -->
    <div id="newNoticeModal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl p-6 max-w-lg w-full space-y-4 shadow-2xl border border-slate-200 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-sm font-bold text-slate-900">Publish Institutional Notice</h3>
          <button type="button" onclick="document.getElementById('newNoticeModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form method="POST" action="notices.php" class="space-y-3">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="create_notice">

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Notice Headline *</label>
            <input type="text" name="title" required placeholder="e.g. SEE Examination Center Allocation Routine 2083" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Category</label>
              <select name="category" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="Academic / Exam">Academic / Exam</option>
                <option value="Administrative">Administrative</option>
                <option value="Holiday / Break">Holiday / Break</option>
                <option value="Events & Extra-Curricular">Events & Extra-Curricular</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Target Audience</label>
              <select name="audience" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="Students & Parents">Students & Parents</option>
                <option value="Teaching Faculty">Teaching Faculty</option>
                <option value="All School">Entire School Community</option>
              </select>
            </div>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Notice Content *</label>
            <textarea name="content" rows="4" required placeholder="Enter full announcement details, deadlines, and instructions..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"></textarea>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Priority State</label>
            <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <option value="Active">Standard Priority</option>
              <option value="Urgent">Urgent / Immediate Attention</option>
            </select>
          </div>

          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <button type="button" onclick="document.getElementById('newNoticeModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold shadow-sm">Publish Notice</button>
          </div>
        </form>
      </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
