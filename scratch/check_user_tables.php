<?php
$pwd = 'Sanskaar@2026#Admin';
$pdo = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'root', $pwd);

$tables = $pdo->query("SHOW TABLES FROM sanskaar_db")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $t) {
    if (strpos($t, 'user') !== false || strpos($t, 'admin') !== false || strpos($t, 'staff') !== false || strpos($t, 'account') !== false) {
        $cp = $pdo->query("SELECT COUNT(*) FROM sanskaar_db.$t")->fetchColumn();
        $ct = $pdo->query("SELECT COUNT(*) FROM sanskaar_test_db.$t")->fetchColumn();
        echo "$t: prod=$cp, test=$ct\n";
    }
}
