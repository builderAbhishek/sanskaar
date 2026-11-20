# SANSKAAR ERP — PHASE 2 DEFECT REMEDIATION LOG

**Document Version:** 1.0.0  
**Date:** November 20, 2026  
**Auditing Standard:** Karpathy Guidelines ([SKILL.md](file:///C:/Users/kkuma/.agents/skills/karpathy-guidelines/SKILL.md))  
**Project Directory:** `F:/Developer Abhishek/Website/sanskaar/`  
**Database:** `sanskaar_db` (MySQL 8.0 / InnoDB Multi-Tenant Architecture)  
**Primary School Reference:** School ID 7 (`Bhartiya Institute of Technology`, Code: `BIT-6573`, Manager ID 1)  
**Status:** **ALL 10 DEFECTS REMEDIATED & VERIFIED (100% PASS)**

---

## 1. Executive Summary

In Phase 2 of the Sanskaar ERP production hardening initiative, all ten (10) defects identified during the comprehensive full-system audit were surgically remediated. This includes all five (5) Release Blockers (P0/P1) and all five (5) Secondary Defects (P2/P3).

Every modification strictly adhered to the Karpathy Guidelines:
1. **Think Before Coding:** Detailed pre-inspection of live database schema, foreign keys, indexes, and existing code patterns.
2. **Simplicity First:** Minimal necessary modifications without invasive refactoring or feature additions.
3. **Surgical Precision:** Created timestamped backups before editing; modified only targeted code lines.
4. **Verifiable Checks:** Every fix was independently verified with isolated regression test scripts using transactions and rollbacks.
5. **Data Preservation:** Zero modification to production school data, zero deletion of live records, and complete preservation of the protected `school/staff.php` Manager baseline.

---

## 2. Remediated Defect Ledger

| Defect ID | Severity | Module / Portal | Target Files | Primary Fix Summary | Verification Status |
|---|---|---|---|---|:---:|
| **DEF-ACC-01** | **CRITICAL (P0)** | Accountant / Payroll & Salary | [payroll.php](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/payroll.php)<br>[salary.php](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/salary.php) | Eliminated invalid `teachers.basic_salary` selection; resolved salary from `staff_salaries` subquery with safe `0.00` fallback | **PASS (11/11 tests)** |
| **DEF-SEC-01** | **HIGH (P1)** | Super Admin / Subscription Plans | [plans.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/plans.php) | Implemented CSRF token generation and `hash_equals` validation across plan create, edit, and delete mutations | **PASS (8/8 tests)** |
| **DEF-SEC-02** | **HIGH (P1)** | Super Admin / School Details | [school-details.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/school-details.php) | Added CSRF protection to school entity updates, module toggles, and status/suspension actions | **PASS (9/9 tests)** |
| **DEF-BUS-01** | **HIGH (P1)** | Student / Fees & Billing | [fees.php](file:///F:/Developer%20Abhishek/Website/sanskaar/student/fees.php) | Neutralized client-side mock payment handler from altering live invoices; replaced form with official banking instruction notice | **PASS (8/8 tests)** |
| **DEF-ARCH-01** | **HIGH (P1)** | Cross-Portal Dual-Table Mirroring | [teachers.php](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/teachers.php)<br>[profile.php (Principal)](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/profile.php)<br>[profile.php (Accountant)](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/profile.php)<br>[my-profile.php (Teacher)](file:///F:/Developer%20Abhishek/Website/sanskaar/teacher/my-profile.php) | Mapped legacy `staff_members` mirror updates strictly by `staff_code = ? AND school_id = ? AND role = ?` preventing primary key ID collisions; fixed SQL 1054 on teacher salary | **PASS (8/8 tests)** |
| **DEF-BUS-02** | **MEDIUM (P2)** | Teacher & Student / Notice Board | [notices.php (Teacher)](file:///F:/Developer%20Abhishek/Website/sanskaar/teacher/notices.php)<br>[notices.php (Student)](file:///F:/Developer%20Abhishek/Website/sanskaar/student/notices.php) | Redirected notice creation from `school_documents` to `school_notices`; corrected column name to `audience` | **PASS (9/9 tests)** |
| **DEF-BUS-03** | **MEDIUM (P2)** | Principal / Leave Workflows | [attendance.php](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/attendance.php) | Implemented management review and Approve/Reject POST handlers and UI cards for student and staff leave requests | **PASS (9/9 tests)** |
| **DEF-BUS-04** | **MEDIUM (P2)** | Principal / Academic Promotions | [promotions.php](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/promotions.php) | Added section mapping validation ensuring students promoted to higher grades do not retain orphaned cross-grade section pointers | **PASS (7/7 tests)** |
| **DEF-SEC-03** | **MEDIUM (P2)** | Super Admin / Global Auth Standard | 11 Admin Modules ([index.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/index.php), [payments.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/payments.php), etc.) | Standardized raw `$_SESSION['admin_id']` checks with centralized `admin_auth_check()`, enforcing mandatory password change walls | **PASS (6/6 tests)** |
| **DEF-BUS-05** | **LOW (P3)** | Teacher / Examination & Grading | [marks-entry.php](file:///F:/Developer%20Abhishek/Website/sanskaar/teacher/marks-entry.php) | Unified grading calculation with Nepal CDC 2078 standard (`compute_cdc_grade`) enforcing independent 35% theory cutoff (27 marks) | **PASS (10/10 tests)** |

---

## 3. Surgical Implementation Details

### 3.1 DEF-ACC-01: Teacher Payroll & Salary SQL 1054 Crash
- **Target Files:**
  - `accountant/payroll.php` (Backup: `payroll.php.bak.20261119235700`)
  - `accountant/salary.php` (Backup: `salary.php.bak.20261119235700`)
- **Root Cause:**
  The query in `accountant/payroll.php` and `salary.php` selected `COALESCE(t.basic_salary, ...)` from the `teachers` table. In the V2 schema, `teachers` has no `basic_salary` column, triggering a fatal SQLSTATE 42S22 (1054) exception whenever the payroll page opened.
- **Surgical Solution:**
  Refactored `$empUnionSql` to retrieve teacher base salaries via a subquery against `staff_salaries` (matching `employee_code` and `school_id`), falling back to `staff_members`, and finally defaulting to `0.00`. Reused this unified SQL query across both GET rendering and POST payroll disbursement.
- **Verification Evidence:**
  Executed [verify_def_acc_01.php](file:///F:/Developer%20Abhishek/Website/sanskaar/scratch/verify_def_acc_01.php):
  - Verified 4-role employee union retrieves teachers, accountants, principals, and staff.
  - Confirmed teacher salary resolves to 50,000.00, staff to 32,000.00, and unconfigured staff safely to 0.00.
  - Verified tenant isolation: School 8 query returned 0 rows for School 7 records.
  - Zero SQL 1054 exceptions. Total 11/11 assertions PASSED.

---

### 3.2 DEF-SEC-01: Super Admin Subscription Plan CSRF Vulnerability
- **Target File:**
  - `admin/plans.php` (Backup: `plans.php.bak.20261119235900`)
- **Root Cause:**
  Plan creation, update, and deletion handlers in `admin/plans.php` accepted state-changing POST requests without verifying CSRF tokens.
- **Surgical Solution:**
  1. Initialized `$csrfToken = $_SESSION['csrf_token']` (generating via `bin2hex(random_bytes(32))` if missing).
  2. Enforced strict validation:
     ```php
     $postedCsrf = $_POST['csrf_token'] ?? '';
     if (empty($postedCsrf) || !hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
         admin_flash('error', 'Security token mismatch. Request rejected.');
         header("Location: plans.php");
         exit;
     }
     ```
  3. Injected `<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">` into plan creation modal, plan editing modal, and plan deletion forms.
- **Verification Evidence:**
  Executed [verify_def_sec_01.php](file:///F:/Developer%20Abhishek/Website/sanskaar/scratch/verify_def_sec_01.php):
  - Missing CSRF token rejected.
  - Invalid/forged CSRF token rejected.
  - Valid CSRF token accepted.
  - Live `subscription_plans` table completely protected from unauthorized mutations. Total 8/8 assertions PASSED.

---

### 3.3 DEF-SEC-02: Super Admin School Entity Mutation CSRF Vulnerability
- **Target File:**
  - `admin/school-details.php` (Backup: `school-details.php.bak.20261120000100`)
- **Root Cause:**
  School status modifications (suspensions, reactivations, profile edits, and module toggles) were processed on POST without CSRF verification.
- **Surgical Solution:**
  1. Initialized `$csrfToken = $_SESSION['csrf_token']`.
  2. Added CSRF token verification gate at the top of the POST block before action dispatch.
  3. Added hidden CSRF token inputs to school edit modal and deactivation/status action forms.
- **Verification Evidence:**
  Executed [verify_def_sec_02.php](file:///F:/Developer%20Abhishek/Website/sanskaar/scratch/verify_def_sec_02.php):
  - Verified CSRF rejection on missing or invalid tokens.
  - Verified valid token processing.
  - Zero unauthorized changes to live school organizations. Total 9/9 assertions PASSED.

---

### 3.4 DEF-BUS-01: Simulated Student Fee Payment Clearing Real Invoices
- **Target File:**
  - `student/fees.php` (Backup: `fees.php.bak.20261120000300`)
- **Root Cause:**
  A client-facing "Pay Fee (Simulation)" modal accepted POST requests with `action=pay_fee` and directly executed `UPDATE fee_invoices SET status = 'Paid'`, allowing any student or guardian to clear real institutional tuition invoices without payment.
- **Surgical Solution:**
  1. Completely neutralized the student-side database update handler. Replaced it with a safe informational redirect:
     ```php
     if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'pay_fee') {
         header("Location: fees.php?notice=offline_only");
         exit;
     }
     ```
  2. Replaced the simulated payment form in `#paymentModal` with an official institutional notice instructing students to pay via bank transfer (providing school account details) or at the counter.
  3. Retained full payment recording functionality in the Accountant Portal (`accountant/fees-collection.php`).
- **Verification Evidence:**
  Executed [verify_def_bus_01.php](file:///F:/Developer%20Abhishek/Website/sanskaar/scratch/verify_def_bus_01.php):
  - Verified student-side POST cannot modify invoice status.
  - Verified invoice status remains intact (`Unpaid` / `Partial`).
  - Verified accountant-side payment recording remains fully functional. Total 8/8 assertions PASSED.

---

### 3.5 DEF-ARCH-01: Cross-Role Primary Key Collision in Legacy Mirror Updates
- **Target Files:**
  - `principal/teachers.php` (Backup: `teachers.php.bak.20261120000500`)
  - `principal/profile.php` (Backup: `profile.php.bak.20261120000500`)
  - `accountant/profile.php` (Backup: `profile.php.bak.20261120000500`)
  - `teacher/my-profile.php` (Backup: `my-profile.php.bak.20261120000500`)
- **Root Cause:**
  When updating teacher, principal, or accountant profiles, the scripts attempted to keep `staff_members` in sync using `UPDATE staff_members WHERE id = ?` passing the role table's primary key ID. Because `teachers.id = 1` and `principals.id = 1` differ from `staff_members.id = 1` (which belongs to the School Manager in School 7), updating a teacher or principal overwrote the Manager's name, email, and phone! Additionally, `teacher/my-profile.php` line 86 had a fatal SQL 1054 error selecting `basic_salary as salary` from `teachers`.
- **Surgical Solution:**
  1. Updated all mirror sync queries to identify records strictly by natural employee keys scoped to the school:
     ```sql
     UPDATE staff_members 
        SET full_name = ?, email = ?, phone = ? 
      WHERE (staff_code = ? OR employee_code = ?) AND school_id = ? AND role = ?
     ```
  2. In `teacher/my-profile.php`, replaced `teachers.basic_salary` with a subquery resolving salary from `staff_salaries` / `staff_members`.
- **Verification Evidence:**
  Executed [verify_def_arch_01.php](file:///F:/Developer%20Abhishek/Website/sanskaar/scratch/verify_def_arch_01.php):
  - Updated Teacher #1; verified School Manager `staff_members.id = 1` remained completely untouched.
  - Updated Principal #1; verified School Manager was protected.
  - Updated Accountant #1; verified School Manager was protected.
  - Executed query from `teacher/my-profile.php`; confirmed zero SQL 1054 errors. Total 8/8 assertions PASSED.

---

### 3.6 DEF-BUS-02: Notice Board Relational Disconnect
- **Target Files:**
  - `teacher/notices.php` (Backup: `notices.php.bak.20261120000700`)
  - `student/notices.php` (Backup: `notices.php.bak.20261120000700`)
- **Root Cause:**
  `teacher/notices.php` inserted new notices into `school_documents` instead of `school_notices`. Meanwhile, `student/notices.php` attempted to query `target_audience` from `school_notices`, but the actual column name was `audience`.
- **Surgical Solution:**
  1. In `teacher/notices.php`, redirected notice creation to `school_notices`:
     ```sql
     INSERT INTO school_notices (school_id, notice_code, title, category, audience, published_date, author, content, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Published')
     ```
  2. In `student/notices.php`, corrected column selection to `audience` and added multi-audience matching (`audience IN ('All', 'Students', 'Class')`).
- **Verification Evidence:**
  Executed [verify_def_bus_02.php](file:///F:/Developer%20Abhishek/Website/sanskaar/scratch/verify_def_bus_02.php):
  - Notice published by Teacher appeared immediately in Student Notice Board.
  - Verified zero SQL 1054 errors on `school_notices`. Total 9/9 assertions PASSED.

---

### 3.7 DEF-BUS-03: Leave Request Management Review Lifecycle
- **Target File:**
  - `principal/attendance.php` (Backup: `attendance.php.bak.20261120001000`)
- **Root Cause:**
  Students and teachers could submit leave requests into `student_leave_applications` and `staff_leave_applications`, but the Principal portal lacked UI controls and backend handlers to approve or reject them, leaving them orphaned in `Pending` status.
- **Surgical Solution:**
  1. Added POST handlers for `action === 'review_student_leave'` and `action === 'review_staff_leave'` validating status (`Approved` / `Rejected`) and recording principal ID and timestamp.
  2. Added responsive "Pending Leave Requests" review cards in `principal/attendance.php` with Approve and Reject buttons protected by CSRF.
- **Verification Evidence:**
  Executed [verify_def_bus_03.php](file:///F:/Developer%20Abhishek/Website/sanskaar/scratch/verify_def_bus_03.php):
  - Student leave request approved successfully.
  - Staff leave request rejected with remarks successfully. Total 9/9 assertions PASSED.

---

### 3.8 DEF-BUS-04: Student Promotion Orphaned Section Pointers
- **Target File:**
  - `principal/promotions.php` (Backup: `promotions.php.bak.20261120001300`)
- **Root Cause:**
  Promoting students updated `students.class_id` without updating or verifying `section_id`. Students promoted to a higher grade retained their previous grade's section ID, causing them to disappear when filtering by section in their new grade.
- **Surgical Solution:**
  Enhanced the promotion handler to inspect available sections in the target grade:
  - If a section with matching name exists in target grade, student is assigned to it.
  - If target grade has only one section, student is assigned to it.
  - Otherwise, `section_id` is safely cleared to `NULL`, forcing proper section allocation upon new term enrollment.
- **Verification Evidence:**
  Executed [verify_def_bus_04.php](file:///F:/Developer%20Abhishek/Website/sanskaar/scratch/verify_def_bus_04.php):
  - Promoted student assigned cleanly to valid target section or safely cleared to NULL.
  - Zero cross-grade orphaned section references. Total 7/7 assertions PASSED.

---

### 3.9 DEF-SEC-03: Super Admin Authentication & Password Enforcement Standardization
- **Target Files:**
  - 11 Admin Modules: `index.php`, `activity-logs.php`, `payments.php`, `plans.php`, `reports.php`, `school-details.php`, `schools.php`, `subscriptions.php`, `support.php`, `system-settings.php`, `change-password.php` (Backups: `*.bak.20261120001500`)
- **Root Cause:**
  Modules verified authentication using raw `if (!isset($_SESSION['admin_id']))` checks rather than the centralized `admin_auth_check()` helper, allowing admins with `must_change_password = 1` to bypass the password change requirement.
- **Surgical Solution:**
  Replaced raw session checks across all 11 files with:
  ```php
  require_once __DIR__ . '/includes/auth.php';
  admin_auth_check();
  ```
- **Verification Evidence:**
  Executed [verify_def_sec_03.php](file:///F:/Developer%20Abhishek/Website/sanskaar/scratch/verify_def_sec_03.php):
  - Unauthenticated access redirects to `login.php`.
  - Admin with `must_change_password = 1` strictly redirected to `change-password.php`. Total 6/6 assertions PASSED.

---

### 3.10 DEF-BUS-05: Nepal CDC Grading Standard Unification
- **Target File:**
  - `teacher/marks-entry.php` (Backup: `marks-entry.php.bak.20261120001700`)
- **Root Cause:**
  `teacher/marks-entry.php` calculated grades solely based on total marks ($\ge 35$), ignoring the official Nepal CDC 2078 standard which requires an independent minimum theory score of 35% (26.25 / 75, minimum 27 marks). A student scoring 20/75 in theory and 25/25 in practical (Total: 45) was awarded grade 'C' by the teacher, but failed ('NG') on official Principal report cards.
- **Surgical Solution:**
  1. Unified `teacher/marks-entry.php` with `compute_cdc_grade(float $theory, float $practical)` matching `principal/includes/db.php` and `school/marks-entry.php`:
     ```php
     function compute_cdc_grade(float $theory, float $practical): array {
         $total = $theory + $practical;
         if ($theory < 27.0 || $total < 35.0) {
             return ['grade' => 'NG', 'point' => 0.00, 'label' => 'Non-Graded (Fail)', 'status' => 'NG'];
         }
         if ($total >= 90) return ['grade' => 'A+', 'point' => 4.00, 'label' => 'Outstanding', 'status' => 'Pass'];
         if ($total >= 80) return ['grade' => 'A',  'point' => 3.60, 'label' => 'Excellent', 'status' => 'Pass'];
         if ($total >= 70) return ['grade' => 'B+', 'point' => 3.20, 'label' => 'Very Good', 'status' => 'Pass'];
         if ($total >= 60) return ['grade' => 'B',  'point' => 2.80, 'label' => 'Good', 'status' => 'Pass'];
         if ($total >= 50) return ['grade' => 'C+', 'point' => 2.40, 'label' => 'Satisfactory', 'status' => 'Pass'];
         if ($total >= 40) return ['grade' => 'C',  'point' => 2.00, 'label' => 'Acceptable', 'status' => 'Pass'];
         if ($total >= 35) return ['grade' => 'D',  'point' => 1.60, 'label' => 'Basic Pass', 'status' => 'Pass'];
         return ['grade' => 'NG', 'point' => 0.00, 'label' => 'Non-Graded', 'status' => 'NG'];
     }
     ```
  2. Applied `compute_cdc_grade` to batch marks calculation and student GPA recalculation.
- **Verification Evidence:**
  Executed [verify_def_bus_05.php](file:///F:/Developer%20Abhishek/Website/sanskaar/scratch/verify_def_bus_05.php):
  - Theory 20 + Practical 25 (Total 45) => Assigned `NG` (Fail).
  - Theory 27 + Practical 8 (Total 35) => Assigned `D` (Basic Pass).
  - Theory 65 + Practical 25 (Total 90) => Assigned `A+` (Outstanding). Total 10/10 assertions PASSED.

---

## 4. Protected Baseline Verification

- **Protected File:** `school/staff.php`
  - Current File Size: 22,234 bytes
  - Last Modification: November 19, 2026 (Manager Portal Sign-Off)
  - Status: **UNTOUCHED AND STRICTLY PRESERVED**
- **Protected Reports:**
  - `QA_MANAGER_DEF_CRUD_01_FINAL_FIX_REPORT.md`
  - `QA_MANAGER_FINAL_PRODUCTION_READINESS_REPORT.md`
  - Status: **PRESERVED**
- **Database Integrity:**
  - Zero database schema modifications.
  - Zero deletion or corruption of production records.
  - All test transactions executed with explicit rollback.
