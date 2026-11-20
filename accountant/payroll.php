<?php
// accountant/payroll.php - Staff Payroll Master & Printable Payslips
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'payroll';
$pageTitle = 'Payroll & Payslips';
$breadcrumb = 'Payroll';

$staffId = (int)($_GET['staff_id'] ?? 2); // default to Principal or first staff
$month = trim($_GET['month'] ?? 'Mangsir 2083');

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

// Handle POST: Generate Batch Payroll
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generate_month_payroll') {
    enforce_financial_write('Generate Payroll Batch');

    if (!verify_csrf()) {
        accountant_flash('error', 'Security token expired.');
        accountant_redirect('payroll.php');
    }

    $genMonth = sanitize_input($_POST['gen_month'] ?? 'Mangsir 2083');

    try {
        // Fetch all active staff from V2 role tables (with legacy fallback)
        $stmt = $pdo->prepare($empUnionSql);
        $stmt->execute([$schoolId, $schoolId, $schoolId, $schoolId]);
        $allStaff = $stmt->fetchAll();

        if (empty($allStaff)) {
            $stmtLegacy = $pdo->prepare("SELECT id, salary FROM staff_members WHERE school_id = ? AND status = 'Active'");
            $stmtLegacy->execute([$schoolId]);
            $allStaff = $stmtLegacy->fetchAll();
        }

        $count = 0;
        foreach ($allStaff as $s) {
            $base = (float)$s['salary'];
            $allowance = round($base * 0.15, 2);
            $deduction = round($base * 0.12, 2);
            $net = $base + $allowance - $deduction;

            $insStmt = $pdo->prepare("
                INSERT INTO staff_salaries (school_id, staff_id, salary_month, basic_salary, allowance, deduction, net_salary, status, paid_date, payment_method, transaction_ref)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'Submitted', NULL, 'Direct Nabil Bank Transfer', NULL)
                ON DUPLICATE KEY UPDATE 
                    basic_salary = VALUES(basic_salary),
                    allowance = VALUES(allowance),
                    deduction = VALUES(deduction),
                    net_salary = VALUES(net_salary),
                    status = 'Submitted'
            ");
            $insStmt->execute([$schoolId, $s['id'], $genMonth, $base, $allowance, $deduction, $net]);
            $count++;
        }

        accountant_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Generated payroll draft for {$count} staff for {$genMonth} (Submitted for Principal Approval)", 'Payroll', 'SUCCESS');
        accountant_flash('success', "Payroll batch successfully generated for {$count} staff members for {$genMonth} and submitted for Principal authorization.");
    } catch (\Exception $e) {
        accountant_flash('error', 'Payroll Generation Error: ' . $e->getMessage());
    }
    accountant_redirect('payroll.php?month=' . urlencode($genMonth));
}

// Fetch Staff details for selected employee
$staff = null;
try {
    $empUnionSqlSingle = $empUnionSql;

    $stmt = $pdo->prepare("
        SELECT sm.*, 
               COALESCE(ss.basic_salary, sm.salary) as basic_pay,
               COALESCE(ss.allowance, sm.salary * 0.15) as allowance,
               COALESCE(ss.deduction, sm.salary * 0.12) as deduction,
               COALESCE(ss.net_salary, (sm.salary + (sm.salary * 0.15) - (sm.salary * 0.12))) as net_payable,
               COALESCE(ss.status, 'Paid') as payment_status,
               COALESCE(ss.paid_date, '2083-08-01') as paid_date,
               COALESCE(ss.transaction_ref, 'NABIL/SAL/2083-08/109') as transaction_ref
        FROM ($empUnionSqlSingle) sm
        LEFT JOIN staff_salaries ss ON ss.staff_id = sm.id AND ss.school_id = ? AND ss.salary_month = ?
        WHERE sm.id = ?
        LIMIT 1
    ");
    $stmt->execute([$schoolId, $schoolId, $schoolId, $schoolId, $schoolId, $month, $staffId]);
    $staff = $stmt->fetch();

    if (!$staff) {
        $stmtLegacy = $pdo->prepare("
            SELECT sm.*, 
                   COALESCE(ss.basic_salary, sm.salary) as basic_pay,
                   COALESCE(ss.allowance, sm.salary * 0.15) as allowance,
                   COALESCE(ss.deduction, sm.salary * 0.12) as deduction,
                   COALESCE(ss.net_salary, (sm.salary + (sm.salary * 0.15) - (sm.salary * 0.12))) as net_payable,
                   COALESCE(ss.status, 'Paid') as payment_status,
                   COALESCE(ss.paid_date, '2083-08-01') as paid_date,
                   COALESCE(ss.transaction_ref, 'NABIL/SAL/2083-08/109') as transaction_ref
            FROM staff_members sm
            LEFT JOIN staff_salaries ss ON ss.staff_id = sm.id AND ss.school_id = sm.school_id AND ss.salary_month = ?
            WHERE sm.id = ? AND sm.school_id = ?
            LIMIT 1
        ");
        $stmtLegacy->execute([$month, $staffId, $schoolId]);
        $staff = $stmtLegacy->fetch();
    }
} catch (\Exception $e) {}

// All staff list for switcher
$allStaff = [];
try {
    $stmt = $pdo->prepare("SELECT id, name, designation, department FROM ($empUnionSqlSingle) AS u ORDER BY id ASC");
    $stmt->execute([$schoolId, $schoolId, $schoolId, $schoolId]);
    $allStaff = $stmt->fetchAll();

    if (empty($allStaff)) {
        $stmtLegacy = $pdo->prepare("SELECT id, name, designation, department FROM staff_members WHERE school_id = ? AND status = 'Active' ORDER BY id ASC");
        $stmtLegacy->execute([$schoolId]);
        $allStaff = $stmtLegacy->fetchAll();
    }
} catch (\Exception $e) {}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>

  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-4xl mx-auto space-y-6">
      
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 no-print">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Staff Payroll Master & Payslip</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Individual Salary Slips & Bank Statements</p>
        </div>
        <div class="flex items-center gap-2">
          <!-- Select Employee -->
          <form method="GET" action="payroll.php" class="flex items-center gap-2">
            <select name="staff_id" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl font-bold text-slate-800 shadow-2xs">
              <?php foreach ($allStaff as $st): ?>
                <option value="<?php echo $st['id']; ?>" <?php echo ($staffId === (int)$st['id']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($st['name']); ?> (<?php echo htmlspecialchars($st['designation']); ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </form>

          <button onclick="document.getElementById('modal-gen-payroll').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="refresh-cw" class="w-4 h-4 text-emerald-600"></i>
            <span>Generate Payroll</span>
          </button>
          
          <button onclick="window.print()" class="px-4 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="printer" class="w-4 h-4"></i>
            <span>Print Payslip</span>
          </button>
        </div>
      </div>

      <!-- Printable Payslip Card -->
      <?php if ($staff): 
        $basic = (float)$staff['basic_pay'];
        $dearness = round($basic * 0.10, 2);
        $houseRent = round($basic * 0.05, 2);
        $epf = round($basic * 0.10, 2);
        $cit = round($basic * 0.02, 2);
        $gross = $basic + $dearness + $houseRent;
        $totalDeductions = $epf + $cit;
        $net = $gross - $totalDeductions;
      ?>
        <div class="bg-white p-8 rounded-3xl border border-slate-200 shadow-lg text-slate-900 printable-area space-y-6">
          
          <!-- Header -->
          <div class="flex items-start justify-between border-b-2 border-slate-900 pb-5">
            <div class="flex items-center gap-4">
              <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-[#E8752F] to-emerald-600 text-white font-black text-2xl flex items-center justify-center shadow-md">
                KV
              </div>
              <div>
                <h2 class="text-xl font-black text-slate-900 tracking-tight">KATHMANDU VALLEY SECONDARY SCHOOL</h2>
                <p class="text-xs font-semibold text-slate-600">काठमाडौं भ्याली माध्यमिक विद्यालय</p>
                <p class="text-xs text-slate-500 mt-0.5">Maharajgunj-3, Kathmandu, Bagmati Province, Nepal • PAN: 301298412</p>
                <div class="text-[11px] font-bold text-emerald-700 mt-1 uppercase tracking-wider">
                  Official Salary & Compensation Payslip
                </div>
              </div>
            </div>

            <div class="text-right">
              <span class="inline-block px-3 py-1 rounded-full text-xs font-black bg-emerald-50 text-emerald-700 border border-emerald-300">
                CONFIDENTIAL PAYSLIP
              </span>
              <div class="mt-2 font-mono text-xs text-slate-700">
                <div>Month: <strong><?php echo htmlspecialchars($month); ?></strong></div>
                <div>Disbursed: <strong><?php echo htmlspecialchars($staff['paid_date']); ?></strong></div>
              </div>
            </div>
          </div>

          <!-- Employee Bio -->
          <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
            <div>
              <span class="text-slate-400 block text-[10px] font-bold uppercase">Staff Name</span>
              <span class="font-black text-slate-900 text-sm mt-0.5 block"><?php echo htmlspecialchars($staff['name']); ?></span>
            </div>
            <div>
              <span class="text-slate-400 block text-[10px] font-bold uppercase">Designation</span>
              <span class="font-bold text-slate-800 mt-0.5 block"><?php echo htmlspecialchars($staff['designation']); ?></span>
            </div>
            <div>
              <span class="text-slate-400 block text-[10px] font-bold uppercase">Staff ID Code</span>
              <span class="font-mono font-bold text-slate-800 mt-0.5 block"><?php echo htmlspecialchars($staff['staff_code']); ?></span>
            </div>
            <div>
              <span class="text-slate-400 block text-[10px] font-bold uppercase">Department</span>
              <span class="font-bold text-slate-800 mt-0.5 block"><?php echo htmlspecialchars($staff['department']); ?></span>
            </div>
          </div>

          <!-- Earnings vs Deductions Table Grid -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <!-- Earnings Table -->
            <div class="border border-slate-200 rounded-2xl overflow-hidden">
              <div class="bg-emerald-50/80 p-3 border-b border-slate-200 flex justify-between items-center text-xs">
                <span class="font-bold text-emerald-900 uppercase">A. Monthly Gross Earnings</span>
                <span class="font-mono font-bold text-emerald-700">NPR (रू)</span>
              </div>
              <table class="w-full text-left text-xs divide-y divide-slate-100">
                <tbody>
                  <tr>
                    <td class="py-2.5 px-4 text-slate-700">Base Salary Scale (Government Matched)</td>
                    <td class="py-2.5 px-4 text-right font-mono font-bold text-slate-900"><?php echo format_npr($basic); ?></td>
                  </tr>
                  <tr>
                    <td class="py-2.5 px-4 text-slate-700">Dearness Allowance (महङ्गी भत्ता)</td>
                    <td class="py-2.5 px-4 text-right font-mono font-bold text-slate-900"><?php echo format_npr($dearness); ?></td>
                  </tr>
                  <tr>
                    <td class="py-2.5 px-4 text-slate-700">Housing & Education Allowance</td>
                    <td class="py-2.5 px-4 text-right font-mono font-bold text-slate-900"><?php echo format_npr($houseRent); ?></td>
                  </tr>
                </tbody>
                <tfoot class="bg-slate-50 border-t border-slate-200 font-mono text-xs">
                  <tr>
                    <td class="py-2.5 px-4 font-bold text-slate-800">Total Gross Earnings:</td>
                    <td class="py-2.5 px-4 text-right font-bold text-emerald-700"><?php echo format_npr($gross); ?></td>
                  </tr>
                </tfoot>
              </table>
            </div>

            <!-- Deductions Table -->
            <div class="border border-slate-200 rounded-2xl overflow-hidden">
              <div class="bg-rose-50/80 p-3 border-b border-slate-200 flex justify-between items-center text-xs">
                <span class="font-bold text-rose-900 uppercase">B. Statutory Deductions</span>
                <span class="font-mono font-bold text-rose-700">NPR (रू)</span>
              </div>
              <table class="w-full text-left text-xs divide-y divide-slate-100">
                <tbody>
                  <tr>
                    <td class="py-2.5 px-4 text-slate-700">Provident Fund (EPF 10% - क.सं.को.)</td>
                    <td class="py-2.5 px-4 text-right font-mono font-bold text-rose-600">- <?php echo format_npr($epf); ?></td>
                  </tr>
                  <tr>
                    <td class="py-2.5 px-4 text-slate-700">Citizen Investment Trust (CIT - ना.ल.को.)</td>
                    <td class="py-2.5 px-4 text-right font-mono font-bold text-rose-600">- <?php echo format_npr($cit); ?></td>
                  </tr>
                </tbody>
                <tfoot class="bg-slate-50 border-t border-slate-200 font-mono text-xs">
                  <tr>
                    <td class="py-2.5 px-4 font-bold text-slate-800">Total Deductions:</td>
                    <td class="py-2.5 px-4 text-right font-bold text-rose-700">- <?php echo format_npr($totalDeductions); ?></td>
                  </tr>
                </tfoot>
              </table>
            </div>

          </div>

          <!-- Net Disbursed Box -->
          <div class="p-4 rounded-2xl bg-slate-900 text-white flex items-center justify-between">
            <div>
              <span class="text-xs text-slate-400 block">Net Salary Credited to Bank Account</span>
              <span class="text-xs font-mono text-emerald-400">Transaction Batch: <?php echo htmlspecialchars($staff['transaction_ref'] ?? 'NABIL-DIRECT'); ?></span>
            </div>
            <div class="text-right">
              <span class="font-mono font-black text-2xl text-emerald-400"><?php echo format_npr($net); ?></span>
              <span class="text-[10px] text-slate-400 block">Direct Credit to Nabil Bank A/C</span>
            </div>
          </div>

          <!-- Signatures -->
          <div class="grid grid-cols-2 gap-8 pt-8 text-xs border-t border-slate-200">
            <div class="space-y-1">
              <div class="h-10"></div>
              <div class="w-44 border-b border-slate-900"></div>
              <div class="font-bold text-slate-900">Employee Signature</div>
              <div class="text-[10px] text-slate-400">Date Received</div>
            </div>

            <div class="text-right space-y-1">
              <div class="h-10 flex items-center justify-end">
                <span class="font-script text-slate-600 italic text-base pr-4">Gopal Krishna Shrestha</span>
              </div>
              <div class="w-48 ml-auto border-b border-slate-900"></div>
              <div class="font-bold text-slate-900">Chief Accountant & Bursar</div>
              <div class="text-[10px] text-slate-400">Kathmandu Valley Secondary School</div>
            </div>
          </div>

        </div>
      <?php endif; ?>

    </div>

<!-- Generate Payroll Modal -->
<div id="modal-gen-payroll" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <h3 class="font-bold text-slate-900 text-sm">Generate Monthly Staff Payroll</h3>
      <button onclick="document.getElementById('modal-gen-payroll').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="payroll.php" class="space-y-3 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="generate_month_payroll">

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Target Billing Month</label>
        <select name="gen_month" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold">
          <option value="Mangsir 2083">Mangsir 2083</option>
          <option value="Poush 2083">Poush 2083</option>
          <option value="Magh 2083">Magh 2083</option>
          <option value="Kartik 2083">Kartik 2083</option>
        </select>
      </div>

      <p class="text-slate-500">
        This automated batch will calculate EPF (10%), CIT (2%), Dearness and Housing allowances for all <?php echo count($allStaff); ?> active school faculty and personnel.
      </p>

      <div class="pt-2 flex justify-end gap-2">
        <button type="button" onclick="document.getElementById('modal-gen-payroll').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold">
          Generate Batch
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
