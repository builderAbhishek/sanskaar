# Accountant Schema Mapping

## Scope
This document maps the Accountant UI to the database schema. While basic collections (invoices/receipts/expenses) were mapped in the `school_schema`, the Accountant interface requires double-entry accounting (ledgers, vouchers, chart of accounts), itemized fees, bank reconciliation, and staff payroll.

## Shared Entity Re-Use
- `users`, `schools` (From Admin Schema)
- `staff`, `classes`, `students`, `fee_invoices`, `fee_receipts`, `expenses` (From School Manager Schema).

## Page-to-Table Traceability

### 1. `fee-structure.html`
- **UI Elements**: Grade Level / Cohort, Tuition, Science, Computer, Total (NPR).
- **Mapped To**: `fee_structures` (total amount mapping to class), `fee_heads` (defining category names), `fee_structure_items` (associating amounts to heads).

### 2. `fee-records.html`, `pending-fees.html`, `fee-collection.html`, `fee-receipts.html`
- **UI Elements**: Student, Billed Amount, Paid Amount, Receipt, Payment Mode.
- **Mapped To**: Reuses `school_schema.fee_invoices` and `school_schema.fee_receipts`.
- **Extension**: Adds `fee_invoice_items` to allow breaking down a flat invoice into tuition vs lab fees. Adds `fee_adjustments` for `discounts.html` and `fines.html`.

### 3. `accounting.html`, `ledger.html`, `vouchers.html`, `journal-entries.html`, `income.html`, `expenses.html`
- **UI Elements**: Entry Date, Particulars, Account Head, Voucher / Txn Ref, Debit, Credit.
- **Mapped To**: `chart_of_accounts`, `journal_entries` (header), and `journal_entry_lines` (debit/credit lines enforcing double entry).

### 4. `bank-transactions.html`, `bank-reconciliation.html`
- **UI Elements**: Bank Account, Transaction Reference, Debit, Credit, Running Balance, Reconciliation check.
- **Mapped To**: `bank_accounts`, `bank_transactions` (tracks `is_reconciled`).

### 5. `payroll.html`, `salary.html`
- **UI Elements**: Employee Name, Basic Pay, Allowances, PF, CIT & TDS, Net Payable, Bank Account.
- **Mapped To**: `payroll_records` (calculates and stores deductions, maps to `staff` and `bank_accounts`).
