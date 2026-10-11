# School Manager Schema Validation Report

## Environment Assumptions
- **Target Database**: MySQL 8.0+
- **Storage Engine**: InnoDB
- **Character Set**: `utf8mb4` with `utf8mb4_unicode_ci` for full multilingual (Nepali) support.

## Schema Metrics
- **Tables Created**: 12 (Manager Owned)
- **Foreign Keys**: 25 (Including references to Shared Core)
- **Unique Constraints**: 4 (`class_subjects.class_id_subject_id`, `students.school_id_admission_number`, `student_attendance.student_id_date`, `fee_invoices.school_id_invoice_number`)

## Validation Checks Performed
1. **Tenant Integrity (Cross-School Leakage)**: `school_id` is propagated forcefully. The `UNIQUE(school_id, admission_number)` ensures a student's admission number is unique per school, not globally.
2. **Foreign Key Compatibility**: All FKs referring to the Admin schema (`schools.id`, `users.id`) utilize `BIGINT UNSIGNED` exactly as defined in `admin_schema.sql`.
3. **Data Type Selection**: `DECIMAL(10,2)` is used for all `_npr` currency columns to prevent float precision errors in billing/accounting. `dob_bs` uses `VARCHAR(20)` because Bikram Sambat dates are not natively supported by MySQL's `DATE` type.
4. **Soft Deletes**: `deleted_at` added to `students` and `staff` to preserve critical historic attendance/finance records.

## Shared Entity Verification
The `users` and `schools` tables are NOT duplicated here. The script explicitly assumes they have been created by `admin_schema.sql` and references them safely.
