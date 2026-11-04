<?php
// school/includes/db.php - Core Database & Authentication Foundation for School Manager

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Reuse Admin database connection credentials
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
    exit('Database connection failed. Ensure MySQL is running on localhost with database `' . htmlspecialchars($db) . '`.');
}

// Auto-migrate & seed School tables if not yet created
require_once __DIR__ . '/schema.php';
init_school_database($pdo);
ensure_extended_school_tables($pdo);

// Localization support
require_once __DIR__ . '/i18n.php';

// School Manager Helpers
function school_auth_check(): void {
    if (!isset($_SESSION['staff_id']) || !isset($_SESSION['school_id'])) {
        header("Location: login.php");
        exit;
    }
}

function get_school_id(): int {
    return (int)($_SESSION['school_id'] ?? 1);
}

function school_e(?string $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function sanitize_input(?string $input): string {
    return trim(htmlspecialchars((string)$input, ENT_QUOTES, 'UTF-8'));
}

function school_flash(?string $type = null, ?string $message = null) {
    if ($type !== null && $message !== null) {
        $_SESSION['school_flash'] = ['type' => $type, 'message' => $message];
        return null;
    }
    if (isset($_SESSION['school_flash'])) {
        $flash = $_SESSION['school_flash'];
        unset($_SESSION['school_flash']);
        return $flash;
    }
    return null;
}

function csrf_token(): string {
    return $_SESSION['csrf_token'] ?? '';
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(?string $token = null): bool {
    $token = $token ?? ($_POST['csrf_token'] ?? '');
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function school_redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}

function school_log($pdoOrSchoolId, ...$args): void {
    global $pdo;
    $db = ($pdoOrSchoolId instanceof PDO) ? $pdoOrSchoolId : $pdo;
    $schoolId = ($pdoOrSchoolId instanceof PDO) ? (int)($args[0] ?? 1) : (int)$pdoOrSchoolId;
    $staffId = ($pdoOrSchoolId instanceof PDO) ? ($args[1] ?? null) : ($args[0] ?? null);
    $action = ($pdoOrSchoolId instanceof PDO) ? ($args[2] ?? '') : ($args[1] ?? '');
    $module = ($pdoOrSchoolId instanceof PDO) ? ($args[3] ?? 'General') : ($args[2] ?? 'General');
    $state = ($pdoOrSchoolId instanceof PDO) ? ($args[4] ?? 'SUCCESS') : ($args[3] ?? 'SUCCESS');

    if (!$db) return;
    $actorUser = $_SESSION['staff_name'] ?? 'School Manager';
    try {
        $stmt = $db->prepare('INSERT INTO school_activity_logs (school_id, staff_id, actor_user, action_performed, module, ip_address, security_state) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$schoolId, $staffId ?: 1, $actorUser, $action, $module, $_SERVER['REMOTE_ADDR'] ?? null, $state]);
    } catch (\Exception $e) {
        // Silently fail logging to not break primary actions
    }
}
?>
