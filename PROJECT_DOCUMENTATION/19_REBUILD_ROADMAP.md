# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 19: Beginner-Friendly Rebuild Roadmap & Implementation Sequence

---

### 1. Rebuild Strategy & Philosophy

This roadmap is designed for a developer rebuilding **Sanskaar ERP** from scratch. 

A common pitfall when building school ERPs is attempting to build classroom features (like attendance or grading) before the foundational tenant and academic structures exist. You cannot mark attendance without students; you cannot admit students without classes; you cannot create classes without a school tenant; and you cannot create a school tenant without the SaaS platform foundation.

Therefore, the rebuild follows a **strict dependency-ordered architecture**:

```mermaid
flowchart TD
    P1[Phase 1: Foundation & Core Config] --> P2[Phase 2: Database Schema & Migrations]
    P2 --> P3[Phase 3: Authentication, RBAC & Multi-Tenancy Engine]
    P3 --> P4[Phase 4: Platform Super Admin & Tenant Onboarding]
    P4 --> P5[Phase 5: School Manager & Institutional Architecture]
    P5 --> P6[Phase 6: Principal Portal & Curriculum Management]
    P6 --> P7[Phase 7: Teacher Portal & Classroom Workflows]
    P7 --> P8[Phase 8: Student & Parent Self-Service Portal]
    P5 --> P9[Phase 9: Accountant Finance & Double-Entry Accounting]
    P8 --> P10[Phase 10: Communications, Reports & Localization]
    P9 --> P10
    P10 --> P11[Phase 11: Security Hardening & End-to-End Testing]
```

---

### 2. Step-by-Step Implementation Roadmap

---

#### Phase 1: Project Foundation & Core Utilities
- **Goal:** Set up a clean directory structure, environment variables, central database connector, and shared security utilities.
- **Why at this stage?** Every single web page and database query depends on a unified database connection and security layer.
- **What to build:**
  1. Root directory layout:
     ```
     sanskaar_rebuild/
     ├── config/
     │   ├── database.php
     │   └── auth_security.php
     ├── assets/
     │   ├── css/
     │   └── js/
     ├── uploads/
     └── [portal directories]
     ```
  2. `config/database.php`: Robust PDO connection handler with utf8mb4 encoding, error exceptions enabled, and prepared statements un-emulated.
  3. `config/auth_security.php`: Session cookie parameters (`HttpOnly`, `SameSite=Lax`), CSRF token generators (`sanskaar_csrf_token()`, `sanskaar_verify_csrf()`), and rate limiting.
- **How to test completion:** Create a small test script `test_db.php` that executes `SELECT 1` through `$pdo` and outputs "Database connected successfully!".

---

#### Phase 2: Database Schema & Migrations
- **Goal:** Deploy the complete, cleaned relational schema in MySQL (`sanskaar_db`).
- **Why at this stage?** Backend code cannot be written without valid tables, columns, constraints, and foreign keys.
- **Database Tables to Create (in order of foreign key dependency):**
  1. *Platform level:* `system_settings`, `admin`, `subscription_plans`.
  2. *Tenant root:* `schools`, `subscriptions`, `payments`, `school_settings`.
  3. *Academic core:* `classes`, `sections`, `subjects`, `staff_members`, `students`.
  4. *Faculty mapping:* `teacher_allocations`, `timetables`.
  5. *Curriculum:* `homework`, `student_homework_status`, `assignments`, `assignment_submissions`, `study_materials`, `lesson_plans`.
  6. *Attendance:* `student_attendance`, `staff_attendance`, `student_leave_applications`, `staff_leave_applications`.
  7. *Exams & Grading:* `exams`, `exam_marks`.
  8. *Financial:* `fee_structures`, `fee_invoices`, `fee_discounts`, `fee_fines`, `accounting_vouchers`, `bank_accounts`, `bank_transactions`, `school_expenses`, `school_income`, `staff_salaries`.
  9. *Communications:* `school_notices`, `parent_messages`, `school_sms_logs`, `school_certificates`, `support_tickets`, `support_ticket_replies`.
  10. *Audit:* `activity_logs`, `school_activity_logs`.
- *(Note: Purge redundant tables like `student_certificates`, dormant `users`, and temporary backup tables).*
- **How to test completion:** Run `SHOW FULL TABLES` in MySQL and confirm exactly 46 core operational tables exist with zero syntax or constraint errors.

---

#### Phase 3: Authentication, RBAC & Multi-Tenant Scoping Engine
- **Goal:** Build the secure authentication gateways, session managers, and tenant isolation guards.
- **Why at this stage?** Prevents unauthorized access and guarantees that users cannot read or modify data belonging to other institutions.
- **What to build:**
  1. Master password hashing utility using `password_hash($pwd, PASSWORD_DEFAULT)` and `password_verify()`.
  2. Shared layout bootstrap (`[portal]/includes/db.php`):
     - Validates session presence.
     - Implements `get_school_id()`.
     - Enforces forced first-login password change:
       ```php
       if (!empty($_SESSION['must_change_password']) && basename($_SERVER['PHP_SELF']) !== 'change-password.php') {
           header("Location: change-password.php"); exit;
       }
       ```
  3. Six isolated login pages (`admin/login.php`, `school/login.php`, etc.) and `logout.php` controllers.
  4. `change-password.php` controllers in all 6 portals.
- **How to test completion:** Seed an initial test admin account (`admin@sanskaar.io`), log in, confirm session creation, attempt to access protected pages without logging in (verify redirect to `login.php`), and verify forced password change triggers when `must_change_password = 1`.

---

#### Phase 4: Platform Super Admin & Tenant Onboarding
- **Goal:** Enable the SaaS owner to onboard schools, assign subscription plans, and automatically provision School Manager accounts.
- **Why at this stage?** Without onboarding a school, there is no tenant ID (`school_id`) under which academic and student records can exist.
- **Pages to Build:**
  - `admin/index.php` (Platform telemetry & KPI meters).
  - `admin/schools.php` (Onboarding desk, status toggles, manager password reset).
  - `admin/school-details.php` (360-degree tenant view).
  - `admin/users.php` (Platform administrator management).
  - `admin/plans.php` (SaaS pricing tiers CRUD).
  - `admin/subscriptions.php` & `admin/payments.php` (Billing ledger).
  - `admin/system-settings.php` & `admin/activity-logs.php`.
- **Critical Business Logic to Implement:**
  - The atomic school onboarding routine wrapping `INSERT INTO schools`, `INSERT INTO staff_members (role='School_Manager')`, and `INSERT INTO school_settings` inside `$pdo->beginTransaction()` and `$pdo->commit()`.
- **How to test completion:** Onboard a new school (e.g. "Himalayan Academy", Code: `HIM-101`). Confirm that:
  1. A row is created in `schools`.
  2. A corresponding row is created in `staff_members` with `role = 'School_Manager'` and `must_change_password = 1`.
  3. Default institutional settings are initialized in `school_settings`.
  4. The generated one-time credentials modal renders properly.

---

#### Phase 5: School Manager & Institutional Core Configuration
- **Goal:** Allow the School Manager to establish the school's operational framework.
- **Why at this stage?** Classes, sections, subjects, and staff must exist before students can be admitted or teachers can be assigned.
- **Pages to Build in `school/`:**
  - `school/index.php` (Operations dashboard).
  - `school/academic-session.php` (Active Bikram Sambat session).
  - `school/classes.php` & `school/sections.php` (Grade levels & physical rooms).
  - `school/subjects.php` (Curriculum definition with CDC theory/practical mark splits).
  - `school/timetable.php` (Weekly schedule routine).
  - `school/teachers.php` & `school/staff.php` (Staff onboarding with auto-generated credentials).
  - `school/school-settings.php` (Letterhead logo, receipt prefix, timezone).
- **How to test completion:** Log in as the School Manager created in Phase 4 -> change password -> create Class 10 (Section A) -> create Subject "Compulsory Mathematics" (75 Theory / 25 Practical) -> onboard a Teacher ("Mrs. Sunita Shrestha") -> verify credentials handover.

---

#### Phase 6: Principal Portal & Curriculum Management
- **Goal:** Equip academic leadership to supervise faculty, allocate teachers to classrooms, and manage admissions and promotions.
- **Why at this stage?** Teachers cannot view students or grade subjects until the Principal allocates them to classes in `teacher_allocations`.
- **Pages to Build in `principal/`:**
  - `principal/index.php` (Academic leadership dashboard).
  - `principal/teachers.php` (Teacher allocation desk mapping teachers to class, section, and subject).
  - `principal/admissions.php` & `principal/students.php` (Admissions oversight).
  - `principal/promotions.php` (End-of-term grade promotions desk).
  - `principal/certificates.php` (Certificate request approvals).
- **How to test completion:** Log in as Principal -> allocate the teacher created in Phase 5 to Class 10A for Mathematics -> verify row is created in `teacher_allocations`.

---

#### Phase 7: Teacher Portal & Classroom Operations
- **Goal:** Empower teachers to perform daily instructional workflows for their allocated classes.
- **Why at this stage?** Requires teacher allocations (Phase 6) and student admissions (Phase 5/6) to be in place.
- **Pages to Build in `teacher/`:**
  - `teacher/index.php` (Instructional dashboard).
  - `teacher/my-classes.php`, `teacher/my-subjects.php`, `teacher/my-students.php`.
  - `teacher/class-attendance.php` (Daily student roll call marker).
  - `teacher/create-homework.php` & `teacher/homework.php`.
  - `teacher/create-assignment.php`, `teacher/assignments.php`, `teacher/download-submission.php`.
  - `teacher/marks-entry.php` (CDC 35% theory pass threshold logic).
  - `teacher/results.php` & `teacher/report-cards.php`.
  - `teacher/study-materials.php` & `teacher/lesson-plans.php`.
- **Critical Logic to Implement:**
  - Mandatory CDC Theory Passing Threshold: If student's Theory Marks < 35% of Theory Full Marks (e.g. < 27/75), automatically assign Theory Letter Grade `NG` (Not Graded).
  - Hierarchical Student Password Reset: Teacher can reset passwords for students in their assigned classrooms.
- **How to test completion:** Log in as Teacher -> view assigned Class 10A students -> mark roll call attendance -> post a homework assignment -> enter test marks for an exam -> verify CDC 35% passing logic.

---

#### Phase 8: Student & Parent Self-Service Portal
- **Goal:** Deliver transparent access for students and guardians to track attendance, submit coursework, view fee invoices, and download report cards.
- **Why at this stage?** Student features consume data produced by teachers (Phase 7) and accountants (Phase 9).
- **Pages to Build in `student/`:**
  - `student/index.php` (Student overview).
  - `student/profile.php` (Demographics and guardian contacts).
  - `student/attendance.php` (Monthly personal attendance register).
  - `student/timetable.php` (Class routine).
  - `student/homework.php` (Task completion toggles).
  - `student/assignments.php` (Digital coursework file upload desk).
  - `student/study-materials.php` (PDF notes downloads).
  - `student/fees.php` & `student/fee-receipts.php` (Transparent fee ledger).
  - `student/results.php` (Terminal report cards with GPA).
  - `student/certificates.php` (Certificate applications).
- **How to test completion:** Log in as enrolled student -> change temporary password -> view today's timetable -> upload coursework PDF -> confirm file is safely saved in `uploads/assignments/` and record appears in teacher's grading desk.

---

#### Phase 9: Accountant Finance & Double-Entry Accounting Engine
- **Goal:** Implement the complete financial pipeline: fee structures, student invoicing, cashier POS collection counter, double-entry vouchers, expenses, and payroll.
- **Why at this stage?** Operates in parallel with academic features; relies on student enrollment from Phase 5.
- **Pages to Build in `accountant/`:**
  - `accountant/index.php` (Financial KPI dashboard).
  - `accountant/fee-structure.php` (Class-wise fee heads).
  - `accountant/fee-collection.php` (Cashier POS counter with double-entry receipt voucher triggers).
  - `accountant/fee-receipt.php` & `accountant/fee-receipts.php` (Printable tax receipts).
  - `accountant/pending-fees.php` (Overdue balances and SMS reminders).
  - `accountant/discounts.php` & `accountant/fines.php` (Scholarships and late penalties).
  - `accountant/accounting.php`, `accountant/vouchers.php`, `accountant/ledger.php`, `accountant/journal-entries.php` (Double-entry accounting).
  - `accountant/expenses.php` & `accountant/income.php`.
  - `accountant/salary.php` & `accountant/payroll.php` (Staff payroll disbursement).
  - `accountant/bank-transactions.php` & `accountant/bank-reconciliation.php`.
- **How to test completion:** Configure fee structure (Tuition: रू 4,000) -> generate monthly invoice for student -> open POS counter -> collect payment via Cash -> confirm invoice is marked `Paid`, printable tax receipt is generated, and a `Receipt Voucher` is logged in `accounting_vouchers`.

---

#### Phase 10: Communications, Reports & Localization
- **Goal:** Bind all institutional modules together with the Sparrow SMS gateway, notice boards, official certificates, and bilingual translation.
- **What to build:**
  1. `school/notices.php` & `principal/notices.php` (Institutional notice board).
  2. `school/notifications.php` & `principal/parent-communication.php` (Sparrow SMS dispatcher).
  3. `school/certificates.php` & `principal/certificates.php` (Official Character & Transfer certificate issuance).
  4. Global bilingual translation dictionary (`includes/i18n.php` and `assets/js/language.js`) supporting instant English <-> Nepali toggling.
- **How to test completion:** Post a notice -> verify it appears in teacher and student portals. Toggle language to Nepali -> confirm all headers and navigation pills switch to Devanagari script.

---

#### Phase 11: Security Hardening, Automated Testing & Verification
- **Goal:** Audit the rebuilt codebase against security, tenant isolation, and regulatory standards before staging deployment.
- **Checklist:**
  1. Verify all POST endpoints require and validate CSRF tokens.
  2. Confirm uploads directory has script execution blocks enabled.
  3. Test multi-tenant isolation: Verify School A user cannot read or edit School B records.
  4. Test first-login password enforcement across all roles.
  5. Run automated database integrity checks (zero orphan records, zero duplicate codes).
- **How to test completion:** Re-run the automated verification scripts (`scripts/audit_e2e_workflows.php`, `scripts/audit_database_integrity.php`). Confirm 100% of workflows pass cleanly.
