<?php
require_once __DIR__ . '/../admin/includes/db.php';

$tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
echo "Total tables in sanskaar_db: " . count($tables) . PHP_EOL;
echo json_encode($tables, JSON_PRETTY_PRINT);
