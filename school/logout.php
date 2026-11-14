<?php
// school/logout.php - Secure School Manager Session Destruction
define('SANSKAAR_LOGOUT_PAGE', true);
require_once __DIR__ . '/../config/auth_security.php';
require_once __DIR__ . '/includes/db.php';

if (isset($_SESSION['staff_id']) && function_exists('school_log') && isset($pdo)) {
    try {
        school_log($pdo, (int)($_SESSION['school_id'] ?? 1), (int)$_SESSION['staff_id'], 'School Manager Logged Out', 'Authentication', 'SUCCESS');
    } catch (\Throwable $t) {
        // Fallback gracefully
    }
}

$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

header("Location: login.php?msg=logged_out");
exit;
