<?php
require 'config/database.php';
$st = $pdo->query("DESCRIBE students");
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $c) {
    if ($c['Null'] === 'NO' && $c['Default'] === null && $c['Extra'] !== 'auto_increment') {
        echo "REQUIRED: " . $c["Field"] . " (" . $c["Type"] . ")\n";
    }
}
