<?php
// admin/logout.php - Secure Super Admin Session Destruction
require_once __DIR__ . '/../config/auth_security.php';
require_once __DIR__ . '/includes/db.php';

if (isset($_SESSION['admin_id']) && function_exists('admin_log') && isset($pdo)) {
    try {
        admin_log($pdo, (int)$_SESSION['admin_id'], null, 'Platform Administrator Logged Out', 'Authentication', 'SUCCESS');
    } catch (\Throwable $t) {
        // Fallback gracefully without breaking logout
    }
}

// Completely purge session state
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
