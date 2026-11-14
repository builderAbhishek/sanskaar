<?php
/**
 * scripts/create_db_backup.php
 * Generates a complete, comprehensive SQL dump of sanskaar_db including schema and data.
 */

require_once __DIR__ . '/../config/database.php';

$timestamp = date('Ymd_His');
$backupDir = __DIR__ . '/../backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

$primaryBackupPath = $backupDir . '/sanskaar_db_backup_' . $timestamp . '.sql';
$secondaryBackupPath = 'C:/Users/kkuma/.gemini/antigravity/brain/01f0b0d8-aeaa-4fb5-a911-b537cc1069c5/sanskaar_db_backup_' . $timestamp . '.sql';

echo "=== INITIATING COMPLETE DATABASE BACKUP ===\n";
echo "Target 1: $primaryBackupPath\n";
echo "Target 2: $secondaryBackupPath\n\n";

$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

$sqlHeader = "-- ============================================================\n";
$sqlHeader .= "-- Sanskaar ERP Complete Database Backup\n";
$sqlHeader .= "-- Generated At: " . date('Y-m-d H:i:s') . "\n";
$sqlHeader .= "-- Database: sanskaar_db\n";
$sqlHeader .= "-- Total Tables: " . count($tables) . "\n";
$sqlHeader .= "-- ============================================================\n\n";
$sqlHeader .= "SET FOREIGN_KEY_CHECKS = 0;\n";
$sqlHeader .= "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n";
$sqlHeader .= "SET time_zone = '+00:00';\n\n";

$fp = fopen($primaryBackupPath, 'wb');
if (!$fp) {
    die("Failed to open $primaryBackupPath for writing.\n");
}
fwrite($fp, $sqlHeader);

$totalExportedRows = 0;

foreach ($tables as $table) {
    echo "Backing up table: $table ... ";
    fwrite($fp, "\n-- ------------------------------------------------------------\n");
    fwrite($fp, "-- Table structure for `$table`\n");
    fwrite($fp, "-- ------------------------------------------------------------\n");
    
    // Structure
    $createTable = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
    $createSql = $createTable['Create Table'] ?? '';
    fwrite($fp, "DROP TABLE IF EXISTS `$table`;\n");
    fwrite($fp, $createSql . ";\n\n");

    // Data
    $rowCount = (int)$pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    if ($rowCount > 0) {
        fwrite($fp, "-- Dumping data for table `$table` ($rowCount rows)\n");
        fwrite($fp, "LOCK TABLES `$table` WRITE;\n");

        $stmt = $pdo->query("SELECT * FROM `$table`");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $cols = array_map(function($c) { return "`" . str_replace("`", "``", $c) . "`"; }, array_keys($row));
            $vals = array_map(function($v) use ($pdo) {
                if ($v === null) return 'NULL';
                return $pdo->quote($v);
            }, array_values($row));

            $insertSql = "INSERT INTO `$table` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
            fwrite($fp, $insertSql);
            $totalExportedRows++;
        }
        fwrite($fp, "UNLOCK TABLES;\n\n");
    }
    echo "Done ($rowCount rows).\n";
}

fwrite($fp, "SET FOREIGN_KEY_CHECKS = 1;\n");
fwrite($fp, "\n-- Backup completed at " . date('Y-m-d H:i:s') . "\n");
fclose($fp);

// Copy to secondary target
copy($primaryBackupPath, $secondaryBackupPath);

$fileSize = filesize($primaryBackupPath);
echo "\n=== BACKUP SUMMARY ===\n";
echo "Tables Exported: " . count($tables) . "\n";
echo "Total Rows Exported: $totalExportedRows\n";
echo "Primary File Size: " . number_format($fileSize / 1024, 2) . " KB\n";
echo "Primary Path: $primaryBackupPath\n";
echo "Secondary Path: $secondaryBackupPath\n";
echo "Backup Status: SUCCESS\n";
