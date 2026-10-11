# Teacher Schema Mapping

## Scope
This document maps the Teacher UI to the database schema. Teachers primarily interact with existing academic data (students, attendance, marks, timetables). Therefore, this mapping explicitly heavily references `school_schema` and `principal_schema`.

## Shared Entity Re-Use
- **From Admin Schema**: `users`, `schools`.
- **From School Schema**: `staff`, `students`, `parents`, `classes`, `sections`, `subjects`, `class_subjects`, `student_attendance`, `exams`, `exam_marks`, `notices`.
- **From Principal Schema**: `grading_scales`, `timetable_periods`, `timetable_routines`, `assignments`, `assignment_submissions`, `certificates`, `result_publications`.

## Page-to-Table Traceability

### 1. `my-students.html`, `my-subjects.html`, `my-profile.html`
- **UI Elements**: Student lists, Subject mappings, Profile details, Timetable grid.
- **Mapped To**: Reuses `school_schema.students`, `school_schema.subjects`, `school_schema.staff`, and `principal_schema.timetable_routines`. No duplicate profile tables were created.

### 2. `class-attendance.html`, `attendance-history.html`
- **UI Elements**: Marking students Present/Absent/Late.
- **Mapped To**: Reuses `school_schema.student_attendance`. The backend must enforce that a teacher can only write attendance for sections mapped to them via `timetable_routines` or `sections.class_teacher_id`.

### 3. `assignments.html`, `create-assignment.html`
- **UI Elements**: Project Title, Weightage, Deadline, Submissions.
- **Mapped To**: Reuses `principal_schema.assignments` (created_by teacher) and `principal_schema.assignment_submissions`.

### 4. `marks-entry.html`, `exams.html`, `exam-schedule.html`, `report-cards.html`, `results.html`
- **UI Elements**: Theory/Practical marks, Grade Points.
- **Mapped To**: Reuses `school_schema.exam_marks` and `principal_schema.grading_scales`.

### 5. `leave-application.html`
- **UI Elements**: Leave request form, dates, reasons, approval status.
- **Mapped To**: New Teacher-owned table `teacher_schema.staff_leaves`.

### 6. `question-papers.html`, `worksheets.html`
- **UI Elements**: Uploading and managing study materials.
- **Mapped To**: New Teacher-owned table `teacher_schema.study_materials`.

### 7. `notifications.html`, `parent-communication.html`
- **UI Elements**: SMS Text Content, Recipient Mobile, Gateway Status.
- **Mapped To**: New Teacher-owned table `teacher_schema.communication_logs`.
