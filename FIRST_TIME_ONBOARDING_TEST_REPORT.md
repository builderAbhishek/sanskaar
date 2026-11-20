# Sanskaar ERP v2.1 — First-Time Account Onboarding Test Report

**Document Reference:** `FIRST_TIME_ONBOARDING_TEST_REPORT.md`  
**Date:** November 20, 2026  
**System Version:** Sanskaar ERP v2.1 Enterprise Edition  
**Test Harness:** Automated E2E PHP Test Suite + Headless Chrome DevTools Protocol (CDP)  
**Execution Status:** **133 / 133 PASSED (100% Success Rate)**  

---

## 1. Test Environment Specifications

All tests were executed within an isolated testing environment strictly separated from production:

- **Isolated Web Server:** PHP 8.3.17 Development Server running on `http://127.0.0.1:8088`
- **Isolated Test Database:** `sanskaar_test_db` (pre-loaded with synthetic multi-tenant test schools: `TEST-SCH-01` and `TEST-SCH-02`)
- **Production Server (Untouched):** Apache HTTP Server on port 80 serving `http://sanskaar.local`
- **Production Database (Untouched):** `sanskaar_db` (confirmed 1 school, 1 staff record, 0 synthetic records)
- **Headless Browser Runner:** Headless Google Chrome v133 communicating via native Node.js WebSocket DevTools Protocol (CDP)

---

## 2. Test Execution Summary

| Role Tested | Portal Route | Test Cases | Passed | Failed | Success Rate |
| :--- | :--- | :---: | :---: | :---: | :---: |
| **Super Admin** | `/admin/` | 22 | 22 | 0 | 100.0% |
| **School Manager** | `/school/` | 22 | 22 | 0 | 100.0% |
| **Principal** | `/principal/` | 22 | 22 | 0 | 100.0% |
| **Accountant** | `/accountant/` | 22 | 22 | 0 | 100.0% |
| **Teacher** | `/teacher/` | 22 | 22 | 0 | 100.0% |
| **Student** | `/student/` | 22 | 22 | 0 | 100.0% |
| **Production Safety Check** | `sanskaar_db` | 1 | 1 | 0 | 100.0% |
| **TOTAL** | **ALL PORTALS** | **133** | **133** | **0** | **100.0%** |

---

## 3. Detailed Test Results by Role

### A. Super Admin (`/admin/`) — 22 / 22 PASS
1. `[PASS]` Unauthenticated direct access to `change-password.php` redirects to `login.php` (HTTP 302).
2. `[PASS]` Unauthenticated direct access to `onboarding-verify.php` redirects to `login.php` (HTTP 302).
3. `[PASS]` First login with `must_change_password=1` redirects immediately to `change-password.php`.
4. `[PASS]` Direct access to platform dashboard (`index.php`) blocked during password setup (redirects to `change-password.php`).
5. `[PASS]` Direct access to secondary page (`schools.php`) blocked during password setup.
6. `[PASS]` Direct access to `onboarding-verify.php` blocked before password change (redirects to `change-password.php`).
7. `[PASS]` `change-password.php` renders 4-step onboarding stepper in first-login mode.
8. `[PASS]` Submitting incorrect current password triggers rejection error.
9. `[PASS]` Submitting short password (< 8 chars) triggers policy rejection.
10. `[PASS]` Password reuse rejection (new password matching current temporary password is blocked).
11. `[PASS]` Password confirmation mismatch triggers validation error.
12. `[PASS]` Successful password setup advances session to `onboarding-verify.php`.
13. `[PASS]` Database assertion after Step 2: new hash stored, `password_changed_at` recorded, `must_change_password` remains 1.
14. `[PASS]` Direct access to dashboard blocked during profile verification (redirects to `onboarding-verify.php`).
15. `[PASS]` `onboarding-verify.php` renders administrative checklist and security obligations form.
16. `[PASS]` Submitting profile verification without required acknowledgment checkbox is rejected.
17. `[PASS]` Successful profile verification completes onboarding and redirects to dashboard (`index.php`).
18. `[PASS]` Database assertion after Step 3: `must_change_password` updated to 0 in `admin` table.
19. `[PASS]` Post-onboarding full platform dashboard access granted (HTTP 200).
20. `[PASS]` Subsequent visit to `change-password.php` serves voluntary change form with "Cancel & Return" enabled.
21. `[PASS]` Re-login attempt with old temporary password is rejected.
22. `[PASS]` Re-login with new password succeeds and redirects directly to platform dashboard.

### B. School Manager (`/school/`) — 22 / 22 PASS
1. `[PASS]` Unauthenticated access to `change-password.php` redirects to `login.php`.
2. `[PASS]` Unauthenticated access to `onboarding-verify.php` redirects to `login.php`.
3. `[PASS]` First login with `must_change_password=1` redirects to `change-password.php`.
4. `[PASS]` Direct access to dashboard (`index.php`) blocked during password setup.
5. `[PASS]` Direct access to `teachers.php` blocked during password setup.
6. `[PASS]` Direct access to `onboarding-verify.php` blocked before password change.
7. `[PASS]` `change-password.php` renders 4-step onboarding stepper in first-login mode.
8. `[PASS]` Submitting incorrect current password triggers rejection error.
9. `[PASS]` Submitting short password (< 8 chars) triggers policy rejection.
10. `[PASS]` Password reuse rejection (cannot match current temporary password).
11. `[PASS]` Password confirmation mismatch triggers validation error.
12. `[PASS]` Successful password setup advances to `onboarding-verify.php`.
13. `[PASS]` DB state after password setup: new hash stored, `password_changed_at` recorded, `must_change_password` remains 1.
14. `[PASS]` Direct access to dashboard blocked during profile verification.
15. `[PASS]` `onboarding-verify.php` renders institutional checklist and governance acknowledgment.
16. `[PASS]` Submitting profile verification without required acknowledgment is rejected.
17. `[PASS]` Successful profile verification completes onboarding and redirects to dashboard (`index.php`).
18. `[PASS]` DB state after onboarding complete: `must_change_password` updated to 0 in `managers` table.
19. `[PASS]` Post-onboarding full dashboard access granted (HTTP 200).
20. `[PASS]` Subsequent visit to `change-password.php` serves voluntary change form.
21. `[PASS]` Re-login with old temporary password is rejected.
22. `[PASS]` Re-login with new password succeeds and redirects directly to institutional dashboard.

### C. Principal (`/principal/`) — 22 / 22 PASS
1. `[PASS]` Unauthenticated access to `change-password.php` redirects to `login.php`.
2. `[PASS]` Unauthenticated access to `onboarding-verify.php` redirects to `login.php`.
3. `[PASS]` First login with `must_change_password=1` redirects to `change-password.php`.
4. `[PASS]` Direct access to dashboard (`index.php`) blocked during password setup.
5. `[PASS]` Direct access to `teachers.php` blocked during password setup.
6. `[PASS]` Direct access to `onboarding-verify.php` blocked before password change.
7. `[PASS]` `change-password.php` renders 4-step onboarding stepper in first-login mode.
8. `[PASS]` Submitting incorrect current password triggers rejection error.
9. `[PASS]` Submitting short password (< 8 chars) triggers policy rejection.
10. `[PASS]` Password reuse rejection.
11. `[PASS]` Password confirmation mismatch triggers validation error.
12. `[PASS]` Successful password setup advances to `onboarding-verify.php`.
13. `[PASS]` DB state after password setup: new hash stored, `password_changed_at` recorded, `must_change_password` remains 1.
14. `[PASS]` Direct access to dashboard blocked during profile verification.
15. `[PASS]` `onboarding-verify.php` renders academic leadership checklist and curriculum ethics acknowledgment.
16. `[PASS]` Submitting profile verification without required acknowledgment is rejected.
17. `[PASS]` Successful profile verification completes onboarding and redirects to academic dashboard (`index.php`).
18. `[PASS]` DB state after onboarding complete: `must_change_password` updated to 0 in `principals` table.
19. `[PASS]` Post-onboarding full academic dashboard access granted (HTTP 200).
20. `[PASS]` Subsequent visit to `change-password.php` serves voluntary change form.
21. `[PASS]` Re-login with old temporary password is rejected.
22. `[PASS]` Re-login with new password succeeds and redirects directly to academic dashboard.

### D. Accountant (`/accountant/`) — 22 / 22 PASS
1. `[PASS]` Unauthenticated access to `change-password.php` redirects to `login.php`.
2. `[PASS]` Unauthenticated access to `onboarding-verify.php` redirects to `login.php`.
3. `[PASS]` First login with `must_change_password=1` redirects to `change-password.php`.
4. `[PASS]` Direct access to dashboard (`index.php`) blocked during password setup.
5. `[PASS]` Direct access to `pending-fees.php` blocked during password setup.
6. `[PASS]` Direct access to `onboarding-verify.php` blocked before password change.
7. `[PASS]` `change-password.php` renders 4-step onboarding stepper in first-login mode.
8. `[PASS]` Submitting incorrect current password triggers rejection error.
9. `[PASS]` Submitting short password (< 8 chars) triggers policy rejection.
10. `[PASS]` Password reuse rejection.
11. `[PASS]` Password confirmation mismatch triggers validation error.
12. `[PASS]` Successful password setup advances to `onboarding-verify.php`.
13. `[PASS]` DB state after password setup: new hash stored, `password_changed_at` recorded, `must_change_password` remains 1.
14. `[PASS]` Direct access to dashboard blocked during profile verification.
15. `[PASS]` `onboarding-verify.php` renders bursar checklist and dual-control SoD acknowledgment.
16. `[PASS]` Submitting profile verification without required acknowledgment is rejected.
17. `[PASS]` Successful profile verification completes onboarding and redirects to financial dashboard (`index.php`).
18. `[PASS]` DB state after onboarding complete: `must_change_password` updated to 0 in `accountants` table.
19. `[PASS]` Post-onboarding full financial dashboard access granted (HTTP 200).
20. `[PASS]` Subsequent visit to `change-password.php` serves voluntary change form.
21. `[PASS]` Re-login with old temporary password is rejected.
22. `[PASS]` Re-login with new password succeeds and redirects directly to financial dashboard.

### E. Teacher (`/teacher/`) — 22 / 22 PASS
1. `[PASS]` Unauthenticated access to `change-password.php` redirects to `login.php`.
2. `[PASS]` Unauthenticated access to `onboarding-verify.php` redirects to `login.php`.
3. `[PASS]` First login with `must_change_password=1` redirects to `change-password.php`.
4. `[PASS]` Direct access to dashboard (`index.php`) blocked during password setup.
5. `[PASS]` Direct access to `marks-entry.php` blocked during password setup.
6. `[PASS]` Direct access to `onboarding-verify.php` blocked before password change.
7. `[PASS]` `change-password.php` renders 4-step onboarding stepper in first-login mode.
8. `[PASS]` Submitting incorrect current password triggers rejection error.
9. `[PASS]` Submitting short password (< 8 chars) triggers policy rejection.
10. `[PASS]` Password reuse rejection.
11. `[PASS]` Password confirmation mismatch triggers validation error.
12. `[PASS]` Successful password setup advances to `onboarding-verify.php`.
13. `[PASS]` DB state after password setup: new hash stored, `password_changed_at` recorded, `must_change_password` remains 1.
14. `[PASS]` Direct access to dashboard blocked during profile verification.
15. `[PASS]` `onboarding-verify.php` renders faculty checklist, class allocations, and evaluation ethics acknowledgment.
16. `[PASS]` Submitting profile verification without required acknowledgment is rejected.
17. `[PASS]` Successful profile verification completes onboarding and redirects to faculty dashboard (`index.php`).
18. `[PASS]` DB state after onboarding complete: `must_change_password` updated to 0 in `teachers` table.
19. `[PASS]` Post-onboarding full faculty dashboard access granted (HTTP 200).
20. `[PASS]` Subsequent visit to `change-password.php` serves voluntary change form.
21. `[PASS]` Re-login with old temporary password is rejected.
22. `[PASS]` Re-login with new password succeeds and redirects directly to faculty dashboard.

### F. Student (`/student/`) — 22 / 22 PASS
1. `[PASS]` Unauthenticated access to `change-password.php` redirects to `login.php`.
2. `[PASS]` Unauthenticated access to `onboarding-verify.php` redirects to `login.php`.
3. `[PASS]` First login with `must_change_password=1` redirects to `change-password.php`.
4. `[PASS]` Direct access to dashboard (`index.php`) blocked during password setup.
5. `[PASS]` Direct access to `fees.php` blocked during password setup.
6. `[PASS]` Direct access to `onboarding-verify.php` blocked before password change.
7. `[PASS]` `change-password.php` renders 4-step onboarding stepper in first-login mode.
8. `[PASS]` Submitting incorrect current password triggers rejection error.
9. `[PASS]` Submitting short password (< 8 chars) triggers policy rejection.
10. `[PASS]` Password reuse rejection.
11. `[PASS]` Password confirmation mismatch triggers validation error.
12. `[PASS]` Successful password setup advances to `onboarding-verify.php`.
13. `[PASS]` DB state after password setup: new hash stored, `password_changed_at` recorded, `must_change_password` remains 1.
14. `[PASS]` Direct access to dashboard blocked during profile verification.
15. `[PASS]` `onboarding-verify.php` renders student particulars, guardian contact, and portal acknowledgment.
16. `[PASS]` Submitting profile verification without required acknowledgment is rejected.
17. `[PASS]` Successful profile verification completes onboarding and redirects to student dashboard (`index.php`).
18. `[PASS]` DB state after onboarding complete: `must_change_password` updated to 0 in `students` table.
19. `[PASS]` Post-onboarding full student dashboard access granted (HTTP 200).
20. `[PASS]` Subsequent visit to `change-password.php` serves voluntary change form.
21. `[PASS]` Re-login with old temporary password is rejected.
22. `[PASS]` Re-login with new password succeeds and redirects directly to student dashboard.

### G. Production Database Safety Verification — 1 / 1 PASS
- Baseline Pre-Test: `schools = 1`, `staff = 1`
- Post-Test Check: `schools = 1`, `staff = 1`
- `[PASS]` Production database `sanskaar_db` remained 100% untouched.

---

## 4. Browser & Responsive UI Testing (Headless Chrome CDP)

A dedicated Node.js Chrome DevTools Protocol runner captured full-page visual screenshots across three distinct viewports:
- **Desktop:** $1440 \times 900$
- **Tablet:** $768 \times 1024$
- **Mobile:** $390 \times 844$

### Viewport Verification Matrix

| Portal / Screen | Desktop ($1440 \times 900$) | Tablet ($768 \times 1024$) | Mobile ($390 \times 844$) | Horizontal Overflow | Visual Clipping | Console Errors |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| `/admin/login.php` | PASS | PASS | PASS | None | None | 0 |
| `/school/login.php` | PASS | PASS | PASS | None | None | 0 |
| `/principal/login.php` | PASS | PASS | PASS | None | None | 0 |
| `/accountant/login.php` | PASS | PASS | PASS | None | None | 0 |
| `/teacher/login.php` | PASS | PASS | PASS | None | None | 0 |
| `/student/login.php` | PASS | PASS | PASS | None | None | 0 |
| `/school/change-password.php` (Stepper) | PASS | PASS | PASS | None | None | 0 |
| `/principal/change-password.php` (Stepper) | PASS | PASS | PASS | None | None | 0 |
| `/student/change-password.php` (Stepper) | PASS | PASS | PASS | None | None | 0 |

### Browser Console Log Audit
- **Total Console Events Recorded:** 27
- **JavaScript Syntax Errors:** 0
- **Unhandled Promise Rejections:** 0
- **DOM Exception Warnings:** 0
- **Fatal Network Drops:** 0

All 27 visual artifacts are persisted under `scratch/onboarding_screenshots/`.
