# SANSKAAR ERP — SCHOOL MANAGER PORTAL PAGE INVENTORY

**Project:** Sanskaar ERP (School ERP System)  
**Portal:** School Manager Portal (`school/`)  
**Target URL Base:** `http://localhost/school/` (also alias `http://sanskaar.local/school/`)  
**Database:** `sanskaar_db` (MySQL 8.0+)  
**Associated School:** School ID 7 — *Bhartiya Institute of Technology* (`NP-001`)  
**School Manager Identity:** Manager ID 1 — *Abhishek Chaudhary* (`MGR-007`)  
**Inventory Audit Date:** 2026-11-19  

---

## 1. Executive Portal Structure

The School Manager Portal is the primary administrative operations interface for a subscribed school. All authenticated pages are protected by `school_auth_check()` defined in `school/includes/db.php`, requiring active session variables:
- `$_SESSION['manager_id']` or `$_SESSION['staff_id']`
- `$_SESSION['staff_role'] === 'School_Manager'`
- `$_SESSION['school_id']` (Tenant isolation anchor)

The portal contains **52 distinct PHP files**:
- **44 Sidebar Navigation Pages:** Grouped into 11 functional modules in `school/includes/sidebar.php`.
- **8 Direct / Auxiliary / Action URLs:** Including authentication entrypoints, user security profile, student 360 record view, action/print endpoints, and session termination.

---

## 2. Comprehensive Page-by-Page Inventory

| # | Page / Module Name | File Path | Navigation Type | Category / Module | Associated Tables | Primary Features & Purpose |
| :-: | :--- | :--- | :--- | :--- | :--- | :--- |
| **1** | **Manager Login** | `school/login.php` | Direct Entrypoint | Authentication | `managers`, `schools` | Multi-tenant authentication via School Code + Manager Email/Employee Code, CSRF, rate throttling, dev login. |
| **2** | **Session Logout** | `school/logout.php` | Topbar / Direct | Authentication | `activity_logs` | Clears and destroys session, unsets cookies, redirects with `logged_out` notice. |
| **3** | **Change Password** | `school/change-password.php` | Topbar / Redirect | Security | `managers` | Mandatory password update, current password verification, Bcrypt re-hashing, flag clearing. |
| **4** | **Manager Profile** | `school/profile.php` | Topbar / Direct | Security & Account | `managers`, `schools` | Manager biodata, contact info, photo update, and in-portal password reset. |
| **5** | **Dashboard Overview** | `school/index.php` | Sidebar (OVERVIEW) | Dashboard | `students`, `teachers`, `staff`, `fee_invoices`, `school_notices` | 4 metric KPI cards, monthly collection chart, student gender breakdown, quick action triggers. |
| **6** | **Student Directory** | `school/students.php` | Sidebar (ACADEMICS) | Students | `students`, `classes`, `sections` | Student directory table, class filter, search by CDC symbol/name, roll numbers, status badges. |
| **7** | **Student Profile (360)** | `school/student-profile.php` | Direct (`?id=X`) | Students | `students`, `fee_invoices`, `attendance` | Comprehensive student dossier, guardian contacts, fee payment timeline, attendance record. |
| **8** | **Admissions Desk** | `school/admissions.php` | Sidebar (ACADEMICS) | Admissions | `students`, `classes`, `sections` | New student enrollment form, auto-generated student code & roll number, initial student credentials. |
| **9** | **Classes & Wings** | `school/classes.php` | Sidebar (ACADEMICS) | Classes | `classes`, `sections` | Manage academic grades (Nursery to Class 12), wings (Primary, Middle, Secondary), tuition fees. |
| **10** | **Class Sections** | `school/sections.php` | Sidebar (ACADEMICS) | Sections | `sections`, `classes`, `teachers` | Manage class sections (A, B, C), room numbers, student capacities, and Class Teacher assignments. |
| **11** | **Subject Management** | `school/subjects.php` | Sidebar (ACADEMICS) | Subjects | `subjects`, `classes` | Manage curricular subjects, credit hours, theory/practical breakdown (75/25 CDC), subject codes. |
| **12** | **Timetable Routine** | `school/timetable.php` | Sidebar (ACADEMICS) | Timetable | `timetables`, `classes`, `subjects`, `teachers` | Daily bell routine, classroom timetable grids, teacher-subject slot scheduling. |
| **13** | **Homework Desk** | `school/homework.php` | Sidebar (ACADEMICS) | Academics | `homework`, `classes`, `teachers` | Daily homework assigner, submission due dates, description, subject selector. |
| **14** | **Assignments** | `school/assignments.php` | Sidebar (ACADEMICS) | Academics | `assignments`, `classes` | Term projects, homework assignments, upload requirements, grading criteria. |
| **15** | **Study Materials** | `school/study-materials.php` | Sidebar (ACADEMICS) | Digital Library | `study_materials`, `classes`, `subjects` | PDF notes, syllabus documents, curriculum downloads, digital reference links. |
| **16** | **Daily Roll Call** | `school/attendance.php` | Sidebar (ATTENDANCE) | Attendance | `attendance`, `students`, `classes`, `sections` | Classroom attendance roll call, Present/Absent/Late/Excused radio buttons, bulk submit. |
| **17** | **Teacher Attendance** | `school/teacher-attendance.php` | Sidebar (ATTENDANCE) | Attendance | `teacher_attendance`, `teachers` | Faculty daily roll call, check-in / check-out times, biometric logs, leave status. |
| **18** | **Staff Attendance** | `school/staff-attendance.php` | Sidebar (ATTENDANCE) | Attendance | `staff_attendance`, `staff` | Support staff daily roll call, administrative check-in logs. |
| **19** | **Attendance Analytics** | `school/attendance-analytics.php` | Sidebar (ATTENDANCE) | Analytics | `attendance`, `students` | Visual monthly attendance trends, chronic absenteeism tracking, percentage metrics. |
| **20** | **Fee Ledger** | `school/fees.php` | Sidebar (FINANCE) | Finance | `fee_invoices`, `students` | Master fee accounts, invoice lists, payment statuses (Paid/Partial/Unpaid), net balances. |
| **21** | **Fee Collection POS** | `school/fee-collection.php` | Sidebar (FINANCE) | Cashier POS | `fee_invoices`, `fee_payments`, `fee_invoice_items`, `students` | Student fee search, tuition/bus/lab line items, discount & fine calculations, payment realization. |
| **22** | **Fee Structure** | `school/fee-structure.php` | Sidebar (FINANCE) | Fee Heads | `fee_structures`, `classes` | Class-wise fee tariff slabs, admission fees, monthly tuition heads, exam fees. |
| **23** | **Fee Tax Receipts** | `school/fee-receipt.php` | Sidebar (FINANCE) | Receipts | `fee_invoices`, `students`, `schools` | Printable bilingual fee receipt, invoice voucher number, tax stamp, cashier signature line. |
| **24** | **School Expenses** | `school/expenses.php` | Sidebar (FINANCE) | Expenses | `school_expenses`, `expense_categories` | Operating expenditure vouchers, utilities, lab supplies, maintenance costs, receipt attachments. |
| **25** | **Staff Payroll** | `school/salary.php` | Sidebar (FINANCE) | Payroll | `staff_salaries`, `teachers`, `staff`, `principals`, `accountants` | Monthly salary disbursements, basic pay, allowances, tax deductions (CIT/EPF), net salary slips. |
| **26** | **Accounting & P&L** | `school/accounting.php` | Sidebar (FINANCE) | Financials | `accounting_vouchers`, `bank_accounts` | Double-entry accounting ledger, debit/credit journal vouchers, balance sheet overview. |
| **27** | **Exams Master List** | `school/exams.php` | Sidebar (EXAMINATION) | Exams | `exams`, `academic_sessions` | Terminal exams (First Term, Mid Term, Final, Pre-SEE), exam dates, pass marks, weightage. |
| **28** | **Exam Date Sheet** | `school/exam-schedule.php` | Sidebar (EXAMINATION) | Scheduling | `exam_schedules`, `exams`, `classes`, `subjects` | Day-wise examination schedule, exam room assignments, morning/afternoon shifts. |
| **29** | **Marks Entry (CDC)** | `school/marks-entry.php` | Sidebar (EXAMINATION) | Grading | `exam_marks`, `students`, `subjects`, `exams` | Theory (75) and Practical (25) marks grid, automatic GPA calculation, letter grading. |
| **30** | **Exam Results** | `school/results.php` | Sidebar (EXAMINATION) | Results | `exam_marks`, `students`, `exams` | Class-wise result tabulation sheet, student rank, total marks, percentage, passed/failed lists. |
| **31** | **NEB Report Cards** | `school/report-card.php` | Sidebar (EXAMINATION) | Certificates | `exam_marks`, `students`, `schools` | Official printable CDC/NEB progress report card, GPA, grade scale, remarks, principal seal. |
| **32** | **Teaching Faculty** | `school/teachers.php` | Sidebar (PEOPLE) | Faculty | `teachers` | Add Teacher, Edit Teacher, qualification, department, employee code, reset password, status toggle. |
| **33** | **Non-Teaching Staff** | `school/staff.php` | Sidebar (PEOPLE) | Personnel | `principals`, `accountants`, `staff` | Add Principal/Accountant/Support Staff, salary, department. Strict non-login for staff/clerks. |
| **34** | **Parents Directory** | `school/parents.php` | Sidebar (PEOPLE) | Community | `students` | Parent contacts directory, father/mother names, primary phone numbers, occupation, ward address. |
| **35** | **Printable ID Cards** | `school/id-cards.php` | Sidebar (DOCUMENTS) | Printing | `students`, `schools` | Batch student identity cards with barcode/QR, student photo, emergency contacts, school header. |
| **36** | **Certificates Desk** | `school/certificates.php` | Sidebar (DOCUMENTS) | Verification | `certificates`, `students` | Character certificates, transfer certificates (TC), bonafide letters, certificate serials. |
| **37** | **Document Repository**| `school/documents.php` | Sidebar (DOCUMENTS) | Storage | `school_documents` | Institutional document vault, affiliations, registration papers, audit reports. |
| **38** | **Notices Board** | `school/notices.php` | Sidebar (COMMUNICATION) | Circulars | `school_notices` | Publish public and internal school notices, holiday circulars, target audience selector. |
| **39** | **Circulars** | `school/circulars.php` | Sidebar (COMMUNICATION) | Circulars | `circulars`, `staff` | Official departmental circulars, faculty directives, administrative memos. |
| **40** | **Sparrow SMS & Alerts**| `school/notifications.php` | Sidebar (COMMUNICATION) | SMS Hub | `sms_logs`, `students` | Sparrow SMS gateway dispatch, bulk SMS broadcast to parents, attendance alert templates. |
| **41** | **General Reports** | `school/reports.php` | Sidebar (REPORTS) | EMIS Reports | `students`, `teachers`, `fee_invoices` | Statutory school reports, Ministry of Education (EMIS) exports, student demographics. |
| **42** | **Financial Reports** | `school/financial-reports.php` | Sidebar (REPORTS) | Audit | `fee_invoices`, `school_expenses`, `staff_salaries` | Income vs Expenditure statement, cash collection summaries, fiscal year audit tables. |
| **43** | **Exam Analytics** | `school/exam-analytics.php` | Sidebar (REPORTS) | Performance | `exam_marks`, `classes` | Subject-wise pass percentage graphs, high-performer lists, failure rate analysis. |
| **44** | **AI Predictive Insights**| `school/ai-insights.php` | Sidebar (SMART AI) | AI Tools | `students`, `attendance`, `exam_marks` | At-risk student dropout detection, fee recovery forecasting, academic performance trends. |
| **45** | **AI Question Paper** | `school/ai-question-paper.php` | Sidebar (SMART AI) | AI Generator | `subjects`, `classes` | Generative AI examination question paper generator based on CDC specifications. |
| **46** | **AI Worksheets** | `school/ai-worksheet.php` | Sidebar (SMART AI) | AI Generator | `subjects`, `classes` | Automated student practice worksheets, problem generator with answer keys. |
| **47** | **AI Study Assistant** | `school/ai-study-assistant.php` | Sidebar (SMART AI) | AI Chat | `curriculum` | Interactive pedagogical assistant for lesson plans, teaching aids, and student guidance. |
| **48** | **Automation Rules** | `school/automation.php` | Sidebar (ADMIN) | Workflows | `automation_rules` | Automated scheduled jobs, daily SMS alerts, fee reminder triggers, backup workflows. |
| **49** | **School 360 Profile** | `school/school-profile.php` | Sidebar (ADMIN) | Institution | `schools` | School institutional details, affiliation number, principal name, contact emails, logo. |
| **50** | **Academic Session** | `school/academic-session.php` | Sidebar (ADMIN) | Sessions | `academic_sessions` | Configure active Bikram Sambat (BS) academic session (e.g. 2083-84 BS), term dates. |
| **51** | **Roles & Permissions**| `school/roles-permissions.php` | Sidebar (ADMIN) | RBAC | `principals`, `teachers`, `accountants`, `staff` | RBAC matrix per role, permission profile view, module access rules. |
| **52** | **School Settings** | `school/school-settings.php` | Sidebar (ADMIN) | Configuration | `schools`, `school_settings` | Payment gateways (eSewa, Khalti), Sparrow SMS API credentials, grading system configuration. |

---

## 3. Direct URL Mapping (Hidden from Sidebar)

The following pages require explicit parameter passing or are accessible via user interface headers/modals:

1. **`school/login.php`** — Public entrypoint for school managers.
2. **`school/logout.php`** — Session destruction action handler.
3. **`school/change-password.php`** — Forced redirection when `must_change_password = 1` or via topbar profile menu.
4. **`school/profile.php`** — Personal security and account settings reached via topbar avatar dropdown.
5. **`school/student-profile.php?id={ID}`** — Accessed when clicking "View Profile" on any student row in `students.php`.
6. **`school/fee-receipt.php?invoiceNo={INV}`** — Automatically loaded after fee collection in `fee-collection.php`.

---

## 4. Multi-Tenant Scoping Anchor

Every page includes `require_once 'includes/db.php'` and calls `school_auth_check()`.  
The helper `get_school_id()` returns `(int)$_SESSION['school_id']`.  
For School 7 (`Bhartiya Institute of Technology`), all SQL queries strictly bind `WHERE school_id = 7`. Any attempt to manipulate `GET['school_id']` or view unassigned records is neutralized at the session layer.
