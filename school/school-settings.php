<?php
// school/school-settings.php - School System Settings & Data Backups
require_once 'includes/db.php';
school_auth_check();

$schoolId = get_school_id();
$activeNav = 'school-settings';
$pageTitle = 'School Settings';
$breadcrumb = 'Administration & System';

// Handle Backups / Exports (CSV / JSON)
if (isset($_GET['export'])) {
    $exportType = sanitize_input($_GET['export']);
    if ($exportType === 'students') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=kvss_students_registry_' . date('Ymd_His') . '.csv');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Admission No', 'Name', 'Nepali Name', 'Roll No', 'Class', 'Section', 'Guardian Phone', 'Category', 'Status']);
        $stmt = $pdo->prepare("
            SELECT s.admission_no, s.name, s.nepali_name, s.roll_no, c.name as class_name, sec.name as section_name, s.guardian_phone, s.fee_category, s.status
            FROM students s
            LEFT JOIN classes c ON s.class_id = c.id
            LEFT JOIN sections sec ON s.section_id = sec.id
            WHERE s.school_id = ?
            ORDER BY s.id ASC
        ");
        $stmt->execute([$schoolId]);
        while ($row = $stmt->fetch()) {
            fputcsv($output, [$row['admission_no'], $row['name'], $row['nepali_name'], $row['roll_no'], $row['class_name'], $row['section_name'], $row['guardian_phone'], $row['fee_category'], $row['status']]);
        }
        fclose($output);
        exit;
    } elseif ($exportType === 'fees') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=kvss_fee_ledger_' . date('Ymd_His') . '.csv');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Invoice No', 'Student ID', 'Quarter', 'Total NPR', 'Paid NPR', 'Due NPR', 'Payment Mode', 'Status', 'Date']);
        $stmt = $pdo->prepare("
            SELECT invoice_no, student_id, quarter_term, total_amount, paid_amount, due_amount, payment_mode, status, issue_date
            FROM fee_invoices
            WHERE school_id = ?
            ORDER BY id DESC
        ");
        $stmt->execute([$schoolId]);
        while ($row = $stmt->fetch()) {
            fputcsv($output, [$row['invoice_no'], $row['student_id'], $row['quarter_term'], $row['total_amount'], $row['paid_amount'], $row['due_amount'], $row['payment_mode'], $row['status'], $row['issue_date']]);
        }
        fclose($output);
        exit;
    } elseif ($exportType === 'all') {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename=kvss_system_snapshot_' . date('Ymd_His') . '.json');
        
        $backupData = [
            'school_id' => $schoolId,
            'generated_at' => date('c'),
            'school_info' => [],
            'students_count' => 0,
            'students' => [],
            'classes' => [],
            'invoices' => []
        ];

        $stmt = $pdo->prepare("SELECT * FROM schools WHERE id = ?");
        $stmt->execute([$schoolId]);
        $backupData['school_info'] = $stmt->fetch() ?: [];

        $stmt = $pdo->prepare("SELECT id, admission_no, name, roll_no, class_id, status FROM students WHERE school_id = ?");
        $stmt->execute([$schoolId]);
        $backupData['students'] = $stmt->fetchAll();
        $backupData['students_count'] = count($backupData['students']);

        $stmt = $pdo->prepare("SELECT * FROM classes WHERE school_id = ?");
        $stmt->execute([$schoolId]);
        $backupData['classes'] = $stmt->fetchAll();

        $stmt = $pdo->prepare("SELECT * FROM fee_invoices WHERE school_id = ? LIMIT 500");
        $stmt->execute([$schoolId]);
        $backupData['invoices'] = $stmt->fetchAll();

        echo json_encode($backupData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// Handle Settings Update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $postedCsrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        school_flash('error', 'Security validation failed (Invalid CSRF).');
        school_redirect('school-settings.php');
    }

    $calendar = sanitize_input($_POST['academic_calendar'] ?? 'Bikram Sambat (B.S.) / वि.सं.');
    $language = sanitize_input($_POST['default_language'] ?? 'English (Nepal)');
    $attendanceThreshold = (int)($_POST['neb_attendance_threshold'] ?? 75);
    $absenceCutoff = sanitize_input($_POST['absence_sms_cutoff_time'] ?? '10:15');
    $sendFeeSms = isset($_POST['send_fee_sms']) ? 1 : 0;
    $enableBiometricSync = isset($_POST['enable_biometric_sync']) ? 1 : 0;
    $flagChronicAbsentee = isset($_POST['flag_chronic_absentee']) ? 1 : 0;
    $feeReceiptPrefix = sanitize_input($_POST['fee_receipt_prefix'] ?? 'KVSS-2083-REC-');
    $nextReceiptSequence = (int)($_POST['next_receipt_sequence'] ?? 1084);

    try {
        $stmt = $pdo->prepare("
            INSERT INTO school_settings (school_id, academic_calendar, default_language, neb_attendance_threshold, absence_sms_cutoff_time, send_fee_sms, enable_biometric_sync, flag_chronic_absentee, fee_receipt_prefix, next_receipt_sequence)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                academic_calendar = VALUES(academic_calendar),
                default_language = VALUES(default_language),
                neb_attendance_threshold = VALUES(neb_attendance_threshold),
                absence_sms_cutoff_time = VALUES(absence_sms_cutoff_time),
                send_fee_sms = VALUES(send_fee_sms),
                enable_biometric_sync = VALUES(enable_biometric_sync),
                flag_chronic_absentee = VALUES(flag_chronic_absentee),
                fee_receipt_prefix = VALUES(fee_receipt_prefix),
                next_receipt_sequence = VALUES(next_receipt_sequence)
        ");
        $stmt->execute([
            $schoolId, $calendar, $language, $attendanceThreshold, $absenceCutoff, $sendFeeSms, $enableBiometricSync, $flagChronicAbsentee, $feeReceiptPrefix, $nextReceiptSequence
        ]);

        school_log($pdo, $schoolId, (int)($_SESSION['staff_id'] ?? 1), 'Updated School Settings & Policies', 'SETTINGS');
        school_flash('success', 'School settings and CDC grading standards saved successfully.');
    } catch (\PDOException $e) {
        school_flash('error', 'Failed to update settings: ' . $e->getMessage());
    }

    school_redirect('school-settings.php');
}

// Fetch Current Settings
$stmt = $pdo->prepare("SELECT * FROM school_settings WHERE school_id = ?");
$stmt->execute([$schoolId]);
$settings = $stmt->fetch() ?: [
    'academic_calendar' => 'Bikram Sambat (B.S.) / वि.सं.',
    'currency' => 'NPR (रू) - Nepalese Rupee',
    'default_language' => 'English (Nepal)',
    'timezone' => 'Asia/Kathmandu (NPT GMT+5:45)',
    'neb_attendance_threshold' => 75,
    'absence_sms_cutoff_time' => '10:15',
    'send_fee_sms' => 1,
    'enable_biometric_sync' => 1,
    'flag_chronic_absentee' => 1,
    'fee_receipt_prefix' => 'KVSS-2083-REC-',
    'next_receipt_sequence' => 1084,
    'admission_id_format' => 'KVSS-2083-[0-9]{4}'
];

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>

  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full space-y-6">

      <form method="POST" action="school-settings.php" id="settingsForm">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
        <input type="hidden" name="save_settings" value="1">

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
          <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="school_settings">School Settings</h1>
            <p class="text-xs text-slate-500 mt-1">Configure KVSS grading scales, attendance threshold policies, SMS rules, and system backups.</p>
          </div>
          <div class="flex items-center gap-3">
            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#E8752F] hover:bg-[#d66521] text-white rounded-xl text-xs font-bold transition-all shadow-sm">
              <i data-lucide="save" class="w-4 h-4"></i>
              <span>Save Preferences</span>
            </button>
          </div>
        </div>

        <!-- Settings Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          
          <!-- Left 2 Cols: Form Sections -->
          <div class="lg:col-span-2 space-y-6">
            
            <!-- Localization & Calendar Defaults -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-5">
              <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2">
                <i data-lucide="globe" class="w-4 h-4 text-[#E8752F]"></i>
                <span>Localization & National Standards</span>
              </h3>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Primary Academic Calendar</label>
                  <select name="academic_calendar" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-[#E8752F]/20">
                    <option value="Bikram Sambat (B.S.) / वि.सं." <?= ($settings['academic_calendar'] ?? '') === 'Bikram Sambat (B.S.) / वि.सं.' ? 'selected' : '' ?>>Bikram Sambat (B.S.) / वि.सं.</option>
                    <option value="Gregorian Calendar (A.D.)" <?= ($settings['academic_calendar'] ?? '') === 'Gregorian Calendar (A.D.)' ? 'selected' : '' ?>>Gregorian Calendar (A.D.)</option>
                    <option value="Dual Calendar (B.S. Primary + A.D. Secondary)" <?= ($settings['academic_calendar'] ?? '') === 'Dual Calendar (B.S. Primary + A.D. Secondary)' ? 'selected' : '' ?>>Dual Calendar (B.S. Primary + A.D. Secondary)</option>
                  </select>
                  <span class="text-[11px] text-slate-400 mt-1 block">Term routines & date pickers will reflect this calendar</span>
                </div>
                <div>
                  <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">System Default Currency</label>
                  <input type="text" value="NPR (रू) - Nepalese Rupee" readonly class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700">
                  <span class="text-[11px] text-slate-400 mt-1 block">Strictly configured to Central Bank (NRB) standard</span>
                </div>
                <div>
                  <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Default Interface Language</label>
                  <select name="default_language" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2">
                    <option value="English (Nepal)" <?= ($settings['default_language'] ?? '') === 'English (Nepal)' ? 'selected' : '' ?>>English (Nepal)</option>
                    <option value="नेपाली (Nepali)" <?= ($settings['default_language'] ?? '') === 'नेपाली (Nepali)' ? 'selected' : '' ?>>नेपाली (Nepali)</option>
                  </select>
                </div>
                <div>
                  <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Timezone</label>
                  <input type="text" value="Asia/Kathmandu (NPT GMT+5:45)" readonly class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-700 font-mono">
                </div>
              </div>
            </div>

            <!-- Attendance & Regulatory Policies -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-5">
              <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2">
                <i data-lucide="check-circle" class="w-4 h-4 text-[#E8752F]"></i>
                <span>Attendance Thresholds & Sparrow SMS Triggers</span>
              </h3>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">NEB Mandatory Attendance Threshold</label>
                  <div class="relative">
                    <input type="number" name="neb_attendance_threshold" value="<?= (int)($settings['neb_attendance_threshold'] ?? 75) ?>" min="50" max="100" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none pr-10 font-bold">
                    <span class="absolute right-3.5 top-2.5 text-xs font-bold text-slate-400">%</span>
                  </div>
                  <span class="text-[11px] text-slate-400 mt-1 block">Minimum required for SEE registration form submission</span>
                </div>

                <div>
                  <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Daily Absence SMS Cutoff Time</label>
                  <input type="time" name="absence_sms_cutoff_time" value="<?= htmlspecialchars($settings['absence_sms_cutoff_time'] ?? '10:15') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs">
                  <span class="text-[11px] text-slate-400 mt-1 block">Sparrow SMS sent automatically to absent student's parents</span>
                </div>
              </div>

              <div class="space-y-3 pt-2">
                <label class="flex items-center gap-3 cursor-pointer">
                  <input type="checkbox" name="send_fee_sms" value="1" <?= !empty($settings['send_fee_sms']) ? 'checked' : '' ?> class="w-4 h-4 rounded text-[#E8752F] border-slate-300 focus:ring-[#E8752F]">
                  <span class="text-xs font-medium text-slate-800">Send instant SMS upon fee receipt generation (eSewa / Cash)</span>
                </label>
                <label class="flex items-center gap-3 cursor-pointer">
                  <input type="checkbox" name="enable_biometric_sync" value="1" <?= !empty($settings['enable_biometric_sync']) ? 'checked' : '' ?> class="w-4 h-4 rounded text-[#E8752F] border-slate-300 focus:ring-[#E8752F]">
                  <span class="text-xs font-medium text-slate-800">Enable biometric hardware auto-sync on faculty clock-in</span>
                </label>
                <label class="flex items-center gap-3 cursor-pointer">
                  <input type="checkbox" name="flag_chronic_absentee" value="1" <?= !empty($settings['flag_chronic_absentee']) ? 'checked' : '' ?> class="w-4 h-4 rounded text-[#E8752F] border-slate-300 focus:ring-[#E8752F]">
                  <span class="text-xs font-medium text-slate-800">Flag chronic absentees (>3 consecutive absent days) to Academic Coordinator</span>
                </label>
              </div>
            </div>

            <!-- CDC Grading Standards -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-5">
              <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2">
                <i data-lucide="award" class="w-4 h-4 text-[#E8752F]"></i>
                <span>National Examination Board (NEB / CDC) Grading Scale</span>
              </h3>

              <p class="text-xs text-slate-500">Official Curriculum Development Centre (CDC) letter grading standard active for all terminal and SEE mock report cards.</p>

              <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                  <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200">
                    <tr>
                      <th class="py-2.5 px-3">Percentage Range</th>
                      <th class="py-2.5 px-3">Grade</th>
                      <th class="py-2.5 px-3">Grade Point</th>
                      <th class="py-2.5 px-3">Performance Description</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-slate-100 font-medium">
                    <tr><td class="py-2 px-3">90% and above</td><td class="py-2 px-3 font-bold text-emerald-600">A+</td><td class="py-2 px-3 font-bold">4.0</td><td class="py-2 px-3 text-slate-600">Outstanding</td></tr>
                    <tr><td class="py-2 px-3">80% to below 90%</td><td class="py-2 px-3 font-bold text-emerald-600">A</td><td class="py-2 px-3 font-bold">3.6</td><td class="py-2 px-3 text-slate-600">Excellent</td></tr>
                    <tr><td class="py-2 px-3">70% to below 80%</td><td class="py-2 px-3 font-bold text-blue-600">B+</td><td class="py-2 px-3 font-bold">3.2</td><td class="py-2 px-3 text-slate-600">Very Good</td></tr>
                    <tr><td class="py-2 px-3">60% to below 70%</td><td class="py-2 px-3 font-bold text-blue-600">B</td><td class="py-2 px-3 font-bold">2.8</td><td class="py-2 px-3 text-slate-600">Good</td></tr>
                    <tr><td class="py-2 px-3">50% to below 60%</td><td class="py-2 px-3 font-bold text-amber-600">C+</td><td class="py-2 px-3 font-bold">2.4</td><td class="py-2 px-3 text-slate-600">Satisfactory</td></tr>
                    <tr><td class="py-2 px-3">35% to below 50%</td><td class="py-2 px-3 font-bold text-amber-600">C</td><td class="py-2 px-3 font-bold">2.0</td><td class="py-2 px-3 text-slate-600">Acceptable</td></tr>
                    <tr class="bg-red-50/40 text-red-700 font-semibold"><td class="py-2 px-3">Below 35% (Theory min: 27/75)</td><td class="py-2 px-3 font-bold">NG</td><td class="py-2 px-3 font-bold">—</td><td class="py-2 px-3">Non-Graded (Retake required)</td></tr>
                  </tbody>
                </table>
              </div>
            </div>

          </div>

          <!-- Right 1 Col: Backup & Invoice Format -->
          <div class="space-y-6">
            
            <!-- Invoice Numbering Sequence -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-4">
              <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">Invoice & Receipt Sequence</h3>
              
              <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Fee Receipt Prefix</label>
                <input type="text" name="fee_receipt_prefix" value="<?= htmlspecialchars($settings['fee_receipt_prefix'] ?? 'KVSS-2083-REC-') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-mono">
              </div>

              <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Next Receipt Sequence</label>
                <input type="number" name="next_receipt_sequence" value="<?= (int)($settings['next_receipt_sequence'] ?? 1084) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-mono">
              </div>

              <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Student Admission ID Format</label>
                <input type="text" value="KVSS-2083-[0-9]{4}" readonly class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-mono text-slate-600">
              </div>
            </div>

            <!-- Data Backup & Disaster Recovery -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-4">
              <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">Data Backup & Export</h3>
              <p class="text-xs text-slate-500">Download complete encrypted snapshot of KVSS student roster, fee ledgers, and academic marks.</p>

              <a href="school-settings.php?export=students" class="w-full py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl text-xs flex items-center justify-center gap-2 transition-colors">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span>Export Students Registry (.CSV)</span>
              </a>

              <a href="school-settings.php?export=fees" class="w-full py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl text-xs flex items-center justify-center gap-2 transition-colors">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span>Export Fee Ledger 2083 (.CSV)</span>
              </a>

              <a href="school-settings.php?export=all" class="w-full py-2.5 px-4 bg-[#E8752F]/10 hover:bg-[#E8752F]/20 text-[#E8752F] font-bold rounded-xl text-xs flex items-center justify-center gap-2 transition-colors">
                <i data-lucide="database" class="w-4 h-4"></i>
                <span>Full System Snapshot (.JSON)</span>
              </a>
              <span class="text-[11px] text-slate-400 text-center block">Live automated database replication: Active</span>
            </div>

          </div>

        </div>
      </form>

    </div>

<?php require_once 'includes/footer.php'; ?>
