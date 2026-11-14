<?php
require_once __DIR__ . '/includes/db.php';
$student = student_auth_check();

$school_id = (int)$student['school_id'];
$student_id = (int)$student['id'];

// Handle request certificate form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'request_certificate') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('Security token expired. Please try again.', 'error');
        header('Location: certificates.php');
        exit;
    }

    $cert_type = trim($_POST['cert_type'] ?? 'Bonafide Student Certificate');
    $purpose = trim($_POST['purpose'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    try {
        $certNo = 'REQ-2083-' . rand(1000, 9999);
        $stmt = $pdo->prepare("
            INSERT INTO school_certificates (school_id, student_id, cert_no, cert_type, certificate_type, purpose, remarks, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending', NOW())
        ");
        $stmt->execute([$school_id, $student_id, $certNo, $cert_type, $cert_type, $purpose, $notes]);

        student_log($pdo, $school_id, $student_id, "Requested {$cert_type} for {$purpose}", 'Certificates');
        set_flash_message('Certificate request submitted to School Administration Office!', 'success');
    } catch (Exception $e) {
        set_flash_message('Failed to submit request: ' . $e->getMessage(), 'error');
    }
    header('Location: certificates.php');
    exit;
}

// Fetch certificates from DB
$certificates = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM school_certificates
        WHERE school_id = ? AND student_id = ?
        ORDER BY id DESC
    ");
    $stmt->execute([$school_id, $student_id]);
    $certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $certificates = [];
}

// Fallback seed if DB is empty
if (empty($certificates)) {
    $certificates = [
        [
            'id' => 1,
            'certificate_type' => 'Certificate of Academic Excellence',
            'badge' => 'Honor Roll',
            'badge_color' => 'bg-amber-100 text-amber-800',
            'icon' => 'award',
            'icon_color' => 'bg-amber-50 text-amber-600',
            'description' => 'Awarded for achieving 1st Rank (GPA: 3.92, Distinction) in Class 10 Terminal Examination.',
            'issued_date' => '2083-05-15',
            'status' => 'Issued'
        ],
        [
            'id' => 2,
            'certificate_type' => 'Bonafide Student Certificate',
            'badge' => 'Official Document',
            'badge_color' => 'bg-blue-100 text-blue-800',
            'icon' => 'file-check-2',
            'icon_color' => 'bg-blue-50 text-blue-600',
            'description' => 'Institutional verification for Machine Readable Passport (MRP) & National ID card application.',
            'issued_date' => '2083-04-10',
            'status' => 'Issued'
        ],
        [
            'id' => 3,
            'certificate_type' => 'Inter-School Robotics Conclave',
            'badge' => 'ECA Conclave',
            'badge_color' => 'bg-purple-100 text-purple-800',
            'icon' => 'trophy',
            'icon_color' => 'bg-purple-50 text-purple-600',
            'description' => '1st Runner-up citation for autonomous micro-controller robot design in Kathmandu Valley Finals.',
            'issued_date' => '2082-11-20',
            'status' => 'Issued'
        ],
    ];
}

$csrf_token = generate_csrf_token();
$page_title = "My Certificates";
$current_page = "certificates";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="space-y-6">
  <!-- Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-slate-900" data-i18n="student_certificates">My Certificates</h1>
      <p class="text-sm text-slate-500 mt-1">Official credentials, bonafide letters, honors, and character certificates issued by KVSS.</p>
    </div>
    <div class="flex items-center gap-3">
      <button onclick="openRequestCertModal()" class="inline-flex items-center gap-2 px-4 py-2 bg-[#E8752F] hover:bg-[#d66521] text-white rounded-xl text-sm font-semibold transition-all shadow-sm">
        <i data-lucide="plus-circle" class="w-4 h-4"></i>
        <span>Request Certificate</span>
      </button>
    </div>
  </div>

  <!-- Certificates Grid -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php foreach ($certificates as $c): 
      $title = htmlspecialchars($c['certificate_type'] ?? $c['cert_type'] ?? 'Official Certificate');
      $desc = htmlspecialchars($c['description'] ?? $c['remarks'] ?? $c['purpose'] ?? 'Official verified institutional certification.');
      $date = !empty($c['issue_date']) ? htmlspecialchars($c['issue_date']) : (!empty($c['created_at']) ? date('d M Y', strtotime($c['created_at'])) : '2083 B.S.');
      $rawStatus = $c['status'] ?? 'Verified';
      $badge = htmlspecialchars($c['badge'] ?? $rawStatus);
      $badge_cls = ($rawStatus === 'Issued' || $rawStatus === 'Approved') 
          ? 'bg-emerald-100 text-emerald-800' 
          : (($rawStatus === 'Pending') ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-800');
      $icon = $c['icon'] ?? (($rawStatus === 'Issued') ? 'award' : 'file-text');
      $icon_cls = $c['icon_color'] ?? (($rawStatus === 'Issued') ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600');
    ?>
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 hover:border-[#E8752F]/40 transition-all flex flex-col justify-between space-y-4">
        <div class="space-y-3">
          <div class="w-12 h-12 rounded-2xl <?= $icon_cls ?> flex items-center justify-center font-bold">
            <i data-lucide="<?= $icon ?>" class="w-6 h-6"></i>
          </div>
          <div>
            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase <?= $badge_cls ?>"><?= $badge ?></span>
            <h3 class="font-bold text-slate-900 text-base mt-1.5"><?= $title ?></h3>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed"><?= $desc ?></p>
          </div>
        </div>
        <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
          <span class="text-slate-400">Issued: <?= $date ?></span>
          <button onclick="previewCertificate('<?= addslashes($title) ?>', '<?= addslashes($desc) ?>')" class="font-bold text-[#E8752F] hover:underline flex items-center gap-1">
            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
            <span>View & Print</span>
          </button>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Request Certificate Modal -->
<div id="requestCertModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
      <h3 class="font-bold text-slate-900">Request Official Certificate</h3>
      <button onclick="closeRequestCertModal()" class="text-slate-400 hover:text-slate-600">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" action="certificates.php" class="p-5 space-y-4">
      <input type="hidden" name="action" value="request_certificate">
      <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

      <div>
        <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Certificate Type</label>
        <select name="cert_type" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#E8752F]/20">
          <option>Bonafide Student Certificate</option>
          <option>Character Certificate (Provisional)</option>
          <option>Fee Clearance Certificate</option>
          <option>Academic Recommendation Letter</option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Purpose / Recipient Agency</label>
        <input type="text" name="purpose" required placeholder="e.g., District Administration Office, Passport Dept" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-[#E8752F]/20">
      </div>

      <div>
        <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Additional Notes</label>
        <textarea name="notes" rows="2" placeholder="Urgency or specific format required..." class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-[#E8752F]/20"></textarea>
      </div>

      <div class="pt-2 flex items-center justify-end gap-3">
        <button type="button" onclick="closeRequestCertModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl">Cancel</button>
        <button type="submit" class="px-5 py-2 bg-[#E8752F] hover:bg-[#d66521] text-white text-xs font-semibold rounded-xl shadow-sm">Submit Request</button>
      </div>
    </form>
  </div>
</div>

<!-- Ornate Printable Certificate Modal -->
<div id="certPreviewModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-2xl overflow-hidden max-h-[90vh] flex flex-col">
    <div class="p-4 border-b border-slate-100 flex items-center justify-between no-print">
      <h3 class="font-bold text-slate-900 text-sm">Official Certificate Preview</h3>
      <div class="flex items-center gap-2">
        <button onclick="window.print()" class="px-3 py-1.5 bg-[#E8752F] text-white text-xs font-bold rounded-lg flex items-center gap-1.5 shadow-sm">
          <i data-lucide="printer" class="w-3.5 h-3.5"></i> Print Certificate
        </button>
        <button onclick="closeCertPreviewModal()" class="text-slate-400 hover:text-slate-600 p-1">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>
    </div>

    <div class="p-8 overflow-y-auto space-y-6 text-slate-800 font-serif" id="cert-printable-area">
      <div class="border-8 border-double border-amber-600/40 p-8 rounded-2xl text-center space-y-5 bg-gradient-to-b from-amber-50/30 via-white to-amber-50/20 relative">
        <div class="text-xs uppercase tracking-widest text-amber-700 font-bold font-sans">Kathmandu Valley Secondary School</div>
        <div class="text-2xl font-bold text-slate-900" id="modal-cert-title">Certificate of Academic Excellence</div>
        <p class="text-xs text-slate-500 font-sans">Ward No. 4, Maharajgunj, Kathmandu, Nepal • NEB Code: 27014</p>
        
        <div class="py-4 text-sm leading-loose text-slate-700 font-sans max-w-lg mx-auto" id="modal-cert-body">
          This is to certify that Master <strong class="text-slate-900 underline"><?= htmlspecialchars($student['full_name']) ?></strong>, son of Mr. <?= htmlspecialchars($student['father_name'] ?? 'Rajesh Shrestha') ?> and Mrs. <?= htmlspecialchars($student['mother_name'] ?? 'Anjali Shrestha') ?>, a bonafide student of <strong class="text-slate-900"><?= htmlspecialchars($student['class_name'] ?? 'Class 10') ?>-<?= htmlspecialchars($student['section_name'] ?? 'A') ?></strong> (Roll No: <?= htmlspecialchars($student['roll_no'] ?? '01') ?>, Reg ID: <?= htmlspecialchars($student['student_code'] ?? 'KVSS-2083-1001') ?>), has maintained distinction standards and moral discipline.
        </div>

        <div class="pt-8 flex items-end justify-between text-xs font-sans">
          <div class="text-center">
            <div class="border-t border-slate-400 w-32 pt-1 font-bold text-slate-700">Mrs. Sunita Shrestha</div>
            <div class="text-[10px] text-slate-400">Class Teacher</div>
          </div>

          <div class="w-16 h-16 rounded-full border-2 border-amber-600 text-amber-700 flex flex-col items-center justify-center font-bold text-[8px] uppercase">
            <span>KVSS</span>
            <span>SEAL</span>
          </div>

          <div class="text-center">
            <div class="border-t border-slate-400 w-32 pt-1 font-bold text-slate-700">Prof. Dr. Ram Thapa</div>
            <div class="text-[10px] text-slate-400">Principal & Head of School</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function openRequestCertModal() {
  document.getElementById('requestCertModal').classList.remove('hidden');
}

function closeRequestCertModal() {
  document.getElementById('requestCertModal').classList.add('hidden');
}

function previewCertificate(title, desc) {
  document.getElementById('modal-cert-title').textContent = title;
  document.getElementById('certPreviewModal').classList.remove('hidden');
}

function closeCertPreviewModal() {
  document.getElementById('certPreviewModal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
