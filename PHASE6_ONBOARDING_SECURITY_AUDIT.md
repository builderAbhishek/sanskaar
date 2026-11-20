# Sanskaar ERP v2.1 — Phase 6: Independent Onboarding Security Audit

**Document:** `PHASE6_ONBOARDING_SECURITY_AUDIT.md`  
**Audit Date:** November 20, 2026  
**Auditor:** Independent QA & Security Auditor (Karpathy Engineering Guidelines)  
**Target Environment:** Isolated Test Environment (`http://127.0.0.1:8088`, Database: `sanskaar_test_db`)  
**Production Guardrail Status:** `sanskaar_db` verified untouched (1 school, 1 staff); [school/staff.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/staff.php) untouched.

---

## 1. Executive Summary & Threat Model

This audit provides an independent security evaluation of the **First-Time Account Onboarding System** across all six login-enabled institutional roles in Sanskaar ERP v2.1:
1. Platform Super Administrator (`/admin/`)
2. School Manager (`/school/`)
3. Principal (`/principal/`)
4. Accountant (`/accountant/`)
5. Faculty / Teacher (`/teacher/`)
6. Student (`/student/`)

### Threat Model Matrix

| Threat ID | Threat Vector | Target Component | Mitigating Architecture | Audit Finding |
| :--- | :--- | :--- | :--- | :--- |
| **TH-01** | Credential Prediction / Brute-Force | Temporary Credential Generation | Pseudo-random entropy + `password_hash()` | **Finding 1 & 2 (Medium)**: Use of `rand(100, 999)` and entropy variance |
| **TH-02** | Default Credential Fallback | `admin/schools.php` Reset Flow | Dynamic generation & transaction wrapper | **Finding 3 (Medium)**: Hardcoded interim string `'TempPass@123'` |
| **TH-03** | Plaintext Credential Exposure | Logs, URLs, Database, DOM | Flash session storage + immediate unsetting | **VERIFIED CLEAN (PASS)**: Zero plaintext in DB, URLs, or activity logs |
| **TH-04** | Direct URL & Route Bypass | Dashboard, Operational Endpoints | `sanskaar_v2_step_guard()` in DB middleware | **VERIFIED ENFORCED (PASS)**: HTTP 302 redirect to pending onboarding step |
| **TH-05** | Onboarding Step Skipping | `onboarding-verify.php` Direct POST | Server-side status checks & CSRF validation | **VERIFIED ENFORCED (PASS)**: Requires `must_change_password=1` & `password_changed_at!=NULL` |
| **TH-06** | Cross-Site Request Forgery (CSRF) | Password Setup & Verification POSTs | Per-session cryptographic tokens | **VERIFIED ENFORCED (PASS)**: Timing-safe `hash_equals()` validation on all POSTs |
| **TH-07** | Cross-Tenant Parameter Tampering | Profile Verification Controller | Strict dual-condition WHERE clauses | **VERIFIED ENFORCED (PASS)**: Scoped by `id = ? AND school_id = ?` |
| **TH-08** | Session Fixation & Hijacking | Authentication & Role Transition | `session_regenerate_id(true)` | **VERIFIED ENFORCED (PASS)**: Session ID rotated upon authentication |

---

## 2. In-Depth Cryptographic & Randomness Analysis

### 2.1 Temporary Password Entropy Analysis
Across the 9 account provisioning and password reset routines in the application, temporary credentials follow two distinct patterns:

#### Pattern A: Admin & Initial Manager Creation
- **Endpoints:** [admin/users.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/users.php#L35), [admin/schools.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/schools.php#L131)
- **Generator Code:**
  ```php
  $tempPassword = 'Adm!' . bin2hex(random_bytes(4)) . '#' . rand(100, 999);
  // or
  $tempPassword = 'Mgr!' . bin2hex(random_bytes(4)) . '#' . rand(100, 999);
  ```
- **Character Space:**
  - Prefix: 4 constant characters (`Adm!` or `Mgr!`)
  - Hex Token: 4 bytes = 8 hexadecimal characters ($16^8 = 4,294,967,296 \approx 2^{32}$)
  - Delimiter: 1 constant character (`#`)
  - Numeric Suffix: 3 digits ($900$ possibilities $\approx 2^{9.81}$)
- **Total Keyspace:** $4,294,967,296 \times 900 \approx 3.865 \times 10^{12}$ combinations
- **Effective Entropy:** $\approx 41.81 \text{ bits}$

#### Pattern B: Tenant Roles & Manager Reset Flow
- **Endpoints:** [admin/schools.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/schools.php#L457) (Reset), [school/staff.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/staff.php#L68) (Principal/Accountant), [school/teachers.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/teachers.php#L159), [principal/teachers.php](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/teachers.php#L162), [school/admissions.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/admissions.php#L173), [principal/admissions.php](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/admissions.php#L173)
- **Generator Code:**
  ```php
  $tempPassword = 'Prn!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999);
  // or 'Acc!', 'Tch!', 'Stu!'
  ```
- **Character Space:**
  - Hex Token: 3 bytes = 6 hexadecimal characters ($16^6 = 16,777,216 \approx 2^{24}$)
  - Delimiter: 1 constant character (`@`)
  - Numeric Suffix: 3 digits ($900$ possibilities $\approx 2^{9.81}$)
- **Total Keyspace:** $16,777,216 \times 900 \approx 1.51 \times 10^{10}$ combinations
- **Effective Entropy:** $\approx 33.81 \text{ bits}$

### 2.2 Entropy Discrepancy & PRNG Risk (Findings 1 & 2)
1. **Variance:** Platform Admin and School Manager accounts receive 41.8 bits of temporary entropy, whereas Principal, Accountant, Teacher, and Student accounts receive 33.8 bits.
2. **Use of Non-CSPRNG `rand()`:**
   - In all 9 endpoints, the 3-digit suffix is produced by PHP's built-in `rand(100, 999)`.
   - `rand()` relies on the underlying C runtime's linear congruential generator (LCG) or Mersenne Twister, which is **not cryptographically secure** and whose internal state can be seeded or predicted if internal server states are leaked.
   - **Recommended Defense:** Replace `rand(100, 999)` with `random_int(100, 999)` and standardize all roles on 4 bytes of secure hex entropy (`bin2hex(random_bytes(4))`).

### 2.3 Hardcoded Fallback String Analysis (Finding 3)
In [admin/schools.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/schools.php#L453):
```php
// If manager does not exist in managers table yet, create initial record
if (!$existingMgr) {
    $initialHash = password_hash('TempPass@123', PASSWORD_DEFAULT);
    $inStmt = $pdo->prepare("INSERT INTO managers (school_id, name, email, password_hash, must_change_password, status, created_at) VALUES (?, ?, ?, ?, 1, 'Active', NOW())");
    $inStmt->execute([$schoolId, $mgrName, $mgrEmail, $initialHash]);
    $mgrId = (int)$pdo->lastInsertId();
}
// Line 457 generates dynamic $tempPass and line 460 updates password_hash
```
- **Risk Assessment:** While line 460 immediately updates `password_hash` with `$tempPassHash`, if the second query or PHP process were interrupted between line 453 and line 460, the database record would remain committed with the well-known static password `'TempPass@123'`.
- **Recommended Defense:** Remove the hardcoded interim hash and insert `$tempPassHash` directly during the `INSERT` statement.

---

## 3. Credential Storage, Transit & Anti-Leakage Verification

### 3.1 Zero Plaintext in Database
Inspection of all database schemas (`admin`, `managers`, `principals`, `accountants`, `teachers`, `students`) confirms:
- **No plaintext password columns exist.**
- All password hashes are stored in `password_hash VARCHAR(255)` columns.
- Passwords are encrypted using PHP `password_hash($tempPassword, PASSWORD_DEFAULT)`, generating 60-character BCRYPT hashes ($2y$10$...).

### 3.2 Audit Log Sanitization
Audit logs across all six portals ([admin/activity-logs.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/activity-logs.php), `school_logs`, `principal_logs`, etc.) were inspected:
- **Zero Plaintext Logging:** Log messages record actions (e.g., `Platform Administrator created: email@test`, `Manager password reset for School ID: 101`, `Student completed first-time profile verification`), but never record temporary or permanent passwords.

### 3.3 Zero Plaintext in URLs or Query Strings
- Authentication, password change, and profile verification routes use pure HTTP `POST` with bodies encoded via `application/x-www-form-urlencoded`.
- No sensitive credentials or session tokens are exposed in HTTP `GET` query parameters.

### 3.4 One-Time Session Flash Destruction
Temporary credentials shown to provisioning administrators are stored in `$_SESSION` and wiped immediately upon first render:
- `admin/schools.php`: `unset($_SESSION['new_school_credentials']);`
- `school/staff.php`: `unset($_SESSION['new_staff_credentials']);`
- `school/teachers.php`: `unset($_SESSION['new_teacher_credentials']);`
- `principal/teachers.php`: `unset($_SESSION['new_teacher_credentials']);`
- `school/admissions.php`: `unset($_SESSION['new_student_credentials']);`
- `principal/admissions.php`: `unset($_SESSION['new_student_credentials']);`

**Verification:** Browser refresh (`F5` or `Page.reload`) in automated CDP testing confirms the credential handover modal displays empty states or is suppressed entirely, preventing replay attacks.

---

## 4. State Machine & Enforcement Middleware Audit

### 4.1 Onboarding State Machine Logic
The onboarding lifecycle is driven by two database columns: `must_change_password` (TINYINT) and `password_changed_at` (DATETIME).

```
[State 0: Account Provisioned]
  - must_change_password = 1
  - password_changed_at  = NULL
        │
        ▼ (User logs in with temporary password)
[State 1: Mandatory Password Setup]
  - Endpoint: change-password.php
  - Intercepts all dashboard and operational routes
        │
        ▼ (User submits valid new password >= 8 chars)
[State 2: Profile Verification]
  - Endpoint: onboarding-verify.php
  - must_change_password = 1
  - password_changed_at  = NOW()
        │
        ▼ (User verifies particulars & checks mandatory acknowledgment)
[State 3: Onboarding Complete]
  - Endpoint: index.php (Dashboard Unlocked)
  - must_change_password = 0
  - password_changed_at  = NOW()
```

### 4.2 Middleware Enforcement Verification
The core security guard is implemented in [config/auth_service.php](file:///F:/Developer%20Abhishek/Website/sanskaar/config/auth_service.php#L196) and invoked by portal database includes:
- [admin/includes/db.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/includes/db.php#L65) (`admin_auth_check()`)
- [school/includes/db.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/includes/db.php#L35) (`require_school_manager()`)
- [principal/includes/db.php](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/includes/db.php#L35) (`require_principal()`)
- [accountant/includes/db.php](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/includes/db.php#L35) (`require_accountant()`)
- [teacher/includes/db.php](file:///F:/Developer%20Abhishek/Website/sanskaar/teacher/includes/db.php#L35) (`require_teacher()`)
- [student/includes/db.php](file:///F:/Developer%20Abhishek/Website/sanskaar/student/includes/db.php#L35) (`require_student()`)

#### Direct URL Bypass Tests
| Attempted Bypass | User State | Expected Result | Actual Real Browser / CDP Result | Verdict |
| :--- | :--- | :--- | :--- | :--- |
| `GET /admin/index.php` | State 1 (`must_change_password=1`, `password_changed_at=NULL`) | Redirect to `change-password.php` | 302 Redirect to `/admin/change-password.php` | **PASS** |
| `GET /admin/onboarding-verify.php` | State 1 (`password_changed_at=NULL`) | Redirect to `change-password.php` | 302 Redirect to `/admin/change-password.php` | **PASS** |
| `GET /principal/teachers.php` | State 1 | Redirect to `change-password.php` | 302 Redirect to `/principal/change-password.php` | **PASS** |
| `GET /accountant/fee-collection.php` | State 2 (`password_changed_at!=NULL`) | Redirect to `onboarding-verify.php` | 302 Redirect to `/accountant/onboarding-verify.php` | **PASS** |
| `GET /student/fees.php` | State 2 | Redirect to `onboarding-verify.php` | 302 Redirect to `/student/onboarding-verify.php` | **PASS** |
| `GET /teacher/marks-entry.php` | State 1 | Redirect to `change-password.php` | 302 Redirect to `/teacher/change-password.php` | **PASS** |
| `POST /admin/onboarding-verify.php` | State 1 | Blocked / Redirect to `change-password.php` | 302 Redirect to `change-password.php` | **PASS** |

### 4.3 Browser Interruption & Session Resilience
- If a user terminates their browser session after changing their password (State 2) but before completing profile verification, re-authenticating with their new password immediately redirects to `onboarding-verify.php`.
- The database columns remain the sole authoritative source of truth.

---

## 5. Security Summary & Audit Verdict

| Security Domain | Status | Key Evidence / Rationale |
| :--- | :--- | :--- |
| **Authentication Enforcement** | **PASS** | Multi-factor role guards intercept unauthorized requests across all 6 portals. |
| **State Machine Integrity** | **PASS** | Rigid 4-step sequence cannot be bypassed via direct GET, POST, or AJAX requests. |
| **Credential Storage** | **PASS** | 100% BCRYPT password hashing; zero plaintext in DB, logs, or URLs. |
| **Session Security** | **PASS** | Session regeneration on login; one-time flash credentials destroyed immediately. |
| **Randomness & Entropy** | **CONDITIONAL** | PRNG `rand(100, 999)` used in all 9 routes; entropy varies between 33.8 and 41.8 bits. |
| **Hardcoded Fallbacks** | **CONDITIONAL** | `TempPass@123` present in `admin/schools.php` line 453 requires refactoring. |

**Audit Verdict:** **CONDITIONAL PASS** (Pending management sign-off on Findings 1, 2, and 3).
