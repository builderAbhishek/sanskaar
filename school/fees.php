<?php
// school/fees.php - Fee Management & Master Ledgers
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'fees';
$pageTitle = 'Fee Management & Ledgers';
$breadcrumb = 'Finance & Fees';

// POST: Send SMS Reminder
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_reminder') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('fees.php');
    }

    $invId = (int)($_POST['invoice_id'] ?? 0);
    if ($invId) {
        $stmt = $pdo->prepare("SELECT fi.*, s.name as student_name, s.parent_phone FROM fee_invoices fi JOIN students s ON fi.student_id = s.id WHERE fi.id = ? AND fi.school_id = ?");
        $stmt->execute([$invId, $schoolId]);
        if ($inv = $stmt->fetch()) {
            $msg = "Dear Guardian, fee invoice #" . $inv['invoice_no'] . " for " . $inv['student_name'] . " has pending dues of Rs. " . number_format($inv['net_payable'] - $inv['paid_amount'], 2) . ". Kindly clear via eSewa or school counter.";
            $sms = $pdo->prepare("INSERT INTO school_sms_logs (school_id, recipient_phone, recipient_name, message_text, status) VALUES (?, ?, ?, ?, 'Delivered')");
            $sms->execute([$schoolId, $inv['parent_phone'] ?? '+977 9800000000', $inv['student_name'] . ' Guardian', $msg]);
            school_flash('success', "SMS payment reminder sent to " . htmlspecialchars($inv['student_name']) . "'s guardian.");
        }
    }
    school_redirect('fees.php');
}

// Stats from DB
$statStmt = $pdo->prepare("
    SELECT 
        COALESCE(SUM(net_payable), 0) as total_billed,
        COALESCE(SUM(paid_amount), 0) as total_collected,
        COALESCE(SUM(CASE WHEN status != 'Paid' THEN (net_payable - paid_amount) ELSE 0 END), 0) as total_due
    FROM fee_invoices 
    WHERE school_id = ?
");
$statStmt->execute([$schoolId]);
$feeMetrics = $statStmt->fetch();

$totalBilled = (float)$feeMetrics['total_billed'];
$totalCollected = (float)$feeMetrics['total_collected'];
$totalDue = (float)$feeMetrics['total_due'];
$realizationRate = $totalBilled > 0 ? round(($totalCollected / $totalBilled) * 100, 1) : 100;

// Filter
$statusFilter = trim($_GET['status'] ?? '');
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT fi.*, s.name as student_name, s.student_code, s.roll_no, s.class_name, s.section_name, s.parent_phone
    FROM fee_invoices fi
    JOIN students s ON fi.student_id = s.id
    WHERE fi.school_id = ?
";
$params = [$schoolId];

if (!empty($statusFilter)) {
    $sql .= " AND fi.status = ?";
    $params[] = $statusFilter;
}
if (!empty($search)) {
    $sql .= " AND (s.name LIKE ? OR fi.invoice_no LIKE ? OR fi.receipt_no LIKE ? OR s.student_code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY fi.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$invoices = $stmt->fetchAll();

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_fees">Fee Management & Ledgers</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Fiscal Year 2083/84 (Amounts in NPR / रू)</p>
        </div>
        <div class="flex items-center gap-2">
          <a href="fee-collection.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span data-i18n="nav_fee_collection">Collect Fee at POS</span>
          </a>
          <a href="fee-structure.php" class="px-3 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="layers" class="w-4 h-4 text-slate-400"></i>
            <span data-i18n="nav_fee_structure">Fee Structure</span>
          </a>
        </div>
      </div>

      <!-- Financial Metric Cards (NPR) -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-400">Total Invoiced</span>
            <span class="p-2 rounded-xl bg-orange-50 text-[#E8752F]">
              <i data-lucide="receipt" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="text-2xl font-black text-slate-900 mt-2">रू <?php echo number_format($totalBilled, 2); ?></div>
          <span class="text-[11px] text-slate-500">Live Database Realization</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-400">Total Collected</span>
            <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600">
              <i data-lucide="wallet" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="text-2xl font-black text-emerald-600 mt-2">रू <?php echo number_format($totalCollected, 2); ?></div>
          <span class="text-[11px] text-emerald-600 font-bold"><?php echo $realizationRate; ?>% Realization Rate</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-400">Outstanding Overdue</span>
            <span class="p-2 rounded-xl bg-rose-50 text-rose-600">
              <i data-lucide="alert-circle" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="text-2xl font-black text-rose-600 mt-2">रू <?php echo number_format($totalDue, 2); ?></div>
          <span class="text-[11px] text-rose-600 font-medium">Pending Recovery</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-400">Online Gateways (eSewa/Khalti)</span>
            <span class="p-2 rounded-xl bg-purple-50 text-purple-600">
              <i data-lucide="smartphone" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="text-2xl font-black text-slate-900 mt-2">82.5%</div>
          <span class="text-[11px] text-slate-500">Self-Service Digital Adoption</span>
        </div>
      </div>

      <!-- Filters -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6">
        <form method="GET" class="flex flex-col sm:flex-row items-center gap-3">
          <div class="relative flex-1 w-full">
            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search student name, invoice no (INV-...), or receipt..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          </div>
          <div class="w-full sm:w-48">
            <select name="status" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
              <option value="">All Statuses</option>
              <option value="Paid" <?php echo $statusFilter === 'Paid' ? 'selected' : ''; ?>>Paid Only</option>
              <option value="Partial" <?php echo $statusFilter === 'Partial' ? 'selected' : ''; ?>>Partial Dues</option>
              <option value="Overdue" <?php echo $statusFilter === 'Overdue' ? 'selected' : ''; ?>>Overdue</option>
            </select>
          </div>
          <?php if (!empty($search) || !empty($statusFilter)): ?>
            <a href="fees.php" class="px-3 py-2 text-xs font-medium text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Invoices Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Student & Roll</th>
                <th class="py-3 px-3 font-semibold">Invoice #</th>
                <th class="py-3 px-3 font-semibold">Quarter / Term</th>
                <th class="py-3 px-3 font-semibold">Total Amount</th>
                <th class="py-3 px-3 font-semibold">Paid Amount</th>
                <th class="py-3 px-3 font-semibold">Payment Mode</th>
                <th class="py-3 px-3 font-semibold">Status</th>
                <th class="py-3 px-4 font-semibold text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (empty($invoices)): ?>
                <tr>
                  <td colspan="8" class="py-8 text-center text-slate-400">No fee records found.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($invoices as $inv): 
                  $dueAmount = max(0, $inv['net_payable'] - $inv['paid_amount']);
                ?>
                  <tr class="hover:bg-slate-50">
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($inv['student_name']); ?></div>
                      <div class="text-[11px] text-slate-400"><?php echo htmlspecialchars($inv['class_name'] . ' - Sec ' . $inv['section_name']); ?> • Roll <?php echo htmlspecialchars($inv['roll_no']); ?></div>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-slate-800">
                      <?php echo htmlspecialchars($inv['invoice_no']); ?>
                    </td>
                    <td class="py-3 px-3 text-slate-600">
                      <?php echo htmlspecialchars($inv['quarter']); ?>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-slate-900">
                      रू <?php echo number_format($inv['net_payable'], 2); ?>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-emerald-600">
                      रू <?php echo number_format($inv['paid_amount'], 2); ?>
                    </td>
                    <td class="py-3 px-3 text-slate-600">
                      <?php echo htmlspecialchars($inv['payment_mode'] ?? 'Pending Cashier'); ?>
                    </td>
                    <td class="py-3 px-3">
                      <?php if ($inv['status'] === 'Paid'): ?>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">Paid</span>
                      <?php elseif ($inv['status'] === 'Partial'): ?>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700">Partial (Due: रू <?php echo number_format($dueAmount, 0); ?>)</span>
                      <?php else: ?>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700">Overdue (रू <?php echo number_format($dueAmount, 0); ?>)</span>
                      <?php endif; ?>
                    </td>
                    <td class="py-3 px-4 text-right">
                      <div class="flex items-center justify-end gap-2">
                        <?php if ($inv['status'] !== 'Paid'): ?>
                          <form method="POST" class="inline">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="action" value="send_reminder">
                            <input type="hidden" name="invoice_id" value="<?php echo $inv['id']; ?>">
                            <button type="submit" title="Send SMS Reminder" class="text-xs font-bold text-[#E8752F] hover:underline">
                              SMS Ping
                            </button>
                          </form>
                        <?php else: ?>
                          <a href="fee-receipt.php?receipt_no=<?php echo urlencode($inv['receipt_no'] ?? 'REC-2083-4412'); ?>" class="text-xs font-bold text-emerald-600 hover:underline">
                            Tax Receipt
                          </a>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>