# School Manager Integration Notes

## Shared Database Strategy
The `school_schema.sql` is designed to be executed **AFTER** `admin_schema.sql`.

### Required Base Tables (from Admin Schema)
- `schools (id BIGINT UNSIGNED)`
- `users (id BIGINT UNSIGNED)`

### Linkage Mechanics
1. **Staff Login**: A `staff` row has an optional `user_id`. When a teacher logs in, the backend authenticates against `users`, then fetches the associated `staff` profile.
2. **Student Login**: A `students` row has an optional `user_id` to allow them to access the Student portal.
3. **Multitenancy**: Every major Manager entity (`classes`, `staff`, `students`, `exams`, `expenses`) contains a mandatory `school_id`. Backend queries MUST append `WHERE school_id = ?` to all reads/writes.

### Additive Migration Proposals
The current Admin schema (`users` table) does not need alteration to support the School Manager. The relationship is driven entirely from the School Manager side (child points to parent).

### Future Conflict Prevention
- **Principal/Teacher/Accountant Schemas**: These roles do not need to create new schema tables for `students` or `fees`. They will interact with the views/permissions over the tables defined in *this* `school_schema.sql`.
