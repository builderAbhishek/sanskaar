<?php
// accountant/financial-reports.php - Financial Statements & Profit and Loss Statement
session_start();
require_once 'includes/db.php';
accountant_auth_check();

$schoolId = get_school_id();
$activeNav = 'financial-reports';
$pageTitle = 'Financial Statements';
$breadcrumb = 'Reports';

// Real Data Calculations
$tuitionIncome = 0.0;
$labIncome = 0.0;
$transportIncome = 0.0;
$totalFeeIncome = 0.0;

try {
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(SUM(paid_amount), 0) as total_paid,
            COALESCE(SUM(tuition_fee), 0) as total_tuition,
            COALESCE(SUM(lab_fee + activity_fee), 0) as total_lab,
            COALESCE(SUM(transport_fee), 0) as total_transport
        FROM fee_invoices 
        WHERE school_id = ?
    ");
    $stmt->execute([$schoolId]);
    $res = $stmt->fetch();
    $totalFeeIncome = (float)($res['total_paid'] ?? 0);
    $tuitionIncome = (float)($res['total_tuition'] ?? 0);
    $labIncome = (float)($res['total_lab'] ?? 0);
    $transportIncome = (float)($res['total_transport'] ?? 0);
} catch (\Exception $e) {}

$otherIncome = 0.0;
try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM school_income WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $otherIncome = (float)$stmt->fetchColumn();
} catch (\Exception $e) {}

$grossRevenue = $totalFeeIncome + $otherIncome;

// Operating Expenses
$operatingExpenses = 0.0;
$utilExpenses = 0.0;
$fuelExpenses = 0.0;
$labSupplies = 0.0;

try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM school_expenses WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $operatingExpenses = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM school_expenses WHERE school_id = ? AND category LIKE '%Utilities%'");
    $stmt->execute([$schoolId]);
    $utilExpenses = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM school_expenses WHERE school_id = ? AND category LIKE '%Fuel%'");
    $stmt->execute([$schoolId]);
    $fuelExpenses = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM school_expenses WHERE school_id = ? AND (category LIKE '%Lab%' OR category LIKE '%Supplies%')");
    $stmt->execute([$schoolId]);
    $labSupplies = (float)$stmt->fetchColumn();
} catch (\Exception $e) {}

// Payroll Expenditure
$payrollExpenditure = 0.0;
try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(net_salary), 0) FROM staff_salaries WHERE school_id = ? AND status = 'Paid'");
    $stmt->execute([$schoolId]);
    $payrollExpenditure = (float)$stmt->fetchColumn();
} catch (\Exception $e) {}

$totalExpenditure = $operatingExpenses + $payrollExpenditure;
$netSurplus = $grossRevenue - $totalExpenditure;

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Statement of Comprehensive Income (P&L)</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Fiscal Year 2083/84 (All figures in NPR / रू)</p>
        </div>
        <div class="flex items-center gap-2 no-print">
          <button onclick="window.print()" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="printer" class="w-4 h-4 text-slate-400"></i>
            <span>Print Financial Audit</span>
          </button>
        </div>
      </div>

      <!-- Financial Performance Summary Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Gross Operating Revenue</span>
          <div class="text-2xl font-black text-emerald-600 mt-1"><?php echo format_npr($grossRevenue); ?></div>
          <span class="text-[11px] text-slate-500">Fees + Non-tuition income</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Payroll Expenditure</span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo format_npr($payrollExpenditure); ?></div>
          <span class="text-[11px] text-slate-500">Faculty & Staff Compensation</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Operating Expenses</span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo format_npr($operatingExpenses); ?></div>
          <span class="text-[11px] text-slate-500">Utilities, Fuel, Maintenance</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Net Operating Surplus</span>
          <div class="text-2xl font-black text-emerald-600 mt-1"><?php echo format_npr($netSurplus); ?></div>
          <span class="text-[11px] text-emerald-700 font-bold">Surplus Reinvested</span>
        </div>
      </div>

      <!-- Statement of Comprehensive Income Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden printable-area">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Audited Income & Expenditure Statement</h3>
          <span class="text-xs text-slate-400">Session 2083-84 (Baisakh - Mangsir)</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Accounting Particulars & Headings</th>
                <th class="py-3 px-4 font-semibold text-right">Fiscal Year-to-Date (NPR / रू)</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-slate-700">
              <!-- Revenue Section -->
              <tr class="bg-slate-50 font-sans font-bold text-slate-900">
                <td colspan="2" class="py-2.5 px-4">I. REVENUE FROM ACADEMIC & OPERATING ACTIVITIES</td>
              </tr>
              <tr>
                <td class="py-2.5 px-4 font-sans text-slate-700 pl-8">Classroom Tuition Fees Received</td>
                <td class="py-2.5 px-4 text-right font-bold text-slate-900"><?php echo format_npr($tuitionIncome); ?></td>
              </tr>
              <tr>
                <td class="py-2.5 px-4 font-sans text-slate-700 pl-8">Science Practical & Computer Lab Fees</td>
                <td class="py-2.5 px-4 text-right font-bold text-slate-900"><?php echo format_npr($labIncome); ?></td>
              </tr>
              <tr>
                <td class="py-2.5 px-4 font-sans text-slate-700 pl-8">School Bus Transportation Fees</td>
                <td class="py-2.5 px-4 text-right font-bold text-slate-900"><?php echo format_npr($transportIncome); ?></td>
              </tr>
              <tr>
                <td class="py-2.5 px-4 font-sans text-slate-700 pl-8">Other Institutional Income (Brochures, Rentals, Leases)</td>
                <td class="py-2.5 px-4 text-right font-bold text-slate-900"><?php echo format_npr($otherIncome); ?></td>
              </tr>
              <tr class="bg-emerald-50/60 font-bold text-emerald-900 font-sans">
                <td class="py-2.5 px-4">TOTAL GROSS OPERATING REVENUE (A)</td>
                <td class="py-2.5 px-4 text-right font-mono text-emerald-700 text-sm"><?php echo format_npr($grossRevenue); ?></td>
              </tr>

              <!-- Expenditure Section -->
              <tr class="bg-slate-50 font-sans font-bold text-slate-900">
                <td colspan="2" class="py-2.5 px-4">II. OPERATING & ADMINISTRATIVE EXPENDITURES</td>
              </tr>
              <tr>
                <td class="py-2.5 px-4 font-sans text-slate-700 pl-8">Faculty & Support Staff Payroll Compensation</td>
                <td class="py-2.5 px-4 text-right font-bold text-slate-900"><?php echo format_npr($payrollExpenditure); ?></td>
              </tr>
              <tr>
                <td class="py-2.5 px-4 font-sans text-slate-700 pl-8">Utilities & Electricity (Nepal Electricity Authority)</td>
                <td class="py-2.5 px-4 text-right font-bold text-slate-900"><?php echo format_npr($utilExpenses); ?></td>
              </tr>
              <tr>
                <td class="py-2.5 px-4 font-sans text-slate-700 pl-8">School Bus Fleet Fuel, Lubricants & Maintenance</td>
                <td class="py-2.5 px-4 text-right font-bold text-slate-900"><?php echo format_npr($fuelExpenses); ?></td>
              </tr>
              <tr>
                <td class="py-2.5 px-4 font-sans text-slate-700 pl-8">Science Lab Consumables & Examination Printing</td>
                <td class="py-2.5 px-4 text-right font-bold text-slate-900"><?php echo format_npr($labSupplies); ?></td>
              </tr>
              <tr class="bg-rose-50/60 font-bold text-rose-900 font-sans">
                <td class="py-2.5 px-4">TOTAL OPERATING EXPENDITURES (B)</td>
                <td class="py-2.5 px-4 text-right font-mono text-rose-700 text-sm"><?php echo format_npr($totalExpenditure); ?></td>
              </tr>

              <!-- Net Result -->
              <tr class="bg-slate-900 text-white font-bold font-sans text-sm">
                <td class="py-3 px-4">NET OPERATING SURPLUS / (DEFICIT) (A - B)</td>
                <td class="py-3 px-4 text-right font-mono text-emerald-400 text-base"><?php echo format_npr($netSurplus); ?></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
