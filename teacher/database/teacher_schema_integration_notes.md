# Teacher Schema Integration Notes

## Shared Database Strategy
The `teacher_schema.sql` is a highly minimal, tightly-coupled extension module.
**Execution Order:**
1. `admin_schema.sql`
2. `school_schema.sql`
3. `principal_schema.sql`
4. `teacher_schema.sql`

*(Note: `accountant_schema.sql` is parallel and not strictly required for the Teacher schema to run, though it runs in the same ecosystem).*

### Authorization Constraints (Backend Enforced)
The SQL schema models the relationships, but **SQL alone cannot prevent Teacher A from grading Teacher B's students**. 
The backend REST/GraphQL API MUST enforce the following:
- **Attendance/Marks Entry**: `WHERE section_id IN (SELECT section_id FROM timetable_routines WHERE teacher_id = ?)`
- **Student Visibility**: Only expose students whose `current_section_id` matches the teacher's assigned sections.

### Future Role Dependencies
- **Student Schema**: The upcoming Student schema will read directly from `teacher_schema.study_materials` (to download worksheets) and `principal_schema.assignments` (to submit homework). No duplicate student-side tables are required for these features.
