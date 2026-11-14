<?php
require_once __DIR__ . '/../admin/includes/db.php';
$stmt = $pdo->query("SHOW TABLE STATUS WHERE Name IN ('schools', 'students', 'staff_members', 'payments')");
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $r['Name'] . ' AUTO_INCREMENT: ' . ($r['Auto_increment'] ?? 'N/A') . PHP_EOL;
}
