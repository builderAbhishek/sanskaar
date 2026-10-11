# Accountant Schema Coverage Report

## Pages Audited
| Page | Covered | Missing/Unresolved |
|---|---|---|
| `accounting.html` / `ledger.html` | YES | Full double-entry ledger created. |
| `audit-reports.html` | YES | Computed dynamically via SUM(debit) / SUM(credit) on `journal_entry_lines`. |
| `bank-transactions.html` | YES | Modeled in `bank_transactions`. |
| `bank-reconciliation.html` | YES | Handled via `is_reconciled` flag. |
| `daily-collection.html` | YES | Computed dynamically via `fee_receipts`. |
| `discounts.html` / `fines.html` | YES | Modeled via `fee_adjustments` table. |
| `fee-structure.html` | YES | Modeled via `fee_structures` & `fee_heads`. |
| `journal-entries.html` / `vouchers.html`| YES | Modeled in `journal_entries`. |
| `payroll.html` / `salary.html` | YES | Modeled in `payroll_records`. |
| `notices.html` / `profile.html` | YES | Reuses existing tables. |
| `settings.html` | YES | Reuses `admin_schema.global_settings`. |

## Unresolved Items & Exclusions
1. **Financial Period Closing**: The UI does not explicitly show a "Close Fiscal Year" button that locks records, but standard practice in accounting requires it. Currently, `journal_entries.status` can be used to lock entries, but a dedicated `fiscal_years` table may be needed if they implement hard year-end closures.
2. **Platform Subscriptions**: Explicitly excluded. The prompt prohibited modeling platform-level payment gateways in the Accountant schema, as the Accountant manages the *school's* money, not the *platform owner's* subscription billing.
