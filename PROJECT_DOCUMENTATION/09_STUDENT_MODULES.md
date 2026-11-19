# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 09: Student & Parent Portal Deep Audit

---

### 1. Portal Overview

The **Student Portal** (`/student/`) is the student and guardian self-service window. It is authenticated against the `students` table (`role = 'Student'`).

The portal operates under strict, multi-layered data scoping:
- The authenticated student can **only access their own personal records** (`WHERE student_id = $_SESSION['student_id'] AND school_id = $_SESSION['school_id']`).
- Content such as timetables, homework, assignments, and study materials is automatically filtered to the student's enrolled grade (`class_id`) and section (`section_id`).
- Students can submit digital coursework files, track homework completion, inspect transparent fee invoices, download official payment receipts, view terminal progress reports, and apply for institutional certificates.

Total Pages Audited: **18 Active PHP Controllers & Modules**.

---

### 2. Module Specifications (Detailed Functional Format)

#### Module 9.1: Student Personal Dashboard
- **Portal:** Student
- **Page:** `student/index.php`
- **Purpose:** Central student overview showing today's class schedule, attendance statistics, outstanding homework, upcoming examinations, and fee account status.
- **Features:**
  - Student Welcome Header: Displays Student Photo, Full Name, Student Code (e.g. `KVSS-2083-001`), Roll Number, Class & Section.
  - KPI Stat Cards: Monthly Attendance Rate (%), Pending Homework Count, Pending Coursework Projects, Outstanding Fee Balance (रू).
  - Today's Routine Widget: Chronological schedule of today's periods with subject names and room numbers.
  - Urgent Notice Banner: Broadcasts active school announcements.
- **Database Tables Used:**
  - *Read:* `students`, `student_attendance`, `homework`, `assignments`, `fee_invoices`, `timetables`, `school_notices`.
  - *Write:* None.
- **Permissions:** Scoped to `$_SESSION['student_id']` and `$_SESSION['school_id']`.
- **Implementation Status:** **WORKING**.

---

#### Module 9.2: Student Profile & Guardian Details
- **Portal:** Student
- **Page:** `student/profile.php`
- **Purpose:** Comprehensive student profile displaying personal demographics, academic enrollment details, guardian contacts, and medical information.
- **Features:**
  - Personal Information: English Name, Nepali Devanagari Name, Gender, DOB (Bikram Sambat & A.D.), Blood Group.
  - Academic Enrollment: Admission Number, Admission Year, Student Code, Current Class, Section, Roll No.
  - Family & Guardian Info: Father's Name, Mother's Name, Guardian Name, Primary Emergency Phone, Residential Address, Transport Route.
  - Academic Summary: Current GPA, overall attendance rate.
- **Database Tables Used:** `students`, `classes`, `sections`, `schools`.
- **Implementation Status:** **WORKING**.

---

#### Module 9.3: Monthly Attendance Register
- **Portal:** Student
- **Page:** `student/attendance.php`
- **Purpose:** Provides transparent personal attendance tracking to encourage regularity and identify attendance shortfalls.
- **Features:**
  - Attendance KPI: Total Working Days, Days Present, Days Absent, Days Late, Overall Attendance Percentage (with alert if <75%).
  - Monthly Calendar Grid: Visual calendar highlighting each day as Green (Present), Red (Absent), Yellow (Late), or Blue (Holiday/Weekend).
  - Detailed Log Table: Date (B.S. and A.D.), Status, Remarks by Class Teacher.
- **Database Tables Used:** `student_attendance`, `students`.
- **Implementation Status:** **WORKING**.

---

#### Module 9.4: Class Routine & Daily Timetable
- **Portal:** Student
- **Page:** `student/timetable.php`
- **Purpose:** Displays the official weekly timetable for the student's assigned class and section.
- **Features:**
  - Weekly Routine Matrix: 6-day institutional schedule (Sunday through Friday) listing period timings (e.g. 10:00 AM - 10:45 AM), Subject Title, Room Number, and Instructor Name.
- **Database Tables Used:** `timetables`, `classes`, `sections`, `subjects`, `staff_members`.
- **Implementation Status:** **WORKING**.

---

#### Module 9.5: Daily Homework Desk
- **Portal:** Student
- **Page:** `student/homework.php`
- **Purpose:** Informs students of daily homework assignments, textbook reading pages, and lets students toggle task completion.
- **Features:**
  - Homework Feed: Filter by Subject or Date Assigned.
  - Assignment Card: Subject Badge, Topic Title, Description, Reference Pages, Due Date.
  - Interactive Completion Toggle: Allows student to toggle task status as `Done`, updating `student_homework_status`.
- **Database Tables Used:** `homework`, `student_homework_status`, `subjects`, `staff_members`.
- **Implementation Status:** **WORKING**.

---

#### Module 9.6: Term Projects & Coursework Submission Desk
- **Portal:** Student
- **Pages:** `student/assignments.php`, `student/download-submission.php`
- **Purpose:** Coursework project hub where students view term assignments, upload digital submission files, inspect grades, and review teacher feedback.
- **Features:**
  - Assignment Details: Title, Subject, Assigned Faculty, Maximum Marks, Submission Deadline, Instructions, Reference attachments.
  - **Digital File Upload Desk:**
    - Supports uploading completed coursework files (PDF, DOCX, TXT, Images).
    - File is stored in `uploads/assignments/` with a cryptographically hashed, non-colliding filename: `sub_{student_id}_{hash}.pdf`.
    - Captures submission timestamp, student notes, and file metadata in `assignment_submissions`.
  - Secure Submission Download (`download-submission.php`): Allows the student to securely download and inspect their submitted file.
  - Grade & Feedback Inspection: Displays Teacher Marks Obtained (e.g. 18/20), Evaluation Comments, and Approval Status (`Graded`, `Pending`, `Resubmit`).
- **Database Tables Used:**
  - *Read:* `assignments`, `assignment_submissions`, `subjects`, `staff_members`.
  - *Write:* `assignment_submissions` (INSERT, UPDATE).
- **Security Audit Note:** File upload handling is fortified with MIME inspection, extension whitelisting, and execution blocks in `uploads/.htaccess`.
- **Implementation Status:** **WORKING**.

---

#### Module 9.7: Study Materials & Digital Syllabus Library
- **Portal:** Student
- **Page:** `student/study-materials.php`
- **Purpose:** Central digital repository for downloading class notes, lecture slides, past question banks, and syllabus outlines.
- **Features:** Filter by Subject; view document title, file type, file size, uploaded date; one-click download.
- **Database Tables Used:** `study_materials`, `subjects`, `classes`.
- **Implementation Status:** **WORKING**.

---

#### Module 9.8: Transparent Fee Ledger & Printable Receipts
- **Portal:** Student
- **Pages:** `student/fees.php`, `student/fee-receipts.php`
- **Purpose:** Complete personal financial transparency showing itemized fee invoices, payment history, and printable tax receipts.
- **Features:**
  - Outstanding Dues Summary: Displays Total Invoiced, Total Paid, Total Due balance in NPR.
  - Itemized Invoice Ledger (`fees.php`): Breakdown of monthly fee heads (Tuition, Exam, Computer Lab, Transport) with due dates and payment status (`Paid`, `Partial`, `Overdue`).
  - Printable Receipts Archive (`fee-receipts.php`): View and print official receipts for all settled transactions with school PAN, receipt serial numbers, and payment modes.
- **Database Tables Used:** `fee_invoices`, `students`, `schools`, `school_settings`.
- **Implementation Status:** **WORKING**.

---

#### Module 9.9: Examination Schedules & Terminal Report Cards
- **Portal:** Student
- **Pages:** `student/exams.php`, `student/results.php`
- **Purpose:** Access to examination date sheets and official terminal progress report cards.
- **Features:**
  - Exam Routine (`exams.php`): Lists upcoming term exams, subject order, exam dates, start/end times, and examination room plans.
  - Terminal Report Cards (`results.php`): Displays official CDC/NEB progress reports with Theory marks, Practical marks, Total marks, Letter Grades (A+ to NG), Grade Point Average (GPA 0.0 to 4.0), and institutional remarks.
- **Database Tables Used:** `exams`, `exam_marks`, `subjects`, `classes`, `students`.
- **Implementation Status:** **WORKING**.

---

#### Module 9.10: Institutional Notices & SMS Alerts
- **Portal:** Student
- **Pages:** `student/notices.php`, `student/notifications.php`
- **Purpose:** View school-wide announcements, emergency holiday notices, and dispatched SMS logs.
- **Database Tables Used:** `school_notices`, `school_sms_logs`.
- **Implementation Status:** **WORKING**.

---

#### Module 9.11: Student Certificate Requisitions
- **Portal:** Student
- **Page:** `student/certificates.php`
- **Purpose:** Requisition desk for students to apply for official school certificates.
- **Features:**
  - Request Form: Select Certificate Type (`Character Certificate`, `Transfer Certificate`, `Bonafide Certificate`), enter purpose, and submit request.
  - Status Tracker: Tracks requisition status (`Pending`, `Approved`, `Issued`, `Rejected`) and displays issued certificate numbers for collection from the school administration desk.
- **Database Tables Used:** `school_certificates` (and legacy request tracker `student_certificates`), `students`.
- **Implementation Status:** **WORKING** (Form aligned with `school_certificates` table).

---

#### Module 9.12: Student Credential Management
- **Portal:** Student
- **Pages:** `student/change-password.php`, `student/login.php`, `student/logout.php`
- **Purpose:** Enforces mandatory first-login password updates and allows voluntary password changes.
- **Features:**
  - First-Login Interceptor: Checks `must_change_password`. If `1`, user is restricted to `change-password.php`.
  - Password Change Form: Enforces minimum 8 characters, verifies current password, updates `students.password_hash`, clears `must_change_password = 0`.
- **Database Table Used:** `students`.
- **Implementation Status:** **WORKING**.
