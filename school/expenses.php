<?php
// school/expenses.php - School Operating Expenses & Vouchers
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'expenses';
$pageTitle = 'School Operating Expenses';
$breadcrumb = 'Finance & Fees';

// POST: Add Expense
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_expense') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('expenses.php');
    }

    $voucherNo = 'VCH-2083-' . rand(500, 999);
    $category = trim($_POST['category'] ?? 'Utilities');
    $title = trim($_POST['title'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    $payee = trim($_POST['paid_to'] ?? '');
    $paymentMethod = trim($_POST['payment_method'] ?? 'ConnectIPS');
    $date = trim($_POST['expense_date'] ?? date('Y-m-d'));

    if (!empty($title) && $amount > 0 && !empty($payee)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO school_expenses (school_id, voucher_no, category, title, amount, payment_method, expense_date, paid_to, approved_by, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Approved')
            ");
            $stmt->execute([$schoolId, $voucherNo, $category, $title, $amount, $paymentMethod, $date, $payee, $_SESSION['staff_name'] ?? 'School Manager']);
            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Recorded expense voucher $voucherNo: $title (NPR $amount)", 'Finance');
            school_flash('success', "Expense voucher $voucherNo created successfully.");
        } catch (\Exception $e) {
            school_flash('error', 'Error adding expense: ' . $e->getMessage());
        }
    } else {
        school_flash('error', 'Please fill in all required fields.');
    }
    school_redirect('expenses.php');
}

// POST: Delete Expense
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_expense') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('expenses.php');
    }
    $expId = (int)($_POST['expense_id'] ?? 0);
    if ($expId) {
        $stmt = $pdo->prepare("DELETE FROM school_expenses WHERE id = ? AND school_id = ?");
        $stmt->execute([$expId, $schoolId]);
        school_flash('success', 'Expense voucher removed.');
    }
    school_redirect('expenses.php');
}

// Stats from DB
$statStmt = $pdo->prepare("
    SELECT 
        COALESCE(SUM(amount), 0) as total_expenses,
        COALESCE(SUM(CASE WHEN category = 'Utilities' THEN amount ELSE 0 END), 0) as total_util,
        COALESCE(SUM(CASE WHEN category = 'Transport / Fleet' THEN amount ELSE 0 END), 0) as total_fleet,
        COALESCE(SUM(CASE WHEN category = 'Laboratories' THEN amount ELSE 0 END), 0) as total_lab
    FROM school_expenses
    WHERE school_id = ?
");
$statStmt->execute([$schoolId]);
$expStats = $statStmt->fetch();

// Filter & search
$catFilter = trim($_GET['category'] ?? '');
$search = trim($_GET['search'] ?? '');

$sql = "SELECT * FROM school_expenses WHERE school_id = ?";
$params = [$schoolId];

if (!empty($catFilter)) {
    $sql .= " AND category = ?";
    $params[] = $catFilter;
}
if (!empty($search)) {
    $sql .= " AND (title LIKE ? OR voucher_no LIKE ? OR paid_to LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$expenses = $stmt->fetchAll();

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_expenses">School Operating Expenses</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Fiscal Year 2083/84 Expenditure Ledger (NPR / रू)</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addExpModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Record Expense Voucher</span>
          </button>
        </div>
      </div>

      <!-- Expense Summary Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Total Operational Spend</span>
          <div class="text-2xl font-black text-slate-900 mt-1">रू <?php echo number_format((float)$expStats['total_expenses'], 2); ?></div>
          <span class="text-[11px] text-slate-500">All registered vouchers</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Utilities & Electricity (NEA)</span>
          <div class="text-2xl font-black text-slate-900 mt-1">रू <?php echo number_format((float)$expStats['total_util'], 2); ?></div>
          <span class="text-[11px] text-emerald-600 font-bold">Electricity & leased internet</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Fleet Fuel & Maintenance</span>
          <div class="text-2xl font-black text-slate-900 mt-1">रू <?php echo number_format((float)$expStats['total_fleet'], 2); ?></div>
          <span class="text-[11px] text-slate-500">School buses & logistics</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Laboratories & Academic</span>
          <div class="text-2xl font-black text-slate-900 mt-1">रू <?php echo number_format((float)$expStats['total_lab'], 2); ?></div>
          <span class="text-[11px] text-slate-500">SEE practical equipment</span>
        </div>
      </div>

      <!-- Filters -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6">
        <form method="GET" class="flex flex-col sm:flex-row items-center gap-3">
          <div class="relative flex-1 w-full">
            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search voucher number, title, or vendor..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          </div>
          <div class="w-full sm:w-48">
            <select name="category" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
              <option value="">All Categories</option>
              <option value="Utilities" <?php echo $catFilter === 'Utilities' ? 'selected' : ''; ?>>Utilities</option>
              <option value="Internet & Cloud" <?php echo $catFilter === 'Internet & Cloud' ? 'selected' : ''; ?>>Internet & Cloud</option>
              <option value="Laboratories" <?php echo $catFilter === 'Laboratories' ? 'selected' : ''; ?>>Laboratories</option>
              <option value="Transport / Fleet" <?php echo $catFilter === 'Transport / Fleet' ? 'selected' : ''; ?>>Transport / Fleet</option>
              <option value="Maintenance" <?php echo $catFilter === 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
            </select>
          </div>
          <?php if (!empty($search) || !empty($catFilter)): ?>
            <a href="expenses.php" class="px-3 py-2 text-xs font-medium text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Expense Vouchers Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Voucher No.</th>
                <th class="py-3 px-4 font-semibold">Purpose & Title</th>
                <th class="py-3 px-3 font-semibold">Category</th>
                <th class="py-3 px-3 font-semibold">Vendor / Payee</th>
                <th class="py-3 px-3 font-semibold">Amount (NPR)</th>
                <th class="py-3 px-3 font-semibold">Payment Mode</th>
                <th class="py-3 px-4 font-semibold text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
              <?php if (empty($expenses)): ?>
                <tr>
                  <td colspan="7" class="py-8 text-center text-slate-400 font-sans">No expense vouchers found.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($expenses as $e): ?>
                  <tr class="hover:bg-slate-50">
                    <td class="py-3 px-4 font-bold text-slate-900"><?php echo htmlspecialchars($e['voucher_no']); ?></td>
                    <td class="py-3 px-4 font-sans font-medium text-slate-900">
                      <div><?php echo htmlspecialchars($e['title']); ?></div>
                      <div class="text-[11px] text-slate-400 font-mono"><?php echo htmlspecialchars($e['expense_date']); ?> • Approved by <?php echo htmlspecialchars($e['approved_by']); ?></div>
                    </td>
                    <td class="py-3 px-3 font-sans">
                      <span class="px-2 py-0.5 rounded bg-orange-50 text-[#E8752F] font-bold text-[10px]">
                        <?php echo htmlspecialchars($e['category']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-3 font-sans text-slate-600"><?php echo htmlspecialchars($e['paid_to']); ?></td>
                    <td class="py-3 px-3 font-bold text-slate-900">रू <?php echo number_format($e['amount'], 2); ?></td>
                    <td class="py-3 px-3 font-sans">
                      <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 font-semibold text-[10px]">
                        <?php echo htmlspecialchars($e['payment_method']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 text-right font-sans">
                      <form method="POST" onsubmit="return confirm('Delete this expense voucher?');" class="inline">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="action" value="delete_expense">
                        <input type="hidden" name="expense_id" value="<?php echo $e['id']; ?>">
                        <button type="submit" class="text-slate-400 hover:text-rose-600 p-1">
                          <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<!-- Add Expense Modal -->
<div id="addExpModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <h3 class="font-black text-slate-900 text-base">Record Operating Expense Voucher</h3>
      <button onclick="document.getElementById('addExpModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="add_expense">
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Category *</label>
          <select name="category" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
            <option value="Utilities">Utilities (Electricity, Water)</option>
            <option value="Internet & Cloud">Internet & Cloud Servers</option>
            <option value="Laboratories">Laboratories & Reagents</option>
            <option value="Transport / Fleet">Transport / Fleet Fuel</option>
            <option value="Maintenance">Repairs & Maintenance</option>
            <option value="Printing & Stationery">Printing & Stationery</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Expense Amount (NPR) *</label>
          <input type="number" step="0.5" name="amount" required placeholder="25000" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Purpose / Title *</label>
        <input type="text" name="title" required placeholder="e.g. NEA Main Transformer Electricity Bill" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Vendor / Payee Name *</label>
          <input type="text" name="paid_to" required placeholder="Nepal Electricity Authority" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Payment Method</label>
          <select name="payment_method" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
            <option value="ConnectIPS">ConnectIPS Direct</option>
            <option value="eSewa Corporate">eSewa Corporate Wallet</option>
            <option value="Cheque (Nabil Bank)">Cheque (Nabil Bank A/C)</option>
            <option value="Cash Counter">Cash Counter</option>
          </select>
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Voucher Date</label>
        <input type="date" name="expense_date" value="<?php echo date('Y-m-d'); ?>" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('addExpModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Save Expense</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>