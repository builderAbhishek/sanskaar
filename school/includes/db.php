<?php
// school/includes/db.php - Core Database & Authentication Foundation for School Manager

require_once __DIR__ . '/../../config/auth_security.php';

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = function_exists('sanskaar_csrf_token') ? sanskaar_csrf_token() : bin2hex(random_bytes(32));
}

// Reuse central database connection credentials
require_once __DIR__ . '/../../config/database.php';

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

    // RBAC: Verify staff role is authorized for School Manager portal
    $allowedRoles = ['School_Manager', 'Admin'];
    $role = $_SESSION['staff_role'] ?? '';
    if (!empty($role) && !in_array($role, $allowedRoles, true)) {
        header("Location: login.php?error=unauthorized");
        exit;
    }

    $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
    $currentScript = strtolower(basename(rtrim($currentPath, '/')));
    $selfScript = strtolower(basename($_SERVER['PHP_SELF'] ?? ''));
    $nameScript = strtolower(basename($_SERVER['SCRIPT_NAME'] ?? ''));

    $isPasswordPage = defined('SANSKAAR_CHANGE_PASSWORD_PAGE')
        || $currentScript === 'change-password.php'
        || $selfScript === 'change-password.php'
        || $nameScript === 'change-password.php';

    $isOnboardingVerifyPage = defined('SANSKAAR_ONBOARDING_VERIFY_PAGE')
        || $currentScript === 'onboarding-verify.php'
        || $selfScript === 'onboarding-verify.php'
        || $nameScript === 'onboarding-verify.php';

    $isLogoutPage = defined('SANSKAAR_LOGOUT_PAGE')
        || $currentScript === 'logout.php'
        || $selfScript === 'logout.php'
        || $nameScript === 'logout.php';

    if (!empty($_SESSION['must_change_password'])) {
        if ($isLogoutPage) {
            return;
        }
        $pendingStep = $_SESSION['onboarding_step'] ?? 'password_setup';
        if ($pendingStep === 'password_setup') {
            if (!$isPasswordPage) {
                header("Location: change-password.php");
                exit;
            }
        } else {
            if (!$isOnboardingVerifyPage && !$isPasswordPage) {
                header("Location: onboarding-verify.php");
                exit;
            }
        }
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
