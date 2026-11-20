# Sanskaar ERP v2.1 — First-Time Account Onboarding System Architecture & Lifecycle Audit

**Document Reference:** `FIRST_TIME_ONBOARDING_AUDIT.md`  
**Execution Date:** November 20, 2026  
**Auditor:** AI Quality Assurance & Systems Architect  
**Project Path:** `F:\Developer Abhishek\Website\sanskaar\`  
**Target Environment:** Isolated Test Environment (`http://127.0.0.1:8088` backed by `sanskaar_test_db`)  
**Production Protection Status:** `sanskaar_db` (Untouched, Pristine), `school/staff.php` (Frozen, Untouched)  
**Governing Standard:** Karpathy Guidelines (`C:\Users\kkuma\.agents\skills\karpathy-guidelines\SKILL.md`)

---

## 1. Executive Summary & Purpose

The purpose of this audit is to thoroughly analyze Sanskaar ERP v2.1's authentication architecture, role-specific database schemas, existing account provisioning handlers, password change workflows, and session authorization gates across all six login-enabled roles.

This audit establishes the baseline required to implement an end-to-end, role-based, secure First-Time Account Onboarding System without modifying the production database (`sanskaar_db`), without modifying the frozen core file (`school/staff.php`), without modifying the deferred executive salary approval logic, and without introducing unnecessary abstractions or breaking existing working functionality.

### The Required 7-Stage Account Lifecycle
```
[1. Provisioning] ---> [2. Initial Credentials] ---> [3. First Login] ---> [4. Forced Password Setup]
         |
         v
[5. Profile Verification] ---> [6. Onboarding Completion] ---> [7. Normal Dashboard Access]
```

---

## 2. Six Login-Enabled Roles & Database Schema Analysis

In strict compliance with Sanskaar ERP v2 Architecture:
- Every role authenticates using its own dedicated role-specific table.
- A generic `users` table does NOT exist and must NEVER be introduced.
- Support staff and clerks (`staff` table) do NOT receive portal login accounts.
- Parents and guardians do NOT receive separate login accounts (guardian info is attached to student records).

| Role # | Role Name | Portal Root | Primary Database Table | Login Identifier Types | Must-Change Column | Password Changed Column | Last Login Column | Status Column |
| :---: | :--- | :--- | :--- | :--- | :---: | :---: | :---: | :---: |
| **1** | Super Admin | `/admin/` | `admin` | Email, Login ID, Username | `must_change_password` (tinyint) | `password_changed_at` (datetime) | `last_login_at` (datetime) | `status` (varchar) |
| **2** | School Manager | `/school/` | `managers` | Email, Login ID, Employee Code + School Code | `must_change_password` (tinyint) | `password_changed_at` (datetime) | `last_login_at` (datetime) | `status` (enum) |
| **3** | Principal | `/principal/` | `principals` | Email, Login ID, Employee Code + School Code | `must_change_password` (tinyint) | `password_changed_at` (datetime) | `last_login_at` (datetime) | `status` (enum) |
| **4** | Accountant | `/accountant/` | `accountants` | Email, Login ID, Employee Code + School Code | `must_change_password` (tinyint) | `password_changed_at` (datetime) | `last_login_at` (datetime) | `status` (enum) |
| **5** | Teacher | `/teacher/` | `teachers` | Email, Login ID, Employee Code + School Code | `must_change_password` (tinyint) | `password_changed_at` (datetime) | `last_login_at` (datetime) | `status` (enum) |
| **6** | Student | `/student/` | `students` | Admission No, Student Code, Email + School Code | `must_change_password` (tinyint) | `password_changed_at` (datetime) | `last_login_at` (datetime) | `status` (enum) |

### Detailed Column-Level Verification

All six tables already contain the essential lifecycle columns:
1. `password_hash` (`VARCHAR(255)`) — Bcrypt hash (`$2y$10$...`).
2. `must_change_password` (`TINYINT(1)`) — Default `1` for new accounts, `0` once onboarding is complete.
3. `password_changed_at` (`DATETIME` / `TIMESTAMP`) — Tracks timestamp of password updates.
4. `last_login_at` (`DATETIME`) — Touched on each successful authentication via `sanskaar_v2_touch_login()`.
5. `status` — Account operational status (`ACTIVE`, `INACTIVE`, `SUSPENDED`).

---

## 3. Account Provisioning Authority & Implementation Map

| Role | Target Portal | Account Provisioning Authority | Provisioning Route | Atomic Handover Mechanism |
| :--- | :--- | :--- | :--- | :--- |
| **Super Admin** | `/admin/` | Authorized System Bootstrap / Existing Super Admin | `/admin/users.php` (`action=create`) | One-time session flash: `$_SESSION['created_admin_credential']` |
| **School Manager** | `/school/` | Super Admin (during School Onboarding) | `/admin/schools.php` (`action=create`) | One-time session flash: `$_SESSION['new_school_credentials']` |
| **Principal** | `/principal/` | Authorized School Manager | `/school/staff.php` (`role=Principal`) | One-time session flash: `$_SESSION['new_staff_credentials']` |
| **Accountant** | `/accountant/` | Authorized School Manager | `/school/staff.php` (`role=Accountant`) | One-time session flash: `$_SESSION['new_staff_credentials']` |
| **Teacher** | `/teacher/` | Authorized School Manager / Principal | `/school/teachers.php`, `/principal/teachers.php` | One-time session flash: `$_SESSION['new_teacher_credentials']` |
| **Student** | `/student/` | Authorized School Manager / Principal | `/school/admissions.php`, `/principal/admissions.php` | One-time session flash: `$_SESSION['new_student_credentials']` |

### Audit Findings on Provisioning Handlers:

1. **`admin/users.php` (Super Admin Provisioning):**
   - Correctly generates unpredictable temporary password: `'Adm!' . bin2hex(random_bytes(4)) . '#' . rand(100, 999)`.
   - Hashes using `password_hash(..., PASSWORD_DEFAULT)`.
   - Sets `must_change_password = 1`.
   - Stores one-time credential flash for manual handover.
   - Logs security audit event to `activity_logs`.
2. **`admin/schools.php` (School & School Manager Provisioning):**
   - Atomically provisions school record, initial School Manager (`managers` table), and baseline settings in a single transaction with rollback on failure.
   - Generates unpredictable temporary password: `'Mgr!' . bin2hex(random_bytes(4)) . '#' . rand(100, 999)`.
   - Sets `must_change_password = 1`.
   - Stores one-time credential flash for manual handover.
3. **`school/staff.php` (Principal & Accountant Provisioning — Protected File):**
   - Correctly provisions Principal into `principals` with `'Prn!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999)`.
   - Correctly provisions Accountant into `accountants` with `'Acc!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999)`.
   - Sets `must_change_password = 1`.
   - Stores one-time credential flash in `$_SESSION['new_staff_credentials']`.
   - Strictly denies login accounts to Support Staff and Clerks (`no_login = true`).
   - **Protection Status:** This file is working correctly and must remain completely unmodified.
4. **`school/teachers.php` & `principal/teachers.php` (Teacher Provisioning):**
   - Correctly provisions Teacher into `teachers` table with `'Tch!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999)`.
   - Sets `must_change_password = 1`.
   - Stores one-time credential flash in `$_SESSION['new_teacher_credentials']`.
5. **`school/admissions.php` & `principal/admissions.php` (Student Provisioning):**
   - `school/admissions.php` generates student code, hashes temporary password `'Stu!' . bin2hex(...)`, sets `must_change_password = 1`, and stores `$_SESSION['new_student_credentials']`.
   - **Identified Gap in `principal/admissions.php`:** Student admissions created through the Principal's admission desk did not generate a temporary password or set `must_change_password = 1`. This must be surgically aligned with `school/admissions.php`.

---

## 4. Current Authentication & Authorization Architecture

### 4.1 Login Handlers (`/login.php` across all 6 portals)
All six login controllers utilize the centralized authentication engine:
- `require_once __DIR__ . '/../config/auth_security.php';`
- CSRF validation with `sanskaar_verify_csrf()`.
- In-session rate limiting / throttling with `sanskaar_throttle_check($portal)`.
- Multi-identifier authentication with `sanskaar_v2_authenticate($pdo, $role, $identifier, $password, $schoolCode)`.
- Session establishment with `sanskaar_v2_establish_session($role, $user)`.
- Timestamp tracking with `sanskaar_v2_touch_login($pdo, $role, $userId)`.

### 4.2 Current First-Login Redirection Logic
In all six login controllers:
```php
if (!empty($_SESSION['must_change_password'])) {
    header("Location: change-password.php");
} else {
    header("Location: index.php");
}
exit;
```
If `must_change_password = 1`, the user is immediately redirected to `change-password.php`.

### 4.3 Current Route Protection Middleware (`auth_check()`)
In `admin/includes/db.php`, `school/includes/db.php`, `principal/includes/db.php`, `accountant/includes/db.php`, `teacher/includes/db.php`, and `student/includes/db.php`:
```php
if (!empty($_SESSION['must_change_password']) 
    && basename($_SERVER['PHP_SELF']) !== 'change-password.php' 
    && basename($_SERVER['PHP_SELF']) !== 'logout.php') {
    header("Location: change-password.php");
    exit;
}
```
**Protection Strength:** Excellent. Any attempt to access protected portal pages (`index.php`, `teachers.php`, `vouchers.php`, `marks-entry.php`, `fees.php`, etc.) via GET, POST, or AJAX is immediately intercepted by `auth_check()` and redirected to `change-password.php`.

---

## 5. Architectural Gap Analysis for First-Time Onboarding

While the initial password setup mechanism works, there are specific architectural gaps preventing a complete 7-stage onboarding experience:

| Area | Current Implementation | Required Target State | Severity / Gap Description |
| :--- | :--- | :--- | :--- |
| **Password Setup Completion** | `change-password.php` immediately sets `must_change_password = 0` and redirects to `index.php`. | `change-password.php` must record `password_changed_at = NOW()`, maintain onboarding lock, and redirect to Profile Verification (`onboarding-verify.php`). | **Major Functional Gap:** Profile verification step is completely bypassed. |
| **Profile Verification Screen** | No role-specific profile verification view exists in any portal. | Create a dedicated, consistent, responsive `onboarding-verify.php` in each of the 6 portals presenting the role-specific verification checklist. | **Missing Requirement:** Roles cannot verify their identity, institutional details, and academic assignments before gaining dashboard access. |
| **Onboarding State Distinctions** | State relies solely on binary `must_change_password` (0 or 1). | System must distinguish: (1) Account Created, (2) Initial Credentials Issued, (3) First Login, (4) Password Changed, (5) Profile Verified, (6) Onboarding Complete. | **State Modeling Gap:** Reusable through existing columns (`must_change_password` + `password_changed_at` + session state + audit logs) without schema alteration. |
| **Principal Student Admission** | `principal/admissions.php` creates student without temporary password. | Align `principal/admissions.php` with `school/admissions.php` to generate unique random initial credentials, set `must_change_password = 1`, and display one-time handover flash. | **Provisioning Gap:** Students admitted via Principal desk lacked login capability. |
| **Progress Stepper UI** | Only an alert banner is shown on `change-password.php`. | Implement a clean 4-step progress stepper: *1. Account Activated* $\rightarrow$ *2. Password Setup* $\rightarrow$ *3. Profile Verification* $\rightarrow$ *4. Onboarding Complete*. | **UX Requirement:** Clear visual progress for users with limited technical knowledge. |

---

## 6. Zero-Migration Onboarding State Machine Design

In accordance with Section 6 and Section 11 of the user mandate:
- **No production database migrations may be run.**
- **No unnecessary tables or duplicate account lifecycle fields may be created.**
- **Prefer existing fields and mechanisms.**

### Elegant State Machine Using Existing Schema Fields:

We can model all six account lifecycle states using existing columns: `created_at`, `last_login_at`, `must_change_password`, and `password_changed_at`:

```
+-----------------------------------+-------------------------------------------------------------+
| Lifecycle State                   | Database & Session Condition Check                          |
+-----------------------------------+-------------------------------------------------------------+
| 1. Account Created                | Row exists in role table (`created_at` IS NOT NULL)         |
| 2. Initial Credentials Issued     | `must_change_password = 1` AND `password_changed_at IS NULL`|
| 3. First Login Completed          | `last_login_at` touched to `NOW()` during login             |
| 4. Password Changed               | `password_changed_at` updated to `NOW()`; lock maintained   |
| 5. Profile Verification Completed | User verifies profile on `onboarding-verify.php`            |
| 6. Onboarding Completed           | `must_change_password` set to `0`; audit event recorded     |
| 7. Dashboard Access Granted       | `must_change_password = 0`; all routes unlocked             |
+-----------------------------------+-------------------------------------------------------------+
```

### Persistence and Browser Resiliency:
1. **Initial Login:** User logs in with temporary credentials. `must_change_password = 1` and `password_changed_at IS NULL` $\rightarrow$ `auth_check()` forces user to `change-password.php`.
2. **Password Setup Completed:** User updates password. `password_changed_at = NOW()`, but `must_change_password` remains `1` in the database! `$_SESSION['onboarding_step'] = 'verify_profile'` is set. User is redirected to `onboarding-verify.php`.
3. **Resilience Test (Browser Crash / Disconnect):** If the user closes their browser before verifying profile and logs in again with their new password:
   - System sees `must_change_password = 1` AND `password_changed_at IS NOT NULL`.
   - System recognizes password was already changed, but profile verification is incomplete!
   - System immediately redirects the user to `onboarding-verify.php` (not `change-password.php`)!
4. **Onboarding Completed:** On `onboarding-verify.php`, user reviews and confirms their profile. Database executes:
   ```sql
   UPDATE {role_table} SET must_change_password = 0, updated_at = NOW() WHERE id = ?
   ```
   Audit log is written: `"User completed first-time onboarding and profile verification"`.
   `$_SESSION['must_change_password'] = 0` is cleared. User is redirected to `index.php`.
5. **Subsequent Regular Logins:** `must_change_password = 0` $\rightarrow$ User goes directly to dashboard!
6. **Voluntary Future Password Changes:** When an existing user (`must_change_password = 0`) visits `change-password.php` later, the system detects it is a voluntary change and redirects back to their profile/dashboard without forcing profile re-verification!

---

## 7. Role-Specific Profile Verification Specification

| Role | Verification Screen URL | Verified / Immutable Institutional Fields (Read-Only) | Editable Personal Contact Fields (Validated) | Mandatory Checks & Acknowledgments |
| :--- | :--- | :--- | :--- | :--- |
| **Super Admin** | `/admin/onboarding-verify.php` | System Role (`Platform_Admin`), Platform Identifier | Full Name, Official Contact Email | Review system administrator security obligations |
| **School Manager** | `/school/onboarding-verify.php` | School Name, School Code, Board Affiliation, Address, Currency | Personal Name, Manager Phone, Contact Email | Review assigned school settings and institutional profile |
| **Principal** | `/principal/onboarding-verify.php` | Assigned School, Designation (`Principal`), Staff Code | Full Name, Contact Phone, Official Email | Review academic leadership responsibilities & faculty overview |
| **Accountant** | `/accountant/onboarding-verify.php` | Assigned School, Designation (`Accountant`), Staff Code | Full Name, Contact Phone, Official Email | Review bursar permissions & dual-control separation of duties |
| **Teacher** | `/teacher/onboarding-verify.php` | Staff Code, Designation, Assigned Classes & CDC Subjects | Full Name, Contact Phone, Personal Email | Confirm assigned teaching schedule & classroom allocations |
| **Student** | `/student/onboarding-verify.php` | Student Code, Admission No, Roll No, Class, Section, Guardian Name | Personal Emergency Phone, Student Email | Verify enrollment particulars & emergency contact information |

---

## 8. Implementation Plan & Protected Boundaries

### Files to be Created:
1. `admin/onboarding-verify.php`
2. `school/onboarding-verify.php`
3. `principal/onboarding-verify.php`
4. `accountant/onboarding-verify.php`
5. `teacher/onboarding-verify.php`
6. `student/onboarding-verify.php`

### Files to be Surgically Updated:
1. `config/auth_service.php` — Add helper functions `sanskaar_v2_record_password_step()` and `sanskaar_v2_complete_onboarding()`.
2. Six `change-password.php` files — Update post-password-change redirect to target `onboarding-verify.php` when in onboarding flow.
3. Six portal `auth_check()` middleware functions in `includes/db.php` — Allow access to `onboarding-verify.php` during onboarding and route appropriately based on `password_changed_at`.
4. `principal/admissions.php` — Generate secure temporary student credentials with `must_change_password = 1` matching `school/admissions.php`.

### Strictly Protected Assets (Zero Touch):
- `sanskaar_db` (Production database — 100% untouched)
- `school/staff.php` (Core staff file — 100% untouched)
- `principal/financial-approvals.php` (Executive salary approval — policy remains deferred)
- Apache configuration (`sanskaar.local` port 80/443 — untouched)

---

## 9. Audit Conclusion & Approval

The architecture audit proves that Sanskaar ERP v2.1 possesses all required database columns and security primitives to implement the complete 7-stage First-Time Account Onboarding System cleanly, surgically, and without any production schema modifications.

Proceeding directly to surgical implementation and isolated test bed verification.
