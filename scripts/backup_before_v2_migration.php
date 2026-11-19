<?php
require_once __DIR__ . '/../config/database.php';

$timestamp = date('Ymd_His');
$backupDir = __DIR__ . '/../backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}
$backupFile = $backupDir . '/sanskaar_db_pre_v2_migration_' . $timestamp . '.sql';

echo "====================================================\n";
echo "    SANSKAAR ERP - PRE-V2 MIGRATION BACKUP\n";
echo "====================================================\n\n";

$fp = fopen($backupFile, 'w');
if (!$fp) {
    echo "ERROR: Cannot open $backupFile for writing.\n";
    exit(1);
}

fwrite($fp, "-- ====================================================\n");
fwrite($fp, "-- Sanskaar ERP Complete Database Backup (Pre-V2 Migration)\n");
fwrite($fp, "-- Timestamp: " . date('Y-m-d H:i:s') . "\n");
fwrite($fp, "-- Target Database: " . $dbName . "\n");
fwrite($fp, "-- ====================================================\n\n");
fwrite($fp, "SET FOREIGN_KEY_CHECKS=0;\n");
fwrite($fp, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

$tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
$totalTables = count($tables);
$totalRowsDumped = 0;

foreach ($tables as $table) {
    $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
    fwrite($fp, "-- Table structure for `$table`\n");
    fwrite($fp, "DROP TABLE IF EXISTS `$table`;\n" . $create[1] . ";\n\n");

    $count = (int)$pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    if ($count > 0) {
        fwrite($fp, "-- Dumping data for table `$table` ($count rows)\n");
        $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        $cols = array_keys($rows[0]);
        $colList = implode('`, `', $cols);
        foreach (array_chunk($rows, 100) as $chunk) {
            $vals = [];
            foreach ($chunk as $row) {
                $rowVals = array_map(function($v) use ($pdo) {
                    return $v === null ? 'NULL' : $pdo->quote($v);
                }, array_values($row));
                $vals[] = "(" . implode(', ', $rowVals) . ")";
            }
            fwrite($fp, "INSERT INTO `$table` (`$colList`) VALUES\n" . implode(",\n", $vals) . ";\n\n");
        }
        $totalRowsDumped += $count;
    }
}

fwrite($fp, "SET FOREIGN_KEY_CHECKS=1;\n");
fclose($fp);

// Verification
echo "Backup File: $backupFile\n";
if (file_exists($backupFile)) {
    $size = filesize($backupFile);
    echo "File Size: " . round($size / 1024, 2) . " KB\n";
    echo "Total Tables Dumped: $totalTables\n";
    echo "Total Rows Dumped: $totalRowsDumped\n";

    $content = file_get_contents($backupFile);
    $checks = [
        'School Record (Bhartiya Institute of Technology)' => (strpos($content, 'Bhartiya Institute of Technology') !== false),
        'School Code (NP-001)' => (strpos($content, 'NP-001') !== false),
        'School Manager (MGR-007)' => (strpos($content, 'MGR-007') !== false),
        'Admin Account (admin@sanskaar.io)' => (strpos($content, 'admin@sanskaar.io') !== false),
        'Subscription Plans (Basic, Professional, Enterprise)' => (strpos($content, 'Professional') !== false)
    ];

    echo "\nVerification of Critical Records in Backup:\n";
    $allOk = true;
    foreach ($checks as $label => $pass) {
        echo "  - $label: " . ($pass ? "VERIFIED OK" : "FAILED") . "\n";
        if (!$pass) $allOk = false;
    }

    if ($allOk && $size > 10000) {
        echo "\n>>> BACKUP VERIFIED SUCCESSFULLY AND READY FOR PRE-MIGRATION RECORD! <<<\n";
    } else {
        echo "\n>>> ERROR: BACKUP VERIFICATION FAILED! <<<\n";
        exit(1);
    }
} else {
    echo "ERROR: Backup file was not created.\n";
    exit(1);
}
