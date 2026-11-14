<?php
require_once __DIR__ . '/../config/database.php';
foreach (['classes', 'sections', 'subjects'] as $t) {
    echo "=== TABLE: $t ===\n";
    $cols = $pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_COLUMN);
    echo implode(', ', $cols) . "\n\n";
}
