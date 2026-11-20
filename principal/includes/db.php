<?php
// principal/includes/db.php - Core Database & Authentication Foundation for Principal Panel

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Reuse Sanskaar database configuration
require_once __DIR__ . '/../../config/database.php';

// Auto-migrate & seed School tables
if (file_exists(__DIR__ . '/../../school/includes/schema.php')) {
    require_once __DIR__ . '/../../school/includes/schema.php';
    if (function_exists('init_school_database')) {
        init_school_database($pdo);
    }
    if (function_exists('ensure_extended_school_tables')) {
        ensure_extended_school_tables($pdo);
    }
}

// Ensure Principal-specific tables
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS student_certificates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            student_id INT NOT NULL,
            certificate_type VARCHAR(100) NOT NULL,
            certificate_no VARCHAR(100) NOT NULL,
            issue_date VARCHAR(50) NOT NULL,
            conduct VARCHAR(100) DEFAULT 'Good Moral Character',
            remarks TEXT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_school_cert (school_id, student_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS parent_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            student_id INT DEFAULT NULL,
            parent_name VARCHAR(150) NOT NULL,
            phone VARCHAR(50) NOT NULL,
            message_text TEXT NOT NULL,
            status ENUM('Sent', 'Failed', 'Pending') DEFAULT 'Sent',
            sent_by VARCHAR(100) DEFAULT 'Principal',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_school_msg (school_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
} catch (\Exception $e) {}

// Localization support
if (file_exists(__DIR__ . '/../../school/includes/i18n.php')) {
    require_once __DIR__ . '/../../school/includes/i18n.php';
}

// Principal Authentication & RBAC Check
function principal_auth_check(): void {
    if (!isset($_SESSION['staff_id']) || !isset($_SESSION['school_id'])) {
        header("Location: login.php");
        exit;
    }
    // Enforce strict independent role boundaries: School Manager is strictly locked out of Principal portal
    $role = $_SESSION['staff_role'] ?? '';
    $isSuperAdmin = !empty($_SESSION['admin_id']);
    if ($role === 'School_Manager' || ($role !== 'Principal' && !$isSuperAdmin)) {
        header("Location: login.php?error=unauthorized");
        exit;
    }
    if (!empty($_SESSION['must_change_password'])) {
        $currentScript = strtolower(basename($_SERVER['PHP_SELF'] ?? ''));
        if ($currentScript === 'logout.php') {
            return;
        }
        $pendingStep = $_SESSION['onboarding_step'] ?? 'password_setup';
        if ($pendingStep === 'password_setup') {
            if ($currentScript !== 'change-password.php') {
                header("Location: change-password.php");
                exit;
            }
        } else {
            if ($currentScript !== 'onboarding-verify.php' && $currentScript !== 'change-password.php') {
                header("Location: onboarding-verify.php");
                exit;
            }
        }
    }
}

function get_school_id(): int {
    return (int)($_SESSION['school_id'] ?? 1);
}

function principal_e(?string $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function sanitize_input(?string $input): string {
    return trim(htmlspecialchars((string)$input, ENT_QUOTES, 'UTF-8'));
}

function principal_flash(?string $type = null, ?string $message = null) {
    if ($type !== null && $message !== null) {
        $_SESSION['principal_flash'] = ['type' => $type, 'message' => $message];
        return null;
    }
    if (isset($_SESSION['principal_flash'])) {
        $flash = $_SESSION['principal_flash'];
        unset($_SESSION['principal_flash']);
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

function principal_redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}

function principal_log($pdoOrSchoolId, ...$args): void {
    global $pdo;
    $db = ($pdoOrSchoolId instanceof PDO) ? $pdoOrSchoolId : $pdo;
    $schoolId = ($pdoOrSchoolId instanceof PDO) ? (int)($args[0] ?? 1) : (int)$pdoOrSchoolId;
    $staffId = ($pdoOrSchoolId instanceof PDO) ? ($args[1] ?? null) : ($args[0] ?? null);
    $action = ($pdoOrSchoolId instanceof PDO) ? ($args[2] ?? '') : ($args[1] ?? '');
    $module = ($pdoOrSchoolId instanceof PDO) ? ($args[3] ?? 'Academic') : ($args[2] ?? 'Academic');
    $state = ($pdoOrSchoolId instanceof PDO) ? ($args[4] ?? 'SUCCESS') : ($args[3] ?? 'SUCCESS');

    if (!$db) return;
    $actorUser = $_SESSION['staff_name'] ?? 'Principal (Dr. Ram Bahadur Thapa)';
    try {
        $stmt = $db->prepare('INSERT INTO school_activity_logs (school_id, staff_id, actor_user, action_performed, module, ip_address, security_state) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$schoolId, $staffId ?: 1, $actorUser, $action, $module, $_SERVER['REMOTE_ADDR'] ?? null, $state]);
    } catch (\Exception $e) {}
}

function compute_cdc_grade(float $theory, float $practical): array {
    $total = $theory + $practical;
    if ($theory < 27.0 || $total < 35.0) {
        return ['grade' => 'NG', 'point' => 0.0, 'label' => 'Non-Graded (Fail)', 'status' => 'NG'];
    }
    if ($total >= 90) return ['grade' => 'A+', 'point' => 4.00, 'label' => 'Outstanding', 'status' => 'Pass'];
    if ($total >= 80) return ['grade' => 'A',  'point' => 3.60, 'label' => 'Excellent', 'status' => 'Pass'];
    if ($total >= 70) return ['grade' => 'B+', 'point' => 3.20, 'label' => 'Very Good', 'status' => 'Pass'];
    if ($total >= 60) return ['grade' => 'B',  'point' => 2.80, 'label' => 'Good', 'status' => 'Pass'];
    if ($total >= 50) return ['grade' => 'C+', 'point' => 2.40, 'label' => 'Satisfactory', 'status' => 'Pass'];
    if ($total >= 40) return ['grade' => 'C',  'point' => 2.00, 'label' => 'Acceptable', 'status' => 'Pass'];
    if ($total >= 35) return ['grade' => 'D',  'point' => 1.60, 'label' => 'Basic Pass', 'status' => 'Pass'];
    return ['grade' => 'NG', 'point' => 0.0, 'label' => 'Non-Graded', 'status' => 'NG'];
}
?>