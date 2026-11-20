<?php
$pwd = 'Sanskaar@2026#Admin';
$pdo = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'root', $pwd);

$tables = ['managers', 'principals'];
foreach ($tables as $t) {
    echo "=== TABLE: $t ===" . PHP_EOL;
    $cols = $pdo->query("DESCRIBE sanskaar_test_db.$t")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $c) {
        echo sprintf("  %-25s %-20s %-6s %-10s\n", $c['Field'], $c['Type'], $c['Null'], $c['Default'] ?? 'NULL');
    }
    echo PHP_EOL;
}
