<?php
// accountant/fee-records.php - Master Fee Transactions Ledger
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'fee-records';
$pageTitle = 'Master Fee Ledger';
$breadcrumb = 'Finance';

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$classFilter = trim($_GET['class'] ?? '');

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=fee_ledger_' . date('Ymd_His') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Invoice No', 'Receipt No', 'Student Code', 'Student Name', 'Class', 'Quarter', 'Tuition Fee', 'Lab Fee', 'Total Billed', 'Discount', 'Fine', 'Net Payable', 'Paid Amount', 'Payment Mode', 'Payment Date', 'Status']);

    $stmt = $pdo->prepare("
        SELECT fi.*, s.name as student_name, s.student_code, s.class_name, s.section_name
        FROM fee_invoices fi
        JOIN students s ON s.id = fi.student_id
        WHERE fi.school_id = ?
        ORDER BY fi.id DESC
    ");
    $stmt->execute([$schoolId]);
    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['invoice_no'],
            $row['receipt_no'],
            $row['student_code'],
            $row['student_name'],
            $row['class_name'] . ' ' . $row['section_name'],
            $row['quarter'],
            $row['tuition_fee'],
            $row['lab_fee'],
            $row['total_amount'],
            $row['discount'],
            $row['fine'],
            $row['net_payable'],
            $row['paid_amount'],
            $row['payment_mode'],
            $row['payment_date'],
            $row['status']
        ]);
    }
    fclose($output);
    exit;
}

// Summary Metrics
$totalBilled = 0.0;
$totalPaid = 0.0;
$totalDue = 0.0;
try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount + fine - discount), 0), COALESCE(SUM(paid_amount), 0) FROM fee_invoices WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $res = $stmt->fetch();
    $totalBilled = (float)($res[0] ?? 0);
    $totalPaid = (float)($res[1] ?? 0);
    $totalDue = max(0, $totalBilled - $totalPaid);
} catch (\Exception $e) {}

// Query Ledger
$sql = "
    SELECT fi.*, s.name as student_name, s.student_code, s.roll_no, s.class_name, s.section_name
    FROM fee_invoices fi
    JOIN students s ON s.id = fi.student_id
    WHERE fi.school_id = ?
";
$params = [$schoolId];

if (!empty($search)) {
    $sql .= " AND (s.name LIKE ? OR s.student_code LIKE ? OR fi.invoice_no LIKE ? OR fi.receipt_no LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if (!empty($statusFilter)) {
    $sql .= " AND fi.status = ?";
    $params[] = $statusFilter;
}

if (!empty($classFilter)) {
    $sql .= " AND s.class_name LIKE ?";
    $params[] = "%$classFilter%";
}

$sql .= " ORDER BY fi.id DESC";

$records = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $records = $stmt->fetchAll();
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Master Fee Transactions Ledger</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Complete Invoices, Collections & Aging</p>
        </div>
        <div class="flex items-center gap-2 no-print">
          <a href="fee-records.php?export=csv" class="px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="download" class="w-4 h-4 text-slate-400"></i>
            <span>Export CSV</span>
          </a>
          <a href="fee-collection.php" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="wallet" class="w-4 h-4"></i>
            <span>Collect Fees (POS)</span>
          </a>
        </div>
      </div>

      <!-- Ledger Summary Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Gross Invoiced Billed</span>
          <div class="text-2xl font-black text-slate-900 mt-2"><?php echo format_npr($totalBilled); ?></div>
          <span class="text-[11px] text-slate-400">Total Billed across All Terms</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Total Cleared & Paid</span>
          <div class="text-2xl font-black text-emerald-600 mt-2"><?php echo format_npr($totalPaid); ?></div>
          <span class="text-[11px] text-emerald-700 font-bold">In Bank & Counter Safe</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-500">Outstanding Receivable Balance</span>
          <div class="text-2xl font-black text-rose-600 mt-2"><?php echo format_npr($totalDue); ?></div>
          <span class="text-[11px] text-rose-600 font-medium">Overdue Dues</span>
        </div>
      </div>

      <!-- Filters & Search -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs no-print">
        <form method="GET" action="fee-records.php" class="flex flex-col sm:flex-row gap-3">
          <div class="flex-1 relative">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
            <input 
              type="text" 
              name="search" 
              value="<?php echo htmlspecialchars($search); ?>" 
              placeholder="Search Student Name, Roll, Invoice #, Receipt #..." 
              class="w-full pl-10 pr-4 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-emerald-500"
            >
          </div>

          <div class="w-full sm:w-44">
            <select name="status" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700 focus:outline-none focus:border-emerald-500">
              <option value="">All Statuses</option>
              <option value="Paid" <?php echo ($statusFilter === 'Paid') ? 'selected' : ''; ?>>Paid</option>
              <option value="Partial" <?php echo ($statusFilter === 'Partial') ? 'selected' : ''; ?>>Partial</option>
              <option value="Overdue" <?php echo ($statusFilter === 'Overdue') ? 'selected' : ''; ?>>Overdue</option>
            </select>
          </div>

          <div class="w-full sm:w-44">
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
          <?php if (!empty($search) || !empty($statusFilter) || !empty($classFilter)): ?>
            <a href="fee-records.php" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold flex items-center justify-center">
              Clear
            </a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Ledger Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden printable-area">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Fee Ledger Records (<?php echo count($records); ?> Entries)</h3>
          <span class="text-xs text-slate-400 font-mono">Session 2083-84 BS</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Invoice #</th>
                <th class="py-3 px-3 font-semibold">Receipt #</th>
                <th class="py-3 px-4 font-semibold">Student Name & Roll</th>
                <th class="py-3 px-3 font-semibold">Class</th>
                <th class="py-3 px-3 font-semibold">Term</th>
                <th class="py-3 px-3 font-semibold">Total Net</th>
                <th class="py-3 px-3 font-semibold">Paid Amount</th>
                <th class="py-3 px-3 font-semibold">Payment Mode</th>
                <th class="py-3 px-3 font-semibold">Status</th>
                <th class="py-3 px-4 font-semibold text-right no-print">Receipt</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($records)): ?>
                <?php foreach ($records as $r): 
                  $st = $r['status'] ?? 'Paid';
                  $badge = ($st === 'Paid') ? 'bg-emerald-50 text-emerald-700' : (($st === 'Partial') ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700');
                ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-mono font-bold text-slate-900">
                      <?php echo htmlspecialchars($r['invoice_no']); ?>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-emerald-700">
                      <?php echo htmlspecialchars($r['receipt_no'] ?? '--'); ?>
                    </td>
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($r['student_name']); ?></div>
                      <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($r['student_code']); ?></div>
                    </td>
                    <td class="py-3 px-3 font-medium text-slate-700">
                      <?php echo htmlspecialchars($r['class_name'] . ' ' . $r['section_name']); ?>
                    </td>
                    <td class="py-3 px-3 text-slate-600">
                      <?php echo htmlspecialchars($r['quarter']); ?>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-slate-900">
                      <?php echo format_npr((float)$r['net_payable']); ?>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-emerald-600">
                      <?php echo format_npr((float)$r['paid_amount']); ?>
                    </td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                        <?php echo htmlspecialchars($r['payment_mode'] ?? 'Counter Cash'); ?>
                      </span>
                    </td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $badge; ?>">
                        <?php echo htmlspecialchars($st); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 text-right no-print">
                      <a href="fee-receipt.php?invoiceNo=<?php echo urlencode($r['invoice_no']); ?>" class="text-xs font-bold text-emerald-600 hover:underline">
                        View
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="10" class="py-12 text-center text-slate-400">
                    No fee records found matching your filters.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
