<?php
require_once __DIR__ . '/../config/database.php';

$tables = ['schools', 'students', 'teachers', 'accountants', 'principals', 'school_managers', 'payments', 'fee_structures', 'fee_collections', 'attendance_student'];
foreach ($tables as $t) {
    try {
        $st = $pdo->query("SELECT COUNT(*) as c FROM `{$t}`");
        $cnt = $st->fetch()['c'];
        echo "Table {$t}: {$cnt} records\n";
    } catch (Exception $e) {
        echo "Table {$t}: not found or error ({$e->getMessage()})\n";
    }
}

$stAdmin = $pdo->query("SELECT id, name, email, role, status FROM admin");
$admins = $stAdmin->fetchAll();
echo "Admin records (" . count($admins) . "):\n";
foreach ($admins as $a) {
    echo " - ID: {$a['id']}, Name: {$a['name']}, Email: {$a['email']}, Role: {$a['role']}, Status: {$a['status']}\n";
}
