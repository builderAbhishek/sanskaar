<?php
require_once __DIR__ . '/../config/database.php';
$cols = $pdo->query("SHOW COLUMNS FROM fee_payments")->fetchAll();
echo "=== fee_payments ===\n";
foreach ($cols as $c) {
    echo "  " . $c['Field'] . " (" . $c['Type'] . ")\n";
}
$cols2 = $pdo->query("SHOW COLUMNS FROM fee_invoice_items")->fetchAll();
echo "=== fee_invoice_items ===\n";
foreach ($cols2 as $c) {
    echo "  " . $c['Field'] . " (" . $c['Type'] . ")\n";
}
