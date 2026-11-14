<?php
// principal/study-materials.php - Principal Digital Curriculum & Study Library
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'study-materials';
$pageTitle = 'Study Materials';
$breadcrumb = 'Academics';

// POST: Add Material
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_material') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('study-materials.php');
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
            principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Uploaded study resource: $title", 'Academics');
            principal_flash('success', "Study resource '$title' published to student library.");
        } catch (\Exception $e) {
            principal_flash('error', 'Error adding material: ' . $e->getMessage());
        }
    } else {
        principal_flash('error', 'Please fill in title and subject.');
    }
    principal_redirect('study-materials.php');
}

// POST: Delete Material
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_material') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('study-materials.php');
    }
    $matId = (int)($_POST['material_id'] ?? 0);
    if ($matId) {
        $stmt = $pdo->prepare("DELETE FROM study_materials WHERE id = ? AND school_id = ?");
        $stmt->execute([$matId, $schoolId]);
        principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Removed study resource #$matId", 'Academics');
        principal_flash('success', 'Resource removed from student portal.');
    }
    principal_redirect('study-materials.php');
}

// Fetch study materials
$materials = [];
try {
    $stmt = $pdo->prepare("
        SELECT m.*, c.name as class_name
        FROM study_materials m
        JOIN classes c ON c.id = m.class_id
        WHERE m.school_id = ?
        ORDER BY m.id DESC
    ");
    $stmt->execute([$schoolId]);
    $materials = $stmt->fetchAll();
} catch (\Exception $e) {}

// Fetch classes
$classes = [];
try {
    $cStmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? AND status = 'Active' ORDER BY numeric_order ASC");
    $cStmt->execute([$schoolId]);
    $classes = $cStmt->fetchAll();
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Digital Curriculum & Study Library</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • <?php echo count($materials); ?> Curriculum Syllabi & Revision Sets</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addMaterialModal').classList.remove('hidden')" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl text-xs transition-all shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Upload Resource</span>
          </button>
        </div>
      </div>

      <!-- Materials Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (!empty($materials)): ?>
          <?php foreach ($materials as $m): ?>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
              <div>
                <div class="flex items-center justify-between">
                  <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-orange-50 text-[#E8752F]">
                    <?php echo htmlspecialchars($m['class_name']); ?>
                  </span>
                  <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600">
                    <?php echo htmlspecialchars($m['file_type']); ?>
                  </span>
                </div>

                <div class="mt-3">
                  <h3 class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($m['title']); ?></h3>
                  <div class="text-[11px] text-[#E8752F] font-semibold mt-0.5"><?php echo htmlspecialchars($m['subject_name']); ?></div>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 space-y-1 text-xs text-slate-500">
                  <div class="flex justify-between">
                    <span>Uploaded By:</span>
                    <span class="font-bold text-slate-800"><?php echo htmlspecialchars($m['uploaded_by']); ?></span>
                  </div>
                  <div class="flex justify-between">
                    <span>File Size:</span>
                    <span class="font-mono text-slate-700"><?php echo htmlspecialchars($m['file_size']); ?></span>
                  </div>
                  <div class="flex justify-between">
                    <span>Total Downloads:</span>
                    <span class="font-bold text-emerald-600"><?php echo number_format($m['downloads']); ?> downloads</span>
                  </div>
                </div>
              </div>

              <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <a href="#" onclick="alert('Downloading <?php echo addslashes($m['title']); ?>'); return false;" class="font-bold text-[#E8752F] hover:underline flex items-center gap-1">
                  <i data-lucide="download" class="w-3.5 h-3.5"></i>
                  <span>Download PDF</span>
                </a>
                <form method="POST" action="study-materials.php" onsubmit="return confirm('Remove resource <?php echo htmlspecialchars($m['title']); ?>?');" class="inline">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="action" value="delete_material">
                  <input type="hidden" name="material_id" value="<?php echo $m['id']; ?>">
                  <button type="submit" class="text-rose-500 hover:text-rose-700 font-semibold text-[11px]">
                    Remove
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-span-3 py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
            No study materials uploaded. Use the button above to publish notes or model question sets.
          </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- Upload Material Modal -->
    <div id="addMaterialModal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl p-6 max-w-lg w-full space-y-4 shadow-2xl border border-slate-200 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-sm font-bold text-slate-900">Upload Digital Study Material</h3>
          <button type="button" onclick="document.getElementById('addMaterialModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form method="POST" action="study-materials.php" class="space-y-3">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="add_material">

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Target Class *</label>
            <select name="class_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <?php foreach ($classes as $c): ?>
                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Subject Name *</label>
            <input type="text" name="subject_name" required placeholder="e.g. Compulsory Science" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Document Title *</label>
            <input type="text" name="title" required placeholder="e.g. Chapter 4 Force & Pressure Detailed Notes" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Resource Type</label>
              <select name="file_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="PDF Document">PDF Document</option>
                <option value="Handwritten Notes">Handwritten Notes</option>
                <option value="CDC Model Questions">CDC Model Questions</option>
                <option value="Lab Manual">Lab Manual</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">File Size</label>
              <input type="text" name="file_size" value="4.8 MB" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Author / Faculty Member</label>
            <input type="text" name="uploaded_by" value="<?php echo htmlspecialchars($_SESSION['staff_name'] ?? 'Faculty'); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <button type="button" onclick="document.getElementById('addMaterialModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold shadow-sm">Publish to Library</button>
          </div>
        </form>
      </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
