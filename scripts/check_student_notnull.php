<?php
require_once __DIR__ . '/../config/database.php';
$cols = $pdo->query("SHOW COLUMNS FROM students")->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $c) {
    if ($c['Null'] === 'NO' && $c['Default'] === null && $c['Extra'] !== 'auto_increment') {
        echo "NOT NULL without default: {$c['Field']} ({$c['Type']})\n";
    }
}
