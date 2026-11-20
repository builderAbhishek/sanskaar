<?php
// school/onboarding-verify.php - School Manager First-Time Profile Verification & Onboarding Completion
define('SANSKAAR_ONBOARDING_VERIFY_PAGE', true);
require_once __DIR__ . '/../config/auth_service.php';
require_once __DIR__ . '/includes/db.php';

school_auth_check();

$schoolId = get_school_id();
$managerId = (int)($_SESSION['manager_id'] ?? ($_SESSION['staff_id'] ?? 0));

// If already completed onboarding, redirect to dashboard
if (empty($_SESSION['must_change_password'])) {
    school_redirect('index.php');
}

$activeNav = 'settings';
$pageTitle = 'Institutional Verification';
$breadcrumb = 'Onboarding';
$error = '';

// Fetch manager record
$stmt = $pdo->prepare("SELECT id, school_id, employee_code, name, email, phone, designation, status, password_changed_at FROM managers WHERE id = ? AND school_id = ? LIMIT 1");
$stmt->execute([$managerId, $schoolId]);
$manager = $stmt->fetch();

if (!$manager) {
    // Legacy fallback check
    $stmt = $pdo->prepare("SELECT id, school_id, staff_code as employee_code, name, email, phone, designation, status FROM staff_members WHERE id = ? AND school_id = ? LIMIT 1");
    $stmt->execute([$managerId, $schoolId]);
    $manager = $stmt->fetch();
}

// Fetch institutional school particulars
$schStmt = $pdo->prepare("SELECT id, school_code, name, province, city, address, phone, email, contact_person, status FROM schools WHERE id = ? LIMIT 1");
$schStmt->execute([$schoolId]);
$school = $schStmt->fetch() ?: [];

// Fetch school settings
$setStmt = $pdo->prepare("SELECT academic_calendar, currency, default_language, timezone FROM school_settings WHERE school_id = ? LIMIT 1");
$setStmt->execute([$schoolId]);
$settings = $setStmt->fetch() ?: [
    'academic_calendar' => 'Bikram Sambat (B.S.) / वि.सं.',
    'currency' => 'NPR (रू) - Nepalese Rupee',
    'default_language' => 'English (Nepal)',
    'timezone' => 'Asia/Kathmandu (NPT GMT+5:45)'
];

// Handle Verification Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    $storedToken = $_SESSION['csrf_token'] ?? '';
    $isCsrfValid = (!empty($submittedToken) && !empty($storedToken) && hash_equals($storedToken, $submittedToken))
        || (function_exists('sanskaar_verify_csrf') && sanskaar_verify_csrf());

    if (!$isCsrfValid) {
        $error = 'Security validation failed (Invalid CSRF). Please refresh and try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $ack = !empty($_POST['acknowledge_school']);

        if (empty($name)) {
            $error = 'Manager Full Name is required.';
        } elseif (!$ack) {
            $error = 'Please acknowledge and confirm your assigned institutional identity before proceeding.';
        } else {
            try {
                // Update personal contact info
                $upStmt = $pdo->prepare("UPDATE managers SET name = ?, phone = ?, updated_at = NOW() WHERE id = ? AND school_id = ?");
                $upStmt->execute([$name, $phone, $managerId, $schoolId]);

                try {
                    $upLegacy = $pdo->prepare("UPDATE staff_members SET name = ?, phone = ? WHERE id = ? AND school_id = ?");
                    $upLegacy->execute([$name, $phone, $managerId, $schoolId]);
                } catch (\Throwable $t) {}

                $_SESSION['staff_name'] = $name;

                // Complete onboarding
                sanskaar_v2_complete_onboarding($pdo, 'School_Manager', $managerId, $schoolId);

                // Audit log
                school_log($pdo, $schoolId, $managerId, "School Manager '$name' completed first-time profile verification & onboarding", 'Onboarding');

                school_flash('success', "Welcome to Sanskaar ERP! School Manager onboarding is complete. Your institutional portal is now fully unlocked.");
                school_redirect('index.php');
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
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Institutional Verification & Account Onboarding</h1>
        <p class="text-xs text-slate-500 mt-1">Step 3 of 4: Review and verify your manager profile and assigned school identity.</p>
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
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

        <!-- Section 1: Manager Personal Particulars -->
        <div class="border-b border-slate-100 pb-4">
          <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
            <i data-lucide="user-check" class="w-4 h-4 text-indigo-600"></i>
            <span>School Manager Identity & Contact</span>
          </h2>
          <p class="text-xs text-slate-500 mt-0.5">Confirm your administrative contact particulars.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
              Manager Full Name <span class="text-rose-500">*</span>
            </label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($manager['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required
                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
              Personal Phone / Mobile
            </label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($manager['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                   placeholder="+977 98XXXXXXXX"
                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
              Official Email <span class="text-slate-400 font-normal">(Immutable)</span>
            </label>
            <input type="email" value="<?php echo htmlspecialchars($manager['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" disabled
                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-500 cursor-not-allowed">
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
              Employee / Staff Code <span class="text-slate-400 font-normal">(Immutable)</span>
            </label>
            <input type="text" value="<?php echo htmlspecialchars($manager['employee_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" disabled
                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-500 cursor-not-allowed">
          </div>
        </div>

        <!-- Section 2: Assigned School Identity -->
        <div class="border-t border-slate-100 pt-5">
          <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 flex items-center gap-2">
            <i data-lucide="building-2" class="w-4 h-4 text-indigo-600"></i>
            <span>Assigned Institution Identity (Read-Only)</span>
          </h2>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100">
              <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Institution Name</span>
              <span class="text-xs font-bold text-slate-900 mt-1 block">
                <?php echo htmlspecialchars($school['name'] ?? 'Assigned School'); ?>
              </span>
            </div>

            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100">
              <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">School Code (EMIS)</span>
              <span class="text-xs font-bold text-indigo-700 mt-1 block font-mono">
                <?php echo htmlspecialchars($school['school_code'] ?? ''); ?>
              </span>
            </div>

            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100">
              <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Campus Location</span>
              <span class="text-xs font-bold text-slate-700 mt-1 block truncate">
                <?php echo htmlspecialchars(($school['city'] ?? '') . ', ' . ($school['province'] ?? '')); ?>
              </span>
            </div>
          </div>
        </div>

        <!-- Section 3: School Configuration Overview -->
        <div class="border-t border-slate-100 pt-5">
          <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 flex items-center gap-2">
            <i data-lucide="settings" class="w-4 h-4 text-indigo-600"></i>
            <span>Institutional Settings Overview</span>
          </h2>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
            <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-100">
              <span class="block text-[10px] font-bold text-slate-400 uppercase">Calendar</span>
              <span class="font-semibold text-slate-800 mt-0.5 block truncate"><?php echo htmlspecialchars($settings['academic_calendar']); ?></span>
            </div>
            <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-100">
              <span class="block text-[10px] font-bold text-slate-400 uppercase">Currency</span>
              <span class="font-semibold text-slate-800 mt-0.5 block"><?php echo htmlspecialchars($settings['currency']); ?></span>
            </div>
            <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-100">
              <span class="block text-[10px] font-bold text-slate-400 uppercase">Language</span>
              <span class="font-semibold text-slate-800 mt-0.5 block"><?php echo htmlspecialchars($settings['default_language']); ?></span>
            </div>
            <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-100">
              <span class="block text-[10px] font-bold text-slate-400 uppercase">Timezone</span>
              <span class="font-semibold text-slate-800 mt-0.5 block truncate"><?php echo htmlspecialchars($settings['timezone']); ?></span>
            </div>
          </div>
        </div>

        <!-- Section 4: Acknowledgment Checkbox -->
        <div class="p-4 rounded-2xl bg-indigo-50/50 border border-indigo-100 space-y-3">
          <div class="flex items-start gap-3">
            <input type="checkbox" id="acknowledge_school" name="acknowledge_school" value="1" required
                   class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
            <label for="acknowledge_school" class="text-xs text-slate-700 leading-relaxed font-medium">
              I verify that my manager contact information is accurate and confirm my role and administrative assignment for <strong><?php echo htmlspecialchars($school['name'] ?? 'this institution'); ?></strong>.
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
