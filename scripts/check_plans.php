<?php
require_once __DIR__ . '/../admin/includes/db.php';
$stmt = $pdo->query("SELECT id, name, price_npr, status FROM subscription_plans");
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_PRETTY_PRINT);
