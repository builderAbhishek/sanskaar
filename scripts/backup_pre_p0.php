<?php
// scripts/backup_pre_p0.php - Create safe backups of files and database tables before P0 changes
require_once __DIR__ . '/../config/database.php';

$backupDir = __DIR__ . '/../backup_pre_p0_fixes';
@mkdir($backupDir, 0777, true);

// 1. Backup source files
$files = [
    'student/assignments.php',
    'teacher/assignments.php',
    'admin/users.php',
    'admin/schools.php',
    'school/teachers.php',
    'school/staff.php',
    'school/admissions.php',
    'school/login.php',
    'teacher/login.php',
    'principal/login.php',
    'accountant/login.php',
    'admin/login.php',
    'student/login.php',
    'school/includes/schema.php'
];

foreach ($files as $f) {
    $src = __DIR__ . '/../' . $f;
    if (file_exists($src)) {
        $dest = $backupDir . '/' . $f;
        @mkdir(dirname($dest), 0777, true);
        copy($src, $dest);
    }
}
echo "Source files successfully backed up to $backupDir\n";

// 2. Backup database tables: admin, schools, staff_members, students, assignment_submissions
$tables = ['admin', 'schools', 'staff_members', 'students', 'assignment_submissions'];
$sqlDump = "-- Pre-P0 Database Backup (" . date('Y-m-d H:i:s') . ")\n\n";

foreach ($tables as $table) {
    try {
        $createStmt = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
        if ($createStmt && isset($createStmt['Create Table'])) {
            $sqlDump .= "DROP TABLE IF EXISTS `{$table}_backup_p0`;\n";
            $sqlDump .= str_replace("CREATE TABLE `{$table}`", "CREATE TABLE `{$table}_backup_p0`", $createStmt['Create Table']) . ";\n";
            $sqlDump .= "INSERT INTO `{$table}_backup_p0` SELECT * FROM `$table`;\n\n";
            
        try {
            $pdo->exec("DROP TABLE IF EXISTS `{$table}_backup_p0`");
            $pdo->exec("CREATE TABLE `{$table}_backup_p0` AS SELECT * FROM `$table`");
            echo "Table $table backed up to {$table}_backup_p0\n";
        } catch (Exception $e) {
            echo "Error backing up table $table: " . $e->getMessage() . "\n";
        }
        }
    } catch (Exception $e) {
        echo "Note for table $table: " . $e->getMessage() . "\n";
    }
}

file_put_contents($backupDir . '/database_backup.sql', $sqlDump);
echo "SQL dump saved to $backupDir/database_backup.sql\n";
