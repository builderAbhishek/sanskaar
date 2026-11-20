<?php
$pwd = 'Sanskaar@2026#Admin';
$pdo = new PDO('mysql:host=127.0.0.1;dbname=sanskaar_db;charset=utf8mb4', 'root', $pwd);

$tables = ['admin', 'staff_members', 'accountants', 'teachers', 'students'];
foreach ($tables as $t) {
    echo "=== PROD TABLE: $t ===" . PHP_EOL;
    $cols = $pdo->query("DESCRIBE $t")->fetchAll(PDO::FETCH_COLUMN);
    echo "Columns: " . implode(', ', $cols) . PHP_EOL;
}
