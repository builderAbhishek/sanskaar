<?php
// school/school-profile.php - School 360 Profile & Institutional Branding
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'school-profile';
$pageTitle = 'School Profile & Accreditation';
$breadcrumb = 'Administration & System';

// POST: Update School Profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('school-profile.php');
    }

    $name = trim($_POST['name'] ?? '');
    $nepaliName = trim($_POST['nepali_name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $principalName = trim($_POST['principal_name'] ?? '');
    $affiliation = trim($_POST['affiliation'] ?? '');

    if (!empty($name)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE schools 
                SET name = ?, nepali_name = ?, address = ?, phone = ?, email = ?, principal_name = ?, affiliation = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $nepaliName, $address, $phone, $email, $principalName, $affiliation, $schoolId]);
            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Updated school profile details for $name", 'System');
            school_flash('success', 'School 360 profile updated successfully.');
        } catch (\Exception $e) {
            school_flash('error', 'Error updating profile: ' . $e->getMessage());
        }
    }
    school_redirect('school-profile.php');
}

// Fetch school
$stmt = $pdo->prepare("SELECT * FROM schools WHERE id = ?");
$stmt->execute([$schoolId]);
$school = $stmt->fetch() ?: [
    'name' => 'Kathmandu Valley Secondary School',
    'nepali_name' => 'काठमाडौँ भ्याली माध्यमिक विद्यालय',
    'school_code' => 'KVSS-27014',
    'address' => 'Maharajgunj-3, Kathmandu',
    'phone' => '+977 1 4720911',
    'email' => 'info@kvss.edu.np',
    'principal_name' => 'Prof. Dr. Ram Bahadur Thapa, M.Sc., Ph.D.',
    'affiliation' => 'Affiliated with National Examinations Board (NEB), Nepal',
    'student_count' => 1482,
    'teacher_count' => 78
];

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-bold text-slate-900" data-i18n="school_profile">School 360 Profile</h1>
          <p class="text-sm text-slate-500 mt-1">Official institutional credentials, NEB affiliation, tax IDs, and official letterhead branding.</p>
        </div>
        <div class="flex items-center gap-3">
          <button onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-semibold transition-all">
            <i data-lucide="printer" class="w-4 h-4"></i>
            <span>Preview Letterhead</span>
          </button>
        </div>
      </div>

      <!-- Institutional Identity Banner -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 relative overflow-hidden mb-6">
        <div class="flex flex-col md:flex-row items-start md:items-center gap-6">
          <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-orange-500 to-amber-600 text-white flex items-center justify-center font-black text-3xl shadow-md border-4 border-white shrink-0">
            <?php echo strtoupper(substr($school['name'] ?? 'SC', 0, 2)); ?>
          </div>

          <div class="flex-1 space-y-1">
            <div class="flex flex-wrap items-center gap-3">
              <h2 class="text-2xl font-bold text-slate-900"><?php echo htmlspecialchars($school['name'] ?? ''); ?></h2>
              <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> NEB Affiliated (Code: <?php echo htmlspecialchars($school['school_code'] ?? ''); ?>)
              </span>
            </div>
            <?php if (!empty($school['nepali_name'])): ?>
            <p class="text-xs font-semibold text-slate-600"><?php echo htmlspecialchars($school['nepali_name']); ?></p>
            <?php endif; ?>
            <p class="text-xs text-slate-500"><?php echo htmlspecialchars($school['address'] ?? ''); ?></p>
            <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-slate-600 pt-1">
              <span class="flex items-center gap-1.5"><i data-lucide="phone" class="w-3.5 h-3.5 text-slate-400"></i> <?php echo htmlspecialchars($school['phone'] ?? ''); ?></span>
              <span class="flex items-center gap-1.5"><i data-lucide="mail" class="w-3.5 h-3.5 text-slate-400"></i> <?php echo htmlspecialchars($school['email'] ?? ''); ?></span>
            </div>
          </div>
        </div>
      </div>

      <!-- Main Profile Form -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
        <form method="POST" class="space-y-6">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <input type="hidden" name="action" value="update_profile">

          <h3 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2">
            <i data-lucide="building" class="w-4 h-4 text-[#E8752F]"></i>
            <span>Institutional Credentials & Contacts</span>
          </h3>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">School Name (English) *</label>
              <input type="text" name="name" required value="<?php echo htmlspecialchars($school['name'] ?? ''); ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">विद्यालयको नाम (नेपाली)</label>
              <input type="text" name="nepali_name" value="<?php echo htmlspecialchars($school['nepali_name'] ?? ''); ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Campus Physical Address</label>
              <input type="text" name="address" value="<?php echo htmlspecialchars($school['address'] ?? ''); ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Official Telephone Line</label>
              <input type="text" name="phone" value="<?php echo htmlspecialchars($school['phone'] ?? ''); ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Official Email Address</label>
              <input type="email" name="email" value="<?php echo htmlspecialchars($school['email'] ?? ''); ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Head of Institution / Principal</label>
              <input type="text" name="principal_name" value="<?php echo htmlspecialchars($school['principal_name'] ?? ''); ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-[#E8752F]">
            </div>
            <div class="md:col-span-2">
              <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Affiliation & Accreditation Line</label>
              <input type="text" name="affiliation" value="<?php echo htmlspecialchars($school['affiliation'] ?? ''); ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#E8752F] hover:bg-[#d66521] text-white rounded-xl text-xs font-bold transition-all shadow-sm">
              <i data-lucide="save" class="w-4 h-4"></i>
              <span>Save Institutional Changes</span>
            </button>
          </div>
        </form>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>