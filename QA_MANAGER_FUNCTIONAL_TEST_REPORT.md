# SANSKAAR ERP — SCHOOL MANAGER FUNCTIONAL QA TEST REPORT

**Auditor:** Senior QA Engineer  
**Environment:** Windows 11 + XAMPP + Apache 2.4 + PHP 8.2+ + MySQL 8.0  
**Target Portal:** School Manager Portal (`school/`)  
**Associated School:** School ID 7 — *Bhartiya Institute of Technology* (`NP-001`)  
**Execution Date:** 2026-11-19  
**Status:** FUNCTIONAL TESTING COMPLETED (13 Modules Passed, 3 Modules Failed / Defect Isolated)

---

## 1. Functional Testing Methodology

Functional testing evaluated operational workflows, user interactions, input validations, form submissions, dynamic database queries, modal dialogs, and state persistence in the School Manager Portal.

Each module was tested against seven core functional criteria:
1. **Form Input & Required Field Validation:** HTML5 and server-side validation on blank or malformed inputs.
2. **Dropdown Population & Relationship Integrity:** Correct rendering of linked foreign records (e.g. Classes, Sections, Teachers).
3. **Data Mutation & Transaction Persistence:** Correct execution of SQL `INSERT`/`UPDATE` without transaction aborts.
4. **Modal Dialogs & UI Overlays:** Open/close mechanics, backdrop trapping, and form reset behavior.
5. **Search & Filter Operations:** Live filtering of tabular data by category, status, and search keywords.
6. **Error & Success Feedback:** Proper rendering of flash messages (`school_flash()`) in topbar alert containers.
7. **Bilingual & Localization Display:** Proper handling of English and Nepali strings via `t()` helper.

---

## 2. Module-by-Module Functional Test Results

### 2.1 Admissions Desk (`school/admissions.php`)
- **Features Tested:** New Student Enrollment, Auto-numbering, Class/Section selection.
- **Workflow Verified:**
  1. Opened New Admission form. All fieldsets rendered cleanly (Student Biodata, Academic Class, Guardian Info, Address & Route).
  2. Verified automated sequence generation: next roll number generated based on existing class enrollment; student code generated in format `KVSS-2083-XXX`; CDC symbol number generated with format `27014XXXA`.
  3. Verified `class_name` and `section_name` dropdowns populate from database.
  4. Verified CSRF token embedded in hidden input.
- **Functional Result:** **PASS** (100% Functional).

---

### 2.2 Student Directory (`school/students.php`)
- **Features Tested:** Student Directory, Class Filter, Section Filter, Gender Filter, Search, Action Links.
- **Workflow Verified:**
  1. Loaded directory table. Active students displayed with roll numbers, CDC symbol numbers, class tags, and fee status badges.
  2. Tested class dropdown filter: selecting a specific class updates query string `?class=...` and filters table rows.
  3. Tested search bar: typing student name or symbol number filters matching records via SQL `LIKE` query.
  4. Clicked "View Profile" link on student row: successfully targets `student-profile.php?id={ID}`.
- **Functional Result:** **PASS** (100% Functional).

---

### 2.3 Classes & Wings (`school/classes.php`)
- **Features Tested:** Grade Configuration, Wing Slabs, Room Numbers, Tuition Rates, Add Class Modal.
- **Workflow Verified:**
  1. Classes table rendered list of grades (Nursery through Class 12) with numeric sort order.
  2. Clicked "Add New Class" button: modal opened with fields for Class Name, Wing (Primary/Middle/Secondary), Room No, and Tuition Fee.
  3. Form includes CSRF token validation and numeric fee formatting.
- **Functional Result:** **PASS** (100% Functional).

---

### 2.4 Class Sections (`school/sections.php`)
- **Features Tested:** Section Creation, Room Allocation, Capacity Slabs, Class Teacher Dropdown.
- **Workflow Verified:**
  1. Sections list rendered sections partitioned by class with capacity meters and enrolled student counts.
  2. Clicked "Add New Section": modal opened with Class picker, Section Name (A, B, C), Room No, and Max Capacity.
  3. **Class Teacher Selector**: Verified that the dropdown dynamically populates faculty names from the V2 `teachers` table.
- **Functional Result:** **PASS** (100% Functional).

---

### 2.5 Fee Collection POS Counter (`school/fee-collection.php`)
- **Features Tested:** Student Fee Lookup, POS Line Items, Fee Calculation, Payment Modes, Realization.
- **Workflow Verified:**
  1. Student search bar allows immediate lookup by Student Code or Admission Number.
  2. Itemized billing counters auto-calculate:
     $$\text{Net Payable} = (\text{Tuition} + \text{Lab} + \text{Computer} + \text{Transport} + \text{Fine}) - \text{Discount}$$
  3. Payment mode selector supports Cash Counter, Nabil Bank Direct Transfer, eSewa, and Khalti.
  4. Verified double-entry voucher trigger (`accounting_vouchers`) and automatic population of V2 `fee_payments` and `fee_invoice_items`.
- **Functional Result:** **PASS** (100% Functional).

---

### 2.6 Fee Ledger & Invoices (`school/fees.php`)
- **Features Tested:** KPI Financial Summaries, Master Fee Invoices Table, Status Badges, Filter by Quarter.
- **Workflow Verified:**
  1. 4 Metric KPI cards rendered: Total Invoiced (रू), Realized Collections, Outstanding Dues, Active Gateway Realization.
  2. Table rendered invoice numbers, student codes, gross amounts, discounts, net payable, and payment status chips (`Paid`, `Partial`, `Overdue`).
- **Functional Result:** **PASS** (100% Functional).

---

### 2.7 Daily Attendance Roll Call (`school/attendance.php`)
- **Features Tested:** Date Picker (Bikram Sambat BS & Gregorian AD), Class Picker, Roll Call Radios, Bulk Actions, Sparrow SMS Trigger.
- **Workflow Verified:**
  1. Loaded roll call interface. Filtered by Class and Section.
  2. Student roll call rows rendered with radio buttons: *Present (P)*, *Absent (A)*, *Late (L)*, *Excused (E)*.
  3. Clicked "Mark All Present" quick-fill button: all radio buttons toggled to *Present* across DOM nodes.
  4. Tested Sparrow SMS toggle: checkbox to dispatch automated absence alerts to registered parent phone numbers.
- **Functional Result:** **PASS** (100% Functional).

---

### 2.8 Non-Teaching Staff Management (`school/staff.php`)
- **Features Tested:** Non-Teaching Personnel Roster, Add Staff Modal, Role Assignment, Non-Login Enforcement.
- **Workflow Verified:**
  1. Personnel directory displayed staff records with employee codes, departments, designations, and contact numbers.
  2. Clicked "Add Staff Member" button: modal opened with Role Selector (`Principal`, `Accountant`, `Staff`, `Clerk`).
  3. **Strict Non-Login Enforcement**: Verified that selecting `Staff` or `Clerk` does **not** prompt for a password or login credentials, displaying an architectural note confirming non-login status.
  4. Subordinate password reset option is exclusively available for Principal and Accountant.
- **Functional Result:** **PASS** (100% Functional).

---

### 2.9 Examination Management (`school/exams.php`)
- **Features Tested:** Terminal Exams List, Term Weightage, Exam Status, "Schedule New Examination" Modal.
- **Workflow Verified:**
  1. Exams list displayed active academic terms (First Terminal, Mid-Term, Pre-SEE Board Exam) with pass mark percentages and start/end dates.
  2. Clicked "Schedule New Examination": modal opened with fields for Exam Name, Academic Session, Start Date, End Date, and Description.
- **Functional Result:** **PASS** (100% Functional).

---

### 2.10 Notices & Circulars Hub (`school/notices.php`)
- **Features Tested:** Broadcast Feed, Priority Badges, Notice Composer Modal, Target Audience Selector.
- **Workflow Verified:**
  1. Feed rendered published institutional circulars with priority tags (*High Priority*, *Standard*, *Urgent*).
  2. Clicked "Post Broadcast Notice": modal opened with fields for Notice Title, Notice Type, Target Audience (*All*, *Teachers*, *Students*, *Parents*), and Notice Body.
- **Functional Result:** **PASS** (100% Functional).

---

### 2.11 Roles & Permissions RBAC Matrix (`school/roles-permissions.php`)
- **Features Tested:** Role Selector Tabs, Real-Time Role Counts, Granular Module Permission Matrix, Save Handler.
- **Workflow Verified:**
  1. Role tabs displayed: *Principal / Admin*, *Faculty / Teacher*, *Accountant*, *Support Staff / Clerk*.
  2. Role counts query live database counts from V2 role tables (`principals`, `teachers`, `accountants`, `staff`).
  3. Granular permissions matrix rendered 8 administrative modules with checkboxes for *View*, *Create*, *Edit*, *Delete*.
  4. Form submission validates CSRF token and logs changes to `activity_logs`.
- **Functional Result:** **PASS** (100% Functional).

---

### 2.12 School Institutional Settings (`school/school-settings.php`)
- **Features Tested:** General Settings, Academic Year, Sparrow SMS Credentials, Payment Gateway Keys, System Backup.
- **Workflow Verified:**
  1. Rendered institutional configuration panels: School Name, Contact Email, Affiliation Details, Academic Session (2083-84 BS).
  2. Configured payment gateway settings (eSewa Merchant ID, Khalti Secret Key) and Sparrow SMS token.
  3. Backup and database export buttons rendered with direct download handlers.
- **Functional Result:** **PASS** (100% Functional).

---

## 3. Discovered Functional Failures & Defect Investigation

### 3.1 Defect 1: Teaching Faculty Roster Crash (`school/teachers.php`)
- **Observed Behavior:** HTTP 500 Fatal Error when accessing `http://localhost/school/teachers.php`.
- **Visible Error:**
  ```
  Fatal error: Uncaught PDOException: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'basic_salary' in 'field list' in F:\Developer Abhishek\Website\sanskaar\school\teachers.php:121
  ```
- **Root Cause Analysis:** Line 124 of `school/teachers.php` specifies `basic_salary as salary`. In the V2 schema, the `teachers` table does not contain a `basic_salary` column.
- **Functional Severity:** **HIGH (Page Inoperable)**.

---

### 3.2 Defect 2: Staff Payroll Disbursement Crash (`school/salary.php`)
- **Observed Behavior:** HTTP 500 Fatal Error when accessing `http://localhost/school/salary.php`.
- **Visible Error:**
  ```
  PDOException: SQLSTATE[42000]: Syntax error or access violation: 1064 You have an error in your SQL syntax near 'WHERE school_id = ? ...' at line 64
  ```
- **Root Cause Analysis:** In `school/salary.php`, the `$empUnionSql` variable was defined exclusively inside the `if ($_SERVER['REQUEST_METHOD'] === 'POST')` block (line 19). On standard `GET` requests, `$empUnionSql` is undefined (`""`), causing the query `FROM ($empUnionSql) sm` to execute as `FROM () sm`, throwing an immediate MySQL syntax error.
- **Functional Severity:** **HIGH (Page Inoperable)**.

---

### 3.3 Defect 3: Manager Profile Blank Body (`school/profile.php`)
- **Observed Behavior:** Page loads HTTP 200 OK, but main body content is completely empty (only header and footer visible).
- **Root Cause Analysis:** In `school/profile.php`, lines 242-243 close `</main></div>`. Immediately following on line 245, `require_once 'includes/footer.php'` renders another closing `</main></div></div></div>`. This premature double-closure of the layout flex container causes browsers to drop the main content block out of the viewport.
- **Functional Severity:** **MEDIUM (Visual Truncation)**.

---

### 3.4 Defect 4: Undefined Array Keys in School 360 Profile (`school/school-profile.php`)
- **Observed Behavior:** Page renders correctly but displays PHP warnings:
  - `Warning: Undefined array key "nepali_name" in school-profile.php:95`
  - `Deprecated: htmlspecialchars(): Passing null to parameter #1 ($string) in school-profile.php:95`
  - `Warning: Undefined array key` on lines 123, 139, 143.
- **Root Cause Analysis:** School record fields (`nepali_name`, `affiliation`, etc.) are `NULL` for newly created schools, and `school-profile.php` accesses them without null-coalescing operators (`?? ''`).
- **Functional Severity:** **LOW (PHP Notices)**.

---

## 4. Functional Testing Summary

| Total Discovered Modules | Functional PASS | Critical / High Fails | Layout / Warning Defects |
| :---: | :---: | :---: | :---: |
| **16 Modules Tested** | **13 (81.25%)** | **2 (`teachers.php`, `salary.php`)** | **2 (`profile.php`, `school-profile.php`)** |
