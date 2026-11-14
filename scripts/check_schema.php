<?php
require_once __DIR__ . '/../admin/includes/db.php';

$tables = ['schools', 'students', 'staff_members', 'payments', 'subscription_plans', 'system_settings'];
foreach ($tables as $t) {
    echo "=== TABLE: $t ===" . PHP_EOL;
    try {
        $stmt = $pdo->query("DESCRIBE $t");
        $cols = [];
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $cols[] = $r['Field'] . ' (' . $r['Type'] . ')';
        }
        echo implode(', ', $cols) . PHP_EOL . PHP_EOL;
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage() . PHP_EOL;
    }
}
