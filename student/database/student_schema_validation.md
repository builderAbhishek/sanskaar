# Student Schema Validation Report

## Environment Assumptions
- **Target Database**: MySQL 8.0+
- **Storage Engine**: InnoDB
- **Character Set**: `utf8mb4`

## Schema Metrics (Student Owned)
- **Tables Created**: 3 (`student_leaves`, `certificate_requests`, `profile_update_requests`)
- **Primary Keys**: 3
- **Foreign Keys**: 8 (Strict reliance on shared `schools`, `students`, and `staff`)

## Validation Checks Performed
1. **No Academic/Financial Data Duplication**: Fees, Exams, Timetables, and Marks were strictly mapped as Read-Only dependencies. No duplicate `student_fees` or `student_marks` tables were created.
2. **Tenant Integrity (school_id)**: Maintained explicitly on all three new tables. A student's leave request is permanently tied to the school context.
3. **Privacy and Authorization Architecture**: 
   - **SQL Layer**: The schema isolates records by `student_id`.
   - **Backend Layer Requirement**: SQL alone cannot prevent Student A from reading Student B's invoices. The backend MUST enforce `WHERE student_id = ?` on every single query executed by the student portal.
4. **Data Types**: `JSON` data type used in `profile_update_requests` to dynamically store the requested field changes without rigid column definitions, ensuring forward compatibility.

## Execution Limitations
Static analysis completed successfully. Execution strictly requires `admin_schema` and `school_schema` to be deployed first to satisfy `students(id)` and `schools(id)` constraints.
