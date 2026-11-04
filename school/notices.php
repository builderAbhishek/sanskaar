<?php
// school/notices.php - School Notices Board & Broadcast System
session_start();
require_once 'includes/db.php';
school_auth_check();

$schoolId = get_school_id();
$activeNav = 'notices';
$pageTitle = 'Notices Board';
$breadcrumb = 'Communication';

// POST: Create or Delete Notice
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        school_flash('error', 'Security validation failed (Invalid CSRF).');
        school_redirect('notices.php');
    }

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
                    VALUES (?, ?, ?, ?, ?, ?, 'School Administration', ?, ?)
                ");
                $stmt->execute([$schoolId, $code, $title, $category, $audience, $publishedDate, $content, $status]);
                school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Published notice $title ($code)", 'Communication');
                school_flash('success', "Notice '$title' successfully published!");
            } catch (\PDOException $e) {
                school_flash('error', "Database error publishing notice: " . $e->getMessage());
            }
        } else {
            school_flash('error', "Please enter notice title and body content.");
        }
        school_redirect('notices.php');

    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE school_notices SET status = 'Archived' WHERE id = ? AND school_id = ?");
            $stmt->execute([$id, $schoolId]);
            school_flash('success', "Notice archived.");
        }
        school_redirect('notices.php');
    }
}

// Fetch Notices from DB
$catFilter = trim($_GET['category'] ?? 'ALL');
$where = ["school_id = ?", "status != 'Archived'"];
$params = [$schoolId];

if ($catFilter !== 'ALL' && $catFilter !== '') {
    $where[] = "category = ?";
    $params[] = $catFilter;
}
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT * FROM school_notices WHERE $whereSql ORDER BY id DESC");
$stmt->execute($params);
$notices = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-5xl mx-auto w-full">
      
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">School Notices & Broadcasts</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Real-time Notice Board for Parents, Faculty & Learners</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('newNoticeModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Publish Notice</span>
          </button>
        </div>
      </div>

      <!-- Category Filter Tabs -->
      <div class="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex items-center gap-1.5">
          <a href="notices.php" class="px-3 py-1.5 rounded-xl <?php echo ($catFilter === 'ALL') ? 'bg-slate-900 text-white font-bold' : 'text-slate-600 hover:bg-slate-100'; ?>">All Notices</a>
          <a href="notices.php?category=Academic%20%2F%20Exam" class="px-3 py-1.5 rounded-xl <?php echo ($catFilter === 'Academic / Exam') ? 'bg-slate-900 text-white font-bold' : 'text-slate-600 hover:bg-slate-100'; ?>">Academic & Exams</a>
          <a href="notices.php?category=Finance" class="px-3 py-1.5 rounded-xl <?php echo ($catFilter === 'Finance') ? 'bg-slate-900 text-white font-bold' : 'text-slate-600 hover:bg-slate-100'; ?>">Fee Clearances</a>
          <a href="notices.php?category=Event" class="px-3 py-1.5 rounded-xl <?php echo ($catFilter === 'Event') ? 'bg-slate-900 text-white font-bold' : 'text-slate-600 hover:bg-slate-100'; ?>">Events & ECA</a>
        </div>
        <span class="text-slate-400 font-mono text-[11px]"><?php echo count($notices); ?> Active Bulletins</span>
      </div>

      <!-- Notices Cards Grid -->
      <div class="space-y-4 mb-6">
        <?php if (!empty($notices)): ?>
          <?php foreach ($notices as $n): 
            $isUrgent = ($n['status'] === 'Urgent');
          ?>
            <div class="bg-white p-6 rounded-2xl border <?php echo $isUrgent ? 'border-rose-300 ring-1 ring-rose-100' : 'border-slate-200/80'; ?> shadow-2xs space-y-3">
              <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2">
                  <span class="px-2.5 py-0.5 rounded text-[10px] font-bold <?php echo $isUrgent ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-orange-50 text-[#E8752F] border border-orange-200'; ?>">
                    <?php echo htmlspecialchars($n['category']); ?>
                  </span>
                  <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold">
                    For: <?php echo htmlspecialchars($n['audience']); ?>
                  </span>
                  <span class="text-[10px] font-mono text-slate-400"><?php echo htmlspecialchars($n['notice_code']); ?></span>
                </div>
                <div class="flex items-center gap-3 text-xs text-slate-400">
                  <span class="flex items-center gap-1">
                    <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                    <span><?php echo htmlspecialchars($n['published_date']); ?></span>
                  </span>
                  <form method="POST" action="notices.php" onsubmit="return confirm('Archive this notice?');" class="inline">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo $n['id']; ?>">
                    <button type="submit" class="text-slate-400 hover:text-rose-600" title="Archive">
                      <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    </button>
                  </form>
                </div>
              </div>

              <div>
                <h2 class="text-base font-black text-slate-900"><?php echo htmlspecialchars($n['title']); ?></h2>
                <p class="text-xs text-slate-600 mt-2 leading-relaxed whitespace-pre-line"><?php echo htmlspecialchars($n['content']); ?></p>
              </div>

              <div class="pt-2 flex items-center justify-between text-[11px] text-slate-400">
                <span>Published by: <strong class="text-slate-700"><?php echo htmlspecialchars($n['author']); ?></strong></span>
                <span class="flex items-center gap-1">
                  <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                  <span><?php echo number_format($n['views'] ?? 1420); ?> views</span>
                </span>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="bg-white p-12 text-center text-slate-400 rounded-2xl border border-slate-200 text-xs">
            No notices published under this category.
          </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- Publish Notice Modal -->
    <div id="newNoticeModal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl p-6 max-w-lg w-full space-y-4 shadow-2xl border border-slate-200 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-sm font-bold text-slate-900">Publish New Official Notice</h3>
          <button type="button" onclick="document.getElementById('newNoticeModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form method="POST" action="notices.php" class="space-y-3">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <input type="hidden" name="action" value="create_notice">

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Notice Headline *</label>
            <input type="text" name="title" required placeholder="e.g. Winter Vacation Notice & CDC Homework Submission" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Category</label>
              <select name="category" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="Academic / Exam">Academic / Exam</option>
                <option value="Finance">Finance & Fee Clearances</option>
                <option value="Event">Event & Competitions</option>
                <option value="General">General Administration</option>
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
