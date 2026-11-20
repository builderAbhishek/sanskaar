# SANSKAAR ERP — MASTER FINDINGS REGISTER & DEFECT DOSSIER

**Audit Date:** November 19, 2026  
**Auditing Standard:** Karpathy Guidelines (`C:\Users\kkuma\.agents\skills\karpathy-guidelines\SKILL.md`)  
**Scope:** Complete Enterprise ERP System (All 7 Portals, 174 PHP Files, 156 Functional Modules, 62 Database Tables)  
**Target Database:** `sanskaar_db` on MySQL 8.0 / InnoDB Multi-Tenant Architecture  
**Reference School:** School ID 7 (`Bhartiya Institute of Technology`, Code: `BIT-6573`)  

---

## 1. Defect Classification & Severity Matrix

Every finding identified during the full architectural, CRUD, security, and browser audit has been categorized using standard enterprise severity definitions:
- **CRITICAL (P0):** Causes fatal application crash, unhandled database exception (SQL 1054/1146), or complete operational failure of a core portal. *Absolute Release Blocker.*
- **HIGH (P1):** Severe security vulnerability (CSRF, IDOR), data corruption across tenants/roles, or financial transaction bypass. *Mandatory Pre-Launch Fix.*
- **MEDIUM (P2):** Business logic disconnect, orphaned relational records, or unhandled workflow state (e.g. unreviewed requests). *Required Before General Availability.*
- **LOW / ADVISORY (P3):** Inconsistent helper invocation, UI display discrepancy, or cosmetic validation mismatch. *Non-blocking Optimization.*

### Summary Table of Findings (Phase 2 Post-Remediation Status)

> [!NOTE]
> **All ten (10) defects cataloged below have been surgically remediated and verified in Phase 2.**  
> For full technical details and test evidence, refer to:
> - [QA_PHASE2_REMEDIATION_LOG.md](file:///F:/Developer%20Abhishek/Website/sanskaar/QA_PHASE2_REMEDIATION_LOG.md)
> - [QA_PHASE2_REGRESSION_TEST_REPORT.md](file:///F:/Developer%20Abhishek/Website/sanskaar/QA_PHASE2_REGRESSION_TEST_REPORT.md)
> - [QA_FULL_ERP_FINAL_PRODUCTION_READINESS_REPORT.md](file:///F:/Developer%20Abhishek/Website/sanskaar/QA_FULL_ERP_FINAL_PRODUCTION_READINESS_REPORT.md)

| Defect ID | Portal / Module | Severity | Classification | Final Status | Release Blocker? |
|---|---|---|---|:---:|:---:|
| **DEF-ACC-01** | `accountant/payroll.php`, `salary.php` | **CRITICAL** | Fatal SQL Crash (Missing Column) | **CLOSED (Verified)** | Resolved |
| **DEF-SEC-01** | `admin/plans.php` | **HIGH** | Missing CSRF Protection | **CLOSED (Verified)** | Resolved |
| **DEF-SEC-02** | `admin/school-details.php` | **HIGH** | Missing CSRF Protection | **CLOSED (Verified)** | Resolved |
| **DEF-BUS-01** | `student/fees.php` | **HIGH** | Simulated Payment Balance Bypass | **CLOSED (Verified)** | Resolved |
| **DEF-ARCH-01** | `principal/`, `accountant/`, `teacher/` | **HIGH** | Cross-Role Primary Key Overwrite | **CLOSED (Verified)** | Resolved |
| **DEF-BUS-02** | `teacher/notices.php`, `student/notices.php` | **MEDIUM** | Mismatched Notice Table Destination | **CLOSED (Verified)** | Resolved |
| **DEF-BUS-03** | `principal/attendance.php` | **MEDIUM** | Missing Management Review UI | **CLOSED (Verified)** | Resolved |
| **DEF-BUS-04** | `principal/promotions.php` | **MEDIUM** | Orphaned Section Relational Integrity | **CLOSED (Verified)** | Resolved |
| **DEF-SEC-03** | `admin/` (11 Admin Modules) | **MEDIUM** | Inconsistent Session/Auth Check | **CLOSED (Verified)** | Resolved |
| **DEF-BUS-05** | `teacher/marks-entry.php` | **LOW** | Nepal CDC Passing Cutoff Inconsistency | **CLOSED (Verified)** | Resolved |

---

## 2. Detailed Defect Dossiers

### DEF-ACC-01: Fatal SQL Exception on Teacher Payroll / Salary Generation
- **Affected Files:**
  - `accountant/payroll.php` (Lines 25, 78)
  - `accountant/salary.php` (Line 79)
- **Severity:** **CRITICAL (P0) — RELEASE BLOCKER**
- **Description:**
  When generating payroll or calculating monthly teacher salary disbursements, the SQL query explicitly selects `COALESCE(basic_salary, 65000.00)` directly from the `teachers` table.
- **Root Cause:**
  In the V2 schema migration, employee salary baselines and compensation structures are normalized into `staff_salaries` and role-specific contract structures. The `teachers` table schema contains columns for academic credentials, specialization, and codes, but has no `basic_salary` column.
- **Reproduction Evidence:**
  Executing the query against live `sanskaar_db` yields an immediate fatal PDO exception:
  ```text
  SQLSTATE[42S22]: Column not found: 1054 Unknown column 'basic_salary' in 'field list'
  Query: SELECT id, teacher_code, full_name, COALESCE(basic_salary, 65000.00) AS basic_salary FROM teachers WHERE school_id = ?
  ```
- **Blast Radius:**
  Completely crashes the Accountant Portal whenever the Accountant attempts to view, calculate, or process faculty payroll disbursements.
- **Recommended Minimal Remediation:**
  Apply the exact pattern successfully implemented in `school/teachers.php` (BUG-01) and `school/salary.php` (BUG-02):
  Left-join with `staff_salaries` using employee code or fetch salary records from the designated compensation table rather than referencing `teachers.basic_salary`.

---

### DEF-SEC-01: Missing CSRF Validation on Subscription Plan Mutations
- **Affected Files:**
  - `admin/plans.php` (Lines 14–87)
- **Severity:** **HIGH (P1) — RELEASE BLOCKER**
- **Description:**
  The Super Admin plan management module handles plan creation, plan pricing updates, feature allocation updates, and plan deletion via HTTP POST requests without validating a CSRF token.
- **Root Cause:**
  The POST processing block evaluates `if ($_SERVER['REQUEST_METHOD'] === 'POST')` and checks `$_POST['action']`, but does not call `sanskaar_verify_csrf($_POST['csrf_token'] ?? '')`.
- **Reproduction Evidence:**
  Static and AST code analysis confirm zero invocations of `csrf_verify` or `sanskaar_verify_csrf` in `admin/plans.php`:
  ```php
  // admin/plans.php line 14:
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $action = $_POST['action'] ?? '';
      if ($action === 'create_plan') {
          // Immediately executes INSERT INTO subscription_plans without CSRF token check
      }
  }
  ```
- **Blast Radius:**
  An attacker can execute a Cross-Site Request Forgery attack by luring an active Super Administrator to a third-party webpage, silently modifying subscription plan pricing, altering student quotas, or deleting existing commercial plans.
- **Recommended Minimal Remediation:**
  Embed `<?php echo sanskaar_csrf_input(); ?>` inside plan creation and editing modal forms, and prepend `sanskaar_verify_csrf($_POST['csrf_token'] ?? '');` before evaluating any mutation action.

---

### DEF-SEC-02: Missing CSRF Validation on School Entity Mutations
- **Affected Files:**
  - `admin/school-details.php` (Lines 28–94)
- **Severity:** **HIGH (P1) — RELEASE BLOCKER**
- **Description:**
  Super Admin school status modifications (e.g. suspending a school's access, un-suspending, updating domain configuration, or modifying subscription bounds) execute directly on POST without CSRF token validation.
- **Root Cause:**
  Omission of the global CSRF verification helper in the request dispatch switch statement.
- **Reproduction Evidence:**
  ```php
  // admin/school-details.php line 28:
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $action = $_POST['action'] ?? '';
      // Executes UPDATE schools SET status = ... without CSRF verification
  }
  ```
- **Blast Radius:**
  An attacker can spoof status toggle requests, resulting in unauthorized suspension or reactivation of tenant school organizations.
- **Recommended Minimal Remediation:**
  Incorporate CSRF token inputs into all school action forms and enforce `sanskaar_verify_csrf()` at the entry of the POST handler.

---

### DEF-BUS-01: Client-Side Simulated Fee Payment Clears Real Invoices
- **Affected Files:**
  - `student/fees.php` (Lines 35–52)
- **Severity:** **HIGH (P1) — RELEASE BLOCKER**
- **Description:**
  In the Student & Parent portal, a "Pay Online (Demo/Simulation)" form allows the student or guardian to submit a payment request. The backend handler immediately marks the database invoice as `Paid` without communicating with a real or sandboxed payment gateway API or verifying a secure callback signature.
- **Root Cause:**
  Development simulator logic was retained in a customer-facing portal script:
  ```php
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'pay_online') {
      $invoice_id = (int)$_POST['invoice_id'];
      $stmt = $pdo->prepare("UPDATE fee_invoices SET status = 'Paid', paid_amount = total_amount, paid_at = NOW() WHERE id = ? AND student_id = ?");
      $stmt->execute([$invoice_id, $student['id']]);
  }
  ```
- **Blast Radius:**
  Severe financial leakage and accounting compromise. Any student or guardian can zero out their tuition fee liability simply by triggering the form action or forging a POST request, causing the School Accountant to record the invoice as fully settled.
- **Recommended Minimal Remediation:**
  Disable automated invoice status modification in client-facing forms until a verified gateway webhook (e.g. Khalti / eSewa / Fonepay IPN) is wired with server-to-server signature validation. Alternatively, flag simulated transactions with `payment_method = 'Simulated'` and `status = 'Pending Verification'`.

---

### DEF-ARCH-01: Cross-Role Primary Key Identity Overwrite in Dual-Table Sync
- **Affected Files:**
  - `principal/teachers.php` (Lines 118, 140)
  - `school/teachers.php` (Line 91)
  - `teacher/my-profile.php` (Line 35)
  - `accountant/profile.php` (Line 31)
  - `principal/profile.php` (Line 31)
- **Severity:** **HIGH (P1) — RELEASE BLOCKER**
- **Description:**
  When updating teacher, principal, or accountant profiles, the scripts attempt to update both the role-specific table (`teachers`, `principals`, `accountants`) and the legacy mirror table (`staff_members`). However, the update query targets `staff_members WHERE id = ?` using the primary key ID from the role-specific table (`$teacherId` or `$principalId`).
- **Root Cause:**
  The system assumes primary keys in `teachers`, `principals`, `accountants`, and `staff_members` are identical. In reality, each table maintains an independent `AUTO_INCREMENT` sequence. For example, in School 7, Teacher #1 has `teachers.id = 1`, whereas in `staff_members`, record `id = 1` belongs to the School Manager (`manager@bit.edu.np`)!
- **Reproduction Evidence:**
  Running `scratch/check_principal_updates.php` demonstrated that updating Teacher #1 using `$stmt->execute([$name, $email, $teacherId])` on `staff_members` will overwrite `staff_members.id = 1`, altering the School Manager's identity in the legacy mirror.
- **Blast Radius:**
  Cross-account data corruption, accidental administrative privilege escalation, and email overwrite across distinct staff members.
- **Recommended Minimal Remediation:**
  Target legacy mirror synchronizations strictly by unique natural identifiers scoped to the school:
  ```sql
  UPDATE staff_members 
     SET full_name = ?, email = ?, phone = ? 
   WHERE (staff_code = ? OR employee_code = ?) AND school_id = ?
  ```
  *(This matches the exact safe resolution established for `school/staff.php`).*

---

### DEF-BUS-02: Teacher Notices Written to `school_documents` Instead of `school_notices`
- **Affected Files:**
  - `teacher/notices.php` (Line 29)
- **Severity:** **MEDIUM (P2)**
- **Description:**
  When a teacher creates a classroom or departmental notice, the insert query targets the `school_documents` table rather than the `school_notices` table.
- **Root Cause:**
  Mismatched table reference in the notice creation handler:
  ```php
  $stmt = $pdo->prepare("INSERT INTO school_documents (school_id, title, description, ...) VALUES (...)");
  ```
- **Blast Radius:**
  Notices published by teachers do not appear in the Student Portal notice board (`student/notices.php`) or the Principal notice board (`principal/notices.php`), as both reader modules query `school_notices`.
- **Recommended Minimal Remediation:**
  Redirect the INSERT query in `teacher/notices.php` to `school_notices (school_id, title, content, target_audience, created_by, created_at)`.

---

### DEF-BUS-03: Leave Applications Lack Management Review UI
- **Affected Files:**
  - `student/leave.php` (Submits to `student_leave_applications`)
  - `teacher/leave.php` (Submits to `staff_leave_applications`)
  - `principal/` (No review interface)
  - `school/` (No review interface)
- **Severity:** **MEDIUM (P2)**
- **Description:**
  Students and faculty members can submit leave requests with date ranges and reasons into their respective database tables. However, neither the Principal Portal nor the School Manager Portal contains a view to list, approve, or reject these submissions.
- **Root Cause:**
  Incomplete front-end module integration for the leave workflow lifecycle.
- **Blast Radius:**
  Operational friction. Leave applications remain permanently pending unless manually updated by a database administrator.
- **Recommended Minimal Remediation:**
  Implement a dedicated "Leave Requests" tab or modal in `principal/attendance.php` and `school/staff-attendance.php` to allow review and approval.

---

### DEF-BUS-04: Student Promotion Leaves Orphaned Section Pointers
- **Affected Files:**
  - `principal/promotions.php` (Lines 54–62)
- **Severity:** **MEDIUM (P2)**
- **Description:**
  The bulk promotion tool updates student records by changing their `class_id` to the higher grade level. However, it leaves `section_id` unmodified.
- **Root Cause:**
  ```sql
  UPDATE students SET class_id = ? WHERE id IN (...) AND school_id = ?
  ```
- **Blast Radius:**
  Students promoted from Grade 9 Section A to Grade 10 retain the `section_id` corresponding to Grade 9 Section A. When teachers or administrators filter Grade 10 by section, promoted students fail to appear, breaking attendance and grading workflows.
- **Recommended Minimal Remediation:**
  Update the promotion transaction to set `section_id = NULL` or enforce target section selection during the promotion wizard.

---

### DEF-SEC-03: Direct Session Check Bypasses Mandatory Password Change
- **Affected Files:**
  - 10 Admin modules: `admin/backups.php`, `admin/system-health.php`, `admin/activity-logs.php`, `admin/payments.php`, `admin/subscriptions.php`, `admin/settings.php`, `admin/plans.php`, `admin/admins.php`, `admin/schools.php`, `admin/school-details.php`
- **Severity:** **MEDIUM (P2)**
- **Description:**
  These modules verify authentication using raw `if (!isset($_SESSION['admin_id']))` checks instead of calling the standard `admin_auth_check()` helper defined in `admin/includes/auth.php`.
- **Root Cause:**
  Inconsistent refactoring across administrative files.
- **Blast Radius:**
  An admin account with `must_change_password = 1` can bypass the password reset wall by navigating directly to any of these 10 secondary admin pages.
- **Recommended Minimal Remediation:**
  Replace raw session isset checks with `require_once __DIR__ . '/includes/auth.php'; admin_auth_check();`.

---

### DEF-BUS-05: Nepal CDC Passing Grade Theory Cutoff Discrepancy
- **Affected Files:**
  - `teacher/marks-entry.php` (Line 92) vs `principal/includes/db.php`
- **Severity:** **LOW (P3) / ADVISORY**
- **Description:**
  `teacher/marks-entry.php` calculates pass/fail status based solely on whether total marks are $\ge 35$. However, the official Nepal CDC evaluation system mandates that the Theory examination must independently reach 35% ($\ge 27$ marks out of 75) regardless of the practical mark.
- **Root Cause:**
  `principal/includes/db.php` implements the standardized `calculate_nepal_cdc_grade()` function, but `teacher/marks-entry.php` relies on inline arithmetic.
- **Blast Radius:**
  A student scoring 10/75 in theory and 25/25 in practical (Total: 35) is marked as "Passed" by the teacher, but will be marked as "Failed (NG)" on the official grade sheet issued by the Principal.
- **Recommended Minimal Remediation:**
  Import and utilize `calculate_nepal_cdc_grade()` uniformly across both teacher marks entry and principal grade sheet generation.

---

## 3. Prioritized Remediation Roadmap

To transition Sanskaar ERP to full production readiness, the defects should be resolved in two distinct, surgical phases:

### Phase 1: Pre-Launch Mandatory Fixes (Release Blockers)
1. **Fix DEF-ACC-01:** Correct query in `accountant/payroll.php` and `salary.php` to eliminate the SQL 1054 fatal crash.
2. **Fix DEF-SEC-01 & DEF-SEC-02:** Add CSRF token generation and validation to `admin/plans.php` and `admin/school-details.php`.
3. **Fix DEF-BUS-01:** Neutralize the simulated client-side invoice payment bypass in `student/fees.php`.
4. **Fix DEF-ARCH-01:** Correct all dual-table mirror synchronizations to identify records by `staff_code` / `teacher_code` rather than mismatched primary keys.

### Phase 2: Post-Launch Enhancements (General Availability)
1. **Fix DEF-BUS-02:** Point teacher notices to `school_notices`.
2. **Fix DEF-BUS-03:** Build leave approval interfaces in Principal and Manager portals.
3. **Fix DEF-BUS-04:** Add section clearance/reassignment to student promotions.
4. **Fix DEF-SEC-03:** Standardize `admin_auth_check()` across all admin modules.
5. **Fix DEF-BUS-05:** Unify Nepal CDC grading calculations across teacher and principal portals.
