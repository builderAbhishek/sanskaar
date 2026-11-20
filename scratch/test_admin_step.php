<?php
require_once __DIR__ . '/bootstrap_test_db.php';
require_once __DIR__ . '/../config/database.php';
global $pdo;

echo "activity_logs columns:\n";
foreach ($pdo->query("DESCRIBE activity_logs")->fetchAll(PDO::FETCH_ASSOC) as $c) {
    echo "  " . $c['Field'] . "\n";
}

$user = $pdo->query("SELECT * FROM admin WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
unset($user['password_hash']);
echo "\nAdmin row:\n";
print_r($user);
