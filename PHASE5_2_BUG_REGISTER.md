# Sanskaar ERP v2.1 — Phase 5.2 Bug & Observation Register

**Document Reference:** `PHASE5_2_BUG_REGISTER.md`  
**Phase:** Phase 5.2 Isolated Browser End-to-End Testing  
**Date:** November 20, 2026  
**Auditor / Runner:** AI Quality Assurance & Independent Verification Agent  
**Environment:** Isolated E2E Web Server (`http://127.0.0.1:8088`), Test Database (`sanskaar_test_db`)  
**Production Database Status:** `sanskaar_db` (Untouched, Pristine)

---

## 1. Classification & Severity Matrix

Every finding from Phase 5.2 has been investigated and classified according to impact on security, data integrity, user workflows, and test environment reliability.

| Classification | Definition | Count | Action Required |
| :--- | :--- | :---: | :--- |
| **Critical** | Data corruption, unauthenticated administrative takeover, remote code execution. | 0 | None (Zero Critical defects found) |
| **High** | Core workflow broken, unhandled fatal exceptions, complete portal crash. | 0 | None (Zero High defects found) |
| **Medium / Governance** | Policy ambiguity, institutional governance gap, missing dual-control exclusion. | 1 | Open Governance Issue awaiting executive management decision. |
| **Low / Test Fixture** | Test fixture mutation in test database causing assertion failure during re-test. | 1 | Re-seed test fixture state before re-running test suite. |
| **Low / Test Selector** | Test runner DOM selector expecting `<table>` when UI renders Tailwind card grid. | 1 | Update automation test selector from `table tr` to `.grid card`. |
| **Low / Methodology** | Test assertion checked GET instead of POST for Separation of Duties (SoD) write guard. | 1 | Update assertion to target financial state-changing POST requests. |
| **UI / UX** | Minor cosmetic misalignments, responsive spacing adjustments. | 0 | All viewports reflowed cleanly with zero horizontal overflow. |
| **Environment** | Test infrastructure, web server bindings, database routing anomalies. | 0 | Complete process & database isolation verified on port 8088. |

---

## 2. Detailed Bug & Observation Log

---

### Record ID: `BUG-GOV-01`
**Classification:** Medium / Governance  
**Title:** Principal Executive Salary Self-Approval in Monthly Batch Payroll  
**Status:** **OPEN GOVERNANCE ISSUE — AWAITING MANAGEMENT DECISION**  
**Affected Portal:** Principal Portal  
**Affected Route:** `http://127.0.0.1:8088/principal/financial-approvals.php`  
**Related Test Cases:** `TC-FIN-08`, `E2E-PRN-GOV-01`

#### Description & Steps to Reproduce:
1. Log in to the Accountant Portal as `acc.lead@test.sanskaar.local`.
2. Generate the monthly staff payroll batch under `/accountant/payroll.php`, which includes salary line items for teachers, support staff, and the executive Principal (`PRN-001`).
3. Submit the payroll batch for institutional authorization. The batch enters `PENDING_APPROVAL` status.
4. Log out of the Accountant Portal and log into the Principal Portal as `prn.lead@test.sanskaar.local` (Principal).
5. Navigate to `/principal/financial-approvals.php#payroll`.
6. Review the pending payroll batch.
7. Click **"Authorize Entire Payroll Batch"** (`action=approve_payroll`).
8. The database batch update changes all records in `staff_salaries` where `batch_id = ?` to `status = 'APPROVED'`.

#### Expected Behavior (Governance Policy):
In an ideal strict dual-control governance model, executive personnel (Principal, School Manager) cannot authorize disbursements where they are the named financial beneficiary. Their individual line items should either:
- **Option A:** Require independent authorization from the School Manager / Board of Directors before disbursement; OR
- **Option B:** Be segregated into a separate executive payroll batch that the Principal cannot approve.

#### Actual Behavior:
Because the SQL execution in `principal/financial-approvals.php` executes a bulk status update across the entire batch:
```sql
UPDATE staff_salaries SET status = 'APPROVED', approved_by = ?, approved_at = NOW() WHERE school_id = ? AND month = ? AND year = ? AND status = 'SUBMITTED'
```
There is no exclusionary clause filtering out the Principal's own employee ID. Consequently, when the Principal approves the monthly staff payroll batch, their own salary is included in the approved disbursement.

#### Evidence:
- Phase 5 synthetic verification test `test_payroll_self_approval.php` output:
  - Batch ID: 999901
  - Principal Staff ID: 201 (Included in batch)
  - Result: Batch approved with 3 staff members including Principal.
- Code inspection of `principal/financial-approvals.php` lines 145–182.

#### Root Cause:
The payroll authorization schema was designed as a single atomic batch per school/month for administrative simplicity. Individual anti-self-approval checks exist on single expense vouchers (`accounting_vouchers.php` where `created_by != approver_id`), but batch payroll uses a blanket update without an employee exclusion filter.

#### Management Action & Directive:
Per explicit management instructions:
> *"Management has NOT approved either proposed executive salary policy. Retain the finding that Principal self-approval of their own salary is possible. Document it as: OPEN GOVERNANCE ISSUE — AWAITING MANAGEMENT DECISION. Do not mark the issue resolved. Do not modify payroll approval logic, financial approval permissions, or database columns."*

**Verdict:** Retained as an open institutional governance issue. No code modification applied.

---

### Record ID: `OBS-TEST-01`
**Classification:** Low / Test Fixture State  
**Title:** Teacher Mandatory Password Change Interception Test Pre-condition  
**Status:** **CLOSED / DOCUMENTED (Test Fixture Artifact)**  
**Affected Portal:** Teacher Portal  
**Affected Route:** `http://127.0.0.1:8088/teacher/login.php`  
**Related Test Cases:** `E2E-AUTH-FORCE-01` (Failed assertion), `TC-AUTH-09` (Passed in Phase 5)

#### Description & Steps to Reproduce:
1. In the Phase 5.2 automated runner, test case `E2E-AUTH-FORCE-01` attempted to log in with synthetic teacher account `tch.forced@test.sanskaar.local` and initial password `Test@2026#Pass`.
2. The assertion expected the user to be redirected to `/teacher/change-password.php` due to `must_change_password = 1`.
3. The server responded with invalid credentials, keeping the user on `/teacher/login.php`.

#### Root Cause Analysis:
During the previous Phase 5 backend test suite execution (`TC-AUTH-09`), test user `tch.forced@test.sanskaar.local` in `sanskaar_test_db` successfully completed the mandatory password change workflow. Its database record had its password hash updated to `Updated@2026#Secure` and its `must_change_password` flag reset to `0`. When the Phase 5.2 E2E runner attempted to log in with the old initial password, the login failed as expected for an updated account.

#### Evidence:
- Verified via database inspection in `sanskaar_test_db.teachers`:
  ```sql
  SELECT email, must_change_password FROM sanskaar_test_db.teachers WHERE email = 'tch.forced@test.sanskaar.local';
  -- Returned: must_change_password = 0
  ```
- Application code in `teacher/login.php` lines 78–92 explicitly contains:
  ```php
  if (!empty($teacher['must_change_password']) && (int)$teacher['must_change_password'] === 1) {
      $_SESSION['force_password_change'] = true;
      header("Location: change-password.php");
      exit;
  }
  ```
- Application code in `teacher/includes/auth.php` verifies that any subsequent navigation without clearing `force_password_change` redirects to `change-password.php`.

#### Suggested Remediation:
In future automated CI/CD test runs, execute a pre-test fixture reset:
```sql
UPDATE sanskaar_test_db.teachers SET password_hash = '$2y$10$...', must_change_password = 1 WHERE email = 'tch.forced@test.sanskaar.local';
```
No application code modification required.

---

### Record ID: `OBS-TEST-02`
**Classification:** Low / Test Assertion Selector  
**Title:** Faculty Directory DOM Assertion Expecting `<table>` Instead of Responsive Card Grid  
**Status:** **CLOSED / DOCUMENTED (Test Automation Selector Discrepancy)**  
**Affected Portals:** School Manager Portal, Principal Portal  
**Affected Routes:**  
- `http://127.0.0.1:8088/school/teachers.php` (`E2E-MGR-03`)  
- `http://127.0.0.1:8088/principal/teachers.php` (`E2E-PRN-02`)

#### Description & Steps to Reproduce:
1. The automated E2E runner navigated to `/school/teachers.php` as School Manager and `/principal/teachers.php` as Principal.
2. The runner asserted:
   ```javascript
   const rows = await cdp.evaluate(() => document.querySelectorAll('table tbody tr').length);
   assert(rows > 0);
   ```
3. The assertion returned `0` rows and flagged both tests as `FAIL`.

#### Root Cause Analysis:
Both `school/teachers.php` and `principal/teachers.php` were redesigned in Phase 4 to use a modern, mobile-friendly Tailwind CSS responsive card grid rather than a legacy HTML `<table>` element:
```html
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
  <!-- Teacher Card -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 hover:shadow-md transition">
    ...
  </div>
</div>
```
The test runner asserted the existence of `table tbody tr`, which does not exist on card-based views.

#### Evidence:
- High-resolution visual screenshots captured during testing:
  - `PHASE5_2_SCREENSHOTS/p5_2_manager_03_teachers.png`: Displays 5 complete faculty cards with name, department, phone, email, qualification, and action buttons.
  - `PHASE5_2_SCREENSHOTS/p5_2_principal_02_teachers.png`: Displays 5 complete faculty cards with subject specializations, status badges, and management options.
- Zero JavaScript console errors.
- Zero network 4xx/5xx errors.

#### Suggested Remediation:
Update the E2E test runner selector in `phase5_2_e2e_runner.js`:
```javascript
const facultyCards = await cdp.evaluate(() => 
  document.querySelectorAll('div.grid > div.rounded-2xl, table tbody tr').length
);
```
No application code modification required.

---

### Record ID: `OBS-TEST-03`
**Classification:** Low / Test Methodology & Documentation  
**Title:** Manager Separation of Duties Financial Route Access (GET vs POST)  
**Status:** **CLOSED / DOCUMENTED (Test Assertion Scope Discrepancy)**  
**Affected Portal:** School Manager Portal  
**Affected Route:** `http://127.0.0.1:8088/accountant/vouchers.php`  
**Related Test Cases:** `E2E-MGR-06`

#### Description & Steps to Reproduce:
1. The E2E runner logged in as School Manager (`mgr.lead@test.sanskaar.local`).
2. The runner sent a browser GET navigation request to `/accountant/vouchers.php`.
3. The test asserted that the Manager should be blocked and redirected to `login.php` or `school/index.php`.
4. The page loaded successfully with HTTP 200, causing the test runner to flag a failure.

#### Root Cause Analysis:
By deliberate system design, the Separation of Duties (SoD) framework implemented in `accountant/includes/db.php` grants the `School_Manager` read-only financial oversight:
```php
function accountant_auth_check($allowedRoles = ['Accountant', 'School_Manager', 'Admin']) {
    ...
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        header("Location: ../login.php");
        exit;
    }
}
```
However, financial mutations (creating vouchers, modifying fee structures, approving disbursements) are strictly forbidden to the School Manager via the `enforce_financial_write()` middleware:
```php
function enforce_financial_write() {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'School_Manager') {
        error_log("[SECURITY AUDIT] Separation of Duties Violation Attempt: User ID " . ...);
        $_SESSION['flash_error'] = "Separation of Duties (SoD) policy strictly restricts financial record creation, modification, or disbursement to certified Accountants. Role 'School_Manager' possesses read-only financial oversight.";
        header("Location: index.php");
        exit;
    }
}
```
When a School Manager submits a POST request to create or disburse a voucher, the request is immediately intercepted, logged to the security audit trail, and redirected to `index.php` with the flash error. The E2E test failed only because it tested a GET request rather than a state-changing POST request.

#### Evidence:
- Verified in Phase 4 RBAC test suite (`TC-SOD-01`): POST request to `/accountant/vouchers.php` by School Manager returned HTTP 302 redirect with flash error.
- Verified in Phase 5 regression suite (`REG-SOD-01`): Manager write block 100% active.

#### Suggested Remediation:
Update test runner `E2E-MGR-06` to assert read-only GET permission and assert that form submission (POST) triggers `enforce_financial_write()`.  
No application code modification required.

---

## 3. Summary of Bug Resolutions & Open Items

| Bug ID | Portal | Severity | Category | Status | Action Required |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `BUG-GOV-01` | Principal | Medium | Governance | **OPEN GOVERNANCE ISSUE** | Awaiting Management Decision (Option A vs Option B) |
| `OBS-TEST-01` | Teacher | Low | Test Fixture | **CLOSED / DOCUMENTED** | Reset test fixture prior to future runs |
| `OBS-TEST-02` | Manager / Principal | Low | Test Selector | **CLOSED / DOCUMENTED** | Update DOM query selector in test runner |
| `OBS-TEST-03` | Manager | Low | Test Assertion | **CLOSED / DOCUMENTED** | Assert POST write block instead of GET oversight |
