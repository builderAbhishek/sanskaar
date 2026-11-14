<?php
require 'config/database.php';
$st = $pdo->query("DESCRIBE payments");
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $c) {
    echo $c["Field"] . " (" . $c["Type"] . ")\n";
}
