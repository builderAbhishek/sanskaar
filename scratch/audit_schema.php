<?php
$pwd = 'Sanskaar@2026#Admin';
$pdo = new PDO('mysql:host=127.0.0.1;dbname=sanskaar_test_db;charset=utf8mb4', 'root', $pwd);

$tables = ['admin', 'staff_members', 'accountants', 'teachers', 'students'];
foreach ($tables as $t) {
    echo "=== TABLE: $t ===" . PHP_EOL;
    $cols = $pdo->query("DESCRIBE $t")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $c) {
        echo sprintf("  %-25s %-20s %-6s %-10s\n", $c['Field'], $c['Type'], $c['Null'], $c['Default'] ?? 'NULL');
    }
    echo PHP_EOL;
}
