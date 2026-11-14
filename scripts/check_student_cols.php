<?php
require_once __DIR__ . '/../config/database.php';
$cols = $pdo->query("SHOW COLUMNS FROM students")->fetchAll(PDO::FETCH_COLUMN);
echo implode(', ', $cols) . "\n";
