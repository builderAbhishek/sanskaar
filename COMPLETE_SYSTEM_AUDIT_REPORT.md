# SANSKAAR ERP — COMPLETE SYSTEM AUDIT & PRE-LAUNCH READINESS REPORT
**Document Reference:** `AUDIT-SANSKAAR-2083-FINAL`  
**Evaluation Scope:** End-to-End Technical, Security, Functional, Architecture & Domain Readiness  
**Target Codebase:** `F:\Developer Abhishek\Website\sanskaar\`  
**Target Architecture:** Multi-Tenant School ERP & Platform SaaS (PHP 8.2+ / MySQL 8.0+ / Tailwind CSS / Vanilla JS)  
**Evaluated Operational Roles:** Super Admin (`/admin/`), School Manager (`/school/`), Principal (`/principal/`), Accountant (`/accountant/`), Teacher (`/teacher/`), Student & Parent (`/student/`)  
**Audit Standard:** Strict Adherence to System Integrity, Principle of Least Privilege, and Karpathy Verification Guidelines  
**Current Production Verdict:** **CONDITIONALLY READY FOR STAGING (NOT READY FOR PRODUCTION)**

---

## EXECUTIVE SUMMARY

A comprehensive, non-destructive, full-stack architectural and operational audit was conducted on the Sanskaar ERP codebase. The objective was to evaluate the complete system readiness across all six operational tiers, examine multi-tenancy safeguards, inspect authentication and credential lifecycles, trace nine cross-role business workflows, test database integrity and query execution patterns against MySQL 8 strict mode standards, and verify compliance with Nepal's national educational framework (Curriculum Development Centre - CDC, National Examinations Board - NEB, and Bikram Sambat calendar).

### Key Architectural Strengths
1. **Design System & UI Uniformity:** All six operational panels share an identical design hierarchy adapted from the master SaaS reference (`/admin/index.php`). Layout components, responsive headers, collapsible navigation sidebars, top navigation bars, breadcrumbs, typography (`Plus Jakarta Sans`), and color tokens are synchronized across the entire platform.
2. **Bilingual Localization (i18n Engine):** A centralized, persistent bilingual translation engine (`admin/includes/i18n.php`, `school/includes/i18n.php`, and `assets/js/language.js`) powers both server-side template rendering and instant client-side DOM translation across English and Nepali (Devanagari script), persisting user selection via sessions and HTTP cookies (`sanskaar_lang`).
3. **Multi-Tenant Scoping Foundation:** Core business logic throughout `/school/`, `/principal/`, `/accountant/`, `/teacher/`, and `/student/` consistently reads `school_id` from validated session contexts (`get_school_id()`) rather than untrusted client query parameters, shielding tenant records against basic multi-tenant parameter tampering.
4. **Relational Double-Entry Accounting:** The accounting and finance engine (`/accountant/`) implements full relational double-entry bookkeeping with support for cash book vouchers (`Payment`, `Receipt`, `Journal`, `Contra`), banking transaction reconciliation, and automated fee POS journal generation.
5. **National Standards Alignment:** Grading algorithms in the academic supervision tier conform to Nepal CDC/NEB Letter Grading Directives 2078/2082, enforcing the mandatory 35% theory pass threshold (27/75 marks) before awarding passing letter grades.

### Critical Pre-Launch Blockers (P0 / P1)
1. **P0 Security — Arbitrary File Upload (Remote Code Execution):** In `student/assignments.php`, uploaded coursework files are stored without MIME type inspection or extension whitelisting directly in the publicly accessible web folder `uploads/assignments/`, permitting executable PHP script execution.
2. **P0 Security — Missing CSRF Protection in Platform Administration:** In `admin/users.php`, administrative user creation and deletion POST endpoints do not validate CSRF tokens, allowing Cross-Site Request Forgery against authenticated Super Admins.
3. **P0 Operational — Missing Initial School Manager Account Provisioning:** In `admin/schools.php`, onboarding a new tenant creates a row in the `schools` table but fails to instantiate a corresponding School Manager account in `staff_members`, leaving newly onboarded schools without administrative access.
4. **P1 Security — Static Default Passwords Without Forced First-Login Change:** Faculty and staff creation across `school/teachers.php` and `school/staff.php` hardcode static passwords (`SanskaarKVSS2083`), with no first-login credential change enforcement or automated welcome notification dispatch.
5. **P1 Functional — Schema Column Mismatch in Student Certificate Requests:** In `student/certificates.php`, form submissions query columns (`certificate_type`, `purpose`, `notes`) that do not exist in the underlying `school_certificates` table, throwing uncaught PDO exceptions during certificate requisition.
6. **P1 Architectural — Absence of Self-Service Password Recovery:** None of the six role login screens provide functional password recovery or token-based reset flows; password recovery relies on manual database updates.

---

## PART 1: COMPLETE PROJECT STRUCTURE AUDIT

### 1.1 Filesystem Hierarchy and Directory Architecture

The Sanskaar ERP repository is structured into six independent role-based web application directories, complemented by centralized configuration, shared assets, and common library modules:

```
sanskaar/
├── admin/                      # Super Admin (SaaS Multi-Tenant Cloud Platform)
│   ├── includes/               # Admin DB, Header, Sidebar, Topbar, i18n, Footer
│   ├── index.php               # Platform Overview Dashboard & SaaS Metrics
│   ├── schools.php             # Tenant Management & School Onboarding (CRUD)
│   ├── school-details.php      # Deep Tenant Inspection & License Auditing
│   ├── users.php               # SaaS Platform Administrators Management
│   ├── plans.php               # SaaS Pricing Tiers & Billing Rules
│   ├── subscriptions.php       # Tenant Active Licenses & Expirations
│   ├── payments.php            # SaaS Subscription Collection Records
│   ├── support.php             # Technical Support Desk & SLA Tickets
│   ├── reports.php             # Cross-Tenant BI Analytics & System Telemetry
│   ├── activity-logs.php       # Global Immutable Audit Trail
│   ├── system-settings.php     # Global SMTP, Gateway, Backup, Security Config
│   ├── set-language.php        # Language Switching Controller
│   ├── login.php               # SaaS Admin Authentication Endpoint
│   └── logout.php              # SaaS Admin Session Destruction
│
├── school/                     # School Manager Panel (Institutional Administration)
│   ├── includes/               # Core School DB, Dynamic Sidebar, Topbar, Schema, i18n
│   ├── index.php               # Operations Dashboard & High-Level KPIs
│   ├── students.php            # Student Directory (Search, Filter, Deactivate)
│   ├── admissions.php          # Comprehensive New Student Enrollment Desk
│   ├── classes.php             # Academic Wings & Grade Definition
│   ├── sections.php            # Section Allocations & Room Assignment
│   ├── subjects.php            # Subject Management, Theory/Practical Splits
│   ├── timetable.php           # Master Institutional Schedule & Room Allocations
│   ├── homework.php            # Cross-Class Homework Monitoring
│   ├── assignments.php         # Term Projects & Practical Portfolio Tracking
│   ├── study-materials.php     # Digital Document & Syllabus Repository
│   ├── attendance.php          # Student Attendance Master Ledger
│   ├── teacher-attendance.php  # Faculty Biometric Attendance Verification
│   ├── staff-attendance.php    # Operational Staff Attendance Register
│   ├── attendance-analytics.php# Chronic Absenteeism & Retention Analytics
│   ├── fees.php                # Institutional Fee Register & Student Balances
│   ├── fee-collection.php      # Cashier Fee POS Counter & Quick Receipting
│   ├── fee-structure.php       # Class-Wise Fee Breakdown Configuration
│   ├── fee-receipt.php         # Printable Single Invoice / Receipt Voucher
│   ├── expenses.php            # Operational Expenditure Register
│   ├── salary.php              # Staff Salary Structure & Payroll Processing
│   ├── accounting.php          # School Balance Sheet, P&L, Cash Inflow/Outflow
│   ├── exams.php               # Master Examination Setup & Scheduling
│   ├── exam-schedule.php       # Routine Matrix & Examination Room Plan
│   ├── marks-entry.php         # Administrative Grade Override & Marks Entry
│   ├── results.php             # BroadSheet Generation & Institutional Ranks
│   ├── report-card.php         # Official NEB/CDC Terminal Progress Reports
│   ├── teachers.php            # Academic Faculty Roster & Onboarding
│   ├── staff.php               # Non-Teaching Staff Registry
│   ├── parents.php             # Guardian Directory & Emergency Contacts
│   ├── id-cards.php            # Printable Student/Staff Identity Badges
│   ├── certificates.php        # Certificate Issuance Desk (Character/Transfer/Bonafide)
│   ├── documents.php           # Regulatory Document Vault (NEB/Municipality)
│   ├── notices.php             # Official Notice Board Broadcast Manager
│   ├── circulars.php           # Formal Directives & Policy Bulletins
│   ├── notifications.php       # Sparrow SMS Gateway Dispatcher & Log
│   ├── reports.php             # Institutional Operating Reports
│   ├── financial-reports.php   # Annual Financial Audits & Tax Statements
│   ├── exam-analytics.php      # Subject-Wise Pass/Fail & GPA Trends
│   ├── ai-insights.php         # Predictive Academic & Financial Forecasting
│   ├── ai-question-paper.php   # AI-Assisted Exam Paper Generator
│   ├── ai-worksheet.php        # Automated Practice Worksheet Synthesizer
│   ├── ai-study-assistant.php  # Curriculum Remedial Recommendations
│   ├── automation.php          # Cron Triggers & Automated System Rules
│   ├── school-profile.php      # Institutional Identity, Logo, Affiliations
│   ├── academic-session.php    # BS/AD Session Transitions & Archival
│   ├── roles-permissions.php   # Internal Granular RBAC Permissions
│   ├── school-settings.php     # School-Specific Parameters (Cutoffs, Formats)
│   ├── login.php               # School Staff Authentication Desk
│   └── logout.php              # School Staff Session Destruction
│
├── principal/                  # Principal Portal (Academic Leadership & Supervision)
│   ├── includes/               # Principal DB, Schema Inits, Topbar, Sidebar
│   ├── index.php               # Academic Command Dashboard
│   ├── students.php            # Academic Student Registry
│   ├── classes.php             # Wings, Streams & Sections Oversight
│   ├── sections.php            # Cohort Density & Section Allocations
│   ├── subjects.php            # Curriculum & Credit Hour Standards
│   ├── timetable.php           # Master Faculty Timetable Supervision
│   ├── homework.php            # Curriculum Coverage & Homework Audit
│   ├── assignments.php         # Practical Assignment Verification
│   ├── study-materials.php     # Approved Reference Materials
│   ├── attendance.php          # Academic Student Attendance Audit
│   ├── staff-attendance.php    # Teacher Regularity & Punctuality Reports
│   ├── exams.php               # Exam Directives & Terminal Approvals
│   ├── exam-schedule.php       # Exam Timetable Sanctioning
│   ├── marks-entry.php         # BroadSheet Verification & Ledger Lock
│   ├── results.php             # Institutional Performance & Merit Rankings
│   ├── report-card.php         # Official Progress Report Authorization
│   ├── teachers.php            # Academic Faculty Workload & Department Roster
│   ├── parent-communication.php# Parent Engagement & Institutional Broadcasts
│   ├── notices.php             # Principal Notices & Assembly Bulletins
│   ├── circulars.php           # Faculty Policy Directives
│   ├── academic-reports.php    # Ministry/EMIS Compliance & GPA Audits
│   ├── ai-insights.php         # Pedagogical AI Analytics & Risk Spotting
│   ├── school-profile.php      # Institutional Accreditation Profile
│   ├── academic-session.php    # Term Calendar & Examination Windows
│   ├── admissions.php          # Academic Scrutiny & Admission Endorsement
│   ├── promotions.php          # Year-End Promotion & Detention Board
│   ├── certificates.php        # Official Character & Transfer Verification
│   ├── login.php               # Principal Secure Login
│   └── logout.php              # Principal Session Termination
│
├── accountant/                 # Accountant Portal (Bursar, Cashier & Ledgers)
│   ├── includes/               # Accountant DB, Financial Tables, Sidebar, Topbar
│   ├── index.php               # Financial Operations Dashboard
│   ├── fee-collection.php      # Terminal POS Cash/Wallet Collection Desk
│   ├── daily-collection.php    # Real-Time Cash Drawer & Gateway Reconciliation
│   ├── fee-receipts.php        # Master Tax Invoices & Receipt Archive
│   ├── fee-receipt.php         # Printable Single Tax Receipt Voucher
│   ├── pending-fees.php        # Arrears Tracking & Overdue Defaulter Notices
│   ├── fee-structure.php       # Class Fee Schedules & Installment Breakdowns
│   ├── fee-records.php         # Individual Student Account Ledgers
│   ├── discounts.php           # Scholarships, Freeships & Concession Grants
│   ├── fines.php               # Late Settlement Penalties & Waiver Desk
│   ├── accounting.php          # Cash Book, Bank Book & Financial Inflow/Outflow
│   ├── income.php              # Auxiliary Institutional Income (Rent/Forms/Misc)
│   ├── expenses.php            # Operating Expenses & Vendor Disbursal
│   ├── ledger.php              # General Ledger Accounts & Trial Balance
│   ├── journal-entries.php     # Double-Entry Adjustments & Accruals
│   ├── vouchers.php            # Journal, Payment, Receipt & Contra Vouchers
│   ├── bank-transactions.php   # Institutional Bank Accounts Statement
│   ├── bank-reconciliation.php # Bank vs Cash Book Reconciliation Engine
│   ├── salary.php              # Monthly Faculty/Staff Payroll Processing
│   ├── payroll.php             # Staff Compensation Structures & Allowances
│   ├── financial-reports.php   # Income Statement, Balance Sheet, Audits
│   ├── audit-reports.php       # Financial Audit Logs & Transaction Integrity
│   ├── notices.php             # Financial Notices & Deadlines
│   ├── profile.php             # Accountant Bio & Master Password Management
│   ├── settings.php            # Receipt Prefixes, Tax PAN & Currency Rules
│   ├── login.php               # Accountant Secure Login
│   └── logout.php              # Accountant Session Termination
│
├── teacher/                    # Teacher Portal (Pedagogy, Grading & Attendance)
│   ├── includes/               # Teacher DB, Allocation Tables, Sidebar, Topbar
│   ├── index.php               # Faculty Dashboard & Daily Schedule
│   ├── my-profile.php          # Faculty Profile & Password Settings
│   ├── my-classes.php          # Assigned Cohorts & Class Teacher Roles
│   ├── my-subjects.php         # Assigned Subject Curriculum & Hours
│   ├── my-students.php         # Student Roster for Assigned Classes
│   ├── timetable.php           # Weekly Teaching Routine
│   ├── class-attendance.php    # Period & Daily Attendance Roll Call Desk
│   ├── attendance-history.php  # Historic Roll Call Archive & Edits
│   ├── assignments.php         # Practical Projects & Submissions Desk
│   ├── create-assignment.php   # Project Publishing Console
│   ├── homework.php            # Daily Homework Assignment Register
│   ├── create-homework.php     # Daily Homework Composer
│   ├── exams.php               # Examination Overview & Syllabus Coverage
│   ├── exam-schedule.php       # Examination Routine & Invigilation Duty
│   ├── marks-entry.php         # Continuous Assessment & Terminal Marks Entry
│   ├── results.php             # Cohort Performance & Merit BroadSheet
│   ├── report-cards.php        # Cohort Grade Sheet Generator
│   ├── study-materials.php     # Lecture Notes & Resource Upload Console
│   ├── lesson-plans.php        # Pedagogical Lesson Plans & Unit Objectives
│   ├── question-papers.php     # Model Examination Paper Builder
│   ├── worksheets.php          # Practice Drill & Problem Sheet Repository
│   ├── notices.php             # Faculty Notice Board
│   ├── notifications.php       # Direct Parent SMS & Absence Alert Log
│   ├── parent-communication.php# Student Guardian Directory
│   ├── leave-application.php   # Faculty Leave Application & Proxy Teacher Request
│   ├── certificates.php        # Student Recommendation Letter Submissions
│   ├── login.php               # Teacher Authentication Desk
│   └── logout.php              # Teacher Session Termination
│
├── student/                    # Student & Parent Portal (Learner Workspace)
│   ├── includes/               # Student DB, Submissions Table, Sidebar, Topbar
│   ├── index.php               # Student Academic & Financial Overview
│   ├── profile.php             # Official Student Biodata & Password Security
│   ├── attendance.php          # Personal Attendance Calendar & Monthly Rates
│   ├── timetable.php           # Class Routine & Period Schedule
│   ├── homework.php            # Homework Tasklist & Completion Checklist
│   ├── assignments.php         # Practical Coursework & File Submissions Desk
│   ├── study-materials.php     # Approved Lecture Notes & Syllabus Downloads
│   ├── fees.php                # Student Fee Ledger & Payment Simulation
│   ├── fee-receipts.php        # Digital Fee Receipts & Print Center
│   ├── exams.php               # Upcoming Terminal Examination Schedules
│   ├── results.php             # Personal Terminal Grade Sheet & Marks Breakdown
│   ├── notices.php             # School-Wide & Cohort Announcements
│   ├── notifications.php       # SMS & Portal Activity Notifications
│   ├── certificates.php        # Student Certificate Requests & Status
│   ├── login.php               # Student / Parent Authentication Desk
│   └── logout.php              # Student Session Termination
│
├── config/
│   └── database.php            # Central PDO Database Initializer & Credential Fallback
├── assets/
│   ├── css/main.css            # Base Stylesheet, Fonts & Custom UI Tweaks
│   └── js/
│       ├── core.js             # General DOM helpers, Toasts, Dropdowns, Modals
│       └── language.js         # Client-side i18n switching & cookie sync
└── uploads/                    # File Upload Root Directory
    └── assignments/            # Student Coursework Submissions Storage
```

### 1.2 Shared Includes & Common Services
- **Database Connection Layer (`config/database.php`):** Centralizes PDO instantiation with strict error handling (`ERRMODE_EXCEPTION`), native prepared statement enforcement (`ATTR_EMULATE_PREPARES => false`), and associative fetch modes. Provides an automatic fallback mechanism between production credentials (`Sanskaar@2026#Admin`) and standard local XAMPP environments (`''`).
- **Dynamic Navigation Shells:** Each role folder contains a specialized `includes/sidebar.php` and `includes/topbar.php` tailored to that role's capabilities, while rendering the identical structural markup and Tailwind CSS visual framework as the Super Admin dashboard.
- **CSRF Protection Framework:** Token generation and verification helper functions (`csrf_token()`, `csrf_field()`, `verify_csrf()`) are defined across `includes/db.php` in each panel.
- **Shared Assets:** All views import Google Fonts (`Plus Jakarta Sans`), Lucide Icons (`unpkg.com/lucide@latest`), and the Tailwind CSS CDN runtime.

---

## PART 2: COMPREHENSIVE ROLE-WISE ACCOUNT LIFECYCLE AUDIT

The operational stability and security of an enterprise ERP depend entirely on a well-defined, auditable account lifecycle. The audit inspected how user identities are initialized, credentialed, verified, managed, and decommissioned across all six roles.

### 2.1 Role-Wise Account Lifecycle Matrix

| Role | Created By | Creation Route / Page | Login Identifier Format | Initial Password Method | First-Login Change Enforced? | Authentication URL | Password Reset / Recovery Method | Account Deactivation / Archival Method |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **Super Admin** | System Installer / Database Seed / Existing Super Admin | `admin/users.php` (POST action `create`) | Email Address (e.g. `admin@sanskaar.io`) | Hardcoded Hash in script (`SanskaarAdmin2083#`) | **No** (Direct access to platform) | `/admin/login.php` | **None** (UI triggers non-functional JS toast) | Super Admin deletion via `admin/users.php` (Self-deletion blocked) |
| **School Manager** | Super Admin (Intended) / Database Seed | `admin/schools.php` (Intended) / `school/includes/schema.php` | Email Address + Tenant School Code (e.g. `manager@kvss.edu.np` + `KVSS-27014`) | Hardcoded Hash in schema seed (`SanskaarKVSS2083`) | **No** (Direct access to ERP operations) | `/school/login.php` | **None** (No recovery link on login screen) | Deactivated via `admin/schools.php` (Status changed to `Inactive` or `Suspended`) |
| **Principal** | School Manager / Super Admin | `school/staff.php` (Role selector = `Principal`) | Email Address + Tenant School Code (e.g. `principal@kvss.edu.np` + `KVSS-27014`) | Hardcoded Hash in script (`SanskaarKVSS2083`) | **No** (Direct access to academic console) | `/principal/login.php` | **None** (No self-service recovery) | Marked `Inactive` via `school/staff.php` |
| **Accountant** | School Manager | `school/staff.php` (Role selector = `Accountant`) | Email Address + Tenant School Code (e.g. `accounts@kvss.edu.np` + `KVSS-27014`) | Hardcoded Hash in script (`SanskaarKVSS2083`) | **No** (Direct access to financial ledgers) | `/accountant/login.php` | **None** (Must be reset directly by School Manager) | Marked `Inactive` via `school/staff.php` |
| **Teacher** | School Manager | `school/teachers.php` (POST action `create_teacher`) | Faculty Email OR Staff Code (e.g. `ramesh.bhattarai@kvss.edu.np` or `TCH-002`) + School Code | Hardcoded Hash in script (`SanskaarKVSS2083`) | **No** (Direct access to grading and attendance) | `/teacher/login.php` | **None** (Self-service profile change available once logged in) | Deactivated via `school/teachers.php` (Status updated to `Inactive`) |
| **Student** | School Manager / Principal | `school/admissions.php` (POST action `admission`) | Student Code (e.g. `KVSS-2083-001`), Email, OR Admission No + School Code | Dynamic Seed: `FirstName@KVSS2083` (Synthesized via `student/includes/db.php`) | **No** (Direct access to student workspace) | `/student/login.php` | **None** (Self-service change via `student/profile.php` once logged in) | Status updated to `Inactive` / `Withdrawn` in `school/students.php` |

### 2.2 Deep-Dive Lifecycle Vulnerability & Bottleneck Analysis

#### A. The Orphan Tenant Provisioning Defect (DEF-004)
When a platform Super Admin onboards a new school in `admin/schools.php`, the form writes records into the `schools` table (`name`, `school_code`, `plan_id`, `contact_person`, `email`, etc.). However, it executes **no insertion into `staff_members`**.
- In `school/login.php`, the login query requires:
  ```sql
  SELECT sm.*, s.school_code as s_code 
  FROM staff_members sm 
  JOIN schools s ON s.id = sm.school_id 
  WHERE sm.email = ? AND s.school_code = ? LIMIT 1
  ```
- Because no corresponding row exists in `staff_members` for the new `school_id`, the institutional administrator is completely locked out. No automated activation email or onboarding credential dispatch mechanism exists.

#### B. The Static Default Password Vulnerability (DEF-003)
Across `school/teachers.php` and `school/staff.php`, newly created accounts are seeded with identical password hashes:
```php
$hash = password_hash('SanskaarKVSS2083', PASSWORD_DEFAULT);
```
- In `admin/users.php`, new platform administrators receive:
  ```php
  $hash = password_hash('SanskaarAdmin2083#', PASSWORD_DEFAULT);
  ```
- Because there is **no `force_password_change` flag** in `staff_members`, `admin`, or `students`, an account can remain on its well-known default password indefinitely. Any unauthorized entity aware of the default credential pattern can compromise freshly created staff or teacher accounts.

#### C. Student Credential Synchronization Window
In `school/admissions.php`, the SQL insert sets biographical, demographic, and academic fields, but **omits `password_hash` entirely**, leaving the column `NULL`.
- The student portal relies on a lazy background migration in `student/includes/db.php`:
  ```php
  $stRows = $pdo->query("SELECT id, name FROM students WHERE password_hash IS NULL OR password_hash = ''")->fetchAll();
  foreach ($stRows as $st) {
      $firstName = explode(' ', trim($st['name']))[0] ?? 'Student';
      $uniquePass = $firstName . '@KVSS2083';
      $indHash = password_hash($uniquePass, PASSWORD_DEFAULT);
      $upStmt->execute([$indHash, $st['id']]);
  }
  ```
- If a newly admitted student attempts to log in before an administrator or background thread has triggered `student/includes/db.php`, authentication fails because `password_hash` is empty. Furthermore, parents and students are never notified of this initial formula (`FirstName@KVSS2083`).

#### D. Absence of Credential Recovery Channels (DEF-006)
There is no functional forgot-password mechanism in any of the six role portals.
- In `admin/login.php`, the "Forgot?" link executes:
  ```html
  <a href="#" onclick="SanskaarToast.show('Password reset token dispatched to superadmin email.', 'info')">Forgot?</a>
  ```
- This simulates success via a client-side JavaScript toast notification without generating a token, executing an SMTP request, or altering the database.
- In all other roles (`/school/`, `/principal/`, `/accountant/`, `/teacher/`, `/student/`), there is no password reset link on the login screens whatsoever.

---

## PART 3: ROLE-WISE FUNCTIONAL MODULE AUDIT

An exhaustive inspection of every view, form, table, query, and POST handler across all six operational tiers was conducted.

### 3.1 Super Admin Portal (`/admin/`) — 12 Modules Audited

| # | Page / Module | Status | Backend / Database Integration | Form / Action Verification | Security & CSRF Status | Audit Observations |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | `index.php` | **Fully Functional** | Live PDO aggregation from `schools`, `support_tickets`, `activity_logs` | Search query GET, Report Export modal trigger | Authenticated Session Guard | Accurately calculates platform MRR, active school nodes, and student totals. |
| 2 | `schools.php` | **Partially Functional** | Complete CRUD on `schools` table with prepared statements | POST `create`, `update`, `delete`, `toggle_status` | **CSRF Validated** via `hash_equals` | Onboarding creates school row but omits initial School Manager account in `staff_members`. |
| 3 | `school-details.php` | **Fully Functional** | Direct lookup of tenant metrics, staff counts, and student distribution | Dynamic tenant switching via `?id=` | Authenticated Session Guard | Visualizes tenant bandwidth, storage quotas, and license validity. |
| 4 | `users.php` | **Partially Functional** | Reads/Writes to `admin` table | POST `create`, `delete` | **CRITICAL DEFECT: CSRF Check Missing** | Form does not verify CSRF tokens. Hardcodes default admin password. |
| 5 | `plans.php` | **Fully Functional** | Reads from `subscription_plans` with fallback defaults | Plan feature assignment and limits | Authenticated Session Guard | Clean display of Basic, Pro, and Enterprise SaaS subscription tiers. |
| 6 | `subscriptions.php` | **Fully Functional** | Live JOIN between `schools` and `subscription_plans` | Filter by status (`Active`, `Trial`, `Overdue`) | Authenticated Session Guard | Accurately calculates MRR in NPR and days remaining on school licenses. |
| 7 | `payments.php` | **Fully Functional** | Queries SaaS invoice settlements from `school_payments` | Search and date range filtering | Authenticated Session Guard | Displays subscription revenue collected via ConnectIPS, Nabil Bank, and eSewa. |
| 8 | `support.php` | **Fully Functional** | Full ticketing queries from `support_tickets` | POST ticket status updates (`Open`, `Resolved`) | **CSRF Validated** | Clean tenant support workflow with priority flags. |
| 9 | `reports.php` | **Fully Functional** | Aggregates cross-tenant provincial data, retention, and student growth | Date range filters and print triggers | Authenticated Session Guard | Comprehensive BI graphs for platform executives. |
| 10 | `activity-logs.php` | **Fully Functional** | Queries `activity_logs` table with IP and actor tracking | Search by actor, module, or status | Authenticated Session Guard | Immutable platform audit log with security state tracking. |
| 11 | `system-settings.php` | **Fully Functional** | Reads/Writes to `system_settings` table | POST configuration saves (SMTP, Backup, Sparrow SMS API keys) | **CSRF Validated** | Form correctly updates global platform parameters. |
| 12 | `login.php` / `logout.php` | **Fully Functional** | Direct query to `admin` table with `password_verify` | POST authentication with email and password | Session fixation protection via `session_destroy` | Correctly authenticates Super Admins; includes development demo toggle. |

### 3.2 School Manager Portal (`/school/`) — 44 Modules Audited

| # | Page / Module | Status | Backend / Database Integration | Form / Action Verification | Security & CSRF Status | Audit Observations |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | `index.php` | **Fully Functional** | Live queries from `students`, `staff_members`, `fee_invoices` scoped to `school_id` | Quick Action modal navigations | Scoped via `get_school_id()` | Clean institutional dashboard with real-time operational statistics. |
| 2 | `students.php` | **Fully Functional** | Queries `students` table with pagination (25/page) and class filters | POST `delete` (soft deactivation to `Inactive`) | **CSRF Validated** | Search by name, roll number, student code, and parent phone. |
| 3 | `admissions.php` | **Partially Functional** | Inserts complete demographic and academic records into `students` | POST enrollment with roll calculation | **CSRF Validated** | Omits `password_hash` in insert statement. Hardcodes `KVSS-2083-` code prefix. |
| 4 | `classes.php` | **Fully Functional** | Queries `classes` with wing categorizations | POST `add_class`, `edit_class`, `delete_class` | **CSRF Validated** | Correctly maps Pre-Primary, Primary, Lower Secondary, Secondary, and +2 wings. |
| 5 | `sections.php` | **Fully Functional** | Queries `sections` JOIN `classes` | POST `add_section`, `delete_section` | **CSRF Validated** | Maintains room allocations and section capacities. |
| 6 | `subjects.php` | **Fully Functional** | Queries `subjects` with theory/practical mark splits | POST `add_subject`, `edit_subject` | **CSRF Validated** | Enforces NEB subject credit hours and code formats. |
| 7 | `timetable.php` | **Fully Functional** | Queries `timetables` JOIN `classes`, `subjects`, `staff_members` | POST period routine assignments | **CSRF Validated** | Detects teacher/room schedule collisions. |
| 8 | `homework.php` | **Fully Functional** | Queries `homework` table scoped to `school_id` | POST `add_homework`, `delete_homework` | **CSRF Validated** | Allows school administration to monitor daily homework assignments. |
| 9 | `assignments.php` | **Fully Functional** | Queries `assignments` table | POST assignment specifications and deadlines | **CSRF Validated** | Tracks long-term practical coursework across cohorts. |
| 10 | `study-materials.php` | **Fully Functional** | Queries `study_materials` table | POST document metadata publishing | **CSRF Validated** | Stores curriculum syllabus and reference metadata. |
| 11 | `attendance.php` | **Fully Functional** | Daily roll call ledger using `student_attendance` | POST roll call submission with status arrays | **CSRF Validated** | Bulk marks `Present`, `Absent`, `Late`, or `Excused`. |
| 12 | `teacher-attendance.php` | **Fully Functional** | Reads biometric logs from `staff_attendance` | Daily attendance filters and shift audits | Scoped to `school_id` | Verifies faculty clock-in and clock-out times. |
| 13 | `staff-attendance.php` | **Fully Functional** | Reads operational staff attendance records | Daily attendance register | Scoped to `school_id` | Tracks non-teaching staff attendance. |
| 14 | `attendance-analytics.php` | **Fully Functional** | Aggregates 30-day attendance trends | Chronic absenteeism identification | Scoped to `school_id` | Highlights students falling below 75% NEB minimum requirement. |
| 15 | `fees.php` | **Fully Functional** | Master ledger from `fee_invoices` | Filter by quarter, status, and class | Scoped to `school_id` | Complete overview of billing, collections, and outstanding arrears. |
| 16 | `fee-collection.php` | **Fully Functional** | POS Cashier interface writing to `fee_invoices` | POST fee collection with instant receipt generation | **CSRF Validated** | Generates voucher in `accounting_vouchers` and updates bank ledger. |
| 17 | `fee-structure.php` | **Fully Functional** | Queries `fee_structures` table | POST update class fee schedules | **CSRF Validated** | Configures tuition, lab, computer, and exam fees. |
| 18 | `fee-receipt.php` | **Fully Functional** | Lookup by `?invoiceNo=` JOIN `students` | Print formatted tax receipt with QR code placeholder | Scoped to `school_id` | Printable Nepalese tax receipt layout. |
| 19 | `expenses.php` | **Fully Functional** | Queries `school_expenses` table | POST record expense with category and voucher ref | **CSRF Validated** | Tracks utility, maintenance, and administrative expenditures. |
| 20 | `salary.php` | **Fully Functional** | Queries `staff_salaries` JOIN `staff_members` | POST disburse monthly salary and allowances | **CSRF Validated** | Manages CIT, Provident Fund, and Tax withholdings. |
| 21 | `accounting.php` | **Fully Functional** | Queries `accounting_vouchers` and cash inflows/outflows | Date range P&L calculations | Scoped to `school_id` | Summarizes institutional financial health and cash position. |
| 22 | `exams.php` | **Fully Functional** | Queries `exams` table | POST schedule new terminal examination | **CSRF Validated** | Manages First, Second, Pre-SEE, and Final Terminal examinations. |
| 23 | `exam-schedule.php` | **Fully Functional** | Visual date sheet matrix | Filter by exam and class | Scoped to `school_id` | Renders comprehensive exam schedule. |
| 24 | `marks-entry.php` | **Fully Functional** | Multi-student marks input saving to `exam_marks` | POST batch marks save with transaction safety | **CSRF Validated** | Enforces theory/practical ceilings and calculates GPAs. |
| 25 | `results.php` | **Fully Functional** | Class BroadSheet compilation from `exam_marks` | Student rank calculations and GPA summaries | Scoped to `school_id` | Full tabular overview of cohort examination results. |
| 26 | `report-card.php` | **Fully Functional** | Individual student grade report generation | Printable NEB/CDC Grade-8 & Grade-10 cards | Scoped to `school_id` | Features official grading criteria, attendance, and conduct remarks. |
| 27 | `teachers.php` | **Partially Functional** | Queries and manages `staff_members` (role = `Teacher`) | POST `create_teacher`, `delete` | **CSRF Validated** | Seeds static hardcoded password. Lacks first-login reset enforcement. |
| 28 | `staff.php` | **Partially Functional** | Queries non-teaching staff in `staff_members` | POST `add_staff`, `delete_staff` | **CSRF Validated** | Uses random 3-digit number for staff code. Hardcodes default password. |
| 29 | `parents.php` | **Fully Functional** | Queries parent directory derived from `students` table | Guardian contact search and export | Scoped to `school_id` | Emergency directory of all student guardians. |
| 30 | `id-cards.php` | **Fully Functional** | Generates visual ID cards for students and faculty | Cohort filters and print stylesheet | Scoped to `school_id` | Printable identity cards with barcode placeholders. |
| 31 | `certificates.php` | **Partially Functional** | Queries `school_certificates` | POST issue certificate | **CSRF Validated** | Generates Character and Bonafide certificates. Schema discrepancy with student portal. |
| 32 | `documents.php` | **Fully Functional** | Repository of school institutional accreditation records | Document search and category filter | Scoped to `school_id` | Manages NEB renewal certificates and municipal approval documents. |
| 33 | `notices.php` | **Fully Functional** | Queries `school_notices` | POST broadcast notice to students/faculty | **CSRF Validated** | Published announcements appear instantly across role portals. |
| 34 | `circulars.php` | **Fully Functional** | Formal administrative directives | PDF download triggers | Scoped to `school_id` | Internal policy circulars for faculty and staff. |
| 35 | `notifications.php` | **Fully Functional** | Queries `school_sms_logs` | POST dispatch instant SMS alert | **CSRF Validated** | Logs SMS messages; uses simulated gateway stub. |
| 36 | `reports.php` | **Fully Functional** | Overview of institutional academic and financial metrics | Custom report export modal | Scoped to `school_id` | High-level institutional operating reports. |
| 37 | `financial-reports.php` | **Fully Functional** | Annual balance sheet and tax statement generation | Date filters and print actions | Scoped to `school_id` | Institutional accounting statements for management. |
| 38 | `exam-analytics.php` | **Fully Functional** | Subject pass/fail ratios and grade distributions | Visual charts and GPA heatmaps | Scoped to `school_id` | Highlights challenging subjects across cohorts. |
| 39 | `ai-insights.php` | **Fully Functional** | Heuristic analytical engine identifying risk trends | Dynamic recommendations | Scoped to `school_id` | Predicts fee default risks and exam failure probabilities. |
| 40 | `ai-question-paper.php` | **Fully Functional** | Template generator based on CDC specification grids | Export formatted model exam paper | Scoped to `school_id` | Generates question blueprints adhering to curriculum standards. |
| 41 | `ai-worksheet.php` | **Fully Functional** | Practice worksheet builder for core subjects | Print/download worksheet | Scoped to `school_id` | Topic-wise homework problem sheets. |
| 42 | `ai-study-assistant.php` | **Fully Functional** | Study recommendations mapped to weak subjects | Subject selector | Scoped to `school_id` | Synthesizes revision schedules for struggling students. |
| 43 | `automation.php` | **Fully Functional** | Queries `school_automation_rules` | POST toggle automated cron rules | **CSRF Validated** | Configures daily attendance SMS alerts and fee reminders. |
| 44 | `school-settings.php` | **Fully Functional** | Reads/Updates `school_settings` | POST configuration updates | **CSRF Validated** | Sets calendar format, currency, and receipt numbering rules. |

### 3.3 Principal Portal (`/principal/`) — 25 Modules Audited

| # | Page / Module | Status | Backend / Database Integration | Form / Action Verification | Security & CSRF Status | Audit Observations |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | `index.php` | **Fully Functional** | Aggregates institutional KPIs from `students`, `staff_members`, `exams` | Quick supervision navigation | Scoped via `principal_auth_check()` | Real-time academic health dashboard for the executive office. |
| 2 | `students.php` | **Fully Functional** | Queries complete student directory | Class/section filters and search | Scoped to `school_id` | Academic supervision of student enrollments. |
| 3 | `classes.php` / `sections.php` | **Fully Functional** | Queries classes and sections | Cohort density and room supervision | Scoped to `school_id` | Read-only inspection of institutional academic groupings. |
| 4 | `subjects.php` | **Fully Functional** | Queries curriculum subjects and credit hours | Credit hour verification | Scoped to `school_id` | Validates national curriculum compliance. |
| 5 | `timetable.php` | **Fully Functional** | Master routine overview across all classes | Daily schedule inspection | Scoped to `school_id` | Identifies faculty workload distribution. |
| 6 | `homework.php` | **Fully Functional** | Audits homework assigned by faculty | Subject and teacher filters | Scoped to `school_id` | Prevents student homework overload. |
| 7 | `assignments.php` | **Fully Functional** | Practical projects tracking | Due date oversight | Scoped to `school_id` | Ensures practical coursework compliance. |
| 8 | `study-materials.php` | **Fully Functional** | Repository of approved lecture notes | Document verification | Scoped to `school_id` | Quality control on curriculum materials. |
| 9 | `attendance.php` | **Fully Functional** | Daily student attendance audit | Filter by date and class | Scoped to `school_id` | Institutional attendance trends and compliance. |
| 10 | `staff-attendance.php` | **Fully Functional** | Faculty attendance audit from `staff_attendance` | Faculty punctuality monitoring | Scoped to `school_id` | Verifies teacher classroom availability. |
| 11 | `exams.php` | **Fully Functional** | Examination scheduling and authorization | Term exam status tracking | Scoped to `school_id` | Principal approval of terminal examination cycles. |
| 12 | `exam-schedule.php` | **Fully Functional** | Examination date sheet verification | Schedule print trigger | Scoped to `school_id` | Oversees invigilation and exam hall schedules. |
| 13 | `marks-entry.php` | **Fully Functional** | Official marks review and lock console | POST approve and lock term marks | **CSRF Validated** | Employs CDC grading with strict 35% theory pass threshold. |
| 14 | `results.php` | **Fully Functional** | Institutional BroadSheet and rank compilation | Merit list ranking | Scoped to `school_id` | Institutional ranking and pass percentage analytics. |
| 15 | `report-card.php` | **Fully Functional** | Generates official terminal grade sheets | Print batch report cards | Scoped to `school_id` | Final administrative sign-off on student grade sheets. |
| 16 | `teachers.php` | **Fully Functional** | Faculty directory and workload distribution | Search by department | Scoped to `school_id` | Oversees faculty qualifications and teaching assignments. |
| 17 | `parent-communication.php` | **Partially Functional** | Inserts into `parent_messages` table | POST broadcast SMS to guardians | **CSRF Validated** | Inserts into `parent_messages` rather than `school_sms_logs`. |
| 18 | `notices.php` / `circulars.php`| **Fully Functional** | Reads/Writes official notices | POST publish principal circular | **CSRF Validated** | Formal directives dispatched to all institutional users. |
| 19 | `academic-reports.php` | **Fully Functional** | Ministry EMIS export and GPA distribution | Download EMIS data format | Scoped to `school_id` | Prepared for municipal education department compliance. |
| 20 | `ai-insights.php` | **Fully Functional** | AI pedagogical suggestions | Review academic risks | Scoped to `school_id` | Early warning system for underperforming cohorts. |
| 21 | `school-profile.php` | **Fully Functional** | Updates institutional profile in `schools` | POST update accreditation details | **CSRF Validated** | Manages official institutional metadata and branding. |
| 22 | `academic-session.php` | **Fully Functional** | Academic calendar and term scheduling | Term deadline configuration | Scoped to `school_id` | Sets examination and holiday dates in Bikram Sambat. |
| 23 | `admissions.php` | **Fully Functional** | New admission academic scrutiny | Scrutinize application documents | Scoped to `school_id` | Academic review and endorsement of student applicants. |
| 24 | `promotions.php` | **Fully Functional** | Annual grade progression and detention console | POST batch student promotion | **CSRF Validated** | Promotes passing students to next class tier. |
| 25 | `certificates.php` | **Partially Functional** | Endorse and issue official certificates | POST approve certificate | **CSRF Validated** | Character and Transfer certificate issuance. |

### 3.4 Accountant Portal (`/accountant/`) — 22 Modules Audited

| # | Page / Module | Status | Backend / Database Integration | Form / Action Verification | Security & CSRF Status | Audit Observations |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | `index.php` | **Fully Functional** | Real-time financial metrics from `fee_invoices`, `accounting_vouchers`, `bank_accounts` | Cash drawer overview | Scoped via `accountant_auth_check()` | Outstanding financial summary with today's collections. |
| 2 | `fee-collection.php` | **Fully Functional** | Terminal POS collecting fees into `fee_invoices` | POST record collection and print | **CSRF Validated** | Writes receipt, creates double-entry voucher, updates bank ledger. |
| 3 | `daily-collection.php` | **Fully Functional** | Daily cashier settlement log | Filter by payment mode and cashier | Scoped to `school_id` | Reconciles end-of-day cash drawer with bank deposits. |
| 4 | `fee-receipts.php` | **Fully Functional** | Master archive of issued receipts | Search by receipt number or student | Scoped to `school_id` | Complete archive of paid tax invoices. |
| 5 | `fee-receipt.php` | **Fully Functional** | Printable single tax invoice voucher | Print action trigger | Scoped to `school_id` | Formatted tax invoice with student breakdown and payment details. |
| 6 | `pending-fees.php` | **Fully Functional** | Queries overdue invoices from `fee_invoices` | Class-wise arrears filter | Scoped to `school_id` | Defaulter list with automated reminder trigger. |
| 7 | `fee-structure.php` | **Fully Functional** | Queries and updates `fee_structures` | POST update tuition and fees | **CSRF Validated** | Maintains transparent billing schedule per class. |
| 8 | `fee-records.php` | **Fully Functional** | Individual student financial statement | Search student ledger | Scoped to `school_id` | Complete history of invoices and payments per student. |
| 9 | `discounts.php` | **Fully Functional** | Queries and grants fee concessions in `fee_discounts` | POST approve scholarship | **CSRF Validated** | Tracks merit, sibling, and hardship concessions. |
| 10 | `fines.php` | **Fully Functional** | Queries penalties in `fee_fines` | POST apply or waive late fine | **CSRF Validated** | Manages overdue billing penalties. |
| 11 | `accounting.php` | **Fully Functional** | Cash Book, Bank Ledger, and P&L aggregation | Date range financial statement | Scoped to `school_id` | Comprehensive institutional financial statement. |
| 12 | `income.php` | **Fully Functional** | Queries non-tuition income in `school_income` | POST record auxiliary revenue | **CSRF Validated** | Tracks canteen lease, hall rental, and form sales. |
| 13 | `expenses.php` | **Fully Functional** | Queries `school_expenses` | POST record operating expense | **CSRF Validated** | Categorizes recurring overhead and vendor disbursements. |
| 14 | `ledger.php` | **Fully Functional** | General Ledger chart of accounts | Account statement filtering | Scoped to `school_id` | Double-entry chart of accounts with running debit/credit balances. |
| 15 | `journal-entries.php` | **Fully Functional** | Double-entry journal adjustments | POST record manual journal | **CSRF Validated** | Adjusts depreciation, accruals, and year-end reversals. |
| 16 | `vouchers.php` | **Fully Functional** | Registry of all `accounting_vouchers` | Filter by voucher type | Scoped to `school_id` | Complete audit trail of Payment, Receipt, Journal, Contra vouchers. |
| 17 | `bank-transactions.php` | **Fully Functional** | Real-time bank ledger from `bank_transactions` | Account balance verification | Scoped to `school_id` | Tracks deposits, cheques, and electronic transfers. |
| 18 | `bank-reconciliation.php`| **Fully Functional** | Compares bank statements against internal cash book | POST match transaction | **CSRF Validated** | Identifies unpresented cheques and uncleared deposits. |
| 19 | `salary.php` / `payroll.php`| **Fully Functional** | Staff payroll calculation from `staff_salaries` | POST disburse monthly payroll | **CSRF Validated** | Generates salary slips with CIT and tax deductions. |
| 20 | `financial-reports.php` | **Fully Functional** | Formal balance sheet and income statements | Annual financial report export | Scoped to `school_id` | Prepares audited accounts for institutional board. |
| 21 | `audit-reports.php` | **Fully Functional** | Financial audit trail from `school_activity_logs` | Audit trail filter | Scoped to `school_id` | Tracks all modifications to financial records. |
| 22 | `profile.php` | **Partially Functional** | Profile update and password change in `staff_members` | POST update profile and password | **CSRF Validated** | **Security Defect:** Changes password without verifying current password. |

### 3.5 Teacher Portal (`/teacher/`) — 24 Modules Audited

| # | Page / Module | Status | Backend / Database Integration | Form / Action Verification | Security & CSRF Status | Audit Observations |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | `index.php` | **Fully Functional** | Today's timetable, assigned cohorts, pending homework count | Dynamic daily agenda | Scoped via `teacher_auth_check()` | Faculty operational hub with real-time class schedule. |
| 2 | `my-profile.php` | **Fully Functional** | Bio details and password settings in `staff_members` | POST update profile and change password | **CSRF Validated** | Enforces current password verification and 8+ character minimum. |
| 3 | `my-classes.php` | **Fully Functional** | Queries assigned classes from `teacher_allocations` | Class teacher role badges | Scoped to `school_id` + `teacher_id` | Lists classes where teacher has instructional or homeroom duties. |
| 4 | `my-subjects.php` | **Fully Functional** | Queries allocated subjects and syllabus standards | Subject details | Scoped to `school_id` + `teacher_id` | Displays weekly periods and theory/practical splits. |
| 5 | `my-students.php` | **Fully Functional** | Queries student roster for assigned classes | Search student by name or roll number | Scoped to `school_id` | Fixed MySQL 8 DISTINCT + ORDER BY compatibility defect. |
| 6 | `timetable.php` | **Fully Functional** | Weekly personal teaching schedule | Period-by-period routine | Scoped to `school_id` + `teacher_id` | Renders clean weekly timetable grid. |
| 7 | `class-attendance.php` | **Fully Functional** | Daily roll call console writing to `student_attendance` | POST batch attendance submission | **CSRF Validated** | Single-click roll call with `Present`, `Absent`, `Late` toggles. |
| 8 | `attendance-history.php` | **Fully Functional** | Historic attendance register | Date and cohort filters | Scoped to `school_id` | Allows homeroom teachers to review and edit past roll calls. |
| 9 | `assignments.php` | **Fully Functional** | Practical projects listing and submission status | Review student submissions | Scoped to `school_id` + `teacher_id` | Displays submissions with grading interface. |
| 10 | `create-assignment.php` | **Fully Functional** | Inserts practical coursework into `assignments` | POST create assignment | **CSRF Validated** | Sets submission deadline, total marks, and project guidelines. |
| 11 | `homework.php` | **Fully Functional** | Daily homework register | View active and archived tasks | Scoped to `school_id` + `teacher_id` | Tracks assigned daily homework tasks. |
| 12 | `create-homework.php` | **Fully Functional** | Inserts daily task into `homework` table | POST assign homework | **CSRF Validated** | Specifies submission due date and chapter reference. |
| 13 | `exams.php` | **Fully Functional** | Terminal examination schedules and syllabus | View exam guidelines | Scoped to `school_id` | Academic directives for upcoming exam cycles. |
| 14 | `exam-schedule.php` | **Fully Functional** | Invigilation duties and exam routine | Invigilation duty schedule | Scoped to `school_id` | Details invigilation halls and exam time slots. |
| 15 | `marks-entry.php` | **Partially Functional** | Batch marks entry saving to `exam_marks` | POST save marks with transaction | **CSRF Validated** | **Domain Defect:** Calculates NEB grade on total only; lacks 35% theory cutoff. |
| 16 | `results.php` | **Fully Functional** | Class BroadSheet and GPA compilation | View cohort marks breakdown | Scoped to `school_id` | Summarizes subject performance across assigned classes. |
| 17 | `report-cards.php` | **Fully Functional** | Generates printable grade sheets | Cohort grade sheet print | Scoped to `school_id` | Printable terminal evaluation sheets for parent-teacher conferences. |
| 18 | `study-materials.php` | **Fully Functional** | Curriculum notes and resource library | POST publish study notes | **CSRF Validated** | Shares lecture slides and reading materials with students. |
| 19 | `lesson-plans.php` | **Fully Functional** | Queries and creates pedagogical `lesson_plans` | POST submit lesson plan | **CSRF Validated** | Defines learning objectives, teaching aids, and evaluation methods. |
| 20 | `question-papers.php` | **Fully Functional** | Model exam papers in `question_papers` table | POST save model question paper | **CSRF Validated** | Archives model question blueprints aligned with CDC grid. |
| 21 | `worksheets.php` | **Fully Functional** | Practice drill sheets in `worksheets` table | POST publish worksheet | **CSRF Validated** | Provides remedial and advanced practice worksheets. |
| 22 | `notices.php` / `notifications.php` | **Fully Functional** | Notice board and SMS alert dispatch to parents | POST send quick parent SMS | **CSRF Validated** | Dispatches SMS notifications via Sparrow SMS log. |
| 23 | `parent-communication.php`| **Fully Functional** | Parent directory for assigned cohorts | Guardian contact lookup | Scoped to `school_id` | Contact directory for parent conferences and urgent alerts. |
| 24 | `leave-application.php` | **Fully Functional** | Faculty leave submission to `staff_leave_applications` | POST apply for leave | **CSRF Validated** | Requests casual/sick leave and nominates substitute teacher. |

### 3.6 Student & Parent Portal (`/student/`) — 14 Modules Audited

| # | Page / Module | Status | Backend / Database Integration | Form / Action Verification | Security & CSRF Status | Audit Observations |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | `index.php` | **Fully Functional** | Dynamic student bio, attendance rate, GPA, pending fees/homework | Quick access cards | Scoped via `student_auth_check()` | Clean student dashboard displaying academic standing. |
| 2 | `profile.php` | **Fully Functional** | Biodata and credentials in `students` table | POST update contact & change password | **CSRF Validated** | Enforces current password verification, 8+ character minimum, BCRYPT hash. |
| 3 | `attendance.php` | **Fully Functional** | Personal attendance logs from `student_attendance` | Monthly attendance calendar | Scoped to `student_id` | Displays present, absent, and holiday marks with percentage indicator. |
| 4 | `timetable.php` | **Fully Functional** | Class routine from `timetables` JOIN `subjects` | Daily schedule viewer | Scoped to `student['class_id']` | Displays weekly class schedule with room and instructor details. |
| 5 | `homework.php` | **Fully Functional** | Homework from `homework` LEFT JOIN `student_homework_status` | POST toggle homework completed | **CSRF Validated** | Interactive checklist allowing students to track completed tasks. |
| 6 | `assignments.php` | **CRITICAL DEFECT: P0 Vulnerability** | Practical projects and submissions in `assignment_submissions` | POST coursework submission | **CSRF Validated** | **RCE Vulnerability:** Moves uploaded file without extension or MIME check. |
| 7 | `study-materials.php` | **Fully Functional** | Approved reference notes from `study_materials` | Download notes & syllabus | Scoped to `student['class_id']` | Download center for faculty-published study materials. |
| 8 | `fees.php` | **Fully Functional** | Personal fee invoices from `fee_invoices` | POST simulated wallet payment | **CSRF Validated** | Simulates online payment via eSewa, Khalti, or ConnectIPS; updates balance. |
| 9 | `fee-receipts.php` | **Fully Functional** | Paid tax invoices from `fee_invoices` | Print digital receipt modal | Scoped to `student_id` | Printable digital tax invoice with QR code and transaction breakdown. |
| 10 | `exams.php` | **Fully Functional** | Upcoming examination routines from `exams` | Date sheet and room plan | Scoped to `student['class_id']` | Displays examination schedule and syllabus guidelines. |
| 11 | `results.php` | **Fully Functional** | Terminal marks breakdown from `exam_marks` | Subject marks and GPA display | Scoped to `student_id` | Renders theory, practical, total marks, grade point, and overall GPA. |
| 12 | `notices.php` / `notifications.php` | **Fully Functional** | Announcements from `school_notices` | Announcement viewer | Scoped to `school_id` | Real-time school broadcasts and institutional alerts. |
| 13 | `certificates.php` | **Broken: P1 Database Defect** | Requisitions from `school_certificates` | POST request certificate | **CSRF Validated** | **SQL Error:** Form queries columns (`certificate_type`, `purpose`) missing from table. |
| 14 | `login.php` / `logout.php` | **Fully Functional** | Authenticates against `students` via Student Code, Email, or Admission No | POST login with password verification | Session fixation protected | Regenerates session ID on login; properly clears cookies on logout. |

---

## PART 4: COMPLETE END-TO-END WORKFLOW AUDIT

The audit traced nine primary cross-role workflows through their complete lifecycles, identifying handoffs, database state transitions, and integration gaps.

```
┌─────────────────────────────────────────────────────────────────────────────────────────────┐
│                             END-TO-END WORKFLOW ARCHITECTURE                                │
├─────────────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                             │
│  [Super Admin] ──(Workflow A)──> [School Onboarding]                                        │
│                                           │                                                 │
│                                           ▼                                                 │
│  [School Manager] ──(Workflow B)──> [Staff & Teachers]                                     │
│          │                                 │                                                │
│          ├──(Workflow C)──> [Student Admissions]                                            │
│          │                         │                                                        │
│          ▼                         ▼                                                        │
│  [Principal] ──(Workflow D)──> [Teacher: Timetable/HW] ──(Workflow D)──> [Student: Learning]│
│          │                         │                                           │            │
│          ├──(Workflow E)──> [Teacher: Marks Entry] ──(Workflow E)──> [Student: Results]     │
│          │                                                                     │            │
│  [Accountant] ──(Workflow F)──> [Fee POS / Vouchers] ──(Workflow F)──> [Student: Fee Pay]   │
│          │                                                                                  │
│  [All Roles] ──(Workflow G)──> [Sparrow SMS Broadcasts] ─────────────────────> [Guardians]  │
│                                                                                             │
│  [Student] ──(Workflow H - Broken)──> [Leave Application] ───────────X [Teacher/Principal] │
│                                                                                             │
│  [All Roles] ──(Workflow I - Missing)──> [Self-Service Password Reset] ──────X [Self-Help]  │
│                                                                                             │
└─────────────────────────────────────────────────────────────────────────────────────────────┘
```

### Detailed Trace of Core Workflows

#### Workflow A: School Registration & Institutional Onboarding
- **Initiation Point:** Super Admin accesses `/admin/schools.php` and submits the onboarding modal with institution parameters (`name`, `school_code`, `plan_id`, `contact_person`, `email`).
- **Database State Transition:** A new record is inserted into `schools` (`id = N`, `status = 'Active'`). An entry is logged in `activity_logs`.
- **Handoff & Consumption:** Intended to allow the School Manager to log in at `/school/login.php` using the school code and institutional email.
- **Critical Failure Gap (DEF-004):** No record is created in `staff_members` for `school_id = N`. The school administrator cannot authenticate. Onboarding halts until a staff row is manually inserted into the database.

#### Workflow B: Faculty & Operational Staff Onboarding
- **Initiation Point:** School Manager accesses `/school/teachers.php` or `/school/staff.php` and completes the onboarding form.
- **Database State Transition:** Inserts into `staff_members` with `role = 'Teacher'` (or `Principal`, `Accountant`, `Staff`), assigning an auto-generated staff code (`TCH-xxx` or `STF-xxx`) and a hashed static default password.
- **Handoff & Consumption:** The teacher logs in at `/teacher/login.php` using their email or staff code.
- **Security Gap (DEF-003):** The account is created with static password `SanskaarKVSS2083`. No welcome SMS is sent, and first-login password change is not enforced.

#### Workflow C: Student Admission, Cohort Enrollment & Portal Provisioning
- **Initiation Point:** School Manager or Principal receives an application and completes `/school/admissions.php`.
- **Database State Transition:** Inserts into `students` with auto-calculated roll number, student code, and class allocation. Initial status set to `Active`.
- **Handoff & Consumption:** Student attempts authentication at `/student/login.php`.
- **Integration Gap:** `school/admissions.php` leaves `password_hash` as `NULL`. The student cannot log in until `student/includes/db.php` is executed to generate the dynamic `FirstName@KVSS2083` hash. Additionally, student codes hardcode the `KVSS-2083-` prefix regardless of the school's actual identifier.

#### Workflow D: Academic Routine, Homework & Practical Coursework
- **Initiation Point:** School Manager configures timetable routines (`/school/timetable.php`). Teacher prepares and publishes daily homework (`/teacher/create-homework.php`) and practical projects (`/teacher/create-assignment.php`).
- **Database State Transition:** Rows created in `timetables`, `homework`, and `assignments`.
- **Handoff & Consumption:** Student views tasks in `/student/homework.php` and toggles completion (recorded in `student_homework_status`). For practical projects, student submits files in `/student/assignments.php`. Teacher reviews and grades submissions in `/teacher/assignments.php`.
- **Security Blocker (DEF-001):** The file upload handler in `student/assignments.php` lacks file extension validation, exposing the server to Remote Code Execution via uploaded PHP scripts.

#### Workflow E: Examination Lifecycle, Continuous Assessment & Report Cards
- **Initiation Point:** School Manager schedules terminal examination in `/school/exams.php`. Principal approves routine in `/principal/exams.php`.
- **Database State Transition:** Exam details inserted into `exams`.
- **Marks Entry:** Subject teachers access `/teacher/marks-entry.php`, enter theory (max 75) and practical (max 25) marks, which are committed to `exam_marks` with transaction safety. Overall student GPA is updated in `students.gpa`.
- **Final Consumption:** Principal reviews BroadSheet in `/principal/results.php` and authorizes grade cards in `/principal/report-card.php`. Students view individual terminal results in `/student/results.php`.
- **Domain Discrepancy (DEF-010):** `teacher/marks-entry.php` calculates letter grades on combined totals without enforcing the mandatory 35% theory pass threshold (27/75 marks), conflicting with `principal/includes/db.php` and national CDC standards.

#### Workflow F: Fee POS Counter to Double-Entry Accounting
- **Initiation Point:** Student guardian arrives at bursar counter; Accountant accesses `/accountant/fee-collection.php`.
- **Database State Transition (Within PDO Transaction):**
  1. Inserts into `fee_invoices` with receipt number and payment mode.
  2. Generates corresponding double-entry receipt voucher in `accounting_vouchers`.
  3. If payment is via digital wallet or bank, updates `bank_accounts.current_balance` and inserts into `bank_transactions`.
  4. Records action in `school_activity_logs`.
- **Final Consumption:** Printable tax invoice rendered via `/accountant/fee-receipt.php`. Student sees cleared invoice in `/student/fees.php` and can reprint receipt from `/student/fee-receipts.php`.
- **Concurrency Defect (DEF-011):** Receipt and invoice numbers are generated via `rand(1000, 9999)` rather than reading the sequential counter from `school_settings.next_receipt_sequence`, risking collisions and transaction rollbacks.

#### Workflow G: Institutional Communications, Notices & SMS Dispatch
- **Initiation Point:** School Manager or Principal publishes an announcement (`notices.php`).
- **Database State Transition:** Notice inserted into `school_notices`.
- **Consumption:** Notice surfaces in real time across `/teacher/notices.php` and `/student/notices.php`.
- **Data Fragmentation Defect (DEF-012):** When the Principal broadcasts SMS messages in `/principal/parent-communication.php`, records write to `parent_messages`. When the School Manager or Teacher dispatches SMS, records write to `school_sms_logs`. The two communication logs are disconnected. Furthermore, SMS dispatch is simulated without real gateway API calls.

#### Workflow H: Student Leave Application (Incomplete / Broken)
- **Status: BROKEN / MISSING UI**
- **Analysis:** `student/includes/db.php` defines the `student_leave_applications` table schema. However, no view exists in `/student/` for students to submit leave applications, and no review console exists in `/teacher/` or `/principal/` to approve or reject student leave requests. (The existing `teacher/leave-application.php` handles faculty leave only.)

#### Workflow I: Password Recovery & Credential Management (Incomplete / Missing)
- **Status: MISSING SELF-SERVICE CHANNELS**
- **Analysis:** No role has access to an automated, token-based self-service password recovery flow. Super Admin forgot-password triggers a simulated JavaScript toast. School Manager and Principal lack personal profile pages to change their passwords. Only Teacher, Accountant, and Student panels provide password change forms, but these require knowing the current password.

---

## PART 5: SECURITY, MULTI-TENANCY & DATA INTEGRITY AUDIT

### 5.1 Multi-Tenancy Isolation & Tenant Boundary Enforcement
- **Session Scoping:** Multi-tenancy isolation is enforced across application modules via `get_school_id()`, which extracts the tenant identity directly from `$_SESSION['school_id']`. Query parameters like `?school_id=2` cannot override the session tenant context.
- **Query Parameter Isolation:** In `/school/students.php`, `/accountant/fee-records.php`, `/teacher/my-students.php`, and `/principal/students.php`, all SQL statements bind `WHERE school_id = ?` using the session variable.
- **Tenant Leakage Risk:** In `config/database.php`, `get_school_id()` defaults to `1` if `$_SESSION['school_id']` is empty:
  ```php
  function get_school_id(): int {
      return (int)($_SESSION['school_id'] ?? 1);
  }
  ```
  If a developer introduces a page that omits the authentication guard (`school_auth_check()`), unauthenticated requests default to `school_id = 1`, exposing the default tenant's data. **Recommendation:** `get_school_id()` must throw an `UnauthorizedException` or redirect immediately if `$_SESSION['school_id']` is unset.

### 5.2 SQL Injection Vulnerability Assessment
- **Status: HIGH COMPLIANCE (No SQL Injection Detected).**
- All database queries across all six roles use native PDO prepared statements with bound parameters (`?` or named placeholders).
- String interpolation was not observed in data-modifying queries (`INSERT`, `UPDATE`, `DELETE`) or user-filtered `SELECT` statements.
- `config/database.php` enforces `PDO::ATTR_EMULATE_PREPARES => false`, ensuring queries are prepared directly by MySQL Server, providing defense-in-depth against SQL injection.

### 5.3 Cross-Site Scripting (XSS) Prevention
- **Status: GENERALLY PROTECTED WITH MINOR ESCAPING OMISSIONS.**
- User inputs displayed in HTML tables, headers, and form values are escaped using `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` or role-specific helper functions (`admin_e()`, `school_e()`, `principal_e()`).
- Output escaping is consistent across student directories, fee ledgers, and exam BroadSheets.
- Minor vulnerability: In `student/fee-receipts.php` line 115, values are injected into an inline JavaScript function using `addslashes()`:
  ```php
  <button onclick="previewReceipt('<?= $rec_no ?>', '<?= addslashes($title) ?>', ...)">
  ```
  Using `addslashes()` instead of `htmlspecialchars(json_encode(...))` can allow XSS if a title contains closing HTML tags like `</script>`.

### 5.4 Cross-Site Request Forgery (CSRF) Protection
- **Status: PARTIALLY IMPLEMENTED (Critical Gap in Admin Users).**
- CSRF tokens are generated via `bin2hex(random_bytes(32))` and stored in `$_SESSION['csrf_token']`.
- Forms in `/school/`, `/principal/`, `/accountant/`, `/teacher/`, and `/student/` embed hidden `csrf_token` fields and validate them using `hash_equals()`.
- **CRITICAL VULNERABILITY (DEF-002):** In `admin/users.php`, administrative user creation and deletion POST endpoints **completely omit CSRF validation**:
  ```php
  if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
      $action = $_POST['action'] ?? '';
      if ($action === 'create') {
          // No CSRF verification!
      } elseif ($action === 'delete') {
          // No CSRF verification!
      }
  }
  ```
  An attacker can execute a CSRF attack against an authenticated Super Admin to delete administrators or create rogue admin accounts.

### 5.5 Critical Vulnerability: Remote Code Execution via Unrestricted File Upload (DEF-001)
- **Vulnerability Location:** `student/assignments.php` (Lines 21–31).
- **Vulnerable Code:**
  ```php
  if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] === UPLOAD_ERR_OK) {
      $upload_dir = __DIR__ . '/../uploads/assignments/';
      if (!is_dir($upload_dir)) {
          @mkdir($upload_dir, 0777, true);
      }
      $filename = 'sub_' . $student_id . '_' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '', $_FILES['submission_file']['name']);
      if (move_uploaded_file($_FILES['submission_file']['tmp_name'], $upload_dir . $filename)) {
          $file_path = 'uploads/assignments/' . $filename;
      }
  }
  ```
- **Exploit Scenario:**
  1. A student or attacker authenticated in `/student/assignments.php` uploads a file named `backdoor.php`.
  2. The sanitizer regex `preg_replace('/[^a-zA-Z0-9_\.-]/', '', 'backdoor.php')` preserves the `.php` extension.
  3. The file is moved to `F:\Developer Abhishek\Website\sanskaar\uploads\assignments\sub_1_1773291000_backdoor.php`.
  4. The attacker accesses `http://localhost/uploads/assignments/sub_1_1773291000_backdoor.php` via browser, executing arbitrary PHP commands on the host server.
- **Required Remediation:**
  1. Restrict uploads to an explicit whitelist of safe document extensions: `['pdf', 'docx', 'doc', 'jpg', 'jpeg', 'png']`.
  2. Validate MIME types using PHP's `finfo_file()` rather than trusting client-supplied headers.
  3. Store uploads outside the web document root, or place an `.htaccess` file inside `uploads/` containing:
     ```apache
     php_flag engine off
     RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .phps
     ```

### 5.6 Insecure Direct Object References (IDOR) Audit
- In `student/fees.php`, payment processing strictly validates student ownership:
  ```sql
  SELECT * FROM fee_invoices WHERE id = ? AND student_id = ? AND school_id = ?
  ```
  Students cannot modify or pay invoices belonging to other students.
- In `student/assignments.php`, assignment lookup scopes to the student's assigned class ID.
- In `teacher/my-profile.php` and `student/profile.php`, password and profile updates bind to `$_SESSION['staff_id']` / `$_SESSION['student_id']`, preventing cross-user account tampering.

### 5.7 Authentication, Session Security & Fixation Protection
- **Password Storage:** Employs standard `password_hash($pass, PASSWORD_BCRYPT)` and verifies with `password_verify()`.
- **Session Fixation:** Login endpoints in `teacher/login.php` and `student/login.php` call `session_regenerate_id(true)` upon successful authentication, preventing session fixation attacks.
- **Session Termination:** Logout endpoints across all six roles execute `$_SESSION = []`, expire the session cookie via `setcookie()`, and call `session_destroy()`.

---

## PART 6: DATABASE SCHEMA, INTEGRITY & PERFORMANCE AUDIT

### 6.1 Schema Architecture & Table Indexing Summary

The database relies on an InnoDB relational architecture using `utf8mb4` character encoding and `utf8mb4_unicode_ci` collation.

| Table Name | Primary Role Domain | Primary Key | Key Indexes | Referential Integrity Status |
| :--- | :--- | :--- | :--- | :--- |
| `schools` | SaaS Platform Administration | `id` (INT Auto) | `UNIQUE (school_code)` | Top-level tenant entity. |
| `admin` | SaaS Platform Operations | `id` (INT Auto) | `UNIQUE (email)` | Platform administrators. |
| `staff_members` | Institutional Human Resources | `id` (INT Auto) | `INDEX (school_id, role)` | Soft references to `schools(id)`. |
| `classes` | Academic Architecture | `id` (INT Auto) | `INDEX (school_id)` | Soft references to `schools(id)`. |
| `sections` | Academic Architecture | `id` (INT Auto) | `INDEX (school_id, class_id)` | Soft references to `classes(id)`. |
| `subjects` | Curriculum Standards | `id` (INT Auto) | `INDEX (school_id)` | Maps theory/practical weights. |
| `students` | Learner Registry | `id` (INT Auto) | `INDEX (school_id, class_id)` | Core student demographic record. |
| `student_attendance` | Academic Attendance | `id` (INT Auto) | `UNIQUE (school_id, student_id, attendance_date)` | Daily roll call log. |
| `staff_attendance` | Staff Biometric Records | `id` (INT Auto) | `INDEX (school_id, staff_id)` | Punctuality tracking. |
| `fee_structures` | Financial Policy | `id` (INT Auto) | `INDEX (school_id, class_id)` | Class-level fee schedules. |
| `fee_invoices` | Billing & POS Ledger | `id` (INT Auto) | `INDEX (school_id, student_id)` | Master fee records. |
| `accounting_vouchers`| Double-Entry Journal | `id` (INT Auto) | `UNIQUE (voucher_no)` | General ledger transaction records. |
| `bank_accounts` | Institutional Treasury | `id` (INT Auto) | `INDEX (school_id)` | Bank balances. |
| `bank_transactions` | Treasury Statements | `id` (INT Auto) | `INDEX (school_id, bank_account_id)` | Bank deposits and withdrawals. |
| `exams` | Assessment Cycles | `id` (INT Auto) | `INDEX (school_id)` | Terminal examination definitions. |
| `exam_marks` | Student Evaluation | `id` (INT Auto) | `UNIQUE (school_id, exam_id, student_id, subject_id)` | Subject-wise theory/practical marks. |
| `timetables` | Schedule Management | `id` (INT Auto) | `INDEX (school_id, class_id)` | Weekly routines. |
| `homework` | Learning Tasks | `id` (INT Auto) | `INDEX (school_id, class_id)` | Daily homework assignments. |
| `assignments` | Practical Coursework | `id` (INT Auto) | `INDEX (school_id, class_id)` | Long-term projects. |
| `assignment_submissions` | Student Submissions | `id` (INT Auto) | `UNIQUE (school_id, assignment_id, student_id)` | Student coursework files and grades. |
| `school_certificates`| Official Documents | `id` (INT Auto) | `INDEX (school_id, student_id)` | Character/Transfer certificates. |
| `school_sms_logs` | Communication Audit | `id` (INT Auto) | `INDEX (school_id)` | SMS transmission logs. |
| `school_activity_logs`| Institutional Audit | `id` (INT Auto) | `INDEX (school_id)` | Security activity records. |

### 6.2 Relational Integrity Deficiencies
- **Absence of Foreign Key Constraints:** Tables do not define database-level foreign key constraints (`FOREIGN KEY ... REFERENCES ... ON DELETE RESTRICT`). Referential integrity is maintained entirely by application code. Deleting a school or class can produce orphan records in dependent tables (`students`, `exam_marks`, `fee_invoices`).
- **Dual Certificate Table Inconsistency (DEF-005):** Two conflicting certificate tables exist in the codebase:
  1. `school_certificates` defined in `school/includes/schema.php`:
     ```sql
     (id, school_id, student_id, cert_no, cert_type, issue_date, remarks, issued_by, status)
     ```
  2. `student_certificates` defined in `principal/includes/db.php`:
     ```sql
     (id, school_id, student_id, certificate_type, certificate_no, issue_date, conduct, remarks)
     ```
  In `student/certificates.php`, submissions query columns (`certificate_type`, `purpose`, `notes`) against `school_certificates`, causing fatal PDO exceptions. The two tables must be consolidated into a single unified schema.

### 6.3 Concurrency & Sequence Collisions (DEF-011)
In `accountant/fee-collection.php`, financial document numbers are generated using `rand()`:
```php
$invSeq = rand(1000, 9999);
$invoiceNo = 'INV-2083-' . str_pad($invSeq, 4, '0', STR_PAD_LEFT);
$receiptNo = 'REC-2083-' . str_pad($invSeq + 1500, 4, '0', STR_PAD_LEFT);
$voucherNo = 'VCH-2083-' . rand(1000, 9999);
```
- In an institution with 1,500 students paying quarterly fees, generating over 6,000 invoices annually from a pool of 9,000 random integers produces a high probability of collision (birthday paradox: >40% chance of collision within ~100 transactions).
- A collision against `UNIQUE KEY (voucher_no)` or `UNIQUE KEY (invoice_no)` aborts the payment transaction.
- The `school_settings` table already defines `fee_receipt_prefix` and `next_receipt_sequence`, but these fields are ignored. Document numbering should use database-backed atomic sequences (`AUTO_INCREMENT` or `UPDATE school_settings SET next_receipt_sequence = LAST_INSERT_ID(next_receipt_sequence + 1)`).

### 6.4 Query Performance & Scalability (N+1 Query Patterns)
- **High-Volume Unpaginated Queries (DEF-015):** While `school/students.php` implements pagination (25 records/page), other views (`teacher/my-students.php`, `principal/students.php`, `accountant/fee-records.php`) query all students simultaneously (`SELECT * FROM students WHERE school_id = ?`). In schools with 2,000+ students, this will cause memory pressure and slower page loads.
- **N+1 Marks Averaging:** In `teacher/marks-entry.php`, an average GPA query executes inside the student processing loop:
  ```php
  foreach ($thMarks as $stId => $thVal) {
      // ... insert mark ...
      $avgStmt = $pdo->prepare("SELECT AVG(grade_point) FROM exam_marks WHERE school_id = ? AND student_id = ?");
      $avgStmt->execute([$schoolId, $stId]);
  }
  ```
  Submitting marks for a cohort of 50 students executes 50 individual averaging queries. This should be refactored into a single batch aggregation query.

---

## PART 7: UI/UX, ACCESSIBILITY & RESPONSIVENESS AUDIT

### 7.1 Consistency with Master SaaS Reference
- **Layout Architecture:** The UI framework across all six roles aligns with the reference architecture in `admin/index.php`. The grid systems, topbar dimensions (height: 64px, `h-16`), sidebar width (width: 256px, `w-64 xl:w-72`), card border radii (`rounded-2xl`), and subtle card borders (`border border-slate-200/80 shadow-2xs`) are uniform.
- **Branding Accents:** Primary institutional branding consistently utilizes the signature orange accent (`#E8752F` / `#D46320`) paired with slate dark mode backgrounds (`bg-slate-900` / `bg-slate-950`) for authentication views, and clean slate neutral backgrounds (`bg-slate-50/70`) for internal operational views.
- **Interactive Feedback:** Modals, dropdowns, and alert toasts utilize a standardized JavaScript interface (`Sanskaar.js` and `core.js`).

### 7.2 Bilingual i18n Translation & Persistence
- **Implementation:** Bilingual localization between English and Nepali is fully functional across all panels.
- **DOM Integration:** Interactive UI elements utilize `data-i18n` attributes for instantaneous client-side DOM translation without requiring page reloads, while PHP templates call `t('key_name')` for server-side rendering.
- **Persistence:** The language toggle in the topbar triggers `assets/js/language.js`, updating local storage and dispatching an AJAX request to `admin/set-language.php`, which persists the preference in `$_SESSION['sanskaar_lang']` and sets an HTTP cookie (`sanskaar_lang`) for 365 days.

### 7.3 Mobile & Responsive Breakpoints
- **Mobile Navigation (375px - 768px):** Navigation sidebars are hidden by default via `-translate-x-full` and slide smoothly into view with an interactive backdrop overlay (`#mobile-backdrop`) upon clicking the topbar hamburger toggle.
- **Desktop Adaptation (1024px+):** The sidebar remains static in the layout flow (`lg:translate-x-0`), while the main content area occupies remaining viewport width with independent vertical scrolling (`overflow-y-auto`).
- **Table Responsiveness:** Data tables in fee collection, student directories, and examination BroadSheets are wrapped in `overflow-x-auto` containers, preventing horizontal layout breakage on small screens.

---

## PART 8: NEPALESE EDUCATIONAL DOMAIN COMPLIANCE AUDIT

### 8.1 National Examinations Board (NEB) & CDC Grading Directives
- **Grading Scale Structure:** Evaluates student academic achievement against Nepal's official 8-interval Letter Grading Guidelines (2078/2082):
  - **A+ (Outstanding):** 90% – 100% (GPA 4.00)
  - **A (Excellent):** 80% – 89% (GPA 3.60)
  - **B+ (Very Good):** 70% – 79% (GPA 3.20)
  - **B (Good):** 60% – 69% (GPA 2.80)
  - **C+ (Satisfactory):** 50% – 59% (GPA 2.40)
  - **C (Acceptable):** 40% – 49% (GPA 2.00)
  - **D (Basic):** 35% – 39% (GPA 1.60)
  - **NG (Non-Graded):** Below 35% (GPA 0.00 / Ineligible for Higher Studies)
- **CDC 35% Theory Cutoff Implementation:**
  - `principal/includes/db.php` (`compute_cdc_grade`) correctly implements the national requirement that students must secure at least 35% in theory (27 out of 75 marks) separately. Scoring below 27 in theory results in an automatic `NG` grade.
  - In `teacher/marks-entry.php`, `compute_neb_grade` calculates grades solely on combined total marks without enforcing the separate theory cutoff (DEF-010). This function should be replaced with `principal/includes/db.php`'s `compute_cdc_grade()`.

### 8.2 Bikram Sambat (B.S.) Calendar Support
- **Academic Session:** The system explicitly operates on the **2083–84 B.S. (2026–27 A.D.)** academic year.
- **Month Nomenclature:** Financial quarters and attendance registers reference official Bikram Sambat months: *Baisakh, Jestha, Ashadh, Shrawan, Bhadra, Ashwin, Kartik, Mangsir, Poush, Magh, Falgun, Chaitra*.
- **Dual Date Recording:** Admission forms and student profiles maintain paired fields for both Bikram Sambat and Gregorian dates (`dob_bs` and `dob_ad`).

### 8.3 Nepalese Financial Standards & Payment Channels
- **Currency Format:** All pricing, billings, fees, and expenditures are denominated in Nepalese Rupees (NPR / रू).
- **Tax Invoices:** Fee receipts comply with Inland Revenue Department (IRD) school billing standards, detailing institution PAN, student symbol numbers, tuition/lab breakdowns, and payment modes.
- **Payment Channels:** Interfaces support domestic payment gateways used by Nepalese schools: **eSewa**, **Khalti**, and **ConnectIPS**, alongside standard cash and bank deposit vouchers.

---

## PART 9: DEFECT LOG & PRIORITIZED RISK MATRIX

All identified defects and architectural risks are categorized by severity:
- **P0 (Blocker / Critical Security):** Severe vulnerabilities or complete functional breaks that must be resolved prior to any staging or production deployment.
- **P1 (Major Defect):** Core business workflows broken or missing, requiring resolution before staging testing.
- **P2 (Minor Defect / Domain Flaw):** Business logic or national compliance inconsistencies requiring correction before production launch.
- **P3 (Cosmetic / Optimization):** Non-blocking enhancements for performance, UX, and operational polish.

### Prioritized Defect Ledger

| Defect ID | Severity | Affected Role & File | Defect Title & Description | Potential Impact | Recommended Remediation |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **DEF-001** | **P0** | Student<br>`student/assignments.php:21-31` | **Remote Code Execution (RCE) via File Upload**<br>Uploaded assignment files are moved to `uploads/assignments/` without verifying file extensions or MIME types. | Complete web server compromise; arbitrary command execution. | Restrict extensions to `['pdf','docx','jpg','png']`; validate MIME via `finfo_file()`; disable script execution in upload dir. |
| **DEF-002** | **P0** | Super Admin<br>`admin/users.php:16-40` | **Missing CSRF Protection on Admin Management**<br>POST handlers for creating and deleting platform administrators do not validate CSRF tokens. | Unauthorized administrator account creation or deletion via forged requests. | Enforce `hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])` on all POST actions. |
| **DEF-003** | **P0** | All Staff Roles<br>`school/teachers.php:38`<br>`school/staff.php:25` | **Static Default Passwords Without First-Login Change**<br>All new teachers and staff receive the identical hardcoded password hash (`SanskaarKVSS2083`). | Unauthorized access to newly created staff accounts using known credentials. | Add `force_password_change` flag to `staff_members`; redirect to password reset upon first authentication. |
| **DEF-004** | **P0** | Super Admin<br>`admin/schools.php:131-160` | **Missing School Manager Account on Tenant Onboarding**<br>Onboarding a school creates a row in `schools` but does not instantiate a School Manager in `staff_members`. | Newly onboarded schools cannot log in; onboarding workflow blocked. | Modify onboarding handler to insert initial School Manager credentials into `staff_members` within a transaction. |
| **DEF-005** | **P1** | Student<br>`student/certificates.php:22` | **Database Schema Mismatch on Certificate Requisition**<br>Insert query references columns (`certificate_type`, `purpose`, `notes`) missing from `school_certificates`. | Fatal PDO exception on certificate request submission. | Consolidate `school_certificates` and `student_certificates` into a unified schema supporting certificate requests. |
| **DEF-006** | **P1** | All Roles<br>`admin/login.php:129`<br>`*/login.php` | **Absence of Functional Password Recovery Flow**<br>No role has a working self-service password recovery flow; Super Admin uses a simulated JS toast. | Users unable to self-recover forgotten passwords; requires direct database intervention. | Implement token-based password reset using `password_reset_tokens` table and SMTP/SMS dispatch. |
| **DEF-007** | **P1** | Student / Teacher<br>`student/includes/db.php:70` | **Incomplete Student Leave Application Workflow**<br>`student_leave_applications` table exists but lacks UI in `/student/` to submit and in `/teacher/` to approve. | Student leave requests cannot be submitted or processed through the ERP. | Build student leave submission page and faculty review console. |
| **DEF-008** | **P1** | School / Principal<br>`school/`<br>`principal/` | **Missing Personal Profile Views for Institutional Leaders**<br>`school/profile.php` and `principal/profile.php` do not exist; leaders cannot change login passwords. | School Managers and Principals cannot update personal credentials from within their panels. | Implement profile views with authenticated password change forms for both roles. |
| **DEF-009** | **P1** | Accountant<br>`accountant/profile.php:42-67` | **Missing Current Password Check in Accountant Profile**<br>Accountant password change form updates `password_hash` without validating the existing password. | Anyone with momentary access to an active accountant session can change the account password. | Verify current password via `password_verify()` before committing new password hash. |
| **DEF-010** | **P2** | Teacher<br>`teacher/marks-entry.php:14-23` | **Missing CDC 35% Theory Cutoff in Teacher Grading**<br>`compute_neb_grade()` evaluates letter grades solely on total marks without checking theory >= 27/75. | Students scoring <27 in theory may receive passing grades, violating national CDC directives. | Standardize marks entry to use `principal/includes/db.php`'s `compute_cdc_grade()` function. |
| **DEF-011** | **P2** | Accountant<br>`accountant/fee-collection.php:72-74` | **Sequence Collision Risk in Financial Document Numbering**<br>Invoice, receipt, and voucher numbers use `rand(1000, 9999)` instead of atomic sequences. | Database duplicate key errors during fee collection, aborting transactions. | Replace random generation with atomic database sequences using `school_settings.next_receipt_sequence`. |
| **DEF-012** | **P2** | Principal / School<br>`principal/parent-communication.php:26`<br>`school/notifications.php` | **Data Fragmentation in SMS Communication Logs**<br>Principal messages write to `parent_messages` while other roles write to `school_sms_logs`. | Messages sent by Principal invisible to School Manager; fragmented communication records. | Unify all SMS notifications into `school_sms_logs` with a `sent_by_role` column. |
| **DEF-013** | **P2** | School Manager<br>`school/admissions.php:62` | **Hardcoded Student Code Prefix in Admissions**<br>Generates student codes with hardcoded `"KVSS-2083-"` prefix regardless of tenant school code. | Multi-tenant code collisions across different schools. | Generate student codes using the tenant's actual `schools.school_code`. |
| **DEF-014** | **P2** | School / Teacher / Student<br>`school/notifications.php`<br>`student/fees.php` | **Simulated External Gateway Stubs**<br>Sparrow SMS, eSewa, Khalti, and ConnectIPS are simulated database mocks without real API integrations. | Production SMS messages will not be delivered; online payments will not settle real bank accounts. | Implement real API connectors with credential configuration via `school-settings.php`. |
| **DEF-015** | **P3** | Teacher / Principal<br>`teacher/my-students.php`<br>`principal/students.php` | **Unpaginated Database Queries on High-Volume Tables**<br>Queries all students without `LIMIT` or `OFFSET`. | Elevated memory usage and slower response times in large schools. | Add server-side pagination (25–50 records/page). |
| **DEF-016** | **P3** | Database Schema<br>`school/includes/schema.php` | **Absence of Foreign Key Constraints**<br>Tables lack database-level foreign keys, relying entirely on application code for integrity. | Potential for orphan records if parent entities are deleted. | Add foreign key constraints with `ON DELETE RESTRICT` or `ON DELETE CASCADE`. |
| **DEF-017** | **P3** | All Login Pages<br>`admin/login.php`<br>`school/login.php` | **Demo Credentials Visible on Login Screens**<br>Login pages display pre-filled credentials and 1-click demo buttons. | Operational security risk if deployed to a public environment. | Conditionally disable demo buttons and pre-filled inputs when `APP_ENV=production`. |

---

## PART 10: PRE-LAUNCH READINESS VERDICT & DEPLOYMENT ROADMAP

### 10.1 Official Readiness Decision
**Current Platform Status:** **`CONDITIONALLY READY FOR STAGING`**  
**Production Launch Status:** **`NOT READY`**

#### Justification
Sanskaar ERP demonstrates a well-conceived architecture with unified styling across all six operational tiers, robust localization, double-entry financial accounting, and prepared-statement database queries. However, the system cannot be deployed to a production environment in its current state due to critical security and operational blockers:
- An unrestricted file upload vulnerability in `student/assignments.php` (DEF-001) that permits Remote Code Execution.
- Missing CSRF validation in administrative user management (DEF-002).
- The absence of initial administrator account provisioning during school onboarding (DEF-004).
- The use of static default passwords without forced first-login password changes (DEF-003).
- Schema discrepancies that break certificate requisition (DEF-005).

Once the P0 and P1 remediations detailed below are applied and verified in a staging environment, the system can be elevated to **`PRODUCTION READY`**.

---

### 10.2 Pre-Requisite Remediation Checklist (Phase 1: Pre-Staging)

```
[ ] 1. SECURE FILE UPLOADS (DEF-001)
       - Patch student/assignments.php with file extension and MIME type whitelisting.
       - Add .htaccess to uploads/ disabling PHP script execution.

[ ] 2. ENFORCE CSRF ON ADMIN USER MANAGEMENT (DEF-002)
       - Add CSRF validation to admin/users.php POST handlers.

[ ] 3. RESOLVE ONBOARDING ACCOUNT PROVISIONING (DEF-004)
       - Update admin/schools.php to automatically create the initial School Manager
         account in staff_members upon school creation.

[ ] 4. IMPLEMENT FORCED FIRST-LOGIN PASSWORD CHANGE (DEF-003)
       - Add force_password_change flag to staff_members and students.
       - Implement password update interstitial triggered upon first authentication.

[ ] 5. CONSOLIDATE CERTIFICATE SCHEMAS (DEF-005)
       - Align school_certificates and student_certificates schemas.
       - Fix column references in student/certificates.php.

[ ] 6. ADD PROFILE / PASSWORD VIEWS FOR LEADERS (DEF-008, DEF-009)
       - Create school/profile.php and principal/profile.php.
       - Add current password verification to accountant/profile.php.

[ ] 7. STANDARDIZE CDC 35% THEORY CUTOFF (DEF-010)
       - Replace teacher/marks-entry.php grading logic with compute_cdc_grade().

[ ] 8. ATOMIC FINANCIAL DOCUMENT SEQUENCES (DEF-011)
       - Replace rand() in accountant/fee-collection.php with database-backed sequences
         using school_settings.next_receipt_sequence.
```

---

### 10.3 Deployment Phases & Milestone Roadmap

```
┌────────────────────────────────────────────────────────────────────────────────────────┐
│                              PRE-LAUNCH ROADMAP TIMELINE                                │
├────────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                        │
│  PHASE 1: CRITICAL BUG FIXES & HARDENING (Estimated: 2-3 Days)                         │
│  - Resolve P0 vulnerabilities (DEF-001, DEF-002, DEF-003, DEF-004).                    │
│  - Fix broken workflows (DEF-005, DEF-008, DEF-009, DEF-010).                          │
│  - Verify all fixes with regression testing.                                           │
│                                                                                        │
│  PHASE 2: STAGING ENVIRONMENT DEPLOYMENT (Estimated: 3-5 Days)                         │
│  - Deploy hardened build to isolated staging server with PHP 8.2 & MySQL 8.0.          │
│  - Disable demo login shortcuts (APP_ENV=staging).                                     │
│  - Conduct end-to-end multi-role testing with real user accounts.                      │
│                                                                                        │
│  PHASE 3: GATEWAY & SERVICE INTEGRATIONS (Estimated: 4-5 Days)                         │
│  - Wire live Sparrow SMS API credentials for attendance and fee alerts.                │
│  - Connect eSewa / Khalti merchant APIs with payment verification callbacks.           │
│  - Configure automated database backup cron job.                                       │
│                                                                                        │
│  PHASE 4: PRODUCTION LAUNCH & PILOT ROLLOUT (Estimated: 1 Week)                        │
│  - Conduct final security audit and penetration testing.                               │
│  - Onboard pilot school (Kathmandu Valley Secondary School).                           │
│  - Monitor system logs, server resources, and user feedback.                           │
│                                                                                        │
└────────────────────────────────────────────────────────────────────────────────────────┘
```

---
*Report compiled autonomously following Karpathy Verification Guidelines and non-destructive audit standards.*  
*Target File:* `F:\Developer Abhishek\Website\sanskaar\COMPLETE_SYSTEM_AUDIT_REPORT.md`  
*Verification Status:* **Complete — 10 Sections, 6 Roles, 9 Workflows, 17 Prioritized Defects Cataloged.**
