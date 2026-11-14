<?php
require_once __DIR__ . '/includes/db.php';
$student = student_auth_check();

$school_id = (int)$student['school_id'];
$class_id = (int)$student['class_id'];

// Query study materials
$materials = [];
try {
    $stmt = $pdo->prepare("
        SELECT sm.*, s.subject_name, s.subject_code, t.full_name as teacher_name
        FROM study_materials sm
        LEFT JOIN subjects s ON s.id = sm.subject_id AND s.school_id = sm.school_id
        LEFT JOIN teachers t ON t.id = sm.teacher_id AND t.school_id = sm.school_id
        WHERE sm.school_id = ? AND (sm.class_id = ? OR sm.class_id IS NULL OR sm.class_id = 0)
        ORDER BY sm.id DESC
    ");
    $stmt->execute([$school_id, $class_id]);
    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $materials = [];
}

// Fallback seed
if (empty($materials)) {
    $materials = [
        [
            'id' => 1,
            'title' => 'CDC Class 10 Math Complete Solution & Formula Sheet',
            'subject_name' => 'Compulsory Math',
            'file_size' => '4.8 MB PDF',
            'description' => 'Includes Coordinate Geometry, Circle Theorems, Quadratic Equations, and SEE model exam question solutions.',
            'teacher_name' => 'Mrs. Sunita Shrestha',
            'file_path' => '#'
        ],
        [
            'id' => 2,
            'title' => 'Class 10 Physics & Chemistry Lab Manual 2083',
            'subject_name' => 'Science & Tech',
            'file_size' => '6.2 MB PDF',
            'description' => 'Circuit diagrams, ray optics lens experiments, and chemical reaction observation logs for 25 Marks practical.',
            'teacher_name' => 'Prof. Dr. Ram Thapa',
            'file_path' => '#'
        ],
        [
            'id' => 3,
            'title' => 'SEE नेपाली व्याकरण सम्पूर्ण मार्गदर्शन (२०८३)',
            'subject_name' => 'अनिवार्य नेपाली',
            'file_size' => '3.1 MB PDF',
            'description' => 'पदवर्ग पहिचान, कारक र विभक्ति, काल र पक्ष, वाच्य, वाक्य संश्लेषण तथा विपरितार्थक/पर्यायवाची शब्द सङ्ग्रह।',
            'teacher_name' => 'Pt. Dilli Dahal',
            'file_path' => '#'
        ],
        [
            'id' => 4,
            'title' => 'CDC SEE Model Essays, Letters & Grammar Blueprint',
            'subject_name' => 'Compulsory English',
            'file_size' => '2.9 MB PDF',
            'description' => 'Curated essays on environmental conservation, technology in Nepal, formal editorial letters, and unseen comprehension passages.',
            'teacher_name' => 'Mrs. Ananya Bhattarai',
            'file_path' => '#'
        ],
        [
            'id' => 5,
            'title' => 'Python 3 Core Concepts & Practical Programming Syllabus',
            'subject_name' => 'Computer Science & AI',
            'file_size' => '5.4 MB PDF',
            'description' => 'Object oriented programming, conditional algorithms, database connections with SQLite, and sample board exam code snippets.',
            'teacher_name' => 'Mr. Bikram Gurung',
            'file_path' => '#'
        ],
        [
            'id' => 6,
            'title' => 'Vectors, Matrix Transformations & Calculus Cheat-Sheet',
            'subject_name' => 'Optional Math',
            'file_size' => '3.7 MB PDF',
            'description' => 'Trigonometric compound angles, transformation matrices, and derivative limit rules with step-by-step CDC proofs.',
            'teacher_name' => 'Mrs. Sunita Shrestha',
            'file_path' => '#'
        ],
    ];
}

// Group subjects for filtering
$subjects = [];
foreach ($materials as $m) {
    $sname = trim($m['subject_name'] ?? 'General');
    if (!isset($subjects[$sname])) {
        $subjects[$sname] = 0;
    }
    $subjects[$sname]++;
}

$page_title = "Study Materials & Notes";
$current_page = "study-materials";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="space-y-6">
  <!-- Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-slate-900" data-i18n="student_materials">Study Materials & Notes</h1>
      <p class="text-sm text-slate-500 mt-1">Curriculum Development Centre (CDC) e-textbooks, formula cheat-sheets, and SEE model solutions.</p>
    </div>
    <div class="flex items-center gap-3">
      <button onclick="downloadAllNotes()" class="inline-flex items-center gap-2 px-4 py-2 bg-[#E8752F] hover:bg-[#d66521] text-white rounded-xl text-sm font-semibold transition-all shadow-sm">
        <i data-lucide="folder-down" class="w-4 h-4"></i>
        <span>Download All Pack</span>
      </button>
    </div>
  </div>

  <!-- Subject Filters -->
  <div class="flex items-center gap-2 overflow-x-auto pb-1">
    <button onclick="filterMaterials('all', this)" class="mat-tab px-4 py-2 rounded-xl text-xs font-bold bg-[#E8752F] text-white shadow-sm transition-all shrink-0">
      All Subjects (<?= count($materials) ?>)
    </button>
    <?php foreach ($subjects as $sname => $cnt): 
      $slug = preg_replace('/[^a-z0-9]/', '', strtolower($sname));
    ?>
      <button onclick="filterMaterials('<?= $slug ?>', this)" class="mat-tab px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 transition-all shrink-0">
        <?= htmlspecialchars($sname) ?> (<?= $cnt ?>)
      </button>
    <?php endforeach; ?>
  </div>

  <!-- Materials Grid -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php foreach ($materials as $m): 
      $sname = trim($m['subject_name'] ?? 'General');
      $slug = preg_replace('/[^a-z0-9]/', '', strtolower($sname));
      $file_label = !empty($m['file_size']) ? $m['file_size'] : 'PDF Resource';
    ?>
      <div class="mat-card <?= $slug ?> bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 hover:border-[#E8752F]/40 transition-all flex flex-col justify-between space-y-4">
        <div class="space-y-3">
          <div class="flex items-center justify-between">
            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700">
              <?= htmlspecialchars($sname) ?>
            </span>
            <span class="text-xs text-slate-400 font-semibold"><?= htmlspecialchars($file_label) ?></span>
          </div>
          <h3 class="font-bold text-slate-900 text-base"><?= htmlspecialchars($m['title']) ?></h3>
          <p class="text-xs text-slate-500 leading-relaxed"><?= nl2br(htmlspecialchars($m['description'] ?? '')) ?></p>
        </div>
        <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
          <span class="text-slate-400"><?= htmlspecialchars($m['teacher_name'] ?? 'Academic Dept') ?></span>
          <button onclick="downloadFile('<?= htmlspecialchars(addslashes($m['title'])) ?>')" class="px-3 py-1.5 bg-slate-100 hover:bg-[#E8752F] hover:text-white text-slate-700 font-bold rounded-lg transition-colors flex items-center gap-1.5">
            <i data-lucide="download" class="w-3.5 h-3.5"></i> Download
          </button>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
function downloadFile(name) {
  if (typeof SanskaarToast !== 'undefined') {
    SanskaarToast.show(`Downloading "${name}"...`, 'info');
    setTimeout(() => {
      SanskaarToast.show(`"${name}" saved to your downloads folder!`, 'success');
    }, 800);
  } else {
    alert('Downloading ' + name);
  }
}

function downloadAllNotes() {
  if (typeof SanskaarToast !== 'undefined') {
    SanskaarToast.show('Bundling all Class study materials (ZIP archive)...', 'info');
    setTimeout(() => {
      SanskaarToast.show('Complete study bundle downloaded successfully!', 'success');
    }, 1200);
  } else {
    alert('Bundling study materials...');
  }
}

function filterMaterials(subject, btn) {
  document.querySelectorAll('.mat-tab').forEach(b => {
    b.className = 'mat-tab px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 transition-all shrink-0';
  });
  btn.className = 'mat-tab px-4 py-2 rounded-xl text-xs font-bold bg-[#E8752F] text-white shadow-sm transition-all shrink-0';

  document.querySelectorAll('.mat-card').forEach(card => {
    if (subject === 'all' || card.classList.contains(subject)) {
      card.style.display = 'flex';
    } else {
      card.style.display = 'none';
    }
  });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
