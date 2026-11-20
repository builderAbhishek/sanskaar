<?php
$pwd = 'Sanskaar@2026#Admin';
$pdo = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'root', $pwd);

echo "=== SANSKAAR_DB (PRODUCTION) ===" . PHP_EOL;
echo "Schools count: " . $pdo->query('SELECT COUNT(*) FROM sanskaar_db.schools')->fetchColumn() . PHP_EOL;
echo "Staff count: " . $pdo->query('SELECT COUNT(*) FROM sanskaar_db.staff_members')->fetchColumn() . PHP_EOL;
echo "Teachers count: " . $pdo->query('SELECT COUNT(*) FROM sanskaar_db.teachers')->fetchColumn() . PHP_EOL;
echo "Students count: " . $pdo->query('SELECT COUNT(*) FROM sanskaar_db.students')->fetchColumn() . PHP_EOL;
$schools = $pdo->query('SELECT id, school_code, name, status, updated_at FROM sanskaar_db.schools')->fetchAll(PDO::FETCH_ASSOC);
print_r($schools);

echo "\n=== SANSKAAR_TEST_DB (ISOLATED TEST) ===" . PHP_EOL;
echo "Schools count: " . $pdo->query('SELECT COUNT(*) FROM sanskaar_test_db.schools')->fetchColumn() . PHP_EOL;
echo "Staff count: " . $pdo->query('SELECT COUNT(*) FROM sanskaar_test_db.staff_members')->fetchColumn() . PHP_EOL;
echo "Teachers count: " . $pdo->query('SELECT COUNT(*) FROM sanskaar_test_db.teachers')->fetchColumn() . PHP_EOL;
echo "Students count: " . $pdo->query('SELECT COUNT(*) FROM sanskaar_test_db.students')->fetchColumn() . PHP_EOL;
$testSchools = $pdo->query('SELECT id, school_code, name, status FROM sanskaar_test_db.schools')->fetchAll(PDO::FETCH_ASSOC);
print_r($testSchools);
