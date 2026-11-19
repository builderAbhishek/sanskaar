<?php
// config/auth_security.php - Production Security & Authentication Foundation for Sanskaar ERP

if (!defined('SANSKAAR_AUTH_SECURITY_LOADED')) {
    define('SANSKAAR_AUTH_SECURITY_LOADED', true);

    require_once __DIR__ . '/auth_service.php';

    // 1. Environment Detection (development vs production)
    function sanskaar_is_dev_mode(): bool {
        $env = getenv('SANSKAAR_ENV') ?: (getenv('APP_ENV') ?: null);
        if ($env !== null) {
            return strtolower($env) === 'development';
        }
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return in_array($host, ['localhost', '127.0.0.1', '::1', 'localhost:80', 'localhost:8080'], true);
    }

    // 2. Production-Grade Error Handling
    if (!sanskaar_is_dev_mode()) {
        ini_set('display_errors', '0');
        ini_set('display_startup_errors', '0');
        error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    } else {
        ini_set('display_errors', '1');
        error_reporting(E_ALL);
    }

    // 3. Secure Session Cookie Configuration
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        $isHttps = (isset($_SERVER['HTTPS']) && ($_SERVER['HTTPS'] === 'on' || $_SERVER['HTTPS'] == 1)) 
                || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

        // Apply robust cookie parameters
        session_set_cookie_params([
            'lifetime' => 0, // Session cookie expires on browser close
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');

        session_start();
    }

    // 4. CSRF Protection Helpers
    function sanskaar_csrf_token(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    function sanskaar_csrf_field(): string {
        $token = htmlspecialchars(sanskaar_csrf_token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }

    function sanskaar_verify_csrf(): bool {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return true;
        }
        $submitted = $_POST['csrf_token'] ?? '';
        $stored = $_SESSION['csrf_token'] ?? '';
        if (empty($submitted) || empty($stored)) {
            return false;
        }
        return hash_equals($stored, $submitted);
    }

    // 5. Rate Limiting & Progressive Delay (In-Session Brute-Force Mitigation)
    function sanskaar_throttle_check(string $portal): ?string {
        $key = 'throttle_' . $portal;
        $now = time();

        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [
                'attempts' => 0,
                'last_time' => $now,
                'locked_until' => 0
            ];
            return null;
        }

        // Reset if window has elapsed (e.g. 5 minutes since last activity)
        if (($now - $_SESSION[$key]['last_time']) > 300) {
            $_SESSION[$key] = [
                'attempts' => 0,
                'last_time' => $now,
                'locked_until' => 0
            ];
            return null;
        }

        if ($_SESSION[$key]['locked_until'] > $now) {
            $waitSeconds = $_SESSION[$key]['locked_until'] - $now;
            return "Too many failed attempts. Please wait {$waitSeconds} seconds before trying again.";
        }

        return null;
    }

    function sanskaar_throttle_record_failure(string $portal): void {
        $key = 'throttle_' . $portal;
        $now = time();

        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = ['attempts' => 0, 'last_time' => $now, 'locked_until' => 0];
        }

        $_SESSION[$key]['attempts']++;
        $_SESSION[$key]['last_time'] = $now;

        $attempts = $_SESSION[$key]['attempts'];

        // Progressive throttling delay
        if ($attempts >= 5) {
            // 30 seconds backoff
            $_SESSION[$key]['locked_until'] = $now + 30;
        } elseif ($attempts >= 3) {
            // Micro sleep to slow automated brute force
            usleep(600000); // 600ms
        } elseif ($attempts >= 2) {
            usleep(300000); // 300ms
        }
    }

    function sanskaar_throttle_reset(string $portal): void {
        unset($_SESSION['throttle_' . $portal]);
    }

    // 6. Generic Authentication Error String
    function sanskaar_auth_error_message(): string {
        return "Invalid login credentials or account is not active for this portal.";
    }
}
