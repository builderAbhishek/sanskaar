# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 02: Complete Project Structure & File Responsibilities

---

### 1. Root Repository Directory Map

The Sanskaar ERP repository is structured into distinct, role-segregated portal directories alongside shared libraries, assets, configurations, and test suites.

```
F:\Developer Abhishek\Website\sanskaar\
├── .gitignore                      # Git exclusion rules
├── COMPLETE_SYSTEM_AUDIT_REPORT.md # Historical audit log (AUDIT-SANSKAAR-2083-FINAL)
├── DATABASE_RESET_PLAN.md          # Database purge and reset plan
├── README.md                       # Project orientation notes
├── index.html                      # Root landing page & portal selection portal
├── PROJECT_DOCUMENTATION/          # Complete reverse engineering documentation (This folder)
├── admin/                          # Main Super Admin (SaaS Platform Admin) Portal
│   ├── includes/                   # Shared admin layout and database components
│   ├── html/                       # Static HTML prototypes (legacy reference)
│   ├── database/                   # Domain schemas, migrations & mapping documentation
│   └── *.php                       # 15 Active Platform Admin controllers & pages
├── school/                         # School Manager (Institutional Administrator) Portal
│   ├── includes/                   # Shared school layout, schema, i18n & DB components
│   ├── html/                       # Static HTML prototypes (legacy reference)
│   ├── database/                   # School domain schema & coverage documentation
│   └── *.php                       # 52 Active School Manager controllers & pages
├── principal/                      # Principal (Academic Head) Portal
│   ├── includes/                   # Shared principal layout & DB components
│   ├── database/                   # Principal domain schema & coverage documentation
│   ├── *.html                      # Static HTML prototypes (27 files)
│   └── *.php                       # 31 Active Principal controllers & pages
├── accountant/                     # Accountant (Financial & Billing) Portal
│   ├── includes/                   # Shared accountant layout & DB components
│   ├── database/                   # Accountant domain schema & coverage documentation
│   ├── *.html                      # Static HTML prototypes (26 files)
│   └── *.php                       # 28 Active Accountant controllers & pages
├── teacher/                        # Teacher (Faculty & Classroom) Portal
│   ├── includes/                   # Shared teacher layout & DB components
│   ├── database/                   # Teacher domain schema & coverage documentation
│   ├── *.html                      # Static HTML prototypes (27 files)
│   └── *.php                       # 30 Active Teacher controllers & pages
├── student/                        # Student & Guardian Portal
│   ├── includes/                   # Shared student layout & DB components
│   ├── database/                   # Student domain schema & coverage documentation
│   ├── *.html                      # Static HTML prototypes (14 files)
│   └── *.php                       # 18 Active Student controllers & pages
├── login/                          # Legacy static HTML login pages (admin.html, school.html, student.html)
├── config/                         # Core system configuration files
│   ├── database.php                # Central PDO database connection handler
│   └── auth_security.php           # Security, session cookie, CSRF & rate limiting engine
├── assets/                         # Global static design assets
│   ├── css/                        # Global stylesheets (main.css)
│   ├── js/                         # Global client logic (language.js)
│   └── fonts/                      # Font files (if packaged locally)
├── css/                            # Supplementary compiled styling
│   └── output.css                  # Compiled Tailwind utility rules
├── data/                           # Temporary data stores & seed data
├── database/                       # Central master database schema and migrations
│   ├── sanskaar_db_schema.sql      # Master baseline SQL schema (55 tables)
│   └── migrations/                 # Incremental SQL migration scripts (01 to 05)
├── scripts/                        # System test scripts, audit utilities, and verification reports
│   ├── *.php                       # E2E test suites, security probes, and DB verification scripts
│   ├── *.js                        # Puppeteer / browser verification scripts
│   ├── *.json                      # Machine-readable test results and audit reports
│   └── *.png                       # Visual audit screenshots and UI regression captures
├── uploads/                        # Physical storage for user uploads (coursework, documents, photos)
│   ├── .htaccess                   # Execution block prevention rule
│   └── assignments/                # Submissions uploaded by students
└── backups/                        # Database SQL backup snapshots
```

---

### 2. Comprehensive Directory & File Classification

Every file in the repository has been audited and classified into one of six operational categories:
1. **Active Controller / Page:** Live PHP script responding to web requests, handling GET rendering or POST actions.
2. **Shared Include Component:** Reusable layout fragment (header, footer, sidebar, topbar, db bootstrap, translation).
3. **Configuration / Security Foundation:** Central runtime settings, database connectivity, or authentication guards.
4. **Static Prototype / Legacy Mockup:** Static `.html` file used during initial UI design prior to PHP conversion.
5. **Database / Migration / Schema:** DDL files, migration logs, or SQL test scripts.
6. **Audit / Test Script / Report:** Automated test scripts, Puppeteer scenarios, or diagnostic summaries.

---

### 3. Detailed Portal-by-Portal File Breakdown

#### 3.1 Platform Admin Portal (`admin/`)
- **Folder Path:** `F:\Developer Abhishek\Website\sanskaar\admin\`
- **Target User:** Main Super Admin / Platform Administrator
- **Active PHP Files (15 files):**
  - `index.php`: Platform SaaS KPI telemetry, active schools, MRR, student count, database status.
  - `schools.php`: School onboarding desk, tenant search, plan allocation, manager provisioning, deactivation.
  - `school-details.php`: 360-degree school inspection, contact directory, subscription details, 404 handler.
  - `users.php`: Platform administrators management, unified cross-tenant user directory.
  - `plans.php`: SaaS subscription pricing tiers (Basic, Standard, Premium) CRUD.
  - `subscriptions.php`: Tenant subscription lifecycle, manual renewals, status overrides.
  - `payments.php`: Payment gateway transaction log (eSewa, Khalti, Bank), receipt attachments.
  - `system-settings.php`: Global SMTP configuration, payment gateway keys, platform branding.
  - `support.php`: Platform customer support desk, ticket conversation threads, status tracking.
  - `reports.php`: High-level SaaS BI analytics, revenue projections, student growth curves.
  - `activity-logs.php`: Immutable platform audit log with action filtering.
  - `change-password.php`: First-login forced password change & voluntary reset for Super Admins.
  - `set-language.php`: Bilingual language switching controller (sets `$_SESSION['sanskaar_lang']`).
  - `login.php`: Platform administrator login authentication endpoint.
  - `logout.php`: Session destruction and redirect to login.
- **Shared Components (`admin/includes/`):**
  - `db.php`: Database connection import, session validation, CSRF verification, admin auth guard (`admin_auth_check()`).
  - `header.php`: HTML `<head>`, Tailwind CSS CDN, meta tags, fonts, document titles.
  - `footer.php`: Closing HTML tags, global script imports, modal closing handlers.
  - `sidebar.php`: Collapsible desktop navigation bar and mobile drawer with real-time badges.
  - `topbar.php`: Breadcrumbs, institutional switcher, bilingual toggle button, profile dropdown.
  - `i18n.php`: Server-side bilingual translation dictionary for English & Nepali.

#### 3.2 School Manager Portal (`school/`)
- **Folder Path:** `F:\Developer Abhishek\Website\sanskaar\school\`
- **Target User:** School Manager / Institutional Administrator
- **Active PHP Files (52 files):**
  - *Core & Dashboard:* `index.php`, `profile.php`, `school-profile.php`, `school-settings.php`, `change-password.php`, `login.php`, `logout.php`.
  - *Academic Structure:* `academic-session.php`, `classes.php`, `sections.php`, `subjects.php`, `timetable.php`.
  - *Student Administration:* `students.php`, `admissions.php`, `student-profile.php`, `parents.php`, `id-cards.php`, `certificates.php`.
  - *Staff & HR:* `teachers.php`, `staff.php`, `roles-permissions.php`.
  - *Attendance Systems:* `attendance.php`, `teacher-attendance.php`, `staff-attendance.php`, `attendance-analytics.php`.
  - *Curriculum & Content:* `homework.php`, `assignments.php`, `study-materials.php`.
  - *Exams & Evaluation:* `exams.php`, `exam-schedule.php`, `marks-entry.php`, `results.php`, `report-card.php`, `exam-analytics.php`.
  - *Financial & Accounts:* `fees.php`, `fee-collection.php`, `fee-structure.php`, `fee-receipt.php`, `expenses.php`, `salary.php`, `accounting.php`, `financial-reports.php`.
  - *Communication & Governance:* `notices.php`, `circulars.php`, `notifications.php`, `documents.php`.
  - *AI & Automation:* `ai-insights.php`, `ai-question-paper.php`, `ai-worksheet.php`, `ai-study-assistant.php`, `automation.php`, `reports.php`.
- **Shared Components (`school/includes/`):**
  - `db.php`: Tenant scoping enforcer (`get_school_id()`), session validator, flash messenger.
  - `header.php`, `footer.php`, `sidebar.php`, `topbar.php`, `i18n.php`: Shared UI chrome.
  - `schema.php`: Fallback schema compatibility definitions and helper mapping.

#### 3.3 Principal Portal (`principal/`)
- **Folder Path:** `F:\Developer Abhishek\Website\sanskaar\principal\`
- **Target User:** School Principal / Academic Supervisor
- **Active PHP Files (31 files):**
  - `index.php`: Academic oversight dashboard, teacher ratios, pass rates, attendance.
  - `academic-session.php`, `classes.php`, `sections.php`, `subjects.php`, `timetable.php`: Curriculum review.
  - `admissions.php`, `students.php`, `promotions.php`: Admissions desk & annual grade promotions.
  - `teachers.php`: Faculty roster, subject allocations, teacher performance.
  - `attendance.php`, `staff-attendance.php`: Student & faculty attendance oversight.
  - `homework.php`, `assignments.php`, `study-materials.php`: Academic rigor supervision.
  - `exams.php`, `exam-schedule.php`, `marks-entry.php`, `results.php`, `report-card.php`: Terminal exams & broadsheet.
  - `certificates.php`: Certificate requisition approval & issuance desk.
  - `notices.php`, `circulars.php`, `parent-communication.php`: Institutional messaging & SMS broadcast.
  - `academic-reports.php`, `ai-insights.php`, `school-profile.php`, `profile.php`, `change-password.php`, `login.php`, `logout.php`.

#### 3.4 Accountant Portal (`accountant/`)
- **Folder Path:** `F:\Developer Abhishek\Website\sanskaar\accountant\`
- **Target User:** Chief Accountant / Billing Officer / Cashier
- **Active PHP Files (28 files):**
  - `index.php`: Financial overview, daily collection, pending dues, cash flow.
  - `fee-collection.php`: Point-of-Sale fee collection counter with quick invoice settlement.
  - `daily-collection.php`: Daily cashier closing report and collection summary.
  - `fee-receipt.php`, `fee-receipts.php`: Printable tax receipts and invoice reprint desk.
  - `pending-fees.php`: Overdue student dues tracker with SMS reminders.
  - `fee-structure.php`: Class-wise fee component breakdown configuration.
  - `fee-records.php`: Master student fee ledger and payment history.
  - `discounts.php`: Scholarships, sibling discounts, and fee concessions.
  - `fines.php`: Late payment penalty rules and waiver logs.
  - `accounting.php`: Cash book, profit & loss, balance sheet view.
  - `income.php`: Non-fee revenue registry (donations, rentals, grants).
  - `expenses.php`: Operational expenditure ledger with category tracking.
  - `ledger.php`, `journal-entries.php`, `vouchers.php`: Relational double-entry vouchers (Payment, Receipt, Journal, Contra).
  - `bank-accounts.php`, `bank-transactions.php`, `bank-reconciliation.php`: Banking transactions and cheque reconciliation.
  - `salary.php`, `payroll.php`: Faculty and staff payroll disbursement register.
  - `financial-reports.php`, `audit-reports.php`, `notices.php`, `profile.php`, `settings.php`, `change-password.php`, `login.php`, `logout.php`.

#### 3.5 Teacher Portal (`teacher/`)
- **Folder Path:** `F:\Developer Abhishek\Website\sanskaar\teacher\`
- **Target User:** Classroom Teacher / Subject Instructor
- **Active PHP Files (30 files):**
  - `index.php`: Faculty dashboard, daily routine, assigned class quick-links.
  - `my-classes.php`, `my-subjects.php`, `my-students.php`: Scoped student directory & password reset.
  - `timetable.php`: Weekly teaching routine and period schedule.
  - `class-attendance.php`, `attendance-history.php`: Daily roll call marker and monthly records.
  - `homework.php`, `create-homework.php`: Homework assignment desk.
  - `assignments.php`, `create-assignment.php`, `download-submission.php`: Term projects and student file grading.
  - `exams.php`, `exam-schedule.php`, `marks-entry.php`: Terminal exam mark input with CDC 35% theory check.
  - `results.php`, `report-cards.php`: Class result broadsheet and student grade sheets.
  - `study-materials.php`, `lesson-plans.php`, `worksheets.php`, `question-papers.php`: Pedagogical repository.
  - `notices.php`, `notifications.php`, `parent-communication.php`: Classroom communication.
  - `leave-application.php`: Faculty leave request and attendance history.
  - `certificates.php`: Student certificate verification.
  - `my-profile.php`, `change-password.php`, `login.php`, `logout.php`.

#### 3.6 Student Portal (`student/`)
- **Folder Path:** `F:\Developer Abhishek\Website\sanskaar\student\`
- **Target User:** Enrolled Student / Parent / Guardian
- **Active PHP Files (18 files):**
  - `index.php`: Student personal dashboard, attendance summary, timetable, fee dues.
  - `profile.php`: Personal, academic, medical, and guardian profile details.
  - `attendance.php`: Personal monthly attendance register and percentage.
  - `timetable.php`: Class daily routine, period timings, subject teachers.
  - `homework.php`: Assigned daily homework tasks with completion toggles.
  - `assignments.php`, `download-submission.php`: Coursework projects, file upload submission desk, grading feedback.
  - `study-materials.php`: Downloadable lecture notes, syllabi, and reference books.
  - `fees.php`, `fee-receipts.php`: Transparent fee ledger, invoice breakdown, printable receipts.
  - `exams.php`, `results.php`: Exam routines and terminal report cards with GPA.
  - `notices.php`, `notifications.php`: Institutional notices and SMS logs.
  - `certificates.php`: Certificate requisition form (Character, Transfer, Bonafide).
  - `change-password.php`, `login.php`, `logout.php`.

---

### 4. Shared Include Architecture Explained

In every portal, code reuse is maintained via the `includes/` subfolder:

```
[portal]/includes/
├── db.php       # Enforces session auth, multi-tenant isolation, CSRF helpers, flash messages
├── header.php   # Declares doctype, head tags, CSS imports, title tags
├── sidebar.php  # Renders role-specific dynamic navigation tree with active route highlighting
├── topbar.php   # Renders user avatar, institution name, language switcher, mobile hamburger
└── footer.php   # Closes DOM containers, binds JavaScript event handlers, renders modals
```

#### How `includes/db.php` Works Across Portals:
1. Calls `config/database.php` to initialize the global `$pdo` instance.
2. Calls `config/auth_security.php` to configure hardened session cookies.
3. Checks authentication:
   - In `/admin/`: verifies `$_SESSION['admin_id']`. If missing, redirects to `login.php`.
   - In `/school/`: verifies `$_SESSION['staff_id']` and `$_SESSION['school_id']`.
   - In `/principal/`: verifies `$_SESSION['principal_id']` or `$_SESSION['staff_id']`.
   - In `/accountant/`: verifies `$_SESSION['staff_id']`.
   - In `/teacher/`: verifies `$_SESSION['staff_id']` or `$_SESSION['teacher_id']`.
   - In `/student/`: verifies `$_SESSION['student_id']` and `$_SESSION['school_id']`.
4. Checks `must_change_password`:
   If `$_SESSION['must_change_password'] == 1`, intercepts the request and forces redirect to `change-password.php`.
5. Exposes helper functions:
   - `get_school_id()`: Returns authenticated tenant ID.
   - `set_flash($type, $msg)` / `get_flash()`: Manages user feedback toasts.
   - `verify_csrf()`: Enforces CSRF token check on POST requests.
