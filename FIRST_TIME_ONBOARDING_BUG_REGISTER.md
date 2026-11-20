# Sanskaar ERP v2.1 — First-Time Account Onboarding Bug & Observation Register

**Document Reference:** `FIRST_TIME_ONBOARDING_BUG_REGISTER.md`  
**Date:** November 20, 2026  
**System Version:** Sanskaar ERP v2.1 Enterprise Edition  
**Compliance Standard:** Karpathy Guidelines (Root Cause Analysis, Surgical Fixes, Comprehensive Regression Verification)

---

## 1. Register Overview

This document catalogues all defects, inconsistencies, and governance gaps discovered, analyzed, and remediated during the audit, implementation, and automated browser testing of the First-Time Account Onboarding System.

---

## 2. Remediated Defects & Improvements

### DEF-ONB-001: Missing Student Password Generation in Principal Admissions
- **Severity:** HIGH (Functional / Security)
- **Component:** `principal/admissions.php`
- **Symptom:** When a Principal enrolled a student through `principal/admissions.php`, the student record was inserted without generating an initial temporary password or setting `must_change_password = 1`. Consequently, the student was unable to log into the student portal.
- **Root Cause:** `principal/admissions.php` had not been updated when `school/admissions.php` implemented CSPRNG credential generation in earlier phases.
- **Remediation:** Surgically aligned `principal/admissions.php` with `school/admissions.php`:
  1. Generates unpredictable password via `'Stu!' . bin2hex(random_bytes(3)) . '@' . rand(100, 999)`.
  2. Stores `password_hash($initialPassword, PASSWORD_DEFAULT)`.
  3. Inserts with `must_change_password = 1`.
  4. Flashes credentials to `$_SESSION['new_student_credentials']` for one-time handover.
- **Status:** **RESOLVED & VERIFIED**

---

### DEF-ONB-002: Missing One-Time Credential Banner in Principal Student Directory
- **Severity:** MEDIUM (Usability / Operations)
- **Component:** `principal/students.php`
- **Symptom:** After admitting a student via the Principal portal, the Principal was redirected to `students.php` but no credential handover banner was displayed, preventing the Principal from communicating initial login credentials to the student or guardian.
- **Root Cause:** `principal/students.php` lacked the session flash reader for `new_student_credentials`.
- **Remediation:** Added the one-time amber credential alert card with a one-click "Copy Credentials" button and automatic session cleanup (`unset($_SESSION['new_student_credentials'])`).
- **Status:** **RESOLVED & VERIFIED**

---

### DEF-ONB-003: Legacy Hardcoded Redirection in Admin Header
- **Severity:** HIGH (Navigation / Workflow Blocker)
- **Component:** `admin/includes/header.php`
- **Symptom:** When a Super Admin completed Step 2 (Password Setup) and was redirected to `admin/onboarding-verify.php`, line 2 of `admin/includes/header.php` intercepted the request and redirected the administrator back to `change-password.php`.
- **Root Cause:** A legacy check in `header.php` permitted only `change-password.php` and `logout.php`, ignoring `onboarding-verify.php`.
- **Remediation:** Updated `admin/includes/header.php` to recognize `onboarding-verify.php` and check `onboarding_step` in harmony with `admin_auth_check()`.
- **Status:** **RESOLVED & VERIFIED**

---

### DEF-ONB-004: Granular Step Protection in Middleware
- **Severity:** HIGH (Security / Bypass Prevention)
- **Component:** `includes/db.php` across all six portals (`admin`, `school`, `principal`, `accountant`, `teacher`, `student`)
- **Symptom:** A user who had just logged in with a temporary password (`onboarding_step === 'password_setup'`) could manually type `/portal/onboarding-verify.php` into the browser URL and access Step 3 without rotating their password.
- **Root Cause:** The allowed route list in the middleware broadly allowed both `change-password.php` and `onboarding-verify.php` whenever `must_change_password = 1`, without checking the specific active sub-step.
- **Remediation:** Refactored middleware in all six `includes/db.php` files:
  - If `$pendingStep === 'password_setup'`: Only `change-password.php` and `logout.php` are allowed; any other URL redirects to `change-password.php`.
  - If `$pendingStep === 'verify_profile'`: Only `onboarding-verify.php`, `change-password.php`, and `logout.php` are allowed; any other URL redirects to `onboarding-verify.php`.
- **Status:** **RESOLVED & VERIFIED**

---

### DEF-ONB-005: PHP Fatal Error on Student Logout in Auth Check
- **Severity:** HIGH (Runtime Error)
- **Component:** `student/includes/db.php`
- **Symptom:** Accessing `logout.php` triggered `PHP Fatal error: A function with return type must return a value in student/includes/db.php`.
- **Root Cause:** `check_student_auth()` had a return type declaration of `: array`, but the early return on `logout.php` was written as bare `return;`.
- **Remediation:** Changed early exit on line 194 to `return [];`.
- **Status:** **RESOLVED & VERIFIED**

---

### DEF-ONB-006: Missing Voluntary Return Navigation in Change Password Form
- **Severity:** LOW (Usability / UX Polish)
- **Component:** `change-password.php` across all six portals
- **Symptom:** When an already-onboarded user navigated voluntarily to `change-password.php` to update their password from user profile settings, the only navigation option beside "Save" was "Sign Out", forcing users to log out if they changed their mind.
- **Root Cause:** The form footer was designed only for first-login mandatory mode without conditional branching on `$isMustChange`.
- **Remediation:** Added conditional rendering:
  - If `$isMustChange`: Renders "Sign Out" (exit).
  - If `!$isMustChange`: Renders "Cancel & Return" leading directly back to the dashboard (`index.php`).
- **Status:** **RESOLVED & VERIFIED**

---

## 3. Retained Governance Observation (Deferred by Management)

### GOV-001: Principal Self-Approval in Monthly Payroll Batch
- **Severity:** GOVERNANCE / POLICY DEFECT (Deferred)
- **Component:** `principal/financial-approvals.php`, `school/payroll.php`
- **Finding:** A Principal can review, authorize, and disburse a monthly institutional payroll batch that contains their own executive salary line item without requiring independent dual-authorization from the School Manager or School Board.
- **Management Instruction:**
  > Management has NOT approved either proposed executive salary policy (Option A or Option B).
  > Do not implement Option A or Option B. Do not modify payroll approval logic.
  > Document as: `OPEN GOVERNANCE ISSUE — AWAITING MANAGEMENT DECISION`.
- **Current Status:** **OPEN GOVERNANCE ISSUE — AWAITING MANAGEMENT DECISION** (Unaltered, awaiting executive directive).
