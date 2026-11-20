<?php
putenv('SANSKAAR_DB_NAME=sanskaar_test_db');
require_once __DIR__ . '/../config/database.php';
global $pdo;

$tables = ['admin', 'managers', 'principals', 'accountants', 'teachers', 'students'];

foreach ($tables as $t) {
    echo "=== Table $t ===\n";
    $cols = $pdo->query("DESCRIBE $t")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $c) {
        echo "  " . $c['Field'] . " (" . $c['Type'] . ")\n";
    }
    echo "--- Sample row ---\n";
    $sample = $pdo->query("SELECT * FROM $t LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($sample) {
        unset($sample['password_hash']);
        print_r($sample);
    } else {
        echo "  (No rows)\n";
    }
    echo "\n";
}
