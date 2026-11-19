<?php
// school/salary.php - Faculty & Staff Payroll
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'salary';
$pageTitle = 'Faculty & Staff Payroll';
$breadcrumb = 'Finance & Fees';

$currentMonth = 'Mangsir 2083';

// Unified Employee Query for V2 role tables (available for both GET and POST)
$empUnionSql = "
    SELECT id, employee_code as staff_code, name, email, phone, designation, department, 
           COALESCE((SELECT ss.basic_salary FROM staff_salaries ss WHERE ss.school_id = teachers.school_id AND ss.staff_id = teachers.id ORDER BY ss.id DESC LIMIT 1), 65000.00) as salary, 
           'Teacher' as role 
    FROM teachers 
    WHERE school_id = ? AND status IN ('ACTIVE', 'Active')
    UNION ALL
    SELECT id, employee_code as staff_code, name, email, phone, designation, department, 
           COALESCE(salary_amount, 35000.00) as salary, 
           staff_type as role 
    FROM staff 
    WHERE school_id = ? AND status IN ('ACTIVE', 'Active')
    UNION ALL
    SELECT id, employee_code as staff_code, name, email, phone, designation, 'Accounts' as department, 
           COALESCE((SELECT ss.basic_salary FROM staff_salaries ss WHERE ss.school_id = accountants.school_id AND ss.staff_id = accountants.id ORDER BY ss.id DESC LIMIT 1), 65000.00) as salary, 
           'Accountant' as role 
    FROM accountants 
    WHERE school_id = ? AND status IN ('ACTIVE', 'Active')
    UNION ALL
    SELECT id, employee_code as staff_code, name, email, phone, designation, 'Administration' as department, 
           COALESCE((SELECT ss.basic_salary FROM staff_salaries ss WHERE ss.school_id = principals.school_id AND ss.staff_id = principals.id ORDER BY ss.id DESC LIMIT 1), 100000.00) as salary, 
           'Principal' as role 
    FROM principals 
    WHERE school_id = ? AND status IN ('ACTIVE', 'Active')
";

// POST: Disburse Monthly Payroll
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'disburse_payroll') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('salary.php');
    }

    $staffQuery = $pdo->prepare($empUnionSql);
    $staffQuery->execute([$schoolId, $schoolId, $schoolId, $schoolId]);
    $allStaff = $staffQuery->fetchAll();

    if (empty($allStaff)) {
        $staffQueryLegacy = $pdo->prepare("SELECT id, salary FROM staff_members WHERE school_id = ? AND status = 'Active'");
        $staffQueryLegacy->execute([$schoolId]);
        $allStaff = $staffQueryLegacy->fetchAll();
    }

    $insertSal = $pdo->prepare("
        INSERT INTO staff_salaries (school_id, staff_id, salary_month, basic_salary, allowance, deduction, net_salary, status, paid_date, payment_method, transaction_ref)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'Paid', ?, 'Direct Nabil Bank Transfer', ?)
        ON DUPLICATE KEY UPDATE status = 'Paid'
    ");

    $totalDisbursed = 0;
    foreach ($allStaff as $s) {
        $basic = (float)$s['salary'];
        $allow = round($basic * 0.15, 2);
        $deduct = round($basic * 0.10, 2);
        $net = $basic + $allow - $deduct;
        $totalDisbursed += $net;
        $ref = 'NABIL/SAL/' . date('Ymd') . '/' . $s['id'];
        $insertSal->execute([$schoolId, $s['id'], $currentMonth, $basic, $allow, $deduct, $net, date('Y-m-d'), $ref]);
    }

    school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Disbursed monthly payroll for $currentMonth (Total: NPR $totalDisbursed)", 'Finance');
    school_flash('success', "Disbursed $currentMonth payroll for " . count($allStaff) . " faculty & staff members via Nabil Bank ACH. Total: रू " . number_format($totalDisbursed, 2));
    school_redirect('salary.php');
}

// Fetch staff salary register from V2 role tables (with legacy fallback)
$sql = "
    SELECT sm.*, 
           ss.salary_month, ss.basic_salary as rec_basic, ss.allowance, ss.deduction, ss.net_salary, ss.status as sal_status, ss.paid_date, ss.transaction_ref
    FROM ($empUnionSql) sm
    LEFT JOIN staff_salaries ss ON sm.id = ss.staff_id AND ss.salary_month = ?
    ORDER BY sm.role ASC, sm.name ASC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$schoolId, $schoolId, $schoolId, $schoolId, $currentMonth]);
$staffList = $stmt->fetchAll();

if (empty($staffList)) {
    $sqlLegacy = "
        SELECT sm.*, 
               ss.salary_month, ss.basic_salary as rec_basic, ss.allowance, ss.deduction, ss.net_salary, ss.status as sal_status, ss.paid_date, ss.transaction_ref
        FROM staff_members sm
        LEFT JOIN staff_salaries ss ON sm.id = ss.staff_id AND ss.salary_month = ?
        WHERE sm.school_id = ?
        ORDER BY sm.role ASC, sm.name ASC
    ";
    $stmtLegacy = $pdo->prepare($sqlLegacy);
    $stmtLegacy->execute([$currentMonth, $schoolId]);
    $staffList = $stmtLegacy->fetchAll();
}

$totalPayroll = 0;
$totalEPF = 0;
$totalCIT = 0;

foreach ($staffList as $s) {
    $basic = (float)($s['rec_basic'] ?? $s['salary']);
    $totalPayroll += $basic;
    $totalEPF += ($basic * 0.10);
    $totalCIT += ($basic * 0.05);
}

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_salary">Faculty & Staff Payroll</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Monthly Payroll Disbursement (NPR / रू)</p>
        </div>
        <div class="flex items-center gap-2">
          <form method="POST" class="inline" onsubmit="return confirm('Authorize and disburse payroll for <?php echo $currentMonth; ?>?');">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="action" value="disburse_payroll">
            <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
              <i data-lucide="send" class="w-4 h-4"></i>
              <span>Disburse <?php echo $currentMonth; ?> Payroll</span>
            </button>
          </form>
        </div>
      </div>

      <!-- Payroll Summary Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Total Monthly Payroll</span>
          <div class="text-2xl font-black text-slate-900 mt-1">रू <?php echo number_format($totalPayroll, 2); ?></div>
          <span class="text-[11px] text-slate-500"><?php echo count($staffList); ?> Employees on Payroll</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Provident Fund (EPF 10%)</span>
          <div class="text-2xl font-black text-blue-600 mt-1">रू <?php echo number_format($totalEPF, 2); ?></div>
          <span class="text-[11px] text-slate-500">Karmachari Sanchaya Kosh</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Citizen Investment Trust (5%)</span>
          <div class="text-2xl font-black text-purple-600 mt-1">रू <?php echo number_format($totalCIT, 2); ?></div>
          <span class="text-[11px] text-slate-500">Nagarik Lagani Kosh</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Banking Channel</span>
          <div class="text-2xl font-black text-emerald-600 mt-1">Nabil Bank</div>
          <span class="text-[11px] text-emerald-600 font-bold">Direct Corporate ACH</span>
        </div>
      </div>

      <!-- Payroll Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Staff Payroll Register (<?php echo $currentMonth; ?>)</h3>
          <span class="text-xs text-slate-400">Amounts in Nepalese Rupees (रू)</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Employee Name & Role</th>
                <th class="py-3 px-3 font-semibold">Department</th>
                <th class="py-3 px-3 font-semibold">Basic Pay</th>
                <th class="py-3 px-3 font-semibold">Allowances</th>
                <th class="py-3 px-3 font-semibold">PF & CIT Deduct</th>
                <th class="py-3 px-3 font-semibold">Net Payable (NPR)</th>
                <th class="py-3 px-3 font-semibold">Status</th>
                <th class="py-3 px-4 font-semibold text-right">Payslip</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
              <?php foreach ($staffList as $stf): 
                $basic = (float)($stf['rec_basic'] ?? $stf['salary']);
                $allow = (float)($stf['allowance'] ?? round($basic * 0.15, 2));
                $deduct = (float)($stf['deduction'] ?? round($basic * 0.10, 2));
                $net = $basic + $allow - $deduct;
                $status = $stf['sal_status'] ?? 'Pending';
              ?>
                <tr class="hover:bg-slate-50">
                  <td class="py-3 px-4 font-sans">
                    <div class="font-bold text-slate-900"><?php echo htmlspecialchars($stf['name']); ?></div>
                    <div class="text-[11px] text-slate-400 font-normal"><?php echo htmlspecialchars($stf['designation']); ?> • <?php echo htmlspecialchars($stf['staff_code']); ?></div>
                  </td>
                  <td class="py-3 px-3 font-sans text-slate-600"><?php echo htmlspecialchars($stf['department']); ?></td>
                  <td class="py-3 px-3 font-bold text-slate-900">रू <?php echo number_format($basic, 2); ?></td>
                  <td class="py-3 px-3 text-emerald-600 font-bold">+ रू <?php echo number_format($allow, 2); ?></td>
                  <td class="py-3 px-3 text-rose-600 font-semibold">- रू <?php echo number_format($deduct, 2); ?></td>
                  <td class="py-3 px-3 font-bold text-emerald-600 font-sans text-sm">रू <?php echo number_format($net, 2); ?></td>
                  <td class="py-3 px-3 font-sans">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $status === 'Paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'; ?>">
                      <?php echo htmlspecialchars($status); ?>
                    </span>
                  </td>
                  <td class="py-3 px-4 text-right font-sans">
                    <button onclick="alert('Viewing official payslip for <?php echo addslashes($stf['name']); ?>: Net Payable NPR <?php echo number_format($net, 2); ?>');" class="text-xs font-bold text-[#E8752F] hover:underline">
                      Payslip
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>