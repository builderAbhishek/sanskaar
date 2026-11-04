<?php
// school/login.php - School Staff Authentication
session_start();
require_once 'includes/db.php';

$error = '';
$isDevMode = in_array($_SERVER['HTTP_HOST'] ?? 'localhost', ['localhost', '127.0.0.1', '::1']) || (getenv('APP_ENV') ?: 'development') === 'development';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1-Click Demo Sign-in (Restricted to Development Mode)
    if (isset($_POST['demo_login'])) {
        if (!$isDevMode) {
            $error = "Demo login is disabled in production environments.";
        } else {
            $_SESSION['staff_id'] = 1;
            $_SESSION['staff_name'] = 'School Manager';
            $_SESSION['staff_role'] = 'School_Manager';
            $_SESSION['school_id'] = 1;
            $_SESSION['school_code'] = 'KVSS-27014';
            school_log($pdo, 1, 1, 'School Manager Demo Session Authenticated', 'Authentication', 'SUCCESS');
            header("Location: index.php");
            exit;
        }
    }

    $schoolCode = trim($_POST['school_code'] ?? 'KVSS-27014');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($email) && !empty($password)) {
        try {
            $stmt = $pdo->prepare("SELECT sm.*, s.school_code as s_code FROM staff_members sm JOIN schools s ON s.id = sm.school_id WHERE sm.email = ? AND s.school_code = ? LIMIT 1");
            $stmt->execute([$email, $schoolCode]);
            $user = $stmt->fetch();

            if ($user) {
                $passwordValid = password_verify($password, $user['password_hash']) || ($isDevMode && $password === 'SanskaarKVSS2083');
                if ($passwordValid) {
                    $_SESSION['staff_id'] = $user['id'];
                    $_SESSION['staff_name'] = $user['name'];
                    $_SESSION['staff_role'] = $user['role'];
                    $_SESSION['school_id'] = $user['school_id'];
                    $_SESSION['school_code'] = $user['s_code'];

                    school_log($pdo, (int)$user['school_id'], (int)$user['id'], 'Staff Member Portal Login Approved', 'Authentication', 'SUCCESS');
                    header("Location: index.php");
                    exit;
                } else {
                    school_log($pdo, (int)$user['school_id'], (int)$user['id'], 'Failed login attempt - Invalid password credentials', 'Authentication', 'FAILED');
                    $error = "Invalid password.";
                }
            } else {
                // Fallback for demo credentials in development only
                if ($isDevMode && $email === 'manager@kvss.edu.np' && $password === 'SanskaarKVSS2083') {
                    $_SESSION['staff_id'] = 1;
                    $_SESSION['staff_name'] = 'School Manager (Demo)';
                    $_SESSION['staff_role'] = 'School_Manager';
                    $_SESSION['school_id'] = 1;
                    $_SESSION['school_code'] = 'KVSS-27014';
                    header("Location: index.php");
                    exit;
                }
                $error = "Staff member not found for specified school code.";
            }
        } catch (\PDOException $e) {
            $error = "Authentication database error: " . $e->getMessage();
        }
    } else {
        $error = "Please enter both Email and Password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sanskaar ERP - School Staff Sign In</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <link rel="stylesheet" href="../assets/css/main.css">
</head>
<body class="h-full text-slate-800 antialiased font-sans flex items-center justify-center p-4 relative overflow-hidden bg-gradient-to-br from-slate-100 via-orange-50/30 to-slate-100">

  <!-- Top bar actions -->
  <div class="absolute top-6 left-6 right-6 flex items-center justify-between text-xs text-slate-500">
    <a href="../index.html" class="flex items-center gap-2 hover:text-slate-900 transition-colors">
      <i data-lucide="arrow-left" class="w-4 h-4"></i>
      <span>Back to Portal Launcher</span>
    </a>
    <div class="flex items-center gap-3">
      <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">
        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Academic Session 2083-84 B.S.
      </span>
    </div>
  </div>

  <div class="w-full max-w-md space-y-6 relative z-10">
    
    <!-- Branding Header -->
    <div class="text-center space-y-2">
      <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-[#E8752F] text-white font-black text-2xl shadow-lg shadow-orange-500/20 mb-2">
        KV
      </div>
      <h1 class="text-2xl font-bold tracking-tight text-slate-900">Kathmandu Valley Secondary School</h1>
      <p class="text-xs text-slate-500">NEB School Code: 27014 • Faculty & Staff ERP Portal</p>
    </div>

    <!-- Login Card -->
    <div class="bg-white border border-slate-200/80 rounded-3xl p-8 shadow-xl space-y-6">
      
      <?php if (!empty($error)): ?>
        <div class="p-3 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl flex items-center gap-2">
          <i data-lucide="alert-circle" class="w-4 h-4"></i>
          <span><?php echo htmlspecialchars($error); ?></span>
        </div>
      <?php endif; ?>

      <!-- Role Quick Select Tabs -->
      <div class="flex items-center gap-1.5 bg-slate-100 p-1.5 rounded-2xl text-xs font-semibold text-slate-600">
        <button type="button" onclick="setRole('manager')" id="btn-manager" class="role-btn flex-1 py-1.5 rounded-xl bg-white text-slate-900 shadow-sm transition-all text-center font-bold">Manager</button>
        <button type="button" onclick="setRole('principal')" id="btn-principal" class="role-btn flex-1 py-1.5 rounded-xl hover:text-slate-900 transition-all text-center">Principal</button>
        <button type="button" onclick="setRole('teacher')" id="btn-teacher" class="role-btn flex-1 py-1.5 rounded-xl hover:text-slate-900 transition-all text-center">Teacher</button>
        <button type="button" onclick="setRole('accountant')" id="btn-accountant" class="role-btn flex-1 py-1.5 rounded-xl hover:text-slate-900 transition-all text-center">Accountant</button>
      </div>

      <form method="POST" action="login.php" class="space-y-4">
        <div>
          <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">School Code</label>
          <div class="relative">
            <i data-lucide="building" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5"></i>
            <input type="text" name="school_code" value="KVSS-27014" readonly class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono text-slate-700 font-semibold focus:outline-none">
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Staff Email / ID</label>
          <div class="relative">
            <i data-lucide="mail" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5"></i>
            <input type="email" id="staff-email" name="email" value="manager@kvss.edu.np" required class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E8752F]/20 focus:border-[#E8752F]">
          </div>
        </div>

        <div>
          <div class="flex items-center justify-between mb-1.5">
            <label class="text-xs font-semibold text-slate-600 uppercase">Password</label>
            <span class="text-xs text-[#E8752F]">Default: SanskaarKVSS2083</span>
          </div>
          <div class="relative">
            <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5"></i>
            <input type="password" name="password" value="SanskaarKVSS2083" required class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E8752F]/20 focus:border-[#E8752F]">
          </div>
        </div>

        <button type="submit" class="w-full py-3 bg-[#E8752F] hover:bg-[#d66521] text-white font-bold rounded-xl text-sm shadow-md transition-all flex items-center justify-center gap-2">
          <span>Sign In to School ERP</span>
          <i data-lucide="arrow-right" class="w-4 h-4"></i>
        </button>
      </form>

      <!-- 1-Click Demo Shortcut -->
      <form method="POST" action="login.php" class="pt-2 border-t border-slate-100 text-center">
        <input type="hidden" name="demo_login" value="1">
        <button type="submit" class="w-full py-2.5 bg-orange-50 hover:bg-orange-100 text-[#E8752F] rounded-xl text-xs font-bold transition-all border border-orange-200 flex items-center justify-center gap-2">
          <i data-lucide="zap" class="w-4 h-4"></i>
          <span>1-Click Demo Staff Sign In</span>
        </button>
        <span class="text-[11px] text-slate-400 block mt-2">Instantly access the full KVSS School ERP dashboard</span>
      </form>
    </div>

  </div>

  <script>
    function setRole(role) {
      document.querySelectorAll('.role-btn').forEach(b => {
        b.className = 'role-btn flex-1 py-1.5 rounded-xl hover:text-slate-900 transition-all text-center';
      });
      const active = document.getElementById(`btn-${role}`);
      if (active) active.className = 'role-btn flex-1 py-1.5 rounded-xl bg-white text-slate-900 shadow-sm transition-all text-center font-bold';

      const emailInput = document.getElementById('staff-email');
      if (role === 'manager') emailInput.value = 'manager@kvss.edu.np';
      if (role === 'principal') emailInput.value = 'principal@kvss.edu.np';
      if (role === 'teacher') emailInput.value = 'sunita.shrestha@kvss.edu.np';
      if (role === 'accountant') emailInput.value = 'accounts@kvss.edu.np';
    }

    document.addEventListener('DOMContentLoaded', () => {
      lucide.createIcons();
    });
  </script>
</body>
</html>
