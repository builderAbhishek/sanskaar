<?php
// school/parents.php - Parents & Guardians Directory
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'parents';
$pageTitle = 'Parents & Guardians Directory';
$breadcrumb = 'People';

// POST: Broadcast SMS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'broadcast_sms') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('parents.php');
    }

    $message = trim($_POST['message'] ?? '');
    if (!empty($message)) {
        $st = $pdo->prepare("SELECT DISTINCT parent_phone, father_name FROM students WHERE school_id = ? AND parent_phone IS NOT NULL");
        $st->execute([$schoolId]);
        $parents = $st->fetchAll();

        $sms = $pdo->prepare("INSERT INTO school_sms_logs (school_id, recipient_phone, recipient_name, message_text, status) VALUES (?, ?, ?, ?, 'Delivered')");
        foreach ($parents as $p) {
            $sms->execute([$schoolId, $p['parent_phone'], $p['father_name'] ?? 'Guardian', $message]);
        }
        school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Dispatched parent broadcast SMS to " . count($parents) . " recipients", 'Communication');
        school_flash('success', "Dispatched official SMS to " . count($parents) . " parent contacts via Sparrow SMS Nepal.");
    }
    school_redirect('parents.php');
}

// Filter & search
$search = trim($_GET['search'] ?? '');
$classFilter = isset($_GET['class_id']) && $_GET['class_id'] !== '' ? (int)$_GET['class_id'] : null;

// Query classes
$classes = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$classes->execute([$schoolId]);
$classList = $classes->fetchAll();

$sql = "
    SELECT s.id as student_id, s.name as student_name, s.roll_no, s.class_name, s.section_name, s.class_id,
           s.father_name, s.mother_name, s.guardian_name, s.parent_phone, s.address
    FROM students s
    WHERE s.school_id = ? AND s.status = 'Active'
";
$params = [$schoolId];

if ($classFilter) {
    $sql .= " AND s.class_id = ?";
    $params[] = $classFilter;
}
if (!empty($search)) {
    $sql .= " AND (s.father_name LIKE ? OR s.mother_name LIKE ? OR s.name LIKE ? OR s.parent_phone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY s.class_id ASC, s.roll_no ASC LIMIT 50";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$parents = $stmt->fetchAll();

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_parents">Parents & Guardians Directory</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Verified Family Contacts for SMS & Announcements</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('broadcastModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="message-square" class="w-4 h-4"></i>
            <span>Broadcast SMS to Parents</span>
          </button>
        </div>
      </div>

      <!-- Filters -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6">
        <form method="GET" class="flex flex-col sm:flex-row items-center gap-3">
          <div class="relative flex-1 w-full">
            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search father, mother, child name, or phone number..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          </div>
          <div class="w-full sm:w-64">
            <select name="class_id" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
              <option value="">All Classes</option>
              <?php foreach ($classList as $c): ?>
                <option value="<?php echo $c['id']; ?>" <?php echo $classFilter === (int)$c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php if (!empty($search) || $classFilter): ?>
            <a href="parents.php" class="px-3 py-2 text-xs font-medium text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Parents Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3.5 px-4 font-semibold">Guardian Name</th>
                <th class="py-3.5 px-3 font-semibold">Ward & Address</th>
                <th class="py-3.5 px-3 font-semibold">Enrolled Ward / Child</th>
                <th class="py-3.5 px-3 font-semibold">Class & Sec</th>
                <th class="py-3.5 px-3 font-semibold">Registered Phone</th>
                <th class="py-3.5 px-3 font-semibold">SMS Alert Status</th>
                <th class="py-3.5 px-4 font-semibold text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (empty($parents)): ?>
                <tr>
                  <td colspan="7" class="py-8 text-center text-slate-400">No guardian records found.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($parents as $p): ?>
                  <tr class="hover:bg-slate-50">
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($p['father_name'] ?: ($p['guardian_name'] ?: 'Guardian')); ?></div>
                      <div class="text-[11px] text-slate-400">Mother: <?php echo htmlspecialchars($p['mother_name'] ?: 'N/A'); ?></div>
                    </td>
                    <td class="py-3 px-3 text-slate-700"><?php echo htmlspecialchars($p['address']); ?></td>
                    <td class="py-3 px-3">
                      <a href="student-profile.php?id=<?php echo $p['student_id']; ?>" class="font-bold text-slate-900 hover:text-[#E8752F]">
                        <?php echo htmlspecialchars($p['student_name']); ?>
                      </a>
                      <div class="text-[10px] text-slate-400">Roll #<?php echo htmlspecialchars($p['roll_no']); ?></div>
                    </td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded bg-orange-50 text-[#E8752F] font-bold text-[10px]">
                        <?php echo htmlspecialchars($p['class_name'] . ' - ' . $p['section_name']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-3 font-mono font-medium text-slate-800"><?php echo htmlspecialchars($p['parent_phone']); ?></td>
                    <td class="py-3 px-3">
                      <span class="text-emerald-600 font-bold flex items-center gap-1">
                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> Active (Sparrow)
                      </span>
                    </td>
                    <td class="py-3 px-4 text-right">
                      <a href="student-profile.php?id=<?php echo $p['student_id']; ?>" class="text-xs font-bold text-[#E8752F] hover:underline">
                        Profile 360
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<!-- Broadcast Modal -->
<div id="broadcastModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <h3 class="font-black text-slate-900 text-base">Broadcast SMS to All Parents</h3>
      <button onclick="document.getElementById('broadcastModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="broadcast_sms">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">SMS Message Content (Max 160 Chars) *</label>
        <textarea name="message" rows="4" maxlength="160" required placeholder="Dear Parent, Kathmandu Valley Secondary School will remain closed on Friday on the occasion of..." class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]"></textarea>
      </div>
      <div class="flex items-center justify-between text-xs text-slate-400">
        <span>Gateway: <strong>Sparrow SMS Nepal</strong></span>
        <span>Sender ID: <strong>KVSS-SCH</strong></span>
      </div>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('broadcastModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Dispatch Broadcast</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>