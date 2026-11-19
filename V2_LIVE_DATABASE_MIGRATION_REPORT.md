# SANSKAAR ERP — V2 LIVE DATABASE MIGRATION REPORT

**Document Version:** 2.0.0  
**Execution Date:** 2026-11-19  
**Database:** `sanskaar_db` (MySQL 8.0+, XAMPP)  
**Execution Script:** `scripts/execute_v2_live_migration.php`  
**Status:** COMPLETED SUCCESSFULLY (100% Non-destructive)  

---

## 1. Migration Context & Overview

The Sanskaar ERP database was previously operating on a legacy schema where institutional roles (School Manager, Principal, Teacher, Accountant, Staff) were mixed inside a single `staff_members` table, and multi-tenant constraints lacked composite foreign/unique keys enforcing strict per-school tenancy.

The goal of this migration was to transition `sanskaar_db` in-place to the **Sanskaar ERP V2 Schema** without dropping existing school data, preserving School ID 7 ("Bhartiya Institute of Technology") and School Manager ID 1 ("Abhishek Chaudhary"), while introducing role-specific identity tables, composite indexes, and localization attributes.

---

## 2. Pre-Flight Verification & Safety Measures

1. **Safety Backup Created:**
   - Command: `mysqldump --host=localhost --user=root sanskaar_db`
   - Archive: `backups/sanskaar_db_pre_v2_migration_20261118_192532.sql` (75,765 bytes).
   - Backup contents verified before proceeding.
2. **Prohibited Operations Honored:**
   - No `DROP DATABASE` executed.
   - `schools` table was **never** dropped or truncated.
   - No valid data removed or passwords overwritten.
   - Legacy `staff_members` table retained for fallback continuity.

---

## 3. Schema Transformations Executed

### 3.1 New Dedicated V2 Role Tables Created

The following 5 role-specific identity tables and 2 financial tables were created with standard InnoDB engines, UTF8MB4 charset, and proper indexes:

1. **`managers`**
   - Stores School Managers / Institutional Owners.
   - Keys: Primary Key (`id`), Unique (`school_id, employee_code`), Unique (`school_id, login_id`), Foreign Key (`school_id` -> `schools(id)`).
   - Columns: `id`, `school_id`, `employee_code`, `login_id`, `first_name`, `last_name`, `email`, `phone`, `password_hash`, `must_change_password`, `status`, `joining_date`, `created_at`, `updated_at`, `deleted_at`.

2. **`principals`**
   - Dedicated table for Academic Heads / Principals.
   - Includes: `qualification`, `specialization`, `experience_years`, `bio`, `photo_path`, `last_login_at`.
   - Keys: Unique (`school_id, employee_code`), Unique (`school_id, login_id`), Foreign Key (`school_id` -> `schools(id)`).

3. **`teachers`**
   - Dedicated table for Teaching Faculty.
   - Includes: `designation`, `specialization`, `qualification`, `experience_years`, `employment_type` (`FULL_TIME`, `PART_TIME`, `CONTRACT`), `basic_salary`.
   - Keys: Unique (`school_id, employee_code`), Unique (`school_id, login_id`), Foreign Key (`school_id` -> `schools(id)`).

4. **`accountants`**
   - Dedicated table for Financial Officers / Accountants.
   - Includes: `qualification`, `accounting_certification`, `employment_type`, `basic_salary`.
   - Keys: Unique (`school_id, employee_code`), Unique (`school_id, login_id`), Foreign Key (`school_id` -> `schools(id)`).

5. **`staff`**
   - Dedicated table for Non-Teaching Staff & Clerks (**Strictly NO login functionality**).
   - Includes: `department`, `designation`, `employment_type`, `basic_salary`.
   - Explicitly lacks `password_hash`, `login_id`, and `must_change_password` to enforce architectural security rules.

6. **`fee_invoice_items`**
   - Itemized invoice line items (`invoice_id`, `fee_type_id`, `description`, `amount`, `discount_amount`, `fine_amount`, `total_amount`).

7. **`fee_payments`**
   - Dedicated fee transaction recording table supporting multi-tenant payments (`receipt_no`, `payment_method`, `transaction_reference`, `collected_by_role`, `collected_by_id`).

---

### 3.2 In-Place Incremental Alterations to Existing Tables

All alterations were performed dynamically checking `INFORMATION_SCHEMA.COLUMNS` and `INFORMATION_SCHEMA.STATISTICS` prior to applying `ALTER TABLE` statements:

| Table | Added Columns / Alterations | Constraints Added |
| :--- | :--- | :--- |
| **`schools`** | `country_code` VARCHAR(2) DEFAULT 'NP'<br>`currency_code` VARCHAR(5) DEFAULT 'NPR'<br>`timezone` VARCHAR(50) DEFAULT 'Asia/Kathmandu'<br>`locale` VARCHAR(10) DEFAULT 'en'<br>`calendar_type` ENUM('GREGORIAN','BIKRAM_SAMBAT') DEFAULT 'BIKRAM_SAMBAT'<br>`education_board` VARCHAR(50) DEFAULT 'NEB'<br>`updated_at` TIMESTAMP<br>Normalized `status` to uppercase `ACTIVE`. | Preserved Primary Key `id` |
| **`admin`** | `login_id` VARCHAR(100) UNIQUE<br>`password_changed_at` DATETIME<br>`updated_at` TIMESTAMP<br>Normalized `status` to `ACTIVE`. | Unique `login_id` |
| **`classes`** | `sort_order` INT DEFAULT 0 | Composite Key: `uq_classes_school_id (school_id, id)` |
| **`sections`** | Added composite index for tenant integrity | Composite Key: `uq_sections_school_id (school_id, id)` |
| **`subjects`** | Added composite index for tenant integrity | Composite Key: `uq_subjects_school_id (school_id, id)` |
| **`students`** | `login_id` VARCHAR(100)<br>`date_of_birth` DATE<br>`date_of_birth_local` VARCHAR(20)<br>`admission_date` DATE<br>`academic_year_id` INT<br>`father_phone` VARCHAR(20)<br>`mother_phone` VARCHAR(20)<br>`guardian_relation` VARCHAR(50)<br>`guardian_email` VARCHAR(100)<br>`photo_path` VARCHAR(255)<br>`last_login_at` DATETIME<br>`password_changed_at` DATETIME<br>`updated_at` TIMESTAMP | Composite Keys:<br>`uq_students_school_id (school_id, id)`<br>`uq_students_code (school_id, student_code)`<br>`uq_students_admission (school_id, admission_no)`<br>`uq_students_login (school_id, login_id)` |
| **`fee_invoices`**| `due_date` DATE<br>`currency_code` VARCHAR(5) DEFAULT 'NPR'<br>`subtotal` DECIMAL(12,2)<br>`discount_total` DECIMAL(12,2)<br>`fine_total` DECIMAL(12,2) | Composite Key: `uq_invoice_school_id (school_id, id)` |
| **`exams`** | Added composite index for tenant integrity | Composite Key: `uq_exams_school_id (school_id, id)` |
| **`school_settings`**| `academic_year_label` VARCHAR(50)<br>`academic_year_start` DATE<br>`academic_year_end` DATE<br>`calendar_type` VARCHAR(20) DEFAULT 'BIKRAM_SAMBAT'<br>`currency_code` VARCHAR(10) DEFAULT 'NPR'<br>`language_code` VARCHAR(10) DEFAULT 'ne'<br>`grading_profile` VARCHAR(50) DEFAULT 'NEB_STANDARD' | Preserved Primary Key |
| **`activity_logs`** | `school_id` INT<br>`actor_role` ENUM(...)<br>`actor_id` INT<br>`action` VARCHAR(100)<br>`target_type` VARCHAR(50)<br>`target_id` INT<br>`metadata` JSON | Preserved Primary Key |

---

## 4. Live Record Data Migration

Existing live records were evaluated and mapped:
1. **School Manager Migration:**
   - Existing staff row `id=1`, `role='manager'` for School 7 ("Abhishek Chaudhary", `MGR-007`) was inserted into `managers` table with all personal details, contact info, timestamps, and intact Bcrypt password hash.
   - Verified that `must_change_password` remained `0`.
2. **Super Admin Migration:**
   - Existing admin record `id=1` (`email='admin@sanskaar.io'`) was updated with `login_id = 'admin@sanskaar.io'`, `status = 'ACTIVE'`, and proper timestamps.

---

## 5. Comparative Schema Metrics

| Metric | Before V2 Migration | After V2 Migration | Net Change |
| :--- | :--- | :--- | :--- |
| **Total Tables** | 55 | 62 | +7 tables |
| **Role-Specific Identity Tables** | 1 (`staff_members`) | 6 (`admin`, `managers`, `principals`, `teachers`, `accountants`, `students`) | Role separation achieved |
| **Non-Login Support Tables** | 0 | 1 (`staff`) | Security boundary established |
| **Composite Multi-Tenant Keys** | 0 | 7 | Strict tenant isolation |
| **Nepal Localization Support** | None (Ad-hoc) | Standardized (Bikram Sambat, NPR, NEB) | Fully localized |
| **Data Loss Count** | 0 | 0 | **0 Records Lost** |

---

## 6. Migration Status

The live database migration has completed with 100% success. The database is in full compliance with the Sanskaar ERP V2 Schema specifications.
