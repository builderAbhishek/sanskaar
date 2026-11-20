<?php
require_once __DIR__ . '/includes/db.php';
$student = student_auth_check();

$school_id = (int)$student['school_id'];

// Fetch notices from DB
$notices = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM school_notices
        WHERE school_id = ? AND (audience IN ('All', 'All School', 'Students', 'Students & Parents') OR audience LIKE '%Student%' OR audience IS NULL OR audience = '')
        ORDER BY id DESC
    ");
    $stmt->execute([$school_id]);
    $notices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $notices = [];
}

// Fallback seed if DB has none
if (empty($notices)) {
    $notices = [
        [
            'id' => 1,
            'title' => 'Schedule for First Terminal Examination & SEE Model Test 2083',
            'category' => 'Academic / Examination',
            'publish_date' => '2083-05-20',
            'content' => 'The First Terminal Examination for Classes 1 to 12 commences on 28th Ashwin 2083. Class 10 candidates will appear for SEE mock blueprint papers under full National Examination Board protocol. Full marks: 75 Theory + 25 Practical. Admit cards are available in the student portal.',
            'published_by' => 'Examination Controller'
        ],
        [
            'id' => 2,
            'title' => 'Inter-School Science, Robotics & AI Conclave \'Valley Innovate 2083\'',
            'category' => 'Events & Innovation',
            'publish_date' => '2083-05-10',
            'content' => 'KVSS is proud to host 28 Valley schools for the Drone Simulator, Line Follower Robotics, and AI Innovation Arena on 12th Ashwin 2083. Students interested in entering technical prototypes should register with Mr. Bikram Gurung by 25th Bhadra.',
            'published_by' => 'IT & Robotics Club'
        ],
        [
            'id' => 3,
            'title' => 'Quarter 2 Fee Settlement Notice & eSewa/Khalti Online Clearance',
            'category' => 'Finance & Administration',
            'publish_date' => '2083-05-15',
            'content' => 'Parents who have pending fee dues for Quarter 2 are kindly requested to clear them before 30th Bhadra. Online payments via eSewa, Khalti, and ConnectIPS are available with instant digital receipt generation.',
            'published_by' => 'Accounts Department'
        ],
        [
            'id' => 4,
            'title' => 'Dashain & Tihar Autumn Vacation Notification 2083',
            'category' => 'Holiday Notification',
            'publish_date' => '2083-05-05',
            'content' => 'The school will remain closed for the auspicious festivals of Bada Dashain, Tihar, and Chhath from Ashwin 29 to Kartik 18, 2083. Regular classes resume on Kartik 19 (Sunday). Holiday homework has been dispatched.',
            'published_by' => 'Office of the Principal'
        ],
    ];
}

$page_title = "Notice Board";
$current_page = "notices";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="space-y-6">
  <!-- Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-slate-900" data-i18n="student_notices">Notice Board</h1>
      <p class="text-sm text-slate-500 mt-1">Official circulars, exam schedules, ECA conclaves, and administrative notices from KVSS administration.</p>
    </div>
  </div>

  <!-- Notices Feed -->
  <div class="space-y-4">
    <?php foreach ($notices as $n): 
      $cat = htmlspecialchars($n['category'] ?? 'General Notice');
      $title = htmlspecialchars($n['title']);
      $date = !empty($n['publish_date']) ? date('d M Y', strtotime($n['publish_date'])) : '2083 B.S.';
      $author = htmlspecialchars($n['published_by'] ?? 'School Administration');
      $content = htmlspecialchars($n['content']);
    ?>
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-3 hover:border-[#E8752F]/40 transition-all">
        <div class="flex items-center justify-between">
          <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-orange-50 text-[#E8752F]"><?= $cat ?></span>
          <span class="text-xs text-slate-400 font-semibold"><?= $date ?></span>
        </div>
        <h3 class="font-bold text-slate-900 text-lg"><?= $title ?></h3>
        <p class="text-xs text-slate-600 leading-relaxed"><?= nl2br($content) ?></p>
        <div class="pt-2 flex items-center justify-between text-xs">
          <span class="text-slate-400">Published by: <strong class="text-slate-700"><?= $author ?></strong></span>
          <button onclick="readNotice('<?= addslashes($title) ?>', '<?= addslashes($content) ?>', '<?= addslashes($author) ?>', '<?= $date ?>')" class="font-bold text-[#E8752F] hover:underline flex items-center gap-1">
            <span>Read Full Circular</span>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Notice Reader Modal -->
<div id="noticeModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg overflow-hidden">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
      <h3 class="font-bold text-slate-900 text-base" id="modal-notice-title">Circular Details</h3>
      <button onclick="closeNoticeModal()" class="text-slate-400 hover:text-slate-600">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <div class="p-6 space-y-4">
      <div class="flex items-center justify-between text-xs text-slate-400 border-b border-slate-100 pb-2">
        <span id="modal-notice-author">Office of the Principal</span>
        <span id="modal-notice-date">2083 B.S.</span>
      </div>
      <p class="text-sm text-slate-700 leading-relaxed" id="modal-notice-content"></p>
      <div class="p-3 bg-slate-50 rounded-xl flex items-center justify-between text-xs border border-slate-200">
        <span class="font-bold text-slate-700 flex items-center gap-1.5">
          <i data-lucide="file-text" class="w-4 h-4 text-slate-400"></i>
          <span>Official Circular Document.pdf</span>
        </span>
        <button onclick="downloadNoticePdf()" class="text-[#E8752F] font-bold hover:underline">Download PDF</button>
      </div>
    </div>
  </div>
</div>

<script>
function readNotice(title, text, author, date) {
  document.getElementById('modal-notice-title').textContent = title;
  document.getElementById('modal-notice-content').textContent = text;
  document.getElementById('modal-notice-author').textContent = 'Published by: ' + (author || 'KVSS Admin');
  document.getElementById('modal-notice-date').textContent = date || '';
  document.getElementById('noticeModal').classList.remove('hidden');
}

function closeNoticeModal() {
  document.getElementById('noticeModal').classList.add('hidden');
}

function downloadNoticePdf() {
  if (typeof SanskaarToast !== 'undefined') {
    SanskaarToast.show('Downloading official signed circular PDF...', 'info');
  }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
