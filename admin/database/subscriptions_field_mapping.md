# Subscriptions Field Mapping — Sanskaar ERP

This document maps UI controls and columns on `admin/subscriptions.php` and `admin/html/subscriptions.html` to the database schema in `sanskaar_db`.

## 1. Subscriptions Table (`subscriptions`)

| UI Label / Control | Database Column | Data Type | Default / Constraints | Notes |
|---|---|---|---|---|
| ID / Reference | `id` | `INT` | PRIMARY KEY AUTO_INCREMENT | Unique identifier for each subscription lifecycle period. |
| School Name | `school_id` | `INT` | FOREIGN KEY `schools(id)` ON DELETE CASCADE | Relates to tenant institution. |
| Tier / Pricing Plan | `plan_id` | `INT` | FOREIGN KEY `subscription_plans(id)` ON DELETE RESTRICT | Assigned SaaS tier (Basic, Professional, Enterprise). |
| Billing Mode | `billing_mode` | `VARCHAR(100)` | `'Monthly Advance'` | e.g., 'Monthly Advance', 'Quarterly Advance', 'Annual Upfront'. |
| Billing Cycle | `billing_cycle` | `ENUM` | `'Monthly', 'Quarterly', 'Yearly'` | Duration cycle for period calculations. |
| Monthly / Periodic Fee | `price_npr` | `DECIMAL(10,2)` | `0.00` | Agreed periodic price in Nepali Rupees (NPR). |
| Activation Date | `start_date` | `DATE` | NOT NULL | Date tenant first activated this subscription tier. |
| Current Period Start | `current_period_start` | `DATE` | NOT NULL | Start of the current billing cycle. |
| Current Period End | `current_period_end` | `DATE` | NOT NULL | End of the current billing cycle. |
| Next Renewal | `renewal_date` | `DATE` | NOT NULL | Next scheduled renewal / invoice due date. |
| Expiry Date | `expiry_date` | `DATE` | `NULL` | Optional absolute expiry for fixed-term contracts. |
| Trial Ends At | `trial_ends_at` | `DATE` | `NULL` | Expiration date for trial tier schools. |
| Subscription Status | `status` | `ENUM` | `'Active', 'Trial', 'Suspended', 'Cancelled', 'Expired'` | Current operational state. |
| Payment Status | `payment_status` | `ENUM` | `'Paid', 'Pending', 'Overdue', 'Waived'` | Financial settlement status for current period. |
| Payment Reference | `payment_reference` | `VARCHAR(100)` | `NULL` | Gateway transaction reference (eSewa / Khalti / ConnectIPS / Bank). |
| Auto-Debit Enabled | `auto_debit` | `TINYINT(1)` | `1` | Indicates automated recurring settlement capability. |
| Administrative Notes | `notes` | `TEXT` | `NULL` | Contract terms, discounts, regional notes. |
| Created Timestamp | `created_at` | `DATETIME` | `CURRENT_TIMESTAMP` | System creation timestamp. |
| Updated Timestamp | `updated_at` | `DATETIME` | `CURRENT_TIMESTAMP ON UPDATE` | Last modification timestamp. |

## 2. Synchronization with `schools` Table

For full backward compatibility with other modules (`schools.php`, `school-details.php`, `index.php`):
- `schools.plan_id` reflects the active subscription's `plan_id`.
- `schools.monthly_billing_npr` & `schools.monthly_billing` reflect the active subscription's `price_npr`.
- `schools.renewal_date` reflects the active subscription's `renewal_date`.
- `schools.status` reflects `'Active'`, `'Trial'`, `'Suspended'`, or `'Inactive'` based on subscription state.
