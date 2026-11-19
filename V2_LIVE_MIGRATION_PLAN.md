# SANSKAAR ERP — LIVE DATABASE V2 MIGRATION PLAN
**Document Reference:** `V2-MIGRATION-PLAN-2083`  
**Target Environment:** XAMPP, PHP 8.2+, MySQL 8.0+  
**Target Database:** `sanskaar_db` (Live Migration In-Place)  
**Safety Protocol:** Strictly Non-Destructive | Zero Downtime Data Preservation

---

## 1. Migration Strategy & Safety Rules

1. **In-Place Incremental Alterations:**
   The live database `sanskaar_db` is updated incrementally. `schools` table is **NEVER** dropped or truncated.
2. **Verified Backup Baseline:**
   Backup snapshot verified at:  
   `backups/sanskaar_db_pre_v2_migration_20261118_192532.sql` (73.99 KB, 55 tables, 48 rows, School 7 + Manager verified).
3. **Additive First, Restrictive Later:**
   New tables are created and columns added *before* foreign keys or unique constraints are applied.
4. **Transaction-Wrapped Data Migration:**
   Record transformations (e.g. copying manager from `staff_members` to `managers`) execute inside transactions with rollback safeguards.

---

## 2. Step-by-Step Execution Sequence

```mermaid
flowchart TD
    S0[Step 0: Pre-Flight Verification & Backup Check] --> S1[Step 1: Create Role-Specific Tables]
    S1 --> S2[Step 2: Migrate staff_members to managers/principals/teachers/accountants/staff]
    S2 --> S3[Step 3: Update schools & admin Tables]
    S3 --> S4[Step 4: Update classes, sections, subjects & students]
    S4 --> S5[Step 5: Create fee_invoice_items & fee_payments]
    S5 --> S6[Step 6: Update school_settings & activity_logs]
    S6 --> S7[Step 7: Enforce Composite Unique Keys & Foreign Keys]
    S7 --> S8[Step 8: Post-Migration Integrity Audit]
```

### Step 1: Create Missing Role-Specific Tables
Create the role-separated identity tables defined in V2 SQL:
- `managers` (School Managers, Login: YES)
- `principals` (Principals, Login: YES)
- `teachers` (Teachers, Login: YES)
- `accountants` (Accountants, Login: YES)
- `staff` (Staff & Clerk, Login: NO)

All school-level tables carry `school_id`, `employee_code`, `login_id`, `password_hash`, `must_change_password`, and composite unique key `(school_id, id)`.

### Step 2: Data Migration from `staff_members`
Execute transaction-safe data extraction from `staff_members`:
```sql
-- Migrate School Manager (Abhishek Chaudhary, ID 1, School 7)
INSERT INTO managers (
    id, school_id, employee_code, name, login_id, email, password_hash,
    must_change_password, phone, designation, status, joining_date, photo_path, created_at, updated_at
)
SELECT 
    id, school_id, staff_code, name, email, email, password_hash,
    must_change_password, phone, designation, UPPER(status), NULL, photo, created_at, NOW()
FROM staff_members
WHERE role = 'School_Manager';
```
*(Verify row count: exactly 1 manager migrated into `managers` table with ID 1 and School ID 7).*

### Step 3: Incremental Update of `schools` & `admin`
1. **`schools` Table:**
   - Add V2 columns if missing: `country_code`, `currency_code`, `timezone`, `locale`, `calendar_type`, `education_board`.
   - Set values for School 7:
     ```sql
     UPDATE schools SET 
         country_code = 'NP',
         currency_code = 'NPR',
         timezone = 'Asia/Kathmandu',
         locale = 'en',
         calendar_type = 'BIKRAM_SAMBAT',
         education_board = 'NEB',
         status = 'ACTIVE'
     WHERE id = 7;
     ```
   - Add index `KEY idx_schools_status_country (status, country_code)`.
2. **`admin` Table:**
   - Add column `login_id VARCHAR(190) NULL AFTER name`.
   - Populate `UPDATE admin SET login_id = email WHERE login_id IS NULL OR login_id = '';`.
   - Alter `login_id VARCHAR(190) NOT NULL`.
   - Add unique index `UNIQUE KEY uq_admin_login (login_id)`.
   - Add `password_changed_at DATETIME DEFAULT NULL` and `updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.

### Step 4: Academic Hierarchy & Student Schema Harmonization
1. **`classes` Table:**
   - Add `sort_order SMALLINT DEFAULT NULL`.
   - Add `UNIQUE KEY uq_classes_school_id (school_id, id)`.
2. **`sections` Table:**
   - Add `UNIQUE KEY uq_sections_school_id (school_id, id)`.
   - Add foreign key referencing `classes(school_id, id)`.
3. **`subjects` Table:**
   - Add `UNIQUE KEY uq_subjects_school_id (school_id, id)`.
   - Add foreign key referencing `classes(school_id, id)`.
4. **`students` Table:**
   - Add missing V2 columns: `login_id`, `date_of_birth`, `date_of_birth_local`, `admission_date`, `academic_year_id`, `father_phone`, `mother_phone`, `guardian_relation`, `guardian_email`, `photo_path`, `password_changed_at`, `updated_at`.
   - Add composite unique keys: `uq_students_school_id (school_id, id)`, `uq_students_code (school_id, student_code)`, `uq_students_admission (school_id, admission_no)`, `uq_students_login (school_id, login_id)`.
   - Add foreign keys referencing `classes(school_id, id)` and `sections(school_id, id)`.

### Step 5: Financial Tables Setup
1. **`fee_invoices`:**
   - Add `subtotal DECIMAL(14,2) NOT NULL DEFAULT 0`.
   - Add `discount_total DECIMAL(14,2) NOT NULL DEFAULT 0`.
   - Add `fine_total DECIMAL(14,2) NOT NULL DEFAULT 0`.
   - Add `currency_code CHAR(3) NOT NULL DEFAULT 'NPR'`.
   - Add `UNIQUE KEY uq_invoice_school_id (school_id, id)`.
2. **`fee_invoice_items`:**
   - Create table with `(school_id, invoice_id)` foreign key referencing `fee_invoices(school_id, id) ON DELETE CASCADE`.
3. **`fee_payments`:**
   - Create table with foreign key referencing `fee_invoices(school_id, id)` and `accountants(school_id, id)`.

### Step 6: Settings, Logs & Dependent Tables
1. **`school_settings`:**
   - Harmonize columns with V2: add `academic_year_label`, `academic_year_start`, `academic_year_end`, `calendar_type`, `currency_code`, `language_code`, `grading_profile`.
2. **`activity_logs`:**
   - Add V2 audit columns: `school_id`, `actor_role`, `actor_id`, `target_type`, `target_id`, `metadata`.

---

## 3. Rollback & Verification Protocol

- If any step throws an unexpected database exception, the script will automatically roll back the active transaction and output the exact error.
- Because a full SQL backup has been verified, restoration can be triggered instantly via:
  ```powershell
  php scripts/restore_backup.php backups/sanskaar_db_pre_v2_migration_20261118_192532.sql
  ```
