<?php
require 'config/database.php';

function inspectTable($pdo, $tableName) {
    echo "\n=== Table: $tableName ===\n";
    try {
        $st = $pdo->query("DESCRIBE `$tableName`");
        $cols = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $c) {
            echo "  {$c['Field']} ({$c['Type']})\n";
        }
        $count = $pdo->query("SELECT COUNT(*) FROM `$tableName`")->fetchColumn();
        echo "  Total Rows: $count\n";
    } catch (Exception $e) {
        echo "  Error: " . $e->getMessage() . "\n";
    }
}

inspectTable($pdo, 'admin');
inspectTable($pdo, 'staff_members');
inspectTable($pdo, 'students');
inspectTable($pdo, 'users');
inspectTable($pdo, 'activity_logs');
