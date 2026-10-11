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

SET FOREIGN_KEY_CHECKS = 0;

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
