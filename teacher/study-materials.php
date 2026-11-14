<?php
// teacher/study-materials.php - Digital Curriculum & Study Materials Library
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'study-materials';
$pageTitle = 'Study Materials';
$breadcrumb = 'Resources';

// POST: Upload Study Material
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_material') {
    if (!verify_csrf()) {
        teacher_flash('error', 'Security token mismatch.');
        header("Location: study-materials.php");
        exit;
    }

    $classId = (int)($_POST['class_id'] ?? 13);
    $subjectName = trim($_POST['subject_name'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $fileType = trim($_POST['file_type'] ?? 'PDF Document');
    $fileSize = trim($_POST['file_size'] ?? '4.5 MB');
    $uploader = trim($_SESSION['staff_name'] ?? 'Faculty');

    if (!empty($title) && !empty($subjectName)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO study_materials (school_id, class_id, subject_name, title, file_type, file_size, downloads, uploaded_by)
                VALUES (?, ?, ?, ?, ?, ?, 0, ?)
            ");
            $stmt->execute([$schoolId, $classId, $subjectName, $title, $fileType, $fileSize, $uploader]);
            teacher_log($pdo, $schoolId, $teacherId, "Uploaded study material: $title ($subjectName)", 'Resources');
            teacher_flash('success', "Study notes '$title' successfully added to library.");
        } catch (\PDOException $e) {
            teacher_flash('error', 'Error uploading material: ' . $e->getMessage());
        }
    } else {
        teacher_flash('error', 'Please provide title and subject.');
    }
    header("Location: study-materials.php");
    exit;
}

// Fetch Classes & Subjects for upload form
$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$stmt->execute([$schoolId]);
$classes = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT DISTINCT name FROM subjects WHERE school_id = ? ORDER BY name ASC");
$stmt->execute([$schoolId]);
$subjects = $stmt->fetchAll();

// Fetch Study Materials from DB
$stmt = $pdo->prepare("
    SELECT sm.*, c.name as class_name 
    FROM study_materials sm
    LEFT JOIN classes c ON c.id = sm.class_id
    WHERE sm.school_id = ?
    ORDER BY sm.id DESC
");
$stmt->execute([$schoolId]);
$materials = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Digital Curriculum & Study Library</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • CDC Textbooks, Chapter Notes & SEE Model Papers</p>
  </div>
  <div class="flex items-center gap-2">
    <button onclick="document.getElementById('upload-modal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="upload" class="w-4 h-4"></i>
      <span>Upload Notes / PDF</span>
    </button>
  </div>
</div>

<!-- Materials Grid -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
  <?php if (!empty($materials)): ?>
    <?php foreach ($materials as $m): ?>
      <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
        <div>
          <div class="flex items-center justify-between mb-3">
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200">
              <?php echo htmlspecialchars($m['class_name'] ?? 'Class 10 (SEE)'); ?>
            </span>
            <span class="text-[11px] text-slate-400 font-mono"><?php echo htmlspecialchars($m['file_type'] ?? 'PDF'); ?> • <?php echo htmlspecialchars($m['file_size'] ?? '4.2 MB'); ?></span>
          </div>
          <h3 class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($m['title']); ?></h3>
          <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
            Subject: <strong class="text-slate-700"><?php echo htmlspecialchars($m['subject_name']); ?></strong>
          </p>
        </div>
        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
          <span class="text-slate-400">By: <?php echo htmlspecialchars($m['uploaded_by'] ?? 'Faculty'); ?></span>
          <button onclick="if(window.Toast) Toast.success('Downloaded', 'Study document downloaded')" class="font-bold text-[#E8752F] hover:underline flex items-center gap-1">
            <i data-lucide="download" class="w-3.5 h-3.5"></i>
            <span>Download</span>
          </button>
        </div>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="col-span-3 p-12 text-center bg-white rounded-2xl border border-dashed border-slate-200">
      <i data-lucide="folder" class="w-10 h-10 text-slate-300 mx-auto mb-2"></i>
      <h3 class="text-sm font-bold text-slate-700">No Study Materials Found</h3>
      <p class="text-xs text-slate-400 mt-1">Upload lecture notes, reference PDFs, or solution keys for your students.</p>
    </div>
  <?php endif; ?>
</div>

<!-- Upload Material Modal -->
<div id="upload-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
  <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl">
    <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
      <h3 class="text-sm font-bold text-slate-900">Upload Study Material / PDF Notes</h3>
      <button onclick="document.getElementById('upload-modal').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-700 rounded-lg">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="study-materials.php" class="space-y-4 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="upload_material">

      <div>
        <label class="block font-bold text-slate-700 mb-1">Target Grade Level</label>
        <select name="class_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800">
          <?php foreach ($classes as $c): ?>
            <option value="<?php echo $c['id']; ?>" <?php echo $c['id'] == 13 ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($c['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="block font-bold text-slate-700 mb-1">Subject</label>
        <select name="subject_name" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-[#E8752F]">
          <?php foreach ($subjects as $s): ?>
            <option value="<?php echo htmlspecialchars($s['name']); ?>">
              <?php echo htmlspecialchars($s['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="block font-bold text-slate-700 mb-1">Document Title</label>
        <input type="text" name="title" required placeholder="e.g. SEE Curriculum Model Questions & Solution Key" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-bold text-slate-700 mb-1">File Format</label>
          <select name="file_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-medium">
            <option>PDF Document</option>
            <option>Word DOCX</option>
            <option>Presentation PPTX</option>
          </select>
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">Approx File Size</label>
          <input type="text" name="file_size" value="4.8 MB" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
        </div>
      </div>

      <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
        <button type="button" onclick="document.getElementById('upload-modal').classList.add('hidden')" class="px-4 py-2 text-slate-600 font-semibold hover:bg-slate-50 rounded-xl">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl transition-colors shadow-sm">
          Save Document
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
