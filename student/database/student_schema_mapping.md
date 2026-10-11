# Student Schema Mapping

## Scope
This document traces the data domain requirements from the `student/` frontend UI directly to the normalized SQL schema. Because students are data consumers, nearly all UI elements map in a *read-only* fashion to the `school`, `principal`, and `accountant` schemas.

## Entity Classification Strategy
- **Read-Only from Shared Schemas**: `timetable_routines`, `student_attendance`, `exams`, `exam_marks`, `fee_invoices`, `fee_receipts`, `assignments`, `study_materials`.
- **Student Owned Entities**: `student_leaves`, `certificate_requests`, `profile_update_requests`.

## Page-to-Table Traceability

### 1. `timetable.html`
- **UI Elements**: Routine grid (Day, P1, P2, Subject).
- **Mapped To**: Read-only query on `principal_schema.timetable_routines`, filtered by `section_id = student.current_section_id`.

### 2. `attendance.html`
- **UI Elements**: Leave Application form (Start Date, End Date, Reason).
- **Mapped To**: Writes to `student_schema.student_leaves`. (Historical attendance calendar is a read-only query on `school_schema.student_attendance`).

### 3. `assignments.html` & `homework.html`
- **UI Elements**: File upload textarea, Turn-In actions, Checkboxes.
- **Mapped To**: Reads `principal_schema.assignments`. Writes/Updates `principal_schema.assignment_submissions` (changing status to 'Turned In').

### 4. `exams.html` & `results.html`
- **UI Elements**: Time, Marks Scheme, Report Card, Subject Grades, GPA.
- **Mapped To**: Read-only query on `school_schema.exams`, `school_schema.exam_marks`. **Constraint**: Only visible if `principal_schema.result_publications.status = 'Published'`.

### 5. `fees.html` & `fee-receipts.html`
- **UI Elements**: Billing Frequency, Amount (NPR), Payment Date, Receipt No, Payment Gateway.
- **Mapped To**: Read-only query on `school_schema.fee_invoices` and `school_schema.fee_receipts`.

### 6. `certificates.html`
- **UI Elements**: Certificate Request form (Select Type, Reason).
- **Mapped To**: Writes to `student_schema.certificate_requests`. (Issued certificates read from `principal_schema.certificates`).

### 7. Profile Updates (Dashboard Context)
- **UI Elements**: Settings/Profile changes.
- **Mapped To**: Writes to `student_schema.profile_update_requests`. The actual `students` table in the `school_schema` remains unmodified until a staff member approves the JSON payload.
