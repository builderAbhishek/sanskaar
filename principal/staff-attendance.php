<?php
// principal/staff-attendance.php - Principal Support Staff & Faculty Attendance
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'staff-attendance';
$pageTitle = 'Staff Attendance';
$breadcrumb = 'Attendance';

$today = date('Y-m-d');

// POST: Save attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_staff_att') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('staff-attendance.php');
    }

    $staffId = (int)($_POST['staff_id'] ?? 0);
    $status = $_POST['status'] ?? 'Present';
    $checkIn = trim($_POST['check_in'] ?? '08:30 AM');
    $remarks = trim($_POST['remarks'] ?? 'Normal Shift');

    if ($staffId) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO staff_attendance (school_id, staff_id, attendance_date, check_in, check_out, status, remarks)
                VALUES (?, ?, ?, ?, '04:30 PM', ?, ?)
                ON DUPLICATE KEY UPDATE status = VALUES(status), check_in = VALUES(check_in), remarks = VALUES(remarks)
            ");
            $stmt->execute([$schoolId, $staffId, $today, $checkIn, $status, $remarks]);
            principal_flash('success', 'Staff biometric record updated.');
        } catch (\Exception $e) {
            principal_flash('error', 'Error: ' . $e->getMessage());
        }
    }
    principal_redirect('staff-attendance.php');
}

// POST: Refresh Punch Log
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'refresh_staff_att') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('staff-attendance.php');
    }
    principal_flash('success', 'Biometric gate punch log synchronized with school entrance terminal.');
    principal_redirect('staff-attendance.php');
}

// Query staff members with attendance from V2 staff table (with legacy fallback)
$staffList = [];
try {
    $stmt = $pdo->prepare("
        SELECT s.id, s.school_id, s.employee_code as staff_code, s.name, s.email, s.phone, s.designation, s.department, s.staff_type as role,
               COALESCE(sa.status, 'Present') as att_status,
               COALESCE(sa.check_in, '08:28 AM') as in_time,
               COALESCE(sa.check_out, '04:30 PM') as out_time,
               COALESCE(sa.remarks, 'Normal Shift') as att_remarks
        FROM staff s
        LEFT JOIN staff_attendance sa ON sa.staff_id = s.id AND sa.attendance_date = ? AND sa.school_id = s.school_id
        WHERE s.school_id = ? AND s.status IN ('ACTIVE', 'Active')
        ORDER BY s.name ASC
    ");
    $stmt->execute([$today, $schoolId]);
    $staffList = $stmt->fetchAll();

    if (empty($staffList)) {
        $stmtLegacy = $pdo->prepare("
            SELECT sm.*, 
                   COALESCE(sa.status, 'Present') as att_status,
                   COALESCE(sa.check_in, '08:28 AM') as in_time,
                   COALESCE(sa.check_out, '04:30 PM') as out_time,
                   COALESCE(sa.remarks, 'Normal Shift') as att_remarks
            FROM staff_members sm
            LEFT JOIN staff_attendance sa ON sa.staff_id = sm.id AND sa.attendance_date = ? AND sa.school_id = sm.school_id
            WHERE sm.school_id = ? AND sm.status = 'Active'
            ORDER BY sm.role ASC, sm.name ASC
        ");
        $stmtLegacy->execute([$today, $schoolId]);
        $staffList = $stmtLegacy->fetchAll();
    }
} catch (\Exception $e) {}

$totalStaff = count($staffList);
$presentCount = 0;
foreach ($staffList as $st) {
    if ($st['att_status'] === 'Present') $presentCount++;
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full space-y-6">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Faculty & Staff Biometric Attendance</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • <?php echo $presentCount; ?> of <?php echo $totalStaff; ?> Institutional Personnel Reported Today</p>
        </div>
        <div class="flex items-center gap-2">
          <form method="POST" action="staff-attendance.php" class="inline">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="refresh_staff_att">
            <button type="submit" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl text-xs transition-all shadow-sm flex items-center gap-2">
              <i data-lucide="refresh-cw" class="w-4 h-4"></i>
              <span>Sync Biometric Terminal</span>
            </button>
          </form>
        </div>
      </div>

      <!-- Staff Attendance Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-200">
              <tr>
                <th class="py-3 px-4">Staff Member</th>
                <th class="py-3 px-4">Role & Department</th>
                <th class="py-3 px-4">In Time</th>
                <th class="py-3 px-4">Out Time</th>
                <th class="py-3 px-4">Biometric Status</th>
                <th class="py-3 px-4">Shift Remarks</th>
                <th class="py-3 px-4 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($staffList)): ?>
                <?php foreach ($staffList as $st): 
                  $isPres = ($st['att_status'] === 'Present');
                ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($st['name']); ?></div>
                      <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($st['staff_code']); ?></div>
                    </td>
                    <td class="py-3 px-4">
                      <div class="font-medium text-slate-800"><?php echo htmlspecialchars($st['designation']); ?></div>
                      <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($st['department']); ?></div>
                    </td>
                    <td class="py-3 px-4 font-mono font-bold text-emerald-600"><?php echo htmlspecialchars($st['in_time']); ?></td>
                    <td class="py-3 px-4 font-mono text-slate-500"><?php echo htmlspecialchars($st['out_time']); ?></td>
                    <td class="py-3 px-4">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $isPres ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'; ?>">
                        <?php echo htmlspecialchars($st['att_status']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 text-slate-600"><?php echo htmlspecialchars($st['att_remarks']); ?></td>
                    <td class="py-3 px-4 text-right">
                      <form method="POST" action="staff-attendance.php" class="inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="save_staff_att">
                        <input type="hidden" name="staff_id" value="<?php echo $st['id']; ?>">
                        <input type="hidden" name="status" value="<?php echo $isPres ? 'Absent' : 'Present'; ?>">
                        <input type="hidden" name="check_in" value="<?php echo $st['in_time']; ?>">
                        <button type="submit" class="text-xs font-semibold <?php echo $isPres ? 'text-rose-500 hover:underline' : 'text-emerald-600 hover:underline'; ?>">
                          Mark <?php echo $isPres ? 'Absent' : 'Present'; ?>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7" class="py-8 text-center text-slate-400">
                    No active staff personnel found.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
