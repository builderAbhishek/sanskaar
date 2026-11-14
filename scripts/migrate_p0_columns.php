<?php
// scripts/migrate_p0_columns.php - Safe database migration for P0 fixes
require_once __DIR__ . '/../config/database.php';

echo "Running P0 Database Schema Migrations...\n";

// 1. Add must_change_password to staff_members
try {
    $cols = $pdo->query("SHOW COLUMNS FROM staff_members LIKE 'must_change_password'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE staff_members ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER password_hash");
        echo "✓ Added 'must_change_password' column to staff_members.\n";
    } else {
        echo "- 'must_change_password' column already exists in staff_members.\n";
    }
} catch (Exception $e) {
    echo "Error updating staff_members: " . $e->getMessage() . "\n";
}

// 2. Add must_change_password to students
try {
    $cols = $pdo->query("SHOW COLUMNS FROM students LIKE 'must_change_password'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE students ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER password_hash");
        echo "✓ Added 'must_change_password' column to students.\n";
    } else {
        echo "- 'must_change_password' column already exists in students.\n";
    }
} catch (Exception $e) {
    echo "Error updating students: " . $e->getMessage() . "\n";
}

// 3. Add must_change_password to admin
try {
    $cols = $pdo->query("SHOW COLUMNS FROM admin LIKE 'must_change_password'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE admin ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER password_hash");
        echo "✓ Added 'must_change_password' column to admin.\n";
    } else {
        echo "- 'must_change_password' column already exists in admin.\n";
    }
} catch (Exception $e) {
    echo "Error updating admin: " . $e->getMessage() . "\n";
}

// 4. Add original_filename to assignment_submissions (for safe download header)
try {
    $cols = $pdo->query("SHOW COLUMNS FROM assignment_submissions LIKE 'original_filename'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE assignment_submissions ADD COLUMN original_filename VARCHAR(255) DEFAULT NULL AFTER file_path");
        echo "✓ Added 'original_filename' column to assignment_submissions.\n";
    } else {
        echo "- 'original_filename' column already exists in assignment_submissions.\n";
    }
} catch (Exception $e) {
    echo "Error updating assignment_submissions: " . $e->getMessage() . "\n";
}

echo "Database migration complete.\n";
