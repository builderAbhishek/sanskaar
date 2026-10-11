<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$activeNav = 'reports';
$pageTitle = 'Platform Reports';
$breadcrumb = 'Analytics';

// -------------------------------------------------------------
// Filters & Parameters
// -------------------------------------------------------------
$provinceFilter = trim($_GET['province'] ?? '');
$statusFilter = trim($_GET['status'] ?? 'Active');
$search = trim($_GET['search'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');

// Validate dates if supplied
if ($dateFrom !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $dateFrom = '';
}
if ($dateTo !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $dateTo = '';
}

// Build query conditions
$whereClauses = ["1=1"];
$params = [];

if ($provinceFilter !== '' && $provinceFilter !== 'All Provinces') {
    $whereClauses[] = "s.province = ?";
    $params[] = $provinceFilter;
}

if ($statusFilter !== '' && $statusFilter !== 'All Statuses') {
    $whereClauses[] = "s.status = ?";
    $params[] = $statusFilter;
}

if ($search !== '') {
    $whereClauses[] = "(s.name LIKE ? OR s.school_code LIKE ? OR s.city LIKE ?)";
    $term = "%$search%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if ($dateFrom !== '') {
    $whereClauses[] = "s.joined_date >= ?";
    $params[] = $dateFrom;
}

if ($dateTo !== '') {
    $whereClauses[] = "s.joined_date <= ?";
    $params[] = $dateTo;
}

$whereSql = implode(" AND ", $whereClauses);

// -------------------------------------------------------------
// 1. CSV EXPORT HANDLER
// -------------------------------------------------------------
if (isset($_GET['export']) && in_array($_GET['export'], ['provincial', 'schools', 'executive'])) {
    $exportType = $_GET['export'];
    $filename = "sanskaar_report_{$exportType}_" . date('Y-m-d') . ".csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');
    // Output UTF-8 BOM for Microsoft Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    if ($exportType === 'provincial') {
        fputcsv($output, ['Sanskaar ERP - Provincial School Expansion Report']);
        fputcsv($output, ['Generated On', date('Y-m-d H:i:s'), 'Admin ID', (string)$_SESSION['admin_id']]);
        fputcsv($output, ['Filter: Province', $provinceFilter ?: 'All Provinces', 'Filter: Status', $statusFilter ?: 'All Statuses']);
        fputcsv($output, []);
        fputcsv($output, ['Province', 'Active Schools', 'Total Students Digitized', 'Monthly Billing (NPR)', 'Avg Students/School', 'Share of Platform Students (%)']);

        $stmt = $pdo->prepare("SELECT 
            COALESCE(NULLIF(s.province, ''), 'Unspecified') AS province_name,
            COUNT(s.id) AS active_schools,
            COALESCE(SUM(s.student_count), 0) AS total_students,
            COALESCE(SUM(COALESCE(s.monthly_billing_npr, s.monthly_billing, 0)), 0) AS monthly_billing
        FROM schools s
        WHERE $whereSql
        GROUP BY province_name
        ORDER BY total_students DESC");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totStudents = array_sum(array_column($rows, 'total_students')) ?: 1;
        $sumSchools = 0;
        $sumStudents = 0;
        $sumBilling = 0;

        foreach ($rows as $r) {
            $avgSize = $r['active_schools'] > 0 ? round($r['total_students'] / $r['active_schools']) : 0;
            $share = round(($r['total_students'] / $totStudents) * 100, 1) . '%';
            $sumSchools += (int)$r['active_schools'];
            $sumStudents += (int)$r['total_students'];
            $sumBilling += (float)$r['monthly_billing'];

            fputcsv($output, [
                $r['province_name'],
                $r['active_schools'],
                $r['total_students'],
                number_format((float)$r['monthly_billing'], 2, '.', ''),
                $avgSize,
                $share
            ]);
        }
        fputcsv($output, ['TOTAL', $sumSchools, $sumStudents, number_format($sumBilling, 2, '.', ''), $sumSchools > 0 ? round($sumStudents / $sumSchools) : 0, '100%']);

    } elseif ($exportType === 'schools') {
        fputcsv($output, ['Sanskaar ERP - Institution Analytics & Directory Report']);
        fputcsv($output, ['Generated On', date('Y-m-d H:i:s'), 'Admin ID', (string)$_SESSION['admin_id']]);
        fputcsv($output, []);
        fputcsv($output, ['School Code', 'School Name', 'Province', 'City', 'Plan Tier', 'Enrolled Students', 'Teachers', 'Monthly Billing (NPR)', 'Status', 'Joined Date']);

        $stmt = $pdo->prepare("SELECT 
            s.school_code, s.name, s.province, s.city, s.plan_tier,
            s.student_count, s.teacher_count, 
            COALESCE(s.monthly_billing_npr, s.monthly_billing, 0) AS monthly_billing,
            s.status, s.joined_date
        FROM schools s
        WHERE $whereSql
        ORDER BY s.student_count DESC, s.id DESC");
        $stmt->execute($params);
        $schoolsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($schoolsList as $sch) {
            fputcsv($output, [
                $sch['school_code'],
                $sch['name'],
                $sch['province'] ?: 'Unspecified',
                $sch['city'] ?: '',
                $sch['plan_tier'] ?: 'Standard',
                (int)$sch['student_count'],
                (int)$sch['teacher_count'],
                number_format((float)$sch['monthly_billing'], 2, '.', ''),
                $sch['status'],
                $sch['joined_date'] ?: ''
            ]);
        }
    } elseif ($exportType === 'executive') {
        // Executive Deck metrics export
        fputcsv($output, ['Sanskaar ERP - SaaS Executive Summary Deck']);
        fputcsv($output, ['Date', date('Y-m-d H:i:s'), 'Platform', 'Nepal Cloud School ERP']);
        fputcsv($output, []);

        $stmt = $pdo->prepare("SELECT 
            COUNT(s.id) AS total_schools,
            COALESCE(SUM(s.student_count), 0) AS total_students,
            COALESCE(SUM(COALESCE(s.monthly_billing_npr, s.monthly_billing, 0)), 0) AS total_mrr
        FROM schools s
        WHERE $whereSql");
        $stmt->execute($params);
        $kpiSummary = $stmt->fetch(PDO::FETCH_ASSOC);

        $totMrr = (float)$kpiSummary['total_mrr'];
        fputcsv($output, ['Metric', 'Value']);
        fputcsv($output, ['Active School Tenants', (int)$kpiSummary['total_schools']]);
        fputcsv($output, ['Total Students Digitized', (int)$kpiSummary['total_students']]);
        fputcsv($output, ['Monthly Recurring Revenue (MRR NPR)', number_format($totMrr, 2, '.', '')]);
        fputcsv($output, ['Annual Run Rate (ARR NPR)', number_format($totMrr * 12, 2, '.', '')]);
    }

    fclose($output);
    exit;
}

// -------------------------------------------------------------
// 2. SQL AGGREGATION & DATA EXTRACTION
// -------------------------------------------------------------
$provincialStats = [];
$totalStudentsGlobal = 0;
$totalSchoolsGlobal = 0;
$totalMrrGlobal = 0.0;
$totalTeachersGlobal = 0;

try {
    // KPI aggregation
    $kpiStmt = $pdo->prepare("SELECT 
        COUNT(s.id) AS total_schools,
        COALESCE(SUM(s.student_count), 0) AS total_students,
        COALESCE(SUM(s.teacher_count), 0) AS total_teachers,
        COALESCE(SUM(COALESCE(s.monthly_billing_npr, s.monthly_billing, 0)), 0) AS total_mrr
    FROM schools s
    WHERE $whereSql");
    $kpiStmt->execute($params);
    $kpiRow = $kpiStmt->fetch(PDO::FETCH_ASSOC);

    if ($kpiRow) {
        $totalSchoolsGlobal = (int)$kpiRow['total_schools'];
        $totalStudentsGlobal = (int)$kpiRow['total_students'];
        $totalTeachersGlobal = (int)$kpiRow['total_teachers'];
        $totalMrrGlobal = (float)$kpiRow['total_mrr'];
    }

    // Provincial breakdown
    $provStmt = $pdo->prepare("SELECT 
        COALESCE(NULLIF(s.province, ''), 'Unspecified') AS province_name,
        COUNT(s.id) AS active_schools,
        COALESCE(SUM(s.student_count), 0) AS total_students,
        COALESCE(SUM(COALESCE(s.monthly_billing_npr, s.monthly_billing, 0)), 0) AS monthly_billing,
        COALESCE(SUM(s.teacher_count), 0) AS total_teachers
    FROM schools s
    WHERE $whereSql
    GROUP BY province_name
    ORDER BY total_students DESC");
    $provStmt->execute($params);
    $provincialStats = $provStmt->fetchAll(PDO::FETCH_ASSOC);

    // Filtered School directory list
    $schStmt = $pdo->prepare("SELECT 
        s.id, s.school_code, s.name, s.province, s.city, s.plan_tier,
        s.student_count, s.teacher_count, 
        COALESCE(s.monthly_billing_npr, s.monthly_billing, 0) AS monthly_billing,
        s.joined_date, s.status
    FROM schools s
    WHERE $whereSql
    ORDER BY s.student_count DESC, s.id DESC");
    $schStmt->execute($params);
    $schoolsList = $schStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Reports Query Error: " . $e->getMessage());
    $provincialStats = [];
    $schoolsList = [];
}

// Verified collected revenue (Only Settled / Verified payments)
$verifiedRevenue = 0.0;
try {
    $revStmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status IN ('Settled', 'Verified', 'Completed')");
    $verifiedRevenue = (float)$revStmt->fetchColumn();
} catch (PDOException $e) {
    $verifiedRevenue = 0.0;
}

// Available provinces for filter dropdown
$allProvincesList = [
    'Bagmati', 'Madhesh Province', 'Gandaki', 'Koshi', 'Lumbini', 'Karnali', 'Sudurpashchim'
];

// -------------------------------------------------------------
// 3. CHART DATA PREPARATION
// -------------------------------------------------------------
// Chart 1: Student distribution by Province / School
$studentChartLabels = [];
$studentChartData = [];

if (!empty($provincialStats)) {
    foreach ($provincialStats as $p) {
        $studentChartLabels[] = $p['province_name'];
        $studentChartData[] = (int)$p['total_students'];
    }
} else {
    $studentChartLabels = ['No Data'];
    $studentChartData = [0];
}

// Chart 2: Schools by Province Donut Chart
$donutLabels = [];
$donutData = [];
$donutColors = ['#E8752F', '#3B82F6', '#10B981', '#F59E0B', '#8B5CF6', '#EC4899', '#06B6D4'];

if (!empty($provincialStats)) {
    foreach ($provincialStats as $p) {
        $donutLabels[] = $p['province_name'];
        $donutData[] = (int)$p['active_schools'];
    }
} else {
    $donutLabels = ['No Data'];
    $donutData = [0];
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<!-- Main Viewport Area -->
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>

  <!-- Main Viewport Page Content -->
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div id="printable-document" class="max-w-7xl mx-auto w-full">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="admin_reports"><?php echo t('admin_reports', 'SaaS Platform Growth & Analytics'); ?></h1>
          <p class="text-xs text-slate-500 mt-1" data-i18n="reports_subtitle"><?php echo t('reports_subtitle', 'Multi-school tenant growth, regional adoption in Nepal, and ARR trajectory'); ?></p>
        </div>
        <div class="flex items-center gap-2 no-print">
          <!-- CSV Export Dropdown -->
          <div class="relative inline-block text-left" id="exportMenuWrapper">
            <button type="button" onclick="toggleExportDropdown()" class="px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200/90 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-2">
              <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
              <span data-i18n="btn_export"><?php echo t('btn_export', 'Export CSV'); ?></span>
              <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400"></i>
            </button>
            <div id="exportDropdownMenu" class="hidden absolute right-0 mt-2 w-56 rounded-xl bg-white shadow-xl ring-1 ring-black/5 border border-slate-100 z-50 py-1.5 text-xs">
              <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'provincial'])); ?>" class="flex items-center gap-2.5 px-4 py-2 text-slate-700 hover:bg-slate-50 transition-colors">
                <i data-lucide="map" class="w-4 h-4 text-slate-400"></i>
                <div>
                  <div class="font-semibold text-slate-900"><?php echo t('rep_geographic', 'Provincial Summary'); ?></div>
                  <div class="text-[10px] text-slate-400">Aggregated regional numbers</div>
                </div>
              </a>
              <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'schools'])); ?>" class="flex items-center gap-2.5 px-4 py-2 text-slate-700 hover:bg-slate-50 transition-colors">
                <i data-lucide="building-2" class="w-4 h-4 text-slate-400"></i>
                <div>
                  <div class="font-semibold text-slate-900"><?php echo t('schools_title', 'School Directory'); ?></div>
                  <div class="text-[10px] text-slate-400">Filtered institution metrics</div>
                </div>
              </a>
              <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'executive'])); ?>" class="flex items-center gap-2.5 px-4 py-2 text-slate-700 hover:bg-slate-50 transition-colors">
                <i data-lucide="award" class="w-4 h-4 text-slate-400"></i>
                <div>
                  <div class="font-semibold text-slate-900"><?php echo t('rep_print', 'Executive Deck Metrics'); ?></div>
                  <div class="text-[10px] text-slate-400">High-level ARR & school KPIs</div>
                </div>
              </a>
            </div>
          </div>

          <!-- Print / PDF Deck Button -->
          <button type="button" onclick="window.print()" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="printer" class="w-4 h-4"></i>
            <span data-i18n="btn_print"><?php echo t('btn_print', 'Export Executive Deck'); ?></span>
          </button>
        </div>
      </div>

      <!-- Filter & Search Toolbar (No-print) -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 no-print">
        <form method="GET" action="reports.php" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
          
          <!-- Search School -->
          <div>
            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1" data-i18n="school_name"><?php echo t('school_name', 'Search School'); ?></label>
            <div class="relative">
              <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
              <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="<?php echo t('school_search_placeholder', 'School name, code, city...'); ?>" class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F] focus:ring-1 focus:ring-[#E8752F]">
            </div>
          </div>

          <!-- Province Filter -->
          <div>
            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1" data-i18n="school_province"><?php echo t('school_province', 'Province'); ?></label>
            <select name="province" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F] focus:ring-1 focus:ring-[#E8752F]">
              <option value="All Provinces" <?php echo ($provinceFilter === '' || $provinceFilter === 'All Provinces') ? 'selected' : ''; ?> data-i18n="school_all_provinces"><?php echo t('school_all_provinces', 'All Provinces'); ?></option>
              <?php foreach ($allProvincesList as $prov): ?>
                <option value="<?php echo htmlspecialchars($prov); ?>" <?php echo $provinceFilter === $prov ? 'selected' : ''; ?>><?php echo htmlspecialchars($prov); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Status Filter -->
          <div>
            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1" data-i18n="school_status"><?php echo t('school_status', 'Tenant Status'); ?></label>
            <select name="status" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F] focus:ring-1 focus:ring-[#E8752F]">
              <option value="All Statuses" <?php echo $statusFilter === 'All Statuses' ? 'selected' : ''; ?> data-i18n="status_all"><?php echo t('status_all', 'All Statuses'); ?></option>
              <option value="Active" <?php echo $statusFilter === 'Active' ? 'selected' : ''; ?> data-i18n="status_active"><?php echo t('status_active', 'Active'); ?></option>
              <option value="Pending" <?php echo $statusFilter === 'Pending' ? 'selected' : ''; ?> data-i18n="status_pending"><?php echo t('status_pending', 'Pending'); ?></option>
              <option value="Inactive" <?php echo $statusFilter === 'Inactive' ? 'selected' : ''; ?> data-i18n="status_inactive"><?php echo t('status_inactive', 'Inactive'); ?></option>
            </select>
          </div>

          <!-- Joined Date Range -->
          <div>
            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1" data-i18n="school_joined"><?php echo t('school_joined', 'Joined From'); ?></label>
            <input type="date" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F] focus:ring-1 focus:ring-[#E8752F]">
          </div>

          <!-- Actions -->
          <div class="flex items-center gap-2">
            <button type="submit" class="flex-1 px-3 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-2xs flex items-center justify-center gap-1.5" data-i18n="btn_filter">
              <i data-lucide="filter" class="w-3.5 h-3.5"></i>
              <span><?php echo t('btn_filter', 'Filter'); ?></span>
            </button>
            <?php if ($provinceFilter !== '' || $statusFilter !== 'Active' || $search !== '' || $dateFrom !== '' || $dateTo !== ''): ?>
              <a href="reports.php" class="px-3 py-2 text-xs font-semibold bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 transition-colors flex items-center justify-center" title="<?php echo t('btn_reset', 'Reset Filters'); ?>" data-i18n="btn_reset">
                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
              </a>
            <?php endif; ?>
          </div>

        </form>
      </div>

      <!-- SaaS Platform Executive KPI Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <!-- KPI 1: Active Schools -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-500" data-i18n="admin_total_schools"><?php echo t('admin_total_schools', 'Affiliated Schools'); ?></span>
            <span class="p-2 rounded-xl bg-orange-50 text-[#E8752F]">
              <i data-lucide="building-2" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-black text-slate-900"><?php echo $totalSchoolsGlobal; ?></span>
            <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-full border border-emerald-200"><?php echo htmlspecialchars($statusFilter); ?></span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5"><?php echo t('schools_subtitle', 'Active SaaS platform institutions'); ?></p>
        </div>

        <!-- KPI 2: Total Students Digitized -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-500" data-i18n="admin_total_students_platform"><?php echo t('admin_total_students_platform', 'Total Enrolled Students'); ?></span>
            <span class="p-2 rounded-xl bg-blue-50 text-blue-600">
              <i data-lucide="graduation-cap" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-black text-slate-900"><?php echo number_format($totalStudentsGlobal); ?></span>
            <span class="text-xs font-bold text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded-full border border-blue-200">Across Nepal</span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5">Cumulative student profiles</p>
        </div>

        <!-- KPI 3: Monthly Recurring Revenue (MRR) -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-500" data-i18n="admin_mrr"><?php echo t('admin_mrr', 'Monthly Recurring Revenue'); ?></span>
            <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600">
              <i data-lucide="credit-card" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-2xl font-black text-slate-900">रू <?php echo number_format($totalMrrGlobal); ?></span>
            <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-full border border-emerald-200">MRR</span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5">ARR: रू <?php echo number_format($totalMrrGlobal * 12); ?></p>
        </div>

        <!-- KPI 4: Verified Payment Collections -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-500">Verified Collections</span>
            <span class="p-2 rounded-xl bg-purple-50 text-purple-600">
              <i data-lucide="shield-check" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-2xl font-black text-slate-900">रू <?php echo number_format($verifiedRevenue); ?></span>
            <span class="text-xs font-bold text-purple-600 bg-purple-50 px-1.5 py-0.5 rounded-full border border-purple-200">Settled</span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5">Direct gateway & manual receipts</p>
        </div>
      </div>

      <!-- Analytics Charts -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Chart 1: Platform Student Enrollment Growth -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between mb-4">
            <div>
              <h3 class="text-sm font-bold text-slate-900">Total Enrolled Students on Platform</h3>
              <p class="text-xs text-slate-400">Regional student profiles digitized across Nepal</p>
            </div>
            <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-md"><?php echo number_format($totalStudentsGlobal); ?> Total</span>
          </div>
          <div class="h-64 relative">
            <canvas id="studentGrowthChart"></canvas>
          </div>
        </div>

        <!-- Chart 2: Regional Distribution across Nepal -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between mb-4">
            <div>
              <h3 class="text-sm font-bold text-slate-900">Schools by Province</h3>
              <p class="text-xs text-slate-400">Distribution across provinces</p>
            </div>
            <span class="text-xs font-bold text-[#E8752F] bg-orange-50 px-2 py-0.5 rounded-md"><?php echo $totalSchoolsGlobal; ?> Schools</span>
          </div>
          <div class="h-64 relative flex items-center justify-center">
            <canvas id="provinceChart"></canvas>
          </div>
        </div>
      </div>

      <!-- Performance Summary Table: Provincial Expansion Breakdown -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden mb-6">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <div>
            <h3 class="font-bold text-slate-900 text-sm">Provincial Expansion Breakdown</h3>
            <span class="text-xs text-slate-400">Fiscal Year 2083/84 (Nepal SaaS Network)</span>
          </div>
          <span class="text-xs font-bold text-[#E8752F] bg-orange-50 px-2.5 py-1 rounded-lg border border-orange-200/60">
            <?php echo count($provincialStats); ?> Provinces Active
          </span>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Province</th>
                <th class="py-3 px-3 font-semibold">Active Schools</th>
                <th class="py-3 px-3 font-semibold">Total Students</th>
                <th class="py-3 px-3 font-semibold">Monthly Billing (NPR)</th>
                <th class="py-3 px-3 font-semibold">Student Share</th>
                <th class="py-3 px-3 font-semibold">Avg School Size</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (empty($provincialStats)): ?>
                <tr>
                  <td colspan="6" class="py-12 text-center text-slate-400">
                    <div class="flex flex-col items-center justify-center gap-2">
                      <i data-lucide="map-pin" class="w-8 h-8 text-slate-300"></i>
                      <span class="font-semibold text-slate-600">No provincial data available for the selected filters.</span>
                      <span class="text-[11px] text-slate-400">Try adjusting your filters or adding new school profiles.</span>
                    </div>
                  </td>
                </tr>
              <?php else: ?>
                <?php 
                $sumSchoolsTable = 0;
                $sumStudentsTable = 0;
                $sumBillingTable = 0.0;
                foreach ($provincialStats as $stat): 
                    $sumSchoolsTable += (int)$stat['active_schools'];
                    $sumStudentsTable += (int)$stat['total_students'];
                    $sumBillingTable += (float)$stat['monthly_billing'];
                    $sharePercent = $totalStudentsGlobal > 0 ? round(((int)$stat['total_students'] / $totalStudentsGlobal) * 100, 1) : 0;
                    $avgStudentsPerSchool = (int)$stat['active_schools'] > 0 ? round((int)$stat['total_students'] / (int)$stat['active_schools']) : 0;
                ?>
                <tr class="hover:bg-slate-50 transition-colors">
                  <td class="py-3 px-4 font-bold text-slate-900">
                    <div class="flex items-center gap-2">
                      <span class="w-2 h-2 rounded-full bg-[#E8752F]"></span>
                      <span><?php echo htmlspecialchars($stat['province_name']); ?></span>
                    </div>
                  </td>
                  <td class="py-3 px-3 font-semibold text-slate-800"><?php echo (int)$stat['active_schools']; ?> Schools</td>
                  <td class="py-3 px-3 font-medium text-slate-700"><?php echo number_format((int)$stat['total_students']); ?></td>
                  <td class="py-3 px-3 font-bold text-slate-900">रू <?php echo number_format((float)$stat['monthly_billing']); ?></td>
                  <td class="py-3 px-3">
                    <div class="flex items-center gap-1.5">
                      <div class="w-16 bg-slate-100 rounded-full h-1.5 overflow-hidden">
                        <div class="bg-[#E8752F] h-1.5 rounded-full" style="width: <?php echo min(100, $sharePercent); ?>%"></div>
                      </div>
                      <span class="text-emerald-600 font-bold"><?php echo $sharePercent; ?>%</span>
                    </div>
                  </td>
                  <td class="py-3 px-3 text-slate-600 font-medium"><?php echo number_format($avgStudentsPerSchool); ?> Students / School</td>
                </tr>
                <?php endforeach; ?>
                <!-- Table Summary Footer Row -->
                <tr class="bg-slate-50/80 font-bold border-t border-slate-200">
                  <td class="py-3 px-4 text-slate-900">Total Across Filtered Provinces</td>
                  <td class="py-3 px-3 text-slate-900"><?php echo $sumSchoolsTable; ?> Schools</td>
                  <td class="py-3 px-3 text-slate-900"><?php echo number_format($sumStudentsTable); ?></td>
                  <td class="py-3 px-3 text-[#E8752F]">रू <?php echo number_format($sumBillingTable); ?></td>
                  <td class="py-3 px-3 text-emerald-700">100%</td>
                  <td class="py-3 px-3 text-slate-700"><?php echo $sumSchoolsTable > 0 ? round($sumStudentsTable / $sumSchoolsTable) : 0; ?> Avg</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Detailed Institution Analytics Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <div>
            <h3 class="font-bold text-slate-900 text-sm">Institution-Level Performance & Tier Distribution</h3>
            <p class="text-xs text-slate-400">Filtered school profiles and subscription commitments</p>
          </div>
          <span class="text-xs font-bold text-slate-600 bg-slate-100 px-2.5 py-1 rounded-lg">
            <?php echo count($schoolsList); ?> Institutions
          </span>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">School Name & Code</th>
                <th class="py-3 px-3 font-semibold">Province & City</th>
                <th class="py-3 px-3 font-semibold">Subscription Tier</th>
                <th class="py-3 px-3 font-semibold">Students</th>
                <th class="py-3 px-3 font-semibold">Monthly (NPR)</th>
                <th class="py-3 px-3 font-semibold">Joined Date</th>
                <th class="py-3 px-3 font-semibold">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (empty($schoolsList)): ?>
                <tr>
                  <td colspan="7" class="py-12 text-center text-slate-400">
                    <div class="flex flex-col items-center justify-center gap-2">
                      <i data-lucide="building" class="w-8 h-8 text-slate-300"></i>
                      <span class="font-semibold text-slate-600">No school records match the current filter selection.</span>
                      <span class="text-[11px] text-slate-400">Clear or adjust your filters above to see more institutions.</span>
                    </div>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($schoolsList as $sch): ?>
                <tr class="hover:bg-slate-50 transition-colors">
                  <td class="py-3 px-4">
                    <div class="font-bold text-slate-900"><?php echo htmlspecialchars($sch['name']); ?></div>
                    <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($sch['school_code']); ?></div>
                  </td>
                  <td class="py-3 px-3">
                    <div class="font-semibold text-slate-800"><?php echo htmlspecialchars($sch['province'] ?: 'Unspecified'); ?></div>
                    <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($sch['city'] ?: ''); ?></div>
                  </td>
                  <td class="py-3 px-3">
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                      <?php echo htmlspecialchars($sch['plan_tier'] ?: 'Standard'); ?>
                    </span>
                  </td>
                  <td class="py-3 px-3 font-bold text-slate-900"><?php echo number_format((int)$sch['student_count']); ?></td>
                  <td class="py-3 px-3 font-bold text-slate-900">रू <?php echo number_format((float)$sch['monthly_billing']); ?></td>
                  <td class="py-3 px-3 text-slate-600"><?php echo htmlspecialchars($sch['joined_date'] ?: 'N/A'); ?></td>
                  <td class="py-3 px-3">
                    <?php if ($sch['status'] === 'Active'): ?>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-600 border border-emerald-200">Active</span>
                    <?php elseif ($sch['status'] === 'Pending'): ?>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-600 border border-amber-200">Pending</span>
                    <?php else: ?>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200"><?php echo htmlspecialchars($sch['status']); ?></span>
                    <?php endif; ?>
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

<script>
// Toggle Export Dropdown menu
function toggleExportDropdown() {
  const menu = document.getElementById('exportDropdownMenu');
  if (menu) {
    menu.classList.toggle('hidden');
  }
}

// Close export menu when clicking outside
document.addEventListener('click', function(e) {
  const wrapper = document.getElementById('exportMenuWrapper');
  const menu = document.getElementById('exportDropdownMenu');
  if (wrapper && menu && !wrapper.contains(e.target)) {
    menu.classList.add('hidden');
  }
});

document.addEventListener('DOMContentLoaded', () => {
  // Initialize Lucide Icons
  if (window.lucide) {
    lucide.createIcons();
  }

  // Render Charts safely
  if (window.SanskaarCharts && typeof Chart !== 'undefined') {
    const studentLabels = <?php echo json_encode($studentChartLabels); ?>;
    const studentData = <?php echo json_encode($studentChartData); ?>;
    
    // Bar Chart: Students across Nepal
    const studentCanvas = document.getElementById('studentGrowthChart');
    if (studentCanvas) {
      SanskaarCharts.createBarChart('studentGrowthChart',
        studentLabels,
        [{
          label: 'Students Enrolled',
          data: studentData,
          backgroundColor: '#E8752F',
          borderRadius: 6
        }]
      );
    }

    // Donut Chart: Schools by Province
    const donutLabels = <?php echo json_encode($donutLabels); ?>;
    const donutData = <?php echo json_encode($donutData); ?>;
    const donutColors = <?php echo json_encode(array_slice($donutColors, 0, max(1, count($donutLabels)))); ?>;

    const provinceCanvas = document.getElementById('provinceChart');
    if (provinceCanvas) {
      SanskaarCharts.createDonutChart('provinceChart',
        donutLabels,
        donutData,
        donutColors
      );
    }
  }
});
</script>
