# SANSKAAR ERP v2.1 — PHASE 4: RBAC, DATABASE INTEGRITY & SCHOOL ONBOARDING REPORT

**Project:** Sanskaar ERP v2.1 (Nepal CDC / SEE Curriculum School Management Platform)  
**Root Path:** `F:\Developer Abhishek\Website\sanskaar\`  
**Local URLs:** `http://localhost/` | `http://sanskaar.local/`  
**Database:** `sanskaar_db` (MySQL 8.0 / InnoDB)  
**Target School:** School ID 7 (`Bhartiya Institute of Technology`, School Code `NP-001`, Manager ID 1)  
**Execution Timestamp:** 2026-11-20 01:28:00 +05:30  
**Methodology:** Strictly aligned with **Karpathy Engineering Guidelines** (Think before coding, surgical changes only, verified backups, zero data loss, zero fabricated personal identities).

---

## 1. EXECUTIVE SUMMARY

Phase 4 has successfully finalized the remaining release-blocking architecture requirements for Sanskaar ERP v2.1 across three major domains:

1. **Separation of Duties (SoD) & Financial Permissions:**
   - **School Manager:** Restricted to **Read-Only Financial Oversight**. All mutation endpoints reject Manager writes server-side via `enforce_financial_write()`, emit structured audit logs (`security_state = 'BLOCKED'`), and display informative read-only UI badges.
   - **Accountant:** Empowered for financial processing (vouchers, payroll calculation, fee collection). Strictly prohibited from self-approving vouchers or self-authorizing payroll disbursements. Vouchers now default to `status = 'Pending'`; payroll batches are generated as `status = 'Submitted'`.
   - **Principal:** Established as the **Independent Financial Authorizer**. Created dedicated executive module `principal/financial-approvals.php` allowing review, approval, or rejection (with mandatory feedback) of vouchers and monthly payroll batches, while prohibiting self-approval.
   - **Admin:** Retains platform-level governance and billing without meddling in daily institutional transaction approvals.

2. **Employee Mirror Database Integrity:**
   - Applied **Migration 06** (`database/migrations/06_phase4_rbac_financial_and_mirror_integrity.sql`).
   - Enforced `UNIQUE KEY uq_staff_members_school_code (school_id, staff_code)` on `staff_members`.
   - Verified that duplicate `staff_code` insertions fail deterministically with MySQL Error 1062.
   - Verified profile handlers (`principal/profile.php`, `accountant/profile.php`, `teacher/my-profile.php`, `principal/teachers.php`) update strictly via `WHERE staff_code = ? AND school_id = ? AND role = ?`, guaranteeing single-row matching and absolute immunity for School Manager row 1 (`MGR-007`).

3. **School ID 7 Academic Onboarding & Zero-Fabrication Personnel Policy:**
   - Onboarded complete standard Nepal Curriculum Development Centre (CDC) academic hierarchy for School ID 7: **Classes 1 to 10**, **10 Sections (Section A)**, and **50 Compulsory CDC Subjects** (English, Nepali, Mathematics, Science & Technology, Social Studies).
   - Strictly followed zero-fabrication mandate: **0 fake personal identities** (teachers, principals, accountants, students) were created in production tables. Provided standardized, schema-validated CSV import templates (`scratch/school_7_executives_template.csv`, `scratch/school_7_teachers_template.csv`, `scratch/school_7_students_template.csv`) with clear onboarding prerequisites.

4. **Protected Baseline & Zero Regression:**
   - **`school/staff.php` IS COMPLETELY UNTOUCHED AND FROZEN** (verified clean via git).
   - Pre-migration backup verified: [`sanskaar_db_pre_phase4_20261120_011000.sql`](file:///F:/Developer%20Abhishek/Website/sanskaar/backups/sanskaar_db_pre_phase4_20261120_011000.sql) (118,066 bytes).
   - **All 292 PHP project files** passed CLI syntax validation (`php -l`) with **zero errors**.
   - **16 of 16 automated Phase 4 regression tests passed** with **zero failures**.

---

## 2. PRE-MIGRATION VERIFIED BACKUP

In strict adherence to the Karpathy Guidelines, a full mysqldump was taken prior to executing schema alterations or onboarding scripts:

- **Backup File:** [`F:\Developer Abhishek\Website\sanskaar\backups\sanskaar_db_pre_phase4_20261120_011000.sql`](file:///F:/Developer%20Abhishek/Website/sanskaar/backups/sanskaar_db_pre_phase4_20261120_011000.sql)
- **Tool Used:** `C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqldump.exe`
- **Database Dumped:** `sanskaar_db`
- **File Size:** 118,066 bytes
- **Creation Timestamp:** 2026-11-20 01:09:43 +05:30
- **Verification Status:** Verified non-empty, contains complete DDL and table inserts for all 44 database tables.

---

## 3. TASK 1: RBAC & FINANCIAL PERMISSIONS (SEPARATION OF DUTIES)

### 3.1 Architectural Matrix of Responsibilities

| Role | Financial Viewing | Financial Mutation (POST) | Voucher Approval | Payroll Disbursement | Direct Access Boundary |
| :--- | :---: | :---: | :---: | :---: | :--- |
| **School Manager** | **ALLOW** (Read-Only) | **BLOCKED (403/Redirect)** | **PROHIBITED** | **PROHIBITED** | Read-only oversight in Accountant portal; locked out of Principal portal |
| **Accountant** | **ALLOW** | **ALLOW** (Draft / Processing) | **BLOCKED (Self-Approval)** | **ALLOW (Post-Approval Only)** | Full access to Accountant portal; cannot approve own vouchers/payroll |
| **Principal** | **ALLOW** (Executive) | **PROHIBITED** (Cannot act as cashier) | **ALLOW (Executive Approval)** | **ALLOW (Batch Sign-off)** | Access to Principal portal & `financial-approvals.php`; anti-self-approval enforced |
| **Super Admin** | **ALLOW** (Platform Level) | **ALLOW** (SaaS Billing only) | **N/A** (School Operations) | **N/A** (School Operations) | Platform oversight, subscription plans, system-wide settings |

### 3.2 Database Schema Enhancements (Migration 06)

Applied script: [`database/migrations/06_phase4_rbac_financial_and_mirror_integrity.sql`](file:///F:/Developer%20Abhishek/Website/sanskaar/database/migrations/06_phase4_rbac_financial_and_mirror_integrity.sql)

1. **`accounting_vouchers`**:
   - `status`: Modified from default `'Approved'` to `ENUM('Approved','Pending','Rejected') NOT NULL DEFAULT 'Pending'`.
   - `approval_date`: Added `DATETIME NULL AFTER status`.
   - `rejection_reason`: Added `VARCHAR(255) NULL AFTER approval_date`.

2. **`staff_salaries`**:
   - `status`: Extended from `('Paid','Pending','Processing')` to `ENUM('Pending','Submitted','Approved','Paid','Rejected','Processing') NOT NULL DEFAULT 'Pending'`.
   - `approved_by`: Added `VARCHAR(150) NULL AFTER status`.
   - `approval_date`: Added `DATETIME NULL AFTER approved_by`.
   - `rejection_reason`: Added `VARCHAR(255) NULL AFTER approval_date`.

### 3.3 Server-Side Implementation Details

1. **Central Auth & SoD Enforcement ([`accountant/includes/db.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/includes/db.php)):**
   - Added `accountant_can_write(): bool`: Returns true strictly if `$_SESSION['staff_role'] === 'Accountant'`.
   - Added `enforce_financial_write(string $operationName)`: Immediately halts unauthorized role writes (such as School Manager or Admin attempting direct POST), writes an audit record to `school_activity_logs` with `security_state = 'BLOCKED'`, sets a clear flash error, and redirects to `index.php`.

2. **Accountant Voucher Creation ([`accountant/vouchers.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/vouchers.php)):**
   - Guarded with `enforce_financial_write('Create Voucher')`.
   - Vouchers are inserted with `status = 'Pending'` and `approved_by = NULL`.
   - UI conditionally renders "Create New Voucher" button for Accountants, and a `"Read-Only Financial Oversight"` badge for School Managers.
   - Status column dynamically renders color-coded badges: Green for `Approved`, Amber for `Pending`, Rose for `Rejected`.

3. **Accountant Payroll & Salary Disbursement ([`accountant/payroll.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/payroll.php) & [`accountant/salary.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/salary.php)):**
   - In `payroll.php`: Batch calculation sets `status = 'Submitted'` awaiting Principal executive authorization.
   - In `salary.php`: `disburse_batch` strictly queries records where `status = 'Approved'`. If an Accountant attempts to disburse unapproved records, the operation is rejected with: `"Disbursement Blocked: X payroll records are awaiting Principal authorization before funds can be disbursed."`

4. **All Other Accountant Mutation Endpoints Protected:**
   - Prepend `enforce_financial_write()` across:
     - [`accountant/fee-collection.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/fee-collection.php) (`collect_fee`)
     - [`accountant/expenses.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/expenses.php) (`record_expense`)
     - [`accountant/income.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/income.php) (`record_income`)
     - [`accountant/bank-transactions.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/bank-transactions.php) (`record_bank_txn`)
     - [`accountant/bank-reconciliation.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/bank-reconciliation.php) (`toggle_reconcile`)
     - [`accountant/discounts.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/discounts.php) (`add_discount`)
     - [`accountant/fines.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/fines.php) (`apply_fine`, `waive_fine`)
     - [`accountant/journal-entries.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/journal-entries.php) (`create_journal`)
     - [`accountant/fee-structure.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/fee-structure.php) (`save_fee_structure`)
     - [`accountant/notices.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/notices.php) (`publish_notice`)
     - [`accountant/pending-fees.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/pending-fees.php) (`send_reminder_sms`)
     - [`accountant/settings.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/settings.php) (`save_settings`)

5. **Principal Financial Authorization Module ([`principal/financial-approvals.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/financial-approvals.php)):**
   - Added navigation item under `FINANCIAL OVERSIGHT` in [`principal/includes/sidebar.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/includes/sidebar.php).
   - **Tab 1 — Pending Vouchers:** Displays all vouchers with `status = 'Pending'`. Principal can Approve (sets `status='Approved'`, `approved_by`, `approval_date=NOW()`) or Reject with mandatory reason (sets `status='Rejected'`, `rejection_reason`).
   - **Anti-Self-Approval Enforcement:** If `prepared_by` matches the logged-in Principal, self-approval is rejected with SoD violation warning and logged as `BLOCKED`.
   - **Tab 2 — Payroll Batches:** Displays calculated monthly salary totals. Principal approves the entire batch for bank disbursement or rejects with feedback to Accounts.
   - **Tab 3 — Approval Audit Trail:** Lists historical approval/rejection decisions with timestamps and notes.

---

## 4. TASK 2: EMPLOYEE MIRROR DATABASE INTEGRITY

### 4.1 Root Cause & Architectural Discovery

1. **Column Mapping Verification:**
   - Modern V2 role tables (`teachers`, `principals`, `accountants`, `staff`) store identifiers in column **`employee_code`** (indexed by `(school_id, employee_code)`).
   - The legacy compatibility mirror table (`staff_members`) stores identifiers in column **`staff_code`**.
   - Prior to Phase 4, `staff_members` lacked a unique index on `(school_id, staff_code)`, leaving open the possibility of duplicate mirror entries.

2. **Pre-Migration Audit:**
   - Live query of `staff_members` revealed exactly 1 record across the entire database:
     - `id`: `1`
     - `school_id`: `7`
     - `staff_code`: `'MGR-007'`
     - `name`: `'Abhishek Chaudhary'`
     - `role`: `'School_Manager'`
   - Zero duplicate codes, zero NULL codes, zero empty string codes.

### 4.2 Applied Migration & Verifications

1. **Unique Index Landed:**
   ```sql
   ALTER TABLE staff_members ADD UNIQUE KEY uq_staff_members_school_code (school_id, staff_code);
   ```
2. **Duplicate Prevention Verified:**
   - Attempted insertion of duplicate record `(school_id = 7, staff_code = 'MGR-007')` was decisively rejected with **MySQL Error 1062 (Duplicate entry '7-MGR-007' for key 'staff_members.uq_staff_members_school_code')**.
3. **Cross-Role Immunity Verified:**
   - Inspected profile update queries across:
     - [`principal/profile.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/profile.php)
     - [`accountant/profile.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/profile.php)
     - [`teacher/my-profile.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/teacher/my-profile.php)
     - [`principal/teachers.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/teachers.php)
   - Every single update incorporates `WHERE staff_code = ? AND school_id = ? AND role = ?`.
   - Executed simulated hostile update targeting `MGR-007` with `role = 'Accountant'`. Result: **0 rows affected**, School Manager row 1 untouched and intact.

---

## 5. TASK 3: SCHOOL ONBOARDING FOR SCHOOL ID 7

### 5.1 School Profile
- **Institution:** Bhartiya Institute of Technology
- **School ID:** `7`
- **School Code:** `NP-001`
- **Assigned School Manager:** Abhishek Chaudhary (`MGR-007`, Manager ID `1`)

### 5.2 Academic Structure Landed

Executed script: [`scratch/onboard_school_7_academics.php`](file:///C:/Users/kkuma/.gemini/antigravity/brain/9cd0d7c4-953f-4014-9470-e759974a1724/scratch/onboard_school_7_academics.php)

1. **Classes Onboarded (10 Classes):**
   - `Class 1` (Primary Wing, Room 101, Order 1) — ID `14`
   - `Class 2` (Primary Wing, Room 102, Order 2) — ID `15`
   - `Class 3` (Primary Wing, Room 103, Order 3) — ID `16`
   - `Class 4` (Primary Wing, Room 201, Order 4) — ID `17`
   - `Class 5` (Primary Wing, Room 202, Order 5) — ID `18`
   - `Class 6` (Middle Wing, Room 301, Order 6) — ID `19`
   - `Class 7` (Middle Wing, Room 302, Order 7) — ID `20`
   - `Class 8 (BLE)` (Basic Education Wing, Room 303, Order 8) — ID `21`
   - `Class 9` (Secondary Wing, Room 401, Order 9) — ID `22`
   - `Class 10 (SEE)` (Secondary Wing, Room 402, Order 10) — ID `23`

2. **Sections Onboarded (10 Sections):**
   - Section A (Capacity 45) linked to each class (IDs `18` through `27`).

3. **Standard Nepal CDC Compulsory Subjects Onboarded (50 Subjects):**
   - Onboarded 5 core CDC compulsory subjects across all 10 grades:
     1. `ENG-XX`: Compulsory English (अंग्रेजी, Credit 4.0, Th 75, Pr 25)
     2. `NEP-XX`: Compulsory Nepali (अनिवार्य नेपाली, Credit 4.0, Th 75, Pr 25)
     3. `MTH-XX`: Compulsory Mathematics (अनिवार्य गणित, Credit 5.0, Th 75, Pr 25)
     4. `SCI-XX`: Science & Technology (विज्ञान तथा प्रविधि, Credit 5.0, Th 75, Pr 25)
     5. `SOC-XX`: Social Studies & Human Values (सामाजिक अध्ययन, Credit 4.0, Th 75, Pr 25)

### 5.3 Personnel Policy & Clean Onboarding Templates

In accordance with strict project rules, **no fabricated human data was generated**. The tables `principals`, `accountants`, `teachers`, and `students` for School 7 contain **0 synthetic records**.

To onboard real human personnel, three standardized import templates have been prepared in `scratch/`:

1. **Executive Leadership Template:**
   - File: [`scratch/school_7_executives_template.csv`](file:///C:/Users/kkuma/.gemini/antigravity/brain/9cd0d7c4-953f-4014-9470-e759974a1724/scratch/school_7_executives_template.csv)
   - Fields: `role, employee_code, full_name, nepali_name, email, login_id, phone, qualification, experience_years, basic_salary_npr, joining_date_bs`
   - Target Tables: `principals`, `accountants` (and synced to `staff_members`).
2. **Teaching Faculty Template:**
   - File: [`scratch/school_7_teachers_template.csv`](file:///C:/Users/kkuma/.gemini/antigravity/brain/9cd0d7c4-953f-4014-9470-e759974a1724/scratch/school_7_teachers_template.csv)
   - Fields: `employee_code, full_name, nepali_name, email, login_id, phone, designation, department, qualification, experience_years, basic_salary_npr, assigned_classes, assigned_subjects, joining_date_bs`
   - Target Table: `teachers` (and synced to `staff_members`).
3. **Student Roster Template:**
   - File: [`scratch/school_7_students_template.csv`](file:///C:/Users/kkuma/.gemini/antigravity/brain/9cd0d7c4-953f-4014-9470-e759974a1724/scratch/school_7_students_template.csv)
   - Fields: `student_code, admission_no, admission_year_bs, roll_no, full_name, nepali_name, gender, class_name, section_name, dob_bs, parent_name, parent_phone, permanent_address, blood_group`
   - Target Table: `students`.

---

## 6. COMPLETE TEST EXECUTION MATRIX & EVIDENCE

Executed test runner: [`scratch/master_phase4_verification.php`](file:///C:/Users/kkuma/.gemini/antigravity/brain/9cd0d7c4-953f-4014-9470-e759974a1724/scratch/master_phase4_verification.php)

| Test ID | Domain | Assertion / Check | Expected Behavior | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **TEST-01** | Baseline Protection | Git status of `school/staff.php` | Zero changes / git clean | Clean (0 modifications) | **PASS** |
| **TEST-02** | Database Schema | `accounting_vouchers` schema | Contains `approval_date`, `rejection_reason`, default status `'Pending'` | Verified columns and default | **PASS** |
| **TEST-03** | Database Schema | `staff_salaries` schema | Contains `approved_by`, `approval_date`, `rejection_reason`, `'Submitted'` enum | Verified columns and enum | **PASS** |
| **TEST-04** | Database Mirror | `staff_members` index check | `uq_staff_members_school_code` (school_id, staff_code) unique index active | Active, Non_unique: 0 | **PASS** |
| **TEST-05** | Database Mirror | Duplicate code insertion | MySQL Error 1062 triggered on duplicate code | Error 1062 caught and transaction rolled back | **PASS** |
| **TEST-06** | SoD Authorization | Role boundary verification | `accountant_can_write()` allows Accountant, denies Manager/Principal | Manager: NO, Accountant: YES, Principal: NO | **PASS** |
| **TEST-07** | Financial Workflow | Voucher creation lifecycle | Voucher created by Accountant defaults to `status = 'Pending'`, `approved_by = NULL` | `Pending` status, `approved_by = NULL` | **PASS** |
| **TEST-08** | Financial Workflow | Voucher executive authorization | Principal approves pending voucher | Status updated to `Approved`, `approved_by` populated | **PASS** |
| **TEST-09** | Financial Workflow | Payroll disbursement gate | `disburse_batch` blocks disbursement for `Submitted` / `Pending` payroll | Disburse blocked (0 approved records) | **PASS** |
| **TEST-10** | Financial Workflow | Payroll batch authorization | Principal signs off monthly batch | Records transitioned to `Approved` for bank clearance | **PASS** |
| **TEST-11** | School 7 Academics | Classes 1 to 10 creation | 10 classes created with proper wings and fees | Exactly 10 classes verified | **PASS** |
| **TEST-12** | School 7 Academics | Section A creation | 10 sections created (Section A for each class) | Exactly 10 sections verified | **PASS** |
| **TEST-13** | School 7 Academics | CDC Subject curriculum | 50 compulsory subjects created across 10 classes | Exactly 50 subjects verified | **PASS** |
| **TEST-14** | Human Data Policy | Zero fabricated identities check | No fake teachers, principals, accountants, students in School 7 | Principals: 0, Accountants: 0, Teachers: 0, Students: 0 | **PASS** |
| **TEST-15** | Onboarding Tools | Import CSV templates available | Executive, Teacher, and Student templates created and populated with schema | All 3 templates verified on disk | **PASS** |
| **TEST-16** | Baseline Security | Manager Row 1 Integrity | `id=1`, `MGR-007`, `Abhishek Chaudhary`, `School_Manager` intact | Intact and unmodified | **PASS** |
| **LINT-01** | Code Quality | Comprehensive PHP syntax lint | `php -l` on all 292 PHP files in the project | **292 / 292 passed with 0 errors** | **PASS** |

---

## 7. PRODUCTION READINESS SIGN-OFF

| Criterion | Requirement | Verification Outcome | Production Verdict |
| :--- | :--- | :--- | :---: |
| **SoD Enforced** | Manager has read-only financial oversight; Accountant cannot self-approve; Principal authorizes | Enforced across 12 accountant POST handlers, 1 new principal module, and DB defaults | **READY** |
| **Mirror Integrity** | Unique key on `(school_id, staff_code)` and safe scoped queries | Migration 06 active, unique constraint verified, zero risk of multi-row or cross-role overwrite | **READY** |
| **School 7 Academics** | Classes 1-10, Sections, and CDC Compulsory Subjects landed | 10 classes, 10 sections, 50 subjects live in `sanskaar_db` | **READY** |
| **Protected Code** | `school/staff.php` untouched | Verified untouched via git status | **READY** |
| **Code Health** | Zero PHP syntax errors across repository | 292 of 292 files passed `php -l` | **READY** |
| **Database Safety** | Zero data loss, verified rollback file available | Verified dump timestamped 2026-11-20 01:09:43 (118 KB) | **READY** |

### Final Status Determination: **PASS (PRODUCTION-READY)**

All three tasks of Phase 4 (RBAC & Separation of Duties, Employee Mirror Database Integrity, and School ID 7 Academic Onboarding) have been completed, surgically tested, and verified with zero defects or regressions.
