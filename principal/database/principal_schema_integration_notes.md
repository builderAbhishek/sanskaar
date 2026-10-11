# Principal Schema Integration Notes

## Shared Database Strategy
The `principal_schema.sql` acts as an extension module. It MUST be executed in the following order:
1. `admin_schema.sql` (Creates `users`, `schools`)
2. `school_schema.sql` (Creates `students`, `staff`, `sections`, `subjects`, `exams`)
3. `principal_schema.sql` (Creates Academic Overlays: `timetables`, `grading_scales`, `assignments`)

### Additive Migration Proposals
During the analysis, it was noted that `school-profile.html` displays extensive school details (e.g. affiliation code, exact GPS coordinates) that might not fit neatly into the `schools` table from the `admin_schema`. 
**Proposed Additive Migration (Optional):**
If the backend requires it, an `ALTER TABLE schools ADD COLUMN affiliation_number VARCHAR(50);` could be run in the future, rather than duplicating the `schools` table for the Principal. Currently, the schema does not alter `admin_schema` files.

### Future Conflict Prevention
- **Teacher Schema**: The upcoming Teacher schema will heavily utilize `assignments` and `timetable_routines` created by the Principal. Teachers should NOT create a duplicate `teacher_assignments` table; they will simply write to the `assignments` table referencing their own `teacher_id`.
