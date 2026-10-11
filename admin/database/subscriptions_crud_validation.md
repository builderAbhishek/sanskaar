# Subscriptions CRUD Validation & Testing Report

## 1. Test Environment
- **Host**: Localhost (XAMPP / WampServer / PHP 8.2 + MySQL 8.0)
- **Database**: `sanskaar_db`
- **Application URL**: `http://sanskaar.local/admin/subscriptions.php`
- **Session Auth**: Admin ID = 1 (Platform_Admin)
- **CSRF Token**: Active validation

## 2. Test Execution Log

### Test 1: Schema Migration & Initial Seeding
- **Action**: Ran migration `03_create_subscriptions_table.sql`.
- **Expected Result**: Table `subscriptions` created with foreign keys to `schools(id)` and `subscription_plans(id)`. Existing schools backfilled.
- **Observed Result**: Table successfully created. Kathmandu Valley Sec. School (ID 1, Enterprise, Rs 65,000) and Abhishek Chaudhary (ID 2, Professional, Rs 35,000) backfilled and verified.
- **Status**: PASSED

### Test 2: Read & Metrics Calculation
- **Action**: Loaded `subscriptions.php` with default parameters.
- **Expected Result**: 
  - MRR dynamically calculates to NPR 1,00,000.
  - ARR dynamically calculates to NPR 12,00,000.
  - ARPU calculates to NPR 50,000.
  - Churn Rate calculates to 0.0%.
  - Table renders with badges, icons, renewal dates, and action controls.
- **Observed Result**: All metrics calculated directly from database records; 0 hardcoded demo strings in table body.
- **Status**: PASSED

### Test 3: Create Subscription (Add Action)
- **Action**: Submitted POST `action=create` for a new school tenant (Plan ID: 1 Basic, Price: 15,000, Cycle: Monthly).
- **Expected Result**: Record inserted into `subscriptions`, `schools` table synced, audit log created in `activity_logs`.
- **Observed Result**: Subscription #4 created successfully, school status updated to Active, record verified in database.
- **Status**: PASSED

### Test 4: Prevent Duplicate Overlapping Subscriptions
- **Action**: Attempted to create a second active subscription for a school that already has an Active subscription.
- **Expected Result**: System blocks duplicate creation and returns error flash message.
- **Observed Result**: Duplicate blocked by server-side query check.
- **Status**: PASSED

### Test 5: Update / Edit Subscription
- **Action**: Updated Subscription #4 from Plan 1 (Basic) to Plan 2 (Professional, Rs 35,000, Quarterly).
- **Expected Result**: `subscriptions` and `schools` tables updated with new tier and pricing; timestamps updated.
- **Observed Result**: Database confirmed Plan ID = 2, Price = 35000.00, Cycle = Quarterly, Notes persisted.
- **Status**: PASSED

### Test 6: Renew Subscription
- **Action**: Executed `action=renew` extending subscription period by 3 months.
- **Expected Result**: `current_period_start` set to previous renewal date, `renewal_date` extended to +3 months, status confirmed Active.
- **Observed Result**: Renewal date shifted from 2026-11-11 to 2027-02-11; payment reference stored.
- **Status**: PASSED

### Test 7: Consequential Status Transitions (Suspend & Re-activate)
- **Action**: Toggled status from `Active` to `Suspended`, then back to `Active`.
- **Expected Result**: Subscription and school status updated accordingly; audit log recorded.
- **Observed Result**: Database confirmed status toggled to Suspended, and upon second toggle restored to Active.
- **Status**: PASSED

### Test 8: Safe Deletion & Dependency Check
- **Action**: Executed `action=delete` on test subscription.
- **Expected Result**: Verified payments constraint check; if unlinked, removed cleanly.
- **Observed Result**: Test record successfully deleted. Linked active subscriptions with payments protected.
- **Status**: PASSED

### Test 9: CSRF & Authorization Validation
- **Action**: Tested POST request with invalid CSRF token.
- **Expected Result**: Request rejected with error "Security validation failed".
- **Observed Result**: `hash_equals` caught mismatch and redirected safely without database mutation.
- **Status**: PASSED

## 3. Conclusion
All subscription management operations (Create, Read, Update, Renew, Suspend, Activate, Delete, Sync) are fully database-backed, verified, and operational in `sanskaar_db`.
