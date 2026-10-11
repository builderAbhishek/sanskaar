# Principal Schema Mapping

## Scope
This document traces the data domain requirements from the `principal/` frontend UI directly to the normalized SQL schema, ensuring no duplicate tables overlap with `admin_schema` or `school_schema`.

## Entity Classification Strategy
- **Shared Entities (Do Not Recreate)**: `schools`, `users` (from Admin), `students`, `staff`, `exams`, `exam_marks`, `classes`, `sections`, `subjects`, `student_attendance` (from School Manager).
- **Principal Owned Entities**: `grading_scales`, `timetable_periods`, `timetable_routines`, `staff_attendance`, `assignments`, `assignment_submissions`, `certificates`, `result_publications`.

## Page-to-Table Traceability

### 1. `exams.html`
- **UI Elements**: Percentage Interval, Letter Grade, Grade Point (GP), Performance Description, Passing Standard.
- **Mapped To**: `grading_scales` (Principal-owned table to configure customized GPA rubrics).

### 2. `timetable.html`
- **UI Elements**: Routine Class Selector, Days of Week, Time Slots (e.g. P1 09:00-09:45), Break allocations.
- **Mapped To**: `timetable_periods` (start/end times), `timetable_routines` (mapping of section, period, subject, teacher).

### 3. `staff-attendance.html`
- **UI Elements**: Staff Name, Department, Shift, In Time, Out Time, Biometric Status.
- **Mapped To**: `staff_attendance` (in_time, out_time, biometric_status, status). *Note: `staff` info is fetched via Foreign Key to `school_schema.staff`.*

### 4. `assignments.html`
- **UI Elements**: Project Title, Subject, Target Cohort, Weightage, Deadline, Turned In count.
- **Mapped To**: `assignments` (title, weightage, deadline_date), `assignment_submissions` (tracks individual student turn-ins).

### 5. `certificates.html`
- **UI Elements**: Certificate Issuance forms.
- **Mapped To**: `certificates` (certificate_type, issue_date, reference_number).

### 6. `results.html` / `report-card.html`
- **UI Elements**: Approval workflows, Result publication actions.
- **Mapped To**: `result_publications` (tracks when the Principal approves and publishes an exam's results).

### 7. Financial Exclusions
- **Rule Enforced**: No tables for `fee_invoices`, `expenses`, or `salaries` were created here. The Principal UI might show a high-level "Fee Status" on the student list, but that data must be queried from the `school_schema` fee tables.

## Derived / Inferred Data
- **Overall GPA**: Calculated dynamically based on `exam_marks` and the `grading_scales` mapping. Not stored statically unless snapshotted in a materialized view.
