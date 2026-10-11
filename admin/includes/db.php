<?php
// admin/includes/db.php

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$host = 'localhost';
$db   = getenv('SANSKAAR_DB_NAME') ?: 'sanskaar_db';
$user = 'root';
$pass = getenv('SANSKAAR_DB_PASSWORD') ?: 'Sanskaar@2026#Admin';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Import admin/database/new_admin.sql and configure SANSKAAR_DB_* environment variables.');
}

require_once __DIR__ . '/i18n.php';

function admin_e(?string $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function admin_flash(string $type, string $message): void {
    $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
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
