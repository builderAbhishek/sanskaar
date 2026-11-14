<?php
require_once __DIR__ . '/../admin/includes/db.php';

$allTables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
$counts = [];
foreach ($allTables as $t) {
    $counts[$t] = (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
}
echo json_encode($counts, JSON_PRETTY_PRINT);
