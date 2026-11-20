<?php
$pwd = 'Sanskaar@2026#Admin';
$pdo = new PDO('mysql:host=127.0.0.1;dbname=sanskaar_test_db;charset=utf8mb4', 'root', $pwd);

$tables = ['admin', 'managers', 'principals', 'accountants', 'teachers', 'students'];
foreach ($tables as $t) {
    $cols = $pdo->query("DESCRIBE $t")->fetchAll(PDO::FETCH_COLUMN);
    $matching = array_filter($cols, function($c) {
        return stripos($c, 'onboard') !== false || stripos($c, 'verify') !== false || stripos($c, 'setup') !== false;
    });
    echo "Table $t: " . (empty($matching) ? "No onboarding/verify columns" : implode(', ', $matching)) . PHP_EOL;
}
