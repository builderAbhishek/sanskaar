<?php
$pwd = 'Sanskaar@2026#Admin';
$pdo = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'root', $pwd);

$tables = $pdo->query("SHOW TABLES FROM sanskaar_db")->fetchAll(PDO::FETCH_COLUMN);
echo "Total tables in sanskaar_db: " . count($tables) . PHP_EOL;

$testTables = $pdo->query("SHOW TABLES FROM sanskaar_test_db")->fetchAll(PDO::FETCH_COLUMN);
echo "Total tables in sanskaar_test_db: " . count($testTables) . PHP_EOL;

// Check users / staff tables
$userTables = ['users', 'school_staff', 'staff', 'teachers', 'students', 'admins'];
foreach ($userTables as $t) {
    if (in_array($t, $tables)) {
        $cProd = $pdo->query("SELECT COUNT(*) FROM sanskaar_db.$t")->fetchColumn();
        $cTest = $pdo->query("SELECT COUNT(*) FROM sanskaar_test_db.$t")->fetchColumn();
        echo "Table $t: prod=$cProd, test=$cTest\n";
    }
}
