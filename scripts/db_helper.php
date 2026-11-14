<?php
require_once __DIR__ . '/../config/database.php';

$action = $argv[1] ?? '';

if ($action === 'insert') {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("
        INSERT INTO schools (name, school_code, address, city, province, phone, email, plan_tier, monthly_billing, monthly_billing_npr, status, created_at)
        VALUES ('Apex Academy Kathmandu', 'SCH-TEST-999', 'Baneshwor', 'Kathmandu', 'Bagmati', '9841000000', 'apex@test.com', 'Enterprise', 15000, 15000, 'Active', NOW())
    ");
    $stmt->execute();
    $schoolId = $pdo->lastInsertId();

    $stmt2 = $pdo->prepare("
        INSERT INTO students (school_id, student_code, roll_no, name, class_id, admission_no, gender, status, created_at)
        VALUES (?, 'STU-99901', '1', 'Rohan Sharma', 1, 'ADM-99901', 'Male', 'Active', NOW())
    ");
    $stmt2->execute([$schoolId]);

    $stmt3 = $pdo->prepare("
        INSERT INTO payments (school_id, amount, gateway, status, reference_no, payment_date, created_at)
        VALUES (?, 15000, 'Khalti', 'Completed', 'TXN-TEST-999', NOW(), NOW())
    ");
    $stmt3->execute([$schoolId]);
    $pdo->commit();

    echo json_encode(['success' => true, 'school_id' => $schoolId]);
} elseif ($action === 'clean') {
    $schoolId = $argv[2] ?? 0;
    if ($schoolId) {
        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM payments WHERE school_id = ?")->execute([$schoolId]);
        $pdo->prepare("DELETE FROM students WHERE school_id = ?")->execute([$schoolId]);
        $pdo->prepare("DELETE FROM schools WHERE id = ?")->execute([$schoolId]);
        $pdo->commit();
    } else {
        $pdo->prepare("DELETE FROM payments WHERE reference_no = 'TXN-TEST-999'")->execute();
        $pdo->prepare("DELETE FROM students WHERE admission_no = 'ADM-99901'")->execute();
        $pdo->prepare("DELETE FROM schools WHERE school_code = 'SCH-TEST-999'")->execute();
    }
    echo json_encode(['success' => true]);
}
