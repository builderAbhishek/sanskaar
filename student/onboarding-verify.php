<?php
// student/onboarding-verify.php - Student First-Time Profile Verification & Onboarding Completion
define('SANSKAAR_ONBOARDING_VERIFY_PAGE', true);
require_once __DIR__ . '/../config/auth_service.php';
require_once __DIR__ . '/includes/db.php';

$student = student_auth_check();

$schoolId = (int)$student['school_id'];
$studentId = (int)$student['id'];

// If already completed onboarding, redirect to dashboard
if (empty($_SESSION['must_change_password'])) {
    header("Location: index.php");
    exit;
}

$activeNav = 'settings';
$pageTitle = 'Student Enrollment Verification';
$breadcrumb = 'Onboarding';
$error = '';

// Handle Verification Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Security validation failed (Invalid CSRF). Please refresh and try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $ack = !empty($_POST['acknowledge_student']);

        if (!$ack) {
            $error = 'Please acknowledge and verify your student particulars and guardian contact information before proceeding.';
        } else {
            try {
                // Update optional student email if provided
                if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $upStmt = $pdo->prepare("UPDATE students SET email = ?, updated_at = NOW() WHERE id = ? AND school_id = ?");
                    $upStmt->execute([$email, $studentId, $schoolId]);
                }

                // Complete onboarding
                sanskaar_v2_complete_onboarding($pdo, 'Student', $studentId, $schoolId);

                // Audit log
                student_log($pdo, $schoolId, $studentId, "Student '{$student['name']}' completed first-time profile verification & onboarding", 'Onboarding');

                student_flash('success', "Welcome to Sanskaar ERP! Your student account setup is complete. You now have full access to your academic portal.");
                header("Location: index.php");
                exit;
            } catch (\PDOException $e) {
                $error = 'Database error completing profile verification: ' . $e->getMessage();
            }
        }
    }
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-4xl mx-auto w-full space-y-6">

      <!-- Header -->
      <div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Student Enrollment Verification</h1>
        <p class="text-xs text-slate-500 mt-1">Step 3 of 4: Verify your student particulars and confirm guardian contact information.</p>
      </div>

      <!-- 4-Step Onboarding Progress Indicator -->
      <div class="p-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between max-w-lg mx-auto text-xs font-semibold">
          <div class="flex items-center gap-1.5 text-emerald-600">
            <div class="w-6 h-6 rounded-full bg-emerald-100 flex items-center justify-center font-bold text-emerald-700">✓</div>
            <span class="hidden sm:inline">Account Activated</span>
          </div>
          <div class="h-0.5 w-6 sm:w-12 bg-emerald-200"></div>
          <div class="flex items-center gap-1.5 text-emerald-600">
            <div class="w-6 h-6 rounded-full bg-emerald-100 flex items-center justify-center font-bold text-emerald-700">✓</div>
            <span>Password Setup</span>
          </div>
          <div class="h-0.5 w-6 sm:w-12 bg-indigo-200"></div>
          <div class="flex items-center gap-1.5 text-indigo-600 font-bold">
            <div class="w-6 h-6 rounded-full bg-indigo-600 text-white flex items-center justify-center font-bold">3</div>
            <span>Profile Verification</span>
          </div>
          <div class="h-0.5 w-6 sm:w-12 bg-slate-200"></div>
          <div class="flex items-center gap-1.5 text-slate-400">
            <div class="w-6 h-6 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center font-bold">4</div>
            <span class="hidden sm:inline">Complete</span>
          </div>
        </div>
      </div>

      <?php if (!empty($error)): ?>
      <div class="p-4 rounded-2xl border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium flex items-center gap-2">
        <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
        <span><?php echo htmlspecialchars($error); ?></span>
      </div>
      <?php endif; ?>

      <!-- Verification Form -->
      <form method="POST" action="onboarding-verify.php" class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-6">
        <?php echo csrf_field(); ?>

        <!-- Section 1: Academic Identity -->
        <div class="border-b border-slate-100 pb-4">
          <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
            <i data-lucide="graduation-cap" class="w-4 h-4 text-indigo-600"></i>
            <span>Student Academic Particulars (Verified Institutional Record)</span>
          </h2>
          <p class="text-xs text-slate-500 mt-0.5">These academic particulars are verified by the admissions registry.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100">
            <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Student Name</span>
            <span class="text-xs font-bold text-slate-900 mt-1 block">
              <?php echo htmlspecialchars($student['name'] ?? ''); ?>
            </span>
          </div>

          <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100">
            <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Student Code</span>
            <span class="text-xs font-bold text-indigo-700 mt-1 block font-mono">
              <?php echo htmlspecialchars($student['student_code'] ?? ''); ?>
            </span>
          </div>

          <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100">
            <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Admission Number</span>
            <span class="text-xs font-bold text-slate-700 mt-1 block font-mono">
              <?php echo htmlspecialchars($student['admission_no'] ?? ''); ?>
            </span>
          </div>

          <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100">
            <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Class & Section</span>
            <span class="text-xs font-bold text-slate-900 mt-1 block">
              <?php echo htmlspecialchars(($student['class_name'] ?? 'Class') . ' (' . ($student['section_name'] ?? 'A') . ')'); ?>
            </span>
          </div>

          <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100">
            <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Class Roll Number</span>
            <span class="text-xs font-bold text-indigo-700 mt-1 block font-mono">
              <?php echo htmlspecialchars($student['roll_no'] ?? ''); ?>
            </span>
          </div>

          <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100">
            <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Date of Birth / Blood Group</span>
            <span class="text-xs font-bold text-slate-700 mt-1 block">
              <?php echo htmlspecialchars(($student['dob_bs'] ?? '') . ' • ' . ($student['blood_group'] ?? '')); ?>
            </span>
          </div>
        </div>

        <!-- Section 2: Guardian Contact Particulars -->
        <div class="border-t border-slate-100 pt-5">
          <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 flex items-center gap-2">
            <i data-lucide="users" class="w-4 h-4 text-indigo-600"></i>
            <span>Registered Guardian Particulars</span>
          </h2>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100">
              <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Father / Guardian Name</span>
              <span class="text-xs font-bold text-slate-900 mt-1 block">
                <?php echo htmlspecialchars($student['father_name'] ?? ($student['guardian_name'] ?? 'Parent / Guardian')); ?>
              </span>
            </div>

            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100">
              <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Emergency Parent Contact Phone</span>
              <span class="text-xs font-bold text-indigo-700 mt-1 block font-mono">
                <?php echo htmlspecialchars($student['parent_phone'] ?? ''); ?>
              </span>
            </div>
          </div>
        </div>

        <!-- Section 3: Optional Student Email -->
        <div class="border-t border-slate-100 pt-5">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
            Personal / Notification Email <span class="text-slate-400 font-normal">(Optional)</span>
          </label>
          <input type="email" name="email" value="<?php echo htmlspecialchars($student['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                 placeholder="student@example.com"
                 class="w-full max-w-md px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
          <p class="text-[11px] text-slate-400 mt-1">Used for circulars, exam schedules, and library notices.</p>
        </div>

        <!-- Section 4: Acknowledgment Checkbox -->
        <div class="p-4 rounded-2xl bg-indigo-50/50 border border-indigo-100 space-y-3">
          <div class="flex items-start gap-3">
            <input type="checkbox" id="acknowledge_student" name="acknowledge_student" value="1" required
                   class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
            <label for="acknowledge_student" class="text-xs text-slate-700 leading-relaxed font-medium">
              I verify that my student academic particulars and guardian contact information are accurate, and I confirm my enrollment in <strong><?php echo htmlspecialchars($student['school_name'] ?? 'Sanskaar ERP'); ?></strong>.
            </label>
          </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
          <a href="logout.php" class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition">
            Sign Out
          </a>
          <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700 transition shadow-sm flex items-center gap-2">
            <span>Confirm & Complete Onboarding</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </button>
        </div>
      </form>
    </div>
  </main>
</div>
<?php require_once 'includes/footer.php'; ?>
