<?php
require_once __DIR__ . '/../admin/includes/db.php';

echo "=================================================================" . PHP_EOL;
echo " SANSKAAR ERP - COMPLETE OPERATIONAL DATABASE RESET EXECUTION    " . PHP_EOL;
echo "=================================================================" . PHP_EOL;

// 1. Verify Main Super Admin Account Exists before touching anything
$adminStmt = $pdo->prepare("SELECT id, name, email, role, status, must_change_password FROM admin WHERE email = 'admin@sanskaar.io'");
$adminStmt->execute();
$mainAdmin = $adminStmt->fetch(PDO::FETCH_ASSOC);

if (!$mainAdmin) {
    echo "FATAL ERROR: Main Super Admin 'admin@sanskaar.io' not found! Aborting reset for safety." . PHP_EOL;
    exit(1);
}

echo "Verified Main Admin: {$mainAdmin['name']} ({$mainAdmin['email']}), ID: {$mainAdmin['id']}, Role: {$mainAdmin['role']}" . PHP_EOL;

// 2. Disable Foreign Key Checks
$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
echo "Disabled foreign key checks." . PHP_EOL;

// 3. Tables to preserve
$preservedTables = ['admin', 'system_settings', 'subscription_plans'];

// Get all base tables
$allTables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);

$clearedTables = [];
foreach ($allTables as $table) {
    if (in_array($table, $preservedTables, true)) {
        continue;
    }
    
    // Clear all rows
    $pdo->exec("DELETE FROM `$table`");
    // Reset auto-increment
    try {
        $pdo->exec("ALTER TABLE `$table` AUTO_INCREMENT = 1");
    } catch (PDOException $e) {
        // Some tables might not have an auto-increment column
    }
    $clearedTables[] = $table;
}

// 4. Ensure admin table only has the single Main Super Admin
$pdo->exec("DELETE FROM admin WHERE id != {$mainAdmin['id']}");
$pdo->exec("UPDATE admin SET status = 'Active', must_change_password = 0 WHERE id = {$mainAdmin['id']}");

// 5. Re-enable Foreign Key Checks
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
echo "Re-enabled foreign key checks." . PHP_EOL;

echo PHP_EOL . "Cleared " . count($clearedTables) . " operational tables and reset AUTO_INCREMENT = 1." . PHP_EOL;
echo "=================================================================" . PHP_EOL;
echo " VERIFYING ROW COUNTS ACROSS ALL DATABASE TABLES                 " . PHP_EOL;
echo "=================================================================" . PHP_EOL;

$failedTables = [];
$summary = [];

foreach ($allTables as $table) {
    $count = (int)$pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    $summary[$table] = $count;
    
    if ($table === 'admin') {
        if ($count !== 1) {
            $failedTables[] = "admin expected 1 row, got $count";
        }
    } elseif ($table === 'system_settings') {
        if ($count !== 10) {
            $failedTables[] = "system_settings expected 10 rows, got $count";
        }
    } elseif ($table === 'subscription_plans') {
        if ($count !== 3) {
            $failedTables[] = "subscription_plans expected 3 rows, got $count";
        }
    } else {
        if ($count !== 0) {
            $failedTables[] = "$table expected 0 rows, got $count";
        }
    }
}

echo json_encode($summary, JSON_PRETTY_PRINT) . PHP_EOL;

if (empty($failedTables)) {
    echo PHP_EOL . ">>> ALL ASSERTIONS PASSED! DATABASE IS IN A CLEAN ZERO-DATA OPERATIONAL STATE. <<<" . PHP_EOL;
} else {
    echo PHP_EOL . ">>> VERIFICATION FAILURES: " . implode('; ', $failedTables) . " <<<" . PHP_EOL;
    exit(1);
}
