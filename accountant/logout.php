<?php
// accountant/logout.php - Secure Accountant Session Destruction
require_once __DIR__ . '/../config/auth_security.php';
require_once __DIR__ . '/includes/db.php';

if (isset($_SESSION['school_id']) && isset($_SESSION['staff_id']) && function_exists('accountant_log') && isset($pdo)) {
    try {
        accountant_log($pdo, (int)$_SESSION['school_id'], (int)$_SESSION['staff_id'], 'Accountant Portal Logged Out', 'Authentication', 'SUCCESS');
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
