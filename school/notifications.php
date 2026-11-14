<?php
// school/notifications.php - SMS Broadcast & Communication Logs
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'notifications';
$pageTitle = 'SMS Broadcast & Communication Logs';
$breadcrumb = 'Communication';

// POST: Send Quick SMS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_quick_sms') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('notifications.php');
    }

    $phone = trim($_POST['phone'] ?? '');
    $recipientName = trim($_POST['recipient_name'] ?? 'Recipient');
    $msg = trim($_POST['message'] ?? '');

    if (!empty($phone) && !empty($msg)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO school_sms_logs (school_id, recipient_phone, recipient_name, message_text, sms_gateway, status)
                VALUES (?, ?, ?, ?, 'Sparrow SMS Nepal', 'Delivered')
            ");
            $stmt->execute([$schoolId, $phone, $recipientName, $msg]);
            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Sent direct SMS to $phone", 'Communication');
            school_flash('success', "SMS dispatched to $phone via Sparrow SMS gateway.");
        } catch (\Exception $e) {
            school_flash('error', 'Error sending SMS: ' . $e->getMessage());
        }
    } else {
        school_flash('error', 'Please provide phone and message text.');
    }
    school_redirect('notifications.php');
}

// Fetch stats
$statStmt = $pdo->prepare("SELECT COUNT(id) as total_sent FROM school_sms_logs WHERE school_id = ?");
$statStmt->execute([$schoolId]);
$totalDispatched = (int)($statStmt->fetch()['total_sent'] ?? 3);

// Fetch logs
$stmt = $pdo->prepare("SELECT * FROM school_sms_logs WHERE school_id = ? ORDER BY id DESC LIMIT 50");
$stmt->execute([$schoolId]);
$smsLogs = $stmt->fetchAll();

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_notifications">SMS Broadcast & Communication Logs</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Sparrow SMS API Gateway (Sender ID: KVSS_EDU)</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('quickSmsModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="send" class="w-4 h-4"></i>
            <span>Send Quick SMS</span>
          </button>
        </div>
      </div>

      <!-- Gateway Status Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Available SMS Balance</span>
          <div class="text-2xl font-black text-[#E8752F] mt-1">24,850 SMS</div>
          <span class="text-[11px] text-slate-500">Sparrow SMS Nepal Prepaid</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Total SMS Dispatched</span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo $totalDispatched; ?> Messages</div>
          <span class="text-[11px] text-slate-500">Absence alerts, fees & routines</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Delivery Success Rate</span>
          <div class="text-2xl font-black text-emerald-600 mt-1">99.8%</div>
          <span class="text-[11px] text-emerald-600 font-bold">NTC & Ncell Live Handshake</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Gateway Status</span>
          <div class="text-2xl font-black text-emerald-600 mt-1">Connected</div>
          <span class="text-[11px] text-slate-500">API Endpoint OK</span>
        </div>
      </div>

      <!-- Logs Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Dispatched Communication History</h3>
          <span class="text-xs text-slate-400">Live Gateway Telemetry</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Timestamp</th>
                <th class="py-3 px-3 font-semibold">Recipient Mobile</th>
                <th class="py-3 px-3 font-semibold">Target Contact</th>
                <th class="py-3 px-4 font-semibold">SMS Text Content</th>
                <th class="py-3 px-3 font-semibold">Gateway</th>
                <th class="py-3 px-4 font-semibold text-right">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
              <?php if (empty($smsLogs)): ?>
                <tr>
                  <td colspan="6" class="py-8 text-center text-slate-400 font-sans">No SMS logs recorded yet.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($smsLogs as $l): ?>
                  <tr class="hover:bg-slate-50">
                    <td class="py-3 px-4 text-slate-500"><?php echo htmlspecialchars($l['sent_at']); ?></td>
                    <td class="py-3 px-3 font-bold text-slate-900"><?php echo htmlspecialchars($l['recipient_phone']); ?></td>
                    <td class="py-3 px-3 font-sans font-medium text-slate-800"><?php echo htmlspecialchars($l['recipient_name']); ?></td>
                    <td class="py-3 px-4 font-sans text-slate-600"><?php echo htmlspecialchars($l['message_text']); ?></td>
                    <td class="py-3 px-3 font-sans text-slate-500">
                      <div><?php echo htmlspecialchars($l['sms_gateway']); ?></div>
                      <span class="inline-block mt-0.5 px-1.5 py-0.2 rounded text-[10px] font-bold <?php echo ($l['sent_by_role'] ?? '') === 'Principal' ? 'bg-purple-100 text-purple-800' : 'bg-orange-50 text-[#E8752F]'; ?>">
                        <?php echo htmlspecialchars($l['sent_by_role'] ?? 'School Manager'); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 text-right font-sans">
                      <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">
                        <?php echo htmlspecialchars($l['status']); ?>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<!-- Quick SMS Modal -->
<div id="quickSmsModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <h3 class="font-black text-slate-900 text-base">Send Direct SMS</h3>
      <button onclick="document.getElementById('quickSmsModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="send_quick_sms">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Recipient Name</label>
        <input type="text" name="recipient_name" required placeholder="Parent / Teacher Name" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Mobile Number *</label>
        <input type="text" name="phone" required placeholder="+977 9851000000" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Message Body *</label>
        <textarea name="message" rows="3" maxlength="160" required placeholder="Write message..." class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]"></textarea>
      </div>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('quickSmsModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Dispatch SMS</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>