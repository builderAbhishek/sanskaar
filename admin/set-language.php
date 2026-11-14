<?php
// admin/set-language.php - Global Language Switcher Endpoint
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}
require_once __DIR__ . '/includes/db.php';

// Authentication Check: Allow any authenticated role or session
$hasSession = isset($_SESSION['admin_id']) || isset($_SESSION['staff_id']) || isset($_SESSION['student_id']) || !empty($_SESSION);
if (!$hasSession) {
    if (!headers_sent()) http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// CSRF Validation (if csrf_token is present in session)
if (!empty($_SESSION['csrf_token'])) {
    $submittedToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_GET['csrf_token'] ?? '';
    // If sent via POST, validate token strictly
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($submittedToken)) {
        if (!hash_equals($_SESSION['csrf_token'], $submittedToken)) {
            if (!headers_sent()) http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
            exit;
        }
    }
}

// Language value validation: strictly np_en (Nepali) or en_np (English)
$rawInput = trim((string)($_POST['ui_language'] ?? $_POST['lang'] ?? $_GET['ui_language'] ?? $_GET['lang'] ?? ''));

$allowed = ['np_en', 'en_np', 'ne', 'en'];
if (!in_array($rawInput, $allowed, true)) {
    if (!headers_sent()) http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Invalid language value. Allowed values are np_en or en_np.']);
    exit;
}

$dbValue = ($rawInput === 'np_en' || $rawInput === 'ne') ? 'np_en' : 'en_np';
$langCode = ($dbValue === 'np_en') ? 'ne' : 'en';

try {
    // 1. Prepared SQL statement updating the single source of truth in system_settings
    $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value, category, description) 
                           VALUES ('ui_language', ?, 'Localization', 'Default UI Language') 
                           ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $stmt->execute([$dbValue]);

    // 2. Synchronize runtime cache and session state
    set_runtime_lang($langCode);
    get_current_lang(true);
    $_SESSION['app_language'] = $langCode;
    setcookie('sanskaar_lang', $langCode, time() + 31536000, '/', '', false, false);

    // 3. Audit log
    if (!empty($_SESSION['admin_id']) && function_exists('admin_log')) {
        admin_log($pdo, (int)$_SESSION['admin_id'], null, "Language switched to " . ($dbValue === 'np_en' ? 'Nepali (np_en)' : 'English (en_np)'), 'Settings', 'SUCCESS');
    }

    // 4. If redirect is requested, navigate back
    $redirectUrl = $_POST['redirect'] ?? $_GET['redirect'] ?? '';
    if (!empty($redirectUrl) && filter_var($redirectUrl, FILTER_VALIDATE_URL) === false && !preg_match('/^[a-zA-Z0-9_\-\.\/?=&]+$/', $redirectUrl)) {
        $redirectUrl = '';
    }

    if (!empty($redirectUrl)) {
        header('Location: ' . $redirectUrl);
        exit;
    }

    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode([
        'success' => true,
        'lang' => $langCode,
        'ui_language' => $dbValue,
        'message' => 'Language successfully updated to ' . ($dbValue === 'np_en' ? 'Nepali' : 'English')
    ]);
} catch (Exception $e) {
    if (!headers_sent()) http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
