# Student Schema Integration Notes

## Shared Database Strategy
The `student_schema.sql` represents the final, outermost layer of the ERP database. It sits on top of all other schemas and is almost entirely dependent on them.
**Execution Order:**
1. `admin_schema.sql`
2. `school_schema.sql`
3. `principal_schema.sql`
4. `accountant_schema.sql`
5. `teacher_schema.sql`
6. `student_schema.sql`

### Additive Migration Proposals
No changes to `school_schema` or `admin_schema` are necessary to support this module. The relationship is strictly child-to-parent (the student requests point to the student record).

### Central Database Integration Requirements
When deploying the full Sanskaar ERP, all 6 `*_schema.sql` files should be concatenated or executed in sequence into a single MySQL database (e.g., `sanskaar_db`). 
Because the schemas were designed holistically:
- Table names do not collide.
- `school_id` is consistently enforced.
- The `users` table handles authentication centrally for all roles.
- Role-based authorization controls data visibility, not separate physical databases.
