-- Sanskaar ERP v2: role-specific identity table design
-- MySQL 8.0+, InnoDB, utf8mb4
-- This is the identity/tenant foundation, not a complete replacement for all 55 legacy module tables.
-- Run on a NEW database after reviewing the companion redesign document.

CREATE DATABASE IF NOT EXISTS sanskaar_erp_v2
  CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE sanskaar_erp_v2;

CREATE TABLE schools (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  school_code VARCHAR(40) NOT NULL,
  name VARCHAR(200) NOT NULL,
  country_code CHAR(2) NOT NULL,
  currency_code CHAR(3) NOT NULL,
  timezone VARCHAR(64) NOT NULL,
  locale VARCHAR(16) NOT NULL DEFAULT 'en',
  calendar_type VARCHAR(24) NOT NULL DEFAULT 'GREGORIAN',
  education_board VARCHAR(100) DEFAULT NULL,
  status ENUM('ACTIVE','INACTIVE','SUSPENDED') NOT NULL DEFAULT 'ACTIVE',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_schools_code (school_code),
  KEY idx_schools_status_country (status, country_code)
) ENGINE=InnoDB;

CREATE TABLE admin (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  login_id VARCHAR(190) NOT NULL,
  email VARCHAR(190) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 1,
  status ENUM('ACTIVE','INACTIVE','SUSPENDED') NOT NULL DEFAULT 'ACTIVE',
  last_login_at DATETIME DEFAULT NULL,
  password_changed_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_login (login_id),
  UNIQUE KEY uq_admin_email (email)
) ENGINE=InnoDB;

-- All school-role login tables carry credentials in the same table as that role's profile.
CREATE TABLE managers (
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
  UNIQUE KEY uq_managers_school_id (school_id,id),
  UNIQUE KEY uq_managers_code (school_id,employee_code),
  UNIQUE KEY uq_managers_login (school_id,login_id),
  UNIQUE KEY uq_managers_email (school_id,email),
  CONSTRAINT fk_managers_school FOREIGN KEY (school_id) REFERENCES schools(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE principals LIKE managers;
ALTER TABLE principals RENAME INDEX uq_managers_school_id TO uq_principals_school_id;
ALTER TABLE principals RENAME INDEX uq_managers_code TO uq_principals_code;
ALTER TABLE principals RENAME INDEX uq_managers_login TO uq_principals_login;
ALTER TABLE principals RENAME INDEX uq_managers_email TO uq_principals_email;
ALTER TABLE principals ADD CONSTRAINT fk_principals_school FOREIGN KEY (school_id) REFERENCES schools(id) ON UPDATE CASCADE ON DELETE RESTRICT;

CREATE TABLE teachers LIKE managers;
ALTER TABLE teachers RENAME INDEX uq_managers_school_id TO uq_teachers_school_id;
ALTER TABLE teachers RENAME INDEX uq_managers_code TO uq_teachers_code;
ALTER TABLE teachers RENAME INDEX uq_managers_login TO uq_teachers_login;
ALTER TABLE teachers RENAME INDEX uq_managers_email TO uq_teachers_email;
ALTER TABLE teachers ADD COLUMN qualification VARCHAR(255) DEFAULT NULL AFTER designation;
ALTER TABLE teachers ADD COLUMN department VARCHAR(100) DEFAULT NULL AFTER qualification;
ALTER TABLE teachers ADD COLUMN experience_years DECIMAL(4,1) DEFAULT NULL AFTER department;
ALTER TABLE teachers ADD CONSTRAINT fk_teachers_school FOREIGN KEY (school_id) REFERENCES schools(id) ON UPDATE CASCADE ON DELETE RESTRICT;

CREATE TABLE accountants LIKE managers;
ALTER TABLE accountants RENAME INDEX uq_managers_school_id TO uq_accountants_school_id;
ALTER TABLE accountants RENAME INDEX uq_managers_code TO uq_accountants_code;
ALTER TABLE accountants RENAME INDEX uq_managers_login TO uq_accountants_login;
ALTER TABLE accountants RENAME INDEX uq_managers_email TO uq_accountants_email;
ALTER TABLE accountants ADD CONSTRAINT fk_accountants_school FOREIGN KEY (school_id) REFERENCES schools(id) ON UPDATE CASCADE ON DELETE RESTRICT;

-- Staff and Clerk are non-login personnel. Deliberately no login_id/password_hash fields.
CREATE TABLE staff (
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
  UNIQUE KEY uq_staff_school_id (school_id,id),
  UNIQUE KEY uq_staff_code (school_id,employee_code),
  KEY idx_staff_type_status (school_id,staff_type,status),
  CONSTRAINT fk_staff_school FOREIGN KEY (school_id) REFERENCES schools(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE students (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  school_id BIGINT UNSIGNED NOT NULL,
  student_code VARCHAR(50) NOT NULL,
  admission_no VARCHAR(50) NOT NULL,
  roll_no VARCHAR(30) DEFAULT NULL,
  name VARCHAR(150) NOT NULL,
  date_of_birth DATE DEFAULT NULL,
  date_of_birth_local VARCHAR(32) DEFAULT NULL,
  gender ENUM('MALE','FEMALE','OTHER','UNSPECIFIED') DEFAULT 'UNSPECIFIED',
  class_id BIGINT UNSIGNED DEFAULT NULL,
  section_id BIGINT UNSIGNED DEFAULT NULL,
  admission_date DATE DEFAULT NULL,
  academic_year_id BIGINT UNSIGNED DEFAULT NULL,
  father_name VARCHAR(150) DEFAULT NULL,
  father_phone VARCHAR(30) DEFAULT NULL,
  mother_name VARCHAR(150) DEFAULT NULL,
  mother_phone VARCHAR(30) DEFAULT NULL,
  guardian_name VARCHAR(150) DEFAULT NULL,
  guardian_relation VARCHAR(60) DEFAULT NULL,
  guardian_phone VARCHAR(30) DEFAULT NULL,
  guardian_email VARCHAR(190) DEFAULT NULL,
  address TEXT DEFAULT NULL,
  login_id VARCHAR(190) DEFAULT NULL,
  password_hash VARCHAR(255) DEFAULT NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 1,
  status ENUM('ACTIVE','GRADUATED','SUSPENDED','TRANSFERRED','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  last_login_at DATETIME DEFAULT NULL,
  password_changed_at DATETIME DEFAULT NULL,
  photo_path VARCHAR(500) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_students_school_id (school_id,id),
  UNIQUE KEY uq_students_code (school_id,student_code),
  UNIQUE KEY uq_students_admission (school_id,admission_no),
  UNIQUE KEY uq_students_login (school_id,login_id),
  KEY idx_students_class_section_status (school_id,class_id,section_id,status),
  KEY idx_students_name (school_id,name),
  CONSTRAINT fk_students_school FOREIGN KEY (school_id) REFERENCES schools(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Academic base tables: composite unique keys allow tenant-safe foreign keys in child tables.
CREATE TABLE classes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  school_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  sort_order SMALLINT DEFAULT NULL,
  status ENUM('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  PRIMARY KEY (id), UNIQUE KEY uq_classes_school_id (school_id,id),
  UNIQUE KEY uq_classes_name (school_id,name),
  CONSTRAINT fk_classes_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE sections (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  school_id BIGINT UNSIGNED NOT NULL,
  class_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(50) NOT NULL,
  capacity SMALLINT UNSIGNED DEFAULT NULL,
  room_no VARCHAR(50) DEFAULT NULL,
  status ENUM('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  PRIMARY KEY (id), UNIQUE KEY uq_sections_school_id (school_id,id),
  UNIQUE KEY uq_sections_class_name (school_id,class_id,name),
  KEY idx_sections_class_status (school_id,class_id,status),
  CONSTRAINT fk_sections_class FOREIGN KEY (school_id,class_id) REFERENCES classes(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

ALTER TABLE students
  ADD CONSTRAINT fk_students_class FOREIGN KEY (school_id,class_id) REFERENCES classes(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT fk_students_section FOREIGN KEY (school_id,section_id) REFERENCES sections(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE;

CREATE TABLE subjects (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  school_id BIGINT UNSIGNED NOT NULL,
  class_id BIGINT UNSIGNED NOT NULL,
  subject_code VARCHAR(40) NOT NULL,
  name VARCHAR(150) NOT NULL,
  credit_hours DECIMAL(4,1) DEFAULT NULL,
  theory_full_marks DECIMAL(7,2) DEFAULT NULL,
  practical_full_marks DECIMAL(7,2) DEFAULT NULL,
  status ENUM('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  PRIMARY KEY (id), UNIQUE KEY uq_subjects_school_id (school_id,id),
  UNIQUE KEY uq_subjects_code (school_id,class_id,subject_code),
  CONSTRAINT fk_subjects_class FOREIGN KEY (school_id,class_id) REFERENCES classes(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE teacher_allocations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  school_id BIGINT UNSIGNED NOT NULL,
  teacher_id BIGINT UNSIGNED NOT NULL,
  class_id BIGINT UNSIGNED NOT NULL,
  section_id BIGINT UNSIGNED DEFAULT NULL,
  subject_id BIGINT UNSIGNED NOT NULL,
  academic_year VARCHAR(30) NOT NULL,
  is_class_teacher TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_allocations_scope (school_id,teacher_id,class_id,section_id,subject_id,academic_year),
  KEY idx_alloc_teacher_year (school_id,teacher_id,academic_year),
  CONSTRAINT fk_alloc_teacher FOREIGN KEY (school_id,teacher_id) REFERENCES teachers(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_alloc_class FOREIGN KEY (school_id,class_id) REFERENCES classes(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_alloc_section FOREIGN KEY (school_id,section_id) REFERENCES sections(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_alloc_subject FOREIGN KEY (school_id,subject_id) REFERENCES subjects(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE student_attendance (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  school_id BIGINT UNSIGNED NOT NULL,
  student_id BIGINT UNSIGNED NOT NULL,
  class_id BIGINT UNSIGNED NOT NULL,
  attendance_date DATE NOT NULL,
  status ENUM('PRESENT','ABSENT','LATE','LEAVE') NOT NULL,
  remarks VARCHAR(500) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_student_attendance_day (school_id,student_id,attendance_date),
  KEY idx_attendance_school_day_class (school_id,attendance_date,class_id),
  CONSTRAINT fk_student_attendance_student FOREIGN KEY (school_id,student_id) REFERENCES students(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_student_attendance_class FOREIGN KEY (school_id,class_id) REFERENCES classes(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE staff_attendance (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  school_id BIGINT UNSIGNED NOT NULL,
  staff_id BIGINT UNSIGNED NOT NULL,
  attendance_date DATE NOT NULL,
  check_in TIME DEFAULT NULL,
  check_out TIME DEFAULT NULL,
  status ENUM('PRESENT','LATE','HALF_DAY','ABSENT','ON_LEAVE') NOT NULL DEFAULT 'PRESENT',
  PRIMARY KEY (id),
  UNIQUE KEY uq_staff_attendance_day (school_id,staff_id,attendance_date),
  KEY idx_staff_attendance_day (school_id,attendance_date),
  CONSTRAINT fk_staff_attendance_staff FOREIGN KEY (school_id,staff_id) REFERENCES staff(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE fee_invoices (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  school_id BIGINT UNSIGNED NOT NULL,
  student_id BIGINT UNSIGNED NOT NULL,
  invoice_no VARCHAR(60) NOT NULL,
  issue_date DATE NOT NULL,
  due_date DATE DEFAULT NULL,
  currency_code CHAR(3) NOT NULL,
  subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
  discount_total DECIMAL(14,2) NOT NULL DEFAULT 0,
  fine_total DECIMAL(14,2) NOT NULL DEFAULT 0,
  total_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  status ENUM('DRAFT','ISSUED','PARTIAL','PAID','OVERDUE','CANCELLED') NOT NULL DEFAULT 'DRAFT',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_invoice_school_id (school_id,id),
  UNIQUE KEY uq_invoice_number (school_id,invoice_no),
  KEY idx_invoice_student_date (school_id,student_id,issue_date,status),
  CONSTRAINT fk_invoice_student FOREIGN KEY (school_id,student_id) REFERENCES students(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE fee_invoice_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  school_id BIGINT UNSIGNED NOT NULL,
  invoice_id BIGINT UNSIGNED NOT NULL,
  fee_head VARCHAR(100) NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
  unit_amount DECIMAL(14,2) NOT NULL,
  line_amount DECIMAL(14,2) NOT NULL,
  PRIMARY KEY (id), KEY idx_invoice_items (school_id,invoice_id),
  CONSTRAINT fk_invoice_items_invoice FOREIGN KEY (school_id,invoice_id) REFERENCES fee_invoices(school_id,id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE fee_payments (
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
  PRIMARY KEY (id), UNIQUE KEY uq_receipt_no (school_id,receipt_no),
  KEY idx_fee_payment_invoice_date (school_id,invoice_id,payment_date),
  CONSTRAINT fk_fee_payment_invoice FOREIGN KEY (school_id,invoice_id) REFERENCES fee_invoices(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_fee_payment_accountant FOREIGN KEY (school_id,received_by_accountant_id) REFERENCES accountants(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE exams (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  school_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  academic_year VARCHAR(30) NOT NULL,
  start_date DATE DEFAULT NULL,
  end_date DATE DEFAULT NULL,
  status ENUM('DRAFT','SCHEDULED','ONGOING','COMPLETED','PUBLISHED') NOT NULL DEFAULT 'DRAFT',
  PRIMARY KEY (id), UNIQUE KEY uq_exams_school_id (school_id,id),
  KEY idx_exams_year_status (school_id,academic_year,status),
  CONSTRAINT fk_exams_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE exam_marks (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  school_id BIGINT UNSIGNED NOT NULL,
  exam_id BIGINT UNSIGNED NOT NULL,
  student_id BIGINT UNSIGNED NOT NULL,
  subject_id BIGINT UNSIGNED NOT NULL,
  theory_marks DECIMAL(7,2) DEFAULT NULL,
  practical_marks DECIMAL(7,2) DEFAULT NULL,
  total_marks DECIMAL(7,2) DEFAULT NULL,
  grade VARCHAR(10) DEFAULT NULL,
  grade_point DECIMAL(4,2) DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_exam_student_subject (school_id,exam_id,student_id,subject_id),
  CONSTRAINT fk_marks_exam FOREIGN KEY (school_id,exam_id) REFERENCES exams(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_marks_student FOREIGN KEY (school_id,student_id) REFERENCES students(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_marks_subject FOREIGN KEY (school_id,subject_id) REFERENCES subjects(school_id,id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE school_settings (
  school_id BIGINT UNSIGNED NOT NULL,
  academic_year_label VARCHAR(40) DEFAULT NULL,
  academic_year_start DATE DEFAULT NULL,
  academic_year_end DATE DEFAULT NULL,
  calendar_type VARCHAR(24) NOT NULL DEFAULT 'GREGORIAN',
  currency_code CHAR(3) NOT NULL,
  timezone VARCHAR(64) NOT NULL,
  language_code VARCHAR(16) NOT NULL DEFAULT 'en',
  grading_profile VARCHAR(80) DEFAULT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (school_id),
  CONSTRAINT fk_school_settings_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  school_id BIGINT UNSIGNED DEFAULT NULL,
  actor_role ENUM('ADMIN','MANAGER','PRINCIPAL','TEACHER','ACCOUNTANT','STUDENT','SYSTEM') NOT NULL,
  actor_id BIGINT UNSIGNED DEFAULT NULL,
  action VARCHAR(120) NOT NULL,
  module VARCHAR(80) DEFAULT NULL,
  target_type VARCHAR(80) DEFAULT NULL,
  target_id BIGINT UNSIGNED DEFAULT NULL,
  ip_address VARBINARY(16) DEFAULT NULL,
  metadata JSON DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_school_time (school_id,created_at),
  KEY idx_audit_actor (actor_role,actor_id,created_at),
  CONSTRAINT fk_audit_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;
