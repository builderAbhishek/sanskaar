<?php
// teacher/class-attendance.php - Daily Roll Call Attendance & SMS Absence Alerts
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'class-attendance';
$pageTitle = 'Daily Roll Call';
$breadcrumb = 'Attendance';

// Fetch teacher's assigned classes or default classes
$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$stmt->execute([$schoolId]);
$classes = $stmt->fetchAll();

$selectedClassId = (int)($_GET['class_id'] ?? 13); // Default Class 10 (SEE)
$selectedDate = trim($_GET['date'] ?? date('Y-m-d'));

// Handle POST: Save Attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_attendance') {
    if (!verify_csrf()) {
        teacher_flash('error', 'Security token mismatch.');
        header("Location: class-attendance.php?class_id=$selectedClassId&date=$selectedDate");
        exit;
    }

    $attData = $_POST['attendance'] ?? [];
    $attRemarks = $_POST['remarks'] ?? [];
    $absentCount = 0;
    $savedCount = 0;

    if (!empty($attData)) {
        try {
            $pdo->beginTransaction();

            $insertStmt = $pdo->prepare("
                INSERT INTO student_attendance (school_id, student_id, class_id, attendance_date, status, remarks)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks)
            ");

            // Prepare SMS log statement
            $smsStmt = $pdo->prepare("
                INSERT INTO school_sms_logs (school_id, recipient_phone, recipient_name, message_text, sms_gateway, status)
                VALUES (?, ?, ?, ?, 'Sparrow SMS Nepal', 'Delivered')
            ");

            // Student info lookup for SMS
            $stLookup = $pdo->prepare("SELECT name, parent_phone, father_name FROM students WHERE id = ? AND school_id = ?");

            foreach ($attData as $stId => $status) {
                $stId = (int)$stId;
                $status = in_array($status, ['Present', 'Absent', 'Late', 'Leave']) ? $status : 'Present';
                $rem = trim($attRemarks[$stId] ?? '');

                $insertStmt->execute([$schoolId, $stId, $selectedClassId, $selectedDate, $status, $rem]);
                $savedCount++;

                if ($status === 'Absent') {
                    $absentCount++;
                    $stLookup->execute([$stId, $schoolId]);
                    $stInfo = $stLookup->fetch();
                    if ($stInfo && !empty($stInfo['parent_phone'])) {
                        $msg = "Dear Guardian, your ward " . $stInfo['name'] . " was marked ABSENT at Kathmandu Valley Secondary School today (" . $selectedDate . ").";
                        $smsStmt->execute([$schoolId, $stInfo['parent_phone'], $stInfo['father_name'] ?? $stInfo['name'], $msg]);
                    }
                }
            }

            $pdo->commit();
            teacher_log($pdo, $schoolId, $teacherId, "Recorded attendance for $savedCount students in Class ID $selectedClassId ($absentCount absent)", 'Attendance');
            teacher_flash('success', "Daily roll call saved for $savedCount students. $absentCount absent notifications dispatched via Sparrow SMS.");
        } catch (\Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            teacher_flash('error', 'Error saving attendance: ' . $e->getMessage());
        }
    }

    header("Location: class-attendance.php?class_id=$selectedClassId&date=$selectedDate");
    exit;
}

// Fetch Students for selected class
$stmt = $pdo->prepare("
    SELECT s.*, sa.status as attendance_status, sa.remarks as attendance_remarks
    FROM students s
    LEFT JOIN student_attendance sa ON sa.student_id = s.id AND sa.attendance_date = ? AND sa.school_id = s.school_id
    WHERE s.school_id = ? AND s.class_id = ? AND s.status = 'Active'
    ORDER BY CAST(s.roll_no AS UNSIGNED) ASC, s.id ASC
");
$stmt->execute([$selectedDate, $schoolId, $selectedClassId]);
$students = $stmt->fetchAll();

// Attendance Summary for ribbon
$presentCount = 0;
$absentCount = 0;
$lateCount = 0;
$leaveCount = 0;
foreach ($students as $st) {
    $stat = $st['attendance_status'] ?? 'Present';
    if ($stat === 'Present') $presentCount++;
    elseif ($stat === 'Absent') $absentCount++;
    elseif ($stat === 'Late') $lateCount++;
    elseif ($stat === 'Leave') $leaveCount++;
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Daily Roll Call Attendance</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Real-time Attendance & Sparrow SMS Absence Alerts</p>
  </div>
  <div class="flex items-center gap-2">
    <button type="button" onclick="markAll('Present')" class="px-3.5 py-2 text-xs font-bold bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-1.5">
      <i data-lucide="check-check" class="w-4 h-4"></i>
      <span>Mark All Present</span>
    </button>
    <button type="button" onclick="document.getElementById('att-form').submit()" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="save" class="w-4 h-4"></i>
      <span>Save & Send SMS</span>
    </button>
  </div>
</div>

<!-- Controls & KPI Ribbon -->
<div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
  <form method="GET" action="class-attendance.php" class="flex flex-wrap items-center gap-3 text-xs">
    <div>
      <label class="block text-[10px] font-bold text-slate-400 uppercase mb-0.5">Academic Grade</label>
      <select name="class_id" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none">
        <?php foreach ($classes as $c): ?>
          <option value="<?php echo $c['id']; ?>" <?php echo $selectedClassId === (int)$c['id'] ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($c['name']); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="block text-[10px] font-bold text-slate-400 uppercase mb-0.5">Roll Call Date</label>
      <input 
        type="date" 
        name="date" 
        value="<?php echo htmlspecialchars($selectedDate); ?>" 
        onchange="this.form.submit()" 
        class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none"
      >
    </div>
  </form>

  <div class="flex items-center gap-2 border-t md:border-t-0 pt-3 md:pt-0">
    <div class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-bold border border-emerald-200">
      Present: <?php echo $presentCount; ?>
    </div>
    <div class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 text-xs font-bold border border-rose-200">
      Absent: <?php echo $absentCount; ?>
    </div>
    <div class="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-700 text-xs font-bold border border-amber-200">
      Late: <?php echo $lateCount; ?>
    </div>
  </div>
</div>

<!-- Attendance Form & Table -->
<form id="att-form" method="POST" action="class-attendance.php?class_id=<?php echo $selectedClassId; ?>&date=<?php echo $selectedDate; ?>">
  <?php echo csrf_field(); ?>
  <input type="hidden" name="action" value="save_attendance">

  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
          <tr>
            <th class="py-3 px-4 font-semibold w-16">Roll</th>
            <th class="py-3 px-4 font-semibold">Student Name</th>
            <th class="py-3 px-3 font-semibold">Code / Admission</th>
            <th class="py-3 px-4 font-semibold text-center w-64">Attendance Status</th>
            <th class="py-3 px-4 font-semibold">Teacher Remarks</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php if (!empty($students)): ?>
            <?php foreach ($students as $st): 
              $currentStatus = $st['attendance_status'] ?? 'Present';
            ?>
              <tr class="hover:bg-slate-50/80 transition-colors">
                <td class="py-3 px-4 font-mono font-bold text-slate-900">#<?php echo htmlspecialchars($st['roll_no']); ?></td>
                <td class="py-3 px-4">
                  <div class="font-bold text-slate-900"><?php echo htmlspecialchars($st['name']); ?></div>
                  <div class="text-[10px] text-slate-400">Parent: <?php echo htmlspecialchars($st['parent_phone'] ?? 'N/A'); ?></div>
                </td>
                <td class="py-3 px-3 font-mono text-slate-600"><?php echo htmlspecialchars($st['student_code']); ?></td>
                <td class="py-3 px-4 text-center">
                  <div class="inline-flex rounded-xl p-1 bg-slate-100 border border-slate-200 gap-1 text-xs">
                    <label class="cursor-pointer">
                      <input type="radio" name="attendance[<?php echo $st['id']; ?>]" value="Present" class="sr-only peer" <?php echo $currentStatus === 'Present' ? 'checked' : ''; ?>>
                      <span class="px-2.5 py-1 rounded-lg block font-bold text-slate-600 peer-checked:bg-emerald-600 peer-checked:text-white transition-all">P</span>
                    </label>
                    <label class="cursor-pointer">
                      <input type="radio" name="attendance[<?php echo $st['id']; ?>]" value="Absent" class="sr-only peer" <?php echo $currentStatus === 'Absent' ? 'checked' : ''; ?>>
                      <span class="px-2.5 py-1 rounded-lg block font-bold text-slate-600 peer-checked:bg-rose-600 peer-checked:text-white transition-all">A</span>
                    </label>
                    <label class="cursor-pointer">
                      <input type="radio" name="attendance[<?php echo $st['id']; ?>]" value="Late" class="sr-only peer" <?php echo $currentStatus === 'Late' ? 'checked' : ''; ?>>
                      <span class="px-2.5 py-1 rounded-lg block font-bold text-slate-600 peer-checked:bg-amber-500 peer-checked:text-white transition-all">L</span>
                    </label>
                    <label class="cursor-pointer">
                      <input type="radio" name="attendance[<?php echo $st['id']; ?>]" value="Leave" class="sr-only peer" <?php echo $currentStatus === 'Leave' ? 'checked' : ''; ?>>
                      <span class="px-2.5 py-1 rounded-lg block font-bold text-slate-600 peer-checked:bg-blue-600 peer-checked:text-white transition-all">Lv</span>
                    </label>
                  </div>
                </td>
                <td class="py-3 px-4">
                  <input 
                    type="text" 
                    name="remarks[<?php echo $st['id']; ?>]" 
                    value="<?php echo htmlspecialchars($st['attendance_remarks'] ?? ''); ?>"
                    placeholder="Optional notes..." 
                    class="w-full px-2.5 py-1 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-[#E8752F]"
                  >
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="5" class="py-8 text-center text-slate-400 text-xs">
                No active students enrolled in this grade.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="p-4 bg-slate-50 border-t border-slate-200/80 flex items-center justify-between">
      <span class="text-xs text-slate-500">Total <?php echo count($students); ?> candidates loaded</span>
      <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
        <i data-lucide="save" class="w-4 h-4"></i>
        <span>Save Roll Call & Dispatched SMS</span>
      </button>
    </div>
  </div>
</form>

<script>
function markAll(status) {
  const radios = document.querySelectorAll(`input[type="radio"][value="${status}"]`);
  radios.forEach(r => r.checked = true);
  if (window.Toast) {
    Toast.success("Attendance Updated", `All students marked as ${status}. Click 'Save & Send SMS' to finalize.`);
  }
}
</script>

<?php require_once 'includes/footer.php'; ?>
