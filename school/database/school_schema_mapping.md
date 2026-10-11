# School Manager Schema Mapping

## Scope
This document traces the data domain requirements from the `school/` frontend UI directly to the normalized SQL schema. It explicitly maps HTML structures and `mock-data.js` elements to the `school_schema.sql`.

## Entity Classification Strategy
- **shared_core**: Foundational tables (`users`, `schools`) inherited from the Admin schema.
- **school_scoped**: Data strictly belonging to a specific school (`students`, `staff`, `exams`, `fee_invoices`).
- **reference_data**: Setup configurations (`academic_sessions`, `subjects`).

## Page-to-Table Traceability

### 1. `academic-session.html`
- **UI Elements**: Academic Session (B.S.), Gregorian Period, Status.
- **Mapped To**: `academic_sessions` (name_bs, name_ad, start_date, end_date, is_active).

### 2. `sections.html` & `classes.html`
- **UI Elements**: Class & Section, Room No, Class Teacher, Capacity.
- **Mapped To**: `classes` (name), `sections` (name, room_number, capacity, class_teacher_id).

### 3. `subjects.html`
- **UI Elements**: Code, Subject Name (Eng & Nep), Credit Hours, Theory/Practical.
- **Mapped To**: `subjects` (code, name_en, name_np, credit_hours, type).

### 4. `staff.html` & `teachers.html`
- **UI Elements**: Staff Member, Department & Role, Employment Type, Biometric Status.
- **Mapped To**: `staff` (first_name, last_name, role, department, biometric_id, status).

### 5. `students.html` & `parents.html`
- **UI Elements**: Roll #, Student Name, NEB Symbol No, Guardian & Phone, Address.
- **Mapped To**: `students` (admission_number, neb_symbol_no, first_name, roll_number, gender, current_section_id), `parents` (guardian_name, phone, address).

### 6. `attendance.html` & `attendance-analytics.html`
- **UI Elements**: Student, Attendance Status, Date, Guardian Contact.
- **Mapped To**: `student_attendance` (attendance_date, status, remarks).

### 7. `exams.html`, `exam-schedule.html`, `marks-entry.html`, `results.html`
- **UI Elements**: Exam Name, Subject Code, Theory (75), Practical (25), Grade, Grade Point.
- **Mapped To**: `exams` (name, session_id), `exam_marks` (theory_mark, practical_mark, is_absent).

### 8. `fees.html`, `fee-receipt.html`, `fee-collection.html`
- **UI Elements**: Billed Amount, Paid, Payment Mode, Term/Period, Invoice Slip.
- **Mapped To**: `fee_invoices` (invoice_number, period_name, total_amount_npr, status), `fee_receipts` (paid_amount_npr, payment_mode).

### 9. `expenses.html` & `accounting.html`
- **UI Elements**: Voucher No, Category, Vendor, Amount (NPR), Payment Mode.
- **Mapped To**: `expenses` (voucher_number, category, vendor, amount_npr, expense_date).

### 10. `notices.html` & `circulars.html`
- **UI Elements**: Title, Content, Target Audience, Publish Date.
- **Mapped To**: `notices` (title, content, target_audience).

## Shared Core Mapping Notes
- `users` table: Referenced by `students.user_id`, `staff.user_id`, and `parents.user_id` to provide portal access.
- `schools` table: Referenced by almost every table via `school_id` to enforce multitenancy isolation.
