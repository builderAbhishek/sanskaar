<?php
require_once __DIR__ . '/../config/database.php';

$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "=== UNIQUE CONSTRAINTS IN sanskaar_db ===\n";
foreach ($tables as $t) {
    $indexes = $pdo->query("SHOW INDEX FROM `$t` WHERE Non_unique = 0 AND Key_name != 'PRIMARY'")->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($indexes)) {
        echo "Table: $t\n";
        foreach ($indexes as $idx) {
            echo "  Key: {$idx['Key_name']} on Column: {$idx['Column_name']}\n";
        }
    }
}
