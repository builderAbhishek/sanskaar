<?php
require_once __DIR__ . '/../admin/includes/db.php';

$timestamp = date('Ymd_His');
$backupDir = __DIR__ . '/../backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}
$backupFile = $backupDir . '/sanskaar_db_pre_final_reset_' . $timestamp . '.sql';

// Try mysqldump first
$cmd = "mysqldump -u root sanskaar_db > " . escapeshellarg($backupFile) . " 2>&1";
@exec($cmd, $out, $ret);

if ($ret !== 0 || !file_exists($backupFile) || filesize($backupFile) < 1000) {
    // If mysqldump failed or missing, use PDO exporter
    echo "mysqldump failed (code $ret). Generating backup via PDO..." . PHP_EOL;
    $fp = fopen($backupFile, 'w');
    fwrite($fp, "-- Sanskaar ERP Database Backup\n-- Generated: " . date('Y-m-d H:i:s') . "\nSET FOREIGN_KEY_CHECKS=0;\n\n");
    
    $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
        fwrite($fp, "DROP TABLE IF EXISTS `$table`;\n" . $create[1] . ";\n\n");
        
        $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rows)) {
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
        }
    }
    fwrite($fp, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($fp);
}

if (file_exists($backupFile) && filesize($backupFile) > 0) {
    echo "SUCCESS: Backup created at " . realpath($backupFile) . " (" . round(filesize($backupFile) / 1024, 2) . " KB)" . PHP_EOL;
} else {
    echo "FAILED: Backup creation failed." . PHP_EOL;
    exit(1);
}
