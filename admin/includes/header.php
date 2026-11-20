<?php
if (!empty($_SESSION['must_change_password'])) {
    $script = strtolower(basename($_SERVER['PHP_SELF'] ?? ''));
    $allowed = ['change-password.php', 'onboarding-verify.php', 'logout.php'];
    if (!in_array($script, $allowed, true)) {
        $target = (($_SESSION['onboarding_step'] ?? '') === 'verify_profile') ? 'onboarding-verify.php' : 'change-password.php';
        header("Location: $target");
        exit;
    }
}
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}
?>
<!DOCTYPE html>
<html lang="<?php echo function_exists('get_current_lang') ? get_current_lang() : 'en'; ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php 
    $displayTitle = isset($pageTitle) ? (function_exists('t') ? t($pageTitle, $pageTitle) : $pageTitle) : 'Admin Dashboard';
    echo htmlspecialchars($displayTitle) . ' - Sanskaar ERP Platform'; 
  ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
    window.SANSKAAR_DEFAULT_LANG = '<?php echo function_exists('get_current_lang') ? get_current_lang() : 'en'; ?>';
    window.SANSKAAR_UI_LANGUAGE = '<?php echo function_exists('get_db_ui_language') ? get_db_ui_language() : 'en_np'; ?>';
    window.SANSKAAR_CSRF_TOKEN = '<?php echo $_SESSION['csrf_token'] ?? ''; ?>';
  </script>
  <script src="../data/translations.js?v=<?php echo @filemtime(__DIR__ . '/../../data/translations.js') ?: time(); ?>"></script>
  <script src="../assets/js/language.js?v=<?php echo @filemtime(__DIR__ . '/../../assets/js/language.js') ?: time(); ?>"></script>
  <link rel="stylesheet" href="../assets/css/main.css">
</head>
<body class="bg-slate-50 text-slate-900 font-sans antialiased">
  <div id="app-shell">
    <div class="flex h-screen overflow-hidden">
