<?php
require_once __DIR__ . '/../config/database.php';

echo "=== CERTIFICATE TABLES ===\n";
foreach (['school_certificates', 'student_certificates'] as $t) {
    echo "TABLE: $t\n";
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $c) {
            echo "  {$c['Field']} ({$c['Type']})\n";
        }
        $count = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        echo "  Row count: $count\n\n";
    } catch (Exception $e) {
        echo "  Error: " . $e->getMessage() . "\n\n";
    }
}

echo "=== SMS LOG TABLES ===\n";
foreach (['school_sms_logs', 'parent_messages', 'notifications'] as $t) {
    echo "TABLE: $t\n";
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $c) {
            echo "  {$c['Field']} ({$c['Type']})\n";
        }
        $count = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        echo "  Row count: $count\n\n";
    } catch (Exception $e) {
        echo "  Error: " . $e->getMessage() . "\n\n";
    }
}
