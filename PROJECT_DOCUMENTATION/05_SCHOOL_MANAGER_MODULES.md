# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 05: School Manager Portal Deep Audit

---

### 1. Portal Overview

The **School Manager Portal** (`/school/`) is the central operational command center for an onboarded educational institution. It is operated by the designated institutional administrator stored in `staff_members` with `role = 'School_Manager'`.

All operations in this portal are strictly isolated to the authenticated institution's `school_id` (`$_SESSION['school_id']`).

Total Pages Audited: **52 Active PHP Controllers & Modules**.

---

### 2. Module Specifications (Detailed Functional Format)

#### Module 5.1: Operations Dashboard
- **Portal:** School Manager
- **Page:** `school/index.php`
- **Purpose:** Primary executive overview summarizing real-time institutional KPIs, student enrollment, fee collections, faculty attendance, and urgent operational alerts.
- **Features:**
  - KPI Stat Cards: Enrolled Students, Teaching Faculty, Operational Staff, Fee Collection (Total & Month), Average Student Attendance rate.
  - Quick Action Links: Enroll Student, Collect Fee, Mark Attendance, Post Notice.
  - Visual Widgets: Fee collection monthly trend chart, class-wise enrollment distribution, upcoming term exam dates.
- **Workflow:** User logs in -> redirected to `school/index.php` -> backend validates `$_SESSION['school_id']` -> queries aggregates from `students`, `staff_members`, `fee_invoices`, `student_attendance` -> renders dashboard.
- **Database Tables Used:**
  - *Read:* `schools`, `students`, `staff_members`, `fee_invoices`, `student_attendance`, `classes`.
  - *Write:* None (read-only aggregation).
- **Permissions:** Full Access for School Manager. All queries enforce `WHERE school_id = ?`.
- **Implementation Status:** **WORKING**.

---

#### Module 5.2: Student Directory & Management
- **Portal:** School Manager
- **Page:** `school/students.php`
- **Purpose:** Central student information system (SIS) providing multi-parameter search, status management, student credential resets, and class filtering.
- **Features:**
  - Multi-Parameter Filter: Filter by Academic Wing, Class, Section, Fee Status (`Paid`, `Partial`, `Overdue`), Enrollment Status (`Active`, `Graduated`, `Suspended`, `Transferred`).
  - Student Directory Table: Photo avatar, Student Code, Roll Number, Full Name, Nepali Name, Class & Section, Parent Contact Phone, Fee Due amount, Status badge.
  - Action Dropdown: View Profile, Edit Student, Generate ID Card, Reset Student Password, Deactivate / Archive.
  - Hierarchical Password Reset: Allows School Manager to reset any student's password (auto-generated or manual), setting `must_change_password = 1`.
- **Workflow:** Manager enters page -> filters student list -> clicks "Reset Password" -> enters or auto-generates password -> submits form -> backend updates `students.password_hash` and `students.must_change_password = 1` -> displays credential card.
- **Database Tables Used:**
  - *Read:* `students`, `classes`, `sections`.
  - *Write:* `students` (UPDATE for details, status, password_hash).
- **Permissions:** Full Access. Records strictly bounded by `school_id`.
- **Related Modules:** Admissions, Student Profile, Fee Collection, Attendance, ID Cards.
- **Implementation Status:** **WORKING**.

---

#### Module 5.3: Admissions Desk (New Student Enrollment)
- **Portal:** School Manager
- **Page:** `school/admissions.php`
- **Purpose:** Full-featured enrollment portal for registering new admissions, assigning academic classes, recording guardian details, and provisioning initial student portal credentials.
- **Features:**
  - Tabbed Admission Form:
    1. Basic Information: Student Code, Roll No, English Name, Nepali Devanagari Name, Gender, DOB (B.S. and A.D.), Blood Group.
    2. Academic Placement: Academic Session, Class, Section, Admission Year, Previous School.
    3. Guardian & Family: Father Name, Mother Name, Guardian Name, Primary Emergency Phone, Secondary Guardian Phone, Home Address, Transport Route.
    4. Financial Category: Fee Category, Initial Concession / Scholarship rate.
  - Automated Account Provisioning: Automatically generates initial login credentials and hashes password with Bcrypt (`must_change_password = 1`).
- **Workflow:** Manager fills admission form -> submits POST -> backend checks for duplicate `admission_no` or `student_code` within tenant -> inserts into `students` table -> returns success flash with newly generated admission card.
- **Database Tables Used:**
  - *Read:* `classes`, `sections`, `schools`.
  - *Write:* `students` (INSERT).
- **Permissions:** School Manager only.
- **Implementation Status:** **WORKING**.

---

#### Module 5.4: Academic Wings, Classes & Sections
- **Portal:** School Manager
- **Pages:** `school/classes.php`, `school/sections.php`
- **Purpose:** Defines the institutional grade hierarchy (Pre-Primary, Primary, Lower Secondary, Secondary, Higher Secondary / +2) and physical classroom sections with room capacities.
- **Features:**
  - Classes Desk (`classes.php`): Add/Edit Class (e.g. Nursery, Grade 1 to 12), assign Wing, set Monthly Base Tuition Fee, designate Class Teacher.
  - Sections Desk (`sections.php`): Add/Edit Sections (Section A, B, C), set Room Number, set Max Student Capacity, view enrolled count.
- **Database Tables Used:**
  - *Read/Write:* `classes`, `sections`, `staff_members` (to select class teacher).
- **Foreign Keys:** `sections.class_id -> classes.id`. Both carry `school_id`.
- **Implementation Status:** **WORKING**.

---

#### Module 5.5: Curriculum & Subject Matrix
- **Portal:** School Manager
- **Page:** `school/subjects.php`
- **Purpose:** Defines institutional curriculum, subject codes, and the statutory Nepal CDC/NEB theory vs. practical credit and mark split.
- **Features:**
  - Add / Edit Subject: Subject Name, Subject Code (e.g. `NEP-101`, `MTH-102`), Class assignment.
  - CDC Mark Distribution: Theory Full Marks (e.g. 75), Theory Pass Marks (enforcing 35% threshold = 27), Practical Full Marks (e.g. 25), Practical Pass Marks (e.g. 10), Credit Hours.
  - Subject Type: Compulsory vs. Optional.
- **Database Tables Used:** `subjects`, `classes`.
- **Implementation Status:** **WORKING**.

---

#### Module 5.6: Master Timetable Routine
- **Portal:** School Manager
- **Page:** `school/timetable.php`
- **Purpose:** Constructs the institutional weekly class routine, mapping days of the week (Sunday through Friday), period intervals (1st to 8th period), classrooms, subjects, and assigned instructors.
- **Features:** Routine grid view, conflict detection (preventing the same teacher or room from being assigned to two classes simultaneously), print timetable view.
- **Database Tables Used:** `timetables`, `classes`, `sections`, `subjects`, `staff_members`.
- **Implementation Status:** **WORKING**.

---

#### Module 5.7: Faculty & Staff Administration
- **Portal:** School Manager
- **Pages:** `school/teachers.php`, `school/staff.php`, `school/roles-permissions.php`
- **Purpose:** Comprehensive Human Resources desk managing academic teachers, administrative principals, financial accountants, and support staff.
- **Features:**
  - Onboard Faculty (`teachers.php`): Staff Code, Name, Email, Phone, Role (`Teacher` or `Principal`), Designation, Department, Academic Qualification, Experience, Monthly Salary, Subject Specialization. Automatically provisions portal account with `must_change_password = 1`.
  - Onboard Non-Teaching Staff (`staff.php`): Onboards `Accountant`, `Staff`, or `Clerk`.
  - Credential Handover: Displays copyable card with initial login credentials.
  - Hierarchical Password Reset: School Manager can reset passwords for any faculty or staff member at any time.
- **Database Tables Used:** `staff_members`, `schools`, `teacher_allocations`.
- **Implementation Status:** **WORKING**.

---

#### Module 5.8: Attendance Systems (Student & Staff)
- **Portal:** School Manager
- **Pages:** `school/attendance.php`, `school/teacher-attendance.php`, `school/staff-attendance.php`, `school/attendance-analytics.php`
- **Purpose:** Full attendance tracking system for students and personnel.
- **Features:**
  - Daily Student Roll Call (`attendance.php`): Multi-student batch attendance grid (Present, Absent, Late, Excused, Half-Day) for any class and section.
  - Biometric / Staff Attendance (`teacher-attendance.php`, `staff-attendance.php`): Check-in and check-out recording for teachers and operational personnel.
  - Attendance Analytics (`attendance-analytics.php`): Calculates monthly percentages and identifies chronic absenteeism (<75% threshold).
- **Database Tables Used:** `student_attendance`, `staff_attendance`, `students`, `staff_members`.
- **Implementation Status:** **WORKING**.

---

#### Module 5.9: Examination & Grading Engine (CDC / NEB)
- **Portal:** School Manager
- **Pages:** `school/exams.php`, `school/exam-schedule.php`, `school/marks-entry.php`, `school/results.php`, `school/report-card.php`, `school/exam-analytics.php`
- **Purpose:** Full examination management complying with Nepal's National Examinations Board (NEB) and CDC Letter Grading Directives 2078/2082.
- **Features:**
  - Exam Definition (`exams.php`): First Term, Mid Term, Pre-Board, Final Board Examination.
  - Exam Routine (`exam-schedule.php`): Date sheets, exam start/end times, room allocations.
  - Marks Entry Desk (`marks-entry.php`): Theory and practical mark entry with real-time validation against maximum marks and the mandatory 35% theory pass threshold.
  - Broadsheet & Results (`results.php`): Terminal broadsheet computation with Letter Grades (A+, A, B+, B, C+, C, D, NG - Not Graded) and GPA (0.0 to 4.0).
  - Progress Report Card (`report-card.php`): Official printable terminal grade sheet ready for parent signing.
- **Database Tables Used:** `exams`, `exam_marks`, `subjects`, `classes`, `sections`, `students`.
- **Implementation Status:** **WORKING**.

---

#### Module 5.10: Financial & Fee Management Oversight
- **Portal:** School Manager
- **Pages:** `school/fees.php`, `school/fee-collection.php`, `school/fee-structure.php`, `school/fee-receipt.php`, `school/expenses.php`, `school/salary.php`, `school/accounting.php`, `school/financial-reports.php`
- **Purpose:** Institutional financial oversight mirroring the Accountant portal's capabilities.
- **Features:**
  - Fee Structure Setup (`fee-structure.php`): Defines fee heads (Admission Fee, Monthly Tuition, Examination Fee, Laboratory Fee, Transport, Computer Fee).
  - Fee Register & Invoicing (`fees.php`): Generates monthly billing invoices across classes.
  - Fee POS Counter (`fee-collection.php`): Collects cash, bank, or mobile payments and issues tax receipts (`fee-receipt.php`).
  - School Expenses (`expenses.php`): Logs operational expenditures (utilities, maintenance, supplies).
  - Staff Payroll (`salary.php`): Records monthly salary disbursement.
  - Balance Sheet & Accounting (`accounting.php`): High-level financial statements.
- **Database Tables Used:** `fee_structures`, `fee_invoices`, `accounting_vouchers`, `school_expenses`, `staff_salaries`, `bank_accounts`.
- **Implementation Status:** **WORKING**.

---

#### Module 5.11: Institutional Communications & Notifications
- **Portal:** School Manager
- **Pages:** `school/notices.php`, `school/circulars.php`, `school/notifications.php`, `school/documents.php`
- **Purpose:** Internal bulletins, formal circulars, digital regulatory vault, and SMS gateway dispatcher.
- **Features:**
  - Notice Board (`notices.php`): Publishes school-wide or target-group notices (All, Teachers, Students, Parents).
  - Official Circulars (`circulars.php`): Formal directives and academic guidelines.
  - Sparrow SMS Gateway (`notifications.php`): Direct SMS dispatch to parents and staff, logging character count, delivery status, and recipient phone numbers into `school_sms_logs`.
  - Document Repository (`documents.php`): Institutional document vault (registration certificates, affiliation letters).
- **Database Tables Used:** `school_notices`, `school_sms_logs`, `school_documents`.
- **Implementation Status:** **WORKING**.

---

#### Module 5.12: Certification Desk & ID Badges
- **Portal:** School Manager
- **Pages:** `school/certificates.php`, `school/id-cards.php`
- **Purpose:** Issues official institutional certificates (Character, Transfer, Bonafide) and generates printable student/staff identity cards.
- **Features:** Certificate issuance desk with certificate serial numbers, student lookups, printable templates, and ID card batch printing layouts.
- **Database Tables Used:** `school_certificates`, `students`, `schools`.
- **Implementation Status:**
  - `certificates.php`: **WORKING**
  - `id-cards.php`: **UI ONLY / CLIENT-SIDE PRINT** (Renders printable card grids from student records; lacks server-side PDF compilation).

---

#### Module 5.13: AI & Pedagogical Tools
- **Portal:** School Manager
- **Pages:** `school/ai-insights.php`, `school/ai-question-paper.php`, `school/ai-worksheet.php`, `school/ai-study-assistant.php`, `school/automation.php`
- **Purpose:** AI-assisted pedagogy utilities and automated rule execution.
- **Implementation Audit:**
  - `ai-insights.php`: **WORKING** (Queries real database records to compute attendance drop-off and grade outliers).
  - `ai-question-paper.php`: **PARTIAL** (Form and curriculum selector exist; generates heuristic question paper layouts).
  - `ai-worksheet.php`: **PARTIAL** (Curriculum exercise generator based on CDC subjects).
  - `ai-study-assistant.php`: **UI ONLY** (Static front-end chat interface with simulated responses; external LLM API keys not yet connected).
  - `automation.php`: **WORKING** (Rules table `school_automation_rules` exists for automated SMS triggers on absenteeism).

---

#### Module 5.14: Institutional Settings & Profile
- **Portal:** School Manager
- **Pages:** `school/school-settings.php`, `school/school-profile.php`, `school/academic-session.php`, `school/profile.php`, `school/change-password.php`
- **Purpose:** Institutional parameter configuration.
- **Features:** Sets school logo, official seal, letterhead header, Bikram Sambat academic calendar options, invoice numbering prefixes, password updates.
- **Database Tables Used:** `school_settings`, `schools`, `staff_members`.
- **Implementation Status:** **WORKING**.
