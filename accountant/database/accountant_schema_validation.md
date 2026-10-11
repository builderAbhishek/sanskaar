# Accountant Schema Validation Report

## Environment Assumptions
- **Target Database**: MySQL 8.0+
- **Storage Engine**: InnoDB
- **Character Set**: `utf8mb4`

## Schema Metrics (Accountant Owned)
- **Tables Created**: 10
- **Primary Keys**: 10
- **Foreign Keys**: 23 (Heavy integration with `school_schema`)
- **Data Types**: Enforced strict `DECIMAL(10,2)` and `DECIMAL(12,2)` for all monetary transactions to prevent floating-point inaccuracies.

## Financial Integrity Validations
1. **Double Entry Integrity**: `journal_entry_lines` must balance `SUM(debit) = SUM(credit)` at the application layer. The SQL schema enforces structured debit/credit storage to support this.
2. **Itemization History**: `fee_invoice_items` prevents history loss. If a `fee_structure` changes next year, old invoices retain their exact breakdown securely.
3. **Audit History & Reversals**: `journal_entries` has a `Cancelled` status rather than relying on DELETE commands. Reversing entries (creating inverse ledgers) is standard practice and supported here.
4. **Tenant Isolation**: `school_id` explicitly anchors `bank_accounts`, `chart_of_accounts`, `journal_entries`, `payroll_records`, and `fee_structures`.

## Execution Limitations
Static analysis completed successfully. Execution strictly requires the previous schemas (`admin` and `school`) to have been deployed first to satisfy the `staff(id)`, `classes(id)`, and `fee_invoices(id)` constraints.
