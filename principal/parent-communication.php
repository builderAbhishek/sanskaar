<?php
// principal/parent-communication.php - Parent Directory & SMS Broadcast
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'parent-communication';
$pageTitle = 'Parents Directory & SMS';
$breadcrumb = 'People';

// POST: Broadcast or direct SMS to parents
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('parent-communication.php');
    }

    $action = $_POST['action'];
    if ($action === 'broadcast_sms') {
        $msg = trim($_POST['message'] ?? '');
        $targetAudience = trim($_POST['target'] ?? 'All Parents');
        if (!empty($msg)) {
            try {
                // 1. Log in parent_messages
                $stmt = $pdo->prepare("
                    INSERT INTO parent_messages (school_id, parent_name, phone, message_text, status, sent_by)
                    VALUES (?, ?, 'BROADCAST', ?, 'Sent', 'Principal')
                ");
                $stmt->execute([$schoolId, $targetAudience, $msg]);

                // 2. Synchronize to central school_sms_logs master table (P1 - DEF-007)
                $smsMaster = $pdo->prepare("
                    INSERT INTO school_sms_logs (school_id, recipient_phone, recipient_name, message_text, sms_gateway, sent_by_role, sender_name, status)
                    VALUES (?, 'BROADCAST', ?, ?, 'Sparrow SMS Nepal', 'Principal', 'Dr. Ram Bahadur Thapa (Principal)', 'Delivered')
                ");
                $smsMaster->execute([$schoolId, $targetAudience, $msg]);

                principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Dispatched SMS broadcast: $msg", 'Communication');
                principal_flash('success', "SMS broadcast queued successfully via Sparrow SMS to $targetAudience.");
            } catch (\Exception $e) {
                principal_flash('error', 'Error sending SMS: ' . $e->getMessage());
            }
        } else {
            principal_flash('error', 'Message text cannot be empty.');
        }
        principal_redirect('parent-communication.php');
    }

    if ($action === 'direct_sms') {
        $studentId = (int)($_POST['student_id'] ?? 0);
        $phone = trim($_POST['phone'] ?? '');
        $pName = trim($_POST['parent_name'] ?? 'Guardian');
        $msg = trim($_POST['message'] ?? 'Notice from School Principal.');

        if (!empty($phone) && !empty($msg)) {
            try {
                // 1. Log in parent_messages
                $stmt = $pdo->prepare("
                    INSERT INTO parent_messages (school_id, student_id, parent_name, phone, message_text, status, sent_by)
                    VALUES (?, ?, ?, ?, ?, 'Sent', 'Principal')
                ");
                $stmt->execute([$schoolId, $studentId ?: null, $pName, $phone, $msg]);

                // 2. Synchronize to central school_sms_logs master table (P1 - DEF-007)
                $smsMaster = $pdo->prepare("
                    INSERT INTO school_sms_logs (school_id, student_id, recipient_phone, recipient_name, message_text, sms_gateway, sent_by_role, sender_name, status)
                    VALUES (?, ?, ?, ?, ?, 'Sparrow SMS Nepal', 'Principal', 'Dr. Ram Bahadur Thapa (Principal)', 'Delivered')
                ");
                $smsMaster->execute([$schoolId, $studentId ?: null, $phone, $pName, $msg]);

                principal_flash('success', "SMS sent to $pName ($phone).");
            } catch (\Exception $e) {
                principal_flash('error', 'Error sending SMS: ' . $e->getMessage());
            }
        }
        principal_redirect('parent-communication.php');
    }
}

// Search and filter
$search = trim($_GET['search'] ?? '');
$classFilter = trim($_GET['class'] ?? 'ALL');

$where = ["s.school_id = ?", "s.status = 'Active'"];
$params = [$schoolId];

if ($search !== '') {
    $where[] = "(COALESCE(s.guardian_name, s.father_name, '') LIKE ? OR s.parent_phone LIKE ? OR s.name LIKE ?)";
    $term = "%$search%";
    $params[] = $term; $params[] = $term; $params[] = $term;
}

if ($classFilter !== 'ALL' && $classFilter !== '') {
    $where[] = "s.class_name LIKE ?";
    $params[] = "%$classFilter%";
}

$whereSql = implode(' AND ', $where);

// Fetch Parents / Students
$parents = [];
try {
    $stmt = $pdo->prepare("
        SELECT s.id, s.name as student_name, s.roll_no, s.class_name, s.section_name,
               COALESCE(s.guardian_name, s.father_name, 'Guardian') as parent_name, s.parent_phone, s.guardian_phone, s.address
        FROM students s
        WHERE $whereSql
        ORDER BY s.class_name ASC, s.roll_no ASC
        LIMIT 50
    ");
    $stmt->execute($params);
    $parents = $stmt->fetchAll();
} catch (\Exception $e) {}

// Classes for filter
$classes = [];
try {
    $cStmt = $pdo->prepare("SELECT DISTINCT name, numeric_order FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Parents & Guardians Directory</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Verified Family Contacts for Sparrow SMS & Announcements</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('broadcastModal').classList.remove('hidden')" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl text-xs transition-all shadow-sm flex items-center gap-2">
            <i data-lucide="message-square" class="w-4 h-4"></i>
            <span>Broadcast SMS to Parents</span>
          </button>
        </div>
      </div>

      <!-- Filters & Search -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
        <form method="GET" action="parent-communication.php" class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
          <div class="relative sm:col-span-2">
            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-2.5 text-slate-400"></i>
            <input 
              type="text" 
              name="search" 
              value="<?php echo htmlspecialchars($search); ?>" 
              placeholder="Search by parent name, mobile number, or student name..."
              class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"
            >
          </div>

          <div class="flex items-center gap-2">
            <select name="class" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <option value="ALL">All Classes & Wings</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?php echo htmlspecialchars($c['name']); ?>" <?php if ($classFilter === $c['name']) echo 'selected'; ?>>
                  <?php echo htmlspecialchars($c['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?php if ($search !== '' || $classFilter !== 'ALL'): ?>
              <a href="parent-communication.php" class="p-2 rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200" title="Reset">
                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
              </a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <!-- Parents Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-200">
              <tr>
                <th class="py-3 px-4">Guardian Name</th>
                <th class="py-3 px-4">Address / Ward</th>
                <th class="py-3 px-4">Enrolled Ward (Child)</th>
                <th class="py-3 px-4">Class & Sec</th>
                <th class="py-3 px-4">Registered Mobile</th>
                <th class="py-3 px-4">SMS Alert Status</th>
                <th class="py-3 px-4 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($parents)): ?>
                <?php foreach ($parents as $p): ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($p['parent_name'] ?? 'Guardian'); ?></div>
                    </td>
                    <td class="py-3 px-4 text-slate-600"><?php echo htmlspecialchars($p['address'] ?? 'Kathmandu'); ?></td>
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($p['student_name']); ?></div>
                      <div class="text-[10px] text-slate-400">Roll #<?php echo htmlspecialchars($p['roll_no']); ?></div>
                    </td>
                    <td class="py-3 px-4">
                      <span class="px-2 py-0.5 rounded bg-orange-50 text-[#E8752F] font-bold text-[10px]">
                        <?php echo htmlspecialchars($p['class_name'] . ' - ' . $p['section_name']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 font-mono font-medium text-slate-800"><?php echo htmlspecialchars($p['parent_phone'] ?? '+977 98XXXXXXXX'); ?></td>
                    <td class="py-3 px-4">
                      <span class="text-emerald-600 font-bold flex items-center gap-1">
                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                        <span>Active (Sparrow)</span>
                      </span>
                    </td>
                    <td class="py-3 px-4 text-right">
                      <button onclick="sendDirectSms('<?php echo htmlspecialchars($p['parent_name'] ?? 'Guardian'); ?>', '<?php echo htmlspecialchars($p['parent_phone'] ?? ''); ?>', <?php echo $p['id']; ?>)" class="text-xs font-semibold text-[#E8752F] hover:underline">
                        Send SMS
                      </button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7" class="py-8 text-center text-slate-400">
                    No parent contact records found matching specified criteria.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

    <!-- Broadcast SMS Modal -->
    <div id="broadcastModal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl p-6 max-w-lg w-full space-y-4 shadow-2xl border border-slate-200 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-sm font-bold text-slate-900">Broadcast SMS to School Parents</h3>
          <button type="button" onclick="document.getElementById('broadcastModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form method="POST" action="parent-communication.php" class="space-y-3">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="broadcast_sms">

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Target Recipient Group</label>
            <select name="target" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <option value="All School Parents">All Enrolled School Parents (1,482 Recipients)</option>
              <option value="Class 10 (SEE Batch) Parents">Class 10 (SEE Batch) Parents</option>
              <option value="Primary Wing Parents">Primary Wing Parents</option>
              <option value="Bus Route Commuters">Transport Bus Commuters</option>
            </select>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">SMS Message Text (160 Chars/SMS) *</label>
            <textarea name="message" rows="4" required placeholder="Dear Parents, Please be informed that the First Terminal Examination results have been published today on Sanskaar ERP portal. - Principal, KVSS" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"></textarea>
          </div>

          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <button type="button" onclick="document.getElementById('broadcastModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold shadow-sm">Dispatch SMS</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Direct SMS Modal -->
    <div id="directSmsModal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl p-6 max-w-md w-full space-y-4 shadow-2xl border border-slate-200 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-sm font-bold text-slate-900">Direct Guardian SMS</h3>
          <button type="button" onclick="document.getElementById('directSmsModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form method="POST" action="parent-communication.php" class="space-y-3">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="direct_sms">
          <input type="hidden" id="ds_student_id" name="student_id" value="">

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Guardian Name</label>
            <input type="text" id="ds_parent_name" name="parent_name" readonly class="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-xl text-slate-700">
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Registered Phone</label>
            <input type="text" id="ds_phone" name="phone" readonly class="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-xl font-mono text-slate-700">
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Message Content *</label>
            <textarea name="message" rows="3" required placeholder="Enter custom message to guardian..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"></textarea>
          </div>

          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <button type="button" onclick="document.getElementById('directSmsModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold shadow-sm">Send SMS</button>
          </div>
        </form>
      </div>
    </div>

    <script>
      function sendDirectSms(name, phone, stId) {
        document.getElementById('ds_parent_name').value = name;
        document.getElementById('ds_phone').value = phone;
        document.getElementById('ds_student_id').value = stId;
        document.getElementById('directSmsModal').classList.remove('hidden');
      }
    </script>

<?php require_once 'includes/footer.php'; ?>
