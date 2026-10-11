SET FOREIGN_KEY_CHECKS = 0;

-- =========================================================================
-- FROM admin_schema.sql
-- =========================================================================
-- -----------------------------------------------------------------------------
-- SANSKAAR ERP - ADMIN DOMAIN SCHEMA
-- Target Database: MySQL 8.0+
-- Encoding: utf8mb4
-- Collation: utf8mb4_unicode_ci
-- 
-- DESCRIPTION:
-- This schema represents the platform administration layer. It contains 
-- shared core tables (users, schools) and admin-owned tables (plans, payments, 
-- global config, audit logs, support tickets).
-- -----------------------------------------------------------------------------



-- -----------------------------------------------------------------------------
-- 1. SHARED CORE: users
-- Represents all platform users. School users will also be stored here, 
-- but this schema defines the base table required by the Admin panel.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    role VARCHAR(50) NOT NULL COMMENT 'Super Admin, Support, Principal, Accountant, Teacher, Student',
    organization VARCHAR(255) DEFAULT NULL COMMENT 'Name of the school or platform team',
    two_factor_enabled BOOLEAN DEFAULT FALSE,
    last_active_at TIMESTAMP NULL DEFAULT NULL,
    status ENUM('Active', 'Inactive', 'Suspended') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -----------------------------------------------------------------------------
-- 2. ADMIN OWNED: subscription_plans
-- Represents the SaaS pricing tiers for schools.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS subscription_plans (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE COMMENT 'e.g. plan-basic',
    name VARCHAR(100) NOT NULL,
    price_npr DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    billing_cycle ENUM('Monthly', 'Quarterly', 'Yearly') DEFAULT 'Monthly',
    student_cap INT UNSIGNED NULL COMMENT 'NULL means unlimited',
    badge VARCHAR(50) DEFAULT NULL,
    status ENUM('Active', 'Deprecated') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -----------------------------------------------------------------------------
-- 3. ADMIN OWNED: plan_features
-- Represents features available in each subscription plan.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS plan_features (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plan_id BIGINT UNSIGNED NOT NULL,
    feature_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (plan_id) REFERENCES subscription_plans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -----------------------------------------------------------------------------
-- 4. SHARED CORE: schools
-- The central tenant table representing a registered school.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS schools (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_code VARCHAR(50) NOT NULL UNIQUE COMMENT 'e.g. KVSS-27014',
    name VARCHAR(255) NOT NULL,
    city VARCHAR(100) DEFAULT NULL,
    province VARCHAR(100) DEFAULT NULL,
    contact_person VARCHAR(255) DEFAULT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL,
    logo_url VARCHAR(500) DEFAULT NULL,
    plan_id BIGINT UNSIGNED NULL,
    monthly_billing_npr DECIMAL(10,2) DEFAULT 0.00,
    auto_debit_enabled BOOLEAN DEFAULT FALSE,
    joined_date DATE DEFAULT NULL,
    renewal_date DATE DEFAULT NULL,
    status ENUM('Active', 'Suspended', 'Prospect') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (plan_id) REFERENCES subscription_plans(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -----------------------------------------------------------------------------
-- 5. ADMIN OWNED: platform_payments
-- SaaS subscription payments made by schools to the platform.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS platform_payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    txn_reference VARCHAR(100) NOT NULL UNIQUE,
    school_id BIGINT UNSIGNED NOT NULL,
    amount_npr DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(100) NOT NULL COMMENT 'e.g. ConnectIPS, eSewa',
    billing_period VARCHAR(50) NOT NULL COMMENT 'e.g. 2026-09',
    txn_date DATETIME NOT NULL,
    status ENUM('Completed', 'Pending', 'Failed', 'Refunded') DEFAULT 'Pending',
    tax_invoice_url VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -----------------------------------------------------------------------------
-- 6. ADMIN OWNED: support_tickets
-- Helpdesk tickets raised by school staff to the platform admins.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS support_tickets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ticket_number VARCHAR(50) NOT NULL UNIQUE,
    school_id BIGINT UNSIGNED NOT NULL,
    subject VARCHAR(255) NOT NULL,
    priority ENUM('Low', 'Medium', 'High', 'Urgent') DEFAULT 'Medium',
    status ENUM('Open', 'In Progress', 'Resolved', 'Closed') DEFAULT 'Open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -----------------------------------------------------------------------------
-- 7. AUDIT LOG: system_activity_logs
-- Immutable logs of important administrative actions.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS system_activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL COMMENT 'Null if system automated action',
    school_id BIGINT UNSIGNED NULL COMMENT 'Target tenant if applicable',
    action_performed VARCHAR(500) NOT NULL,
    module VARCHAR(100) NOT NULL,
    client_ip VARCHAR(45) DEFAULT NULL,
    security_state VARCHAR(50) DEFAULT NULL COMMENT 'e.g. Success, Failed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -----------------------------------------------------------------------------
-- 8. GLOBAL CONFIG: global_settings
-- Stores platform-wide configuration and Nepal localization variables.
-- Modeled as a key-value store for scalability, but tightly documented.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS global_settings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    description VARCHAR(255) DEFAULT NULL,
    updated_by BIGINT UNSIGNED NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -----------------------------------------------------------------------------
-- INITIAL SEED DATA (Safe reference data)
-- -----------------------------------------------------------------------------
INSERT IGNORE INTO global_settings (setting_key, setting_value, description) VALUES
('default_currency', 'NPR', 'Nepalese Rupee'),
('timezone', 'Asia/Kathmandu', 'NPT +05:45'),
('primary_calendar', 'BS', 'Bikram Sambat (B.S.)'),
('default_ui_language', 'en', 'English (Primary)'),
('esewa_merchant_code', 'EPAYTEST', 'eSewa Live/Test Merchant Code'),
('enforce_tfa_principals', 'true', 'Enforce Two-Factor Auth for all Principals'),
('mandatory_audit_log_fee_deletion', 'true', 'Mandatory Audit Log for Student Fee Deletions'),
('auto_daily_snapshot', 'true', 'Automatic daily snapshot at 02:00 AM NPT');




-- =========================================================================
-- FROM school_schema.sql
-- =========================================================================
-- -----------------------------------------------------------------------------
-- SANSKAAR ERP - SCHOOL MANAGER DOMAIN SCHEMA
-- Target Database: MySQL 8.0+
-- Encoding: utf8mb4
-- Collation: utf8mb4_unicode_ci
-- 
-- DESCRIPTION:
-- This schema represents the school-level administration layer. It contains 
-- school-scoped tables for academics, students, staff, attendance, exams, 
-- fees, and accounting. It is designed to integrate with the Admin schema.
-- -----------------------------------------------------------------------------



-- NOTE: The `users` and `schools` tables are defined in the Admin schema 
-- (admin_schema.sql) and represent the shared core. We assume they exist here.
-- They are referenced via FOREIGN KEYs below.

-- -----------------------------------------------------------------------------
-- 1. ACADEMIC SESSIONS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS academic_sessions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    name_bs VARCHAR(50) NOT NULL COMMENT 'e.g. 2083/84',
    name_ad VARCHAR(50) NOT NULL COMMENT 'e.g. 2026/27',
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_active BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. CLASSES AND SECTIONS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS classes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(50) NOT NULL COMMENT 'e.g. Class 10',
    level VARCHAR(50) DEFAULT NULL COMMENT 'e.g. Secondary',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sections (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(50) NOT NULL COMMENT 'e.g. A, B, Rose',
    room_number VARCHAR(50) DEFAULT NULL,
    capacity INT UNSIGNED DEFAULT 40,
    class_teacher_id BIGINT UNSIGNED NULL, -- Will reference staff.id
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. SUBJECTS & CURRICULUM
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS subjects (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(20) NOT NULL,
    name_en VARCHAR(100) NOT NULL,
    name_np VARCHAR(100) DEFAULT NULL,
    credit_hours DECIMAL(4,2) DEFAULT 0.00,
    type ENUM('Theory Only', 'Practical Only', 'Theory & Practical') DEFAULT 'Theory & Practical',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS class_subjects (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id BIGINT UNSIGNED NOT NULL,
    subject_id BIGINT UNSIGNED NOT NULL,
    is_optional BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    UNIQUE(class_id, subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. STAFF & TEACHERS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS staff (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL COMMENT 'Links to shared core users for login',
    employee_code VARCHAR(50) DEFAULT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    role VARCHAR(100) NOT NULL COMMENT 'e.g. Teacher, Accountant',
    department VARCHAR(100) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL,
    basic_salary_npr DECIMAL(10,2) DEFAULT 0.00,
    biometric_id VARCHAR(50) DEFAULT NULL,
    status ENUM('Active', 'On Leave', 'Resigned') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE sections ADD FOREIGN KEY (class_teacher_id) REFERENCES staff(id) ON DELETE SET NULL;

-- -----------------------------------------------------------------------------
-- 5. STUDENTS & PARENTS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS parents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL COMMENT 'Optional login for parent portal',
    guardian_name VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address VARCHAR(255) DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL,
    sms_alerts_enabled BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS students (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL COMMENT 'Links to shared core users for student portal',
    parent_id BIGINT UNSIGNED NULL,
    admission_number VARCHAR(50) NOT NULL,
    neb_symbol_no VARCHAR(50) DEFAULT NULL COMMENT 'NEB registration for Nepal',
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    dob_bs VARCHAR(20) DEFAULT NULL,
    dob_ad DATE DEFAULT NULL,
    current_session_id BIGINT UNSIGNED NULL,
    current_section_id BIGINT UNSIGNED NULL,
    roll_number INT UNSIGNED DEFAULT NULL,
    status ENUM('Active', 'Graduated', 'Transferred', 'Suspended') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (parent_id) REFERENCES parents(id) ON DELETE SET NULL,
    FOREIGN KEY (current_session_id) REFERENCES academic_sessions(id) ON DELETE SET NULL,
    FOREIGN KEY (current_section_id) REFERENCES sections(id) ON DELETE SET NULL,
    UNIQUE(school_id, admission_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. ATTENDANCE
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS student_attendance (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id BIGINT UNSIGNED NOT NULL,
    section_id BIGINT UNSIGNED NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('Present', 'Absent', 'Late', 'Half Day') NOT NULL,
    remarks VARCHAR(255) DEFAULT NULL,
    recorded_by BIGINT UNSIGNED NULL COMMENT 'References staff.id',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES staff(id) ON DELETE SET NULL,
    UNIQUE(student_id, attendance_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. EXAMINATIONS & MARKS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS exams (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    session_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL COMMENT 'e.g. First Terminal Exam',
    start_date DATE DEFAULT NULL,
    end_date DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (session_id) REFERENCES academic_sessions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exam_marks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    exam_id BIGINT UNSIGNED NOT NULL,
    student_id BIGINT UNSIGNED NOT NULL,
    subject_id BIGINT UNSIGNED NOT NULL,
    theory_mark DECIMAL(5,2) DEFAULT NULL,
    practical_mark DECIMAL(5,2) DEFAULT NULL,
    is_absent BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    UNIQUE(exam_id, student_id, subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 8. FINANCE & FEES (School Scoped)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fee_invoices (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    student_id BIGINT UNSIGNED NOT NULL,
    invoice_number VARCHAR(50) NOT NULL,
    period_name VARCHAR(100) NOT NULL COMMENT 'e.g. Q1, Mangsir',
    total_amount_npr DECIMAL(10,2) NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('Unpaid', 'Partial', 'Paid') DEFAULT 'Unpaid',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE(school_id, invoice_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fee_receipts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id BIGINT UNSIGNED NOT NULL,
    receipt_number VARCHAR(50) NOT NULL,
    paid_amount_npr DECIMAL(10,2) NOT NULL,
    payment_mode VARCHAR(50) NOT NULL COMMENT 'Cash, eSewa, Bank',
    payment_date DATE NOT NULL,
    collected_by BIGINT UNSIGNED NULL COMMENT 'References staff.id',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id) REFERENCES fee_invoices(id) ON DELETE CASCADE,
    FOREIGN KEY (collected_by) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS expenses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    voucher_number VARCHAR(50) NOT NULL,
    category VARCHAR(100) NOT NULL,
    vendor VARCHAR(255) DEFAULT NULL,
    amount_npr DECIMAL(10,2) NOT NULL,
    expense_date DATE NOT NULL,
    payment_mode VARCHAR(50) DEFAULT NULL,
    receipt_url VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 9. NOTICES & COMMUNICATION
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notices (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    target_audience ENUM('All', 'Staff', 'Students', 'Parents') DEFAULT 'All',
    publish_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




-- =========================================================================
-- FROM principal_schema.sql
-- =========================================================================
-- -----------------------------------------------------------------------------
-- SANSKAAR ERP - PRINCIPAL DOMAIN SCHEMA
-- Target Database: MySQL 8.0+
-- Encoding: utf8mb4
-- Collation: utf8mb4_unicode_ci
-- 
-- DESCRIPTION:
-- This schema represents the Principal's academic oversight layer.
-- It leverages existing tables from admin_schema (users, schools) and 
-- school_schema (academic_sessions, students, staff, classes, sections, subjects).
-- 
-- It adds Principal-owned entities: Grading Scales, Timetables, Staff Attendance, 
-- Assignments, Certificates, and Academic Approvals.
-- -----------------------------------------------------------------------------



-- -----------------------------------------------------------------------------
-- 1. GRADING SCALES (Configurable GPA/Letter Grade Rules)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS grading_scales (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    min_percentage DECIMAL(5,2) NOT NULL,
    max_percentage DECIMAL(5,2) NOT NULL,
    letter_grade VARCHAR(5) NOT NULL COMMENT 'e.g. A+, B',
    grade_point DECIMAL(3,2) NOT NULL COMMENT 'e.g. 4.00, 3.60',
    performance_description VARCHAR(100) DEFAULT NULL COMMENT 'e.g. Outstanding, Excellent',
    passing_standard BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    UNIQUE(school_id, letter_grade)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. TIMETABLE AND PERIODS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS timetable_periods (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    period_name VARCHAR(50) NOT NULL COMMENT 'e.g. P1, P2, Tiffin Break',
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_break BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS timetable_routines (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    section_id BIGINT UNSIGNED NOT NULL,
    period_id BIGINT UNSIGNED NOT NULL,
    subject_id BIGINT UNSIGNED NULL COMMENT 'Null if break or study hall',
    teacher_id BIGINT UNSIGNED NULL COMMENT 'References staff.id',
    day_of_week ENUM('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    FOREIGN KEY (period_id) REFERENCES timetable_periods(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES staff(id) ON DELETE SET NULL,
    UNIQUE(section_id, period_id, day_of_week)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. STAFF ATTENDANCE
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS staff_attendance (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    staff_id BIGINT UNSIGNED NOT NULL,
    attendance_date DATE NOT NULL,
    in_time TIME DEFAULT NULL,
    out_time TIME DEFAULT NULL,
    status ENUM('Present', 'Absent', 'Late', 'Half Day', 'On Leave') NOT NULL,
    biometric_status ENUM('Verified', 'Manual Entry', 'Failed') DEFAULT 'Manual Entry',
    remarks VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    UNIQUE(staff_id, attendance_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. ASSIGNMENTS & HOMEWORK
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS assignments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    subject_id BIGINT UNSIGNED NOT NULL,
    section_id BIGINT UNSIGNED NOT NULL,
    teacher_id BIGINT UNSIGNED NOT NULL COMMENT 'Staff who created it',
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    weightage DECIMAL(5,2) DEFAULT NULL COMMENT 'Marks weightage',
    deadline_date DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES staff(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assignment_submissions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assignment_id BIGINT UNSIGNED NOT NULL,
    student_id BIGINT UNSIGNED NOT NULL,
    submitted_at DATETIME DEFAULT NULL,
    status ENUM('Pending', 'Turned In', 'Graded', 'Late') DEFAULT 'Pending',
    marks_obtained DECIMAL(5,2) DEFAULT NULL,
    feedback TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE(assignment_id, student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. CERTIFICATES & DOCUMENTS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS certificates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    student_id BIGINT UNSIGNED NOT NULL,
    certificate_type VARCHAR(100) NOT NULL COMMENT 'e.g. Transfer, Character, Achievement',
    issue_date DATE NOT NULL,
    reference_number VARCHAR(100) UNIQUE NOT NULL,
    issued_by BIGINT UNSIGNED NULL COMMENT 'References staff.id (Principal)',
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (issued_by) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. ACADEMIC APPROVALS (Result Publication)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS result_publications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    exam_id BIGINT UNSIGNED NOT NULL,
    approved_by BIGINT UNSIGNED NOT NULL COMMENT 'References staff.id (Principal)',
    approved_at DATETIME NOT NULL,
    status ENUM('Draft', 'Under Review', 'Published') DEFAULT 'Published',
    remarks VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES staff(id) ON DELETE CASCADE,
    UNIQUE(school_id, exam_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




-- =========================================================================
-- FROM accountant_schema.sql
-- =========================================================================
-- -----------------------------------------------------------------------------
-- SANSKAAR ERP - ACCOUNTANT DOMAIN SCHEMA
-- Target Database: MySQL 8.0+
-- Encoding: utf8mb4
-- Collation: utf8mb4_unicode_ci
-- 
-- DESCRIPTION:
-- This schema extends the basic financial tracking in school_schema.sql into 
-- a robust double-entry accounting system. It adds Chart of Accounts, Ledgers, 
-- Vouchers, Bank Reconciliation, detailed Fee Structures, and Payroll.
-- -----------------------------------------------------------------------------



-- -----------------------------------------------------------------------------
-- 1. DETAILED FEE STRUCTURES & HEADS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fee_heads (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL COMMENT 'e.g. Tuition Fee, Computer Fee, Transport',
    description VARCHAR(255) DEFAULT NULL,
    is_taxable BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    UNIQUE(school_id, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fee_structures (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    class_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL COMMENT 'e.g. Class 10 Regular Fee 2083',
    total_amount_npr DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fee_structure_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fee_structure_id BIGINT UNSIGNED NOT NULL,
    fee_head_id BIGINT UNSIGNED NOT NULL,
    amount_npr DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (fee_structure_id) REFERENCES fee_structures(id) ON DELETE CASCADE,
    FOREIGN KEY (fee_head_id) REFERENCES fee_heads(id) ON DELETE CASCADE,
    UNIQUE(fee_structure_id, fee_head_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Note: fee_invoices exists in school_schema. Here we add itemized lines and adjustments.
CREATE TABLE IF NOT EXISTS fee_invoice_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id BIGINT UNSIGNED NOT NULL COMMENT 'References fee_invoices.id',
    fee_head_id BIGINT UNSIGNED NOT NULL,
    amount_npr DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (invoice_id) REFERENCES fee_invoices(id) ON DELETE CASCADE,
    FOREIGN KEY (fee_head_id) REFERENCES fee_heads(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fee_adjustments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id BIGINT UNSIGNED NOT NULL,
    type ENUM('Discount', 'Fine', 'Scholarship', 'Waiver') NOT NULL,
    amount_npr DECIMAL(10,2) NOT NULL,
    reason VARCHAR(255) NOT NULL,
    applied_by BIGINT UNSIGNED NULL COMMENT 'References staff.id',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id) REFERENCES fee_invoices(id) ON DELETE CASCADE,
    FOREIGN KEY (applied_by) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. CHART OF ACCOUNTS & DOUBLE ENTRY LEDGER
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS chart_of_accounts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    account_code VARCHAR(50) NOT NULL,
    account_name VARCHAR(100) NOT NULL,
    account_type ENUM('Asset', 'Liability', 'Equity', 'Revenue', 'Expense') NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    UNIQUE(school_id, account_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS journal_entries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    entry_date DATE NOT NULL,
    voucher_number VARCHAR(50) NOT NULL,
    particulars VARCHAR(255) NOT NULL,
    status ENUM('Draft', 'Posted', 'Cancelled') DEFAULT 'Posted',
    created_by BIGINT UNSIGNED NULL COMMENT 'References staff.id',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES staff(id) ON DELETE SET NULL,
    UNIQUE(school_id, voucher_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS journal_entry_lines (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    journal_entry_id BIGINT UNSIGNED NOT NULL,
    account_id BIGINT UNSIGNED NOT NULL,
    debit_amount_npr DECIMAL(12,2) DEFAULT 0.00,
    credit_amount_npr DECIMAL(12,2) DEFAULT 0.00,
    description VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (journal_entry_id) REFERENCES journal_entries(id) ON DELETE CASCADE,
    FOREIGN KEY (account_id) REFERENCES chart_of_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. BANKING & RECONCILIATION
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bank_accounts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    ledger_account_id BIGINT UNSIGNED NOT NULL COMMENT 'Maps to Chart of Accounts',
    bank_name VARCHAR(100) NOT NULL,
    account_name VARCHAR(100) NOT NULL,
    account_number VARCHAR(50) NOT NULL,
    branch_name VARCHAR(100) DEFAULT NULL,
    current_balance_npr DECIMAL(12,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (ledger_account_id) REFERENCES chart_of_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bank_transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bank_account_id BIGINT UNSIGNED NOT NULL,
    journal_entry_id BIGINT UNSIGNED NULL,
    transaction_date DATE NOT NULL,
    reference_number VARCHAR(100) DEFAULT NULL,
    debit_npr DECIMAL(12,2) DEFAULT 0.00,
    credit_npr DECIMAL(12,2) DEFAULT 0.00,
    is_reconciled BOOLEAN DEFAULT FALSE,
    reconciled_date DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bank_account_id) REFERENCES bank_accounts(id) ON DELETE CASCADE,
    FOREIGN KEY (journal_entry_id) REFERENCES journal_entries(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. PAYROLL & SALARIES
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS payroll_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    staff_id BIGINT UNSIGNED NOT NULL,
    pay_period VARCHAR(50) NOT NULL COMMENT 'e.g. Mangsir 2083',
    basic_pay_npr DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    allowances_npr DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    pf_deduction_npr DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Provident Fund',
    cit_deduction_npr DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Citizen Investment Trust',
    tax_tds_npr DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    net_payable_npr DECIMAL(10,2) NOT NULL,
    status ENUM('Generated', 'Paid', 'Cancelled') DEFAULT 'Generated',
    payment_date DATE DEFAULT NULL,
    bank_account_id BIGINT UNSIGNED NULL COMMENT 'Source of funds',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    FOREIGN KEY (bank_account_id) REFERENCES bank_accounts(id) ON DELETE SET NULL,
    UNIQUE(staff_id, pay_period)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




-- =========================================================================
-- FROM teacher_schema.sql
-- =========================================================================
-- -----------------------------------------------------------------------------
-- SANSKAAR ERP - TEACHER DOMAIN SCHEMA
-- Target Database: MySQL 8.0+
-- Encoding: utf8mb4
-- Collation: utf8mb4_unicode_ci
-- 
-- DESCRIPTION:
-- This schema represents the Teacher's academic and operational layer.
-- It heavily reuses existing tables from school_schema (students, classes, marks)
-- and principal_schema (assignments, timetables).
-- 
-- It adds Teacher-owned entities: Staff Leaves, Study Materials (Worksheets/Papers), 
-- and Communication/SMS Logs.
-- -----------------------------------------------------------------------------



-- -----------------------------------------------------------------------------
-- 1. STAFF LEAVE APPLICATIONS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS staff_leaves (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    staff_id BIGINT UNSIGNED NOT NULL COMMENT 'The teacher applying for leave',
    leave_type ENUM('Sick', 'Casual', 'Maternity', 'Unpaid', 'Other') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    approved_by BIGINT UNSIGNED NULL COMMENT 'References staff.id (e.g. Principal or Manager)',
    remarks VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. STUDY MATERIALS & LESSON PLANS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS study_materials (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    staff_id BIGINT UNSIGNED NOT NULL COMMENT 'Authoring teacher',
    class_id BIGINT UNSIGNED NOT NULL,
    subject_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    material_type ENUM('Worksheet', 'Question Paper', 'Lesson Plan', 'Notes', 'Video Link') NOT NULL,
    file_url VARCHAR(500) DEFAULT NULL,
    is_published BOOLEAN DEFAULT TRUE COMMENT 'If FALSE, visible only to teacher',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. COMMUNICATION & NOTIFICATION LOGS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS communication_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    sender_staff_id BIGINT UNSIGNED NOT NULL,
    target_student_id BIGINT UNSIGNED NULL,
    recipient_phone VARCHAR(20) NOT NULL,
    message_content TEXT NOT NULL,
    communication_type ENUM('SMS', 'Email', 'App Push') DEFAULT 'SMS',
    gateway_status ENUM('Pending', 'Sent', 'Delivered', 'Failed') DEFAULT 'Pending',
    sent_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    FOREIGN KEY (target_student_id) REFERENCES students(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




-- =========================================================================
-- FROM student_schema.sql
-- =========================================================================
-- -----------------------------------------------------------------------------
-- SANSKAAR ERP - STUDENT DOMAIN SCHEMA
-- Target Database: MySQL 8.0+
-- Encoding: utf8mb4
-- Collation: utf8mb4_unicode_ci
-- 
-- DESCRIPTION:
-- This schema represents the Student's self-service portal.
-- Students primarily READ from shared schemas (fees, exams, timetables).
-- The tables defined here are strictly for Student-initiated workflows 
-- (Leave Applications, Certificate Requests, and Profile Updates) that do 
-- not belong in the authoritative Admin/School schemas until approved.
-- -----------------------------------------------------------------------------



-- -----------------------------------------------------------------------------
-- 1. STUDENT LEAVE REQUESTS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS student_leaves (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    student_id BIGINT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    leave_type VARCHAR(100) DEFAULT 'Sick Leave',
    reason TEXT NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    approved_by BIGINT UNSIGNED NULL COMMENT 'References staff.id (Class Teacher)',
    remarks VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. CERTIFICATE APPLICATIONS
-- -----------------------------------------------------------------------------
-- NOTE: Issued certificates exist in principal_schema.certificates. 
-- This table tracks the student's request workflow.
CREATE TABLE IF NOT EXISTS certificate_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    student_id BIGINT UNSIGNED NOT NULL,
    certificate_type VARCHAR(100) NOT NULL COMMENT 'e.g. Character Certificate, Transfer Certificate',
    reason TEXT NOT NULL,
    status ENUM('Pending', 'Processing', 'Issued', 'Rejected') DEFAULT 'Pending',
    issued_certificate_id BIGINT UNSIGNED NULL COMMENT 'References principal_schema.certificates(id) upon completion',
    request_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
    -- Note: issued_certificate_id FK is omitted here to prevent cross-schema strict dependency issues, 
    -- but it logically points to principal_schema.certificates.id
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. PROFILE UPDATE REQUESTS
-- -----------------------------------------------------------------------------
-- Students cannot arbitrarily alter their official school records. 
-- They submit a request which must be approved by the School Manager/Admin.
CREATE TABLE IF NOT EXISTS profile_update_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    student_id BIGINT UNSIGNED NOT NULL,
    requested_changes JSON NOT NULL COMMENT 'Stores the fields the student wants to change (e.g. phone, address)',
    status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    reviewed_by BIGINT UNSIGNED NULL COMMENT 'References staff.id',
    reviewed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;





SET FOREIGN_KEY_CHECKS = 1;
