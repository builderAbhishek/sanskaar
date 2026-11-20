<?php
// teacher/notices.php - Notice Board, Announcements & Academic Circulars
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'notices';
$pageTitle = 'Notice Board';
$breadcrumb = 'Communication';

// POST: Publish New Notice
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'publish_notice') {
    if (!verify_csrf()) {
        teacher_flash('error', 'Security token mismatch.');
        header("Location: notices.php");
        exit;
    }

    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'Academic Notice');
    $uploader = trim($_SESSION['staff_name'] ?? 'Faculty');

    if (!empty($title)) {
        try {
            $code = 'NOT-TCH-' . date('Y') . '-' . rand(100, 999);
            $pubDate = date('d M Y');
            $stmt = $pdo->prepare("
                INSERT INTO school_notices (school_id, notice_code, title, category, audience, published_date, author, content, status)
                VALUES (?, ?, ?, ?, 'Students & Parents', ?, ?, ?, 'Active')
            ");
            $stmt->execute([$schoolId, $code, $title, $category, $pubDate, $uploader, $title]);
            teacher_log($pdo, $schoolId, $teacherId, "Published academic circular: $title", 'Communication');
            teacher_flash('success', "Notice '$title' published successfully.");
        } catch (\PDOException $e) {
            teacher_flash('error', 'Error publishing notice: ' . $e->getMessage());
        }
    } else {
        teacher_flash('error', 'Please provide a notice headline.');
    }
    header("Location: notices.php");
    exit;
}

// Fetch Notices from school_documents
$stmt = $pdo->prepare("SELECT * FROM school_notices WHERE school_id = ? ORDER BY id DESC");
$stmt->execute([$schoolId]);
$notices = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Notice Board & Announcements</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Multi-Channel Publishing to Web, PWA & SMS</p>
  </div>
  <div class="flex items-center gap-2">
    <button onclick="document.getElementById('notice-modal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="plus-circle" class="w-4 h-4"></i>
      <span>Publish New Notice</span>
    </button>
  </div>
</div>

<!-- Notice Cards Grid -->
<div class="space-y-4">
  <?php if (!empty($notices)): ?>
    <?php foreach ($notices as $n): ?>
      <div class="bg-white p-5 rounded-2xl border-l-4 border-l-[#E8752F] border-slate-200/80 shadow-2xs">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-orange-50 text-[#E8752F] border border-orange-200 uppercase">
              <?php echo htmlspecialchars($n['category']); ?>
            </span>
            <span class="text-xs text-slate-400 font-mono"><?php echo htmlspecialchars($n['published_date'] ?? date('d M Y', strtotime($n['created_at'] ?? 'now'))); ?></span>
          </div>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">Official Notice</span>
        </div>

        <h3 class="text-base font-bold text-slate-900 mt-2"><?php echo htmlspecialchars($n['title']); ?></h3>
        <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
          All students and concerned parents are requested to review this official circular issued under Kathmandu Valley Secondary School academic guidelines.
        </p>

        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
          <div class="text-slate-500">
            <span>Published by: <strong><?php echo htmlspecialchars($n['author'] ?? ($n['uploaded_by'] ?? 'Faculty')); ?></strong></span>
          </div>
          <button onclick="if(window.Toast) Toast.success('Downloaded', 'Notice circular downloaded')" class="font-bold text-[#E8752F] hover:underline flex items-center gap-1">
            <i data-lucide="download" class="w-3.5 h-3.5"></i>
            <span>Download Circular</span>
          </button>
        </div>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="p-12 text-center bg-white rounded-2xl border border-dashed border-slate-200">
      <i data-lucide="bell" class="w-10 h-10 text-slate-300 mx-auto mb-2"></i>
      <h3 class="text-sm font-bold text-slate-700">No Notices Published</h3>
      <p class="text-xs text-slate-400 mt-1">Publish notices for parents, students, or department faculty.</p>
    </div>
  <?php endif; ?>
</div>

<!-- Publish Notice Modal -->
<div id="notice-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
  <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl">
    <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
      <h3 class="text-sm font-bold text-slate-900">Publish Academic Notice</h3>
      <button onclick="document.getElementById('notice-modal').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-700 rounded-lg">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="notices.php" class="space-y-4 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="publish_notice">

      <div>
        <label class="block font-bold text-slate-700 mb-1">Notice Category</label>
        <select name="category" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-[#E8752F]">
          <option>Examination Routine</option>
          <option>Academic Policy</option>
          <option>Parent-Teacher Meeting (PTM)</option>
          <option>Holiday & Calendar Update</option>
          <option>Co-Curricular Activities</option>
        </select>
      </div>

      <div>
        <label class="block font-bold text-slate-700 mb-1">Notice Headline</label>
        <input type="text" name="title" required placeholder="e.g. Class 10 (SEE) Model Pre-Board Routine Published" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-medium">
      </div>

      <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
        <button type="button" onclick="document.getElementById('notice-modal').classList.add('hidden')" class="px-4 py-2 text-slate-600 font-semibold hover:bg-slate-50 rounded-xl">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl transition-colors shadow-sm">
          Publish Notice
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
