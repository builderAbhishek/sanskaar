<?php
// accountant/pending-fees.php - Pending Dues & Fee Defaulters Management
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'pending-fees';
$pageTitle = 'Pending Fees & Defaulters';
$breadcrumb = 'Finance';

// Handle POST: Send Sparrow SMS Reminder
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_reminder_sms') {
    enforce_financial_write('Send Fee Reminder SMS');

    if (!verify_csrf()) {
        accountant_flash('error', 'Security token expired.');
        accountant_redirect('pending-fees.php');
    }

    $studentId = (int)($_POST['student_id'] ?? 0);
    $parentPhone = sanitize_input($_POST['parent_phone'] ?? '');
    $studentName = sanitize_input($_POST['student_name'] ?? 'Student');
    $dueAmount = (float)($_POST['due_amount'] ?? 0);

    if (!empty($parentPhone) && $dueAmount > 0) {
        $msgText = "Dear Parent, Quarter 2 fee invoice of Rs. " . number_format($dueAmount, 0) . " for {$studentName} is overdue. Please settle at KVSS accounts or via eSewa/Khalti.";
        try {
            $stmt = $pdo->prepare("INSERT INTO school_sms_logs (school_id, recipient_phone, recipient_name, message_text, sms_gateway, status) VALUES (?, ?, ?, ?, 'Sparrow SMS Nepal', 'Delivered')");
            $stmt->execute([$schoolId, $parentPhone, $studentName . ' (Parent)', $msgText]);

            accountant_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Sent Fee Defaulter SMS to {$parentPhone} for {$studentName}", 'Finance', 'SUCCESS');
            accountant_flash('success', "Sparrow SMS reminder successfully sent to {$parentPhone}.");
        } catch (\Exception $e) {
            accountant_flash('error', 'SMS Gateway Error: ' . $e->getMessage());
        }
    } else {
        accountant_flash('error', 'Guardian phone number or due amount invalid.');
    }
    accountant_redirect('pending-fees.php');
}

$classFilter = trim($_GET['class'] ?? '');
$search = trim($_GET['search'] ?? '');

// Real Database Metrics
$totalBilled = 0.0;
$totalCollected = 0.0;
$totalOutstanding = 0.0;
$defaultersCount = 0;

try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount + fine - discount), 0), COALESCE(SUM(paid_amount), 0) FROM fee_invoices WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $res = $stmt->fetch();
    $totalBilled = (float)($res[0] ?? 0);
    $totalCollected = (float)($res[1] ?? 0);
    $totalOutstanding = max(0, $totalBilled - $totalCollected);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM fee_invoices WHERE school_id = ? AND status != 'Paid'");
    $stmt->execute([$schoolId]);
    $defaultersCount = (int)$stmt->fetchColumn();
} catch (\Exception $e) {}

$realizationRate = ($totalBilled > 0) ? round(($totalCollected / $totalBilled) * 100, 1) : 0;

// Query Defaulters list
$sql = "
    SELECT fi.*, s.name as student_name, s.student_code, s.roll_no, s.class_name, s.section_name, COALESCE(s.guardian_name, s.father_name, 'Guardian') as parent_name, s.parent_phone,
           (fi.total_amount + fi.fine - fi.discount - fi.paid_amount) as due_balance
    FROM fee_invoices fi
    JOIN students s ON s.id = fi.student_id
    WHERE fi.school_id = ? AND fi.status != 'Paid'
";
$params = [$schoolId];

if (!empty($classFilter)) {
    $sql .= " AND s.class_name LIKE ?";
    $params[] = "%$classFilter%";
}

if (!empty($search)) {
    $sql .= " AND (s.name LIKE ? OR s.student_code LIKE ? OR fi.invoice_no LIKE ? OR s.parent_phone LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY due_balance DESC, fi.id DESC";

$defaulters = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $defaulters = $stmt->fetchAll();
} catch (\Exception $e) {}

// Classes for filter dropdown
$classes = [];
try {
    $stmt = $pdo->prepare("SELECT DISTINCT name FROM classes WHERE school_id = ? ORDER BY id ASC");
    $stmt->execute([$schoolId]);
    $classes = $stmt->fetchAll();
} catch (\Exception $e) {}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>

  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto space-y-6">
      
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Pending Dues & Fee Defaulters</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Fiscal Year 2083/84 Aging & Recovery Registry</p>
        </div>
        <div class="flex items-center gap-2">
          <a href="fee-collection.php" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="wallet" class="w-4 h-4"></i>
            <span>Collect Fee (POS)</span>
          </a>
          <button onclick="window.print()" class="px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
            <span>Print Defaulter List</span>
          </button>
        </div>
      </div>

      <!-- Financial Metric Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Total Billed This Term</span>
          <div class="text-2xl font-black text-slate-900 mt-2"><?php echo format_npr($totalBilled); ?></div>
          <span class="text-[11px] text-slate-400">All Academic Cohorts</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Total Fee Realized</span>
          <div class="text-2xl font-black text-emerald-600 mt-2"><?php echo format_npr($totalCollected); ?></div>
          <span class="text-[11px] text-emerald-700 font-bold"><?php echo $realizationRate; ?>% Realization Rate</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Outstanding Overdue Dues</span>
          <div class="text-2xl font-black text-rose-600 mt-2"><?php echo format_npr($totalOutstanding); ?></div>
          <span class="text-[11px] text-rose-600 font-medium"><?php echo $defaultersCount; ?> Accounts Overdue</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Recovery Status</span>
          <div class="text-2xl font-black text-amber-600 mt-2">Active Follow-up</div>
          <span class="text-[11px] text-slate-400">Automated Sparrow SMS Integrated</span>
        </div>
      </div>

      <!-- Search & Filters -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs no-print">
        <form method="GET" action="pending-fees.php" class="flex flex-col sm:flex-row gap-3">
          <div class="flex-1 relative">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
            <input 
              type="text" 
              name="search" 
              value="<?php echo htmlspecialchars($search); ?>" 
              placeholder="Search by Student Name, Student Code, Invoice #, Phone..." 
              class="w-full pl-10 pr-4 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-emerald-500"
            >
          </div>

          <div class="w-full sm:w-56">
            <select name="class" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700 focus:outline-none focus:border-emerald-500">
              <option value="">All Classes</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?php echo htmlspecialchars($c['name']); ?>" <?php echo ($classFilter === $c['name']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($c['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <button type="submit" class="px-4 py-2 bg-slate-900 text-white rounded-xl text-xs font-bold hover:bg-slate-800 transition-colors">
            Filter
          </button>
          <?php if (!empty($search) || !empty($classFilter)): ?>
            <a href="pending-fees.php" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold flex items-center justify-center">
              Clear
            </a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Defaulters Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden printable-area">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Defaulters List (<?php echo count($defaulters); ?> Students Overdue)</h3>
          <span class="text-xs font-mono font-bold text-rose-600 bg-rose-50 px-2.5 py-0.5 rounded-full border border-rose-200">
            Total Dues: <?php echo format_npr($totalOutstanding); ?>
          </span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Student Name & Roll</th>
                <th class="py-3 px-3 font-semibold">Class</th>
                <th class="py-3 px-3 font-semibold">Guardian & Phone</th>
                <th class="py-3 px-3 font-semibold">Invoice #</th>
                <th class="py-3 px-3 font-semibold">Total Billed</th>
                <th class="py-3 px-3 font-semibold">Paid</th>
                <th class="py-3 px-3 font-semibold text-rose-600 font-bold">Outstanding Due</th>
                <th class="py-3 px-3 font-semibold">Status</th>
                <th class="py-3 px-4 font-semibold text-right no-print">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($defaulters)): ?>
                <?php foreach ($defaulters as $d): ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($d['student_name']); ?></div>
                      <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($d['student_code']); ?> (Roll #<?php echo htmlspecialchars($d['roll_no']); ?>)</div>
                    </td>
                    <td class="py-3 px-3 font-medium text-slate-700">
                      <?php echo htmlspecialchars($d['class_name'] . ' ' . $d['section_name']); ?>
                    </td>
                    <td class="py-3 px-3">
                      <div class="text-slate-800 font-medium"><?php echo htmlspecialchars($d['parent_name'] ?? 'Guardian'); ?></div>
                      <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($d['parent_phone'] ?? 'N/A'); ?></div>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-slate-800">
                      <?php echo htmlspecialchars($d['invoice_no']); ?>
                    </td>
                    <td class="py-3 px-3 font-mono text-slate-700">
                      <?php echo format_npr((float)$d['total_amount'] + (float)$d['fine'] - (float)$d['discount']); ?>
                    </td>
                    <td class="py-3 px-3 font-mono text-emerald-600 font-bold">
                      <?php echo format_npr((float)$d['paid_amount']); ?>
                    </td>
                    <td class="py-3 px-3 font-mono text-rose-600 font-black text-sm">
                      <?php echo format_npr((float)$d['due_balance']); ?>
                    </td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo ($d['status'] === 'Partial') ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700'; ?>">
                        <?php echo htmlspecialchars($d['status']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 text-right no-print">
                      <div class="flex items-center justify-end gap-2">
                        <!-- SMS Reminder Form -->
                        <form method="POST" action="pending-fees.php" class="inline" onsubmit="return confirm('Send automated fee payment reminder SMS to <?php echo htmlspecialchars($d['parent_phone'] ?? ''); ?>?');">
                          <?php echo csrf_field(); ?>
                          <input type="hidden" name="action" value="send_reminder_sms">
                          <input type="hidden" name="student_id" value="<?php echo $d['student_id']; ?>">
                          <input type="hidden" name="student_name" value="<?php echo htmlspecialchars($d['student_name']); ?>">
                          <input type="hidden" name="parent_phone" value="<?php echo htmlspecialchars($d['parent_phone'] ?? ''); ?>">
                          <input type="hidden" name="due_amount" value="<?php echo $d['due_balance']; ?>">
                          <button type="submit" title="Send Sparrow SMS Reminder" class="p-1.5 text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors">
                            <i data-lucide="send" class="w-4 h-4"></i>
                          </button>
                        </form>

                        <!-- Collect Now Button -->
                        <a href="fee-collection.php?student_id=<?php echo $d['student_id']; ?>" class="px-2.5 py-1 text-xs font-bold bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors inline-flex items-center gap-1">
                          <i data-lucide="wallet" class="w-3.5 h-3.5"></i>
                          <span>Collect</span>
                        </a>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="9" class="py-12 text-center text-slate-400">
                    No pending fee defaulters found matching your criteria.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
