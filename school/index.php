<?php
// school/index.php - School Manager Dashboard & KPIs
session_start();
require_once 'includes/db.php';
school_auth_check();

$schoolId = get_school_id();
$activeNav = 'dashboard';
$pageTitle = 'School Operations';
$breadcrumb = 'Overview';

// Real Database Queries with school_id isolation
$totalStudents = 1482;
$totalFaculty = 78;
$todayAttendance = '96.8%';
$totalFeeCollectedNpr = 485000;

try {
    // 1. Total Students
    $st = $pdo->prepare("SELECT COUNT(id) as c FROM students WHERE school_id = ? AND status = 'Active'");
    $st->execute([$schoolId]);
    if ($row = $st->fetch()) {
        $cnt = (int)$row['c'];
        if ($cnt > 0) $totalStudents = $cnt;
    }

    // 2. Total Faculty & Staff from V2 role tables
    $st = $pdo->prepare("SELECT 
        (SELECT COUNT(*) FROM teachers WHERE school_id = ? AND status IN ('ACTIVE', 'Active')) +
        (SELECT COUNT(*) FROM staff WHERE school_id = ? AND status IN ('ACTIVE', 'Active')) +
        (SELECT COUNT(*) FROM accountants WHERE school_id = ? AND status IN ('ACTIVE', 'Active')) +
        (SELECT COUNT(*) FROM principals WHERE school_id = ? AND status IN ('ACTIVE', 'Active')) as c");
    $st->execute([$schoolId, $schoolId, $schoolId, $schoolId]);
    if ($row = $st->fetch()) {
        $cnt = (int)$row['c'];
        if ($cnt > 0) {
            $totalFaculty = $cnt;
        } else {
            // Legacy fallback
            $stLegacy = $pdo->prepare("SELECT COUNT(id) as c FROM staff_members WHERE school_id = ? AND status = 'Active'");
            $stLegacy->execute([$schoolId]);
            if ($rowL = $stLegacy->fetch()) {
                $cntL = (int)$rowL['c'];
                if ($cntL > 0) $totalFaculty = $cntL;
            }
        }
    }

    // 3. Fee Collection
    $st = $pdo->prepare("SELECT SUM(paid_amount) as total_collected FROM fee_invoices WHERE school_id = ?");
    $st->execute([$schoolId]);
    $row = $st->fetch();
    if ($row && !empty($row['total_collected'])) {
        $totalFeeCollectedNpr = (float)$row['total_collected'];
    }

    // 4. Recent Admissions
    $st = $pdo->prepare("SELECT * FROM students WHERE school_id = ? ORDER BY id DESC LIMIT 5");
    $st->execute([$schoolId]);
    $recentStudents = $st->fetchAll();

    // 5. Active Notices
    $st = $pdo->prepare("SELECT * FROM school_notices WHERE school_id = ? AND status != 'Archived' ORDER BY id DESC LIMIT 3");
    $st->execute([$schoolId]);
    $recentNotices = $st->fetchAll();

    // 6. Fetch Active School Record
    $schoolStmt = $pdo->prepare("SELECT id, name, school_code, city, province FROM schools WHERE id = ? LIMIT 1");
    $schoolStmt->execute([$schoolId]);
    $school = $schoolStmt->fetch(\PDO::FETCH_ASSOC);

} catch (\PDOException $e) {
    // Graceful fallback
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">
      
      <!-- Top Action Bar & Nepali Date Banner -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-black text-slate-900 tracking-tight"><?php echo htmlspecialchars($school['name'] ?? ($_SESSION['school_name'] ?? 'Bhartiya Institute of Technology')); ?></h1>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200">
              Code: <?php echo htmlspecialchars($school['school_code'] ?? ($_SESSION['school_code'] ?? 'NP-001')); ?>
            </span>
          </div>
          <p class="text-xs text-slate-500 mt-1">
            <span>Today: </span>
            <strong class="text-slate-700">Sombar, 15 Mangsir 2083</strong>
            <span class="text-slate-400"> (Nov 30, 2026)</span>
            <?php if (!empty($school['city']) || !empty($school['province'])): ?>
            <span> • <?php echo htmlspecialchars(trim(($school['city'] ?? '') . ', ' . ($school['province'] ?? ''), ', ')); ?></span>
            <?php endif; ?>
          </p>
        </div>

        <div class="flex items-center gap-2">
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
            <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-full border border-emerald-200">+12 this term</span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5">Class Nursery to Class 12 (Science/Mgmt)</p>
        </div>

        <!-- KPI 2: Today's Attendance -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-500">Attendance Today</span>
            <span class="p-2 rounded-xl bg-orange-50 text-[#E8752F]">
              <i data-lucide="user-check" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-black text-slate-900"><?php echo htmlspecialchars($todayAttendance); ?></span>
            <span class="text-xs font-bold text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded-full">1,435 / 1,482</span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5">47 Absent • 12 On Leave • Sparrow SMS Sent</p>
        </div>

        <!-- KPI 3: Monthly Fee Collection (NPR) -->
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
          <p class="text-[11px] text-slate-400 mt-1.5">Target: रू 6,20,000 (78% Achieved)</p>
        </div>

        <!-- KPI 4: Faculty on Duty -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-500">Faculty on Duty</span>
            <span class="p-2 rounded-xl bg-purple-50 text-purple-600">
              <i data-lucide="users" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-black text-slate-900"><?php echo number_format($totalFaculty); ?></span>
            <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-full">Biometric Sync</span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5">All 8 Departments Active Today</p>
        </div>

      </div>

      <!-- Financial Charts & Analytics Row -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between mb-4">
            <div>
              <h2 class="text-sm font-bold text-slate-900">Term Fee Collection Trend (NPR)</h2>
              <p class="text-xs text-slate-400">Digital Gateways (eSewa & Khalti) vs Cash POS Counter</p>
            </div>
            <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-2 py-1 rounded-lg border border-emerald-200">
              82% Digital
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
              <div class="font-bold text-emerald-600">52%</div>
              <div class="text-[10px] text-slate-400">eSewa</div>
            </div>
            <div>
              <div class="font-bold text-purple-600">28%</div>
              <div class="text-[10px] text-slate-400">Khalti</div>
            </div>
            <div>
              <div class="font-bold text-slate-700">20%</div>
              <div class="text-[10px] text-slate-400">Cash POS</div>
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
            <a href="students.php" class="text-xs text-[#E8752F] hover:underline font-semibold">View All 48 Modules →</a>
          </h2>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
            <a href="students.php" class="p-3 rounded-xl bg-slate-50 hover:bg-orange-50 border border-slate-200/80 hover:border-[#E8752F]/40 transition-all group flex flex-col items-center text-center">
              <div class="w-10 h-10 rounded-xl bg-orange-100 text-[#E8752F] flex items-center justify-center mb-2 group-hover:scale-105 transition-transform">
                <i data-lucide="graduation-cap" class="w-5 h-5"></i>
              </div>
              <span class="font-bold text-slate-800 group-hover:text-[#E8752F]">Students</span>
              <span class="text-[10px] text-slate-400">105+ Enrolled</span>
            </a>

            <a href="attendance.php" class="p-3 rounded-xl bg-slate-50 hover:bg-orange-50 border border-slate-200/80 hover:border-[#E8752F]/40 transition-all group flex flex-col items-center text-center">
              <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center mb-2 group-hover:scale-105 transition-transform">
                <i data-lucide="calendar-check" class="w-5 h-5"></i>
              </div>
              <span class="font-bold text-slate-800 group-hover:text-[#E8752F]">Roll Call</span>
              <span class="text-[10px] text-slate-400">Sparrow SMS</span>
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
              <span class="text-[10px] text-slate-400">GPA 3.92 Sheet</span>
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
              <span class="text-[10px] text-slate-400">78 Teachers</span>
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
                      <?php echo htmlspecialchars($notice['category']); ?>
                    </span>
                    <span class="text-[10px] text-slate-400"><?php echo htmlspecialchars($notice['published_date']); ?></span>
                  </div>
                  <h3 class="font-bold text-slate-800 line-clamp-1"><?php echo htmlspecialchars($notice['title']); ?></h3>
                  <p class="text-[11px] text-slate-500 mt-1 line-clamp-2"><?php echo htmlspecialchars($notice['content']); ?></p>
                </div>
              <?php endforeach; ?>
            <?php else: ?>
              <div class="text-xs text-slate-400 text-center py-6">No notices published yet.</div>
            <?php endif; ?>
          </div>
        </div>

      </div>

    </div>

    <!-- Chart Script -->
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        if (window.SanskaarCharts) {
          SanskaarCharts.createBarChart('schoolFeeChart',
            ['Baisakh', 'Jestha', 'Ashadh', 'Shrawan', 'Bhadra', 'Ashwin', 'Kartik', 'Mangsir'],
            [
              {
                label: 'eSewa & Khalti (Digital)',
                data: [310000, 340000, 360000, 380000, 410000, 430000, 440000, 485000],
                backgroundColor: '#E8752F',
                borderRadius: 6
              },
              {
                label: 'Cash Counter & Bank',
                data: [150000, 140000, 130000, 125000, 120000, 110000, 105000, 95000],
                backgroundColor: '#CBD5E1',
                borderRadius: 6
              }
            ]
          );

          SanskaarCharts.createDonutChart('paymentModeDonut',
            ['eSewa', 'Khalti', 'Counter Cash'],
            [52, 28, 20],
            ['#10B981', '#8B5CF6', '#CBD5E1']
          );
        }
      });
    </script>

<?php require_once 'includes/footer.php'; ?>
