<?php
require_once __DIR__ . '/includes/db.php';
$student = student_auth_check();

$school_id = (int)$student['school_id'];
$student_id = (int)$student['id'];
$class_id = (int)$student['class_id'];

// Handle AJAX or POST toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_hw') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'CSRF verification failed']);
            exit;
        }
        set_flash_message('Security token expired. Please refresh and try again.', 'error');
        header('Location: homework.php');
        exit;
    }

    $hw_id = (int)($_POST['homework_id'] ?? 0);
    $status = !empty($_POST['is_completed']) ? 1 : 0;

    if ($hw_id > 0) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO student_homework_status (school_id, student_id, homework_id, is_completed, completed_at)
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE is_completed = VALUES(is_completed), completed_at = NOW()
            ");
            $stmt->execute([$school_id, $student_id, $hw_id, $status]);

            log_student_audit($pdo, $school_id, $student_id, 'toggle_homework', "Homework ID {$hw_id} set to " . ($status ? 'completed' : 'pending'));

            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'is_completed' => $status]);
                exit;
            }

            set_flash_message($status ? 'Homework marked as completed!' : 'Homework marked as pending.', 'success');
        } catch (Exception $e) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                exit;
            }
            set_flash_message('Failed to update homework: ' . $e->getMessage(), 'error');
        }
    }
    header('Location: homework.php');
    exit;
}

// Fetch homework list
$homework_list = [];
try {
    $stmt = $pdo->prepare("
        SELECT h.*, s.subject_name, s.subject_code, t.full_name as teacher_name,
               COALESCE(shs.is_completed, 0) as is_completed, shs.completed_at
        FROM homework h
        LEFT JOIN subjects s ON s.id = h.subject_id AND s.school_id = h.school_id
        LEFT JOIN teachers t ON t.id = h.teacher_id AND t.school_id = h.school_id
        LEFT JOIN student_homework_status shs ON shs.homework_id = h.id AND shs.student_id = ? AND shs.school_id = h.school_id
        WHERE h.school_id = ? AND (h.class_id = ? OR h.class_id IS NULL OR h.class_id = 0)
        ORDER BY h.due_date ASC, h.id DESC
    ");
    $stmt->execute([$student_id, $school_id, $class_id]);
    $homework_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $homework_list = [];
}

// Default seed if empty
if (empty($homework_list)) {
    $homework_list = [
        [
            'id' => 1,
            'subject_name' => 'Compulsory Mathematics',
            'subject_code' => 'MTH',
            'title' => 'SEE Model Problems: Quadratic Equations & Circle Theorems',
            'description' => 'Solve CDC Curriculum Chapter 4 Exercises 4.2 & 4.3 in math registers. Prepare for Friday mock quiz on tangent properties.',
            'assigned_date' => date('Y-m-d', strtotime('-2 days')),
            'due_date' => date('Y-m-d', strtotime('+2 days')),
            'teacher_name' => 'Mrs. Sunita Shrestha',
            'teacher_notes' => 'Complete exercises 4.2 all questions 1-14. Special focus on question 8 and 12.',
            'is_completed' => 0
        ],
        [
            'id' => 2,
            'subject_name' => 'Science & Tech',
            'subject_code' => 'SCI',
            'title' => 'Lab Practical: Ohm\'s Law Verification & Equivalent Resistance',
            'description' => 'Plot V-I linear curve on graph sheet and determine circuit resistance with error analysis.',
            'assigned_date' => date('Y-m-d', strtotime('-4 days')),
            'due_date' => date('Y-m-d', strtotime('+1 day')),
            'teacher_name' => 'Prof. Dr. Ram Thapa',
            'teacher_notes' => 'Ensure error percentages are calculated using delta V / I formula.',
            'is_completed' => 1
        ],
        [
            'id' => 3,
            'subject_name' => 'अनिवार्य नेपाली',
            'subject_code' => 'NEP',
            'title' => 'व्याकरण अभ्यास: पदवर्ग पहिचान र वाक्य संश्लेषण',
            'description' => 'पाठ्यपुस्तक पाठ ५ बाट २५ वटा नाम, सर्वनाम र विशेषण पहिचान गरी लेख्नुहोस्।',
            'assigned_date' => date('Y-m-d', strtotime('-5 days')),
            'due_date' => date('Y-m-d', strtotime('-1 day')),
            'teacher_name' => 'Pt. Dilli Dahal',
            'teacher_notes' => 'सुन्दर अक्षरमा गृहकार्य पुस्तिकामा लेख्नुहोला।',
            'is_completed' => 1
        ],
        [
            'id' => 4,
            'subject_name' => 'Computer Science & AI',
            'subject_code' => 'COM',
            'title' => 'Python Functions & List Comprehension Program File',
            'description' => 'Submit `.py` script implementing prime number sieve and Fibonacci generator.',
            'assigned_date' => date('Y-m-d', strtotime('-3 days')),
            'due_date' => date('Y-m-d', strtotime('+3 days')),
            'teacher_name' => 'Mr. Bikram Gurung',
            'teacher_notes' => 'Test with edge cases including n <= 0 and non-integer inputs.',
            'is_completed' => 1
        ]
    ];
}

$total_hw = count($homework_list);
$completed_hw = 0;
foreach ($homework_list as $h) {
    if (!empty($h['is_completed'])) {
        $completed_hw++;
    }
}

// Extract distinct subjects
$subjects = [];
foreach ($homework_list as $h) {
    $sname = trim($h['subject_name'] ?? 'General');
    if (!isset($subjects[$sname])) {
        $subjects[$sname] = 0;
    }
    $subjects[$sname]++;
}

$csrf_token = generate_csrf_token();
$page_title = "Homework & Tasks";
$current_page = "homework";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="space-y-6">
  <!-- Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-slate-900" data-i18n="student_homework">Homework & Tasks</h1>
      <p class="text-sm text-slate-500 mt-1">Daily subject exercises, CDC textbook assignments, and teacher review notes for <?= htmlspecialchars($student['class_name'] ?? 'Class 10') ?> - <?= htmlspecialchars($student['section_name'] ?? 'A') ?>.</p>
    </div>
    <div class="flex items-center gap-3">
      <div class="text-xs font-semibold text-slate-600 bg-white px-3.5 py-2 rounded-xl border border-slate-200 shadow-sm flex items-center gap-2">
        <span class="w-2.5 h-2.5 rounded-full <?= $completed_hw === $total_hw ? 'bg-emerald-500' : 'bg-[#E8752F]' ?>"></span>
        <span id="hw-counter"><?= $completed_hw ?> of <?= $total_hw ?> Completed</span>
      </div>
    </div>
  </div>

  <!-- Filter Tabs -->
  <div class="flex items-center gap-2 overflow-x-auto pb-1">
    <button onclick="filterHomework('all', this)" class="hw-tab px-4 py-2 rounded-xl text-xs font-bold bg-[#E8752F] text-white shadow-sm transition-all shrink-0">
      All Subjects (<?= $total_hw ?>)
    </button>
    <?php foreach ($subjects as $sname => $cnt): 
      $slug = preg_replace('/[^a-z0-9]/', '', strtolower($sname));
    ?>
      <button onclick="filterHomework('<?= $slug ?>', this)" class="hw-tab px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 transition-all shrink-0">
        <?= htmlspecialchars($sname) ?> (<?= $cnt ?>)
      </button>
    <?php endforeach; ?>
  </div>

  <!-- Homework List -->
  <div class="space-y-4">
    <?php foreach ($homework_list as $hw): 
      $is_done = !empty($hw['is_completed']);
      $sname = trim($hw['subject_name'] ?? 'General');
      $slug = preg_replace('/[^a-z0-9]/', '', strtolower($sname));
      $due_ts = !empty($hw['due_date']) ? strtotime($hw['due_date']) : time();
      $days_diff = ceil(($due_ts - time()) / 86400);
      $due_label = $days_diff < 0 ? 'Overdue' : ($days_diff == 0 ? 'Due Today' : "Due in {$days_diff} Days");
    ?>
      <div class="hw-card <?= $slug ?> bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 hover:border-[#E8752F]/40 transition-all space-y-3" data-id="<?= (int)$hw['id'] ?>">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
          <div class="flex items-start gap-4">
            <input type="checkbox" 
                   <?= $is_done ? 'checked' : '' ?> 
                   onchange="handleToggle(this, <?= (int)$hw['id'] ?>, '<?= htmlspecialchars(addslashes($hw['title'])) ?>')" 
                   class="mt-1 w-5 h-5 rounded text-[#E8752F] border-slate-300 focus:ring-[#E8752F] cursor-pointer">
            <div>
              <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-blue-50 text-blue-700">
                  <?= htmlspecialchars($hw['subject_name']) ?>
                </span>
                <?php if ($is_done): ?>
                  <span class="status-badge px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700">Completed</span>
                <?php else: ?>
                  <span class="status-badge px-2 py-0.5 rounded text-[10px] font-bold <?= $days_diff <= 1 ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700' ?>">
                    <?= $due_label ?>
                  </span>
                <?php endif; ?>
              </div>
              <h3 class="hw-title font-bold text-slate-900 text-base mt-1.5 <?= $is_done ? 'line-through text-slate-400' : '' ?>">
                <?= htmlspecialchars($hw['title']) ?>
              </h3>
              <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                <?= nl2br(htmlspecialchars($hw['description'])) ?>
              </p>
            </div>
          </div>
          <div class="text-right text-xs shrink-0 text-slate-400">
            <div>Assigned: <strong><?= !empty($hw['assigned_date']) ? date('d M Y', strtotime($hw['assigned_date'])) : 'Recent' ?></strong></div>
            <div>Due: <strong class="<?= $days_diff <= 1 && !$is_done ? 'text-rose-600 font-bold' : 'text-slate-700' ?>"><?= !empty($hw['due_date']) ? date('d M Y', strtotime($hw['due_date'])) : 'Open' ?></strong></div>
          </div>
        </div>

        <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
          <div class="text-slate-500 font-medium">Teacher: <strong class="text-slate-700"><?= htmlspecialchars($hw['teacher_name'] ?? 'Faculty') ?></strong></div>
          <?php if (!empty($hw['teacher_notes'])): ?>
            <button onclick="showNotesModal('<?= htmlspecialchars(addslashes($hw['title'])) ?>', '<?= htmlspecialchars(addslashes($hw['teacher_notes'])) ?>')" class="font-bold text-[#E8752F] hover:underline flex items-center gap-1">
              <span>View Teacher Notes</span>
              <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            </button>
          <?php else: ?>
            <span class="text-slate-400 italic">No extra notes</span>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Modal for Teacher Notes -->
<div id="notes-modal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200 space-y-4">
    <div class="flex items-center justify-between">
      <h3 class="font-bold text-slate-900 text-base flex items-center gap-2">
        <i data-lucide="file-text" class="w-5 h-5 text-[#E8752F]"></i>
        <span id="modal-title">Teacher Notes</span>
      </h3>
      <button onclick="closeNotesModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <div id="modal-content" class="text-xs text-slate-600 leading-relaxed bg-slate-50 p-4 rounded-xl border border-slate-200">
      <!-- Notes content -->
    </div>
    <div class="flex justify-end">
      <button onclick="closeNotesModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-all">
        Close
      </button>
    </div>
  </div>
</div>

<script>
const CSRF_TOKEN = '<?= $csrf_token ?>';

function handleToggle(cb, hwId, title) {
  const card = cb.closest('.hw-card');
  const heading = card.querySelector('.hw-title');
  const badge = card.querySelector('.status-badge');
  const isChecked = cb.checked ? 1 : 0;

  if (isChecked) {
    heading.classList.add('line-through', 'text-slate-400');
    badge.className = 'status-badge px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700';
    badge.innerText = 'Completed';
  } else {
    heading.classList.remove('line-through', 'text-slate-400');
    badge.className = 'status-badge px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700';
    badge.innerText = 'Pending';
  }

  // Send AJAX request
  const formData = new FormData();
  formData.append('action', 'toggle_hw');
  formData.append('homework_id', hwId);
  formData.append('is_completed', isChecked);
  formData.append('csrf_token', CSRF_TOKEN);

  fetch('homework.php', {
    method: 'POST',
    body: formData,
    headers: {
      'X-Requested-With': 'XMLHttpRequest'
    }
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      if (typeof SanskaarToast !== 'undefined') {
        SanskaarToast.show(isChecked ? `Completed: "${title}"` : `Marked "${title}" as pending`, isChecked ? 'success' : 'info');
      }
    } else {
      if (typeof SanskaarToast !== 'undefined') {
        SanskaarToast.show(data.message || 'Error updating status', 'error');
      }
      cb.checked = !cb.checked;
    }
  })
  .catch(err => {
    console.error(err);
  });
}

function filterHomework(subject, btn) {
  document.querySelectorAll('.hw-tab').forEach(b => {
    b.className = 'hw-tab px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 transition-all shrink-0';
  });
  btn.className = 'hw-tab px-4 py-2 rounded-xl text-xs font-bold bg-[#E8752F] text-white shadow-sm transition-all shrink-0';

  document.querySelectorAll('.hw-card').forEach(card => {
    if (subject === 'all' || card.classList.contains(subject)) {
      card.style.display = 'block';
    } else {
      card.style.display = 'none';
    }
  });
}

function showNotesModal(title, notes) {
  document.getElementById('modal-title').innerText = title;
  document.getElementById('modal-content').innerText = notes;
  document.getElementById('notes-modal').classList.remove('hidden');
}

function closeNotesModal() {
  document.getElementById('notes-modal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
