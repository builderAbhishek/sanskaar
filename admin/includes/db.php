<?php
// admin/includes/db.php

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../../config/database.php';

require_once __DIR__ . '/i18n.php';

function admin_e(?string $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function admin_flash(string $type, string $message): void {
    $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
}

function admin_auth_check(): void {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: login.php");
        exit;
    }
    if (!empty($_SESSION['must_change_password']) && basename($_SERVER['PHP_SELF']) !== 'change-password.php' && basename($_SERVER['PHP_SELF']) !== 'logout.php') {
        header("Location: change-password.php");
        exit;
    }
}

function admin_redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}

function admin_log(PDO $pdo, ?int $userId, ?int $schoolId, string $action, string $module, string $state = 'Success'): void {
    // Assuming actor_user is derived or can just use 'Admin' for now, or fetch from session
    $actorUser = $_SESSION['admin_name'] ?? 'Admin';
    $targetTenant = $schoolId ? (string)$schoolId : null; // simplified
    
    $statement = $pdo->prepare('INSERT INTO activity_logs (admin_id, target_tenant, action_performed, actor_user, module, ip_address, security_state) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $statement->execute([$userId ?: 0, $targetTenant, $action, $actorUser, $module, $_SERVER['REMOTE_ADDR'] ?? null, $state]);
}
?>
