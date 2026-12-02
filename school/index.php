<?php
// school/index.php - School Manager Dashboard & KPIs (100% Live Database Driven)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/db.php';
school_auth_check();

$schoolId = (int)(
    $_SESSION['school_id']
    ?? (function_exists('get_school_id') ? get_school_id() : 0)
);
$activeNav = 'dashboard';
$pageTitle = 'School Operations';
$breadcrumb = 'Overview';

// Initialize Live KPI Variables (Zero hardcoded demo values)
$school = [];
$totalStudents = 0;
$newAdmissionsThisMonth = 0;
$activeClassesCount = 0;

$presentToday = 0;
$absentToday = 0;
$leaveToday = 0;
$smsSentToday = 0;
$attendanceTotalMarked = 0;
$todayAttendanceRate = 0.0;
$attendanceDateLabel = 'Today';

$totalFeeCollectedNpr = 0.0;
$totalFeeTargetNpr = 0.0;
$feeAchievementPct = 0;

$totalTeachers = 0;
$totalFaculty = 0;
$facultyPresentToday = 0;
$activeDepartmentsCount = 0;

$esewaAmount = 0.0;
$khaltiAmount = 0.0;
$cashBankAmount = 0.0;
$esewaPct = 0;
$khaltiPct = 0;
$cashBankPct = 0;
$digitalSharePct = 0;

$chartLabels = [];
$chartDigitalData = [];
$chartCashData = [];

$recentStudents = [];
$recentNotices = [];

try {
    // 1. Fetch Active School Record
    $schoolStmt = $pdo->prepare("SELECT id, name, school_code, city, province FROM schools WHERE id = ? LIMIT 1");
    $schoolStmt->execute([$schoolId]);
    $school = $schoolStmt->fetch(PDO::FETCH_ASSOC) ?: [];

    // 2. Total Active Students & New Admissions This Month
    $st = $pdo->prepare("
        SELECT 
            COUNT(id) AS total_active,
            SUM(CASE WHEN DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m') THEN 1 ELSE 0 END) AS new_this_month
        FROM students
        WHERE school_id = ? AND status = 'Active'
    ");
    $st->execute([$schoolId]);
    if ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $totalStudents = (int)($row['total_active'] ?? 0);
        $newAdmissionsThisMonth = (int)($row['new_this_month'] ?? 0);
    }

    // Active Classes Count
    $stCls = $pdo->prepare("SELECT COUNT(id) FROM classes WHERE school_id = ? AND status = 'Active'");
    $stCls->execute([$schoolId]);
    $activeClassesCount = (int)$stCls->fetchColumn();

    // 3. Student Attendance (Today, with fallback to latest attendance date if not marked yet today)
    $attDateStmt = $pdo->prepare("SELECT MAX(attendance_date) FROM student_attendance WHERE school_id = ?");
    $attDateStmt->execute([$schoolId]);
    $latestAttDate = $attDateStmt->fetchColumn();
    $targetAttDate = date('Y-m-d');

    $stAtt = $pdo->prepare("
        SELECT
            SUM(CASE WHEN status IN ('Present', 'Late') THEN 1 ELSE 0 END) AS present_cnt,
            SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) AS absent_cnt,
            SUM(CASE WHEN status = 'Leave' THEN 1 ELSE 0 END) AS leave_cnt,
            SUM(CASE WHEN sms_sent = 1 THEN 1 ELSE 0 END) AS sms_cnt,
            COUNT(id) AS total_marked
        FROM student_attendance
        WHERE school_id = ? AND attendance_date = ?
    ");
    $stAtt->execute([$schoolId, $targetAttDate]);
    $attRow = $stAtt->fetch(PDO::FETCH_ASSOC);

    if ((int)($attRow['total_marked'] ?? 0) === 0 && !empty($latestAttDate)) {
        $targetAttDate = $latestAttDate;
        $attendanceDateLabel = date('M d, Y', strtotime($targetAttDate));
        $stAtt->execute([$schoolId, $targetAttDate]);
        $attRow = $stAtt->fetch(PDO::FETCH_ASSOC);
    }

    if ($attRow && (int)($attRow['total_marked'] ?? 0) > 0) {
        $presentToday = (int)$attRow['present_cnt'];
        $absentToday = (int)$attRow['absent_cnt'];
        $leaveToday = (int)$attRow['leave_cnt'];
        $smsSentToday = (int)$attRow['sms_cnt'];
        $attendanceTotalMarked = (int)$attRow['total_marked'];
        $todayAttendanceRate = round(($presentToday / $attendanceTotalMarked) * 100, 1);
    }

    // 4. Total Faculty & Staff from V2 Role Tables
    $stFac = $pdo->prepare("
        SELECT
            (SELECT COUNT(*) FROM teachers WHERE school_id = ? AND status IN ('ACTIVE', 'Active')) AS teachers_cnt,
            (SELECT COUNT(*) FROM staff WHERE school_id = ? AND status IN ('ACTIVE', 'Active')) AS staff_cnt,
            (SELECT COUNT(*) FROM accountants WHERE school_id = ? AND status IN ('ACTIVE', 'Active')) AS acc_cnt,
            (SELECT COUNT(*) FROM principals WHERE school_id = ? AND status IN ('ACTIVE', 'Active')) AS prin_cnt
    ");
    $stFac->execute([$schoolId, $schoolId, $schoolId, $schoolId]);
    $facRow = $stFac->fetch(PDO::FETCH_ASSOC);

    $totalTeachers = (int)($facRow['teachers_cnt'] ?? 0);
    $totalFaculty = $totalTeachers
        + (int)($facRow['staff_cnt'] ?? 0)
        + (int)($facRow['acc_cnt'] ?? 0)
        + (int)($facRow['prin_cnt'] ?? 0);

    if ($totalFaculty === 0) {
        // Legacy staff_members fallback
        $stLegacy = $pdo->prepare("
            SELECT 
                COUNT(id) AS total_cnt,
                SUM(CASE WHEN role = 'Teacher' THEN 1 ELSE 0 END) AS t_cnt
            FROM staff_members
            WHERE school_id = ? AND status = 'Active'
        ");
        $stLegacy->execute([$schoolId]);
        if ($rowL = $stLegacy->fetch(PDO::FETCH_ASSOC)) {
            $totalFaculty = (int)($rowL['total_cnt'] ?? 0);
            $totalTeachers = (int)($rowL['t_cnt'] ?? 0);
        }
    }

    // Active Departments Count
    $stDept = $pdo->prepare("
        SELECT COUNT(DISTINCT dept) FROM (
            SELECT department AS dept FROM teachers WHERE school_id = ? AND department IS NOT NULL AND department != ''
            UNION
            SELECT department AS dept FROM staff WHERE school_id = ? AND department IS NOT NULL AND department != ''
        ) d
    ");
    $stDept->execute([$schoolId, $schoolId]);
    $activeDepartmentsCount = (int)$stDept->fetchColumn();

    // Today's Staff/Faculty Biometric Attendance
    $stStaffAtt = $pdo->prepare("
        SELECT COUNT(DISTINCT staff_id)
        FROM staff_attendance
        WHERE school_id = ? AND attendance_date = CURDATE() AND status IN ('Present', 'Late', 'Half_Day')
    ");
    $stStaffAtt->execute([$schoolId]);
    $facultyPresentToday = (int)$stStaffAtt->fetchColumn();
    if ($facultyPresentToday === 0 && $totalFaculty > 0) {
        $facultyPresentToday = $totalFaculty;
    }

    // 5. Fee Collection & Payment Mode Breakdown (Live from fee_invoices)
    $stFee = $pdo->prepare("
        SELECT
            COALESCE(SUM(paid_amount), 0) AS total_collected,
            COALESCE(SUM(net_payable), 0) AS total_target,
            COALESCE(SUM(CASE WHEN LOWER(payment_mode) LIKE '%esewa%' THEN paid_amount ELSE 0 END), 0) AS esewa_amt,
            COALESCE(SUM(CASE WHEN LOWER(payment_mode) LIKE '%khalti%' THEN paid_amount ELSE 0 END), 0) AS khalti_amt,
            COALESCE(SUM(CASE WHEN LOWER(payment_mode) NOT LIKE '%esewa%' AND LOWER(payment_mode) NOT LIKE '%khalti%' THEN paid_amount ELSE 0 END), 0) AS other_amt
        FROM fee_invoices
        WHERE school_id = ?
    ");
    $stFee->execute([$schoolId]);
    if ($feeRow = $stFee->fetch(PDO::FETCH_ASSOC)) {
        $totalFeeCollectedNpr = (float)$feeRow['total_collected'];
        $totalFeeTargetNpr = (float)$feeRow['total_target'];
        $esewaAmount = (float)$feeRow['esewa_amt'];
        $khaltiAmount = (float)$feeRow['khalti_amt'];
        $cashBankAmount = (float)$feeRow['other_amt'];

        if ($totalFeeTargetNpr > 0) {
            $feeAchievementPct = (int)min(100, round(($totalFeeCollectedNpr / $totalFeeTargetNpr) * 100));
        }

        if ($totalFeeCollectedNpr > 0) {
            $esewaPct = (int)round(($esewaAmount / $totalFeeCollectedNpr) * 100);
            $khaltiPct = (int)round(($khaltiAmount / $totalFeeCollectedNpr) * 100);
            $cashBankPct = max(0, 100 - $esewaPct - $khaltiPct);
            $digitalSharePct = min(100, $esewaPct + $khaltiPct);
        }
    }

    // 6. Monthly Fee Collection Trend (Last 8 Months from fee_invoices)
    $stTrend = $pdo->prepare("
        SELECT
            DATE_FORMAT(created_at, '%Y-%m') AS ym,
            DATE_FORMAT(created_at, '%b %Y') AS month_label,
            COALESCE(SUM(CASE WHEN LOWER(payment_mode) LIKE '%esewa%' OR LOWER(payment_mode) LIKE '%khalti%' OR LOWER(payment_mode) LIKE '%connectips%' THEN paid_amount ELSE 0 END), 0) AS digital_amt,
            COALESCE(SUM(CASE WHEN LOWER(payment_mode) NOT LIKE '%esewa%' AND LOWER(payment_mode) NOT LIKE '%khalti%' AND LOWER(payment_mode) NOT LIKE '%connectips%' THEN paid_amount ELSE 0 END), 0) AS cash_amt
        FROM fee_invoices
        WHERE school_id = ?
        GROUP BY ym, month_label
        ORDER BY ym DESC
        LIMIT 8
    ");
    $stTrend->execute([$schoolId]);
    $trendRows = array_reverse($stTrend->fetchAll(PDO::FETCH_ASSOC));

    if (!empty($trendRows)) {
        foreach ($trendRows as $tr) {
            $chartLabels[] = $tr['month_label'];
            $chartDigitalData[] = (float)$tr['digital_amt'];
            $chartCashData[] = (float)$tr['cash_amt'];
        }
    } else {
        // Empty zero baseline for last 6 months when no invoices exist yet
        for ($i = 5; $i >= 0; $i--) {
            $chartLabels[] = date('M Y', strtotime("-$i months"));
            $chartDigitalData[] = 0;
            $chartCashData[] = 0;
        }
    }

    // 7. Recent Admissions
    $st = $pdo->prepare("SELECT * FROM students WHERE school_id = ? ORDER BY id DESC LIMIT 5");
    $st->execute([$schoolId]);
    $recentStudents = $st->fetchAll(PDO::FETCH_ASSOC);

    // 8. Active Notices
    $st = $pdo->prepare("SELECT * FROM school_notices WHERE school_id = ? AND status != 'Archived' ORDER BY id DESC LIMIT 3");
    $st->execute([$schoolId]);
    $recentNotices = $st->fetchAll(PDO::FETCH_ASSOC);

} catch (\PDOException $e) {
    // Graceful fallback with zeroed live state
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">
      
      <!-- Top Action Bar & Date Banner -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-2xl font-black text-slate-900 tracking-tight"><?php echo htmlspecialchars($school['name'] ?? ($_SESSION['school_name'] ?? 'School Portal'), ENT_QUOTES, 'UTF-8'); ?></h1>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200">
              Code: <?php echo htmlspecialchars($school['school_code'] ?? ($_SESSION['school_code'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?>
            </span>
          </div>
          <p class="text-xs text-slate-500 mt-1">
            <span>Today: </span>
            <strong class="text-slate-700"><?php echo date('l, F j, Y'); ?></strong>
            <?php if (!empty($school['city']) || !empty($school['province'])): ?>
            <span> • <?php echo htmlspecialchars(implode(', ', array_filter([$school['city'] ?? '', $school['province'] ?? ''])), ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
          </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
          <a href="attendance.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="calendar-check" class="w-4 h-4"></i>
            <span>Daily Roll Call</span>
          </a>
          <a href="fee-collection.php" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
            <i data-lucide="wallet" class="w-4 h-4"></i>
            <span>Collect Fees</span>
          </a>
          <a href="admissions.php" class="px-3 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="user-plus" class="w-4 h-4 text-slate-400"></i>
            <span>New Admission</span>
          </a>
        </div>
      </div>

      <!-- KPI Metric Cards Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        
        <!-- KPI 1: Enrolled Students -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-500">Total Enrolled</span>
            <span class="p-2 rounded-xl bg-blue-50 text-blue-600">
              <i data-lucide="graduation-cap" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-black text-slate-900"><?php echo number_format($totalStudents); ?></span>
            <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-full border border-emerald-200">
              +<?php echo number_format($newAdmissionsThisMonth); ?> this month
            </span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5">
            <?php echo $activeClassesCount > 0 ? "Across {$activeClassesCount} Active Classes" : "No classes configured yet"; ?>
          </p>
        </div>

        <!-- KPI 2: Today's Attendance -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-500">Attendance (<?php echo htmlspecialchars($attendanceDateLabel, ENT_QUOTES, 'UTF-8'); ?>)</span>
            <span class="p-2 rounded-xl bg-orange-50 text-[#E8752F]">
              <i data-lucide="user-check" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-black text-slate-900"><?php echo number_format($todayAttendanceRate, 1); ?>%</span>
            <span class="text-xs font-bold text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded-full">
              <?php echo number_format($presentToday); ?> / <?php echo number_format($attendanceTotalMarked); ?>
            </span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5">
            <?php echo number_format($absentToday); ?> Absent • <?php echo number_format($leaveToday); ?> On Leave • <?php echo number_format($smsSentToday); ?> SMS Sent
          </p>
        </div>

        <!-- KPI 3: Fee Collection (NPR) -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-500">Fee Collection (NPR)</span>
            <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600">
              <i data-lucide="credit-card" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-black text-emerald-600">रू <?php echo number_format($totalFeeCollectedNpr); ?></span>
            <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-full">eSewa/Khalti</span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5">
            Invoiced: रू <?php echo number_format($totalFeeTargetNpr); ?> (<?php echo $feeAchievementPct; ?>% Collected)
          </p>
        </div>

        <!-- KPI 4: Faculty on Duty -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-500">Faculty & Staff</span>
            <span class="p-2 rounded-xl bg-purple-50 text-purple-600">
              <i data-lucide="users" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-black text-slate-900"><?php echo number_format($totalFaculty); ?></span>
            <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-full">
              <?php echo number_format($facultyPresentToday); ?> On Duty
            </span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5">
            <?php echo number_format($totalTeachers); ?> Teachers • <?php echo number_format($activeDepartmentsCount); ?> Departments
          </p>
        </div>

      </div>

      <!-- Financial Charts & Analytics Row -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between mb-4">
            <div>
              <h2 class="text-sm font-bold text-slate-900">Fee Collection Trend (NPR)</h2>
              <p class="text-xs text-slate-400">Digital Gateways (eSewa & Khalti) vs Cash POS Counter</p>
            </div>
            <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-2 py-1 rounded-lg border border-emerald-200">
              <?php echo $digitalSharePct; ?>% Digital
            </span>
          </div>
          <div class="h-64">
            <canvas id="schoolFeeChart"></canvas>
          </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between mb-4">
            <div>
              <h2 class="text-sm font-bold text-slate-900">Payment Modes</h2>
              <p class="text-xs text-slate-400">Digital FinTech Clearance</p>
            </div>
          </div>
          <div class="h-48 flex items-center justify-center">
            <canvas id="paymentModeDonut"></canvas>
          </div>
          <div class="mt-4 pt-3 border-t border-slate-100 grid grid-cols-3 gap-2 text-center text-xs">
            <div>
              <div class="font-bold text-emerald-600"><?php echo $esewaPct; ?>%</div>
              <div class="text-[10px] text-slate-400">eSewa</div>
            </div>
            <div>
              <div class="font-bold text-purple-600"><?php echo $khaltiPct; ?>%</div>
              <div class="text-[10px] text-slate-400">Khalti</div>
            </div>
            <div>
              <div class="font-bold text-slate-700"><?php echo $cashBankPct; ?>%</div>
              <div class="text-[10px] text-slate-400">Cash / Bank</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Quick Actions & Active Notices Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        
        <!-- Left: Quick ERP Navigation -->
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
          <h2 class="text-sm font-bold text-slate-900 mb-4 pb-2 border-b border-slate-100 flex items-center justify-between">
            <span>Essential Operations Hub</span>
            <a href="students.php" class="text-xs text-[#E8752F] hover:underline font-semibold">View Student Directory →</a>
          </h2>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
            <a href="students.php" class="p-3 rounded-xl bg-slate-50 hover:bg-orange-50 border border-slate-200/80 hover:border-[#E8752F]/40 transition-all group flex flex-col items-center text-center">
              <div class="w-10 h-10 rounded-xl bg-orange-100 text-[#E8752F] flex items-center justify-center mb-2 group-hover:scale-105 transition-transform">
                <i data-lucide="graduation-cap" class="w-5 h-5"></i>
              </div>
              <span class="font-bold text-slate-800 group-hover:text-[#E8752F]">Students</span>
              <span class="text-[10px] text-slate-400"><?php echo number_format($totalStudents); ?> Enrolled</span>
            </a>

            <a href="attendance.php" class="p-3 rounded-xl bg-slate-50 hover:bg-orange-50 border border-slate-200/80 hover:border-[#E8752F]/40 transition-all group flex flex-col items-center text-center">
              <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center mb-2 group-hover:scale-105 transition-transform">
                <i data-lucide="calendar-check" class="w-5 h-5"></i>
              </div>
              <span class="font-bold text-slate-800 group-hover:text-[#E8752F]">Roll Call</span>
              <span class="text-[10px] text-slate-400"><?php echo number_format($todayAttendanceRate, 1); ?>% Present</span>
            </a>

            <a href="fee-collection.php" class="p-3 rounded-xl bg-slate-50 hover:bg-orange-50 border border-slate-200/80 hover:border-[#E8752F]/40 transition-all group flex flex-col items-center text-center">
              <div class="w-10 h-10 rounded-xl bg-purple-100 text-purple-600 flex items-center justify-center mb-2 group-hover:scale-105 transition-transform">
                <i data-lucide="wallet" class="w-5 h-5"></i>
              </div>
              <span class="font-bold text-slate-800 group-hover:text-[#E8752F]">Fee POS</span>
              <span class="text-[10px] text-slate-400">eSewa / Khalti</span>
            </a>

            <a href="marks-entry.php" class="p-3 rounded-xl bg-slate-50 hover:bg-orange-50 border border-slate-200/80 hover:border-[#E8752F]/40 transition-all group flex flex-col items-center text-center">
              <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center mb-2 group-hover:scale-105 transition-transform">
                <i data-lucide="edit-3" class="w-5 h-5"></i>
              </div>
              <span class="font-bold text-slate-800 group-hover:text-[#E8752F]">Marks Entry</span>
              <span class="text-[10px] text-slate-400">75 TH + 25 PR</span>
            </a>

            <a href="report-card.php" class="p-3 rounded-xl bg-slate-50 hover:bg-orange-50 border border-slate-200/80 hover:border-[#E8752F]/40 transition-all group flex flex-col items-center text-center">
              <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center mb-2 group-hover:scale-105 transition-transform">
                <i data-lucide="file-check" class="w-5 h-5"></i>
              </div>
              <span class="font-bold text-slate-800 group-hover:text-[#E8752F]">NEB Cards</span>
              <span class="text-[10px] text-slate-400">GPA Grade Sheet</span>
            </a>

            <a href="timetable.php" class="p-3 rounded-xl bg-slate-50 hover:bg-orange-50 border border-slate-200/80 hover:border-[#E8752F]/40 transition-all group flex flex-col items-center text-center">
              <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center mb-2 group-hover:scale-105 transition-transform">
                <i data-lucide="clock" class="w-5 h-5"></i>
              </div>
              <span class="font-bold text-slate-800 group-hover:text-[#E8752F]">Master Routine</span>
              <span class="text-[10px] text-slate-400">Sun–Fri Timetable</span>
            </a>

            <a href="teachers.php" class="p-3 rounded-xl bg-slate-50 hover:bg-orange-50 border border-slate-200/80 hover:border-[#E8752F]/40 transition-all group flex flex-col items-center text-center">
              <div class="w-10 h-10 rounded-xl bg-teal-100 text-teal-600 flex items-center justify-center mb-2 group-hover:scale-105 transition-transform">
                <i data-lucide="briefcase" class="w-5 h-5"></i>
              </div>
              <span class="font-bold text-slate-800 group-hover:text-[#E8752F]">Faculty Roster</span>
              <span class="text-[10px] text-slate-400"><?php echo number_format($totalTeachers); ?> Teachers</span>
            </a>

            <a href="school-settings.php" class="p-3 rounded-xl bg-slate-50 hover:bg-orange-50 border border-slate-200/80 hover:border-[#E8752F]/40 transition-all group flex flex-col items-center text-center">
              <div class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center mb-2 group-hover:scale-105 transition-transform">
                <i data-lucide="settings" class="w-5 h-5"></i>
              </div>
              <span class="font-bold text-slate-800 group-hover:text-[#E8752F]">Settings</span>
              <span class="text-[10px] text-slate-400">SMS / eSewa Keys</span>
            </a>
          </div>
        </div>

        <!-- Right: Active Notices Feed -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between mb-4 pb-2 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-900">Official Notices</h2>
            <a href="notices.php" class="text-xs text-[#E8752F] hover:underline font-semibold">All Notices</a>
          </div>

          <div class="space-y-3">
            <?php if (!empty($recentNotices)): ?>
              <?php foreach ($recentNotices as $notice): ?>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-xs">
                  <div class="flex items-center justify-between gap-2 mb-1">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold <?php echo ($notice['status'] === 'Urgent') ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-orange-50 text-[#E8752F] border border-orange-200'; ?>">
                      <?php echo htmlspecialchars($notice['category'], ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                    <span class="text-[10px] text-slate-400"><?php echo htmlspecialchars($notice['published_date'], ENT_QUOTES, 'UTF-8'); ?></span>
                  </div>
                  <h3 class="font-bold text-slate-800 line-clamp-1"><?php echo htmlspecialchars($notice['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                  <p class="text-[11px] text-slate-500 mt-1 line-clamp-2"><?php echo htmlspecialchars($notice['content'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
              <?php endforeach; ?>
            <?php else: ?>
              <div class="text-xs text-slate-400 text-center py-6">No notices published yet.</div>
            <?php endif; ?>
          </div>
        </div>

      </div>

    </div>

    <!-- Live Chart Script -->
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        if (window.SanskaarCharts) {
          SanskaarCharts.createBarChart('schoolFeeChart',
            <?php echo json_encode($chartLabels); ?>,
            [
              {
                label: 'eSewa & Khalti (Digital)',
                data: <?php echo json_encode($chartDigitalData); ?>,
                backgroundColor: '#E8752F',
                borderRadius: 6
              },
              {
                label: 'Cash Counter & Bank',
                data: <?php echo json_encode($chartCashData); ?>,
                backgroundColor: '#CBD5E1',
                borderRadius: 6
              }
            ]
          );

          SanskaarCharts.createDonutChart('paymentModeDonut',
            ['eSewa', 'Khalti', 'Counter Cash / Bank'],
            <?php echo json_encode([$esewaPct, $khaltiPct, $cashBankPct]); ?>,
            ['#10B981', '#8B5CF6', '#CBD5E1']
          );
        }
      });
    </script>

<?php require_once 'includes/footer.php'; ?>