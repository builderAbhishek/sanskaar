<?php
require_once __DIR__ . '/../config/database.php';

$tables = ['admin', 'staff_members', 'students'];
foreach ($tables as $t) {
    $cols = $pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_COLUMN);
    echo "$t columns: " . implode(', ', $cols) . "\n\n";
}
