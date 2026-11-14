<?php
require_once __DIR__ . '/../admin/includes/db.php';
$rows = $pdo->query('SELECT setting_key, setting_value, category FROM system_settings')->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($rows, JSON_PRETTY_PRINT);
