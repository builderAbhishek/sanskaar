# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 06: Principal Portal Deep Audit

---

### 1. Portal Overview

The **Principal Portal** (`/principal/`) serves as the academic leadership cockpit. It is operated by the institutional Principal (`staff_members.role = 'Principal'`).

While the School Manager manages overall operations, billing, and system configuration, the Principal focuses on:
- Academic faculty supervision and classroom allocations.
- Pedagogical standards, syllabus completion, and homework monitoring.
- Examination scheduling, marks verification, and official report card signing.
- Student leave approvals, certificate requisitions, and annual grade promotions.
- Parent-teacher communication and academic EMIS reporting.

Total Pages Audited: **31 Active PHP Controllers & Modules**.

---

### 2. Module Specifications (Detailed Functional Format)

#### Module 6.1: Academic Leadership Dashboard
- **Portal:** Principal
- **Page:** `principal/index.php`
- **Purpose:** High-level academic overview providing immediate visibility into faculty attendance, student roll-call completion rates, upcoming examinations, and at-risk students.
- **Features:**
  - Academic KPIs: Total Active Students, Teaching Faculty Present Today, Average Daily Attendance Rate, Pending Certificate Requests, Pending Leave Applications.
  - Academic Alert Banners: Unmarked classroom attendance notifications, pending marks entry alerts.
  - Visual Widgets: Class-wise attendance percentage chart, subject pass-rate distribution.
- **Workflow:** Principal logs in -> session verifies `$_SESSION['principal_id']` and `$_SESSION['school_id']` -> queries `students`, `staff_members`, `student_attendance`, `exams`, `school_certificates` -> renders view.
- **Database Tables Used:**
  - *Read:* `schools`, `students`, `staff_members`, `student_attendance`, `staff_attendance`, `exams`, `school_certificates`, `student_leave_applications`.
  - *Write:* None.
- **Permissions:** Full Access for Principal. Scoped strictly to `school_id`.
- **Implementation Status:** **WORKING**.

---

#### Module 6.2: Faculty Management & Teacher Allocations
- **Portal:** Principal
- **Page:** `principal/teachers.php`
- **Purpose:** Teacher supervisory desk enabling the Principal to view teacher credentials, inspect qualifications, and map teachers to specific classes, sections, and subjects.
- **Features:**
  - Teacher Roster Table: Photo, Staff Code, Full Name, Email, Phone, Qualification, Department, Assigned Subjects, Status.
  - Allocation Modal: Allows Principal to allocate a teacher as:
    1. Class Teacher (Primary teacher responsible for roll-call attendance and report card remarks).
    2. Subject Teacher (Teaches a specific subject to a specific section).
- **Workflow:** Principal opens `teachers.php` -> selects teacher -> clicks "Allocate Subject/Class" -> selects Class, Section, and Subject -> submits form -> backend inserts/updates record in `teacher_allocations` table.
- **Database Tables Used:**
  - *Read:* `staff_members`, `teacher_allocations`, `classes`, `sections`, `subjects`.
  - *Write:* `teacher_allocations` (INSERT, UPDATE, DELETE).
- **Permissions:** Principal can view all staff and modify teacher allocations within the institution.
- **Implementation Status:** **WORKING**.

---

#### Module 6.3: Student Directory & Admissions Oversight
- **Portal:** Principal
- **Pages:** `principal/students.php`, `principal/admissions.php`
- **Purpose:** Academic student directory and admissions desk for enrolling students and monitoring student academic profiles.
- **Features:**
  - Student Directory (`students.php`): Search by name, roll number, or code; filter by Class and Section; view student academic records, GPA, attendance history.
  - Admissions Desk (`admissions.php`): Academic admission approval and student placement.
- **Database Tables Used:** `students`, `classes`, `sections`.
- **Implementation Status:** **WORKING**.

---

#### Module 6.4: Annual Grade Promotions Desk
- **Portal:** Principal
- **Page:** `principal/promotions.php`
- **Purpose:** End-of-year academic workflow for promoting students to the next grade or retaining students who did not meet promotion criteria.
- **Features:**
  - Promotion Selector: Select Source Academic Session, Source Class & Section, and Target Class & Section.
  - Promotion Candidate Table: Displays Student Name, Roll No, Terminal Exam GPA, Theory Pass/Fail status.
  - Batch Action: Promotes selected students to the target class, updates `students.class_id`, `students.section_id`, and `students.admission_year`, or marks student as `Graduated`.
- **Workflow:** Principal selects Class 9A -> reviews Final Term results -> selects eligible students -> clicks "Promote to Class 10A" -> backend updates student placement records.
- **Database Tables Used:**
  - *Read:* `students`, `classes`, `sections`, `exam_marks`, `exams`.
  - *Write:* `students` (UPDATE `class_id`, `section_id`, `status`).
- **Permissions:** Principal role only.
- **Implementation Status:** **WORKING**.

---

#### Module 6.5: Academic Setup & Curriculum Supervision
- **Portal:** Principal
- **Pages:** `principal/academic-session.php`, `principal/classes.php`, `principal/sections.php`, `principal/subjects.php`, `principal/timetable.php`
- **Purpose:** Oversight and fine-tuning of the institutional curriculum and master timetable routine.
- **Features:**
  - Review academic terms and active Bikram Sambat academic sessions.
  - Inspect class definitions, sections, and room capacities.
  - Review subject splits (Theory vs. Practical credit hours and pass marks).
  - Inspect weekly institutional timetable to ensure teacher workload balance.
- **Database Tables Used:** `classes`, `sections`, `subjects`, `timetables`, `schools`.
- **Implementation Status:** **WORKING**.

---

#### Module 6.6: Attendance Oversight (Student & Staff)
- **Portal:** Principal
- **Pages:** `principal/attendance.php`, `principal/staff-attendance.php`
- **Purpose:** Daily and monthly institutional attendance audit.
- **Features:**
  - Student Attendance Overview (`attendance.php`): View roll-call status across all classes for any date. Highlights classes where the class teacher has not yet submitted attendance.
  - Staff Attendance Register (`staff-attendance.php`): Inspects faculty and non-teaching staff check-in times, late arrivals, and absence records.
- **Database Tables Used:** `student_attendance`, `staff_attendance`, `students`, `staff_members`, `classes`.
- **Implementation Status:** **WORKING**.

---

#### Module 6.7: Homework & Term Assignment Oversight
- **Portal:** Principal
- **Pages:** `principal/homework.php`, `principal/assignments.php`, `principal/study-materials.php`
- **Purpose:** Supervises the volume, quality, and regularity of homework and practical coursework assigned by teachers.
- **Features:**
  - Homework Monitor: Filter by date, class, and teacher to verify daily assignments.
  - Term Projects Monitor: Inspects practical projects assigned across subjects, submission deadlines, and grading completion rates.
  - Study Material Repository: Audits uploaded course materials, syllabus notes, and reference books.
- **Database Tables Used:** `homework`, `assignments`, `assignment_submissions`, `study_materials`, `classes`, `subjects`, `staff_members`.
- **Implementation Status:** **WORKING**.

---

#### Module 6.8: Examination Oversight & Report Card Signing
- **Portal:** Principal
- **Pages:** `principal/exams.php`, `principal/exam-schedule.php`, `principal/marks-entry.php`, `principal/results.php`, `principal/report-card.php`
- **Purpose:** Master examination management, grading integrity enforcement, broadsheet approval, and official terminal report card issuance.
- **Features:**
  - Exam Configuration & Date Sheet: Oversees term examination schedules.
  - Marks Entry Audit: Principal can inspect or administratively override submitted marks.
  - Results Broadsheet (`results.php`): Full tabular ledger showing subject-wise theory and practical marks, total marks, percentage, Letter Grade, GPA, and institutional rank.
  - Printable NEB Report Cards (`report-card.php`): Generates official progress report cards with Principal's digital signature placeholder.
- **Database Tables Used:** `exams`, `exam_marks`, `subjects`, `classes`, `sections`, `students`.
- **Implementation Status:** **WORKING**.

---

#### Module 6.9: Certificate Studio & Requisition Approvals
- **Portal:** Principal
- **Page:** `principal/certificates.php`
- **Purpose:** Processes student certificate requests, generates official certificates (Character Certificate, Transfer Certificate, Bonafide Letter), and tracks certificate serial numbers.
- **Features:**
  - Pending Request Desk: Reviews certificate applications submitted by students.
  - Certificate Generator: Generates certificates with unique serial numbers (`cert_no`), student metadata, conduct remarks, and issuance date.
  - Printable Certificate Template: Formatted for institutional letterhead with official seal.
- **Database Tables Used:** `school_certificates`, `students`, `schools`.
- **Implementation Status:** **WORKING**.

---

#### Module 6.10: Parent Communication & Official Bulletins
- **Portal:** Principal
- **Pages:** `principal/parent-communication.php`, `principal/notices.php`, `principal/circulars.php`
- **Purpose:** High-level institutional communication with parents and faculty.
- **Features:**
  - Parent Messaging & SMS: Dispatches direct Sparrow SMS notifications to parent mobile numbers, logged with `sent_by_role = 'Principal'`.
  - Notice Board: Publishes school-wide notices and academic circulars.
- **Database Tables Used:** `school_sms_logs`, `parent_messages`, `school_notices`.
- **Implementation Status:** **WORKING**.

---

#### Module 6.11: Academic Reports & Pedagogy Insights
- **Portal:** Principal
- **Pages:** `principal/academic-reports.php`, `principal/ai-insights.php`, `principal/school-profile.php`, `principal/profile.php`, `principal/change-password.php`
- **Purpose:** EMIS export reports, statistical academic summaries, pedagogical analytics, and credential security.
- **Implementation Status:** **WORKING**.
