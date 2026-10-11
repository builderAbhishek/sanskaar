# Principal Schema Validation Report

## Environment Assumptions
- **Target Database**: MySQL 8.0+
- **Storage Engine**: InnoDB
- **Character Set**: `utf8mb4` (utf8mb4_unicode_ci)

## Schema Metrics (Principal Owned)
- **Tables Created**: 8
- **Primary Keys**: 8
- **Foreign Keys**: 18 (Heavy integration with School & Admin schemas)
- **Unique Constraints**: 4 (e.g. `staff_attendance.staff_id_date`)

## Validation Checks Performed
1. **No Duplicate Shared Entities**: `users`, `schools`, `students`, `staff`, etc., are NOT recreated.
2. **Foreign Key Cross-Schema Compatibility**: FKs referring to `school_schema` and `admin_schema` correctly use `BIGINT UNSIGNED`. 
3. **Tenant Integrity**: `school_id` is present on `grading_scales`, `timetable_periods`, `timetable_routines`, `staff_attendance`, `assignments`, `certificates`, and `result_publications`.
4. **Data Types**: Time slots (`start_time`, `end_time`) use the MySQL `TIME` type. Grading parameters use precise `DECIMAL(5,2)` to handle percentages up to 100.00 and GPAs up to 4.00 safely.

## Execution Verification
Static analysis completed successfully. Dependencies require `admin_schema.sql` to execute first, followed by `school_schema.sql`, and finally this `principal_schema.sql`.
