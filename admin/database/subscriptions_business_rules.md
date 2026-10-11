# Subscriptions Business Rules & Lifecycle Specification

## 1. Lifecycle States & Allowed Transitions

```mermaid
stateDiagram-v2
    [*] --> Trial: Onboard Trial School
    [*] --> Active: Paid Activation
    Trial --> Active: Payment Settled / Plan Selected
    Trial --> Expired: Trial Period Ends Without Payment
    Active --> Suspended: Non-payment / Admin Hold
    Suspended --> Active: Settlement Confirmed
    Active --> Cancelled: Voluntary Termination
    Suspended --> Cancelled: Decommissioned
    Active --> Expired: Fixed-term Contract Concluded
    Cancelled --> [*]
    Expired --> [*]
```

### Transition Validation Rules:
1. **Active / Trial**:
   - Only one subscription may be in `Active` or `Trial` status per school at any given time.
   - Creating a second active subscription without deactivating or renewing the existing one is blocked.
2. **Suspension**:
   - When a subscription is Suspended, `schools.status` is synchronized to `'Suspended'`.
   - Tenant access to the ERP is automatically restricted by the multi-tenant middleware.
3. **Cancellation**:
   - Cancellation requires confirmation and sets `status = 'Cancelled'`.
   - The school tenant status becomes `'Inactive'`.
   - School and student records are never deleted upon subscription cancellation.
4. **Renewal**:
   - Renewal updates `current_period_start`, `current_period_end`, and `renewal_date`.
   - Does not create duplicate subscription rows; updates the ongoing lifecycle period and retains audit history.

## 2. Financial Integrity Rules

1. **Separation of Subscription Status & Payment Status**:
   - A subscription can be `Active` while `payment_status` is `Pending` (during grace periods).
   - Renewing a subscription does not automatically invent fictitious bank payments; it records the extension and flags `payment_status` as designated by the authorized admin.
2. **Historical Ledger Protection**:
   - Hard deletion (`DELETE FROM subscriptions WHERE id = ?`) is blocked if the school has active status or historical settled transactions in `payments`.
   - Deactivation/Cancellation is enforced to maintain financial audit integrity.
3. **MRR, ARR & ARPU Formulas**:
   - **MRR (Monthly Recurring Revenue)**: Normalized sum across active subscriptions:
     - Monthly: `price_npr`
     - Quarterly: `price_npr / 3`
     - Yearly: `price_npr / 12`
   - **ARR**: `MRR * 12`.
   - **ARPU**: `MRR / active_paid_schools`.
   - **Churn Rate**: `(cancelled_and_expired_subscriptions / total_subscriptions) * 100`.

## 3. Security & Access Control
- All mutating endpoints (`create`, `update`, `renew`, `change_status`, `delete`, `sync`) require:
  1. Valid session with `admin_id`.
  2. CSRF token validation via `hash_equals()`.
  3. Strict PDO prepared statements with parameterized inputs.
  4. Audit logging via `admin_log()` into `activity_logs`.
