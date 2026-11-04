<?php
// school/includes/i18n.php - Reuse central localization engine
if (file_exists(__DIR__ . '/../../admin/includes/i18n.php')) {
    require_once __DIR__ . '/../../admin/includes/i18n.php';
} else {
    function t(string $key, ?string $fallback = null): string {
        return $fallback ?? $key;
    }
    function get_current_lang(): string {
        return $_SESSION['sanskaar_language'] ?? 'en';
    }
}
?>