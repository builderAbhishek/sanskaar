<?php
$pwd = 'Sanskaar@2026#Admin';
$pdo = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'root', $pwd);

$t1 = $pdo->query("SHOW TABLES FROM sanskaar_test_db LIKE 'managers'")->fetchAll();
$t2 = $pdo->query("SHOW TABLES FROM sanskaar_test_db LIKE 'principals'")->fetchAll();
echo "sanskaar_test_db: managers count=" . count($t1) . ", principals count=" . count($t2) . PHP_EOL;

$t1p = $pdo->query("SHOW TABLES FROM sanskaar_db LIKE 'managers'")->fetchAll();
$t2p = $pdo->query("SHOW TABLES FROM sanskaar_db LIKE 'principals'")->fetchAll();
echo "sanskaar_db: managers count=" . count($t1p) . ", principals count=" . count($t2p) . PHP_EOL;
