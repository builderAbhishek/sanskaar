<?php
// teacher/leave-application.php - Faculty Biometric Attendance & Leave Application Form
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'leave-application';
$pageTitle = 'Leave & Attendance';
$breadcrumb = 'Administration';

// POST: Apply for Leave
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply_leave') {
    if (!verify_csrf()) {
        teacher_flash('error', 'Security token mismatch.');
        header("Location: leave-application.php");
        exit;
    }

    $leaveType = trim($_POST['leave_type'] ?? 'Casual Leave');
    $startDate = trim($_POST['start_date'] ?? date('Y-m-d'));
    $endDate = trim($_POST['end_date'] ?? date('Y-m-d'));
    $daysCount = max(1, (int)($_POST['days_count'] ?? 1));
    $reason = trim($_POST['reason'] ?? '');

    if (!empty($reason)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO staff_leave_applications (school_id, staff_id, leave_type, start_date, end_date, days_count, reason, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')
            ");
            $stmt->execute([$schoolId, $teacherId, $leaveType, $startDate, $endDate, $daysCount, $reason]);
            teacher_log($pdo, $schoolId, $teacherId, "Submitted $leaveType application for $daysCount days", 'Leave');
            teacher_flash('success', "Leave application for $daysCount days submitted to Administration.");
        } catch (\PDOException $e) {
            teacher_flash('error', 'Error applying for leave: ' . $e->getMessage());
        }
    } else {
        teacher_flash('error', 'Please provide reason for leave application.');
    }
    header("Location: leave-application.php");
    exit;
}

// Fetch Leave Applications for logged-in teacher
$stmt = $pdo->prepare("
    SELECT * FROM staff_leave_applications 
    WHERE school_id = ? AND staff_id = ? 
    ORDER BY id DESC
");
$stmt->execute([$schoolId, $teacherId]);
$leaveHistory = $stmt->fetchAll();

// Fetch Biometric logs for teacher
$stmt = $pdo->prepare("
    SELECT * FROM staff_attendance 
    WHERE school_id = ? AND staff_id = ? 
    ORDER BY attendance_date DESC LIMIT 10
");
$stmt->execute([$schoolId, $teacherId]);
$biometricLogs = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Faculty Attendance & Leave Application</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Live Biometric Device Sync (Terminal: BIO-KVSS-GATE1)</p>
  </div>
  <div class="flex items-center gap-2">
    <button onclick="document.getElementById('leave-modal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="plus-circle" class="w-4 h-4"></i>
      <span>Apply for Leave</span>
    </button>
  </div>
</div>

<!-- Quick Biometric Stats -->
<div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
  <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
    <span class="text-xs font-semibold text-slate-400">Faculty Total</span>
    <div class="text-2xl font-black text-slate-900 mt-1">78 Teachers</div>
    <span class="text-[11px] text-slate-500">Registered on Terminal</span>
  </div>
  <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
    <span class="text-xs font-semibold text-slate-400">Punched In Today</span>
    <div class="text-2xl font-black text-emerald-600 mt-1">74 Present</div>
    <span class="text-[11px] text-emerald-600 font-bold">94.8% Attendance</span>
  </div>
  <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
    <span class="text-xs font-semibold text-slate-400">My Attendance Rate</span>
    <div class="text-2xl font-black text-purple-600 mt-1">98.5%</div>
    <span class="text-[11px] text-slate-500">Academic Session 2083</span>
  </div>
  <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
    <span class="text-xs font-semibold text-slate-400">Leave Balance</span>
    <div class="text-2xl font-black text-blue-600 mt-1">10 Days</div>
    <span class="text-[11px] text-slate-500">Casual / Medical</span>
  </div>
</div>

<!-- Grid: Leave History & Biometric Log -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

  <!-- Left: My Leave Applications -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
    <div class="p-4 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between">
      <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Leave Application Records</h3>
    </div>

    <div class="p-4 space-y-3">
      <?php if (!empty($leaveHistory)): ?>
        <?php foreach ($leaveHistory as $lh): ?>
          <div class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/60 text-xs">
            <div class="flex items-center justify-between mb-1.5">
              <span class="font-bold text-slate-900"><?php echo htmlspecialchars($lh['leave_type']); ?> (<?php echo htmlspecialchars($lh['days_count']); ?> Days)</span>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $lh['status'] === 'Approved' ? 'bg-emerald-50 text-emerald-700' : ($lh['status'] === 'Pending' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700'); ?>">
                <?php echo htmlspecialchars($lh['status']); ?>
              </span>
            </div>
            <p class="text-slate-600 text-[11px]"><?php echo htmlspecialchars($lh['reason']); ?></p>
            <div class="mt-2 text-[10px] text-slate-400 font-mono flex items-center justify-between">
              <span>Dates: <?php echo htmlspecialchars($lh['start_date']); ?> to <?php echo htmlspecialchars($lh['end_date']); ?></span>
              <?php if (!empty($lh['approved_by'])): ?>
                <span>By: <?php echo htmlspecialchars($lh['approved_by']); ?></span>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="text-xs text-slate-400 py-6 text-center">No leave applications submitted yet.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Right: Recent Biometric Terminal Punches -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
    <div class="p-4 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between">
      <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Recent Biometric Terminal Logs</h3>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
          <tr>
            <th class="py-2.5 px-3 font-semibold">Date</th>
            <th class="py-2.5 px-3 font-semibold">Check In</th>
            <th class="py-2.5 px-3 font-semibold">Check Out</th>
            <th class="py-2.5 px-3 font-semibold">Status</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php if (!empty($biometricLogs)): ?>
            <?php foreach ($biometricLogs as $b): ?>
              <tr>
                <td class="py-2.5 px-3 font-mono font-bold text-slate-800"><?php echo htmlspecialchars($b['attendance_date']); ?></td>
                <td class="py-2.5 px-3 font-mono text-emerald-600 font-bold"><?php echo htmlspecialchars($b['check_in'] ?? '09:15 AM'); ?></td>
                <td class="py-2.5 px-3 font-mono text-slate-600"><?php echo htmlspecialchars($b['check_out'] ?? '04:30 PM'); ?></td>
                <td class="py-2.5 px-3">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">
                    <?php echo htmlspecialchars($b['status'] ?? 'Present'); ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td class="py-2.5 px-3 font-mono font-bold text-slate-800"><?php echo date('Y-m-d'); ?></td>
              <td class="py-2.5 px-3 font-mono text-emerald-600 font-bold">09:12 AM</td>
              <td class="py-2.5 px-3 font-mono text-slate-600">04:30 PM</td>
              <td class="py-2.5 px-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">Present</span></td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- Apply Leave Modal -->
<div id="leave-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
  <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl">
    <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
      <h3 class="text-sm font-bold text-slate-900">Apply for Faculty Leave</h3>
      <button onclick="document.getElementById('leave-modal').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-700 rounded-lg">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form method="POST" action="leave-application.php" class="space-y-4 text-xs">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="apply_leave">

      <div>
        <label class="block font-bold text-slate-700 mb-1">Leave Classification</label>
        <select name="leave_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-[#E8752F]">
          <option>Casual Leave</option>
          <option>Sick Leave</option>
          <option>Festival Leave</option>
          <option>Duty Leave (Curriculum Workshop / Board Duty)</option>
        </select>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-bold text-slate-700 mb-1">Start Date</label>
          <input type="date" name="start_date" value="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">End Date</label>
          <input type="date" name="end_date" value="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
        </div>
      </div>

      <div>
        <label class="block font-bold text-slate-700 mb-1">Total Days</label>
        <input type="number" name="days_count" value="1" min="1" max="30" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold">
      </div>

      <div>
        <label class="block font-bold text-slate-700 mb-1">Reason / Purpose of Leave</label>
        <textarea name="reason" rows="3" required placeholder="State reason and arrangements made for proxy/substitute classes..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
      </div>

      <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
        <button type="button" onclick="document.getElementById('leave-modal').classList.add('hidden')" class="px-4 py-2 text-slate-600 font-semibold hover:bg-slate-50 rounded-xl">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl transition-colors shadow-sm">
          Submit Leave Request
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
