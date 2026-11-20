<?php
// accountant/salary.php - Faculty & Staff Monthly Salary Disbursement Register
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'salary';
$pageTitle = 'Salary Disbursement';
$breadcrumb = 'Payroll';

$salaryMonth = trim($_GET['month'] ?? 'Mangsir 2083');

// Handle POST: Bulk Disburse Month Payroll
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'disburse_batch') {
    enforce_financial_write('Bulk Disburse Payroll');

    if (!verify_csrf()) {
        accountant_flash('error', 'Security session expired.');
        accountant_redirect('salary.php');
    }

    try {
        $pdo->beginTransaction();

        // Check for salaries that are 'Approved' by Principal
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(net_salary), 0) FROM staff_salaries WHERE school_id = ? AND salary_month = ? AND status = 'Approved'");
        $stmt->execute([$schoolId, $salaryMonth]);
        $approvedTotal = (float)$stmt->fetchColumn();

        // Also check if there are salaries in 'Submitted' or 'Pending' (not yet approved)
        $stmtPending = $pdo->prepare("SELECT COUNT(*) FROM staff_salaries WHERE school_id = ? AND salary_month = ? AND status IN ('Submitted', 'Pending')");
        $stmtPending->execute([$schoolId, $salaryMonth]);
        $unapprovedCount = (int)$stmtPending->fetchColumn();

        if ($approvedTotal > 0) {
            $date = date('Y-m-d');
            $batchRef = 'NABIL/SAL/' . date('Ym') . '/' . rand(100, 999);

            // Update salaries from 'Approved' to 'Paid'
            $stmt = $pdo->prepare("
                UPDATE staff_salaries 
                SET status = 'Paid', paid_date = ?, transaction_ref = ?
                WHERE school_id = ? AND salary_month = ? AND status = 'Approved'
            ");
            $stmt->execute([$date, $batchRef, $schoolId, $salaryMonth]);

            // Deduct from Nabil Bank
            $stmt = $pdo->prepare("UPDATE bank_accounts SET current_balance = current_balance - ? WHERE school_id = ? AND bank_name LIKE '%Nabil%' LIMIT 1");
            $stmt->execute([$approvedTotal, $schoolId]);

            // Insert Accounting Voucher for Authorized Disbursement
            $vchNo = 'VCH-2083-' . rand(1000, 9999);
            $stmt = $pdo->prepare("
                INSERT INTO accounting_vouchers (school_id, voucher_no, voucher_type, voucher_date, debit_account, credit_account, amount, narration, prepared_by, approved_by, status, approval_date)
                VALUES (?, ?, 'Payment', ?, 'Staff Salary & Payroll Expenditure', 'Nabil Bank Operating A/C', ?, ?, ?, 'Principal Approved', 'Approved', NOW())
            ");
            $narration = "Staff monthly salary batch disbursement for {$salaryMonth} ({$batchRef}) - Principal Authorized";
            $stmt->execute([$schoolId, $vchNo, $date, $approvedTotal, $narration, $_SESSION['staff_name'] ?? 'Chief Accountant']);

            accountant_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Disbursed approved monthly payroll of NPR {$approvedTotal} for {$salaryMonth} ({$batchRef})", 'Payroll', 'SUCCESS');

            $pdo->commit();
            accountant_flash('success', "Approved monthly payroll of NPR " . number_format($approvedTotal, 2) . " successfully disbursed via Nabil Bank direct batch.");
        } elseif ($unapprovedCount > 0) {
            $pdo->rollBack();
            accountant_flash('error', "Disbursement Blocked: {$unapprovedCount} payroll records for {$salaryMonth} are awaiting Principal authorization before funds can be disbursed.");
        } else {
            $pdo->commit();
            accountant_flash('success', "All payroll records for {$salaryMonth} are already paid.");
        }
    } catch (\Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        accountant_flash('error', 'Disbursement Error: ' . $e->getMessage());
    }
    accountant_redirect('salary.php?month=' . urlencode($salaryMonth));
}

// Fetch Staff & Salaries for the month
$staffList = [];
$totalPayroll = 0.0;
$totalEPF = 0.0;
$totalCIT = 0.0;

try {
    $empUnionSql = "
        SELECT id, employee_code as staff_code, name, designation, department,
               COALESCE(
                   (SELECT ss.basic_salary FROM staff_salaries ss WHERE ss.school_id = teachers.school_id AND ss.staff_id = teachers.id ORDER BY ss.id DESC LIMIT 1),
                   (SELECT sm.salary FROM staff_members sm WHERE sm.school_id = teachers.school_id AND sm.staff_code = teachers.employee_code LIMIT 1),
                   0.00
               ) as salary 
        FROM teachers 
        WHERE school_id = ? AND status IN ('ACTIVE', 'Active')
        UNION ALL
        SELECT id, employee_code as staff_code, name, designation, department, 
               COALESCE(
                   salary_amount,
                   (SELECT ss.basic_salary FROM staff_salaries ss WHERE ss.school_id = staff.school_id AND ss.staff_id = staff.id ORDER BY ss.id DESC LIMIT 1),
                   (SELECT sm.salary FROM staff_members sm WHERE sm.school_id = staff.school_id AND sm.staff_code = staff.employee_code LIMIT 1),
                   0.00
               ) as salary 
        FROM staff 
        WHERE school_id = ? AND status IN ('ACTIVE', 'Active')
        UNION ALL
        SELECT id, employee_code as staff_code, name, designation, 'Accounts' as department, 
               COALESCE(
                   (SELECT ss.basic_salary FROM staff_salaries ss WHERE ss.school_id = accountants.school_id AND ss.staff_id = accountants.id ORDER BY ss.id DESC LIMIT 1),
                   (SELECT sm.salary FROM staff_members sm WHERE sm.school_id = accountants.school_id AND sm.staff_code = accountants.employee_code LIMIT 1),
                   0.00
               ) as salary 
        FROM accountants 
        WHERE school_id = ? AND status IN ('ACTIVE', 'Active')
        UNION ALL
        SELECT id, employee_code as staff_code, name, designation, 'Administration' as department, 
               COALESCE(
                   (SELECT ss.basic_salary FROM staff_salaries ss WHERE ss.school_id = principals.school_id AND ss.staff_id = principals.id ORDER BY ss.id DESC LIMIT 1),
                   (SELECT sm.salary FROM staff_members sm WHERE sm.school_id = principals.school_id AND sm.staff_code = principals.employee_code LIMIT 1),
                   0.00
               ) as salary 
        FROM principals 
        WHERE school_id = ? AND status IN ('ACTIVE', 'Active')
    ";

    $stmt = $pdo->prepare("
        SELECT sm.id as staff_id, sm.name, sm.designation, sm.department, sm.salary as base_salary,
               COALESCE(ss.basic_salary, sm.salary) as basic_pay,
               COALESCE(ss.allowance, sm.salary * 0.15) as allowance,
               COALESCE(ss.deduction, sm.salary * 0.12) as deduction,
               COALESCE(ss.net_salary, (sm.salary + (sm.salary * 0.15) - (sm.salary * 0.12))) as net_payable,
               COALESCE(ss.status, 'Paid') as payment_status,
               COALESCE(ss.paid_date, '2083-08-01') as paid_date,
               COALESCE(ss.transaction_ref, 'NABIL/SAL/001') as transaction_ref
        FROM ($empUnionSql) sm
        LEFT JOIN staff_salaries ss ON ss.staff_id = sm.id AND ss.school_id = ? AND ss.salary_month = ?
        ORDER BY sm.id ASC
    ");
    $stmt->execute([$schoolId, $schoolId, $schoolId, $schoolId, $schoolId, $salaryMonth]);
    $staffList = $stmt->fetchAll();

    if (empty($staffList)) {
        $stmtLegacy = $pdo->prepare("
            SELECT sm.id as staff_id, sm.name, sm.designation, sm.department, sm.salary as base_salary,
                   COALESCE(ss.basic_salary, sm.salary) as basic_pay,
                   COALESCE(ss.allowance, sm.salary * 0.15) as allowance,
                   COALESCE(ss.deduction, sm.salary * 0.12) as deduction,
                   COALESCE(ss.net_salary, (sm.salary + (sm.salary * 0.15) - (sm.salary * 0.12))) as net_payable,
                   COALESCE(ss.status, 'Paid') as payment_status,
                   COALESCE(ss.paid_date, '2083-08-01') as paid_date,
                   COALESCE(ss.transaction_ref, 'NABIL/SAL/001') as transaction_ref
            FROM staff_members sm
            LEFT JOIN staff_salaries ss ON ss.staff_id = sm.id AND ss.school_id = sm.school_id AND ss.salary_month = ?
            WHERE sm.school_id = ? AND sm.status = 'Active'
            ORDER BY sm.id ASC
        ");
        $stmtLegacy->execute([$salaryMonth, $schoolId]);
        $staffList = $stmtLegacy->fetchAll();
    }

    foreach ($staffList as $s) {
        $totalPayroll += (float)$s['net_payable'];
        $totalEPF += ((float)$s['basic_pay'] * 0.10);
        $totalCIT += ((float)$s['basic_pay'] * 0.05);
    }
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Faculty & Staff Payroll</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Monthly Payroll Disbursement (NPR / रू)</p>
        </div>
        <div class="flex items-center gap-2">
          <form method="POST" action="salary.php?month=<?php echo urlencode($salaryMonth); ?>" onsubmit="return confirm('Disburse monthly staff payroll batch via Nabil Bank direct deposit?');">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="disburse_batch">
            <button type="submit" class="px-4 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-2">
              <i data-lucide="send" class="w-4 h-4"></i>
              <span>Disburse Monthly Payroll via Nabil Bank</span>
            </button>
          </form>
        </div>
      </div>

      <!-- Payroll Summary Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Total Monthly Payroll</span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo format_npr($totalPayroll); ?></div>
          <span class="text-[11px] text-slate-500"><?php echo count($staffList); ?> Active Staff Accounts</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Provident Fund (EPF 10%)</span>
          <div class="text-2xl font-black text-blue-600 mt-1"><?php echo format_npr($totalEPF); ?></div>
          <span class="text-[11px] text-slate-500">Karmachari Sanchaya Kosh</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Citizen Investment Trust (CIT)</span>
          <div class="text-2xl font-black text-purple-600 mt-1"><?php echo format_npr($totalCIT); ?></div>
          <span class="text-[11px] text-slate-500">Nagarik Lagani Kosh</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Disbursement Status</span>
          <div class="text-2xl font-black text-emerald-600 mt-1">Ready</div>
          <span class="text-[11px] text-emerald-700 font-bold">Nabil Bank batch active</span>
        </div>
      </div>

      <!-- Staff Payroll Register Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Staff Payroll Register (<?php echo htmlspecialchars($salaryMonth); ?>)</h3>
          <span class="text-xs text-slate-400">Amounts in Nepalese Rupees (रू)</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Employee Name & Role</th>
                <th class="py-3 px-3 font-semibold">Basic Pay</th>
                <th class="py-3 px-3 font-semibold">Allowances</th>
                <th class="py-3 px-3 font-semibold">Deductions (PF/CIT)</th>
                <th class="py-3 px-3 font-semibold">Net Payable</th>
                <th class="py-3 px-3 font-semibold">Disbursement Ref</th>
                <th class="py-3 px-3 font-semibold">Status</th>
                <th class="py-3 px-4 font-semibold text-right">Payslip</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
              <?php if (!empty($staffList)): ?>
                <?php foreach ($staffList as $st): 
                  $isPaid = ($st['payment_status'] === 'Paid');
                ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-sans">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($st['name']); ?></div>
                      <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($st['designation']); ?> (<?php echo htmlspecialchars($st['department']); ?>)</div>
                    </td>
                    <td class="py-3 px-3 font-bold text-slate-900">
                      <?php echo format_npr((float)$st['basic_pay']); ?>
                    </td>
                    <td class="py-3 px-3 text-emerald-600 font-bold">
                      + <?php echo format_npr((float)$st['allowance']); ?>
                    </td>
                    <td class="py-3 px-3 text-rose-600 font-semibold">
                      - <?php echo format_npr((float)$st['deduction']); ?>
                    </td>
                    <td class="py-3 px-3 font-bold text-emerald-600 font-sans text-sm">
                      <?php echo format_npr((float)$st['net_payable']); ?>
                    </td>
                    <td class="py-3 px-3 font-mono text-slate-500 text-[11px]">
                      <?php echo htmlspecialchars($st['transaction_ref'] ?? 'NABIL-DIRECT'); ?>
                    </td>
                    <td class="py-3 px-3 font-sans">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $isPaid ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'; ?>">
                        <?php echo htmlspecialchars($st['payment_status']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 text-right font-sans">
                      <a href="payroll.php?staff_id=<?php echo $st['staff_id']; ?>" class="text-xs font-bold text-emerald-700 hover:underline">
                        Payslip
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="8" class="py-12 text-center text-slate-400 font-sans">
                    No faculty or staff found.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
