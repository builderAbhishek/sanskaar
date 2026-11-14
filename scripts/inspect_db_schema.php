<?php
/**
 * scripts/inspect_db_schema.php
 * Comprehensive inspection of sanskaar_db schema, tables, row counts, foreign keys, and admin records.
 */

require_once __DIR__ . '/../config/database.php';

echo "=== SANSKAAR ERP DATABASE SCHEMA & DATA INSPECTION ===\n\n";

// 1. Get all tables
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "Total Tables: " . count($tables) . "\n\n";

$tableData = [];
$totalRows = 0;

foreach ($tables as $t) {
    try {
        $count = (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        $totalRows += $count;
        $tableData[$t] = $count;
    } catch (\Throwable $e) {
        $tableData[$t] = "Error: " . $e->getMessage();
    }
}

echo "TABLE SUMMARY (Table Name => Row Count):\n";
echo str_repeat('-', 55) . "\n";
foreach ($tableData as $t => $cnt) {
    printf("%-35s : %s\n", $t, $cnt);
}
echo str_repeat('-', 55) . "\n";
echo "Total Records across all tables: $totalRows\n\n";

// 2. Foreign Key Constraints
echo "FOREIGN KEY CONSTRAINTS:\n";
echo str_repeat('-', 80) . "\n";
$fkQuery = "
    SELECT 
        TABLE_NAME, 
        COLUMN_NAME, 
        CONSTRAINT_NAME, 
        REFERENCED_TABLE_NAME, 
        REFERENCED_COLUMN_NAME
    FROM 
        INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE 
        TABLE_SCHEMA = 'sanskaar_db' 
        AND REFERENCED_TABLE_NAME IS NOT NULL
    ORDER BY 
        TABLE_NAME, COLUMN_NAME;
";
$fks = $pdo->query($fkQuery)->fetchAll(PDO::FETCH_ASSOC);
if (empty($fks)) {
    echo "No formal foreign key constraints detected in INFORMATION_SCHEMA.\n";
} else {
    foreach ($fks as $fk) {
        printf("%s.%s -> %s.%s (Constraint: %s)\n", 
            $fk['TABLE_NAME'], $fk['COLUMN_NAME'], 
            $fk['REFERENCED_TABLE_NAME'], $fk['REFERENCED_COLUMN_NAME'], 
            $fk['CONSTRAINT_NAME']
        );
    }
}
echo "\n";

// 3. Inspect Admin Accounts
echo "ADMIN TABLE RECORDS:\n";
echo str_repeat('-', 60) . "\n";
try {
    $admins = $pdo->query("SELECT id, username, email, full_name, role, status, must_change_password, created_at FROM admin")->fetchAll(PDO::FETCH_ASSOC);
    print_r($admins);
} catch (\Throwable $e) {
    echo "Error querying admin table: " . $e->getMessage() . "\n";
}

// 4. Inspect Schools
echo "\nSCHOOLS TABLE RECORDS:\n";
echo str_repeat('-', 60) . "\n";
try {
    $schools = $pdo->query("SELECT id, code, school_name, email, phone, status FROM schools")->fetchAll(PDO::FETCH_ASSOC);
    print_r($schools);
} catch (\Throwable $e) {
    echo "Error querying schools table: " . $e->getMessage() . "\n";
}

// 5. Inspect Settings/System Tables
echo "\nSYSTEM / CONFIGURATION TABLES:\n";
echo str_repeat('-', 60) . "\n";
$configTables = ['system_settings', 'roles', 'permissions', 'role_permissions', 'languages'];
foreach ($configTables as $ct) {
    if (in_array($ct, $tables)) {
        echo "Table: $ct (Count: {$tableData[$ct]})\n";
        $rows = $pdo->query("SELECT * FROM `$ct` LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
        print_r($rows);
    }
}
