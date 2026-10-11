# Payments Field Mapping — Sanskaar ERP

This document maps UI controls on `admin/payments.php` and `admin/html/payments.html` to the database schema in `sanskaar_db`.

## 1. Payments Table (`payments`)

| UI Label / Control | Database Column | Data Type | Default / Constraints | Notes |
|---|---|---|---|---|
| ID / Primary Key | `id` | `INT` | PRIMARY KEY AUTO_INCREMENT | Unique identifier for each payment transaction. |
| School / Tenant | `school_id` | `INT` | FOREIGN KEY `schools(id)` ON DELETE CASCADE | Associated paying institution. |
| Txn Reference | `reference_no` | `VARCHAR(100)` | UNIQUE | Gateway or bank wire transaction reference ID (e.g. `TXN-NP-2083-9182`). |
| Amount (NPR) | `amount` | `DECIMAL(10,2)` | NOT NULL | Transaction value in Nepali Rupees (NPR). |
| Method / Gateway | `gateway` | `VARCHAR(100)` | NULL | Gateway or settlement provider (eSewa, Khalti, ConnectIPS, Nabil Bank Wire). |
| Date & Time | `payment_date` | `DATETIME` | NULL | Timestamp when the transaction was completed/cleared. |
| Fiscal Status | `status` | `VARCHAR(50)` | `'Settled'` | Settlement state (`Settled`, `Pending`, `Failed`, `Refunded`, `Void`). |
| Billing Period | `billing_period` | `VARCHAR(50)` | NULL | Cycle reference (e.g. `Mangsir 2083 Cycle`, `October 2026`). Added in Migration 04. |
| Tax Invoice / Bill PDF | `invoice_url` | `VARCHAR(255)` | NULL | Path or reference to IRDN-compliant tax bill or VAT invoice receipt. |
| Administrative Notes | `notes` | `TEXT` | NULL | Settlement notes, clearance batch reference, reconciliation details. Added in Migration 04. |
| Created Timestamp | `created_at` | `DATETIME` | `CURRENT_TIMESTAMP` | Internal ledger creation timestamp. |

## 2. Relational Joins & Data Sources

- `schools.name`: Displayed as primary tenant name in table and modals.
- `schools.school_code`: Displayed as tenant code (e.g. `KVSS-27014`).
- `schools.city`: Displayed as tenant location.
- `schools.contact_person`: Primary contact person for fiscal notices.

## 3. Financial Metrics Cards Mapping
- **eSewa Merchant Clearing**: Calculated dynamically via `SUM(amount)` where `status = 'Settled'` and `gateway LIKE '%eSewa%'`.
- **Khalti Business Clearing**: Calculated dynamically via `SUM(amount)` where `status = 'Settled'` and `gateway LIKE '%Khalti%'`.
- **ConnectIPS / Direct Wire**: Calculated dynamically via `SUM(amount)` where `status = 'Settled'` and `(gateway LIKE '%ConnectIPS%' OR gateway LIKE '%Wire%' OR gateway LIKE '%Bank%')`.
