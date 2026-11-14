<?php
require_once __DIR__ . '/../admin/includes/db.php';
$stmt = $pdo->query("SELECT id, name, email, role, status, must_change_password FROM admin");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($rows, JSON_PRETTY_PRINT);
