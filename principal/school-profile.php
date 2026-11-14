<?php
// principal/school-profile.php - Principal School Profile & Institutional Branding
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'school-profile';
$pageTitle = 'Institutional Profile';
$breadcrumb = 'Administration';

// POST: Update School Profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('school-profile.php');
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
            principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Updated institutional profile details for $name", 'Administration');
            principal_flash('success', 'School accreditation profile updated successfully.');
        } catch (\Exception $e) {
            principal_flash('error', 'Error updating profile: ' . $e->getMessage());
        }
    }
    principal_redirect('school-profile.php');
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
    'founded_year' => '2054 BS (1997 AD)',
    'academic_session' => '2083-84 BS (2026-27 AD)',
    'student_count' => 1482,
    'teacher_count' => 78,
];

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-4xl mx-auto w-full space-y-6">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Institutional Profile & Accreditation</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Statutory NEB Affiliation & Institutional Details</p>
        </div>
      </div>

      <!-- Profile Form Card -->
      <form method="POST" action="school-profile.php" class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-2xs space-y-6 text-xs">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="update_profile">

        <div class="flex items-center gap-4 pb-6 border-b border-slate-100">
          <div class="w-16 h-16 rounded-2xl bg-[#E8752F] text-white font-black text-2xl flex items-center justify-center shrink-0 shadow-md">
            KV
          </div>
          <div>
            <h3 class="text-base font-bold text-slate-900"><?php echo htmlspecialchars($school['name']); ?></h3>
            <span class="text-slate-400 font-mono">NEB Code: <?php echo htmlspecialchars($school['school_code']); ?> • Estd: <?php echo htmlspecialchars($school['founded_year'] ?? '2054 BS'); ?></span>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block font-semibold text-slate-700 mb-1">Official School Name (English) *</label>
            <input type="text" name="name" required value="<?php echo htmlspecialchars($school['name']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">विद्यालयको नाम (नेपालीमा)</label>
            <input type="text" name="nepali_name" value="<?php echo htmlspecialchars($school['nepali_name'] ?? ''); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block font-semibold text-slate-700 mb-1">Principal / Head of Institution *</label>
            <input type="text" name="principal_name" required value="<?php echo htmlspecialchars($school['principal_name'] ?? ''); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">National Board Affiliation</label>
            <input type="text" name="affiliation" value="<?php echo htmlspecialchars($school['affiliation'] ?? ''); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>
        </div>

        <div>
          <label class="block font-semibold text-slate-700 mb-1">Full Campus Address (Nepal)</label>
          <input type="text" name="address" value="<?php echo htmlspecialchars($school['address']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block font-semibold text-slate-700 mb-1">Official Telephone / Helpdesk</label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($school['phone']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-[#E8752F]">
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Administrative Email</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($school['email']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
          <button type="submit" class="px-6 py-2.5 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl shadow-sm transition-all flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4"></i>
            <span>Save Profile Changes</span>
          </button>
        </div>
      </form>

    </div>

<?php require_once 'includes/footer.php'; ?>
