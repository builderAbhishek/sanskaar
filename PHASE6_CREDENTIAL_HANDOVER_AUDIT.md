# Sanskaar ERP v2.1 — Phase 6: Credential Handover & Account Provisioning Audit

**Document:** `PHASE6_CREDENTIAL_HANDOVER_AUDIT.md`  
**Audit Date:** November 20, 2026  
**Auditor:** Independent QA & Security Auditor (Karpathy Engineering Guidelines)  
**Target Environment:** Isolated Test Environment (`http://127.0.0.1:8088`, Database: `sanskaar_test_db`)  
**Production Guardrail Status:** `sanskaar_db` verified untouched (1 school, 1 staff); [school/staff.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/staff.php) untouched.

---

## 1. Overview of Account Provisioning Routes

In Sanskaar ERP v2.1, accounts are provisioned exclusively through authorized administrative channels. Each role authenticates using its existing role-specific database table:
- Platform Admin $\rightarrow$ `admin`
- School Manager $\rightarrow$ `managers`
- Principal $\rightarrow$ `principals` (with synced legacy identity in `staff_members`)
- Accountant $\rightarrow$ `accountants` (with synced legacy identity in `staff_members`)
- Teacher $\rightarrow$ `teachers` (with synced legacy identity in `staff_members`)
- Student $\rightarrow$ `students`

The system does **NOT** use a generic `users` table, preserving strict role-based data isolation.

---

## 2. Comprehensive Audit of All Provisioning Endpoints

### 2.1 Route 1: Platform Super Admin Creation
- **File & Lines:** [admin/users.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/users.php#L30-L75)
- **Provisioning Authority:** Existing Platform Super Administrator (`admin_auth_check()`)
- **Credentials Generated:**
  - Login ID: Admin Email
  - Temporary Password: `'Adm!' . bin2hex(random_bytes(4)) . '#' . rand(100, 999)`
- **Transaction Safety:** Wrapped in `try/catch` with PDO transactions (`$pdo->beginTransaction()` / `$pdo->commit()`).
- **Initialization State:** `must_change_password = 1`, `password_changed_at = NULL`, `status = 'Active'`.
- **Handover Mechanism:** Stored in `$_SESSION['created_admin_credential']` and rendered once in an administrative modal. Immediately destroyed via `unset($_SESSION['created_admin_credential'])`.

### 2.2 Route 2: School Manager Creation (New School Registration)
- **File & Lines:** [admin/schools.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/schools.php#L125-L165)
- **Provisioning Authority:** Platform Super Administrator
- **Credentials Generated:**
  - School Code: System-assigned uppercase code (e.g., `KVSS-27014`)
  - Login ID: Manager Email
  - Temporary Password: `'Mgr!' . bin2hex(random_bytes(4)) . '#' . rand(100, 999)`
- **Transaction Safety:** Integrated into the school creation database transaction. On SQL failure, rollback preserves institutional integrity.
- **Initialization State:** `must_change_password = 1`, `password_changed_at = NULL`, `status = 'Active'`.
- **Handover Mechanism:** Stored in `$_SESSION['new_school_credentials']`, displayed in a prominent credential handover banner/modal, and cleared via `unset($_SESSION['new_school_credentials'])` upon first page display.

### 2.3 Route 3: School Manager Password Reset
- **File & Lines:** [admin/schools.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/schools.php#L440-L490)
- **Provisioning Authority:** Platform Super Administrator
- **Credentials Generated:**
  - Temporary Password: `'Mgr!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999)`
- **Transaction Safety:** Updates `managers` table by `school_id`.
- **Initialization State:** Sets `must_change_password = 1`, `password_changed_at = NULL`.
- **Handover Mechanism:** Stored in `$_SESSION['new_school_credentials']` and rendered once.
- **Security Finding (Finding 3):** Line 453 uses `$initialHash = password_hash('TempPass@123', PASSWORD_DEFAULT)` if the manager row was un-migrated. Requires remediation before production release.

### 2.4 Route 4: Principal & Accountant Creation
- **File & Lines:** [school/staff.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/staff.php#L50-L125)
- **Provisioning Authority:** Authorized School Manager (`require_school_manager()`)
- **Credentials Generated:**
  - School Code: Manager's active institutional code
  - Login ID: Generated Staff Code (e.g., `PRN-001`, `ACC-001`) or Email
  - Temporary Password: `'Prn!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999)` / `'Acc!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999)`
- **Transaction Safety:** Managed within transaction inserting into `principals`/`accountants` and syncing to `staff_members`.
- **Initialization State:** `must_change_password = 1`, `password_changed_at = NULL`.
- **Handover Mechanism:** Stored in `$_SESSION['new_staff_credentials']` with copy-to-clipboard button and cleared immediately.

### 2.5 Route 5: Principal & Accountant Password Reset
- **File & Lines:** [school/staff.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/staff.php#L190-L245)
- **Provisioning Authority:** Authorized School Manager
- **Credentials Generated:** Fresh temporary password with role prefix (`Prn!` or `Acc!`).
- **Initialization State:** Forces `must_change_password = 1` and resets `password_changed_at = NULL`, returning the user to State 1 on next login.

### 2.6 Route 6 & 7: Faculty / Teacher Creation & Reset
- **Files & Lines:** 
  - [school/teachers.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/teachers.php#L145-L195) (Manager Portal)
  - [principal/teachers.php](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/teachers.php#L145-L200) (Principal Portal)
- **Provisioning Authority:** School Manager or Principal
- **Credentials Generated:**
  - Login ID: Teacher Code (e.g., `TCH-101`) or Email
  - Temporary Password: `'Tch!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999)`
- **Initialization State:** `must_change_password = 1`, `password_changed_at = NULL`.
- **Handover Mechanism:** Flashed to `$_SESSION['new_teacher_credentials']`, presented in UI modal with full institutional instructions, and immediately unset.

### 2.7 Route 8 & 9: Student Enrollment & Admission
- **Files & Lines:**
  - [school/admissions.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/admissions.php#L150-L210) (Manager Portal)
  - [principal/admissions.php](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/admissions.php#L150-L210) (Principal Portal)
- **Provisioning Authority:** School Manager or Principal
- **Credentials Generated:**
  - School Code: Institutional Code
  - Login ID: Student Admission Number (e.g., `STU-101-01`)
  - Temporary Password: `'Stu!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999)`
- **Initialization State:** `must_change_password = 1`, `password_changed_at = NULL`.
- **Handover Mechanism:** Flashed to `$_SESSION['new_student_credentials']`, printable admission credential card, and immediately destroyed.

---

## 3. Separation of Non-Login Staff and Parent Access Policy

### 3.1 Strict Non-Login Policy for Support Staff & Clerks
A critical institutional rule mandates that Support Staff (Librarians, Drivers, Security, Maintenance) and Office Clerks must **never** receive login accounts.

**Code Verification in [school/staff.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/staff.php#L52):**
```php
// Enforce non-login roles: Only Principal and Accountant receive system credentials
$allowedLoginRoles = ['Principal', 'Accountant'];
if (!in_array($role, $allowedLoginRoles, true)) {
    // Inserts solely into staff_members without password_hash or credentials
    $stmt = $pdo->prepare("INSERT INTO staff_members (school_id, name, role, email, phone, salary, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'Active', NOW())");
    $stmt->execute([$schoolId, $name, $role, $email, $phone, $salary]);
    // NO credential session flash, NO password_hash generated
}
```
- **Audit Result:** Support Staff and Clerks are strictly recorded as payroll and human-resource entities without database authentication capability.

### 3.2 Student vs. Parent Login Architecture
- Sanskaar ERP v2.1 maintains student accounts strictly for student access (`students` table).
- Guardian/Parent contact information (Father Name, Mother Name, Guardian Phone, Email) is stored exclusively as metadata on the student record for notifications and emergency dispatch.
- Parents do **NOT** receive independent credentials or login sessions, preventing account duplication and authorization leaks.

---

## 4. One-Time Handover Security & Anti-Replay Verification

| Security Requirement | Implementation Detail | Automated Browser CDP Evidence | Status |
| :--- | :--- | :--- | :--- |
| **One-Time Visibility** | `unset($_SESSION[...])` immediately after HTML rendering | Page reload in Chrome displays empty state; modal does not reappear | **PASS** |
| **No URL Exposure** | All provisioning requests use HTTP POST | Network inspection confirms 0 credentials in request URLs or query strings | **PASS** |
| **No Database Plaintext** | `$tempPassHash = password_hash($tempPassword, PASSWORD_DEFAULT)` | Direct database inspection confirms 100% BCRYPT hashes; 0 plaintext | **PASS** |
| **No Log Plaintext** | Audit log messages use sanitized templates | Log inspection confirms zero sensitive credentials in `activity_logs` | **PASS** |
| **Transaction Rollback** | Database operations wrapped in PDO transactions | Failed insertions rollback completely without orphan credentials | **PASS** |

---

## 5. Summary Findings for Credential Handover

1. **Anti-Replay Mechanism:** Fully functional across all 9 routes. Credentials cannot be retrieved after initial session dismissal.
2. **Access Control:** All provisioning endpoints properly enforce role authorization middleware (`admin_auth_check`, `require_school_manager`, `require_principal`).
3. **Identified Risks:**
   - **Finding 1 & 2:** Use of `rand(100, 999)` for the numeric suffix across all 9 routes.
   - **Finding 3:** Hardcoded `'TempPass@123'` fallback string in `admin/schools.php` line 453.

**Audit Verdict:** **CONDITIONAL PASS** (Architecture is secure and anti-replay protected; code cleanup required for PRNG and fallback password).
