# Sanskaar ERP v2.1 — First-Time Account Onboarding Implementation Report

**Document Reference:** `FIRST_TIME_ONBOARDING_IMPLEMENTATION_REPORT.md`  
**Date:** November 20, 2026  
**System Version:** Sanskaar ERP v2.1 Enterprise Edition  
**Compliance Standard:** Karpathy Architectural Principles (Simplicity First, Think Before Coding, Surgical Changes, Zero Unnecessary Abstraction)

---

## 1. Executive Summary

This report documents the architectural design, implementation, and verification of the **First-Time Account Onboarding System** across all six login-enabled roles in Sanskaar ERP v2.1:
1. **Super Admin** (`/admin/`)
2. **School Manager** (`/school/`)
3. **Principal** (`/principal/`)
4. **Accountant** (`/accountant/`)
5. **Teacher** (`/teacher/`)
6. **Student** (`/student/`)

The onboarding subsystem guides newly provisioned users through an enforced, sequential security journey:
$$\text{Account Provisioning} \longrightarrow \text{Initial Credentials Handover} \longrightarrow \text{First Login} \longrightarrow \text{Mandatory Password Setup} \longrightarrow \text{Profile Verification} \longrightarrow \text{Onboarding Completion} \longrightarrow \text{Dashboard Access}$$

---

## 2. Zero-Migration Architectural Design

In accordance with strict production safety directives and the Karpathy Guidelines, **zero schema migrations and zero table alterations were introduced**.

### State-Machine Implementation
The onboarding lifecycle leverages the existing database columns present across all six role tables (`must_change_password`, `password_changed_at`, `password_hash`, `updated_at`):

| Phase | `must_change_password` (DB) | `password_changed_at` (DB) | `$_SESSION['onboarding_step']` | User State | Permitted Pages |
| :--- | :---: | :---: | :---: | :--- | :--- |
| **New Account Provisioned** | `1` | `NULL` | N/A | Account awaiting initial login | Login page only |
| **First-Time Login** | `1` | `NULL` | `'password_setup'` | Step 2: Mandatory Password Setup | `change-password.php`, `logout.php` |
| **Password Rotated** | `1` | `NOT NULL` (Timestamp) | `'verify_profile'` | Step 3: Profile Verification | `onboarding-verify.php`, `change-password.php`, `logout.php` |
| **Profile Confirmed** | `0` | `NOT NULL` | Unset / Cleared | Step 4: Fully Onboarded | All authorized role routes (`index.php`, etc.) |

### Resilience to Mid-Journey Disconnects
If a user closes their browser or encounters a network drop after rotating their password but before acknowledging their profile, their database record retains `must_change_password = 1` and `password_changed_at = NOW()`. Upon their next login:
1. `sanskaar_v2_authenticate()` identifies that `password_changed_at` is populated.
2. It immediately initializes `$_SESSION['onboarding_step'] = 'verify_profile'`.
3. The user seamlessly resumes at Step 3 (Profile Verification) without having to change their password again or being locked out.

---

## 3. Inventory of Changes

### A. Core Architecture & Authentication Service
- **[config/auth_service.php](file:///f:/Developer%20Abhishek/Website/sanskaar/config/auth_service.php)**
  - Enhanced `sanskaar_v2_authenticate()` to query `password_changed_at` across all six roles and set initial `$_SESSION['onboarding_step']`.
  - Added `sanskaar_v2_step_password_update()`: persists new password hash, stamps `password_changed_at = NOW()`, preserves `must_change_password = 1`, and advances session to `'verify_profile'`.
  - Added `sanskaar_v2_complete_onboarding()`: sets `must_change_password = 0`, updates `updated_at = NOW()`, clears session onboarding flags, and regenerates the session ID.

### B. Authorization Middleware & Route Protection
- **[admin/includes/db.php](file:///f:/Developer%20Abhishek/Website/sanskaar/admin/includes/db.php)** (`admin_auth_check`)
- **[school/includes/db.php](file:///f:/Developer%20Abhishek/Website/sanskaar/school/includes/db.php)** (`school_auth_check`)
- **[principal/includes/db.php](file:///f:/Developer%20Abhishek/Website/sanskaar/principal/includes/db.php)** (`principal_auth_check`)
- **[accountant/includes/db.php](file:///f:/Developer%20Abhishek/Website/sanskaar/accountant/includes/db.php)** (`accountant_auth_check`)
- **[teacher/includes/db.php](file:///f:/Developer%20Abhishek/Website/sanskaar/teacher/includes/db.php)** (`teacher_auth_check`)
- **[student/includes/db.php](file:///f:/Developer%20Abhishek/Website/sanskaar/student/includes/db.php)** (`check_student_auth`)

*Middleware Enforcement Logic:*
- If `must_change_password = 1`:
  - If `onboarding_step === 'password_setup'`: Any request not targeting `change-password.php` or `logout.php` is redirected to `change-password.php`.
  - If `onboarding_step === 'verify_profile'`: Any request not targeting `onboarding-verify.php`, `change-password.php`, or `logout.php` is redirected to `onboarding-verify.php`.
- Blocks direct GET, POST, or AJAX tampering with dashboards, directories, or financial forms.

### C. First-Login Routing in Authentication Controllers
- **[admin/login.php](file:///f:/Developer%20Abhishek/Website/sanskaar/admin/login.php)**
- **[school/login.php](file:///f:/Developer%20Abhishek/Website/sanskaar/school/login.php)**
- **[principal/login.php](file:///f:/Developer%20Abhishek/Website/sanskaar/principal/login.php)**
- **[accountant/login.php](file:///f:/Developer%20Abhishek/Website/sanskaar/accountant/login.php)**
- **[teacher/login.php](file:///f:/Developer%20Abhishek/Website/sanskaar/teacher/login.php)**
- **[student/login.php](file:///f:/Developer%20Abhishek/Website/sanskaar/student/login.php)**
  - Detects `must_change_password = 1` and routes immediately to the pending onboarding step (`change-password.php` or `onboarding-verify.php`).

### D. Step 2: Password Setup Controllers & Responsive Stepper UI
- **[admin/change-password.php](file:///f:/Developer%20Abhishek/Website/sanskaar/admin/change-password.php)**
- **[school/change-password.php](file:///f:/Developer%20Abhishek/Website/sanskaar/school/change-password.php)**
- **[principal/change-password.php](file:///f:/Developer%20Abhishek/Website/sanskaar/principal/change-password.php)**
- **[accountant/change-password.php](file:///f:/Developer%20Abhishek/Website/sanskaar/accountant/change-password.php)**
- **[teacher/change-password.php](file:///f:/Developer%20Abhishek/Website/sanskaar/teacher/change-password.php)**
- **[student/change-password.php](file:///f:/Developer%20Abhishek/Website/sanskaar/student/change-password.php)**
  - In first-login mode (`$isMustChange`): renders a 4-step responsive stepper (*1. Activated $\rightarrow$ 2. Password Setup $\rightarrow$ 3. Profile Verification $\rightarrow$ 4. Complete*).
  - Validates current password, enforces minimum 8 characters, rejects password reuse, and requires confirmation match.
  - In voluntary change mode: hides onboarding stepper and provides a "Cancel & Return" link to dashboard.

### E. Step 3: Role-Specific Profile Verification Pages (Newly Created)
- **[admin/onboarding-verify.php](file:///f:/Developer%20Abhishek/Website/sanskaar/admin/onboarding-verify.php)**
- **[school/onboarding-verify.php](file:///f:/Developer%20Abhishek/Website/sanskaar/school/onboarding-verify.php)**
- **[principal/onboarding-verify.php](file:///f:/Developer%20Abhishek/Website/sanskaar/principal/onboarding-verify.php)**
- **[accountant/onboarding-verify.php](file:///f:/Developer%20Abhishek/Website/sanskaar/accountant/onboarding-verify.php)**
- **[teacher/onboarding-verify.php](file:///f:/Developer%20Abhishek/Website/sanskaar/teacher/onboarding-verify.php)**
- **[student/onboarding-verify.php](file:///f:/Developer%20Abhishek/Website/sanskaar/student/onboarding-verify.php)**
  - Presents read-only institutional/academic bindings (school name, role, employee/student code, class/subject assignments).
  - Allows verified updates to permissible contact info (name, phone, emergency email).
  - Enforces mandatory role-specific governance acknowledgment before unlocking the account.

### F. Student Admission Credential Handover Alignment
- **[principal/admissions.php](file:///f:/Developer%20Abhishek/Website/sanskaar/principal/admissions.php)**: Aligned with School Manager admissions to generate secure random initial passwords with `must_change_password = 1` and store one-time flash credentials.
- **[principal/students.php](file:///f:/Developer%20Abhishek/Website/sanskaar/principal/students.php)**: Added one-time initial student credentials handover banner with one-click clipboard copy.

### G. Strict Preservation of Frozen Production Components
- **[school/staff.php](file:///f:/Developer%20Abhishek/Website/sanskaar/school/staff.php)**: 100% frozen and untouched (`git status --short school/staff.php` verified empty).
- **Production Database (`sanskaar_db`)**: Untouched. Contains exactly 1 active school (ID 7) and 1 manager staff record (`MGR-007`). Zero test mutations or synthetic records.

---

## 4. Reused vs. Newly Created Components

| Component | Status | Details |
| :--- | :--- | :--- |
| `config/auth_service.php` | Reused & Extended | Extended `sanskaar_v2_authenticate` with onboarding step tracking; added `sanskaar_v2_step_password_update` and `sanskaar_v2_complete_onboarding`. |
| `admin/change-password.php` | Reused & Hardened | Added onboarding stepper and multi-step redirection handoff. |
| `school/change-password.php` | Reused & Hardened | Aligned first-login flow with zero-migration state machine. |
| `principal/change-password.php` | Reused & Hardened | Added onboarding stepper and dual-mode voluntary/onboarding controls. |
| `accountant/change-password.php` | Reused & Hardened | Added onboarding stepper and bursar handover controls. |
| `teacher/change-password.php` | Reused & Hardened | Added onboarding stepper and faculty verification routing. |
| `student/change-password.php` | Reused & Hardened | Added onboarding stepper and student verification routing. |
| `admin/onboarding-verify.php` | **Newly Created** | Platform Administrator security obligations acknowledgment. |
| `school/onboarding-verify.php` | **Newly Created** | School Manager institutional governance verification. |
| `principal/onboarding-verify.php` | **Newly Created** | Principal academic leadership & examination integrity verification. |
| `accountant/onboarding-verify.php` | **Newly Created** | Accountant bursar separation of duties & dual-control verification. |
| `teacher/onboarding-verify.php` | **Newly Created** | Teacher subject allocations and faculty ethics verification. |
| `student/onboarding-verify.php` | **Newly Created** | Student particulars and guardian contact verification. |
| `principal/admissions.php` | Reused & Patched | Added CSPRNG initial password generation and one-time credential session handover. |
| `principal/students.php` | Reused & Patched | Added one-time credential display banner with clipboard copy. |

---

## 5. Executive Salary Self-Approval Note

As instructed by management:
> **Status:** `OPEN GOVERNANCE ISSUE — AWAITING MANAGEMENT DECISION`
- Neither Option A (School Manager approval requirement) nor Option B (Board/Trustee governance layer) has been implemented.
- Existing payroll authorization routines remain unaltered.
- No new columns, roles, or business rules were introduced for executive payroll approval.
