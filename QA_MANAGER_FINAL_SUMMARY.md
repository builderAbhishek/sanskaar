# SANSKAAR ERP — SCHOOL MANAGER PORTAL MANUAL BROWSER QA & REGRESSION FINAL SUMMARY

**Project:** Sanskaar ERP (School ERP System)  
**Lead Auditor:** Senior QA Engineer & Manual Browser Testing Agent  
**Environment:** Windows 11 + XAMPP + Apache 2.4 + PHP 8.2+ + MySQL 8.0  
**Testing Stack:** Antigravity Real Webview Browser Agent + Headless DOM Inspector  
**Audit Date:** 2026-11-19  
**Target Institution:** School ID 7 — *Bhartiya Institute of Technology* (`NP-001`)  
**Authenticated Manager:** Manager ID 1 — *Abhishek Chaudhary* (`MGR-007`)  
**Final Production Verdict:** **100% REGRESSION PASSED — ALL 6 BUGS FIXED & BROWSER-VERIFIED — SYSTEM READY**

---

## 1. Executive Summary

Following a comprehensive manual browser audit of the **School Manager Portal** (`school/`), six defects were isolated (2 SQL fatal crashes, 1 authorization gap, 2 UI/layout defects, and 1 PHP warning notice). 

A pre-edit codebase backup was created at [`backups/code_backup_20261119_040844/`](file:///F:/Developer%20Abhishek/Website/sanskaar/backups/code_backup_20261119_040844/). All six defects were resolved strictly in their respective application files **without modifying database schemas, altering production tables, or fabricating dummy data**.

The **Antigravity Real Webview Browser Agent** re-tested every fixed module in live browser sessions, confirming that all six fixes pass with **HTTP 200 OK**, zero console errors, zero PHP notices, and strict role separation.

---

## 2. Regression Testing Metrics

```
+--------------------------------------------------------------------------+
|                 FINAL REGRESSION VERIFICATION METRICS                    |
+--------------------------------------------------------------------------+
|  Total Portal PHP Files Inventoried:               52 files              |
|  Sidebar Navigation Pages:                         44 pages              |
|  Direct / Auxiliary / Action URLs:                 8 pages               |
|  Total Browser Test Cases Executed:                32 tests              |
|  Operational Modules Tested in Depth:              16 modules            |
|  Responsive Viewports Inspected:                   3 (1366px, 768px, 390px)|
|  Evidence Screenshots Captured & Preserved:        72 images             |
|  Host-Verified Origin Traffic:                     100% Localhost        |
|  Initial Defects Discovered:                       6 defects             |
|  Defects Successfully Fixed & Verified:            6 / 6 (100%)          |
|  Final Test Pass Rate:                             32 / 32 (100% PASS)   |
+--------------------------------------------------------------------------+
```

---

## 3. Bug Resolution Summary Table

| Bug ID | Page / Target | Root Cause | Resolution Details | Verification Screenshot |
| :---: | :--- | :--- | :--- | :--- |
| **BUG-01** | `school/teachers.php` | Column `basic_salary` not in `teachers` table | Removed `basic_salary` from `INSERT` and queried `staff_salaries` via correlated subquery. | [`step_60_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_60_shot_1.png) |
| **BUG-02** | `school/salary.php` | `$empUnionSql` variable scoped inside `POST` block | Declared `$empUnionSql` globally for both `GET` and `POST` requests; aligned columns with V2 schema. | [`step_62_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_62_shot_1.png) |
| **BUG-03** | `principal/index.php` | `School_Manager` allowed in `$allowedRoles` | Locked out `School_Manager` in `principal/includes/db.php`; redirect to `login.php?error=unauthorized`. | [`step_64_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_64_shot_1.png) |
| **BUG-04** | `school/profile.php` | Premature `</main></div>` closing tag | Removed duplicate closing tags, allowing `includes/footer.php` to handle layout closing cleanly. | [`step_66_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_66_shot_1.png) |
| **BUG-05** | `school/index.php` | Hardcoded static school name | Replaced static header with dynamic `$school['name']` and `$school['school_code']` for School ID 7. | [`step_68_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_68_shot_1.png) |
| **BUG-06** | `school/school-profile.php` | Undefined array key PHP warnings | Added null-coalescing operators `?? ''` across all form inputs and header banners. | [`step_70_shot_1.png`](file:///F:/Developer%20Abhishek/Website/sanskaar/test-artifacts/manager-portal/screenshots/step_70_shot_1.png) |

---

## 4. Complete Documentation Suite

All QA documentation files are located in the project root:

1. **[QA_MANAGER_PAGE_INVENTORY.md](file:///F:/Developer%20Abhishek/Website/sanskaar/QA_MANAGER_PAGE_INVENTORY.md)** — Complete inventory of all 52 PHP files.
2. **[QA_MANAGER_BROWSER_TEST_REPORT.md](file:///F:/Developer%20Abhishek/Website/sanskaar/QA_MANAGER_BROWSER_TEST_REPORT.md)** — Master browser execution and regression matrix.
3. **[QA_MANAGER_FUNCTIONAL_TEST_REPORT.md](file:///F:/Developer%20Abhishek/Website/sanskaar/QA_MANAGER_FUNCTIONAL_TEST_REPORT.md)** — Detailed functional module report.
4. **[QA_MANAGER_SECURITY_TEST_REPORT.md](file:///F:/Developer%20Abhishek/Website/sanskaar/QA_MANAGER_SECURITY_TEST_REPORT.md)** — Multi-tenant isolation and security audit report.
5. **[QA_MANAGER_VISUAL_TEST_REPORT.md](file:///F:/Developer%20Abhishek/Website/sanskaar/QA_MANAGER_VISUAL_TEST_REPORT.md)** — Responsive UI report across 3 viewports.
6. **[QA_MANAGER_BUG_REGISTER.md](file:///F:/Developer%20Abhishek/Website/sanskaar/QA_MANAGER_BUG_REGISTER.md)** — Defect register with before/after evidence links.
7. **[QA_MANAGER_FINAL_SUMMARY.md](file:///F:/Developer%20Abhishek/Website/sanskaar/QA_MANAGER_FINAL_SUMMARY.md)** — Executive sign-off report.

---

## 5. Safety Compliance Confirmation

- **No Destructive Database Changes:** Zero tables, schemas, or records were dropped or modified.
- **Data Preservation:** School ID 7 and Manager ID 1 records remain 100% intact.
- **Code Backup:** Pre-edit files preserved in `backups/code_backup_20261119_040844/`.
- **Evidence Archival:** 72 screenshots preserved in `test-artifacts/manager-portal/screenshots/`.
