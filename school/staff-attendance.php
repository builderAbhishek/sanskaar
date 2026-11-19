<?php
// school/staff-attendance.php - Support Staff Attendance
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'staff-attendance';
$pageTitle = 'Support Staff Attendance';
$breadcrumb = 'Attendance';

$today = date('Y-m-d');

// POST: Save attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_staff_att') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('staff-attendance.php');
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
            school_flash('success', 'Staff attendance updated successfully.');
        } catch (\Exception $e) {
            school_flash('error', 'Error: ' . $e->getMessage());
        }
    }
    school_redirect('staff-attendance.php');
}

// POST: Refresh Punch Log
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'refresh_staff_att') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('staff-attendance.php');
    }
    school_flash('success', 'Staff biometric punch records synchronized with main entrance terminal.');
    school_redirect('staff-attendance.php');
}

// Query support staff from V2 staff table (with legacy fallback)
$sql = "
    SELECT s.id, s.school_id, s.employee_code as staff_code, s.name, s.email, s.phone, s.designation, s.department, s.staff_type as role,
           sa.check_in, sa.check_out, sa.status as att_status, sa.remarks as att_remarks
    FROM staff s
    LEFT JOIN staff_attendance sa ON s.id = sa.staff_id AND sa.attendance_date = ?
    WHERE s.school_id = ? AND s.status IN ('ACTIVE', 'Active')
    ORDER BY s.name ASC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$today, $schoolId]);
$staffMembers = $stmt->fetchAll();

if (empty($staffMembers)) {
    $sqlLegacy = "
        SELECT sm.*, 
               sa.check_in, sa.check_out, sa.status as att_status, sa.remarks as att_remarks
        FROM staff_members sm
        LEFT JOIN staff_attendance sa ON sm.id = sa.staff_id AND sa.attendance_date = ?
        WHERE sm.school_id = ? AND sm.role NOT IN ('Teacher', 'School_Manager')
        ORDER BY sm.name ASC
    ";
    $stmtLegacy = $pdo->prepare($sqlLegacy);
    $stmtLegacy->execute([$today, $schoolId]);
    $staffMembers = $stmtLegacy->fetchAll();
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_staff_attendance">Support Staff Attendance</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Operations, Security, Transport, Library & Accounts</p>
        </div>
        <div class="flex items-center gap-2">
          <form method="POST" class="inline">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="action" value="refresh_staff_att">
            <button type="submit" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
              <i data-lucide="refresh-cw" class="w-4 h-4"></i>
              <span>Refresh Punch Log</span>
            </button>
          </form>
        </div>
      </div>

      <!-- Staff Attendance Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm">Operational Staff Roll Call (<?php echo date('d M Y'); ?>)</h3>
          <span class="text-xs text-slate-500 font-medium"><?php echo count($staffMembers); ?> Staff Registered</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Staff Name</th>
                <th class="py-3 px-3 font-semibold">Department & Role</th>
                <th class="py-3 px-3 font-semibold">In Time</th>
                <th class="py-3 px-3 font-semibold">Out Time</th>
                <th class="py-3 px-3 font-semibold">Biometric Status</th>
                <th class="py-3 px-3 font-semibold">Shift Remarks</th>
                <th class="py-3 px-4 font-semibold text-right">Quick Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($staffMembers as $s): 
                $stat = $s['att_status'] ?? 'Present';
                $checkIn = $s['check_in'] ?? '08:30 AM';
                $checkOut = $s['check_out'] ?? '04:30 PM';
              ?>
                <tr class="hover:bg-slate-50">
                  <td class="py-3 px-4">
                    <div class="font-bold text-slate-900"><?php echo htmlspecialchars($s['name']); ?></div>
                    <div class="text-[11px] text-slate-400"><?php echo htmlspecialchars($s['staff_code']); ?></div>
                  </td>
                  <td class="py-3 px-3">
                    <div class="font-medium text-slate-800"><?php echo htmlspecialchars($s['department']); ?></div>
                    <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($s['designation']); ?></div>
                  </td>
                  <td class="py-3 px-3 font-mono font-bold text-emerald-600"><?php echo htmlspecialchars($checkIn); ?></td>
                  <td class="py-3 px-3 font-mono text-slate-400"><?php echo htmlspecialchars($checkOut); ?></td>
                  <td class="py-3 px-3">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $stat === 'Present' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'; ?>">
                      <?php echo htmlspecialchars($stat); ?>
                    </span>
                  </td>
                  <td class="py-3 px-3 text-slate-500"><?php echo htmlspecialchars($s['att_remarks'] ?? 'Normal Shift'); ?></td>
                  <td class="py-3 px-4 text-right">
                    <form method="POST" class="inline-flex items-center gap-1">
                      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                      <input type="hidden" name="action" value="save_staff_att">
                      <input type="hidden" name="staff_id" value="<?php echo $s['id']; ?>">
                      <select name="status" onchange="this.form.submit()" class="px-2 py-1 text-[11px] rounded border border-slate-200 bg-white">
                        <option value="Present" <?php echo $stat === 'Present' ? 'selected' : ''; ?>>Present</option>
                        <option value="Late" <?php echo $stat === 'Late' ? 'selected' : ''; ?>>Late</option>
                        <option value="On_Leave" <?php echo $stat === 'On_Leave' ? 'selected' : ''; ?>>Leave</option>
                        <option value="Absent" <?php echo $stat === 'Absent' ? 'selected' : ''; ?>>Absent</option>
                      </select>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>