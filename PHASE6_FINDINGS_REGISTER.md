# Sanskaar ERP v2.1 — Phase 6: Findings Register

**Document:** `PHASE6_FINDINGS_REGISTER.md`  
**Audit Date:** November 20, 2026  
**Auditor:** Independent QA & Security Auditor (Karpathy Engineering Guidelines)  
**Target Environment:** Isolated Test Environment (`http://127.0.0.1:8088`, Database: `sanskaar_test_db`)  
**Production Guardrail Status:** `sanskaar_db` verified untouched (1 school, 1 staff); [school/staff.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/staff.php) untouched.

---

## 1. Summary of Identified Findings

| ID | Title | Severity | Affected Component | Status |
| :---: | :--- | :---: | :--- | :---: |
| **SEC-01** | Inconsistent Temporary Password Entropy Across Roles | **Medium** | Provisioning Routines (All Roles) | **Open (Pending Approval)** |
| **SEC-02** | Use of Non-Cryptographic PRNG `rand()` in Credential Generation | **Medium** | Provisioning Routines (All Roles) | **Open (Pending Approval)** |
| **SEC-03** | Hardcoded Default Password Fallback in Manager Reset Flow | **Medium** | [admin/schools.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/schools.php#L453) | **Open (Pending Approval)** |
| **DOC-01** | Profile Verification Discrepancy — Admin Emergency Contact | **Low** | `FIRST_TIME_ONBOARDING_ROLE_MATRIX.md` | **Resolved via Documentation** |
| **GOV-01** | Principal Salary Self-Approval in Monthly Payroll Batch | **Governance** | `principal/payroll.php` | **OPEN GOVERNANCE ISSUE — AWAITING MANAGEMENT DECISION** |

---

## 2. Detailed Findings Register

### Finding SEC-01: Inconsistent Temporary Password Entropy Across Roles
- **Severity:** **Medium**
- **Affected Endpoints:**
  - Pattern A (4-byte hex token): [admin/users.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/users.php#L35), [admin/schools.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/schools.php#L131)
  - Pattern B (3-byte hex token): [admin/schools.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/schools.php#L457), [school/staff.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/staff.php#L68), [school/teachers.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/teachers.php#L159), [principal/teachers.php](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/teachers.php#L162), [school/admissions.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/admissions.php#L173), [principal/admissions.php](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/admissions.php#L173)
- **Technical Description:**
  - System provisioners generate initial passwords using two differing token sizes:
    - Super Admin & Initial Manager: `bin2hex(random_bytes(4))` (8 hex characters = 32 bits of entropy $\approx 41.81$ bits total).
    - Manager Reset, Principal, Accountant, Teacher, Student: `bin2hex(random_bytes(3))` (6 hex characters = 24 bits of entropy $\approx 33.81$ bits total).
- **Security Impact:**
  - Tenant passwords offer lower resistance against brute-force attacks if rate-limiting or network throttling were bypassed or compromised.
- **Recommended Remediation:**
  - Standardize all provisioning and reset endpoints on a unified generator:
    `bin2hex(random_bytes(4))` with 4 bytes (8 hex characters) + special delimiter + 3 digits.

---

### Finding SEC-02: Use of Non-Cryptographic PRNG `rand()` in Credential Generation
- **Severity:** **Medium**
- **Affected Endpoints:** All 9 provisioning and password reset routines.
- **Technical Description:**
  - The 3-digit numeric suffix in every generated temporary password is produced using PHP's standard library function `rand(100, 999)`.
  - In PHP, `rand()` uses the underlying operating system libc generator (such as LCG or Mersenne Twister), which is **not cryptographically secure**. The sequence of outputs can theoretically be predicted if seed state is derived.
- **Security Impact:**
  - The effective entropy contribution of the 3-digit suffix ($900$ possibilities $\approx 9.81$ bits) is diminished against sophisticated attackers who can observe consecutive credential generations.
- **Recommended Remediation:**
  - Replace `rand(100, 999)` with PHP's cryptographically secure integer generator:
    ```php
    // Before:
    $tempPassword = 'Tch!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
    // After:
    $tempPassword = 'Tch!' . bin2hex(random_bytes(4)) . '@' . random_int(100, 999);
    ```

---

### Finding SEC-03: Hardcoded Default Password Fallback in Manager Reset Flow
- **Severity:** **Medium**
- **Affected File & Line:** [admin/schools.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/schools.php#L453)
- **Technical Evidence:**
  ```php
  // Lines 452-456 in admin/schools.php:
  if (!$existingMgr) {
      $initialHash = password_hash('TempPass@123', PASSWORD_DEFAULT);
      $inStmt = $pdo->prepare("INSERT INTO managers (school_id, name, email, password_hash, must_change_password, status, created_at) VALUES (?, ?, ?, ?, 1, 'Active', NOW())");
      $inStmt->execute([$schoolId, $mgrName, $mgrEmail, $initialHash]);
      $mgrId = (int)$pdo->lastInsertId();
  }
  // Lines 457-462:
  $tempPass = 'Mgr!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
  $tempPassHash = password_hash($tempPass, PASSWORD_DEFAULT);
  $upStmt = $pdo->prepare("UPDATE managers SET password_hash = ?, must_change_password = 1, password_changed_at = NULL WHERE id = ?");
  $upStmt->execute([$tempPassHash, $mgrId]);
  ```
- **Security Impact:**
  - While line 460 updates `password_hash` with `$tempPassHash`, the execution performs two sequential database statements.
  - If a fatal exception, deadlock, network disconnect, or timeout occurs after line 455 but before line 461, the manager record is committed with the hardcoded default password `'TempPass@123'`.
- **Recommended Remediation:**
  - Generate `$tempPass` and `$tempPassHash` *before* the `INSERT`, and insert `$tempPassHash` directly in the initial insert statement, eliminating the interim static password and the redundant `UPDATE`.

---

### Finding DOC-01: Profile Verification Discrepancy — Platform Admin Emergency Contact
- **Severity:** **Low (Documentation Only)**
- **Affected Documentation:** `FIRST_TIME_ONBOARDING_ROLE_MATRIX.md`
- **Technical Description:**
  - `FIRST_TIME_ONBOARDING_ROLE_MATRIX.md` stated that Super Admin verifies "Name, Email, Emergency Contact".
  - Inspection of the production `admin` table shows it does not contain a `phone` or `emergency_contact` column.
  - The actual implementation in [admin/onboarding-verify.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/onboarding-verify.php) displays `name`, `login_id`, `email`, and `role`, permitting edit of `name` only.
- **Resolution:**
  - The implementation accurately reflects the underlying database schema. The matrix document should be synchronized with the actual schema in the next documentation update.

---

### Retained Governance Finding GOV-01: Principal Salary Self-Approval in Monthly Payroll Batch
- **Severity:** **Governance / Policy**
- **Affected File:** `principal/payroll.php`
- **Technical Description:**
  - In Phase 5.1 audit, verification confirmed that a Principal can approve their own monthly salary when processing a batch payroll, because payroll approval operates at the whole-batch level without an executive exclusion filter.
- **Current Status:**
  - **OPEN GOVERNANCE ISSUE — AWAITING MANAGEMENT DECISION**
  - Per explicit Phase 6 rules: Neither Option A nor Option B has been implemented. No application code, financial approval permissions, or database columns have been altered. The policy finding is preserved for board evaluation.

---

## 3. Remediation Road Map

| Finding ID | Estimated Fix Effort | Impact Scope | Prerequisite |
| :---: | :---: | :---: | :---: |
| **SEC-01** | 15 mins | 9 provisioning files | Management Approval |
| **SEC-02** | 15 mins | 9 provisioning files | Management Approval |
| **SEC-03** | 10 mins | 1 file (`admin/schools.php`) | Management Approval |
| **DOC-01** | 5 mins | Documentation only | None |
| **GOV-01** | Policy Dependent | Dual-control payroll schema | Board/Executive Decision |

All technical remediations are surgical and backward-compatible. In accordance with Karpathy Guidelines, no fixes have been applied in this audit phase pending client authorization.
