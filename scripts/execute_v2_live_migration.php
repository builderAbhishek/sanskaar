<?php
/**
 * SANSKAAR ERP — LIVE DATABASE V2 MIGRATION SCRIPT
 * Non-destructive, incremental, in-place migration for sanskaar_db
 */
require_once __DIR__ . '/../config/database.php';

echo "====================================================\n";
echo "   SANSKAAR ERP - LIVE DATABASE V2 MIGRATION EXECUTION\n";
echo "====================================================\n\n";

$log = [];
function record_log($msg) {
    global $log;
    $entry = "[" . date('Y-m-d H:i:s') . "] " . $msg;
    $log[] = $entry;
    echo $entry . "\n";
}

try {
    record_log("Connecting to database: $dbName");

    // -------------------------------------------------------------------------
    // STEP 1: CREATE ROLE-SPECIFIC TABLES (V2 IDENTITY FOUNDATION)
    // -------------------------------------------------------------------------
    record_log("--- STEP 1: Creating role-specific identity tables ---");

    // 1.1 managers
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS managers (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            school_id BIGINT UNSIGNED NOT NULL,
            employee_code VARCHAR(50) NOT NULL,
            name VARCHAR(150) NOT NULL,
            login_id VARCHAR(190) NOT NULL,
            email VARCHAR(190) DEFAULT NULL,
            password_hash VARCHAR(255) NOT NULL,
            must_change_password TINYINT(1) NOT NULL DEFAULT 1,
            phone VARCHAR(30) DEFAULT NULL,
            designation VARCHAR(100) DEFAULT NULL,
            status ENUM('ACTIVE','INACTIVE','SUSPENDED','ON_LEAVE') NOT NULL DEFAULT 'ACTIVE',
            joining_date DATE DEFAULT NULL,
            photo_path VARCHAR(500) DEFAULT NULL,
            last_login_at DATETIME DEFAULT NULL,
            password_changed_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_managers_school_id (school_id, id),
            UNIQUE KEY uq_managers_code (school_id, employee_code),
            UNIQUE KEY uq_managers_login (school_id, login_id),
            UNIQUE KEY uq_managers_email (school_id, email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    record_log("Table `managers` created / verified.");

    // 1.2 principals
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS principals (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            school_id BIGINT UNSIGNED NOT NULL,
            employee_code VARCHAR(50) NOT NULL,
            name VARCHAR(150) NOT NULL,
            login_id VARCHAR(190) NOT NULL,
            email VARCHAR(190) DEFAULT NULL,
            password_hash VARCHAR(255) NOT NULL,
            must_change_password TINYINT(1) NOT NULL DEFAULT 1,
            phone VARCHAR(30) DEFAULT NULL,
            designation VARCHAR(100) DEFAULT NULL,
            status ENUM('ACTIVE','INACTIVE','SUSPENDED','ON_LEAVE') NOT NULL DEFAULT 'ACTIVE',
            joining_date DATE DEFAULT NULL,
            photo_path VARCHAR(500) DEFAULT NULL,
            last_login_at DATETIME DEFAULT NULL,
            password_changed_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_principals_school_id (school_id, id),
            UNIQUE KEY uq_principals_code (school_id, employee_code),
            UNIQUE KEY uq_principals_login (school_id, login_id),
            UNIQUE KEY uq_principals_email (school_id, email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    record_log("Table `principals` created / verified.");

    // 1.3 teachers
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS teachers (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            school_id BIGINT UNSIGNED NOT NULL,
            employee_code VARCHAR(50) NOT NULL,
            name VARCHAR(150) NOT NULL,
            login_id VARCHAR(190) NOT NULL,
            email VARCHAR(190) DEFAULT NULL,
            password_hash VARCHAR(255) NOT NULL,
            must_change_password TINYINT(1) NOT NULL DEFAULT 1,
            phone VARCHAR(30) DEFAULT NULL,
            designation VARCHAR(100) DEFAULT NULL,
            qualification VARCHAR(255) DEFAULT NULL,
            department VARCHAR(100) DEFAULT NULL,
            experience_years DECIMAL(4,1) DEFAULT NULL,
            status ENUM('ACTIVE','INACTIVE','SUSPENDED','ON_LEAVE') NOT NULL DEFAULT 'ACTIVE',
            joining_date DATE DEFAULT NULL,
            photo_path VARCHAR(500) DEFAULT NULL,
            last_login_at DATETIME DEFAULT NULL,
            password_changed_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_teachers_school_id (school_id, id),
            UNIQUE KEY uq_teachers_code (school_id, employee_code),
            UNIQUE KEY uq_teachers_login (school_id, login_id),
            UNIQUE KEY uq_teachers_email (school_id, email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    record_log("Table `teachers` created / verified.");

    // 1.4 accountants
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS accountants (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            school_id BIGINT UNSIGNED NOT NULL,
            employee_code VARCHAR(50) NOT NULL,
            name VARCHAR(150) NOT NULL,
            login_id VARCHAR(190) NOT NULL,
            email VARCHAR(190) DEFAULT NULL,
            password_hash VARCHAR(255) NOT NULL,
            must_change_password TINYINT(1) NOT NULL DEFAULT 1,
            phone VARCHAR(30) DEFAULT NULL,
            designation VARCHAR(100) DEFAULT NULL,
            status ENUM('ACTIVE','INACTIVE','SUSPENDED','ON_LEAVE') NOT NULL DEFAULT 'ACTIVE',
            joining_date DATE DEFAULT NULL,
            photo_path VARCHAR(500) DEFAULT NULL,
            last_login_at DATETIME DEFAULT NULL,
            password_changed_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_accountants_school_id (school_id, id),
            UNIQUE KEY uq_accountants_code (school_id, employee_code),
            UNIQUE KEY uq_accountants_login (school_id, login_id),
            UNIQUE KEY uq_accountants_email (school_id, email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    record_log("Table `accountants` created / verified.");

    // 1.5 staff (Non-login personnel: Staff & Clerk)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS staff (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            school_id BIGINT UNSIGNED NOT NULL,
            employee_code VARCHAR(50) NOT NULL,
            staff_type ENUM('STAFF','CLERK') NOT NULL,
            name VARCHAR(150) NOT NULL,
            phone VARCHAR(30) DEFAULT NULL,
            email VARCHAR(190) DEFAULT NULL,
            designation VARCHAR(100) DEFAULT NULL,
            department VARCHAR(100) DEFAULT NULL,
            qualification VARCHAR(255) DEFAULT NULL,
            joining_date DATE DEFAULT NULL,
            salary_amount DECIMAL(12,2) DEFAULT NULL,
            status ENUM('ACTIVE','INACTIVE','ON_LEAVE','RESIGNED') NOT NULL DEFAULT 'ACTIVE',
            photo_path VARCHAR(500) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_staff_school_id (school_id, id),
            UNIQUE KEY uq_staff_code (school_id, employee_code),
            KEY idx_staff_type_status (school_id, staff_type, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    record_log("Table `staff` (Non-login) created / verified.");

    // 1.6 fee_invoice_items
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fee_invoice_items (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            school_id BIGINT UNSIGNED NOT NULL,
            invoice_id BIGINT UNSIGNED NOT NULL,
            fee_head VARCHAR(100) NOT NULL,
            description VARCHAR(255) DEFAULT NULL,
            quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
            unit_amount DECIMAL(14,2) NOT NULL,
            line_amount DECIMAL(14,2) NOT NULL,
            PRIMARY KEY (id),
            KEY idx_invoice_items (school_id, invoice_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    record_log("Table `fee_invoice_items` created / verified.");

    // 1.7 fee_payments
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fee_payments (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            school_id BIGINT UNSIGNED NOT NULL,
            invoice_id BIGINT UNSIGNED NOT NULL,
            receipt_no VARCHAR(60) NOT NULL,
            payment_date DATETIME NOT NULL,
            amount DECIMAL(14,2) NOT NULL,
            currency_code CHAR(3) NOT NULL,
            payment_method VARCHAR(40) NOT NULL,
            transaction_ref VARCHAR(120) DEFAULT NULL,
            received_by_accountant_id BIGINT UNSIGNED DEFAULT NULL,
            status ENUM('SUCCESS','PENDING','FAILED','REFUNDED') NOT NULL DEFAULT 'SUCCESS',
            PRIMARY KEY (id),
            UNIQUE KEY uq_receipt_no (school_id, receipt_no),
            KEY idx_fee_payment_invoice_date (school_id, invoice_id, payment_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    record_log("Table `fee_payments` created / verified.");

    // -------------------------------------------------------------------------
    // STEP 2: MIGRATE EXISTING DATA FROM staff_members
    // -------------------------------------------------------------------------
    record_log("--- STEP 2: Migrating existing records from staff_members ---");
    
    // Check if staff_members exists and has rows
    $smRows = $pdo->query("SELECT * FROM staff_members")->fetchAll(PDO::FETCH_ASSOC);
    record_log("Found " . count($smRows) . " records in legacy `staff_members`.");

    foreach ($smRows as $row) {
        $role = $row['role'];
        $empCode = $row['staff_code'];
        $email = $row['email'];
        $loginId = !empty($row['email']) ? $row['email'] : $empCode;
        $status = strtoupper($row['status']) === 'ACTIVE' ? 'ACTIVE' : (strtoupper($row['status']) === 'INACTIVE' ? 'INACTIVE' : 'ON_LEAVE');

        if ($role === 'School_Manager') {
            $stmt = $pdo->prepare("
                INSERT INTO managers (
                    id, school_id, employee_code, name, login_id, email, password_hash,
                    must_change_password, phone, designation, status, joining_date, photo_path, created_at, updated_at
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, NULL, ?, ?, NOW()
                ) ON DUPLICATE KEY UPDATE
                    name = VALUES(name),
                    password_hash = VALUES(password_hash),
                    login_id = VALUES(login_id),
                    email = VALUES(email),
                    status = VALUES(status)
            ");
            $stmt->execute([
                $row['id'], $row['school_id'], $empCode, $row['name'], $loginId, $email, $row['password_hash'],
                $row['must_change_password'], $row['phone'], $row['designation'], $status, $row['photo'], $row['created_at']
            ]);
            record_log("Migrated School Manager (ID {$row['id']}, Code {$empCode}, Name '{$row['name']}') into `managers` table.");
        } elseif ($role === 'Principal') {
            $stmt = $pdo->prepare("
                INSERT INTO principals (
                    id, school_id, employee_code, name, login_id, email, password_hash,
                    must_change_password, phone, designation, status, joining_date, photo_path, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE name=VALUES(name)
            ");
            $stmt->execute([
                $row['id'], $row['school_id'], $empCode, $row['name'], $loginId, $email, $row['password_hash'],
                $row['must_change_password'], $row['phone'], $row['designation'], $status, $row['photo'], $row['created_at']
            ]);
            record_log("Migrated Principal (ID {$row['id']}) into `principals` table.");
        } elseif ($role === 'Teacher') {
            $stmt = $pdo->prepare("
                INSERT INTO teachers (
                    id, school_id, employee_code, name, login_id, email, password_hash,
                    must_change_password, phone, designation, qualification, department, experience_years,
                    status, joining_date, photo_path, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE name=VALUES(name)
            ");
            $exp = (float)filter_var($row['experience'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
            $stmt->execute([
                $row['id'], $row['school_id'], $empCode, $row['name'], $loginId, $email, $row['password_hash'],
                $row['must_change_password'], $row['phone'], $row['designation'], $row['qualification'], $row['department'], $exp,
                $status, $row['photo'], $row['created_at']
            ]);
            record_log("Migrated Teacher (ID {$row['id']}) into `teachers` table.");
        } elseif ($role === 'Accountant') {
            $stmt = $pdo->prepare("
                INSERT INTO accountants (
                    id, school_id, employee_code, name, login_id, email, password_hash,
                    must_change_password, phone, designation, status, joining_date, photo_path, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE name=VALUES(name)
            ");
            $stmt->execute([
                $row['id'], $row['school_id'], $empCode, $row['name'], $loginId, $email, $row['password_hash'],
                $row['must_change_password'], $row['phone'], $row['designation'], $status, $row['photo'], $row['created_at']
            ]);
            record_log("Migrated Accountant (ID {$row['id']}) into `accountants` table.");
        } elseif ($role === 'Staff' || $role === 'Clerk') {
            $staffType = ($role === 'Clerk') ? 'CLERK' : 'STAFF';
            $stmt = $pdo->prepare("
                INSERT INTO staff (
                    id, school_id, employee_code, staff_type, name, phone, email, designation,
                    department, qualification, joining_date, salary_amount, status, photo_path, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE name=VALUES(name)
            ");
            $stmt->execute([
                $row['id'], $row['school_id'], $empCode, $staffType, $row['name'], $row['phone'], $email, $row['designation'],
                $row['department'], $row['qualification'], $row['salary'], $status, $row['photo'], $row['created_at']
            ]);
            record_log("Migrated $staffType (ID {$row['id']}) into `staff` table.");
        }
    }

    // -------------------------------------------------------------------------
    // STEP 3: SAFE IN-PLACE INCREMENTAL UPDATES TO schools AND admin
    // -------------------------------------------------------------------------
    record_log("--- STEP 3: Incremental updates to `schools` and `admin` ---");

    // Helper to check if column exists
    function col_exists($pdo, $tbl, $col) {
        global $dbName;
        $st = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $st->execute([$dbName, $tbl, $col]);
        return ((int)$st->fetchColumn()) > 0;
    }

    function idx_exists($pdo, $tbl, $idx) {
        global $dbName;
        $st = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?");
        $st->execute([$dbName, $tbl, $idx]);
        return ((int)$st->fetchColumn()) > 0;
    }

    // schools columns
    $schoolCols = [
        'country_code'   => "ALTER TABLE schools ADD COLUMN country_code CHAR(2) NOT NULL DEFAULT 'NP' AFTER name",
        'currency_code'  => "ALTER TABLE schools ADD COLUMN currency_code CHAR(3) NOT NULL DEFAULT 'NPR' AFTER country_code",
        'timezone'       => "ALTER TABLE schools ADD COLUMN timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Kathmandu' AFTER currency_code",
        'locale'         => "ALTER TABLE schools ADD COLUMN locale VARCHAR(16) NOT NULL DEFAULT 'en' AFTER timezone",
        'calendar_type'  => "ALTER TABLE schools ADD COLUMN calendar_type VARCHAR(24) NOT NULL DEFAULT 'BIKRAM_SAMBAT' AFTER locale",
        'education_board'=> "ALTER TABLE schools ADD COLUMN education_board VARCHAR(100) DEFAULT 'NEB' AFTER calendar_type",
        'updated_at'     => "ALTER TABLE schools ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
    ];
    foreach ($schoolCols as $c => $alterSql) {
        if (!col_exists($pdo, 'schools', $c)) {
            $pdo->exec($alterSql);
            record_log("Added column `$c` to `schools` table.");
        }
    }

    // Update School ID 7 with active defaults
    $pdo->exec("
        UPDATE schools SET 
            country_code = 'NP',
            currency_code = 'NPR',
            timezone = 'Asia/Kathmandu',
            locale = 'en',
            calendar_type = 'BIKRAM_SAMBAT',
            education_board = 'NEB',
            status = 'ACTIVE'
        WHERE id = 7
    ");
    record_log("Updated School 7 with standard V2 localized attributes.");

    // admin columns
    if (!col_exists($pdo, 'admin', 'login_id')) {
        $pdo->exec("ALTER TABLE admin ADD COLUMN login_id VARCHAR(190) NULL AFTER name");
        $pdo->exec("UPDATE admin SET login_id = email WHERE login_id IS NULL OR login_id = ''");
        $pdo->exec("ALTER TABLE admin MODIFY COLUMN login_id VARCHAR(190) NOT NULL");
        $pdo->exec("ALTER TABLE admin ADD UNIQUE KEY uq_admin_login (login_id)");
        record_log("Added `login_id` to `admin` table and set from email.");
    }
    if (!col_exists($pdo, 'admin', 'password_changed_at')) {
        $pdo->exec("ALTER TABLE admin ADD COLUMN password_changed_at DATETIME DEFAULT NULL AFTER last_login_at");
        record_log("Added `password_changed_at` to `admin` table.");
    }
    if (!col_exists($pdo, 'admin', 'updated_at')) {
        $pdo->exec("ALTER TABLE admin ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
        record_log("Added `updated_at` to `admin` table.");
    }
    $pdo->exec("UPDATE admin SET status = 'ACTIVE' WHERE status = 'Active'");

    // -------------------------------------------------------------------------
    // STEP 4: ENFORCE COMPOSITE KEYS FOR TENANT-SAFE ISOLATION
    // -------------------------------------------------------------------------
    record_log("--- STEP 4: Harmonizing academic tables & composite keys ---");



    // classes
    if (!col_exists($pdo, 'classes', 'sort_order')) {
        $pdo->exec("ALTER TABLE classes ADD COLUMN sort_order SMALLINT DEFAULT NULL AFTER name");
        record_log("Added `sort_order` to `classes` table.");
    }
    if (!idx_exists($pdo, 'classes', 'uq_classes_school_id')) {
        $pdo->exec("ALTER TABLE classes ADD UNIQUE KEY uq_classes_school_id (school_id, id)");
        record_log("Added composite unique key `uq_classes_school_id` to `classes`.");
    }

    // sections
    if (!idx_exists($pdo, 'sections', 'uq_sections_school_id')) {
        $pdo->exec("ALTER TABLE sections ADD UNIQUE KEY uq_sections_school_id (school_id, id)");
        record_log("Added composite unique key `uq_sections_school_id` to `sections`.");
    }

    // subjects
    if (!idx_exists($pdo, 'subjects', 'uq_subjects_school_id')) {
        $pdo->exec("ALTER TABLE subjects ADD UNIQUE KEY uq_subjects_school_id (school_id, id)");
        record_log("Added composite unique key `uq_subjects_school_id` to `subjects`.");
    }

    // students
    $studentCols = [
        'login_id'           => "ALTER TABLE students ADD COLUMN login_id VARCHAR(190) DEFAULT NULL AFTER address",
        'date_of_birth'      => "ALTER TABLE students ADD COLUMN date_of_birth DATE DEFAULT NULL AFTER name",
        'date_of_birth_local'=> "ALTER TABLE students ADD COLUMN date_of_birth_local VARCHAR(32) DEFAULT NULL AFTER date_of_birth",
        'admission_date'     => "ALTER TABLE students ADD COLUMN admission_date DATE DEFAULT NULL AFTER section_id",
        'academic_year_id'   => "ALTER TABLE students ADD COLUMN academic_year_id BIGINT UNSIGNED DEFAULT NULL AFTER admission_date",
        'father_phone'       => "ALTER TABLE students ADD COLUMN father_phone VARCHAR(30) DEFAULT NULL AFTER father_name",
        'mother_phone'       => "ALTER TABLE students ADD COLUMN mother_phone VARCHAR(30) DEFAULT NULL AFTER mother_name",
        'guardian_relation'  => "ALTER TABLE students ADD COLUMN guardian_relation VARCHAR(60) DEFAULT NULL AFTER guardian_name",
        'guardian_email'     => "ALTER TABLE students ADD COLUMN guardian_email VARCHAR(190) DEFAULT NULL AFTER guardian_phone",
        'photo_path'         => "ALTER TABLE students ADD COLUMN photo_path VARCHAR(500) DEFAULT NULL AFTER status",
        'last_login_at'      => "ALTER TABLE students ADD COLUMN last_login_at DATETIME DEFAULT NULL AFTER photo_path",
        'password_changed_at'=> "ALTER TABLE students ADD COLUMN password_changed_at DATETIME DEFAULT NULL AFTER last_login_at",
        'updated_at'         => "ALTER TABLE students ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
    ];
    foreach ($studentCols as $c => $alterSql) {
        if (!col_exists($pdo, 'students', $c)) {
            $pdo->exec($alterSql);
            record_log("Added column `$c` to `students` table.");
        }
    }
    if (!idx_exists($pdo, 'students', 'uq_students_school_id')) {
        $pdo->exec("ALTER TABLE students ADD UNIQUE KEY uq_students_school_id (school_id, id)");
        record_log("Added composite unique key `uq_students_school_id` to `students`.");
    }
    if (!idx_exists($pdo, 'students', 'uq_students_code')) {
        $pdo->exec("ALTER TABLE students ADD UNIQUE KEY uq_students_code (school_id, student_code)");
        record_log("Added composite unique key `uq_students_code` to `students`.");
    }
    if (!idx_exists($pdo, 'students', 'uq_students_admission')) {
        $pdo->exec("ALTER TABLE students ADD UNIQUE KEY uq_students_admission (school_id, admission_no)");
        record_log("Added composite unique key `uq_students_admission` to `students`.");
    }
    if (!idx_exists($pdo, 'students', 'uq_students_login')) {
        $pdo->exec("ALTER TABLE students ADD UNIQUE KEY uq_students_login (school_id, login_id)");
        record_log("Added composite unique key `uq_students_login` to `students`.");
    }

    // fee_invoices
    $invoiceCols = [
        'due_date'       => "ALTER TABLE fee_invoices ADD COLUMN due_date DATE DEFAULT NULL AFTER issue_date",
        'currency_code'  => "ALTER TABLE fee_invoices ADD COLUMN currency_code CHAR(3) NOT NULL DEFAULT 'NPR' AFTER due_date",
        'subtotal'       => "ALTER TABLE fee_invoices ADD COLUMN subtotal DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER currency_code",
        'discount_total' => "ALTER TABLE fee_invoices ADD COLUMN discount_total DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER subtotal",
        'fine_total'     => "ALTER TABLE fee_invoices ADD COLUMN fine_total DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER discount_total"
    ];
    foreach ($invoiceCols as $c => $alterSql) {
        if (!col_exists($pdo, 'fee_invoices', $c)) {
            $pdo->exec($alterSql);
            record_log("Added column `$c` to `fee_invoices` table.");
        }
    }
    if (!idx_exists($pdo, 'fee_invoices', 'uq_invoice_school_id')) {
        $pdo->exec("ALTER TABLE fee_invoices ADD UNIQUE KEY uq_invoice_school_id (school_id, id)");
        record_log("Added composite unique key `uq_invoice_school_id` to `fee_invoices`.");
    }

    // exams
    if (!idx_exists($pdo, 'exams', 'uq_exams_school_id')) {
        $pdo->exec("ALTER TABLE exams ADD UNIQUE KEY uq_exams_school_id (school_id, id)");
        record_log("Added composite unique key `uq_exams_school_id` to `exams`.");
    }

    // school_settings
    $settingsCols = [
        'academic_year_label' => "ALTER TABLE school_settings ADD COLUMN academic_year_label VARCHAR(40) DEFAULT NULL",
        'academic_year_start' => "ALTER TABLE school_settings ADD COLUMN academic_year_start DATE DEFAULT NULL",
        'academic_year_end'   => "ALTER TABLE school_settings ADD COLUMN academic_year_end DATE DEFAULT NULL",
        'calendar_type'       => "ALTER TABLE school_settings ADD COLUMN calendar_type VARCHAR(24) NOT NULL DEFAULT 'BIKRAM_SAMBAT'",
        'currency_code'       => "ALTER TABLE school_settings ADD COLUMN currency_code CHAR(3) NOT NULL DEFAULT 'NPR'",
        'language_code'       => "ALTER TABLE school_settings ADD COLUMN language_code VARCHAR(16) NOT NULL DEFAULT 'en'",
        'grading_profile'     => "ALTER TABLE school_settings ADD COLUMN grading_profile VARCHAR(80) DEFAULT 'NEB_LETTER_GRADING_2082'"
    ];
    foreach ($settingsCols as $c => $alterSql) {
        if (!col_exists($pdo, 'school_settings', $c)) {
            $pdo->exec($alterSql);
            record_log("Added column `$c` to `school_settings` table.");
        }
    }

    // activity_logs
    $activityCols = [
        'school_id'   => "ALTER TABLE activity_logs ADD COLUMN school_id BIGINT UNSIGNED DEFAULT NULL AFTER id",
        'actor_role'  => "ALTER TABLE activity_logs ADD COLUMN actor_role ENUM('ADMIN','MANAGER','PRINCIPAL','TEACHER','ACCOUNTANT','STUDENT','SYSTEM') NOT NULL DEFAULT 'SYSTEM' AFTER school_id",
        'actor_id'    => "ALTER TABLE activity_logs ADD COLUMN actor_id BIGINT UNSIGNED DEFAULT NULL AFTER actor_role",
        'action'      => "ALTER TABLE activity_logs ADD COLUMN action VARCHAR(120) NOT NULL DEFAULT '' AFTER actor_id",
        'target_type' => "ALTER TABLE activity_logs ADD COLUMN target_type VARCHAR(80) DEFAULT NULL AFTER action",
        'target_id'   => "ALTER TABLE activity_logs ADD COLUMN target_id BIGINT UNSIGNED DEFAULT NULL AFTER target_type",
        'metadata'    => "ALTER TABLE activity_logs ADD COLUMN metadata JSON DEFAULT NULL"
    ];
    foreach ($activityCols as $c => $alterSql) {
        if (!col_exists($pdo, 'activity_logs', $c)) {
            $pdo->exec($alterSql);
            record_log("Added column `$c` to `activity_logs` table.");
        }
    }
    if (col_exists($pdo, 'activity_logs', 'action_performed')) {
        $pdo->exec("UPDATE activity_logs SET action = action_performed WHERE action = '' OR action IS NULL");
        record_log("Synchronized `action` in `activity_logs` from `action_performed`.");
    }

    record_log("\n>>> LIVE DATABASE V2 MIGRATION COMPLETED SUCCESSFULLY! <<<");

} catch (Exception $e) {
    record_log("FATAL ERROR: " . $e->getMessage());
    exit(1);
}
