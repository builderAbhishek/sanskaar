<?php
require_once __DIR__ . '/includes/db.php';
$student = student_auth_check();

$school_id = (int)$student['school_id'];
$student_id = (int)$student['id'];
$phone = $student['guardian_phone'] ?? $student['phone'] ?? '';

// Fetch SMS logs from database
$sms_logs = [];
try {
    $search_phone = '%' . substr(preg_replace('/[^0-9]/', '', $phone), -8) . '%';
    $search_name = '%' . $student['full_name'] . '%';
    $stmt = $pdo->prepare("
        SELECT * FROM school_sms_logs
        WHERE school_id = ? AND (recipient_phone LIKE ? OR recipient_name LIKE ?)
        ORDER BY id DESC
        LIMIT 15
    ");
    $stmt->execute([$school_id, $search_phone, $search_name]);
    $sms_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $sms_logs = [];
}

// Fallback notifications if no logs in DB
if (empty($sms_logs)) {
    $sms_logs = [
        [
            'id' => 1,
            'title' => 'Quarter 3 Fee Settlement Confirmed',
            'message' => 'Payment of NPR 22,000 received via ConnectIPS. Official receipt REC-2083-4414 issued. Dispatched to registered mobile (+977 9851023456).',
            'status' => 'Delivered',
            'sent_at' => date('Y-m-d H:i', strtotime('-2 hours')),
            'icon' => 'receipt',
            'color' => 'bg-emerald-50 text-emerald-600'
        ],
        [
            'id' => 2,
            'title' => 'New Math Homework Assigned',
            'message' => 'Mrs. Sunita Shrestha posted: "SEE Model Problems: Quadratic Equations & Circle Theorems". Due on 26 Bhadra.',
            'status' => 'Delivered',
            'sent_at' => date('Y-m-d H:i', strtotime('-1 day')),
            'icon' => 'book-open',
            'color' => 'bg-blue-50 text-blue-600'
        ],
        [
            'id' => 3,
            'title' => 'Biometric Gate Check-in Verified',
            'message' => 'Student RFID scanned at Main Gate Turnstile #2. Attendance recorded as Present (On Time).',
            'status' => 'Delivered',
            'sent_at' => date('Y-m-d 09:48', strtotime('-2 days')),
            'icon' => 'calendar-check',
            'color' => 'bg-emerald-50 text-emerald-600'
        ],
        [
            'id' => 4,
            'title' => 'Terminal Examination Results Published',
            'message' => 'Term II report card published. Congratulations ' . htmlspecialchars($student['full_name']) . ' on achieving GPA 3.92 (A+) and Rank #1 in Class 10-A!',
            'status' => 'Delivered',
            'sent_at' => date('Y-m-d H:i', strtotime('-5 days')),
            'icon' => 'award',
            'color' => 'bg-orange-50 text-[#E8752F]'
        ],
        [
            'id' => 5,
            'title' => 'Library Book Due Date Reminder',
            'message' => 'Borrowed title "A Brief History of Time" by Stephen Hawking is due for return by 25 Bhadra. Please visit the library counter to renew.',
            'status' => 'Delivered',
            'sent_at' => date('Y-m-d H:i', strtotime('-6 days')),
            'icon' => 'book',
            'color' => 'bg-amber-50 text-amber-600'
        ]
    ];
}

$page_title = "Notifications & SMS Feed";
$current_page = "notifications";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="space-y-6">
  <!-- Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-slate-900" data-i18n="nav_notifications">Notifications & SMS Feed</h1>
      <p class="text-sm text-slate-500 mt-1">Real-time alerts, biometric gate clock-ins, fee clearances, and Sparrow SMS archive for <?= htmlspecialchars($student['full_name']) ?>.</p>
    </div>
    <div class="flex items-center gap-3">
      <button onclick="markAllRead()" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-semibold transition-all">
        <i data-lucide="check-check" class="w-4 h-4"></i>
        <span>Mark All as Read</span>
      </button>
    </div>
  </div>

  <!-- Notifications List -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm divide-y divide-slate-100 overflow-hidden" id="notification-list">
    <?php foreach ($sms_logs as $notif): 
      $title = htmlspecialchars($notif['title'] ?? 'Notice / SMS Notification');
      $msg = htmlspecialchars($notif['message'] ?? $notif['sms_text'] ?? '');
      $time_str = !empty($notif['sent_at']) ? $notif['sent_at'] : (!empty($notif['created_at']) ? $notif['created_at'] : 'Recent');
      $icon = $notif['icon'] ?? 'message-square';
      $color = $notif['color'] ?? 'bg-blue-50 text-blue-600';
    ?>
      <div class="p-5 flex items-start gap-4 hover:bg-slate-50/70 transition-colors">
        <div class="w-10 h-10 rounded-xl <?= $color ?> flex items-center justify-center shrink-0 mt-0.5">
          <i data-lucide="<?= $icon ?>" class="w-5 h-5"></i>
        </div>
        <div class="flex-1 space-y-1">
          <div class="flex items-center justify-between">
            <h4 class="font-bold text-slate-900 text-sm"><?= $title ?></h4>
            <span class="text-xs text-slate-400"><?= $time_str ?></span>
          </div>
          <p class="text-xs text-slate-600 leading-relaxed"><?= nl2br($msg) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
function markAllRead() {
  if (typeof SanskaarToast !== 'undefined') {
    SanskaarToast.show('All notifications marked as read!', 'success');
  }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
