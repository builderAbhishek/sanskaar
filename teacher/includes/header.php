<?php
// teacher/includes/header.php - Standard HTML Head & Page Wrapper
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
    $displayTitle = isset($pageTitle) ? (function_exists('t') ? t($pageTitle, $pageTitle) : $pageTitle) : 'Teacher Portal';
    echo htmlspecialchars($displayTitle) . ' - Sanskaar ERP System'; 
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
  <style>
    @media print {
      .no-print, aside, header, #mobile-backdrop { display: none !important; }
      main { padding: 0 !important; background: white !important; }
      .printable-area { box-shadow: none !important; border: none !important; margin: 0 !important; max-width: 100% !important; }
    }
  </style>
</head>
<body class="bg-slate-50 text-slate-900 font-sans antialiased">
  <div id="app-shell">
    <div class="flex h-screen overflow-hidden">
