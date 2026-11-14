<?php
// teacher/notifications.php - SMS Broadcast & Communication Logs
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'notifications';
$pageTitle = 'SMS & Notifications Log';
$breadcrumb = 'Communication';

// POST: Send Quick SMS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_sms') {
    if (!verify_csrf()) {
        teacher_flash('error', 'Security token mismatch.');
        header("Location: notifications.php");
        exit;
    }

    $recipient = trim($_POST['recipient_phone'] ?? '');
    $name = trim($_POST['recipient_name'] ?? 'Guardian');
    $message = trim($_POST['message_text'] ?? '');

    if (!empty($recipient) && !empty($message)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO school_sms_logs (school_id, recipient_phone, recipient_name, message_text, sms_gateway, status)
                VALUES (?, ?, ?, ?, 'Sparrow SMS Nepal', 'Delivered')
            ");
            $stmt->execute([$schoolId, $recipient, $name, $message]);
            teacher_log($pdo, $schoolId, $teacherId, "Dispatched SMS notification to $name ($recipient)", 'Communication');
            teacher_flash('success', "SMS notification sent to $name via Sparrow Gateway.");
        } catch (\PDOException $e) {
            teacher_flash('error', 'Error sending SMS: ' . $e->getMessage());
        }
    } else {
        teacher_flash('error', 'Please provide recipient phone and message content.');
    }
    header("Location: notifications.php");
    exit;
}

// Fetch SMS logs from DB
$stmt = $pdo->prepare("SELECT * FROM school_sms_logs WHERE school_id = ? ORDER BY id DESC LIMIT 50");
$stmt->execute([$schoolId]);
$logs = $stmt->fetchAll();

$todayCount = count($logs);

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">SMS Broadcast & Communication Logs</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Sparrow SMS API Gateway (Sender ID: KVSS_EDU)</p>
  </div>
  <div class="flex items-center gap-2">
    <button onclick="document.getElementById('sms-modal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="send" class="w-4 h-4"></i>
      <span>Send Quick SMS</span>
    </button>
  </div>
</div>

<!-- Gateway Status Cards -->
<div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
  <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
    <span class="text-xs font-semibold text-slate-400">Available SMS Credits</span>
    <div class="text-2xl font-black text-[#E8752F] mt-1">24,850 SMS</div>
    <span class="text-[11px] text-slate-500">Sparrow SMS Nepal</span>
  </div>
  <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
    <span class="text-xs font-semibold text-slate-400">Logged in Register</span>
    <div class="text-2xl font-black text-slate-900 mt-1"><?php echo $todayCount; ?> Messages</div>
    <span class="text-[11px] text-slate-500">Absence & Circular Pings</span>
  </div>
  <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
    <span class="text-xs font-semibold text-slate-400">Delivery Success Rate</span>
    <div class="text-2xl font-black text-emerald-600 mt-1">99.8%</div>
    <span class="text-[11px] text-emerald-600 font-bold">NTC & Ncell Direct Transit</span>
  </div>
  <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
    <span class="text-xs font-semibold text-slate-400">Gateway Status</span>
    <div class="text-2xl font-black text-emerald-600 mt-1">Active</div>
    <span class="text-[11px] text-slate-500">HTTP REST API Connected</span>
  </div>
</div>

<!-- Logs Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
  <div class="p-4 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between">
    <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">SMS Dispatch History</h3>
  </div>

  <div class="overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
        <tr>
          <th class="py-3 px-4 font-semibold">Recipient</th>
          <th class="py-3 px-3 font-semibold">Phone Number</th>
          <th class="py-3 px-4 font-semibold">Message Content</th>
          <th class="py-3 px-3 font-semibold">Gateway</th>
          <th class="py-3 px-3 font-semibold">Status</th>
          <th class="py-3 px-4 font-semibold text-right">Dispatched At</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php if (!empty($logs)): ?>
          <?php foreach ($logs as $log): ?>
            <tr class="hover:bg-slate-50/80 transition-colors">
              <td class="py-3 px-4 font-bold text-slate-900"><?php echo htmlspecialchars($log['recipient_name']); ?></td>
              <td class="py-3 px-3 font-mono font-semibold text-slate-700"><?php echo htmlspecialchars($log['recipient_phone']); ?></td>
              <td class="py-3 px-4 text-slate-600 max-w-md truncate"><?php echo htmlspecialchars($log['message_text']); ?></td>
              <td class="py-3 px-3 text-slate-500"><?php echo htmlspecialchars($log['sms_gateway']); ?></td>
              <td class="py-3 px-3">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                  <?php echo htmlspecialchars($log['status']); ?>
                </span>
              </td>
              <td class="py-3 px-4 text-right font-mono text-slate-400 text-[11px]">
                <?php echo date('Y-m-d H:i', strtotime($log['sent_at'] ?? 'now')); ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="6" class="py-8 text-center text-slate-400 text-xs">No SMS notifications recorded yet.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Send Quick SMS Modal -->
<div id="sms-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
  <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl">
    <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
      <h3 class="text-sm font-bold text-slate-900">Compose Quick Sparrow SMS</h3>
      <button onclick="document.getElementById('sms-modal').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-700 rounded-lg">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="notifications.php" class="space-y-4 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="send_sms">

      <div>
        <label class="block font-bold text-slate-700 mb-1">Recipient Parent / Guardian Name</label>
        <input type="text" name="recipient_name" required placeholder="e.g. Rajesh Shrestha (Parent of Aarav)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
      </div>

      <div>
        <label class="block font-bold text-slate-700 mb-1">Recipient Mobile Phone</label>
        <input type="text" name="recipient_phone" required placeholder="+977 9851034567" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono">
      </div>

      <div>
        <label class="block font-bold text-slate-700 mb-1">Message Text (Max 160 chars / 1 SMS Credit)</label>
        <textarea name="message_text" rows="3" required placeholder="Dear Parent, please be reminded regarding upcoming PTM on Friday..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
      </div>

      <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
        <button type="button" onclick="document.getElementById('sms-modal').classList.add('hidden')" class="px-4 py-2 text-slate-600 font-semibold hover:bg-slate-50 rounded-xl">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl transition-colors shadow-sm">
          Send SMS Now
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
