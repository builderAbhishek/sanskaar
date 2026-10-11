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

SET FOREIGN_KEY_CHECKS = 0;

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

SET FOREIGN_KEY_CHECKS = 1;
