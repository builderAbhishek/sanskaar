<?php
require_once __DIR__ . '/../config/database.php';

echo "=== school_certificates ===\n";
print_r($pdo->query('SELECT * FROM school_certificates')->fetchAll(PDO::FETCH_ASSOC));

echo "=== student_certificates ===\n";
print_r($pdo->query('SELECT * FROM student_certificates')->fetchAll(PDO::FETCH_ASSOC));
