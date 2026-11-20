# Sanskaar ERP v2.1 — Phase 6: Profile Verification Integrity Matrix

**Document:** `PHASE6_PROFILE_INTEGRITY_MATRIX.md`  
**Audit Date:** November 20, 2026  
**Auditor:** Independent QA & Security Auditor (Karpathy Engineering Guidelines)  
**Target Environment:** Isolated Test Environment (`http://127.0.0.1:8088`, Database: `sanskaar_test_db`)  
**Production Guardrail Status:** `sanskaar_db` verified untouched (1 school, 1 staff); [school/staff.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/staff.php) untouched.

---

## 1. Executive Summary & Verification Methodology

The Profile Verification step represents Step 3 of the Sanskaar ERP v2.1 Account Onboarding lifecycle. It guarantees that newly provisioned users examine their institutional metadata, confirm their legal and academic identity, correct permissible contact information, and formally acknowledge institutional compliance before entering operational dashboards.

Each of the six login-enabled roles possesses a dedicated verification controller:
- Platform Super Admin: [admin/onboarding-verify.php](file:///F:/Developer%20Abhishek/Website/sanskaar/admin/onboarding-verify.php)
- School Manager: [school/onboarding-verify.php](file:///F:/Developer%20Abhishek/Website/sanskaar/school/onboarding-verify.php)
- Principal: [principal/onboarding-verify.php](file:///F:/Developer%20Abhishek/Website/sanskaar/principal/onboarding-verify.php)
- Accountant: [accountant/onboarding-verify.php](file:///F:/Developer%20Abhishek/Website/sanskaar/accountant/onboarding-verify.php)
- Faculty / Teacher: [teacher/onboarding-verify.php](file:///F:/Developer%20Abhishek/Website/sanskaar/teacher/onboarding-verify.php)
- Student: [student/onboarding-verify.php](file:///F:/Developer%20Abhishek/Website/sanskaar/student/onboarding-verify.php)

---

## 2. Role-by-Role Profile Verification Matrix

| Role & Portal | Verification Controller | Fields Displayed (UI Readout) | Fields Editable | Fields Immutable (Protected) | Server POST Allowlist | CSRF Protection | Database Scoping | Acknowledgment Persistence | Discrepancy vs. Matrix |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **Super Admin**<br>`/admin/` | `admin/onboarding-verify.php` | Name, Login ID, Email, Role, Status, Created At, Password Changed At | `name` | Login ID, Email, Role, Status, Creation Date | `name`, `acknowledge_obligations`, `csrf_token` | Per-session token via `hash_equals()` | `WHERE id = ?` (Global platform scope) | Enforced on POST; recorded in `admin_log` & `must_change_password=0` | **Discrepancy (Finding 4):** Matrix listed Emergency Contact; `admin` table lacks phone/emergency column |
| **School Manager**<br>`/school/` | `school/onboarding-verify.php` | Name, Email, Phone, Role, Status; School Code, School Name, Province, City, Address, Phone, Contact Person; Calendar, Currency, Language, Timezone | `name`, `phone` | Email / Login ID, Role, Status, School Code, School Address, Settings | `name`, `phone`, `acknowledge_school`, `csrf_token` | Per-session token via `hash_equals()` | `WHERE id = ? AND school_id = ?` | Enforced on POST; recorded in `school_logs` & `must_change_password=0` | None (100% Consistent) |
| **Principal**<br>`/principal/` | `principal/onboarding-verify.php` | Name, Staff Code, Email, Phone, Designation, Status, Joining Date; School Code, School Name, Address; Academic Year, Active Terms | `name`, `phone` | Staff Code, Email, Designation, School Association, Academic Calendar | `name`, `phone`, `acknowledge_principal`, `csrf_token` | `verify_csrf()` timing-safe validation | `WHERE id = ? AND school_id = ?` (Dual sync in `principals` & `staff_members`) | Enforced on POST; recorded in `principal_log` & `must_change_password=0` | None (100% Consistent) |
| **Accountant**<br>`/accountant/` | `accountant/onboarding-verify.php` | Name, Staff Code, Email, Phone, Role, Status, Joining Date; School Code, School Name, Currency (NPR), Fiscal Year, Fee Heads | `name`, `phone` | Staff Code, Email, Role, School ID, Financial Configuration, Audit Policies | `name`, `phone`, `acknowledge_finance`, `csrf_token` | `verify_csrf()` timing-safe validation | `WHERE id = ? AND school_id = ?` (Dual sync in `accountants` & `staff_members`) | Enforced on POST; recorded in `accountant_log` & `must_change_password=0` | None (100% Consistent) |
| **Teacher**<br>`/teacher/` | `teacher/onboarding-verify.php` | Name, Faculty Code, Email, Phone, Department, Designation, Status; School Code, School Name; Assigned Classes, Subjects | `name`, `phone` | Faculty Code, Email, Department, Designation, Class Allocations | `name`, `phone`, `acknowledge_faculty`, `csrf_token` | `verify_csrf()` timing-safe validation | `WHERE id = ? AND school_id = ?` (Dual sync in `teachers` & `staff_members`) | Enforced on POST; recorded in `teacher_log` & `must_change_password=0` | None (100% Consistent) |
| **Student**<br>`/student/` | `student/onboarding-verify.php` | Name, Admission No, Roll No, Class, Section, Academic Year, DOB, Gender, Blood Group; Father, Mother, Guardian Phone/Email, Address | `email` (Notification email) | Name, Admission No, Roll No, Class, Section, DOB, Gender, Blood Group, Guardian Information, Fee Status | `email`, `acknowledge_student`, `csrf_token` | `verify_csrf()` timing-safe validation | `WHERE id = ? AND school_id = ?` | Enforced on POST; recorded in `student_log` & `must_change_password=0` | None (100% Consistent) |

---

## 3. Detailed Security & Architectural Findings

### 3.1 Strict Server-Side POST Allowlisting
In all six controllers, the POST handler extracts only explicitly allowed form variables. Any extra fields injected into the request body (such as `role`, `status`, `school_id`, `is_admin`, `salary`, `fee_balance`) are completely discarded and never reach database queries.

```php
// Example from school/onboarding-verify.php:
$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$ack = !empty($_POST['acknowledge_school']);
// Only $name, $phone, and $ack are evaluated. All other fields are ignored.
```

### 3.2 Tenant Isolation & Scoping Enforcement
All SQL update statements in tenant controllers enforce compound primary key scoping:
```sql
UPDATE managers    SET name = ?, phone = ?, updated_at = NOW() WHERE id = ? AND school_id = ?;
UPDATE principals  SET name = ?, phone = ?, updated_at = NOW() WHERE id = ? AND school_id = ?;
UPDATE accountants SET name = ?, phone = ?, updated_at = NOW() WHERE id = ? AND school_id = ?;
UPDATE teachers    SET name = ?, phone = ?, updated_at = NOW() WHERE id = ? AND school_id = ?;
UPDATE students    SET email = ?, updated_at = NOW()           WHERE id = ? AND school_id = ?;
```
- **Security Guarantee:** A compromised or spoofed session parameter cannot modify records belonging to other schools or tenants.

### 3.3 Mandatory Acknowledgment Persistence Mechanism
- **Requirement:** The onboarding workflow mandates that the user actively check the compliance acknowledgment box.
- **Implementation Reality:**
  - If the checkbox is omitted or unchecked in the POST submission, the form execution halts immediately with a clear validation error banner (e.g., `"Please acknowledge and confirm your assigned institutional identity before proceeding."`).
  - Upon valid submission, the successful onboarding event is permanently committed to `activity_logs` (or role-specific audit tables), and `sanskaar_v2_complete_onboarding()` sets `must_change_password = 0`.
  - **Schema Note:** No separate dedicated timestamp column (such as `acknowledged_at` or `onboarding_completed_at`) exists on the user tables because zero schema modifications were authorized. The completion event is reliably deduced from `must_change_password = 0`, `password_changed_at IS NOT NULL`, and the corresponding timestamped audit log.

### 3.4 Discrepancy Analysis vs. `FIRST_TIME_ONBOARDING_ROLE_MATRIX.md`
- **Finding 4 (Low Severity):** The documentation in `FIRST_TIME_ONBOARDING_ROLE_MATRIX.md` specified that Platform Super Admins verify "Name, Email, Emergency Contact". However, inspection of the production database schema demonstrates that the `admin` table consists solely of:
  `id`, `name`, `login_id`, `email`, `password_hash`, `role`, `status`, `must_change_password`, `password_changed_at`, `created_at`, `updated_at`.
- Because the `admin` table has no `phone` or `emergency_contact` column, `admin/onboarding-verify.php` correctly displays `name`, `login_id`, `email`, and `role`, permitting modification of `name` only. This is an accurate, secure reflection of the physical schema and does not compromise platform integrity.

---

## 4. Verification Conclusion

The profile verification layer maintains 100% integrity across all six institutional roles:
- Immutable fields are completely protected from client-side manipulation.
- Permissible modifications are properly validated and sanitized.
- Multi-tenant data isolation is rigidly enforced with dual-parameter queries.
- Mandatory compliance acknowledgment cannot be bypassed via direct POST.

**Profile Verification Verdict:** **PASS**
