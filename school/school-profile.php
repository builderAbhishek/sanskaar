<?php
// school/school-profile.php - School 360 Profile, Institutional Branding & Principal Provisioning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/db.php';
school_auth_check();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$schoolId = (int)(
    $_SESSION['school_id']
    ?? (function_exists('get_school_id') ? get_school_id() : 0)
);
$actorId = (int)($_SESSION['staff_id'] ?? ($_SESSION['manager_id'] ?? 0));

$activeNav = 'school-profile';
$pageTitle = 'School Profile & Accreditation';
$breadcrumb = 'Administration & System';

// Detect columns on `schools` table for safe updates
$schoolCols = [];
try {
    $colStmt = $pdo->query("SHOW COLUMNS FROM schools");
    foreach ($colStmt->fetchAll(PDO::FETCH_ASSOC) as $cRow) {
        if (!empty($cRow['Field'])) {
            $schoolCols[$cRow['Field']] = true;
        }
    }
} catch (\PDOException $e) {}

// Helper to auto-generate principal employee_code like: NP01/PRN/01
if (!function_exists('generatePrincipalEmployeeCode')) {
    function generatePrincipalEmployeeCode(PDO $pdo, int $schoolId, string $schoolCode): string {
        $cleanCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $schoolCode));
        if ($cleanCode === '') {
            $cleanCode = 'SCH' . $schoolId;
        }
        $prefix = $cleanCode . '/PRN/';
        $maxSeq = 0;

        try {
            $stmt = $pdo->prepare("SELECT employee_code FROM principals WHERE school_id = ? AND employee_code LIKE ?");
            $stmt->execute([$schoolId, $prefix . '%']);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $code) {
                if (preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', (string)$code, $m)) {
                    $maxSeq = max($maxSeq, (int)$m[1]);
                }
            }
        } catch (\Throwable $t) {}

        return $prefix . str_pad((string)($maxSeq + 1), 2, '0', STR_PAD_LEFT);
    }
}

// Fetch active school first for code generation & display
$school = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM schools WHERE id = ? LIMIT 1");
    $stmt->execute([$schoolId]);
    $school = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (\PDOException $e) {}

// Handle POST Actions
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    if (empty($postedCsrf) || !hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('school-profile.php');
    }

    // 1. Update School Profile
    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $nepaliName = trim($_POST['nepali_name'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $principalName = trim($_POST['principal_name'] ?? '');
        $affiliation = trim($_POST['affiliation'] ?? '');

        if ($name === '') {
            school_flash('error', 'School Name is required.');
            school_redirect('school-profile.php');
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            school_flash('error', 'Official email address format is invalid.');
            school_redirect('school-profile.php');
        }

        try {
            $updateMap = [
                'name' => $name,
                'address' => $address,
                'phone' => $phone,
                'email' => $email,
            ];

            if (!empty($schoolCols['nepali_name'])) {
                $updateMap['nepali_name'] = $nepaliName;
            }
            if (!empty($schoolCols['principal_name'])) {
                $updateMap['principal_name'] = $principalName;
            } elseif (!empty($schoolCols['contact_person']) && $principalName !== '') {
                $updateMap['contact_person'] = $principalName;
            }
            if (!empty($schoolCols['affiliation'])) {
                $updateMap['affiliation'] = $affiliation;
            } elseif (!empty($schoolCols['education_board']) && $affiliation !== '') {
                $updateMap['education_board'] = $affiliation;
            }

            $setSql = [];
            $execVals = [];
            foreach ($updateMap as $col => $val) {
                $setSql[] = "`{$col}` = ?";
                $execVals[] = $val;
            }
            if (!empty($schoolCols['updated_at'])) {
                $setSql[] = "`updated_at` = NOW()";
            }
            $execVals[] = $schoolId;

            $stmt = $pdo->prepare("UPDATE schools SET " . implode(', ', $setSql) . " WHERE id = ?");
            $stmt->execute($execVals);

            $_SESSION['school_name'] = $name;

            if (function_exists('school_log')) {
                school_log($pdo, $schoolId, $actorId, "Updated school profile details for {$name}", 'System');
            }
            school_flash('success', 'School 360 profile updated successfully.');
        } catch (\Throwable $e) {
            school_flash('error', 'Error updating profile: ' . $e->getMessage());
        }
        school_redirect('school-profile.php');
    }

    // 2. Add Principal into `principals` table
    elseif ($action === 'add_principal') {
        $pName = trim($_POST['principal_full_name'] ?? '');
        $pEmail = trim($_POST['principal_email'] ?? '');
        $pLoginId = trim($_POST['principal_login_id'] ?? '');
        $pEmpCode = strtoupper(trim($_POST['principal_employee_code'] ?? ''));
        $pPhone = trim($_POST['principal_phone'] ?? '');
        $pDesignation = trim($_POST['principal_designation'] ?? 'Principal');
        $pJoiningDate = trim($_POST['principal_joining_date'] ?? date('Y-m-d'));
        $pRawPass = (string)($_POST['principal_password'] ?? '');

        if ($pLoginId === '') {
            $pLoginId = $pEmail;
        }

        if ($pName === '' || $pLoginId === '') {
            school_flash('error', 'Principal Name and Login ID / Email are required.');
            school_redirect('school-profile.php');
        }

        if ($pEmail !== '' && !filter_var($pEmail, FILTER_VALIDATE_EMAIL)) {
            school_flash('error', 'Principal email format is invalid.');
            school_redirect('school-profile.php');
        }

        if ($pEmpCode === '') {
            $pEmpCode = generatePrincipalEmployeeCode($pdo, $schoolId, (string)($school['school_code'] ?? ''));
        }

        $generatedTempPassword = false;
        if (trim($pRawPass) === '') {
            $pRawPass = 'Prn!' . bin2hex(random_bytes(3)) . '#' . rand(100, 999);
            $generatedTempPassword = true;
        } elseif (strlen($pRawPass) < 8) {
            school_flash('error', 'Principal password must be at least 8 characters long.');
            school_redirect('school-profile.php');
        }

        $passwordHash = password_hash($pRawPass, PASSWORD_DEFAULT);
        $validJoinDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $pJoiningDate) ? $pJoiningDate : date('Y-m-d');

        try {
            $insStmt = $pdo->prepare("
                INSERT INTO principals (
                    school_id, employee_code, name, login_id, email, password_hash,
                    must_change_password, phone, designation, status, joining_date,
                    created_at, updated_at
                ) VALUES (
                    ?, ?, ?, ?, ?, ?,
                    1, ?, ?, 'ACTIVE', ?,
                    NOW(), NOW()
                )
            ");
            $insStmt->execute([
                $schoolId,
                $pEmpCode,
                $pName,
                $pLoginId,
                $pEmail !== '' ? $pEmail : null,
                $passwordHash,
                $pPhone !== '' ? $pPhone : null,
                $pDesignation !== '' ? $pDesignation : 'Principal',
                $validJoinDate
            ]);

            if (!empty($schoolCols['principal_name'])) {
                $upSch = $pdo->prepare("UPDATE schools SET principal_name = ? WHERE id = ?");
                $upSch->execute([$pName, $schoolId]);
            }

            if (function_exists('school_log')) {
                school_log($pdo, $schoolId, $actorId, "Added Principal: {$pName} ({$pEmpCode})", 'System');
            }

            $_SESSION['new_principal_credentials'] = [
                'name' => $pName,
                'employee_code' => $pEmpCode,
                'login_id' => $pLoginId,
                'email' => $pEmail,
                'password' => $pRawPass,
                'was_auto_generated' => $generatedTempPassword
            ];

            school_flash('success', "Principal '{$pName}' ({$pEmpCode}) added successfully.");
        } catch (\PDOException $e) {
            if ($e->getCode() == 23000 || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062)) {
                school_flash('error', "Principal with this Employee Code ({$pEmpCode}), Login ID ({$pLoginId}), or Email already exists for this school.");
            } else {
                school_flash('error', 'Failed to add principal: ' . $e->getMessage());
            }
        }
        school_redirect('school-profile.php');
    }
}

// Re-fetch school after potential update
try {
    $stmt = $pdo->prepare("SELECT * FROM schools WHERE id = ? LIMIT 1");
    $stmt->execute([$schoolId]);
    $school = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (\PDOException $e) {}

// Fetch existing principals for this school
$principals = [];
try {
    $pStmt = $pdo->prepare("
        SELECT id, employee_code, name, login_id, email, phone, designation, status, joining_date, last_login_at
        FROM principals
        WHERE school_id = ?
        ORDER BY id DESC
    ");
    $pStmt->execute([$schoolId]);
    $principals = $pStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\PDOException $e) {}

$nextPrincipalCode = generatePrincipalEmployeeCode($pdo, $schoolId, (string)($school['school_code'] ?? ''));

$displaySchoolName = $school['name'] ?? ($_SESSION['school_name'] ?? 'School Portal');
$displayNepaliName = $school['nepali_name'] ?? '';
$displaySchoolCode = $school['school_code'] ?? ($_SESSION['school_code'] ?? '-');
$displayAddress = $school['address'] ?? '';
$displayPhone = $school['phone'] ?? '';
$displayEmail = $school['email'] ?? '';
$displayPrincipal = $school['principal_name'] ?? ($school['contact_person'] ?? '');
$displayAffiliation = $school['affiliation'] ?? ($school['education_board'] ?? '');

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full space-y-6">

      <!-- One-Time New Principal Credential Handover -->
      <?php if (!empty($_SESSION['new_principal_credentials'])):
          $prnCred = $_SESSION['new_principal_credentials'];
          unset($_SESSION['new_principal_credentials']);
      ?>
      <div class="p-4 rounded-2xl border-2 border-indigo-300 bg-indigo-50 text-slate-800 space-y-2 shadow-sm">
        <div class="flex items-center justify-between border-b border-indigo-200 pb-2">
          <div class="flex items-center gap-2 text-xs font-bold text-indigo-950 uppercase tracking-wider">
            <i data-lucide="award" class="w-4 h-4 text-indigo-600"></i>
            <span>Principal Account Created — Credential Handover</span>
          </div>
          <button type="button" onclick="this.closest('.p-4').remove()" class="text-xs text-slate-500 hover:text-slate-700">Dismiss</button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs pt-1">
          <div class="bg-white p-3 rounded-xl border border-indigo-200">
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Principal</span>
            <strong class="text-slate-900"><?php echo htmlspecialchars($prnCred['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></strong>
            <span class="block text-[11px] font-mono text-indigo-700">Code: <?php echo htmlspecialchars($prnCred['employee_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
          <div class="bg-white p-3 rounded-xl border border-indigo-200">
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Login ID</span>
            <strong class="font-mono text-slate-900"><?php echo htmlspecialchars($prnCred['login_id'] ?? '', ENT_QUOTES, 'UTF-8'); ?></strong>
          </div>
          <div class="bg-white p-3 rounded-xl border border-indigo-200">
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Password</span>
            <strong class="font-mono text-indigo-700 select-all"><?php echo htmlspecialchars($prnCred['password'] ?? '', ENT_QUOTES, 'UTF-8'); ?></strong>
            <span class="block text-[10px] text-amber-600 font-semibold">First-login change required</span>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900" data-i18n="school_profile">School 360 Profile</h1>
          <p class="text-sm text-slate-500 mt-1">Official institutional credentials, affiliation, letterhead branding, and principal management.</p>
        </div>
        <div class="flex items-center gap-3">
          <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-semibold transition-all">
            <i data-lucide="printer" class="w-4 h-4"></i>
            <span>Preview Letterhead</span>
          </button>
        </div>
      </div>

      <!-- Institutional Identity Banner -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 relative overflow-hidden">
        <div class="flex flex-col md:flex-row items-start md:items-center gap-6">
          <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-orange-500 to-amber-600 text-white flex items-center justify-center font-black text-3xl shadow-md border-4 border-white shrink-0">
            <?php echo strtoupper(substr($displaySchoolName !== '' ? $displaySchoolName : 'SC', 0, 2)); ?>
          </div>

          <div class="flex-1 space-y-1">
            <div class="flex flex-wrap items-center gap-3">
              <h2 class="text-2xl font-bold text-slate-900"><?php echo htmlspecialchars($displaySchoolName, ENT_QUOTES, 'UTF-8'); ?></h2>
              <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Code: <?php echo htmlspecialchars($displaySchoolCode, ENT_QUOTES, 'UTF-8'); ?>
              </span>
            </div>
            <?php if ($displayNepaliName !== ''): ?>
            <p class="text-xs font-semibold text-slate-600"><?php echo htmlspecialchars($displayNepaliName, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
            <?php if ($displayAddress !== ''): ?>
            <p class="text-xs text-slate-500"><?php echo htmlspecialchars($displayAddress, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
            <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-slate-600 pt-1">
              <?php if ($displayPhone !== ''): ?>
              <span class="flex items-center gap-1.5"><i data-lucide="phone" class="w-3.5 h-3.5 text-slate-400"></i> <?php echo htmlspecialchars($displayPhone, ENT_QUOTES, 'UTF-8'); ?></span>
              <?php endif; ?>
              <?php if ($displayEmail !== ''): ?>
              <span class="flex items-center gap-1.5"><i data-lucide="mail" class="w-3.5 h-3.5 text-slate-400"></i> <?php echo htmlspecialchars($displayEmail, ENT_QUOTES, 'UTF-8'); ?></span>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Main Profile Form -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
        <form method="POST" class="space-y-6">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
          <input type="hidden" name="action" value="update_profile">

          <h3 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2">
            <i data-lucide="building" class="w-4 h-4 text-[#E8752F]"></i>
            <span>Institutional Credentials & Contacts</span>
          </h3>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">School Name (English) *</label>
              <input type="text" name="name" required value="<?php echo htmlspecialchars($displaySchoolName, ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">विद्यालयको नाम (नेपाली)</label>
              <input type="text" name="nepali_name" value="<?php echo htmlspecialchars($displayNepaliName, ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Campus Physical Address</label>
              <input type="text" name="address" value="<?php echo htmlspecialchars($displayAddress, ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Official Telephone Line</label>
              <input type="text" name="phone" value="<?php echo htmlspecialchars($displayPhone, ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Official Email Address</label>
              <input type="email" name="email" value="<?php echo htmlspecialchars($displayEmail, ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Head of Institution / Principal</label>
              <input type="text" name="principal_name" value="<?php echo htmlspecialchars($displayPrincipal, ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-[#E8752F]">
            </div>
            <div class="md:col-span-2">
              <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Affiliation & Accreditation Line</label>
              <input type="text" name="affiliation" value="<?php echo htmlspecialchars($displayAffiliation, ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-[#E8752F]">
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

      <!-- Add Principal Section (`principals` table) -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-6">
        <div class="border-b border-slate-100 pb-3 flex items-center justify-between flex-wrap gap-2">
          <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
            <i data-lucide="user-plus" class="w-4 h-4 text-indigo-600"></i>
            <span>Add Principal Account</span>
          </h3>
          <span class="text-[11px] font-mono text-slate-500">Suggested Code: <?php echo htmlspecialchars($nextPrincipalCode, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>

        <form method="POST" class="space-y-4 text-xs">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
          <input type="hidden" name="action" value="add_principal">

          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Principal Full Name *</label>
              <input type="text" name="principal_full_name" required placeholder="e.g. Dr. Ramesh Sharma" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-indigo-500">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Employee Code (Auto if blank)</label>
              <input type="text" name="principal_employee_code" placeholder="<?php echo htmlspecialchars($nextPrincipalCode, ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono uppercase focus:outline-none focus:border-indigo-500">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Designation</label>
              <input type="text" name="principal_designation" value="Principal" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-indigo-500">
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Email Address</label>
              <input type="email" name="principal_email" placeholder="principal@school.edu.np" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-indigo-500">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Login ID (Defaults to Email)</label>
              <input type="text" name="principal_login_id" placeholder="principal@school.edu.np" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-indigo-500">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Phone / Mobile</label>
              <input type="text" name="principal_phone" placeholder="+977 98XXXXXXXX" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-indigo-500">
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Joining Date</label>
              <input type="date" name="principal_joining_date" value="<?php echo date('Y-m-d'); ?>" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-indigo-500">
            </div>
            <div class="md:col-span-2">
              <label class="block font-semibold text-slate-700 mb-1">Initial Password (Leave blank to auto-generate)</label>
              <input type="password" name="principal_password" minlength="8" placeholder="Min 8 characters (optional — auto-generated if empty)" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-indigo-500">
            </div>
          </div>

          <div class="flex justify-end pt-2">
            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition-all shadow-sm">
              <i data-lucide="user-plus" class="w-4 h-4"></i>
              <span>Add Principal</span>
            </button>
          </div>
        </form>

        <!-- Principals List -->
        <div class="pt-4 border-t border-slate-100">
          <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Registered Principals (<?php echo count($principals); ?>)</h4>
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
              <thead>
                <tr class="bg-slate-50 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase">
                  <th class="py-2.5 px-3">Code</th>
                  <th class="py-2.5 px-3">Name & Designation</th>
                  <th class="py-2.5 px-3">Login ID / Email</th>
                  <th class="py-2.5 px-3">Phone</th>
                  <th class="py-2.5 px-3">Joining Date</th>
                  <th class="py-2.5 px-3">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php if (!empty($principals)): ?>
                  <?php foreach ($principals as $prn): ?>
                    <tr class="hover:bg-slate-50">
                      <td class="py-2.5 px-3 font-mono font-bold text-indigo-700"><?php echo htmlspecialchars($prn['employee_code'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                      <td class="py-2.5 px-3">
                        <div class="font-bold text-slate-900"><?php echo htmlspecialchars($prn['name'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="text-[11px] text-slate-400"><?php echo htmlspecialchars($prn['designation'] ?? 'Principal', ENT_QUOTES, 'UTF-8'); ?></div>
                      </td>
                      <td class="py-2.5 px-3 font-mono text-slate-700"><?php echo htmlspecialchars($prn['login_id'] ?? ($prn['email'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                      <td class="py-2.5 px-3 text-slate-600"><?php echo htmlspecialchars($prn['phone'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                      <td class="py-2.5 px-3 text-slate-600"><?php echo htmlspecialchars($prn['joining_date'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                      <td class="py-2.5 px-3">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo (($prn['status'] ?? '') === 'ACTIVE') ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600'; ?>">
                          <?php echo htmlspecialchars($prn['status'] ?? 'ACTIVE', ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="6" class="py-5 text-center text-slate-400">No principal account added yet for this school.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>