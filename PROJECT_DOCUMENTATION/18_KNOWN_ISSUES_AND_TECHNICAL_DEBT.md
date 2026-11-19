# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 18: Known Issues, Security Findings & Technical Debt

---

### 1. Executive Summary of System Findings

This audit analyzed the Sanskaar ERP codebase for architectural weaknesses, database inconsistencies, security edge-cases, and maintenance risks.

While the core multi-tenant architecture, double-entry financial accounting, and CDC examination grading engines are robust, several areas of technical debt and architectural redundancy were identified that must be addressed during the rebuild.

---

### 2. Security Vulnerabilities & Edge-Case Findings

#### 2.1 Absence of Automated Self-Service Password Recovery
- **Issue:** There is no "Forgot Password" self-service link on any of the six login portals.
- **Current Behavior:** Password recovery relies entirely on hierarchical human intervention:
  - If a Student loses their password, their assigned Teacher or the School Manager must manually reset it.
  - If a Teacher, Principal, or Accountant loses their password, the School Manager must reset it.
  - If the School Manager loses their password, the Platform Super Admin must reset it.
- **Risk:** High administrative overhead and delay during password loss.
- **Rebuild Recommendation:** Implement an automated token-based password reset workflow delivering time-limited (15-minute) cryptographic links or OTPs via SMS (Sparrow SMS API) and Email (SMTP).

#### 2.2 Uploaded File Storage Within Public Web Root
- **Issue:** Coursework files uploaded by students are stored in `F:\Developer Abhishek\Website\sanskaar\uploads\assignments\`, which resides inside the publicly accessible web folder.
- **Current Mitigation:** An `.htaccess` file disables PHP execution (`php_flag engine off` and regex blocking `.php` extensions), and files are cryptographically renamed (`sub_{student_id}_{hash}.pdf`).
- **Risk:** Web servers other than Apache (such as Nginx, Caddy, or IIS) do not respect `.htaccess` directives, leaving the folder vulnerable to script execution if deployed outside Apache.
- **Rebuild Recommendation:** In the rebuild, store user-uploaded files **strictly outside the public document root** (e.g. `storage/uploads/assignments/`) or on secure object storage (e.g. Amazon S3 or Google Cloud Storage), streaming files exclusively through authenticated PHP controllers.

#### 2.3 Secondary Forms Missing CSRF Validation
- **Issue:** While high-impact administrative endpoints (`admin/schools.php`, `admin/users.php`, `school/students.php`) strictly enforce CSRF verification, several secondary reporting and filtering forms omit CSRF checks.
- **Risk:** Low for read-only filter forms, but creates inconsistent security standards across the codebase.
- **Rebuild Recommendation:** Implement a global CSRF middleware that automatically intercepts and validates all `POST`, `PUT`, `PATCH`, and `DELETE` requests before routing to controllers.

---

### 3. Database Schema Inconsistencies & Redundancies

#### 3.1 Duplicate Certificate Tables (`school_certificates` vs. `student_certificates`)
- **Finding:** Two separate certificate tables exist in `sanskaar_db`:
  1. `school_certificates` (13 columns): Contains `school_id`, `student_id`, `cert_no`, `certificate_type`, `issue_date`, `status`, `remarks`. Used by `school/certificates.php` and `principal/certificates.php`.
  2. `student_certificates` (9 columns): Contains `school_id`, `student_id`, `certificate_type`, `reason`, `status`. Originally referenced by an older version of `student/certificates.php`.
- **Impact:** Redundancy and potential data split if both tables are referenced simultaneously.
- **Rebuild Recommendation:** Drop `student_certificates` entirely. Consolidate all certificate lifecycle actions (request, approval, serial number generation, printing) into a single, unified `school_certificates` schema.

#### 3.2 Dormant `users` Table
- **Finding:** A generic table named `users` (13 columns) exists in `sanskaar_db` with 0 records. Its column comments refer to roles: `'Super Admin, Support, Principal, Accountant, Teacher, Student'`.
- **Analysis:** All runtime controllers across the 6 portals authenticate directly against `admin`, `staff_members`, or `students`. The `users` table is an abandoned legacy relic from an early single-table user model.
- **Rebuild Recommendation:** Exclude the `users` table from the fresh rebuild schema, or deliberately migrate all credentials into a modern unified multi-tenant authentication table if a single-sign-on architecture is desired.

#### 3.3 Redundant Column Names on `schools`
- **Finding:** Table `schools` contains both `monthly_billing_npr` (decimal 10,2) and `monthly_billing` (decimal 10,2).
- **Analysis:** Historical migration artifact where a column was renamed but the old column was retained for backward compatibility.
- **Rebuild Recommendation:** Standardize on `monthly_billing_npr` across all queries and drop `monthly_billing`.

#### 3.4 Leftover Backup Tables from Remediation
- **Finding:** Five snapshot backup tables exist in the production database:
  - `admin_backup_p0`
  - `schools_backup_p0`
  - `staff_members_backup_p0`
  - `students_backup_p0`
  - `assignment_submissions_backup_p0`
- **Rebuild Recommendation:** Purge these temporary backup tables during the fresh database setup.

---

### 4. Codebase & Architectural Technical Debt

#### 4.1 Coexistence of Static `.html` Prototypes Alongside Active `.php` Files
- **Finding:** In folders like `principal/`, `accountant/`, `teacher/`, and `student/`, static `.html` files (e.g. `academic-reports.html`, `attendance.html`) sit directly alongside operational `.php` files (e.g. `academic-reports.php`).
- **Impact:** Clutters repository, inflates file count (160 HTML files vs 273 PHP files), and risks confusion where a developer mistakenly edits the static `.html` mockup instead of the active `.php` controller.
- **Rebuild Recommendation:** Separate presentation templates from controllers. Use a clean Model-View-Controller (MVC) directory structure:
  ```
  app/
  ├── Controllers/
  ├── Models/
  └── Views/
  ```

#### 4.2 Client-Side ID Card Printing vs. Headless PDF Compilation
- **Finding:** `school/id-cards.php` renders student badges using CSS grids and relies on browser `window.print()`.
- **Limitation:** Browser print dialogs produce varying margins and paper alignments across different operating systems and printers, leading to misaligned physical PVC card printing.
- **Rebuild Recommendation:** Implement server-side PDF generation using a dedicated PDF library (e.g. `dompdf/dompdf` or headless Chrome via Puppeteer) to produce pixel-perfect, standardized A4/PVC card sheets.

#### 4.3 AI Pedagogy Stubs
- **Finding:** The modules `ai-study-assistant.php`, `ai-question-paper.php`, and `ai-worksheet.php` contain polished front-end interfaces, but their backend routines use static heuristic templates rather than connecting to live AI models.
- **Rebuild Recommendation:** Integrate the official Google GenAI / Gemini API SDK to power authentic curriculum-aligned question generation, personalized student tutoring, and automated lesson plan synthesis.

#### 4.4 Automated Payment Gateway Webhook Reconciliation
- **Finding:** `admin/payments.php` allows Super Admins to manually record bank transfers and payments, and `system_settings` stores eSewa and Khalti credentials. However, automated instant webhooks (handling asynchronous IPN callbacks from eSewa/Khalti) are not fully wired.
- **Rebuild Recommendation:** Implement dedicated asynchronous webhook endpoints:
  - `/api/payments/esewa-callback.php`
  - `/api/payments/khalti-callback.php`
  Validating cryptographic payment signatures, auto-updating school renewal dates, and dispatching receipt emails immediately upon payment completion.
