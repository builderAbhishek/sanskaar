# SANSKAAR ERP — SCHOOL MANAGER PORTAL BUG REGISTER & REGRESSION VERIFICATION REPORT

**Project:** Sanskaar ERP  
**Target Environment:** Windows 11 + XAMPP + Apache 2.4 + PHP 8.2+ + MySQL 8.0  
**Testing Tool:** Antigravity Real Webview Browser Agent  
**Audit Date:** 2026-11-19  
**Status:** **ALL 6 DEFECTS RESOLVED & REGRESSION VERIFIED (100% PASS RATE)**

---

## 1. Master Defect Resolution Summary

| Bug ID | Page / Endpoint | Original Issue | Severity | Fix Summary & Line Changes | Regression Status | Before Screenshot | After Screenshot |
| :---: | :--- | :--- | :---: | :--- | :---: | :--- | :--- |
| **BUG-01** | `school/teachers.php` | Column `basic_salary` not found in `teachers` table (HTTP 500 Fatal Crash) | **HIGH** | Removed `basic_salary` from `INSERT` (lines 48-51) and replaced `basic_salary as salary` with correlated `staff_salaries` subquery (lines 121-127). | **VERIFIED & PASSED** ✅ (HTTP 200) | [`step_13_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_13_shot_1.png) | [`step_60_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_60_shot_1.png) |
| **BUG-02** | `school/salary.php` | SQL syntax error near `WHERE school_id = ?` (HTTP 500 Fatal Crash) | **HIGH** | Initialized `$empUnionSql` globally (lines 12-38) for both `GET` and `POST` requests; correlated salary queries across V2 role tables. | **VERIFIED & PASSED** ✅ (HTTP 200) | [`step_35_shot_2.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_35_shot_2.png) | [`step_62_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_62_shot_1.png) |
| **BUG-03** | `principal/index.php` | Cross-portal authorization leak (School Manager session accessed Principal console) | **HIGH** | In `principal/includes/db.php` lines 71-76, removed `School_Manager` from `$allowedRoles` and added strict role isolation lockout. | **VERIFIED & PASSED** ✅ (Blocked / Redirect) | [`step_44_shot_2.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_44_shot_2.png) | [`step_64_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_64_shot_1.png) |
| **BUG-04** | `school/profile.php` | Manager Profile page body blank / dropped out of viewport | **MEDIUM** | Removed premature duplicate closing tags `</main></div>` (former lines 242-243), allowing `includes/footer.php` to handle layout closing cleanly. | **VERIFIED & PASSED** ✅ (HTTP 200) | [`step_19_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_19_shot_1.png) | [`step_66_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_66_shot_1.png) |
| **BUG-05** | `school/index.php` | Dashboard banner displays hardcoded *"Kathmandu Valley Secondary School"* | **MEDIUM** | Replaced static header in lines 83-93 with dynamic query binding `$school['name']` (*Bhartiya Institute of Technology*) and `Code: NP-001`. | **VERIFIED & PASSED** ✅ (HTTP 200) | [`step_9_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_9_shot_1.png) | [`step_68_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_68_shot_1.png) |
| **BUG-06** | `school/school-profile.php` | Undefined array key and deprecated `htmlspecialchars()` PHP warnings | **LOW** | Added null-coalescing operators `?? ''` across all form inputs and header banners (lines 84-144). | **VERIFIED & PASSED** ✅ (HTTP 200) | [`step_17_shot_2.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_17_shot_2.png) | [`step_70_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_70_shot_1.png) |

---

## 2. In-Depth Defect & Remediation Details

### BUG-01: Teaching Faculty Roster Fatal Error (`school/teachers.php`)
- **Original Issue:** Page crashed with `PDOException: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'basic_salary' in 'field list' in school/teachers.php:121`.
- **Files & Lines Changed:** [`school/teachers.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/school/teachers.php), Lines 48-51, Lines 121-127, Lines 259-263.
- **Root Cause:** The query selected `basic_salary as salary` and inserted into column `basic_salary`. In the V2 schema, the `teachers` table does not contain a `basic_salary` column.
- **Applied Fix:**
  1. Removed `basic_salary` from `INSERT INTO teachers` statement.
  2. Replaced the `SELECT` column reference with a verified correlated subquery:
     ```sql
     (SELECT ss.basic_salary FROM staff_salaries ss WHERE ss.school_id = teachers.school_id AND ss.staff_id = teachers.id ORDER BY ss.id DESC LIMIT 1) as salary
     ```
  3. Conditioned monthly salary display to render only when valid salary records exist.
- **Real Browser Regression Outcome:** **PASSED (HTTP 200 OK)**. Page rendered cleanly with empty state and active "Add Faculty Member" button. Zero console or PHP errors.
- **Evidence Screenshots:**
  - Before Fix: [`test-artifacts/manager-portal/screenshots/step_13_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_13_shot_1.png)
  - After Fix: [`test-artifacts/manager-portal/screenshots/step_60_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_60_shot_1.png)

---

### BUG-02: Staff Payroll SQL Syntax Error on GET Request (`school/salary.php`)
- **Original Issue:** Page crashed with `PDOException: SQLSTATE[42000]: 1064 You have an error in your SQL syntax near 'WHERE school_id = ?' at line 64`.
- **Files & Lines Changed:** [`school/salary.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/school/salary.php), Lines 12-42.
- **Root Cause:** `$empUnionSql` was declared exclusively within the `if ($_SERVER['REQUEST_METHOD'] === 'POST')` condition block. On standard browser `GET` requests, `$empUnionSql` was empty, producing invalid SQL: `FROM () sm`.
- **Applied Fix:**
  1. Declared `$empUnionSql` globally at file level so it is initialized for both `GET` payroll register viewing and `POST` payroll disbursement.
  2. Verified column names against actual V2 schemas: `salary_amount` for `staff`, and correlated subqueries for `teachers`, `principals`, and `accountants`.
- **Real Browser Regression Outcome:** **PASSED (HTTP 200 OK)**. Page loaded cleanly on `GET`. Staff payroll register rendered employee rows, calculated allowances (15%), deductions (10%), net payable amounts, and status badges.
- **Evidence Screenshots:**
  - Before Fix: [`test-artifacts/manager-portal/screenshots/step_35_shot_2.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_35_shot_2.png)
  - After Fix: [`test-artifacts/manager-portal/screenshots/step_62_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_62_shot_1.png)

---

### BUG-03: Cross-Portal Privilege Leak into Principal Console (`principal/includes/db.php`)
- **Original Issue:** Authenticated School Manager sessions could navigate to `http://localhost/principal/index.php` and access the Principal's internal console without restriction.
- **Files & Lines Changed:** [`principal/includes/db.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/includes/db.php), Lines 70-76.
- **Root Cause:** `principal_auth_check()` had legacy fallback permissions: `$allowedRoles = ['Principal', 'School_Manager', 'Admin'];`.
- **Applied Fix:**
  Enforced strict role boundary:
  ```php
  $role = $_SESSION['staff_role'] ?? '';
  $isSuperAdmin = !empty($_SESSION['admin_id']);
  if ($role === 'School_Manager' || ($role !== 'Principal' && !$isSuperAdmin)) {
      header("Location: login.php?error=unauthorized");
      exit;
  }
  ```
- **Real Browser Regression Outcome:** **PASSED (BLOCKED / LOCKED OUT)**. Direct navigation to `http://localhost/principal/index.php` while logged in as Manager was immediately blocked and redirected to `http://localhost/principal/login.php?error=unauthorized`.
- **Evidence Screenshots:**
  - Before Fix: [`test-artifacts/manager-portal/screenshots/step_44_shot_2.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_44_shot_2.png)
  - After Fix: [`test-artifacts/manager-portal/screenshots/step_64_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_64_shot_1.png)

---

### BUG-04: Manager Profile Viewport Truncation (`school/profile.php`)
- **Original Issue:** Page loaded with title and footer, but central profile form was invisible (blank container).
- **Files & Lines Changed:** [`school/profile.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/school/profile.php), Lines 238-243.
- **Root Cause:** Premature closing tags `</main></div>` in `profile.php` right before including `includes/footer.php`, which contained its own `</main></div> <!-- End main-wrapper -->`.
- **Applied Fix:** Removed the duplicate closing tags from `school/profile.php`, allowing `includes/footer.php` to handle closing tags consistently.
- **Real Browser Regression Outcome:** **PASSED (HTTP 200 OK)**. Complete Manager Profile card, Official Identity form, and Password Update form render visibly with proper styling.
- **Evidence Screenshots:**
  - Before Fix: [`test-artifacts/manager-portal/screenshots/step_19_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_19_shot_1.png)
  - After Fix: [`test-artifacts/manager-portal/screenshots/step_66_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_66_shot_1.png)

---

### BUG-05: Hardcoded Institutional Identity on Manager Dashboard (`school/index.php`)
- **Original Issue:** Dashboard top banner displayed hardcoded *"Kathmandu Valley Secondary School • NEB: 27014"* instead of the authenticated school's identity.
- **Files & Lines Changed:** [`school/index.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/school/index.php), Lines 66-71, Lines 83-93.
- **Root Cause:** Static HTML placeholders were used in `index.php` instead of querying the authenticated school record.
- **Applied Fix:** Added query to fetch active school by `school_id`, dynamically rendering `$school['name']` and `$school['school_code']` with safe `htmlspecialchars()` escaping.
- **Real Browser Regression Outcome:** **PASSED (HTTP 200 OK)**. Top banner dynamically renders **"Bhartiya Institute of Technology"** and badge **"Code: NP-001"**.
- **Evidence Screenshots:**
  - Before Fix: [`test-artifacts/manager-portal/screenshots/step_9_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_9_shot_1.png)
  - After Fix: [`test-artifacts/manager-portal/screenshots/step_68_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_68_shot_1.png)

---

### BUG-06: PHP Undefined Array Key Notices in School Profile (`school/school-profile.php`)
- **Original Issue:** Page loaded with visible PHP warnings (`Warning: Undefined array key "nepali_name"` and `Deprecated: htmlspecialchars(): Passing null...`) on newly provisioned schools.
- **Files & Lines Changed:** [`school/school-profile.php`](file:///F:/Developer%20Abhishek/Website/sanskaar/school/school-profile.php), Lines 84-144.
- **Root Cause:** Form input `value` attributes and display blocks accessed nullable school record columns without null-coalescing fallbacks.
- **Applied Fix:** Applied `?? ''` null-coalescing operators to all school array lookups (`name`, `school_code`, `nepali_name`, `address`, `phone`, `email`, `principal_name`, `affiliation`).
- **Real Browser Regression Outcome:** **PASSED (HTTP 200 OK)**. Page loaded cleanly with **0 PHP warnings**, **0 undefined array key notices**, and **0 deprecation alerts**.
- **Evidence Screenshots:**
  - Before Fix: [`test-artifacts/manager-portal/screenshots/step_17_shot_2.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_17_shot_2.png)
  - After Fix: [`test-artifacts/manager-portal/screenshots/step_70_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_70_shot_1.png)

---

## 3. Pre-Fix Code Snapshot

All pre-fix versions of modified files are preserved in:
[`backups/code_backup_20261119_040844/`](file:///F:/Developer%20Abhishek/Website/sanskaar/backups/code_backup_20261119_040844/)
