<?php
// school/study-materials.php - Digital Curriculum & Study Library
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'study-materials';
$pageTitle = 'Digital Curriculum & Study Library';
$breadcrumb = 'Academics';

// POST: Add Material
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_material') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('study-materials.php');
    }

    $classId = (int)($_POST['class_id'] ?? 13);
    $subjectName = trim($_POST['subject_name'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $fileType = trim($_POST['file_type'] ?? 'PDF Document');
    $fileSize = trim($_POST['file_size'] ?? '3.5 MB');
    $uploadedBy = trim($_POST['uploaded_by'] ?? ($_SESSION['staff_name'] ?? 'Faculty'));

    if (!empty($title) && !empty($subjectName)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO study_materials (school_id, class_id, subject_name, title, file_type, file_size, downloads, uploaded_by)
                VALUES (?, ?, ?, ?, ?, ?, 0, ?)
            ");
            $stmt->execute([$schoolId, $classId, $subjectName, $title, $fileType, $fileSize, $uploadedBy]);
            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Uploaded study resource: $title", 'Academics');
            school_flash('success', "Study resource '$title' published to student library.");
        } catch (\Exception $e) {
            school_flash('error', 'Error adding material: ' . $e->getMessage());
        }
    } else {
        school_flash('error', 'Please fill in title and subject.');
    }
    school_redirect('study-materials.php');
}

// POST: Delete Material
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_material') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('study-materials.php');
    }
    $matId = (int)($_POST['material_id'] ?? 0);
    if ($matId) {
        $stmt = $pdo->prepare("DELETE FROM study_materials WHERE id = ? AND school_id = ?");
        $stmt->execute([$matId, $schoolId]);
        school_flash('success', 'Study material removed.');
    }
    school_redirect('study-materials.php');
}

// Query classes
$classes = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$classes->execute([$schoolId]);
$classList = $classes->fetchAll();

$search = trim($_GET['search'] ?? '');
$sql = "
    SELECT sm.*, c.name as class_name
    FROM study_materials sm
    JOIN classes c ON sm.class_id = c.id
    WHERE sm.school_id = ?
";
$params = [$schoolId];

if (!empty($search)) {
    $sql .= " AND (sm.title LIKE ? OR sm.subject_name LIKE ? OR sm.uploaded_by LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY sm.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$materials = $stmt->fetchAll();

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_study_materials">Digital Curriculum & Study Library</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • CDC Textbooks, Chapter Notes & SEE Model Papers</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('uploadMatModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="upload" class="w-4 h-4"></i>
            <span>Upload Notes / PDF</span>
          </button>
        </div>
      </div>

      <!-- Search Bar -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6">
        <form method="GET" class="flex items-center gap-3">
          <div class="relative flex-1">
            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search study notes, model solutions, or authors..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          </div>
          <?php if (!empty($search)): ?>
            <a href="study-materials.php" class="px-3 py-2 text-xs font-medium text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Materials Grid -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php if (empty($materials)): ?>
          <div class="col-span-3 bg-white p-12 rounded-2xl border border-slate-200/80 text-center text-slate-400">
            <i data-lucide="folder" class="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
            <p>No study materials found.</p>
          </div>
        <?php else: ?>
          <?php foreach ($materials as $m): ?>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
              <div>
                <div class="flex items-center justify-between mb-3">
                  <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200">
                    <?php echo htmlspecialchars($m['class_name'] . ' • ' . $m['subject_name']); ?>
                  </span>
                  <span class="text-[11px] text-slate-400 font-mono"><?php echo htmlspecialchars($m['file_type'] . ' • ' . $m['file_size']); ?></span>
                </div>
                <h3 class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($m['title']); ?></h3>
              </div>
              <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-400">By: <?php echo htmlspecialchars($m['uploaded_by']); ?></span>
                <div class="flex items-center gap-2">
                  <a href="#" onclick="alert('Downloading <?php echo addslashes($m['title']); ?> (<?php echo $m['file_size']; ?>)'); return false;" class="font-bold text-[#E8752F] hover:underline flex items-center gap-1">
                    <i data-lucide="download" class="w-3.5 h-3.5"></i>
                    <span>Download (<?php echo (int)$m['downloads']; ?>)</span>
                  </a>
                  <form method="POST" onsubmit="return confirm('Remove file?');" class="inline">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="action" value="delete_material">
                    <input type="hidden" name="material_id" value="<?php echo $m['id']; ?>">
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

<!-- Upload Material Modal -->
<div id="uploadMatModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <h3 class="font-black text-slate-900 text-base">Upload Study Notes / Resource</h3>
      <button onclick="document.getElementById('uploadMatModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="add_material">
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Target Class *</label>
          <select name="class_id" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
            <?php foreach ($classList as $c): ?>
              <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Subject *</label>
          <input type="text" name="subject_name" required placeholder="Mathematics / Science" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Resource Title *</label>
        <input type="text" name="title" required placeholder="e.g. Model Questions & Solution Key 2083" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">File Type</label>
          <select name="file_type" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
            <option value="PDF Document">PDF Document (.pdf)</option>
            <option value="ZIP Archive">ZIP Archive (.zip)</option>
            <option value="Word Document">Word Document (.docx)</option>
            <option value="PowerPoint">PowerPoint Slide (.pptx)</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">File Size</label>
          <input type="text" name="file_size" value="4.5 MB" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Uploaded By</label>
        <input type="text" name="uploaded_by" value="<?php echo htmlspecialchars($_SESSION['staff_name'] ?? 'Faculty Lead'); ?>" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('uploadMatModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Save to Library</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>