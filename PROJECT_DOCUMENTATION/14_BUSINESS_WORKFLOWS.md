# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 14: Complete End-to-End Business Workflows

---

### 1. Overview of Core Workflows

This document details the operational business logic of Sanskaar ERP, tracing how information and actions flow across all six roles from initial platform onboarding to daily classroom and financial operations.

---

### 2. Detailed End-to-End Workflows

#### Workflow 1 & 2: Platform Admin Onboards School & Provisions School Manager Account
- **Starting Role:** Main Super Admin (`Platform_Admin`)
- **Starting Page:** `admin/schools.php`
- **User Action:** Clicks "Onboard New School", fills institutional details, selects SaaS plan, submits form.
- **Backend Processing:**
  1. Verifies CSRF token and validates email formats and mandatory fields.
  2. Checks uniqueness of `school_code`.
  3. Initiates atomic transaction (`$pdo->beginTransaction()`).
  4. Inserts row into `schools`.
  5. Retrieves `newId` (`lastInsertId()`).
  6. Generates `staff_code = 'MGR-' . str_pad($newId, 3, '0', STR_PAD_LEFT)`.
  7. Generates initial password (`Mgr!<hex>#<rand>`) and hashes it with `PASSWORD_DEFAULT`.
  8. Inserts School Manager row into `staff_members` with `role = 'School_Manager'` and `must_change_password = 1`.
  9. Inserts default institutional settings into `school_settings` (B.S. calendar, NPR currency, receipt prefix).
  10. Commits transaction (`$pdo->commit()`).
  11. Flashes one-time credentials to `$_SESSION['new_school_credentials']`.
  12. Records event in `activity_logs`.
- **Database Tables Affected:** `schools` (INSERT), `staff_members` (INSERT), `school_settings` (INSERT), `activity_logs` (INSERT).
- **Next Responsible Role:** School Manager.
- **Final Result:** School tenant created, manager account provisioned, credentials presented to Super Admin for handover.
- **Failure Scenario:** If code is duplicate or insert fails, `$pdo->rollBack()` runs. Zero orphan records created.

```mermaid
flowchart TD
    A[Super Admin opens admin/schools.php] --> B[Submits Onboarding Form]
    B --> C{Unique school_code?}
    C -->|No| D[Display Duplicate Error Flash]
    C -->|Yes| E[Begin Atomic Transaction]
    E --> F[INSERT INTO schools]
    F --> G[Generate Manager Credentials & Hash]
    G --> H[INSERT INTO staff_members role='School_Manager']
    H --> I[INSERT INTO school_settings]
    I --> J{All Succeeded?}
    J -->|Yes| K[COMMIT Transaction & Flash Credentials Modal]
    J -->|No| L[ROLLBACK Transaction & Flash Error]
```

---

#### Workflow 3 & 4: School Manager First Login & Forced Password Change
- **Starting Role:** School Manager (`School_Manager`)
- **Starting Page:** `school/login.php`
- **User Action:** Enters official email and temporary password, clicks "Sign In".
- **Backend Processing:**
  1. Validates login credentials via `password_verify()`.
  2. Sets session variables (`staff_id`, `school_id`, `must_change_password = 1`).
  3. Redirects to `school/index.php`.
  4. The auth guard in `school/includes/db.php` detects `must_change_password === 1`.
  5. Intercepts navigation and redirects user to `school/change-password.php`.
  6. User inputs current password and enters a new password (min 8 characters).
  7. Backend verifies current password, hashes new password with Bcrypt, updates `staff_members.password_hash`, and sets `staff_members.must_change_password = 0`.
  8. Updates session: `$_SESSION['must_change_password'] = 0`.
  9. Redirects to `school/index.php`.
- **Database Tables Affected:** `staff_members` (UPDATE `password_hash`, `must_change_password`).
- **Next Responsible Role:** School Manager.
- **Final Result:** Account secured, manager reaches dashboard.

---

#### Workflow 5 & 6: School Manager Sets Up Academic Hierarchy (Sessions, Classes, Sections, Subjects)
- **Starting Role:** School Manager
- **Starting Pages:** `school/academic-session.php`, `school/classes.php`, `school/sections.php`, `school/subjects.php`
- **User Action:**
  1. Configures active Bikram Sambat academic session (e.g. `2083 B.S.`).
  2. Creates academic classes (e.g. Nursery, Grade 1 to 10), sets wings and base tuition fees.
  3. Creates classroom sections (Section A, Section B) with room allocations and capacity limits.
  4. Configures curriculum subjects, setting Theory Full Marks (75), Theory Pass Marks (enforcing 35% threshold = 27), Practical Full Marks (25), Practical Pass Marks (10).
- **Backend Processing:** Validates uniqueness within `school_id`, inserts into `classes`, `sections`, `subjects`.
- **Database Tables Affected:** `classes` (INSERT), `sections` (INSERT), `subjects` (INSERT), `school_settings` (UPDATE).
- **Final Result:** Institutional academic structure established.

---

#### Workflow 7: School Manager Onboards Principal and Accountant
- **Starting Role:** School Manager
- **Starting Pages:** `school/teachers.php`, `school/staff.php`
- **User Action:** Enters Principal / Accountant full name, email, phone, salary, department.
- **Backend Processing:**
  1. Generates `staff_code` (e.g. `PRC-001`, `ACC-001`).
  2. Generates initial temporary password (`Prc!...#123`, `Acc!...#456`).
  3. Hashes password with `PASSWORD_DEFAULT`.
  4. Inserts into `staff_members` with `role = 'Principal'` or `'Accountant'`, `must_change_password = 1`.
  5. Flashes credentials for physical handover.
- **Database Tables Affected:** `staff_members` (INSERT).
- **Next Responsible Role:** Principal and Accountant (Perform first-login password change).

---

#### Workflow 8 & 9: Principal Allocates Teachers to Classes and Subjects
- **Starting Role:** Principal (`Principal`)
- **Starting Page:** `principal/teachers.php`
- **User Action:** Inspects teacher roster, clicks "Allocate Class/Subject", selects Class (e.g. Class 10), Section (Section A), Subject (Mathematics), and designates as "Class Teacher" or "Subject Teacher".
- **Backend Processing:**
  1. Checks for conflicting allocations.
  2. Inserts or updates record in `teacher_allocations`.
- **Database Tables Affected:** `teacher_allocations` (INSERT, UPDATE).
- **Next Responsible Role:** Teacher.
- **Final Result:** Teacher's portal is scoped to the assigned class and subject.

---

#### Workflow 10, 11 & 12: Teacher Views Students & Resets Student Credentials
- **Starting Role:** Teacher (`Teacher`)
- **Starting Page:** `teacher/my-students.php`
- **User Action:** Teacher logs in -> navigates to "My Students" -> views student list scoped to allocated classes -> clicks "Reset Password" for a student -> inputs new temporary password -> submits form.
- **Backend Processing:**
  1. Validates that the targeted student belongs to a class allocated to this teacher.
  2. Hashes new password with `PASSWORD_DEFAULT`.
  3. Updates `students.password_hash` and sets `students.must_change_password = 1`.
- **Database Tables Affected:** `students` (UPDATE).
- **Next Responsible Role:** Student.
- **Final Result:** Student receives new credentials and must change password on first login.

---

#### Workflow 13: Student Admission & Enrollment
- **Starting Role:** School Manager / Principal
- **Starting Page:** `school/admissions.php`
- **User Action:** Fills comprehensive enrollment desk form (Personal details, Class & Section placement, Guardian contacts, fee category).
- **Backend Processing:**
  1. Generates unique `student_code` and `admission_no`.
  2. Generates initial temporary password (`Std!<hex>#<rand>`).
  3. Hashes password with Bcrypt.
  4. Inserts record into `students` with `must_change_password = 1`.
  5. Pre-allocates monthly fee heads in `fee_invoices`.
- **Database Tables Affected:** `students` (INSERT), `fee_invoices` (INSERT).
- **Next Responsible Role:** Student & Parents.

---

#### Workflow 14: Daily Roll Call Attendance
- **Starting Role:** Teacher / School Manager
- **Starting Page:** `teacher/class-attendance.php`
- **User Action:** Selects Class and Section -> marks attendance status (`Present`, `Absent`, `Late`, `Excused`) -> submits roll call.
- **Backend Processing:**
  1. Validates teacher allocation.
  2. Executes batch upsert into `student_attendance` for the current date.
  3. Updates student overall attendance rate in `students.attendance_rate`.
  4. If automated SMS rule is active, triggers absence alerts via `school_sms_logs`.
- **Database Tables Affected:** `student_attendance` (INSERT / UPDATE), `students` (UPDATE), `school_sms_logs` (INSERT).
- **Next Responsible Role:** Student & Guardian (Notified of absence).

---

#### Workflow 15, 16 & 17: Homework & Term Project Assignment, Submission & Grading
- **Starting Role:** Teacher
- **Starting Pages:** `teacher/create-assignment.php`, `teacher/assignments.php`
- **User Action:**
  1. Teacher posts assignment with deadline and PDF attachment.
  2. Student logs into `student/assignments.php`, downloads instructions, completes work, and uploads submission file (PDF/DOCX).
  3. Backend stores uploaded file with hashed filename in `uploads/assignments/` and creates record in `assignment_submissions`.
  4. Teacher opens `teacher/assignments.php`, clicks "Download Submission" (`teacher/download-submission.php`), evaluates work, enters Marks Obtained (e.g. 18/20) and feedback.
  5. Student views grade and feedback in `student/assignments.php`.
- **Database Tables Affected:** `assignments` (INSERT), `assignment_submissions` (INSERT, UPDATE).

```mermaid
sequenceDiagram
    autonumber
    actor Teacher
    actor Student
    participant System as Sanskaar ERP
    participant Storage as uploads/assignments/
    participant DB as MySQL

    Teacher->>System: Creates Assignment (Title, Class, Due Date, PDF)
    System->>DB: INSERT INTO assignments
    Student->>System: Views Assignment in student/assignments.php
    Student->>System: Uploads Coursework File (sub_116_hash.pdf)
    System->>Storage: Stores file securely
    System->>DB: INSERT INTO assignment_submissions (status='Pending')
    Teacher->>System: Opens Submission Desk
    Teacher->>System: Streams file via download-submission.php
    Teacher->>System: Inputs Marks (18/20) & Feedback
    System->>DB: UPDATE assignment_submissions SET marks=18, status='Graded'
    Student->>System: Views Graded Feedback
```

---

#### Workflow 18 & 19: Terminal Examination, CDC Marks Entry & Report Cards
- **Starting Role:** Principal & Teachers
- **Starting Pages:** `school/exams.php`, `teacher/marks-entry.php`, `school/results.php`, `school/report-card.php`
- **User Action:**
  1. Principal defines Term Exam and schedules Date Sheet.
  2. Teacher opens Marks Entry desk for their allocated subject, enters Theory and Practical scores.
  3. Backend enforces **CDC 35% theory pass threshold**: If Theory < 35% (e.g. <27/75), grade is flagged as `NG` (Not Graded).
  4. Backend computes overall percentage, Letter Grade (A+, A, B+, B, C+, C, D, NG), and GPA.
  5. Broadsheet is compiled in `school/results.php`.
  6. Official NEB Progress Report Card is generated and printed in `school/report-card.php` for parent signature.
- **Database Tables Affected:** `exams`, `exam_marks`, `students`.

---

#### Workflow 20: Certificate Requisition & Issuance
- **Starting Role:** Student
- **Starting Pages:** `student/certificates.php`, `principal/certificates.php`
- **User Action:**
  1. Student submits certificate application (Character, Transfer, or Bonafide).
  2. Principal reviews requisition in `principal/certificates.php`, clicks "Approve & Issue".
  3. Backend generates unique certificate number (e.g. `CERT-KVSS-2083-0042`), records issuance in `school_certificates`.
  4. Generates formatted printable certificate on school letterhead.
- **Database Tables Affected:** `school_certificates` (INSERT, UPDATE).

---

#### Workflow 21, 22 & 23: Fee Structure Setup, Student Invoicing & Cashier POS Collection
- **Starting Role:** Accountant (`Accountant`)
- **Starting Pages:** `accountant/fee-structure.php`, `accountant/fee-collection.php`, `accountant/fee-receipt.php`
- **User Action:**
  1. Accountant configures class fee heads (Tuition, Lab, Exam, Bus).
  2. Generates monthly fee invoices across enrolled students (`fee_invoices`).
  3. Student or parent approaches cashier counter.
  4. Cashier searches student in POS desk (`fee-collection.php`), selects pending invoice, enters amount paid (Cash/Bank/eSewa).
  5. Backend updates invoice to `Paid` or `Partial`.
  6. Automatically inserts corresponding `Receipt Voucher` into `accounting_vouchers`.
  7. Prints official tax receipt (`fee-receipt.php`) with school PAN and cashier signature.
- **Database Tables Affected:** `fee_structures`, `fee_invoices` (INSERT, UPDATE), `accounting_vouchers` (INSERT).

---

#### Workflow 24: Operating Expenses & Income Recording
- **Starting Role:** Accountant
- **Starting Pages:** `accountant/expenses.php`, `accountant/income.php`, `accountant/vouchers.php`
- **User Action:** Accountant logs operational expenditure (e.g. electricity bill रू 15,000) -> submits payment details -> backend inserts record in `school_expenses` AND generates a `Payment Voucher` in `accounting_vouchers`.
- **Database Tables Affected:** `school_expenses` (INSERT), `accounting_vouchers` (INSERT), `bank_transactions` (INSERT if paid via bank).

---

#### Workflow 25: Staff Payroll Disbursement
- **Starting Role:** Accountant
- **Starting Page:** `accountant/salary.php`
- **User Action:** Selects employee, reviews base salary and statutory deductions (SSF/EPF/Tax), selects payment mode, clicks "Disburse Salary".
- **Backend Processing:** Inserts record into `staff_salaries`, creates `Payment Voucher` in `accounting_vouchers`, updates bank balance in `bank_accounts`.
- **Database Tables Affected:** `staff_salaries` (INSERT), `accounting_vouchers` (INSERT), `bank_accounts` (UPDATE).

---

#### Workflow 26: Sparrow SMS & Parent Communications
- **Starting Role:** Principal / School Manager / Teacher
- **Starting Pages:** `school/notifications.php`, `principal/parent-communication.php`
- **User Action:** Composes notice or emergency alert -> selects recipient group (All Parents, Class Parents) -> submits message.
- **Backend Processing:** Logs message into `school_sms_logs` with `sent_by_role`, recipient phone numbers, and delivery status.
- **Database Tables Affected:** `school_sms_logs` (INSERT).

---

#### Workflow 27: SaaS Subscription Assignment & Renewal
- **Starting Role:** Super Admin
- **Starting Page:** `admin/subscriptions.php`
- **User Action:** Super Admin reviews school plan contract, selects renewal interval, applies payment record, extends `renewal_date` in `schools` and updates `subscriptions`.
- **Database Tables Affected:** `subscriptions` (INSERT, UPDATE), `schools` (UPDATE), `payments` (INSERT).
