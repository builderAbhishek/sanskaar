<?php
header('Content-Type: text/plain');
echo "getenv(SANSKAAR_DB_NAME): " . var_export(getenv('SANSKAAR_DB_NAME'), true) . PHP_EOL;
echo "_SERVER[SANSKAAR_DB_NAME]: " . var_export($_SERVER['SANSKAAR_DB_NAME'] ?? null, true) . PHP_EOL;
require_once __DIR__ . '/../config/database.php';
global $pdo;
echo "Active connected database: " . $pdo->query("SELECT DATABASE()")->fetchColumn() . PHP_EOL;
