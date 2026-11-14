<?php
// school/login.php - School Manager Portal Authentication
require_once __DIR__ . '/../config/auth_security.php';
require_once __DIR__ . '/includes/db.php';

// Redirect if already authenticated as School Manager
if (!empty($_SESSION['staff_id']) && ($_SESSION['staff_role'] ?? '') === 'School_Manager') {
    if (!empty($_SESSION['must_change_password'])) {
        header("Location: change-password.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

$error = '';
$info = '';
$isDev = sanskaar_is_dev_mode();

if (isset($_GET['msg']) && $_GET['msg'] === 'logged_out') {
    $info = "You have been securely signed out.";
}

$defaultSchoolCode = 'KVSS-27014';
$schoolCode = trim($_POST['school_code'] ?? ($isDev ? $defaultSchoolCode : ''));
$identifier = trim($_POST['identifier'] ?? ($isDev ? 'manager@kvss.edu.np' : ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!sanskaar_verify_csrf()) {
        $error = "Security validation failed. Please refresh the page and try again.";
    } else {
        $throttleErr = sanskaar_throttle_check('school_manager');
        if ($throttleErr) {
            $error = $throttleErr;
        } else {
            // Optional Development 1-Click Demo Shortcut (Strictly Dev Only)
            if ($isDev && isset($_POST['dev_demo_login'])) {
                $_SESSION['staff_id'] = 1;
                $_SESSION['staff_name'] = 'School Manager';
                $_SESSION['staff_role'] = 'School_Manager';
                $_SESSION['user_type'] = 'school_manager';
                $_SESSION['user_id'] = 1;
                $_SESSION['school_id'] = 1;
                $_SESSION['school_code'] = 'KVSS-27014';
                $_SESSION['school_name'] = 'Kathmandu Valley Secondary School';
                $_SESSION['must_change_password'] = 0;
                school_log($pdo, 1, 1, 'School Manager Session Authenticated (Dev Mode)', 'Authentication', 'SUCCESS');
                sanskaar_throttle_reset('school_manager');
                header("Location: index.php");
                exit;
            }

            $password = (string)($_POST['password'] ?? '');

            if ($schoolCode === '' || $identifier === '' || $password === '') {
                $error = "Please provide school code, manager email / staff ID, and password.";
            } else {
                try {
                    $stmt = $pdo->prepare("
                        SELECT sm.id, sm.school_id, sm.staff_code, sm.name, sm.email, sm.password_hash, 
                               sm.must_change_password, sm.role, sm.status, 
                               s.school_code, s.name as school_name, s.status as school_status
                        FROM staff_members sm
                        JOIN schools s ON s.id = sm.school_id
                        WHERE (LOWER(sm.email) = LOWER(?) OR UPPER(sm.staff_code) = UPPER(?))
                          AND UPPER(s.school_code) = UPPER(?)
                          AND sm.role = 'School_Manager'
                        LIMIT 1
                    ");
                    $stmt->execute([$identifier, $identifier, $schoolCode]);
                    $user = $stmt->fetch();

                    $isValid = false;
                    if ($user && ($user['status'] ?? 'Active') === 'Active' && ($user['school_status'] ?? 'Active') === 'Active') {
                        if (password_verify($password, $user['password_hash'])) {
                            $isValid = true;
                        } elseif ($isDev && $password === 'SanskaarKVSS2083') {
                            $isValid = true;
                        }
                    }

                    if ($isValid) {
                        sanskaar_throttle_reset('school_manager');
                        session_regenerate_id(true);

                        $_SESSION['staff_id'] = (int)$user['id'];
                        $_SESSION['staff_name'] = $user['name'];
                        $_SESSION['staff_role'] = 'School_Manager';
                        $_SESSION['user_type'] = 'school_manager';
                        $_SESSION['user_id'] = (int)$user['id'];
                        $_SESSION['school_id'] = (int)$user['school_id'];
                        $_SESSION['school_code'] = $user['school_code'];
                        $_SESSION['school_name'] = $user['school_name'];
                        $_SESSION['must_change_password'] = (int)($user['must_change_password'] ?? 0);

                        if (function_exists('school_log')) {
                            school_log($pdo, (int)$user['school_id'], (int)$user['id'], 'School Manager Login Successful', 'Authentication', 'SUCCESS');
                        }

                        if ($_SESSION['must_change_password'] === 1) {
                            header("Location: change-password.php");
                        } else {
                            header("Location: index.php");
                        }
                        exit;
                    } else {
                        sanskaar_throttle_record_failure('school_manager');
                        if (function_exists('school_log')) {
                            try {
                                school_log($pdo, 0, 0, 'Failed school manager login attempt under code: ' . htmlspecialchars($schoolCode), 'Authentication', 'FAILED');
                            } catch (\Throwable $t) {}
                        }
                        $error = sanskaar_auth_error_message();
                    }
                } catch (\PDOException $e) {
                    $error = sanskaar_auth_error_message();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sanskaar ERP — School Manager Sign In</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/main.css">
  <style>
    body { font-family: 'Plus Jakarta Sans', sans-serif; }
  </style>
</head>
<body class="min-h-screen text-slate-100 antialiased flex flex-col justify-between p-4 sm:p-6 relative overflow-x-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950">
  
  <!-- Subtle Ambient Glow -->
  <div class="absolute -top-32 -left-32 w-80 h-80 bg-orange-600/15 rounded-full blur-3xl pointer-events-none"></div>
  <div class="absolute -bottom-32 -right-32 w-80 h-80 bg-amber-600/10 rounded-full blur-3xl pointer-events-none"></div>

  <!-- Header / Navigation Bar -->
  <header class="w-full max-w-5xl mx-auto flex items-center justify-between text-xs text-slate-400 relative z-10 py-2">
    <a href="../index.html" class="inline-flex items-center gap-2 hover:text-white transition-colors py-1 px-2.5 rounded-lg hover:bg-slate-800/60">
      <i data-lucide="arrow-left" class="w-4 h-4 text-[#E8752F]"></i>
      <span class="font-medium">Portal Launcher</span>
    </a>
    <div class="flex items-center gap-2.5">
      <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-orange-500/10 text-orange-400 border border-orange-500/20 text-[11px] font-semibold tracking-wide">
        <i data-lucide="building" class="w-3.5 h-3.5"></i>
        <span>Institutional Management</span>
      </span>
    </div>
  </header>

  <!-- Centered Login Card -->
  <main class="w-full max-w-md mx-auto my-auto relative z-10 py-6">
    
    <!-- Branding Header -->
    <div class="text-center space-y-2 mb-6">
      <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-tr from-[#E8752F] to-amber-600 text-white font-black text-2xl shadow-xl shadow-orange-500/20 mb-1 ring-1 ring-white/10">
        M
      </div>
      <h1 class="text-2xl font-extrabold tracking-tight text-white">SANSKAAR ERP</h1>
      <p class="text-xs font-semibold text-[#E8752F] uppercase tracking-wider">School Manager Portal</p>
      <p class="text-xs text-slate-400">Institutional Governance, Academic Sessions & Staff Operations</p>
    </div>

    <!-- Login Container -->
    <div class="bg-slate-900/80 backdrop-blur-xl border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-2xl space-y-5 ring-1 ring-white/5">
      
      <div class="flex items-center justify-between border-b border-slate-800 pb-3.5">
        <div class="flex items-center gap-2">
          <i data-lucide="shield" class="w-4 h-4 text-[#E8752F]"></i>
          <span class="font-bold text-xs text-slate-200 tracking-wide uppercase">Manager Sign In</span>
        </div>
        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#E8752F]/15 text-[#E8752F] border border-[#E8752F]/30">Tier 4 Authority</span>
      </div>

      <!-- Flash Messages -->
      <?php if (!empty($info)): ?>
        <div class="p-3 bg-emerald-500/10 border border-emerald-500/25 text-emerald-300 text-xs font-medium rounded-xl flex items-center gap-2.5">
          <i data-lucide="check-circle" class="w-4 h-4 shrink-0 text-emerald-400"></i>
          <span><?php echo htmlspecialchars($info); ?></span>
        </div>
      <?php endif; ?>

      <?php if (!empty($error)): ?>
        <div class="p-3.5 bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs font-medium rounded-xl flex items-center gap-2.5">
          <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 text-rose-400"></i>
          <span><?php echo htmlspecialchars($error); ?></span>
        </div>
      <?php endif; ?>

      <!-- Login Form -->
      <form method="POST" action="login.php" id="loginForm" class="space-y-4" novalidate>
        <?php echo sanskaar_csrf_field(); ?>

        <!-- School Institutional Code -->
        <div>
          <label for="school_code" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">
            Institutional School Code
          </label>
          <div class="relative">
            <i data-lucide="building" class="w-4 h-4 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input 
              type="text" 
              name="school_code" 
              id="school_code" 
              required 
              placeholder="e.g. KVSS-27014" 
              value="<?php echo htmlspecialchars($schoolCode); ?>" 
              class="w-full pl-10 pr-4 py-2.5 bg-slate-800/80 border border-slate-700/80 rounded-xl text-xs sm:text-sm font-mono text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-[#E8752F]/40 focus:border-[#E8752F] transition-all uppercase"
            >
          </div>
        </div>

        <!-- Manager Identifier -->
        <div>
          <label for="identifier" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">
            Manager Email or Staff Code
          </label>
          <div class="relative">
            <i data-lucide="mail" class="w-4 h-4 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input 
              type="text" 
              name="identifier" 
              id="identifier" 
              required 
              autocomplete="username"
              placeholder="e.g. manager@kvss.edu.np or MGR-001" 
              value="<?php echo htmlspecialchars($identifier); ?>" 
              class="w-full pl-10 pr-4 py-2.5 bg-slate-800/80 border border-slate-700/80 rounded-xl text-xs sm:text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-[#E8752F]/40 focus:border-[#E8752F] transition-all"
            >
          </div>
        </div>

        <!-- Password -->
        <div>
          <div class="flex items-center justify-between mb-1.5">
            <label for="password" class="text-xs font-bold text-slate-300 uppercase tracking-wider">Manager Password</label>
            <button 
              type="button" 
              onclick="openForgotModal()" 
              class="text-xs text-[#E8752F] hover:text-orange-400 font-semibold transition-colors focus:outline-none hover:underline"
            >
              Forgot Password?
            </button>
          </div>
          <div class="relative">
            <i data-lucide="lock" class="w-4 h-4 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input 
              type="password" 
              name="password" 
              id="password" 
              required 
              autocomplete="current-password"
              placeholder="••••••••••••" 
              value="<?php echo $isDev ? 'SanskaarKVSS2083' : ''; ?>"
              class="w-full pl-10 pr-11 py-2.5 bg-slate-800/80 border border-slate-700/80 rounded-xl text-xs sm:text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-[#E8752F]/40 focus:border-[#E8752F] transition-all"
            >
            <button 
              type="button" 
              id="togglePassword" 
              aria-label="Toggle password visibility"
              class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-200 transition-colors p-1"
            >
              <i data-lucide="eye" id="eyeIcon" class="w-4 h-4"></i>
            </button>
          </div>
        </div>

        <!-- Submit Button -->
        <button 
          type="submit" 
          id="submitBtn" 
          class="w-full py-3 bg-[#E8752F] hover:bg-[#d66521] text-white font-bold rounded-xl text-xs sm:text-sm shadow-lg shadow-orange-500/20 transition-all flex items-center justify-center gap-2 group cursor-pointer focus:ring-2 focus:ring-offset-2 focus:ring-offset-slate-900 focus:ring-[#E8752F]"
        >
          <span id="btnText">Sign In to School Portal</span>
          <i data-lucide="arrow-right" id="btnIcon" class="w-4 h-4 transition-transform group-hover:translate-x-1"></i>
          <svg id="btnSpinner" class="hidden animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
          </svg>
        </button>
      </form>

      <?php if ($isDev): ?>
        <!-- Development Test Quick-Fill (Strictly Hidden in Production) -->
        <div class="pt-3 border-t border-slate-800">
          <form method="POST" action="login.php">
            <?php echo sanskaar_csrf_field(); ?>
            <input type="hidden" name="dev_demo_login" value="1">
            <button type="submit" class="w-full py-2 bg-slate-800/80 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-xs font-semibold border border-slate-700/60 transition-all flex items-center justify-center gap-2">
              <i data-lucide="zap" class="w-3.5 h-3.5 text-amber-400"></i>
              <span>Dev Quick Sign-in (Localhost Only)</span>
            </button>
          </form>
        </div>
      <?php endif; ?>

    </div>

    <!-- Portal Switchers -->
    <div class="mt-6 text-center space-y-2">
      <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Switch Portal</div>
      <div class="flex items-center justify-center flex-wrap gap-2 text-xs text-slate-400">
        <a href="../admin/login.php" class="px-2.5 py-1 rounded-lg bg-slate-900/60 hover:bg-slate-800 border border-slate-800 hover:text-white transition-all flex items-center gap-1.5">
          <i data-lucide="shield" class="w-3.5 h-3.5 text-orange-400"></i>
          <span>Super Admin</span>
        </a>
        <a href="../principal/login.php" class="px-2.5 py-1 rounded-lg bg-slate-900/60 hover:bg-slate-800 border border-slate-800 hover:text-white transition-all flex items-center gap-1.5">
          <i data-lucide="award" class="w-3.5 h-3.5 text-indigo-400"></i>
          <span>Principal</span>
        </a>
        <a href="../accountant/login.php" class="px-2.5 py-1 rounded-lg bg-slate-900/60 hover:bg-slate-800 border border-slate-800 hover:text-white transition-all flex items-center gap-1.5">
          <i data-lucide="wallet" class="w-3.5 h-3.5 text-emerald-400"></i>
          <span>Accountant</span>
        </a>
        <a href="../teacher/login.php" class="px-2.5 py-1 rounded-lg bg-slate-900/60 hover:bg-slate-800 border border-slate-800 hover:text-white transition-all flex items-center gap-1.5">
          <i data-lucide="book-open" class="w-3.5 h-3.5 text-blue-400"></i>
          <span>Teacher</span>
        </a>
        <a href="../student/login.php" class="px-2.5 py-1 rounded-lg bg-slate-900/60 hover:bg-slate-800 border border-slate-800 hover:text-white transition-all flex items-center gap-1.5">
          <i data-lucide="graduation-cap" class="w-3.5 h-3.5 text-amber-400"></i>
          <span>Student</span>
        </a>
      </div>
    </div>

  </main>

  <!-- Footer -->
  <footer class="w-full max-w-5xl mx-auto py-3 text-center text-slate-500 text-[11px] relative z-10">
    <p>© <?php echo date('Y'); ?> Sanskaar ERP. Institutional Multi-School Enterprise Platform. All rights reserved.</p>
  </footer>

  <!-- Forgot Password Guidance Modal -->
  <div id="forgotModal" class="fixed inset-0 z-50 bg-black/70 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl relative">
      <div class="flex items-center justify-between border-b border-slate-800 pb-3">
        <div class="flex items-center gap-2">
          <i data-lucide="key-round" class="w-4 h-4 text-[#E8752F]"></i>
          <h3 class="font-bold text-sm text-white">School Manager Credential Recovery</h3>
        </div>
        <button type="button" onclick="closeForgotModal()" class="text-slate-400 hover:text-white p-1 rounded-lg">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>
      <div class="text-xs text-slate-300 leading-relaxed space-y-2.5">
        <p>
          School Manager accounts represent the institutional administrative authority for your school tenant and are governed by the central platform administration.
        </p>
        <div class="p-3 bg-amber-500/10 border border-amber-500/20 text-amber-300 rounded-xl space-y-1">
          <p class="font-bold">Recovery Procedure:</p>
          <ul class="list-disc pl-4 space-y-1 text-slate-300">
            <li>Contact your Sanskaar ERP Platform Super Administrator.</li>
            <li>The Super Admin will generate a secure, temporary one-time password through the central School Management console.</li>
            <li>Upon next sign in, you will be required to configure a new personal password immediately.</li>
          </ul>
        </div>
      </div>
      <div class="pt-2 flex justify-end">
        <button type="button" onclick="closeForgotModal()" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-semibold transition-colors">
          Understood
        </button>
      </div>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) {
        lucide.createIcons();
      }

      // Restore saved school code from localStorage if available
      const savedCode = localStorage.getItem('sanskaar_school_code');
      const codeInput = document.getElementById('school_code');
      if (savedCode && codeInput && !codeInput.value) {
        codeInput.value = savedCode;
      }

      // Password Toggle
      const toggleBtn = document.getElementById('togglePassword');
      const passInput = document.getElementById('password');
      const eyeIcon = document.getElementById('eyeIcon');

      if (toggleBtn && passInput) {
        toggleBtn.addEventListener('click', () => {
          const isPassword = passInput.getAttribute('type') === 'password';
          passInput.setAttribute('type', isPassword ? 'text' : 'password');
          eyeIcon.setAttribute('data-lucide', isPassword ? 'eye-off' : 'eye');
          if (window.lucide) lucide.createIcons();
        });
      }

      // Form Loading State
      const form = document.getElementById('loginForm');
      const submitBtn = document.getElementById('submitBtn');
      const btnText = document.getElementById('btnText');
      const btnIcon = document.getElementById('btnIcon');
      const btnSpinner = document.getElementById('btnSpinner');

      if (form && submitBtn) {
        form.addEventListener('submit', () => {
          // Save school code for user convenience
          if (codeInput && codeInput.value) {
            localStorage.setItem('sanskaar_school_code', codeInput.value.trim());
          }
          submitBtn.disabled = true;
          submitBtn.classList.add('opacity-80', 'cursor-not-allowed');
          btnText.textContent = 'Authenticating...';
          btnIcon.classList.add('hidden');
          btnSpinner.classList.remove('hidden');
        });
      }
    });

    function openForgotModal() {
      document.getElementById('forgotModal').classList.remove('hidden');
    }

    function closeForgotModal() {
      document.getElementById('forgotModal').classList.add('hidden');
    }
  </script>
</body>
</html>
