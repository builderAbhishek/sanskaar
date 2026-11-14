<?php
require_once __DIR__ . '/../admin/includes/db.php';
try {
    $stmt = $pdo->prepare("SELECT * FROM schools WHERE name LIKE :search OR school_code LIKE :search");
    $stmt->execute([':search' => '%test%']);
    echo "Success! Count: " . count($stmt->fetchAll()) . PHP_EOL;
} catch (PDOException $e) {
    echo "PDO Error: " . $e->getMessage() . PHP_EOL;
}
