# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 08: Teacher Portal Deep Audit

---

### 1. Portal Overview

The **Teacher Portal** (`/teacher/`) is the daily instructional workbench for academic faculty (`staff_members.role = 'Teacher'`).

The portal is designed with scoped pedagogical permissions:
- Teachers can only view and manage students enrolled in the classes and sections specifically assigned to them in `teacher_allocations`.
- Teachers mark daily roll call for their designated classes.
- Teachers assign homework, create term projects, download student submissions, and submit grades.
- Teachers input terminal examination marks, adhering strictly to Nepal CDC 35% theory threshold directives.
- Teachers possess hierarchical authority to reset passwords for students in their assigned classrooms.

Total Pages Audited: **30 Active PHP Controllers & Modules**.

---

### 2. Module Specifications (Detailed Functional Format)

#### Module 8.1: Teacher Instructional Dashboard
- **Portal:** Teacher
- **Page:** `teacher/index.php`
- **Purpose:** Daily instructional command center displaying today's teaching routine, allocated classrooms, pending homework reviews, and unsubmitted roll-calls.
- **Features:**
  - Daily Period Schedule: Displays today's periods with Class, Section, Subject, and Room Number.
  - Quick Roll-Call Prompt: Directly alerts if today's attendance has not yet been marked for assigned classes.
  - KPI Cards: Assigned Classes, Assigned Subjects, Total Students Under Tutelage, Pending Project Submissions to Grade.
- **Database Tables Used:**
  - *Read:* `teacher_allocations`, `classes`, `sections`, `subjects`, `timetables`, `students`, `student_attendance`, `assignment_submissions`.
  - *Write:* None.
- **Permissions:** Scoped to `$_SESSION['teacher_id']` (or `$_SESSION['staff_id']`) and `$_SESSION['school_id']`.
- **Implementation Status:** **WORKING**.

---

#### Module 8.2: Assigned Classes, Subjects & Student Directory
- **Portal:** Teacher
- **Pages:** `teacher/my-classes.php`, `teacher/my-subjects.php`, `teacher/my-students.php`
- **Purpose:** Student management desk for students under the teacher's care.
- **Features:**
  - My Classes & Subjects: Lists classes where the user is designated as Class Teacher or Subject Teacher.
  - Student Directory (`my-students.php`): Search and view students belonging strictly to the teacher's allocated classes.
  - **Hierarchical Student Password Reset:** Teachers can reset passwords for students in their assigned classrooms. Supports auto-generated secure passwords or manual inputs, setting `must_change_password = 1` on the student record.
- **Workflow:** Teacher opens `my-students.php` -> backend filters students `WHERE class_id IN (allocated_classes)` -> teacher clicks "Reset Password" for a student -> inputs new temporary password -> backend updates `students.password_hash` and `students.must_change_password = 1` -> teacher hands over credentials to student.
- **Database Tables Used:**
  - *Read:* `teacher_allocations`, `students`, `classes`, `sections`.
  - *Write:* `students` (UPDATE password_hash, must_change_password).
- **Permissions:** Strictly limited to students in classes assigned to this teacher in `teacher_allocations`.
- **Implementation Status:** **WORKING**.

---

#### Module 8.3: Daily Classroom Roll Call Attendance
- **Portal:** Teacher
- **Pages:** `teacher/class-attendance.php`, `teacher/attendance-history.php`
- **Purpose:** Fast daily attendance marking register for classroom teachers.
- **Features:**
  - Class & Section Selector: Restricts dropdown to the teacher's assigned classes.
  - Batch Roll Call Grid: Lists all enrolled students with Radio/Pill buttons for `Present`, `Absent`, `Late`, `Excused`, `Half-Day`. Includes "Mark All Present" quick toggle.
  - Remarks Field: Allows adding medical or disciplinary notes.
  - Attendance History (`attendance-history.php`): Displays monthly calendar view and student-wise attendance percentages.
- **Workflow:** Teacher selects Class 10A -> system loads active students -> teacher marks absences -> submits form -> backend executes batch insert/update into `student_attendance` table.
- **Database Tables Used:**
  - *Read:* `students`, `classes`, `sections`, `teacher_allocations`, `student_attendance`.
  - *Write:* `student_attendance` (INSERT on duplicate key UPDATE).
- **Implementation Status:** **WORKING**.

---

#### Module 8.4: Daily Homework Management
- **Portal:** Teacher
- **Pages:** `teacher/homework.php`, `teacher/create-homework.php`
- **Purpose:** Assigns, tracks, and verifies daily student homework tasks.
- **Features:**
  - Assign Homework (`create-homework.php`): Select Class, Section, Subject, Due Date, Homework Title, Detailed Description, Textbook Reference Pages, Attachment Upload.
  - Homework Desk (`homework.php`): Lists active homework assignments, tracks submission counts, and logs per-student completion status (`student_homework_status`).
- **Database Tables Used:** `homework`, `student_homework_status`, `classes`, `sections`, `subjects`, `teacher_allocations`.
- **Implementation Status:** **WORKING**.

---

#### Module 8.5: Term Projects & Coursework Submissions
- **Portal:** Teacher
- **Pages:** `teacher/assignments.php`, `teacher/create-assignment.php`, `teacher/download-submission.php`
- **Purpose:** Practical term assignments and digital student submission evaluation.
- **Features:**
  - Create Assignment (`create-assignment.php`): Sets Title, Subject, Class, Deadline, Maximum Marks (e.g. 20), Guidelines, Supporting PDF attachments.
  - Submission Desk (`assignments.php`): Lists submitted student files with submission timestamps, late submission badges, and student notes.
  - Secure File Download (`download-submission.php`): Authenticated streaming of student coursework files from `uploads/assignments/` with authorization checks.
  - Grading & Feedback: Allows teacher to enter Marks Obtained, Evaluation Comments, and Approval Status (`Graded`, `Resubmit`, `Pending`).
- **Database Tables Used:**
  - *Read:* `assignments`, `assignment_submissions`, `students`, `subjects`, `classes`.
  - *Write:* `assignments` (INSERT, UPDATE), `assignment_submissions` (UPDATE marks, feedback, status).
- **Implementation Status:** **WORKING**.

---

#### Module 8.6: Terminal Examination Marks Entry (CDC 35% Standards)
- **Portal:** Teacher
- **Pages:** `teacher/exams.php`, `teacher/exam-schedule.php`, `teacher/marks-entry.php`, `teacher/results.php`, `teacher/report-cards.php`
- **Purpose:** Terminal examination management, routine inspection, and marks evaluation conforming to Nepal Curriculum Development Centre guidelines.
- **Features:**
  - Marks Entry Desk (`marks-entry.php`):
    - Select Exam (e.g. 1st Terminal Examination 2083), Class, and Subject.
    - Tabular Entry: Pre-populates student roll numbers and names.
    - Theory & Practical Split: Distinct input fields for Theory Marks (e.g. max 75) and Practical Marks (e.g. max 25).
    - **CDC Mandatory 35% Rule Enforcement:** If a student scores below 35% on theory (e.g. <27 out of 75), the system flags the theory grade as `NG` (Not Graded) regardless of the practical score, preventing premature promotion.
    - Attendance / Absentee Flag: Checkbox to mark student as `Absent` (`AB`).
  - Class Results & Broadsheet (`results.php`): Computes letter grades (A+, A, B+, B, C+, C, D, NG) and GPA (0.0 to 4.0).
  - Grade Sheets (`report-cards.php`): Printable terminal progress reports with teacher remarks.
- **Database Tables Used:** `exams`, `exam_marks`, `subjects`, `classes`, `sections`, `students`.
- **Implementation Status:** **WORKING**.

---

#### Module 8.7: Pedagogical Content Vault
- **Portal:** Teacher
- **Pages:** `teacher/study-materials.php`, `teacher/lesson-plans.php`, `teacher/worksheets.php`, `teacher/question-papers.php`
- **Purpose:** Repository for instructional assets and teacher lesson planning.
- **Features:**
  - Study Materials (`study-materials.php`): Uploads PDF notes, syllabi, and reading links accessible to students.
  - Lesson Plans (`lesson-plans.php`): Weekly curriculum pacing plans detailing learning objectives and instructional aids.
  - Worksheets & Question Papers: Repository for test papers and practice sheets.
- **Database Tables Used:** `study_materials`, `lesson_plans`, `worksheets`, `question_papers`, `classes`, `subjects`.
- **Implementation Status:** **WORKING** (`study_materials` and `lesson_plans` are fully implemented; `worksheets` has a working table schema with a basic UI form).

---

#### Module 8.8: Classroom Communications & Leave Applications
- **Portal:** Teacher
- **Pages:** `teacher/notices.php`, `teacher/notifications.php`, `teacher/parent-communication.php`, `teacher/leave-application.php`, `teacher/certificates.php`, `teacher/my-profile.php`, `teacher/change-password.php`
- **Purpose:** Direct parent messaging, notice board inspection, personal leave applications, and credential security.
- **Features:**
  - Parent Communication: Dispatches SMS or portal messages to parents regarding student behavior or academic progress.
  - Leave Application (`leave-application.php`): Submits leave requests (Sick Leave, Casual Leave) to the Principal for approval.
  - Password Management: First-login password change and voluntary password update.
- **Database Tables Used:** `school_notices`, `parent_messages`, `staff_leave_applications`, `staff_members`.
- **Implementation Status:** **WORKING**.
