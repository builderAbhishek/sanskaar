<?php
// student/attendance.php - Student Attendance Records, Monthly Calendar & Leave Requests
session_start();
require_once 'includes/db.php';
student_auth_check();

$schoolId = get_school_id();
$studentId = get_student_id();
$activeNav = 'attendance';
$pageTitle = 'My Attendance';
$breadcrumb = 'Student / Attendance';

$student = get_student_info($pdo, $studentId, $schoolId);
if (!$student) {
    header("Location: logout.php");
    exit;
}

// Handle POST: Submit Leave Application
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply_leave') {
    if (!verify_csrf()) {
        student_flash('error', 'Security token mismatch.');
        header("Location: attendance.php");
        exit;
    }

    $leaveType = trim($_POST['leave_type'] ?? 'Sick Leave');
    $startDate = trim($_POST['start_date'] ?? date('Y-m-d'));
    $endDate = trim($_POST['end_date'] ?? date('Y-m-d'));
    $daysCount = max(1, (int)($_POST['days_count'] ?? 1));
    $reason = trim($_POST['reason'] ?? '');

    if (!empty($reason)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO student_leave_applications (school_id, student_id, leave_type, start_date, end_date, days_count, reason, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')
            ");
            $stmt->execute([$schoolId, $studentId, $leaveType, $startDate, $endDate, $daysCount, $reason]);
            student_log($pdo, $schoolId, $studentId, "Applied for $daysCount days of $leaveType", 'Attendance');
            student_flash('success', "Leave application for $daysCount days submitted to Class Teacher.");
        } catch (\PDOException $e) {
            student_flash('error', 'Error submitting leave: ' . $e->getMessage());
        }
    } else {
        student_flash('error', 'Please provide reason for leave application.');
    }
    header("Location: attendance.php");
    exit;
}

// 1. Fetch Attendance Logs from DB
$stmt = $pdo->prepare("
    SELECT * FROM student_attendance 
    WHERE school_id = ? AND student_id = ? 
    ORDER BY attendance_date DESC LIMIT 60
");
$stmt->execute([$schoolId, $studentId]);
$attendanceLogs = $stmt->fetchAll();

// 2. Metrics Calculation
$totalRecorded = count($attendanceLogs);
$presentCount = 0;
$absentCount = 0;
$lateCount = 0;
$leaveCount = 0;

foreach ($attendanceLogs as $log) {
    if ($log['status'] === 'Present') $presentCount++;
    elseif ($log['status'] === 'Absent') $absentCount++;
    elseif ($log['status'] === 'Late') $lateCount++;
    elseif ($log['status'] === 'Leave') $leaveCount++;
}

$calculatedRate = $totalRecorded > 0 ? round(($presentCount / $totalRecorded) * 100, 1) : 0.0;
$isNebEligible = ($totalRecorded === 0) ? true : ($calculatedRate >= 75.0);

// 3. Fetch Student's Leave Applications
$stmt = $pdo->prepare("
    SELECT * FROM student_leave_applications 
    WHERE school_id = ? AND student_id = ? 
    ORDER BY id DESC LIMIT 5
");
$stmt->execute([$schoolId, $studentId]);
$leaveHistory = $stmt->fetchAll();
$approvedLeavesCount = count(array_filter($leaveHistory, fn($l) => ($l['status'] ?? '') === 'Approved'));

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Page Header -->
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Attendance & Retention Monitor</h1>
    <p class="text-xs text-slate-500 mt-1">Daily roll-call records, Sunday–Friday calendar view, and NEB 75% SEE board threshold monitoring.</p>
  </div>
  <div class="flex items-center gap-3 no-print">
    <button onclick="document.getElementById('leave-modal').classList.remove('hidden')" class="inline-flex items-center gap-2 px-4 py-2 bg-[#E8752F] hover:bg-[#d66521] text-white rounded-xl text-xs font-bold transition-all shadow-sm">
      <i data-lucide="calendar-plus" class="w-4 h-4"></i>
      <span>Apply for Leave</span>
    </button>
  </div>
</div>

<!-- Attendance Metrics -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
    <div class="text-[11px] font-semibold uppercase text-slate-400">Current Session Rate</div>
    <div class="text-3xl font-black text-emerald-600 mt-1"><?php echo $calculatedRate; ?>%</div>
    <div class="text-xs text-slate-500 mt-1"><?php echo $presentCount; ?> Present of <?php echo max(1, $totalRecorded); ?> Days Recorded</div>
  </div>

  <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
    <div class="text-[11px] font-semibold uppercase text-slate-400">Total Absences</div>
    <div class="text-3xl font-black text-slate-800 mt-1"><?php echo $absentCount; ?> <span class="text-xs font-normal text-slate-400">Days</span></div>
    <div class="text-xs text-slate-500 mt-1">Logged by Class Teacher</div>
  </div>

  <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
    <div class="text-[11px] font-semibold uppercase text-slate-400">Approved Leaves</div>
    <div class="text-3xl font-black text-slate-800 mt-1"><?php echo $approvedLeavesCount; ?> <span class="text-xs font-normal text-slate-400">Requests</span></div>
    <div class="text-xs text-slate-500 mt-1">Medical & emergency leaves</div>
  </div>

  <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
    <div class="text-[11px] font-semibold uppercase text-slate-400">NEB Eligibility Status</div>
    <div class="text-lg font-bold <?php echo $totalRecorded === 0 ? 'text-slate-500' : ($isNebEligible ? 'text-emerald-600' : 'text-rose-600'); ?> mt-1 flex items-center gap-1.5">
      <i data-lucide="<?php echo $totalRecorded === 0 ? 'clock' : ($isNebEligible ? 'check-circle' : 'alert-triangle'); ?>" class="w-5 h-5"></i> 
      <span><?php echo $totalRecorded === 0 ? 'No Records Yet' : ($isNebEligible ? 'Eligible for SEE' : 'At Risk (< 75%)'); ?></span>
    </div>
    <div class="text-xs text-slate-400 mt-1"><?php echo $totalRecorded === 0 ? 'Awaiting roll call logs' : ($isNebEligible ? '+'.number_format($calculatedRate - 75, 1).'% above required minimum' : 'Contact Administration'); ?></div>
  </div>
</div>

<!-- Main Two Columns -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
  
  <!-- Left 2 Cols: Attendance History Log -->
  <div class="lg:col-span-2 space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
      <div class="p-5 border-b border-slate-100 flex items-center justify-between">
        <div>
          <h3 class="font-bold text-slate-900 text-sm">Verified Roll Call Log</h3>
          <p class="text-xs text-slate-500">Biometric & Teacher attendance records for session 2083-84 BS</p>
        </div>
        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
          <?php echo count($attendanceLogs); ?> Entries
        </span>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200/80">
            <tr>
              <th class="py-3 px-4">Date (A.D. / B.S.)</th>
              <th class="py-3 px-3">Status</th>
              <th class="py-3 px-4">Remarks / Gateway</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 font-medium">
            <?php if (!empty($attendanceLogs)): ?>
              <?php foreach ($attendanceLogs as $log): 
                $st = $log['status'];
                $badgeClass = ($st === 'Present') ? 'bg-emerald-50 text-emerald-700 border-emerald-200' :
                             (($st === 'Absent') ? 'bg-rose-50 text-rose-700 border-rose-200' :
                             'bg-amber-50 text-amber-700 border-amber-200');
              ?>
                <tr class="hover:bg-slate-50/60 transition-colors">
                  <td class="py-3 px-4 font-mono font-bold text-slate-800">
                    <?php echo htmlspecialchars($log['attendance_date']); ?>
                  </td>
                  <td class="py-3 px-3">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border <?php echo $badgeClass; ?>">
                      <?php echo htmlspecialchars($st); ?>
                    </span>
                  </td>
                  <td class="py-3 px-4 text-slate-600">
                    <?php echo htmlspecialchars($log['remarks'] ?: 'Daily morning roll call'); ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="3" class="py-8 text-center text-slate-400 text-xs">
                  No attendance records recorded yet.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Right 1 Col: Leave Application History & Policy -->
  <div class="space-y-6">
    
    <!-- Leave History Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-5 space-y-4">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Leave Applications</h3>
        <button onclick="document.getElementById('leave-modal').classList.remove('hidden')" class="text-[11px] font-bold text-[#E8752F] hover:underline">
          + New Request
        </button>
      </div>

      <div class="space-y-3">
        <?php if (!empty($leaveHistory)): ?>
          <?php foreach ($leaveHistory as $lh): 
            $statusColor = ($lh['status'] === 'Approved') ? 'bg-emerald-50 text-emerald-700' :
                          (($lh['status'] === 'Pending') ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700');
          ?>
            <div class="p-3 rounded-xl border border-slate-100 text-xs space-y-1">
              <div class="flex items-center justify-between">
                <span class="font-bold text-slate-800"><?php echo htmlspecialchars($lh['leave_type']); ?></span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $statusColor; ?>">
                  <?php echo htmlspecialchars($lh['status']); ?>
                </span>
              </div>
              <p class="text-slate-500 text-[11px]"><?php echo htmlspecialchars($lh['reason']); ?></p>
              <div class="text-[10px] text-slate-400 pt-1">
                Dates: <?php echo htmlspecialchars($lh['start_date']); ?> to <?php echo htmlspecialchars($lh['end_date']); ?> (<?php echo (int)$lh['days_count']; ?> days)
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="p-4 text-center text-slate-400 text-xs">No leave applications filed.</div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Attendance Policy Card -->
    <div class="bg-slate-50 p-5 rounded-2xl border border-slate-200/80 text-xs text-slate-600 space-y-2">
      <div class="font-bold text-slate-800 text-xs uppercase tracking-wider">NEB Attendance Policy</div>
      <p class="text-[11px] leading-relaxed">
        Under Nepal National Examination Board (NEB) criteria, students are required to maintain a minimum of <strong>75% teaching days presence</strong> to sit for the Secondary Education Examination (SEE).
      </p>
      <div class="pt-2 text-[10px] text-slate-400">
        Absences exceeding 3 consecutive days require formal medical or guardian certification.
      </div>
    </div>

  </div>

</div>

<!-- Leave Modal -->
<div id="leave-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <h3 class="font-black text-slate-900 text-base">Submit Leave Application</h3>
      <button onclick="document.getElementById('leave-modal').classList.add('hidden')" class="p-1 hover:bg-slate-100 rounded-lg text-slate-400 hover:text-slate-600">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="attendance.php" class="space-y-4 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="apply_leave">

      <div>
        <label class="block font-bold text-slate-700 mb-1">Leave Category</label>
        <select name="leave_type" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
          <option value="Sick Leave">Sick Leave / Medical Recovery</option>
          <option value="Family Emergency">Family Emergency / Urgent Domestic</option>
          <option value="Festival / Cultural">Festival / Cultural Observance</option>
          <option value="Medical Appointment">Specialist Doctor Appointment</option>
          <option value="Other">Other Permitted Reason</option>
        </select>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-bold text-slate-700 mb-1">Start Date</label>
          <input type="date" name="start_date" value="<?php echo date('Y-m-d'); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">End Date</label>
          <input type="date" name="end_date" value="<?php echo date('Y-m-d'); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
        </div>
      </div>

      <div>
        <label class="block font-bold text-slate-700 mb-1">Total Days</label>
        <input type="number" name="days_count" value="1" min="1" max="15" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold">
      </div>

      <div>
        <label class="block font-bold text-slate-700 mb-1">Reason & Guardian Explanation</label>
        <textarea name="reason" rows="3" required placeholder="Describe the reason for leave..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
      </div>

      <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
        <button type="button" onclick="document.getElementById('leave-modal').classList.add('hidden')" class="px-4 py-2 text-slate-600 font-semibold hover:bg-slate-50 rounded-xl">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl transition-colors shadow-sm">
          Submit to Class Teacher
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
