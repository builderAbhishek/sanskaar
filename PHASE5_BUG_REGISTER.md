# SANSKAAR ERP v2.1 — PHASE 5 DEFECT & REMEDIATION REGISTER

**Document ID:** QA-P5-BR-01  
**Project:** Sanskaar ERP v2.1  
**Baseline Protection:** `school/staff.php` FROZEN | Production `sanskaar_db` PROTECTED  
**Date:** 2026-11-20  
**Compliance Standard:** Karpathy Guidelines (Root Cause Analysis, Surgical Fixes, File Backups, Verification Evidence)

---

## 1. Executive Summary

During Phase 5 Full Technical Functional Testing, automated end-to-end testing against `sanskaar_test_db` uncovered 5 technical defects across database schema mismatches, missing authentication library includes, and environment edge cases.

All 5 defects were isolated, investigated, and surgically remediated with timestamped `.bak` backups created prior to each edit. Zero business rules were altered to force tests to pass; all fixes restored alignment with the v2.1 architectural specifications and production database schema.

---

## 2. Defect Register

| Defect ID | Severity | Component / Area | Status | Impact |
|:---|:---:|:---|:---:|:---|
| **DEF-P5-01** | **HIGH** | Accountant & Principal Student Queries | **RESOLVED** | MySQL Error 1054: Unknown column `parent_name` |
| **DEF-P5-02** | **HIGH** | Principal Faculty Onboarding | **RESOLVED** | MySQL Error 1054: Unknown column `basic_salary` |
| **DEF-P5-03** | **CRITICAL** | Password Change across all 6 Portals | **RESOLVED** | PHP Fatal Error: Undefined function `sanskaar_v2_change_password()` |
| **DEF-P5-04** | **MEDIUM** | Test Automation Framework | **RESOLVED** | Windows OS reserved device name `PRN` preventing cookie persistence |
| **DEF-P5-05** | **LOW** | Student Notice Board Filtering | **RESOLVED** | Audience filter mismatch preventing student notice visibility |

---

## 3. Deep-Dive Defect Analysis & Remediation Details

### DEF-P5-01: Unknown Column `parent_name` in Student Queries

- **Severity:** HIGH
- **Affected Files:**
  1. `accountant/fee-collection.php` (Line 15)
  2. `accountant/fee-receipt.php` (Lines 16, 28)
  3. `accountant/pending-fees.php` (Line 69)
  4. `principal/parent-communication.php` (Lines 89, 106)
  5. `principal/admissions.php` (Lines 69, 81)
- **Root Cause:**
  The `students` table in Sanskaar ERP v2 stores parent identity across normalized fields: `father_name`, `father_phone`, `mother_name`, `mother_phone`, `guardian_name`, `parent_phone`. There is no column named `parent_name`. Legacy queries in these 5 files were directly executing `SELECT parent_name ...` or `INSERT INTO students (parent_name, ...)` resulting in MySQL Error 1054 (`Unknown column 'parent_name' in 'field list'`).
- **Surgical Fix:**
  - In `SELECT` queries, replaced `parent_name` with `COALESCE(guardian_name, father_name, 'Parent/Guardian') as parent_name`.
  - In `INSERT` queries (`admissions.php`), mapped the submitted parent name to `father_name` and `guardian_name`.
  - Preserved `.bak` backups for all 5 files.
- **Verification & Evidence:**
  - Verified POS fee collection (`TC-FIN-11`): Successfully loaded student record and processed fee payment without SQL errors.
  - Verified pending fee notices and receipt generation: Rendered guardian/parent names accurately.

---

### DEF-P5-02: Unknown Column `basic_salary` in `teachers` Table Insert

- **Severity:** HIGH
- **Affected File:** `principal/teachers.php` (Line 44)
- **Root Cause:**
  When a Principal added a new teacher via `principal/teachers.php`, the handler attempted to insert into `teachers (school_id, staff_code, name, email, phone, subject_specialization, qualification, basic_salary, status)`. However, in the v2 database architecture, `basic_salary` is managed in `staff_members.salary` and `staff_salaries.basic_salary`. The `teachers` table does not contain a `basic_salary` column, causing the insert to throw a fatal PDO exception.
- **Surgical Fix:**
  - Removed `basic_salary` from the `INSERT INTO teachers` query.
  - Retained `salary` persistence in the synchronized dual-table write to `staff_members`.
  - Backup preserved: `principal/teachers.php.bak`.
- **Verification & Evidence:**
  - Verified Faculty Onboarding (`TC-MIRR-01`): Successfully enrolled teacher `Ram Sharma` (`TCH-NEW-01`), simultaneously populating `teachers` and `staff_members` with identical staff codes.

---

### DEF-P5-03: Undefined Function `sanskaar_v2_change_password()` Across All 6 Portals

- **Severity:** CRITICAL
- **Affected Files:**
  1. `accountant/change-password.php`
  2. `admin/change-password.php`
  3. `principal/change-password.php`
  4. `school/change-password.php`
  5. `student/change-password.php`
  6. `teacher/change-password.php`
- **Root Cause:**
  All 6 portal `change-password.php` files invoked `sanskaar_v2_change_password($pdo, $role, $userId, $currentPassword, $newPassword)`. However, none of the files included `config/auth_service.php` (where the function is declared). This resulted in an uncaught PHP fatal error:
  `Fatal error: Uncaught Error: Call to undefined function sanskaar_v2_change_password() in .../change-password.php`
  This completely blocked users from resetting their passwords or clearing their `must_change_password = 1` mandatory first-login status.
- **Surgical Fix:**
  - Added `require_once __DIR__ . '/../config/auth_service.php';` at the top of all 6 `change-password.php` files.
  - Backups preserved: `.bak` for each of the 6 files.
- **Verification & Evidence:**
  - Verified Mandatory Password Reset (`TC-AUTH-09`): User with `must_change_password = 1` was intercepted, submitted a new secure password, successfully updated password hash in the database, cleared the flag to 0, and gained access to the dashboard.

---

### DEF-P5-04: Windows OS Reserved Device Name `PRN` in Cookie Files

- **Severity:** MEDIUM (Test Harness)
- **Affected File:** `scratch/phase5_full_test_suite.php`
- **Root Cause:**
  On Windows operating systems, `PRN` is a legacy reserved DOS device name (referring to the system printer, alongside `CON`, `AUX`, `NUL`, etc.). When cURL attempted to persist Principal session cookies to `scratch/cookies/prn.txt`, Windows refused file creation. As a result, Principal session cookies were never stored, causing all subsequent Principal HTTP requests to fail authentication.
- **Surgical Fix:**
  - Renamed cookie file to `scratch/cookies/sess_principal.txt`.
  - Also standardized all cookie files: `sess_admin.txt`, `sess_mgr.txt`, `sess_acc.txt`, `sess_tch.txt`, `sess_stu.txt`.
- **Verification & Evidence:**
  - Principal authentication cookies persisted cleanly; all 13 Principal test cases passed.

---

### DEF-P5-05: Notice Board Audience Filtering Mismatch

- **Severity:** LOW (Configuration Alignment)
- **Affected File:** `student/notices.php` / Test Data Seed
- **Root Cause:**
  `student/notices.php` enforces strict audience-level confidentiality:
  `WHERE school_id = ? AND (audience IN ('All', 'All School', 'Students', 'Students & Parents') OR audience LIKE '%Student%' ...)`
  The initial synthetic test notice was created with `audience = 'Parents'`, meaning it was correctly and intentionally hidden from students. The test case expected students to see the notice.
- **Surgical Fix:**
  - Seeded synthetic notice with `audience = 'Students & Parents'`.
  - Confirmed that role-based notice confidentiality works as intended: students see notices meant for them and are shielded from parent-only communications.
- **Verification & Evidence:**
  - Verified Notice Board Retrieval (`TC-UI-03`): `TEST_NOTICE_ACADEMIC` retrieved and displayed with category and publish date.

---

## 4. Protected Baseline Verification

| Protected Component | Status | Verification Mechanism |
|:---|:---:|:---|
| `school/staff.php` | **100% UNTOUCHED** | Verified via `git status` — file is clean and unmutated |
| Production `sanskaar_db` | **100% UNTOUCHED** | Verified via SQL row counts — 0 test records inserted |
| School ID 7 Production Data | **100% INTACT** | Bhartiya Institute of Technology records unaltered |
| Prior Sign-off Reports | **PRESERVED** | Phase 1–4 reports intact in repository root |
