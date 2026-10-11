<?php
session_start();
require_once 'includes/db.php';

if (isset($_SESSION['admin_id']) && function_exists('admin_log')) {
    admin_log($pdo, (int)$_SESSION['admin_id'], null, 'Platform Administrator Logged Out', 'Authentication', 'SUCCESS');
}

session_destroy();
header("Location: login.php");
exit;
?>
