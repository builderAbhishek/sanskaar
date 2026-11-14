<?php
require_once __DIR__ . '/includes/db.php';
$student = student_auth_check();

$school_id = (int)$student['school_id'];
$student_id = (int)$student['id'];
$class_id = (int)$student['class_id'];

// Handle assignment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_assignment') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('Security token expired. Please try again.', 'error');
        header('Location: assignments.php');
        exit;
    }

    $assignment_id = (int)($_POST['assignment_id'] ?? 0);
    $submission_text = trim($_POST['notes'] ?? '');
    $file_path = '';

    $original_filename = null;

    // Handle file upload if present with strict security validations (DEF-001)
    if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] === UPLOAD_ERR_OK) {
        $allowedExts = ['pdf', 'docx', 'doc', 'txt', 'png', 'jpg', 'jpeg', 'zip'];
        $allowedMimes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'text/plain',
            'image/png',
            'image/jpeg',
            'application/zip',
            'application/x-zip-compressed',
            'application/octet-stream'
        ];

        // 1. File size limit (25 MB)
        if ($_FILES['submission_file']['size'] > 25 * 1024 * 1024) {
            set_flash_message('File upload error: File size exceeds the 25MB maximum limit.', 'error');
            header('Location: assignments.php');
            exit;
        }

        $rawFilename = basename($_FILES['submission_file']['name']);
        $ext = strtolower(pathinfo($rawFilename, PATHINFO_EXTENSION));

        // 2. Strict extension check
        if (!in_array($ext, $allowedExts, true)) {
            set_flash_message('Security Error: Invalid file format (.' . htmlspecialchars($ext) . '). Only PDF, DOCX, DOC, TXT, PNG, JPG, and ZIP files are permitted.', 'error');
            header('Location: assignments.php');
            exit;
        }

        // 3. Prohibit dangerous extensions even in double extensions (e.g., test.php.pdf)
        if (preg_match('/\.(php|phtml|php\d|phar|inc|cgi|pl|py|sh|exe|bat|cmd|html|htm|js)(\.|$)/i', $rawFilename)) {
            set_flash_message('Security Error: Prohibited script or executable extension detected.', 'error');
            header('Location: assignments.php');
            exit;
        }

        // 4. MIME validation via finfo_file() when available & deep content inspection
        $detectedMime = null;
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $detectedMime = finfo_file($finfo, $_FILES['submission_file']['tmp_name']);
            finfo_close($finfo);
            if (!in_array($detectedMime, $allowedMimes, true)) {
                set_flash_message('Security Error: File MIME type verification failed (' . htmlspecialchars($detectedMime) . '). Content is not an allowed document or image.', 'error');
                header('Location: assignments.php');
                exit;
            }
        } elseif (function_exists('mime_content_type')) {
            $detectedMime = mime_content_type($_FILES['submission_file']['tmp_name']);
            if (!in_array($detectedMime, $allowedMimes, true)) {
                set_flash_message('Security Error: File MIME type verification failed (' . htmlspecialchars($detectedMime) . ').', 'error');
                header('Location: assignments.php');
                exit;
            }
        }

        // Deep Content Inspection: Scan header for prohibited PHP/executable tags
        $sampleHeader = file_get_contents($_FILES['submission_file']['tmp_name'], false, null, 0, 2048);
        if ($sampleHeader !== false && (preg_match('/<\?(?:php|=)/i', $sampleHeader) || preg_match('/<script\b[^>]*>.*?<\/script>/is', $sampleHeader))) {
            set_flash_message('Security Error: Executable script code detected in file content. Upload rejected.', 'error');
            header('Location: assignments.php');
            exit;
        }

        // 5. Random cryptographically secure server-generated filename
        $upload_dir = __DIR__ . '/../uploads/assignments/';
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0755, true);
        }
        $safeRandomFilename = 'sub_' . $student_id . '_' . bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = $upload_dir . $safeRandomFilename;

        if (move_uploaded_file($_FILES['submission_file']['tmp_name'], $destPath)) {
            @chmod($destPath, 0644);
            $file_path = 'uploads/assignments/' . $safeRandomFilename;
            $original_filename = $rawFilename;
        } else {
            set_flash_message('Error: Failed to save uploaded file to storage.', 'error');
            header('Location: assignments.php');
            exit;
        }
    }

    if ($assignment_id > 0) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO assignment_submissions (school_id, assignment_id, student_id, file_path, original_filename, submission_text, status, submitted_at)
                VALUES (?, ?, ?, ?, ?, ?, 'Submitted', NOW())
                ON DUPLICATE KEY UPDATE 
                    file_path = IF(VALUES(file_path) != '', VALUES(file_path), file_path),
                    original_filename = IF(VALUES(original_filename) != '', VALUES(original_filename), original_filename),
                    submission_text = VALUES(submission_text),
                    status = 'Submitted',
                    submitted_at = NOW()
            ");
            $stmt->execute([$school_id, $assignment_id, $student_id, $file_path, $original_filename, $submission_text]);

            log_student_audit($pdo, $school_id, $student_id, 'submit_assignment', "Submitted assignment ID: {$assignment_id}");
            set_flash_message('Assignment coursework submitted successfully!', 'success');
        } catch (Exception $e) {
            set_flash_message('Failed to submit assignment: ' . $e->getMessage(), 'error');
        }
    }
    header('Location: assignments.php');
    exit;
}

// Fetch assignments and student's submissions
$assignments = [];
try {
    $stmt = $pdo->prepare("
        SELECT a.*, s.subject_name, s.subject_code, t.full_name as teacher_name,
               sub.id as submission_id, sub.status as submission_status, sub.marks_obtained,
               sub.feedback as teacher_feedback, sub.file_path, sub.submitted_at
        FROM assignments a
        LEFT JOIN subjects s ON s.id = a.subject_id AND s.school_id = a.school_id
        LEFT JOIN teachers t ON t.id = a.teacher_id AND t.school_id = a.school_id
        LEFT JOIN assignment_submissions sub ON sub.assignment_id = a.id AND sub.student_id = ? AND sub.school_id = a.school_id
        WHERE a.school_id = ? AND (a.class_id = ? OR a.class_id IS NULL OR a.class_id = 0)
        ORDER BY a.due_date DESC, a.id DESC
    ");
    $stmt->execute([$student_id, $school_id, $class_id]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $assignments = [];
}

// Fallback seed if no rows in DB
if (empty($assignments)) {
    $assignments = [
        [
            'id' => 1,
            'title' => 'School Library Management System in Python & SQLite',
            'subject_name' => 'Computer Science & AI',
            'description' => 'Design a command-line and GUI database tool allowing librarians to register books, issue loans to students, and calculate overdue fines using Python sqlite3.',
            'teacher_name' => 'Mr. Bikram Gurung',
            'due_date' => date('Y-m-d', strtotime('+15 days')),
            'total_marks' => 50,
            'submission_status' => 'In Progress',
            'marks_obtained' => null,
            'teacher_feedback' => null
        ],
        [
            'id' => 2,
            'title' => 'Field Study: Chemical Pollution & Microplastics in Bagmati River',
            'subject_name' => 'Science & Technology',
            'description' => 'Water sample testing collected from Pashupati, Thapathali, and Chobhar gorges. Documented dissolved oxygen (DO), turbidity, and pH levels with photographic evidence.',
            'teacher_name' => 'Prof. Dr. Ram Thapa',
            'due_date' => date('Y-m-d', strtotime('-5 days')),
            'total_marks' => 25,
            'submission_status' => 'Graded',
            'marks_obtained' => 24,
            'teacher_feedback' => 'Remarkable field rigor, thorough methodology.'
        ]
    ];
}

$csrf_token = generate_csrf_token();
$page_title = "Assignments & Term Projects";
$current_page = "assignments";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="space-y-6">
  <!-- Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-slate-900" data-i18n="student_assignments">Assignments & Term Projects</h1>
      <p class="text-sm text-slate-500 mt-1">Class 10 practical coursework, lab reports, and CDC continuous assessment projects.</p>
    </div>
    <div class="flex items-center gap-3">
      <button onclick="openUploadModal()" class="inline-flex items-center gap-2 px-4 py-2 bg-[#E8752F] hover:bg-[#d66521] text-white rounded-xl text-sm font-semibold transition-all shadow-sm">
        <i data-lucide="upload" class="w-4 h-4"></i>
        <span>Submit Assignment</span>
      </button>
    </div>
  </div>

  <!-- Assignments Grid -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left 2 Cols: Projects -->
    <div class="lg:col-span-2 space-y-4">
      <?php foreach ($assignments as $a): 
        $status = $a['submission_status'] ?? 'Pending';
        if (empty($status)) $status = 'Pending';
        $due_ts = !empty($a['due_date']) ? strtotime($a['due_date']) : time();
        $is_overdue = ($due_ts < time()) && $status === 'Pending';
      ?>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4 hover:border-[#E8752F]/30 transition-all">
          <div class="flex items-start justify-between gap-4">
            <div>
              <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-50 text-purple-700">
                <?= htmlspecialchars($a['subject_name'] ?? 'General Subject') ?>
              </span>
              <h3 class="text-lg font-bold text-slate-900 mt-1.5"><?= htmlspecialchars($a['title']) ?></h3>
              <p class="text-xs text-slate-500 mt-1">CDC Practical Unit • Max <?= (int)($a['total_marks'] ?? 50) ?> Marks</p>
            </div>
            
            <?php if ($status === 'Graded' || $status === 'Submitted (A+)'): ?>
              <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 shrink-0">
                Graded <?= !empty($a['marks_obtained']) ? '(' . $a['marks_obtained'] . '/' . $a['total_marks'] . ')' : '' ?>
              </span>
            <?php elseif ($status === 'Submitted'): ?>
              <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 shrink-0">Submitted</span>
            <?php elseif ($is_overdue): ?>
              <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 shrink-0">Overdue</span>
            <?php else: ?>
              <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 shrink-0">In Progress</span>
            <?php endif; ?>
          </div>

          <p class="text-xs text-slate-600 leading-relaxed">
            <?= nl2br(htmlspecialchars($a['description'])) ?>
          </p>

          <div class="grid grid-cols-3 gap-3 p-3 bg-slate-50 rounded-xl text-xs">
            <div>
              <span class="text-slate-400 block">Supervisor</span>
              <strong class="text-slate-700"><?= htmlspecialchars($a['teacher_name'] ?? 'Class Faculty') ?></strong>
            </div>
            <div>
              <span class="text-slate-400 block"><?= !empty($a['submitted_at']) ? 'Submitted On' : 'Due Date' ?></span>
              <strong class="<?= $is_overdue ? 'text-rose-600 font-bold' : 'text-slate-700' ?>">
                <?= !empty($a['submitted_at']) ? date('d M Y', strtotime($a['submitted_at'])) : date('d M Y', $due_ts) ?>
              </strong>
            </div>
            <div>
              <span class="text-slate-400 block"><?= $status === 'Graded' ? 'Awarded Score' : 'Max Marks' ?></span>
              <strong class="<?= $status === 'Graded' ? 'text-emerald-600 font-black' : 'text-slate-700' ?>">
                <?= $status === 'Graded' ? ($a['marks_obtained'] . ' / ' . $a['total_marks'] . ' Marks') : ($a['total_marks'] . ' Marks') ?>
              </strong>
            </div>
          </div>

          <?php if (!empty($a['teacher_feedback'])): ?>
            <div class="p-3 bg-emerald-50/60 border border-emerald-200/60 rounded-xl text-xs text-emerald-800">
              <strong>Teacher Feedback:</strong> "<?= htmlspecialchars($a['teacher_feedback']) ?>"
            </div>
          <?php endif; ?>

          <div class="flex items-center justify-between pt-2">
            <div class="flex items-center gap-3">
              <span class="text-xs text-slate-400 font-medium">
                <?= $status === 'Graded' ? 'Evaluation complete' : ($status === 'Submitted' ? 'Under teacher review' : 'Draft pending submission') ?>
              </span>
              <?php if (!empty($a['file_path']) && !empty($a['submission_id'])): ?>
                <a href="download-submission.php?id=<?= (int)$a['submission_id'] ?>" class="inline-flex items-center gap-1.5 px-3 py-1 bg-orange-50 hover:bg-orange-100 text-[#E8752F] border border-orange-200/80 rounded-lg text-xs font-semibold transition-all">
                  <i data-lucide="download" class="w-3.5 h-3.5"></i>
                  <span>Download Attachment</span>
                </a>
              <?php endif; ?>
            </div>
            <button onclick="openUploadModal(<?= (int)$a['id'] ?>)" class="px-4 py-2 bg-slate-100 hover:bg-[#E8752F] hover:text-white text-slate-800 rounded-xl text-xs font-bold transition-all shadow-sm">
              <?= !empty($a['submission_id']) ? 'Re-upload / Update' : 'Submit Coursework' ?>
            </button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Right 1 Col: Guidelines & Rubrics -->
    <div class="space-y-6">
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4">
        <h3 class="font-bold text-slate-900 text-base">Evaluation Rubrics</h3>
        <p class="text-xs text-slate-500">CDC standard continuous assessment breakdown for Class 10 term projects:</p>

        <div class="space-y-3 text-xs">
          <div class="p-3 bg-slate-50 rounded-xl flex justify-between">
            <div>
              <div class="font-bold text-slate-800">1. Originality & Methodology</div>
              <div class="text-slate-400">Authentic data collection</div>
            </div>
            <span class="font-black text-slate-900">40%</span>
          </div>

          <div class="p-3 bg-slate-50 rounded-xl flex justify-between">
            <div>
              <div class="font-bold text-slate-800">2. Technical Report & Writing</div>
              <div class="text-slate-400">Structure, graphs, references</div>
            </div>
            <span class="font-black text-slate-900">30%</span>
          </div>

          <div class="p-3 bg-slate-50 rounded-xl flex justify-between">
            <div>
              <div class="font-bold text-slate-800">3. Viva Voce & Defense</div>
              <div class="text-slate-400">Oral examination with teacher</div>
            </div>
            <span class="font-black text-slate-900">30%</span>
          </div>
        </div>
      </div>

      <div class="bg-gradient-to-br from-orange-50 to-amber-50 border border-orange-200/60 rounded-2xl p-5 text-xs text-slate-700 space-y-2">
        <div class="font-bold text-slate-900 flex items-center gap-1.5">
          <i data-lucide="info" class="w-4 h-4 text-[#E8752F]"></i>
          <span>Need Help with Project Research?</span>
        </div>
        <p>Visit the KVSS Digital Study Materials library or consult during Friday teacher office hours in Senior Wing 304.</p>
      </div>
    </div>
  </div>
</div>

<!-- Upload Assignment Modal -->
<div id="uploadModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
      <h3 class="font-bold text-slate-900">Submit Project Coursework</h3>
      <button onclick="closeUploadModal()" class="text-slate-400 hover:text-slate-600">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" action="assignments.php" enctype="multipart/form-data" class="p-5 space-y-4">
      <input type="hidden" name="action" value="submit_assignment">
      <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

      <div>
        <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Select Coursework / Unit</label>
        <select id="modal_assignment_select" name="assignment_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#E8752F]/20">
          <?php foreach ($assignments as $a): ?>
            <option value="<?= (int)$a['id'] ?>"><?= htmlspecialchars($a['title']) ?> (<?= htmlspecialchars($a['subject_name'] ?? 'Subject') ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Attach File (.pdf, .docx, .zip)</label>
        <input type="file" name="submission_file" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-orange-50 file:text-[#E8752F] hover:file:bg-orange-100 cursor-pointer border border-slate-200 rounded-xl p-1.5">
        <p class="text-[10px] text-slate-400 mt-1">PDF, DOCX, or ZIP up to 25MB</p>
      </div>

      <div>
        <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Notes / Comments for Teacher</label>
        <textarea name="notes" rows="3" placeholder="Brief summary of what is submitted, methodology notes, or questions..." class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-[#E8752F]/20"></textarea>
      </div>

      <div class="pt-2 flex items-center justify-end gap-3">
        <button type="button" onclick="closeUploadModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl">Cancel</button>
        <button type="submit" class="px-5 py-2 bg-[#E8752F] hover:bg-[#d66521] text-white text-xs font-semibold rounded-xl shadow-sm">Submit Coursework</button>
      </div>
    </form>
  </div>
</div>

<script>
function openUploadModal(assignmentId) {
  if (assignmentId) {
    const sel = document.getElementById('modal_assignment_select');
    if (sel) sel.value = assignmentId;
  }
  document.getElementById('uploadModal').classList.remove('hidden');
}

function closeUploadModal() {
  document.getElementById('uploadModal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
