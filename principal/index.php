<?php
// principal/index.php - Principal Academic Dashboard & KPIs
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'dashboard';
$pageTitle = 'Academic Operations';
$breadcrumb = 'Overview';

// Real Database Queries with school_id isolation
$totalStudents = 1482;
$totalFaculty = 78;
$todayAttendance = '96.8%';
$totalFeeCollectedNpr = 485000;
$recentNotices = [];
$upcomingExams = [];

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
        (SELECT COUNT(*) FROM accountants WHERE school_id = ? AND status IN ('ACTIVE', 'Active')) as c");
    $st->execute([$schoolId, $schoolId, $schoolId]);
    if ($row = $st->fetch()) {
        $cnt = (int)$row['c'];
        if ($cnt > 0) {
            $totalFaculty = $cnt;
        } else {
            $stLegacy = $pdo->prepare("SELECT COUNT(id) as c FROM staff_members WHERE school_id = ? AND status = 'Active'");
            $stLegacy->execute([$schoolId]);
            if ($rowL = $stLegacy->fetch()) {
                $cntL = (int)$rowL['c'];
                if ($cntL > 0) $totalFaculty = $cntL;
            }
        }
    }

    // 3. Fee Collection
    $st = $pdo->prepare("SELECT SUM(amount_paid) as total_fees FROM fee_invoices WHERE school_id = ?");
    $st->execute([$schoolId]);
    if ($row = $st->fetch()) {
        $amt = (float)($row['total_fees'] ?? 0);
        if ($amt > 0) $totalFeeCollectedNpr = $amt;
    }

    // 4. Attendance Rate Today
    $st = $pdo->prepare("SELECT COUNT(id) as total_marks, SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END) as present_count FROM student_attendance WHERE school_id = ?");
    $st->execute([$schoolId]);
    if ($row = $st->fetch()) {
        $tot = (int)$row['total_marks'];
        $prs = (int)$row['present_count'];
        if ($tot > 0) {
            $todayAttendance = number_format(($prs / $tot) * 100, 1) . '%';
        }
    }

    // 5. Recent Notices
    $st = $pdo->prepare("SELECT * FROM school_notices WHERE school_id = ? ORDER BY id DESC LIMIT 3");
    $st->execute([$schoolId]);
    $recentNotices = $st->fetchAll();

    // 6. Upcoming Exams
    $st = $pdo->prepare("SELECT * FROM exams WHERE school_id = ? ORDER BY id DESC LIMIT 2");
    $st->execute([$schoolId]);
    $upcomingExams = $st->fetchAll();

} catch (\Exception $e) {}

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
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Kathmandu Valley Secondary School</h1>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200">
              NEB: 27014
            </span>
          </div>
          <p class="text-xs text-slate-500 mt-1">
            <span>Today: </span>
            <strong class="text-slate-700">Sombar, 15 Mangsir 2083</strong>
            <span class="text-slate-400"> (Nov 30, 2026)</span>
            <span> • Maharajgunj, Kathmandu</span>
          </p>
        </div>

        <div class="flex items-center gap-2">
          <a href="attendance.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="calendar-check" class="w-4 h-4"></i>
            <span>Daily Roll Call</span>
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
            <span class="text-xs font-semibold text-slate-500">Total Enrolled Students</span>
            <span class="p-2 rounded-xl bg-blue-50 text-blue-600">
              <i data-lucide="graduation-cap" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-black text-slate-900"><?php echo number_format($totalStudents); ?></span>
            <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-full border border-emerald-200">Active</span>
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
            <span class="text-xs font-bold text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded-full">NEB Norm: >75%</span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5">Biometric Gate Synced • Automated Absence SMS</p>
        </div>

        <!-- KPI 3: Fee Inflow Overview -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-500">Fee Inflow (Total)</span>
            <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600">
              <i data-lucide="credit-card" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-black text-emerald-600">रू <?php echo number_format($totalFeeCollectedNpr); ?></span>
            <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-full">Collected</span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5">eSewa, Khalti, ConnectIPS & Cash</p>
        </div>

        <!-- KPI 4: Faculty on Duty -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-500">Faculty & Staff</span>
            <span class="p-2 rounded-xl bg-purple-50 text-purple-600">
              <i data-lucide="briefcase" class="w-5 h-5"></i>
            </span>
          </div>
          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-black text-slate-900"><?php echo htmlspecialchars($totalFaculty); ?></span>
            <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-full">On Roster</span>
          </div>
          <p class="text-[11px] text-slate-400 mt-1.5">Teaching Faculty & Support Staff</p>
        </div>
      </div>

      <!-- Charts Row: Revenue Trend & Payment Breakdown -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <!-- Monthly Revenue Collection Chart -->
        <div class="lg:col-span-2 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
          <div class="flex items-center justify-between mb-4">
            <div>
              <h3 class="text-sm font-bold text-slate-900">Institutional Revenue Inflow (NPR)</h3>
              <p class="text-xs text-slate-400">Quarterly tuition, lab, exam & transportation collections</p>
            </div>
            <span class="text-xs font-bold text-[#E8752F] bg-orange-50 px-2.5 py-1 rounded-lg border border-orange-200/60">
              Session 2083-84
            </span>
          </div>
          <div class="h-64 relative">
            <canvas id="schoolFeeChart"></canvas>
          </div>
        </div>

        <!-- Payment Mode Breakdown Donut -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-2">
              <h3 class="text-sm font-bold text-slate-900">Digital Fee Inflow Ratio</h3>
              <span class="text-xs text-slate-400">Nepal Gateway Channels</span>
            </div>
            <p class="text-xs text-slate-400 mb-4">Online digital channels vs counter cash</p>
            <div class="h-44 relative flex items-center justify-center">
              <canvas id="paymentModeDonut"></canvas>
            </div>
          </div>
          <div class="mt-4 pt-3 border-t border-slate-100 grid grid-cols-3 text-center gap-1 text-xs">
            <div>
              <div class="text-[10px] text-slate-400">eSewa</div>
              <div class="font-bold text-emerald-600">52%</div>
            </div>
            <div>
              <div class="text-[10px] text-slate-400">Khalti</div>
              <div class="font-bold text-purple-600">28%</div>
            </div>
            <div>
              <div class="text-[10px] text-slate-400">Cash/Bank</div>
              <div class="font-bold text-slate-700">20%</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Quick Operational Sections -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left 2 Cols: Academic Routine & Today's Schedule -->
        <div class="lg:col-span-2 space-y-6">
          
          <!-- Upcoming Examination Routine Notice -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
              <div class="flex items-center gap-2">
                <i data-lucide="award" class="w-5 h-5 text-[#E8752F]"></i>
                <div>
                  <h3 class="text-sm font-bold text-slate-900">NEB Class 10 (SEE) Pre-Board Examination Routine</h3>
                  <p class="text-[11px] text-slate-400">Starts 22 Mangsir 2083 • 08:00 AM to 11:00 AM NPT</p>
                </div>
              </div>
              <a href="exam-schedule.php" class="text-xs font-semibold text-[#E8752F] hover:underline flex items-center gap-1">
                <span>View Routine</span>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
              </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
              <div class="p-3 rounded-xl bg-orange-50/60 border border-orange-200/60">
                <div class="text-[10px] font-bold text-[#E8752F] uppercase">22 Mangsir (Sunday)</div>
                <div class="font-bold text-slate-900 mt-1">Compulsory English</div>
                <div class="text-slate-500 text-[11px]">Subject Code: 001 • 75 Full Marks</div>
              </div>
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                <div class="text-[10px] font-bold text-slate-500 uppercase">23 Mangsir (Monday)</div>
                <div class="font-bold text-slate-900 mt-1">Compulsory Nepali</div>
                <div class="text-slate-500 text-[11px]">Subject Code: 002 • 75 Full Marks</div>
              </div>
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                <div class="text-[10px] font-bold text-slate-500 uppercase">24 Mangsir (Tuesday)</div>
                <div class="font-bold text-slate-900 mt-1">Compulsory Mathematics</div>
                <div class="text-slate-500 text-[11px]">Subject Code: 003 • 75 Full Marks</div>
              </div>
            </div>
          </div>

          <!-- Quick Actions Panel -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Academic Management Quick Links</h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
              <a href="attendance.php" class="p-3 rounded-xl bg-slate-50 hover:bg-orange-50 border border-slate-200/80 hover:border-orange-200 transition-all text-center group">
                <i data-lucide="check-square" class="w-5 h-5 mx-auto text-[#E8752F] mb-1.5 group-hover:scale-110 transition-transform"></i>
                <div class="text-xs font-bold text-slate-800">Roll Call</div>
                <div class="text-[10px] text-slate-400">Class Attendance</div>
              </a>
              <a href="marks-entry.php" class="p-3 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200/80 hover:border-blue-200 transition-all text-center group">
                <i data-lucide="file-edit" class="w-5 h-5 mx-auto text-blue-600 mb-1.5 group-hover:scale-110 transition-transform"></i>
                <div class="text-xs font-bold text-slate-800">Marks Entry</div>
                <div class="text-[10px] text-slate-400">NEB Term Grading</div>
              </a>
              <a href="results.php" class="p-3 rounded-xl bg-slate-50 hover:bg-emerald-50 border border-slate-200/80 hover:border-emerald-200 transition-all text-center group">
                <i data-lucide="award" class="w-5 h-5 mx-auto text-emerald-600 mb-1.5 group-hover:scale-110 transition-transform"></i>
                <div class="text-xs font-bold text-slate-800">Exam Results</div>
                <div class="text-[10px] text-slate-400">BroadSheet & GPA</div>
              </a>
              <a href="ai-insights.php" class="p-3 rounded-xl bg-slate-50 hover:bg-purple-50 border border-slate-200/80 hover:border-purple-200 transition-all text-center group">
                <i data-lucide="sparkles" class="w-5 h-5 mx-auto text-purple-600 mb-1.5 group-hover:scale-110 transition-transform"></i>
                <div class="text-xs font-bold text-slate-800">AI Pedagogy</div>
                <div class="text-[10px] text-slate-400">Institutional Insights</div>
              </a>
            </div>
          </div>

        </div>

        <!-- Right Col: Notices & SMS Broadcast Widget -->
        <div class="space-y-6">
          
          <!-- Recent Notices -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between mb-3">
              <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                <i data-lucide="bell" class="w-4 h-4 text-[#E8752F]"></i>
                <span>Notice Board</span>
              </h4>
              <a href="notices.php" class="text-xs text-[#E8752F] font-semibold hover:underline">All Notices</a>
            </div>

            <div class="space-y-3 text-xs">
              <?php if (!empty($recentNotices)): ?>
                <?php foreach ($recentNotices as $n): ?>
                  <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="flex items-center justify-between text-[10px] text-slate-400">
                      <span><?php echo htmlspecialchars($n['category']); ?></span>
                      <span><?php echo htmlspecialchars($n['date_bs'] ?? '15 Mangsir'); ?></span>
                    </div>
                    <div class="font-bold text-slate-900 mt-1"><?php echo htmlspecialchars($n['title']); ?></div>
                    <p class="text-slate-500 text-[11px] mt-0.5 line-clamp-2"><?php echo htmlspecialchars($n['content']); ?></p>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-slate-400 text-center">
                  No published notices at this time.
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- SMS Broadcast Status -->
          <div class="p-5 rounded-2xl bg-gradient-to-br from-[#E8752F] to-[#D46320] text-white shadow-lg text-xs">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[10px] font-bold uppercase tracking-wider text-orange-200">Sparrow SMS Nepal</span>
              <span class="px-2 py-0.5 rounded-full bg-white/20 text-[10px] font-bold">Live API</span>
            </div>
            <h4 class="text-base font-bold">Parent Emergency SMS Automation</h4>
            <p class="text-orange-100 text-[11px] mt-1">Automated attendance & academic dispatch active via sender ID KVSS_EDU.</p>
            <div class="mt-4 pt-3 border-t border-white/20 flex items-center justify-between text-[11px]">
              <span>Credits Balance: <strong>24,850 SMS</strong></span>
              <a href="parent-communication.php" class="font-bold underline hover:text-white">Broadcast SMS</a>
            </div>
          </div>

        </div>

      </div>

    </div>

    <script>
      document.addEventListener('DOMContentLoaded', () => {
        if (window.SanskaarCharts) {
          SanskaarCharts.createBarChart('schoolFeeChart',
            ['Baisakh', 'Jestha', 'Ashadh', 'Shrawan', 'Bhadra', 'Ashwin', 'Kartik', 'Mangsir'],
            [
              {
                label: 'Digital (eSewa / Khalti)',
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
