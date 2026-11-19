# SANSKAAR ERP — V2 MIGRATION RISKS, ISSUES & RESOLUTION STRATEGY
**Document Reference:** `V2-ISSUES-2083`  
**Purpose:** Pre-Migration Risk Ledger & Defensive Measures

---

## 1. Identified Risks & Architectural Edge-Cases

### Issue 1: Preservation of School ID 7
- **Risk:** Existing school "Bhartiya Institute of Technology" has `id = 7`. Any naive re-import or re-seeding might assign ID 1, corrupting relationships with existing manager, settings, and logs.
- **Resolution Strategy:** The migration script updates `schools` strictly in-place via `ALTER TABLE` and `UPDATE`. `AUTO_INCREMENT` is never reset to 1. All dependent records retain `school_id = 7`.

### Issue 2: `admin.login_id` NOT NULL & UNIQUE Constraint
- **Risk:** In V2, `admin.login_id` is `VARCHAR(190) NOT NULL UNIQUE`. In the live table, `login_id` does not exist. Directly adding a `NOT NULL` column would fail if existing rows have empty values.
- **Resolution Strategy:**
  1. `ALTER TABLE admin ADD COLUMN login_id VARCHAR(190) NULL AFTER name;`
  2. `UPDATE admin SET login_id = email WHERE login_id IS NULL OR login_id = '';`
  3. `ALTER TABLE admin MODIFY COLUMN login_id VARCHAR(190) NOT NULL;`
  4. `ALTER TABLE admin ADD UNIQUE KEY uq_admin_login (login_id);`

### Issue 3: Status ENUM Value Capitalization
- **Risk:** The live database uses title-case values (`'Active'`, `'Inactive'`, `'Suspended'`, `'On_Leave'`), whereas V2 defines uppercase values (`'ACTIVE'`, `'INACTIVE'`, `'SUSPENDED'`, `'ON_LEAVE'`).
- **Resolution Strategy:** The migration script updates all existing status records:
  ```sql
  UPDATE schools SET status = UPPER(status);
  UPDATE admin SET status = UPPER(status);
  ```
  And PHP login queries will perform case-insensitive checks or check both uppercase and title case: `UPPER(status) = 'ACTIVE'`.

### Issue 4: Employee Code vs. Staff Code Discrepancy
- **Risk:** Legacy `staff_members` used `staff_code` (e.g. `MGR-007`). V2 role tables use `employee_code`.
- **Resolution Strategy:**
  - In database: Migrated into `employee_code`.
  - In PHP code: Code updated to read `employee_code`, with a fallback `$user['employee_code'] ?? $user['staff_code']` for maximum stability during the transition.

### Issue 5: Staff & Clerk Non-Login Enforcement
- **Requirement:** V2 explicitly removes `login_id` and `password_hash` from the `staff` table. Staff and Clerks must not be able to log in.
- **Resolution Strategy:**
  - Table `staff` has no credential fields.
  - No `login.php` exists for `/staff/`.
  - Attempts to authenticate using staff codes in other portals will be rejected because those portals only query their respective tables (`managers`, `teachers`, `accountants`, `principals`).

### Issue 6: Parent Non-Login Architecture
- **Requirement:** Parents do not have an independent login table or portal.
- **Resolution Strategy:**
  - Parent contact and family details (`father_name`, `father_phone`, `mother_name`, `mother_phone`, `guardian_name`, `guardian_phone`, `guardian_email`) are stored directly on the `students` table.
  - No `/parent/` login portal exists. Parents access student details via student credentials or receive direct Sparrow SMS alerts.

---

## 2. Emergency Rollback Protocol

If an unrecoverable failure occurs at any stage during the live migration:
1. Roll back the active database transaction (`$pdo->rollBack()`).
2. If schema changes were committed, restore the complete verified pre-migration backup:
   - Backup Path: `backups/sanskaar_db_pre_v2_migration_20261118_192532.sql`
   - Command: `php scripts/restore_backup.php backups/sanskaar_db_pre_v2_migration_20261118_192532.sql`
3. Verify that School 7 and Manager 1 are restored to active status.
