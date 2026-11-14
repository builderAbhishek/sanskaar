<?php
// scripts/migrate_p1_schemas.php - Database schema reconciliation for P1
require_once __DIR__ . '/../config/database.php';

echo ">>> Applying P1 Database Migrations <<<\n\n";

try {
    // -------------------------------------------------------------
    // 1. Reconcile school_certificates schema
    // -------------------------------------------------------------
    echo "1. Harmonizing school_certificates table...\n";

    // Modify cert_type from ENUM to VARCHAR(150) to support all certificate categories
    $pdo->exec("ALTER TABLE school_certificates MODIFY COLUMN cert_type VARCHAR(150) NOT NULL DEFAULT 'Character Certificate'");

    // Add certificate_type column if missing
    $col = $pdo->query("SHOW COLUMNS FROM school_certificates LIKE 'certificate_type'")->fetchAll();
    if (empty($col)) {
        $pdo->exec("ALTER TABLE school_certificates ADD COLUMN certificate_type VARCHAR(150) DEFAULT NULL AFTER cert_type");
        echo "   + Added column certificate_type\n";
    }

    // Add purpose column if missing
    $col = $pdo->query("SHOW COLUMNS FROM school_certificates LIKE 'purpose'")->fetchAll();
    if (empty($col)) {
        $pdo->exec("ALTER TABLE school_certificates ADD COLUMN purpose VARCHAR(255) DEFAULT NULL AFTER certificate_type");
        echo "   + Added column purpose\n";
    }

    // Add conduct column if missing
    $col = $pdo->query("SHOW COLUMNS FROM school_certificates LIKE 'conduct'")->fetchAll();
    if (empty($col)) {
        $pdo->exec("ALTER TABLE school_certificates ADD COLUMN conduct VARCHAR(100) DEFAULT 'Good Moral Character' AFTER issue_date");
        echo "   + Added column conduct\n";
    }

    // Modify status ENUM to include 'Pending', 'Approved', 'Rejected', 'Revoked', 'Issued'
    $pdo->exec("ALTER TABLE school_certificates MODIFY COLUMN status ENUM('Issued', 'Pending', 'Approved', 'Rejected', 'Revoked') DEFAULT 'Pending'");
    echo "   + Updated status enum with Pending/Approved/Rejected/Revoked/Issued\n";

    // Sync certificate_type = cert_type for existing records
    $pdo->exec("UPDATE school_certificates SET certificate_type = cert_type WHERE certificate_type IS NULL");

    // Sync records from student_certificates into school_certificates if missing
    $stCerts = $pdo->query("SELECT * FROM student_certificates")->fetchAll(PDO::FETCH_ASSOC);
    $insertedCount = 0;
    foreach ($stCerts as $sc) {
        $check = $pdo->prepare("SELECT id FROM school_certificates WHERE school_id = ? AND cert_no = ? LIMIT 1");
        $check->execute([$sc['school_id'], $sc['certificate_no']]);
        if (!$check->fetch()) {
            $ins = $pdo->prepare("
                INSERT INTO school_certificates (school_id, student_id, cert_no, cert_type, certificate_type, issue_date, conduct, remarks, issued_by, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Principal Dr. Ram Thapa', 'Issued', ?)
            ");
            $ins->execute([
                $sc['school_id'],
                $sc['student_id'],
                $sc['certificate_no'],
                $sc['certificate_type'],
                $sc['certificate_type'],
                $sc['issue_date'],
                $sc['conduct'] ?? 'Good Moral Character',
                $sc['remarks'] ?? 'Issued by Principal Office',
                $sc['created_at'] ?? date('Y-m-d H:i:s')
            ]);
            $insertedCount++;
        }
    }
    echo "   + Synchronized $insertedCount records from student_certificates into school_certificates.\n";

    // -------------------------------------------------------------
    // 2. Synchronize school_sms_logs schema
    // -------------------------------------------------------------
    echo "\n2. Harmonizing school_sms_logs table...\n";

    // Add sent_by_role column if missing
    $col = $pdo->query("SHOW COLUMNS FROM school_sms_logs LIKE 'sent_by_role'")->fetchAll();
    if (empty($col)) {
        $pdo->exec("ALTER TABLE school_sms_logs ADD COLUMN sent_by_role VARCHAR(50) DEFAULT 'School Manager' AFTER sms_gateway");
        echo "   + Added column sent_by_role\n";
    }

    // Add sender_name column if missing
    $col = $pdo->query("SHOW COLUMNS FROM school_sms_logs LIKE 'sender_name'")->fetchAll();
    if (empty($col)) {
        $pdo->exec("ALTER TABLE school_sms_logs ADD COLUMN sender_name VARCHAR(150) DEFAULT NULL AFTER sent_by_role");
        echo "   + Added column sender_name\n";
    }

    // Add student_id column if missing
    $col = $pdo->query("SHOW COLUMNS FROM school_sms_logs LIKE 'student_id'")->fetchAll();
    if (empty($col)) {
        $pdo->exec("ALTER TABLE school_sms_logs ADD COLUMN student_id INT DEFAULT NULL AFTER school_id");
        echo "   + Added column student_id\n";
    }

    echo "\n>>> P1 Migrations successfully applied! <<<\n";

} catch (Exception $e) {
    echo "\n[ERROR] Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
