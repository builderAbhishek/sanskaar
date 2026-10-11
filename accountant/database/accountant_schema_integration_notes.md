# Accountant Schema Integration Notes

## Shared Database Strategy
The `accountant_schema.sql` extends the `school_schema.sql` financial baseline.
**Execution Order:**
1. `admin_schema.sql`
2. `school_schema.sql`
3. `accountant_schema.sql`

*(Note: `principal_schema.sql` is parallel to Accountant; neither depends on the other).*

### Additive Migration Proposals
No changes to `school_schema.sql` are strictly required, but developers should note that `school_schema.expenses` is a simple flat table. 
**Integration Strategy**: When an Expense is created by a Manager in the `expenses` table, the backend should automatically generate a corresponding `journal_entry` in the Accountant's ledger to ensure the Chart of Accounts stays balanced.

### Future Role Dependencies
- **Teacher Schema**: Unlikely to interact with this schema.
- **Student Schema**: Will read from `school_schema.fee_invoices` (and optionally `accountant_schema.fee_invoice_items` to see itemized breakdowns) to view their own fee dues. No new fee tables should be created for Students.
