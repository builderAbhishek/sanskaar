<?php
require 'config/database.php';
$st = $pdo->query("SELECT id, name, school_code, created_at FROM schools");
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $s) {
    echo "School ID: {$s['id']}, Name: {$s['name']}, Code: {$s['school_code']}, Created: {$s['created_at']}\n";
}
