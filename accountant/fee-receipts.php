<?php
// accountant/fee-receipts.php - Fee Receipts Archive & Manager
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'fee-receipts';
$pageTitle = 'Official Fee Receipts';
$breadcrumb = 'Finance';

// If specific invoiceNo is requested, delegate to receipt template
if (!empty($_GET['invoiceNo'])) {
    require 'fee-receipt.php';
    exit;
}

$search = trim($_GET['search'] ?? '');
$modeFilter = trim($_GET['mode'] ?? '');

$sql = "
    SELECT fi.*, s.name as student_name, s.student_code, s.roll_no, s.class_name, s.section_name
    FROM fee_invoices fi
    JOIN students s ON s.id = fi.student_id
    WHERE fi.school_id = ? AND fi.receipt_no IS NOT NULL
";
$params = [$schoolId];

if (!empty($search)) {
    $sql .= " AND (fi.receipt_no LIKE ? OR fi.invoice_no LIKE ? OR s.name LIKE ? OR s.student_code LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if (!empty($modeFilter)) {
    $sql .= " AND fi.payment_mode LIKE ?";
    $params[] = "%$modeFilter%";
}

$sql .= " ORDER BY fi.id DESC";

$receipts = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $receipts = $stmt->fetchAll();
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Official Fee Receipts Archive</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Tax Invoices & Payment Certificates</p>
        </div>
        <div class="flex items-center gap-2">
          <a href="fee-collection.php" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>New POS Bill</span>
          </a>
          <a href="daily-collection.php" class="px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="calendar" class="w-4 h-4 text-slate-400"></i>
            <span>Daily Register</span>
          </a>
        </div>
      </div>

      <!-- Filters & Search -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
        <form method="GET" action="fee-receipts.php" class="flex flex-col sm:flex-row gap-3">
          <div class="flex-1 relative">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
            <input 
              type="text" 
              name="search" 
              value="<?php echo htmlspecialchars($search); ?>" 
              placeholder="Search by Receipt #, Invoice #, Student Name, Student Code..." 
              class="w-full pl-10 pr-4 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-emerald-500"
            >
          </div>

          <div class="w-full sm:w-48">
            <select name="mode" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700 focus:outline-none focus:border-emerald-500">
              <option value="">All Payment Modes</option>
              <option value="Cash" <?php echo ($modeFilter === 'Cash') ? 'selected' : ''; ?>>Cash Counter</option>
              <option value="eSewa" <?php echo ($modeFilter === 'eSewa') ? 'selected' : ''; ?>>eSewa Wallet</option>
              <option value="Khalti" <?php echo ($modeFilter === 'Khalti') ? 'selected' : ''; ?>>Khalti Gateway</option>
              <option value="Bank" <?php echo ($modeFilter === 'Bank') ? 'selected' : ''; ?>>Bank / ConnectIPS</option>
            </select>
          </div>

          <button type="submit" class="px-4 py-2 bg-slate-900 text-white rounded-xl text-xs font-bold hover:bg-slate-800 transition-colors">
            Filter
          </button>
          <?php if (!empty($search) || !empty($modeFilter)): ?>
            <a href="fee-receipts.php" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold flex items-center justify-center">
              Clear
            </a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Receipts Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Issued Fee Receipts (<?php echo count($receipts); ?> Records)</h3>
          <span class="text-xs text-slate-400 font-mono">Fiscal Year 2083/84</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Receipt No.</th>
                <th class="py-3 px-3 font-semibold">Invoice No.</th>
                <th class="py-3 px-4 font-semibold">Student Name & Class</th>
                <th class="py-3 px-3 font-semibold">Billing Period</th>
                <th class="py-3 px-3 font-semibold">Amount Paid</th>
                <th class="py-3 px-3 font-semibold">Payment Mode</th>
                <th class="py-3 px-3 font-semibold">Date</th>
                <th class="py-3 px-4 font-semibold text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($receipts)): ?>
                <?php foreach ($receipts as $r): ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-mono font-bold text-emerald-700">
                      <?php echo htmlspecialchars($r['receipt_no']); ?>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-slate-800">
                      <?php echo htmlspecialchars($r['invoice_no']); ?>
                    </td>
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($r['student_name']); ?></div>
                      <div class="text-[10px] text-slate-400">
                        <?php echo htmlspecialchars($r['class_name'] . ' ' . $r['section_name']); ?> (Roll #<?php echo htmlspecialchars($r['roll_no']); ?>)
                      </div>
                    </td>
                    <td class="py-3 px-3 text-slate-600">
                      <?php echo htmlspecialchars($r['quarter']); ?>
                    </td>
                    <td class="py-3 px-3 font-mono font-bold text-emerald-600">
                      <?php echo format_npr((float)$r['paid_amount']); ?>
                    </td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                        <?php echo htmlspecialchars($r['payment_mode'] ?? 'Cash Counter'); ?>
                      </span>
                    </td>
                    <td class="py-3 px-3 font-mono text-slate-500">
                      <?php echo htmlspecialchars($r['payment_date'] ?? 'N/A'); ?>
                    </td>
                    <td class="py-3 px-4 text-right">
                      <a href="fee-receipt.php?invoiceNo=<?php echo urlencode($r['invoice_no']); ?>" class="px-2.5 py-1 text-xs font-bold bg-emerald-50 text-emerald-700 rounded-lg hover:bg-emerald-100 transition-colors inline-flex items-center gap-1">
                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                        <span>Print</span>
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="8" class="py-12 text-center text-slate-400">
                    No fee receipts found matching your criteria.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
