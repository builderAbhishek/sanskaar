<?php
// student/logout.php - Secure Student Session Destruction
require_once __DIR__ . '/../config/auth_security.php';
require_once __DIR__ . '/includes/db.php';

if (!empty($_SESSION['student_id']) && function_exists('student_log') && isset($pdo)) {
    try {
        student_log($pdo, (int)($_SESSION['school_id'] ?? 1), (int)$_SESSION['student_id'], 'Student Logged Out', 'Authentication', 'SUCCESS');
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
