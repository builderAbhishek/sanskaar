<?php
// school/documents.php - Institutional Document Repository
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'documents';
$pageTitle = 'Institutional Document Repository';
$breadcrumb = 'Documents & Cards';

// POST: Add Document
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_document') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('documents.php');
    }

    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'Accreditation');
    $fileType = trim($_POST['file_type'] ?? 'PDF Document');
    $fileSize = trim($_POST['file_size'] ?? '2.5 MB');

    if (!empty($title)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO school_documents (school_id, title, category, file_type, file_size, uploaded_by)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$schoolId, $title, $category, $fileType, $fileSize, $_SESSION['staff_name'] ?? 'School Administration']);
            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Uploaded compliance document: $title", 'Documents');
            school_flash('success', "Institutional document '$title' archived successfully.");
        } catch (\Exception $e) {
            school_flash('error', 'Error adding document: ' . $e->getMessage());
        }
    }
    school_redirect('documents.php');
}

// POST: Delete Document
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_document') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('documents.php');
    }
    $docId = (int)($_POST['document_id'] ?? 0);
    if ($docId) {
        $stmt = $pdo->prepare("DELETE FROM school_documents WHERE id = ? AND school_id = ?");
        $stmt->execute([$docId, $schoolId]);
        school_flash('success', 'Document removed.');
    }
    school_redirect('documents.php');
}

// Fetch documents
$docs = $pdo->prepare("SELECT * FROM school_documents WHERE school_id = ? ORDER BY id DESC");
$docs->execute([$schoolId]);
$docList = $docs->fetchAll();

// Group documents by category
$grouped = [];
foreach ($docList as $d) {
    $cat = $d['category'] ?: 'General Documents';
    $grouped[$cat][] = $d;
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_doc_repo">Institutional Document Repository</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Statutory Affiliations, Government Approvals & Syllabi</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('uploadDocModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="upload" class="w-4 h-4"></i>
            <span>Upload Document</span>
          </button>
        </div>
      </div>

      <!-- Categories Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php if (empty($grouped)): ?>
          <div class="col-span-3 bg-white p-12 rounded-2xl border border-slate-200/80 text-center text-slate-400">
            <i data-lucide="file-text" class="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
            <p>No documents uploaded yet.</p>
          </div>
        <?php else: ?>
          <?php foreach ($grouped as $categoryName => $items): ?>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-3">
              <div class="flex items-center gap-2 pb-2 border-b border-slate-100">
                <i data-lucide="folder" class="w-5 h-5 text-[#E8752F]"></i>
                <h3 class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($categoryName); ?></h3>
              </div>
              <div class="space-y-2 text-xs">
                <?php foreach ($items as $item): ?>
                  <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between hover:bg-orange-50/50 transition-colors">
                    <div class="flex items-center gap-2.5">
                      <i data-lucide="file-text" class="w-4 h-4 text-slate-400 shrink-0"></i>
                      <div class="truncate">
                        <div class="font-bold text-slate-900 truncate"><?php echo htmlspecialchars($item['title']); ?></div>
                        <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($item['file_type'] . ' • ' . $item['file_size']); ?></div>
                      </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0 ml-2">
                      <a href="#" onclick="alert('Downloading: <?php echo addslashes($item['title']); ?>'); return false;" class="text-xs font-bold text-[#E8752F] hover:underline">Download</a>
                      <form method="POST" onsubmit="return confirm('Delete this document?');" class="inline">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="action" value="delete_document">
                        <input type="hidden" name="document_id" value="<?php echo $item['id']; ?>">
                        <button type="submit" class="text-slate-400 hover:text-rose-600 p-1">
                          <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                      </form>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

    </div>

<!-- Upload Document Modal -->
<div id="uploadDocModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <h3 class="font-black text-slate-900 text-base">Upload Statutory Document</h3>
      <button onclick="document.getElementById('uploadDocModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="add_document">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Document Title *</label>
        <input type="text" name="title" required placeholder="e.g. NEB School Affiliation Renewal 2083" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Category *</label>
        <select name="category" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          <option value="Statutory & NEB Affiliations">Statutory & NEB Affiliations</option>
          <option value="CDC National Syllabi">CDC National Syllabi</option>
          <option value="Audit & Tax Clearances">Audit & Tax Clearances</option>
          <option value="Institutional Policies">Institutional Policies</option>
        </select>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">File Format</label>
          <input type="text" name="file_type" value="PDF Document" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">File Size</label>
          <input type="text" name="file_size" value="2.8 MB" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('uploadDocModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Archive Document</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>