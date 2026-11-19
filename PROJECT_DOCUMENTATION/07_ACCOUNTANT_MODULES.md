# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 07: Accountant Portal Deep Audit

---

### 1. Portal Overview

The **Accountant Portal** (`/accountant/`) manages the complete financial ecosystem of the school. It is operated by the designated financial officer (`staff_members.role = 'Accountant'`).

The accounting engine implements a **relational double-entry bookkeeping system** combined with a specialized **student fee billing and cashier Point-of-Sale (POS)** counter.

Total Pages Audited: **28 Active PHP Controllers & Modules**.

---

### 2. Module Specifications (Detailed Functional Format)

#### Module 7.1: Financial Dashboard & Cash Flow
- **Portal:** Accountant
- **Page:** `accountant/index.php`
- **Purpose:** Primary financial dashboard delivering immediate visibility into cash positions, daily cashier intake, pending receivables, and monthly expenditures.
- **Features:**
  - Financial KPI Cards: Today's Fee Collection (रू), Total Invoiced (Current Month), Total Pending Student Dues (रू), Monthly Operating Expenses (रू), Net Cash Inflow.
  - Cashier Settlement Widget: Cash in Hand vs. Bank Deposits breakdown.
  - Receivables by Class: Bar chart visualizing pending fee balances across grades.
  - Recent Transaction Ledger: Live feed of latest receipts and expense vouchers.
- **Database Tables Used:**
  - *Read:* `fee_invoices`, `accounting_vouchers`, `school_expenses`, `school_income`, `bank_transactions`, `students`.
  - *Write:* None.
- **Implementation Status:** **WORKING**.

---

#### Module 7.2: Fee Collection POS Counter
- **Portal:** Accountant
- **Page:** `accountant/fee-collection.php`
- **Purpose:** High-speed cashier Point-of-Sale desk for searching students, inspecting pending monthly fee invoices, applying discounts or late fines, and collecting payments.
- **Features:**
  - Instant Student Search: Search by student code, roll number, or name with auto-complete.
  - Outstanding Dues Table: Displays unpaid fee heads (Tuition, Exam, Computer, Transport, Lab).
  - Payment Processing Form:
    - Amount Paid (Supports partial payments or full settlement).
    - Payment Method: `Cash`, `Bank Cheque`, `eSewa`, `Khalti`, `ConnectIPS`, `Direct Deposit`.
    - Transaction / Cheque Reference Number.
    - Discount / Scholarship adjustment input.
    - Late Fine waiver or addition.
  - Automated Double-Entry Trigger: Submitting a fee payment automatically creates an entry in `fee_invoices` AND writes a corresponding `Receipt` voucher in `accounting_vouchers`.
- **Workflow:** Cashier searches student -> selects outstanding invoice -> inputs payment amount and method -> clicks "Settle & Print Receipt" -> backend updates invoice to `Paid` or `Partial`, generates receipt record, logs accounting voucher -> redirects to printable receipt (`fee-receipt.php`).
- **Database Tables Used:**
  - *Read:* `students`, `fee_invoices`, `fee_structures`, `classes`, `schools`.
  - *Write:* `fee_invoices` (UPDATE), `accounting_vouchers` (INSERT), `bank_transactions` (INSERT if non-cash).
- **Permissions:** Accountant role only. Strictly bounded to `school_id`.
- **Implementation Status:** **WORKING**.

---

#### Module 7.3: Fee Receipts & Invoice Management
- **Portal:** Accountant
- **Pages:** `accountant/fee-receipt.php`, `accountant/fee-receipts.php`, `accountant/daily-collection.php`
- **Purpose:** Manages official printable fee receipts, invoice reprint requests, and daily cashier closing statements.
- **Features:**
  - Printable Tax Receipt (`fee-receipt.php`): Official formatted receipt containing School Letterhead, Tax PAN number, Receipt No (e.g. `KVSS-REC-1002`), Student Code, Roll No, Class/Section, Itemized Fee Heads, Payment Mode, Words Representation of NPR amount, Cashier Digital Signature.
  - Receipt Registry (`fee-receipts.php`): Search and reprint past receipts by date range or student.
  - Daily Collection Summary (`daily-collection.php`): Cashier day-closing reconciliation report showing total cash collected, bank cheques, and digital wallet settlements.
- **Database Tables Used:** `fee_invoices`, `students`, `classes`, `schools`, `school_settings`.
- **Implementation Status:** **WORKING**.

---

#### Module 7.4: Overdue Fee Tracker & Reminders
- **Portal:** Accountant
- **Page:** `accountant/pending-fees.php`
- **Purpose:** Tracks delinquent student fee balances and dispatches SMS payment reminders to parents.
- **Features:**
  - Overdue Dues Table: Lists students with fee status `Overdue` or `Partial`, showing months overdue, contact phone, and total outstanding debt.
  - Batch SMS Reminders: Generates and dispatches fee reminder SMS messages to parents via the Sparrow SMS gateway, logged in `school_sms_logs`.
- **Database Tables Used:** `fee_invoices`, `students`, `classes`, `school_sms_logs`.
- **Implementation Status:** **WORKING**.

---

#### Module 7.5: Institutional Fee Structures
- **Portal:** Accountant
- **Page:** `accountant/fee-structure.php`
- **Purpose:** Configures institutional fee schedules and component breakdowns across classes and academic sessions.
- **Features:**
  - Add / Edit Fee Head: Fee Title (Monthly Tuition, Admission, Annual Examination, Computer Science Lab, Bus Transport), Category, Class Mapping, Amount in NPR, Billing Frequency (Monthly, Term, Annual, One-Time).
- **Database Tables Used:** `fee_structures`, `classes`.
- **Implementation Status:** **WORKING**.

---

#### Module 7.6: Scholarships, Concessions & Late Penalties
- **Portal:** Accountant
- **Pages:** `accountant/discounts.php`, `accountant/fines.php`
- **Purpose:** Manages tuition fee waivers, merit scholarships, sibling discounts, and late payment fine policies.
- **Features:**
  - Discounts Desk (`discounts.php`): Defines concession categories (Merit, Sibling, Underprivileged, Martyr / Freedom Fighter quota) with percentage or fixed NPR deduction rules.
  - Fines Desk (`fines.php`): Configures late payment grace periods (e.g. 10th of every Bikram Sambat month) and penalty rates (fixed fee or daily surcharge).
- **Database Tables Used:** `fee_discounts`, `fee_fines`, `students`.
- **Implementation Status:** **WORKING**.

---

#### Module 7.7: Relational Double-Entry Bookkeeping
- **Portal:** Accountant
- **Pages:** `accountant/accounting.php`, `accountant/vouchers.php`, `accountant/journal-entries.php`, `accountant/ledger.php`
- **Purpose:** Institutional general ledger and double-entry voucher system.
- **Features:**
  - Cash Book & Financial Statements (`accounting.php`): Cash in Hand ledger, Income vs. Expenditure statement, Institutional Balance Sheet.
  - Voucher Desk (`vouchers.php`): Creates, edits, and verifies accounting vouchers supporting four standard voucher types:
    1. `Payment Voucher`: Cash or bank outflow for expenses.
    2. `Receipt Voucher`: Cash or bank inflow from fees or other revenues.
    3. `Journal Voucher`: Non-cash adjustments, depreciation, and inter-head transfers.
    4. `Contra Voucher`: Cash deposits into bank accounts or withdrawals from bank to cash register.
  - Journal Entries (`journal-entries.php`): Chronological audit ledger of all debit and credit movements.
  - General Ledger (`ledger.php`): Account-specific ledgers (Cash Account, Tuition Fee Income, Electricity Expense, Staff Salary Payable).
- **Database Tables Used:** `accounting_vouchers`, `bank_accounts`, `school_expenses`, `school_income`.
- **Implementation Status:** **WORKING**.

---

#### Module 7.8: Operating Income & Expenditure Ledger
- **Portal:** Accountant
- **Pages:** `accountant/income.php`, `accountant/expenses.php`
- **Purpose:** Records non-fee operational income and school operational expenditures.
- **Features:**
  - Non-Fee Income (`income.php`): Logs donations, school hall rentals, bus transport charges, government grants, scrap sales.
  - School Expenses (`expenses.php`): Logs utility bills (electricity, water, internet), building maintenance, printing & stationery, laboratory consumables, sports supplies, tax payments.
- **Database Tables Used:** `school_income`, `school_expenses`, `accounting_vouchers`.
- **Implementation Status:** **WORKING**.

---

#### Module 7.9: Banking Transactions & Reconciliation
- **Portal:** Accountant
- **Pages:** `accountant/bank-transactions.php`, `accountant/bank-reconciliation.php`
- **Purpose:** Manages institutional bank accounts, deposits, cheques issued, and monthly bank reconciliation statements (BRS).
- **Features:**
  - Bank Accounts Registry: Account Name, Bank Name, Account Number, Branch, Opening Balance, Current Balance.
  - Bank Transactions: Records cheque deposits, electronic fund transfers (EFT), bank service charges.
  - Bank Reconciliation (`bank-reconciliation.php`): Reconciles school book balance with bank passbook balance by tracking unpresented cheques and uncredited deposits.
- **Database Tables Used:** `bank_accounts`, `bank_transactions`, `accounting_vouchers`.
- **Implementation Status:** **WORKING**.

---

#### Module 7.10: Staff Salaries & Payroll Disbursement
- **Portal:** Accountant
- **Pages:** `accountant/salary.php`, `accountant/payroll.php`
- **Purpose:** Calculates and disburses monthly salaries for faculty, administrators, and non-teaching personnel.
- **Features:**
  - Payroll Master (`payroll.php`): Displays employee base salary, allowances (Dearness Allowance, Transport, Housing), deductions (Social Security Fund - SSF, Employee Provident Fund - EPF, Citizen Investment Trust - CIT, Income Tax / TDS), and Net Payable.
  - Salary Disbursement Desk (`salary.php`): Disburses salary via Cash, Cheque, or Bank Transfer, generating a salary slip and automatically logging a `Payment` voucher in `accounting_vouchers`.
- **Database Tables Used:** `staff_salaries`, `staff_members`, `accounting_vouchers`, `bank_transactions`.
- **Implementation Status:** **WORKING**.

---

#### Module 7.11: Financial Reports, Settings & Profile
- **Portal:** Accountant
- **Pages:** `accountant/financial-reports.php`, `accountant/audit-reports.php`, `accountant/settings.php`, `accountant/profile.php`, `accountant/change-password.php`
- **Purpose:** Annual financial audit reports, tax documentation, fee receipt prefix settings, and credential management.
- **Implementation Status:** **WORKING**.
