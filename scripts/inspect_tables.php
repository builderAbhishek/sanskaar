<?php
require_once __DIR__ . '/../config/database.php';
$tables = ['schools', 'managers', 'principals', 'teachers', 'accountants', 'staff', 'students', 'admin'];
foreach ($tables as $t) {
    echo "=== Table: $t ===\n";
    $cols = $pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll();
    foreach ($cols as $c) {
        echo "  " . $c['Field'] . " (" . $c['Type'] . ")\n";
    }
}
