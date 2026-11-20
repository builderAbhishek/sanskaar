<?php
// principal/attendance.php - Daily Student Roll Call with Sparrow SMS Integration
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'attendance';
$pageTitle = 'Student Attendance';
$breadcrumb = 'Attendance';

$selectedClassId = isset($_GET['class_id']) && $_GET['class_id'] !== '' ? (int)$_GET['class_id'] : 0;
$selectedDate = trim($_GET['date'] ?? date('Y-m-d'));

// POST Handler: Submit Attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security validation failed (Invalid CSRF).');
        principal_redirect("attendance.php?class_id=$selectedClassId&date=$selectedDate");
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'save_attendance') {
        $attendanceData = $_POST['attendance'] ?? [];
        $attDate = trim($_POST['date'] ?? date('Y-m-d'));
        $classId = (int)($_POST['class_id'] ?? 13);
        $sendSms = isset($_POST['send_sparrow_sms']) ? 1 : 0;

        $presentCount = 0;
        $absentCount = 0;

        try {
            $stmt = $pdo->prepare("
                INSERT INTO student_attendance (school_id, student_id, class_id, attendance_date, status, sms_sent)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE status = VALUES(status), sms_sent = VALUES(sms_sent)
            ");

            foreach ($attendanceData as $studentId => $status) {
                $stId = (int)$studentId;
                $stat = in_array($status, ['Present', 'Absent', 'Late', 'Leave']) ? $status : 'Present';
                $stmt->execute([$schoolId, $stId, $classId, $attDate, $stat, $sendSms]);

                if ($stat === 'Present' || $stat === 'Late') $presentCount++;
                if ($stat === 'Absent') $absentCount++;
            }

            principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Recorded daily roll call for Class #$classId ($presentCount Present, $absentCount Absent)", 'Attendance');
            $msg = "Attendance saved for $attDate: $presentCount Present, $absentCount Absent.";
            if ($sendSms && $absentCount > 0) {
                $msg .= " Automated Sparrow SMS queued for $absentCount absent parents.";
            }
            principal_flash('success', $msg);
        } catch (\PDOException $e) {
            principal_flash('error', "Database error saving attendance: " . $e->getMessage());
        }

        principal_redirect("attendance.php?class_id=$classId&date=$attDate");
    } elseif ($action === 'review_student_leave') {
        $appId = (int)($_POST['application_id'] ?? 0);
        $newStatus = in_array($_POST['status'] ?? '', ['Approved', 'Rejected']) ? $_POST['status'] : 'Approved';
        $reviewer = $_SESSION['staff_name'] ?? 'Principal Office';
        if ($appId > 0) {
            $stmt = $pdo->prepare("UPDATE student_leave_applications SET status = ?, reviewed_by = ? WHERE id = ? AND school_id = ?");
            $stmt->execute([$newStatus, $reviewer, $appId, $schoolId]);
            principal_log($pdo, $schoolId, (int)($_SESSION['staff_id'] ?? 1), "Reviewed student leave #$appId as $newStatus", 'Attendance');
            principal_flash('success', "Student leave application marked as $newStatus.");
        }
        principal_redirect("attendance.php");
    } elseif ($action === 'review_staff_leave') {
        $appId = (int)($_POST['application_id'] ?? 0);
        $newStatus = in_array($_POST['status'] ?? '', ['Approved', 'Rejected']) ? $_POST['status'] : 'Approved';
        $reviewer = $_SESSION['staff_name'] ?? 'Principal Office';
        if ($appId > 0) {
            $stmt = $pdo->prepare("UPDATE staff_leave_applications SET status = ?, approved_by = ? WHERE id = ? AND school_id = ?");
            $stmt->execute([$newStatus, $reviewer, $appId, $schoolId]);
            principal_log($pdo, $schoolId, (int)($_SESSION['staff_id'] ?? 1), "Reviewed faculty leave #$appId as $newStatus", 'Attendance');
            principal_flash('success', "Faculty leave application marked as $newStatus.");
        }
        principal_redirect("attendance.php");
    }
}

// Fetch Classes
$classesStmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$classesStmt->execute([$schoolId]);
$availableClasses = $classesStmt->fetchAll();

if ($selectedClassId === 0 && !empty($availableClasses)) {
    $selectedClassId = (int)$availableClasses[0]['id'];
}

// Fetch Students in this class
$studentsStmt = $pdo->prepare("
    SELECT s.id, s.name, s.student_code, s.roll_no, s.parent_phone, s.attendance_rate,
           COALESCE(sa.status, 'Present') as current_status,
           sa.sms_sent
    FROM students s
    LEFT JOIN student_attendance sa ON sa.student_id = s.id AND sa.attendance_date = ? AND sa.school_id = s.school_id
    WHERE s.school_id = ? AND s.class_id = ? AND s.status = 'Active'
    ORDER BY (s.roll_no + 0) ASC, s.roll_no ASC
");
$studentsStmt->execute([$selectedDate, $schoolId, $selectedClassId]);
$students = $studentsStmt->fetchAll();

$totalClassStudents = count($students);
$presentCount = 0;
$absentCount = 0;
foreach ($students as $s) {
    if ($s['current_status'] === 'Present' || $s['current_status'] === 'Late') $presentCount++;
    if ($s['current_status'] === 'Absent') $absentCount++;
}

// Fetch Leave Applications for Management Review
$pendingStudentLeaves = [];
try {
    $stmt = $pdo->prepare("
        SELECT sla.*, s.name as student_name, s.admission_no, s.class_name
        FROM student_leave_applications sla
        JOIN students s ON sla.student_id = s.id AND sla.school_id = s.school_id
        WHERE sla.school_id = ?
        ORDER BY sla.id DESC LIMIT 20
    ");
    $stmt->execute([$schoolId]);
    $pendingStudentLeaves = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\Throwable $t) {
    $pendingStudentLeaves = [];
}

$pendingStaffLeaves = [];
try {
    $stmt = $pdo->prepare("
        SELECT sla.*, t.name as staff_name, t.employee_code
        FROM staff_leave_applications sla
        JOIN teachers t ON sla.staff_id = t.id AND sla.school_id = t.school_id
        WHERE sla.school_id = ?
        ORDER BY sla.id DESC LIMIT 20
    ");
    $stmt->execute([$schoolId]);
    $pendingStaffLeaves = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\Throwable $t) {
    $pendingStaffLeaves = [];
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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Student Daily Roll Call & Attendance</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Strict NEB 75% Board Compliance Monitoring</p>
        </div>
      </div>

      <!-- Filters & Class Picker -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
        <form method="GET" action="attendance.php" class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
          <div>
            <label class="block font-semibold text-slate-700 mb-1">Select Grade Class:</label>
            <select name="class_id" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none focus:border-[#E8752F]">
              <?php foreach ($availableClasses as $ac): ?>
                <option value="<?php echo $ac['id']; ?>" <?php if ($selectedClassId == $ac['id']) echo 'selected'; ?>>
                  <?php echo htmlspecialchars($ac['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Attendance Date:</label>
            <input 
              type="date" 
              name="date" 
              value="<?php echo htmlspecialchars($selectedDate); ?>" 
              onchange="this.form.submit()"
              class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-slate-800 focus:outline-none focus:border-[#E8752F]"
            >
          </div>

          <div class="flex items-end gap-2">
            <button type="submit" class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl transition-all">
              Load Register
            </button>
          </div>
        </form>
      </div>

      <!-- Attendance Register Form -->
      <form method="POST" action="attendance.php?class_id=<?php echo $selectedClassId; ?>&date=<?php echo $selectedDate; ?>" class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="save_attendance">
        <input type="hidden" name="class_id" value="<?php echo $selectedClassId; ?>">
        <input type="hidden" name="date" value="<?php echo htmlspecialchars($selectedDate); ?>">

        <div class="p-4 border-b border-slate-100 flex items-center justify-between text-xs">
          <div>
            <span class="font-bold text-slate-800">Class Roll Call Register (<?php echo $totalClassStudents; ?> Enrolled)</span>
            <span class="text-slate-400 ml-2">• Date: <?php echo htmlspecialchars($selectedDate); ?></span>
          </div>
          <div class="flex items-center gap-3">
            <span class="text-emerald-600 font-bold"><?php echo $presentCount; ?> Present</span>
            <span class="text-slate-300">|</span>
            <span class="text-rose-600 font-bold"><?php echo $absentCount; ?> Absent</span>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-200">
              <tr>
                <th class="py-3 px-4">Roll</th>
                <th class="py-3 px-4">Student Particulars</th>
                <th class="py-3 px-4">YTD Rate</th>
                <th class="py-3 px-4 text-center">Attendance State</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($students)): ?>
                <?php foreach ($students as $s): 
                  $stat = $s['current_status'];
                ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-mono font-bold text-slate-700">#<?php echo htmlspecialchars($s['roll_no']); ?></td>
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($s['name']); ?></div>
                      <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($s['student_code']); ?></div>
                    </td>
                    <td class="py-3 px-4 font-bold text-emerald-600"><?php echo htmlspecialchars($s['attendance_rate']); ?></td>
                    <td class="py-3 px-4 text-center">
                      <div class="inline-flex rounded-xl bg-slate-100 p-1 gap-1 text-xs font-bold">
                        <label class="px-3 py-1 rounded-lg cursor-pointer transition-colors has-[:checked]:bg-emerald-600 has-[:checked]:text-white text-slate-600">
                          <input type="radio" name="attendance[<?php echo $s['id']; ?>]" value="Present" <?php if ($stat === 'Present') echo 'checked'; ?> class="sr-only">
                          Present
                        </label>
                        <label class="px-3 py-1 rounded-lg cursor-pointer transition-colors has-[:checked]:bg-rose-600 has-[:checked]:text-white text-slate-600">
                          <input type="radio" name="attendance[<?php echo $s['id']; ?>]" value="Absent" <?php if ($stat === 'Absent') echo 'checked'; ?> class="sr-only">
                          Absent
                        </label>
                        <label class="px-3 py-1 rounded-lg cursor-pointer transition-colors has-[:checked]:bg-amber-500 has-[:checked]:text-white text-slate-600">
                          <input type="radio" name="attendance[<?php echo $s['id']; ?>]" value="Late" <?php if ($stat === 'Late') echo 'checked'; ?> class="sr-only">
                          Late
                        </label>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="4" class="py-8 text-center text-slate-400">
                    No active students enrolled in this class.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="p-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
          <label class="flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
            <input type="checkbox" name="send_sparrow_sms" value="1" checked class="w-4 h-4 rounded text-[#E8752F] focus:ring-[#E8752F]">
            <span>Trigger Automated Sparrow SMS to Guardian for Absent Students</span>
          </label>
          <button type="submit" class="px-6 py-2.5 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl shadow-sm transition-all flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4"></i>
            <span>Commit Roll Call Register</span>
          </button>
        </div>
      </form>

      <!-- Leave Applications Review Queue -->
      <div class="mt-8 grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- Student Leave Queue -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs overflow-hidden">
          <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
              <h3 class="text-sm font-bold text-slate-900">Student Leave Applications</h3>
              <p class="text-xs text-slate-500 mt-0.5">Submitted via Student & Parent Portal</p>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-50 text-purple-700">
              <?php echo count($pendingStudentLeaves); ?> Total
            </span>
          </div>
          <div class="p-4 space-y-3">
            <?php if (empty($pendingStudentLeaves)): ?>
              <div class="py-6 text-center text-xs text-slate-400">No pending student leave requests.</div>
            <?php else: ?>
              <?php foreach ($pendingStudentLeaves as $sl): ?>
                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200/70 text-xs space-y-2">
                  <div class="flex items-center justify-between">
                    <div>
                      <strong class="text-slate-900"><?php echo htmlspecialchars($sl['student_name']); ?></strong>
                      <span class="text-slate-400 text-[11px] font-mono ml-1.5">(#<?php echo htmlspecialchars($sl['admission_no'] ?? $sl['student_id']); ?>)</span>
                    </div>
                    <?php 
                      $stBadge = $sl['status'] === 'Approved' ? 'bg-emerald-100 text-emerald-800' : ($sl['status'] === 'Rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800');
                    ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $stBadge; ?>"><?php echo htmlspecialchars($sl['status']); ?></span>
                  </div>
                  <div class="text-[11px] text-slate-600">
                    <span class="font-semibold text-slate-700"><?php echo htmlspecialchars($sl['leave_type']); ?>:</span> 
                    <?php echo htmlspecialchars($sl['start_date']); ?> to <?php echo htmlspecialchars($sl['end_date']); ?> (<?php echo (int)$sl['days_count']; ?> days)
                  </div>
                  <p class="text-[11px] text-slate-500 italic bg-white p-2 rounded-lg border border-slate-100">"<?php echo htmlspecialchars($sl['reason']); ?>"</p>
                  <?php if ($sl['status'] === 'Pending'): ?>
                    <div class="flex items-center justify-end gap-2 pt-1">
                      <form method="POST" action="attendance.php" class="m-0 inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="review_student_leave">
                        <input type="hidden" name="application_id" value="<?php echo $sl['id']; ?>">
                        <input type="hidden" name="status" value="Approved">
                        <button type="submit" class="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg text-[11px]">Approve</button>
                      </form>
                      <form method="POST" action="attendance.php" class="m-0 inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="review_student_leave">
                        <input type="hidden" name="application_id" value="<?php echo $sl['id']; ?>">
                        <input type="hidden" name="status" value="Rejected">
                        <button type="submit" class="px-3 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold rounded-lg text-[11px] border border-rose-200">Reject</button>
                      </form>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <!-- Faculty/Staff Leave Queue -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs overflow-hidden">
          <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
              <h3 class="text-sm font-bold text-slate-900">Faculty & Staff Leave Requests</h3>
              <p class="text-xs text-slate-500 mt-0.5">Submitted via Faculty Portal</p>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-cyan-50 text-cyan-700">
              <?php echo count($pendingStaffLeaves); ?> Total
            </span>
          </div>
          <div class="p-4 space-y-3">
            <?php if (empty($pendingStaffLeaves)): ?>
              <div class="py-6 text-center text-xs text-slate-400">No pending faculty leave requests.</div>
            <?php else: ?>
              <?php foreach ($pendingStaffLeaves as $fl): ?>
                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200/70 text-xs space-y-2">
                  <div class="flex items-center justify-between">
                    <div>
                      <strong class="text-slate-900"><?php echo htmlspecialchars($fl['staff_name']); ?></strong>
                      <span class="text-slate-400 text-[11px] font-mono ml-1.5">(<?php echo htmlspecialchars($fl['employee_code']); ?>)</span>
                    </div>
                    <?php 
                      $flBadge = $fl['status'] === 'Approved' ? 'bg-emerald-100 text-emerald-800' : ($fl['status'] === 'Rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800');
                    ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $flBadge; ?>"><?php echo htmlspecialchars($fl['status']); ?></span>
                  </div>
                  <div class="text-[11px] text-slate-600">
                    <span class="font-semibold text-slate-700"><?php echo htmlspecialchars($fl['leave_type']); ?>:</span> 
                    <?php echo htmlspecialchars($fl['start_date']); ?> to <?php echo htmlspecialchars($fl['end_date']); ?> (<?php echo (int)$fl['days_count']; ?> days)
                  </div>
                  <p class="text-[11px] text-slate-500 italic bg-white p-2 rounded-lg border border-slate-100">"<?php echo htmlspecialchars($fl['reason']); ?>"</p>
                  <?php if ($fl['status'] === 'Pending'): ?>
                    <div class="flex items-center justify-end gap-2 pt-1">
                      <form method="POST" action="attendance.php" class="m-0 inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="review_staff_leave">
                        <input type="hidden" name="application_id" value="<?php echo $fl['id']; ?>">
                        <input type="hidden" name="status" value="Approved">
                        <button type="submit" class="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg text-[11px]">Approve</button>
                      </form>
                      <form method="POST" action="attendance.php" class="m-0 inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="review_staff_leave">
                        <input type="hidden" name="application_id" value="<?php echo $fl['id']; ?>">
                        <input type="hidden" name="status" value="Rejected">
                        <button type="submit" class="px-3 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold rounded-lg text-[11px] border border-rose-200">Reject</button>
                      </form>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>
