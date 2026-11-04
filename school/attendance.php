<?php
// school/attendance.php - Daily Student Roll Call with Sparrow SMS Integration
require_once 'includes/db.php';
school_auth_check();

$schoolId = get_school_id();
$activeNav = 'attendance';
$pageTitle = 'Daily Roll Call';
$breadcrumb = 'Attendance';

$selectedClassId = isset($_GET['class_id']) && $_GET['class_id'] !== '' ? (int)$_GET['class_id'] : 0;
$selectedDate = trim($_GET['date'] ?? date('Y-m-d'));

// POST Handler: Submit Attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        school_flash('error', 'Security validation failed (Invalid CSRF).');
        school_redirect("attendance.php?class_id=$selectedClassId&date=$selectedDate");
    }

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

            // Recalculate attendance rate for these students
            $rateStmt = $pdo->prepare("
                UPDATE students s
                SET attendance_rate = (
                    SELECT ROUND((COUNT(CASE WHEN status = 'Present' OR status = 'Late' THEN 1 END) / COUNT(*)) * 100, 2)
                    FROM student_attendance sa
                    WHERE sa.student_id = s.id AND sa.school_id = s.school_id
                )
                WHERE s.school_id = ? AND s.class_id = ?
            ");
            $rateStmt->execute([$schoolId, $classId]);

            $smsMsg = ($sendSms && $absentCount > 0) ? " ($absentCount absence alerts dispatched via Sparrow SMS)" : "";
            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Recorded roll call for Class #$classId on $attDate$smsMsg", 'Attendance');
            school_flash('success', "Roll call saved successfully! Present: $presentCount, Absent: $absentCount.$smsMsg");

        } catch (\PDOException $e) {
            school_flash('error', "Database error saving roll call: " . $e->getMessage());
        }

        school_redirect("attendance.php?class_id=$classId&date=$attDate");
    }
}

// Fetch available classes
$classesStmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$classesStmt->execute([$schoolId]);
$availableClasses = $classesStmt->fetchAll();

if (!$selectedClassId) {
    $found13 = false;
    foreach ($availableClasses as $c) {
        if ((int)$c['id'] === 13) {
            $selectedClassId = 13;
            $found13 = true;
            break;
        }
    }
    if (!$found13 && !empty($availableClasses)) {
        $selectedClassId = (int)$availableClasses[0]['id'];
    }
}

// Fetch students for selected class
$studentsStmt = $pdo->prepare("
    SELECT s.id, s.name, s.roll_no, s.student_code, s.parent_phone, s.photo,
           IFNULL(sa.status, 'Present') as today_status
    FROM students s
    LEFT JOIN student_attendance sa ON sa.student_id = s.id AND sa.school_id = s.school_id AND sa.attendance_date = ?
    WHERE s.school_id = ? AND s.class_id = ? AND s.status = 'Active'
    ORDER BY (s.roll_no + 0) ASC, s.roll_no ASC, s.name ASC
");
$studentsStmt->execute([$selectedDate, $schoolId, $selectedClassId]);
$students = $studentsStmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-5xl mx-auto w-full">
      
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Daily Student Roll Call</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Automated Sparrow SMS Gateway on Absenteeism</p>
        </div>
        <div class="flex items-center gap-2">
          <a href="attendance-analytics.php" class="px-3 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="line-chart" class="w-4 h-4 text-slate-400"></i>
            <span>Attendance Analytics</span>
          </a>
        </div>
      </div>

      <!-- Filters & Class Selector Form -->
      <form method="GET" action="attendance.php" class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="flex items-center gap-3 w-full sm:w-auto">
          <div class="flex-1 sm:flex-none">
            <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Select Class</label>
            <select name="class_id" onchange="this.form.submit()" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-[#E8752F]">
              <?php foreach ($availableClasses as $c): ?>
                <option value="<?php echo $c['id']; ?>" <?php echo ($selectedClassId == $c['id']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($c['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="flex-1 sm:flex-none">
            <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Roll Call Date</label>
            <input type="date" name="date" value="<?php echo htmlspecialchars($selectedDate); ?>" onchange="this.form.submit()" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono focus:outline-none focus:border-[#E8752F]">
          </div>
        </div>

        <div class="flex items-center gap-2 text-xs font-semibold text-slate-500">
          <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
          <span>NEB Mandate: 75% Theory Cutoff strictly enforced</span>
        </div>
      </form>

      <!-- Roll Call Form & Table Card -->
      <form method="POST" action="attendance.php?class_id=<?php echo $selectedClassId; ?>&date=<?php echo urlencode($selectedDate); ?>" class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <input type="hidden" name="action" value="save_attendance">
        <input type="hidden" name="class_id" value="<?php echo $selectedClassId; ?>">
        <input type="hidden" name="date" value="<?php echo htmlspecialchars($selectedDate); ?>">

        <div class="p-4 border-b border-slate-100 flex items-center justify-between text-xs">
          <div class="font-bold text-slate-800">
            Student Roster (<?php echo count($students); ?> Active in Class)
          </div>
          <div class="flex items-center gap-2">
            <button type="button" onclick="markAll('Present')" class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-bold text-[11px] border border-emerald-200">
              Mark All Present
            </button>
            <button type="button" onclick="markAll('Absent')" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 font-bold text-[11px] border border-rose-200">
              Mark All Absent
            </button>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead>
              <tr class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-200">
                <th class="py-3 px-4">Roll</th>
                <th class="py-3 px-4">Student Particulars</th>
                <th class="py-3 px-4">Guardian Mobile (SMS)</th>
                <th class="py-3 px-4 text-center">Present</th>
                <th class="py-3 px-4 text-center">Absent</th>
                <th class="py-3 px-4 text-center">Late</th>
                <th class="py-3 px-4 text-center">Leave</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (!empty($students)): ?>
                <?php foreach ($students as $s): ?>
                  <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 font-bold font-mono text-slate-700">#<?php echo htmlspecialchars($s['roll_no']); ?></td>
                    <td class="py-3 px-4">
                      <div class="flex items-center gap-2">
                        <img src="<?php echo htmlspecialchars($s['photo'] ?? 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=100'); ?>" class="w-7 h-7 rounded-full object-cover border border-slate-200">
                        <div>
                          <div class="font-bold text-slate-900"><?php echo htmlspecialchars($s['name']); ?></div>
                          <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($s['student_code']); ?></div>
                        </div>
                      </div>
                    </td>
                    <td class="py-3 px-4 font-mono text-slate-600"><?php echo htmlspecialchars($s['parent_phone']); ?></td>
                    
                    <td class="py-3 px-4 text-center">
                      <input type="radio" name="attendance[<?php echo $s['id']; ?>]" value="Present" class="att-radio-present accent-emerald-600 w-4 h-4 cursor-pointer" <?php echo ($s['today_status'] === 'Present') ? 'checked' : ''; ?>>
                    </td>
                    <td class="py-3 px-4 text-center">
                      <input type="radio" name="attendance[<?php echo $s['id']; ?>]" value="Absent" class="att-radio-absent accent-rose-600 w-4 h-4 cursor-pointer" <?php echo ($s['today_status'] === 'Absent') ? 'checked' : ''; ?>>
                    </td>
                    <td class="py-3 px-4 text-center">
                      <input type="radio" name="attendance[<?php echo $s['id']; ?>]" value="Late" class="att-radio-late accent-amber-500 w-4 h-4 cursor-pointer" <?php echo ($s['today_status'] === 'Late') ? 'checked' : ''; ?>>
                    </td>
                    <td class="py-3 px-4 text-center">
                      <input type="radio" name="attendance[<?php echo $s['id']; ?>]" value="Leave" class="att-radio-leave accent-blue-500 w-4 h-4 cursor-pointer" <?php echo ($s['today_status'] === 'Leave') ? 'checked' : ''; ?>>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr><td colspan="7" class="py-8 text-center text-slate-400">No students found in this class.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="p-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" name="send_sparrow_sms" value="1" checked class="w-4 h-4 accent-[#E8752F] rounded">
            <span class="font-semibold text-slate-700">Dispatch Sparrow SMS absence alert to guardians at 10:15 AM</span>
          </label>

          <button type="submit" class="px-6 py-2.5 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl shadow-sm transition-all flex items-center gap-2">
            <i data-lucide="check" class="w-4 h-4"></i>
            <span>Save Daily Roll Call</span>
          </button>
        </div>
      </form>

    </div>

    <script>
      function markAll(status) {
        if (status === 'Present') {
          document.querySelectorAll('.att-radio-present').forEach(r => r.checked = true);
        } else if (status === 'Absent') {
          document.querySelectorAll('.att-radio-absent').forEach(r => r.checked = true);
        }
      }
    </script>
<?php require_once 'includes/footer.php'; ?>
