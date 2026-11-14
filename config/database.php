<?php
// config/database.php - Central Database Configuration for all Sanskaar ERP Panels (Admin, School, Principal, Accountant, Teacher, Student)

if (!defined('SANSKAAR_DB_LOADED')) {
    define('SANSKAAR_DB_LOADED', true);

    $dbHost = getenv('SANSKAAR_DB_HOST') ?: '127.0.0.1';
    $dbName = getenv('SANSKAAR_DB_NAME') ?: 'sanskaar_db';
    $dbUser = getenv('SANSKAAR_DB_USER') ?: 'root';

    // Support configured password, default to 'Sanskaar@2026#Admin', and gracefully fall back to empty password for standard XAMPP
    $envPass = getenv('SANSKAAR_DB_PASSWORD');
    $configuredPass = ($envPass !== false && $envPass !== null && $envPass !== '') ? $envPass : 'Sanskaar@2026#Admin';

    $passwordsToTry = [$configuredPass];
    if ($configuredPass !== '') {
        $passwordsToTry[] = ''; // Also test empty password in case local MySQL has no root password
    } else {
        $passwordsToTry[] = 'Sanskaar@2026#Admin';
    }

    $pdo = null;
    $lastError = null;

    foreach ($passwordsToTry as $pwd) {
        try {
            $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $pwd, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            break; // Connection succeeded!
        } catch (\PDOException $e) {
            $lastError = $e;
        }
    }

    if (!$pdo) {
        http_response_code(500);
        die("Database Connection Error: " . htmlspecialchars($lastError ? $lastError->getMessage() : 'Unable to connect to database.'));
    }
}
