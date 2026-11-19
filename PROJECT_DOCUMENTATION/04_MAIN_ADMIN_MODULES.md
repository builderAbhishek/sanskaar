# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 04: Main Super Admin (Platform Admin) Deep Audit

---

### 1. Platform Admin Domain Overview

The **Platform Administration Tier** located at `/admin/` provides multi-tenant orchestration, SaaS subscription billing, institutional onboarding, customer support, and system-wide telemetry.

It is accessible exclusively to users authenticated in the `admin` table with `role = 'Platform_Admin'` or `'Super Admin'`.

---

### 2. Comprehensive Module-by-Module Audit

#### Module 4.1: Platform Dashboard & Telemetry
- **File:** `admin/index.php`
- **Purpose:** Central operational dashboard displaying high-level SaaS business health, revenue run-rates, real-time database connectivity, active tenant distributions, and payment gateway readiness.
- **Display Elements:**
  - KPI Cards: Total Schools & Active Schools, Monthly Recurring Revenue (MRR in रू), Annualized Run Rate (ARR), Total Real Enrolled Students across all tenants, Active Students.
  - Subscription Tier Distribution: Dynamic breakdown of schools across Basic, Standard, and Premium tiers.
  - Payment Gateways Status: Detection of eSewa Merchant Code and Khalti Secret Key configuration from `system_settings`.
  - Database Telemetry: Real-time MySQL server version check via PDO attributes.
- **Database Tables:**
  - *Read:* `schools` (counts, active status, `monthly_billing_npr`), `students` (total and active counts), `system_settings` (gateway keys).
  - *Write:* None (purely telemetry and reporting).
- **Actions & Processing:** None (read-only GET).
- **Implementation Status:** **WORKING** (Verifiable live metrics, queries optimized with aggregation).

---

#### Module 4.2: School Onboarding & Affiliated Institutions Management
- **File:** `admin/schools.php`
- **Purpose:** Master school directory, search and filtering desk, tenant status toggling, and complete institutional onboarding engine.
- **Display Elements:**
  - Filter Bar: Search by name/code/contact, filter by Province (Koshi, Madhesh, Bagmati, Gandaki, Lumbini, Karnali, Sudurpashchim), filter by Plan tier, filter by Status.
  - School Cards / Data Table: School Name, School Code (EMIS/NEB), Location, Contact Person, Enrolled Students, Monthly Billing, Joined Date, Renewal Date, Status Badge (`Active`, `Suspended`, `Inactive`).
  - Action Buttons: View Details, Edit School, Deactivate / Activate, Reset Manager Password, Delete School.
  - Modals: "Onboard New School" modal with full form fields, "Edit School" modal, "Reset Password" modal, "One-Time Credential Flash" dialog.
- **POST Actions Processed in `admin/schools.php`:**
  1. `create`: Onboards new school tenant (Detailed below).
  2. `update`: Modifies institutional metadata, contact persons, phone numbers, billing tiers, and renewal dates.
  3. `deactivate`: Sets `schools.status = 'Inactive'`.
  4. `activate`: Sets `schools.status = 'Active'`.
  5. `delete`: Checks if payment or subscription records exist. If yes, softly deactivates with a flash warning; if no, permanently deletes the row.
  6. `reset_manager_password`: Hierarchically resets the School Manager account with auto or manual password, setting `must_change_password = 1`.
- **Database Tables:**
  - *Read:* `schools`, `subscription_plans`, `payments`, `subscriptions`, `staff_members`.
  - *Write:* `schools` (INSERT, UPDATE, DELETE), `staff_members` (INSERT, UPDATE), `school_settings` (INSERT), `activity_logs` (INSERT via `admin_log()`).
- **Implementation Status:** **WORKING** (Includes CSRF verification, atomic database transactions, audit logging).

---

### 3. Special Focus: School Onboarding End-to-End Deep Dive

The onboarding of a new school tenant is the central bootstrapping workflow in the entire ERP. It transforms a business contract into an isolated operational tenant with working administrator credentials.

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Super Admin
    participant Page as admin/schools.php
    participant DB as MySQL (sanskaar_db)
    participant Log as activity_logs

    Admin->>Page: Fills Onboarding Form & clicks "Onboard School"
    Note over Page: Validates CSRF token & mandatory fields (code, name, email formats)
    Page->>DB: Check uniqueness of school_code
    alt school_code already exists
        DB-->>Page: Conflict detected
        Page-->>Admin: Error: School code already exists
    else school_code unique
        Page->>DB: BEGIN TRANSACTION
        Page->>DB: INSERT INTO schools (name, school_code, contacts, plan_id, billing, status='Active')
        DB-->>Page: Returns newId (auto_increment ID)
        
        Note over Page: Generate staff_code = 'MGR-' + newId<br>Generate Password = 'Mgr!' + random_hex + '#' + random_int<br>Hash password with Bcrypt
        
        Page->>DB: INSERT INTO staff_members (school_id=newId, staff_code, role='School_Manager', must_change_password=1)
        Page->>DB: INSERT INTO school_settings (school_id=newId, calendar='B.S.', currency='NPR', receipt_prefix)
        
        alt All Inserts Succeed
            Page->>DB: COMMIT TRANSACTION
            Page->>Log: admin_log('Onboarded school & provisioned School Manager')
            Page->>Page: Store $_SESSION['new_school_credentials']
            Page-->>Admin: Success flash + Render One-Time Credential Modal
        else Failure / Exception
            Page->>DB: ROLLBACK TRANSACTION
            Page-->>Admin: Error flash: Onboarding rolled back safely
        end
    end
```

#### Detailed Technical Specifications of School Onboarding:
1. **Form Fields Submitted:**
   - Institutional: `school_code` (Unique EMIS/NEB code), `name`, `province`, `city`, `address`.
   - Primary Contact: `contact_person`, `phone`, `email`.
   - Finance Contact: `finance_contact`, `finance_phone`, `finance_email`.
   - IT Contact: `it_contact`, `it_phone`, `it_email`.
   - Plan & Billing: `plan_id` (foreign key to `subscription_plans.id`), `plan_tier`, `monthly_billing_npr`, `joined_date`, `renewal_date`, `status`.
2. **School ID & Code Generation:**
   - `school_code`: Validated for strict uniqueness against the `schools` table before insertion.
   - `school_id`: Auto-generated integer primary key (`newId = (int)$pdo->lastInsertId()`).
3. **Automated School Manager Account Provisioning:**
   - Account identifier: `staff_code = 'MGR-' . str_pad($newId, 3, '0', STR_PAD_LEFT)` (e.g. `MGR-002`).
   - Official email: Extracted from primary contact email or automatically formed as `admin@<schoolcode>.edu.np`.
   - Initial Password Generation: Cryptographically generated string matching pattern `'Mgr!' . bin2hex(random_bytes(4)) . '#' . rand(100, 999)`.
   - Password Hashing: `password_hash($initialPassword, PASSWORD_DEFAULT)` producing a Bcrypt 60-character hash.
   - Initial Flags: `must_change_password = 1`, `role = 'School_Manager'`, `status = 'Active'`.
4. **Baseline Institutional Settings Creation:**
   - Inserts row in `school_settings`:
     - `academic_calendar`: `'Bikram Sambat (B.S.) / वि.सं.'`
     - `currency`: `'NPR (रू) - Nepalese Rupee'`
     - `default_language`: `'English (Nepal)'`
     - `timezone`: `'Asia/Kathmandu (NPT GMT+5:45)'`
     - `fee_receipt_prefix`: `CONCAT(school_code, '-REC-')`
     - `next_receipt_sequence`: `1001`
5. **Atomic Transaction Handling & Failure Scenarios:**
   - The entire onboarding routine is wrapped inside `$pdo->beginTransaction()` and `$pdo->commit()`.
   - **What happens if school creation fails halfway through?**
     If the query fails at any step (e.g. invalid plan ID, staff email collision, connection drop), execution jumps immediately to the `catch (Exception $e)` block, which invokes `$pdo->rollBack()`.
     **Zero orphan records** are left in `schools`, `staff_members`, or `school_settings`. The database remains in an uncorrupted state.
6. **Handover Credential Card:**
   - Upon successful commit, credentials are saved in `$_SESSION['new_school_credentials']`.
   - The UI immediately renders a highlighted, copyable one-time credential modal containing School Code, Login Email, Staff Code, Temporary Password, and Direct Login URL (`../school/login.php`).

---

#### Module 4.3: School Details (360-Degree Tenant Inspection)
- **File:** `admin/school-details.php`
- **Purpose:** In-depth single-tenant diagnostic view showing profile, contacts, student/faculty metrics, active subscription, and payment transaction history.
- **Input Parameter:** `GET['id']` (School ID).
- **Failure Handling:** If `id` is missing or does not match any record in `schools`, the page halts with `@http_response_code(404)` and renders a dedicated 404 error page. It does not perform a silent redirect.
- **Actions:**
  - `update`: Modifies school contact and address details.
  - `delete`: Deactivates school (`status = 'Inactive'`).
- **Database Tables:** `schools`, `subscription_plans`, `payments`, `students`, `staff_members`.
- **Status:** **WORKING**.

---

#### Module 4.4: Platform User Directory & Super Admin Provisioning
- **File:** `admin/users.php`
- **Purpose:** Global user directory providing unified visibility across platform administrators, institutional faculty, and enrolled students, alongside a management console for provisioning Platform Super Admins.
- **Key Display Elements:**
  - Metrics Cards: Total Platform Admins, Total Institutional Staff, Total Enrolled Students.
  - Unified Directory Subquery: Performs a `UNION ALL` across `admin`, `staff_members`, and `students` to give the Super Admin a centralized searchable list with role tags, institution names, login IDs, and last login dates.
  - Modals: "Create Platform Administrator" form.
- **POST Actions:**
  - `create`: Inserts a new row into `admin` with `must_change_password = 1` and temporary password.
  - `delete`: Removes a platform administrator row from `admin` (enforces rule: admin cannot delete their own active session account).
- **Security:** Protected by CSRF verification and `admin_auth_check()`.
- **Status:** **WORKING**.

---

#### Module 4.5: Subscription Plans (Pricing Tiers)
- **File:** `admin/plans.php`
- **Purpose:** SaaS pricing plan management defining tiers, student limits, feature lists, and monthly pricing in NPR.
- **Database Table:** `subscription_plans`
- **POST Actions:**
  - `create`: Inserts new plan (`name`, `price_npr`, `max_students`, `features`, `description`, `status`).
  - `update`: Edits existing plan pricing or features.
  - `delete`: Deletes plan if no active schools are currently mapped to it.
- **Status:** **WORKING**.

---

#### Module 4.6: Institutional Subscriptions
- **File:** `admin/subscriptions.php`
- **Purpose:** Manages subscription contracts, billing intervals (Monthly, Quarterly, Annually), renewal dates, auto-renewals, and grace period suspensions.
- **Database Tables:** `subscriptions`, `schools`, `subscription_plans`, `payments`.
- **POST Actions:**
  - `create`: Assigns a new subscription cycle to a school.
  - `renew`: Extends subscription period and recalculates renewal dates.
  - `change_status`: Manually toggles subscription (`Active`, `Past Due`, `Expired`, `Canceled`).
  - `sync`: Synchronizes school billing records with active subscription state.
- **Status:** **WORKING**.

---

#### Module 4.7: Platform Payments Ledger
- **File:** `admin/payments.php`
- **Purpose:** SaaS fee collection register tracking payments from schools to the SaaS platform.
- **Display Elements:** Payment reference number, school name, gateway (`eSewa`, `Khalti`, `ConnectIPS`, `Bank Transfer`, `Cash`), amount in NPR, billing period, status (`Completed`, `Pending`, `Failed`).
- **POST Actions:**
  - `create`: Records manual bank transfer or offline cash payment with reference numbers.
  - `update`: Modifies payment notes or billing period.
  - `status_change`: Transitions status to `Completed`, updating the school's renewal date.
- **Database Tables:** `payments`, `schools`.
- **Status:** **WORKING**.

---

#### Module 4.8: Global System Settings
- **File:** `admin/system-settings.php`
- **Purpose:** Platform-wide system configuration management storing key-value pairs in `system_settings`.
- **Configurable Settings:**
  - Platform Information: Platform Name, Support Email, Support Phone, Physical Address.
  - Localization Defaults: Default Language (`en`, `np`), Default Currency (`NPR`), Fiscal Year.
  - Payment Gateways: eSewa Merchant Code, eSewa Secret, Khalti Public Key, Khalti Secret Key.
  - SMTP Email Gateway: SMTP Host, Port, Username, Password, Encryption (`TLS`/`SSL`), From Address.
  - Maintenance Mode: Global platform lockdown flag.
- **Database Table:** `system_settings`
- **POST Action:** `update_settings` (Updates existing keys or inserts new key-value pairs).
- **Status:** **WORKING**.

---

#### Module 4.9: Customer Support Desk
- **File:** `admin/support.php`
- **Purpose:** Multi-tenant support ticketing system for resolving school administrative issues.
- **Display Elements:** Ticket ID, School Name, Subject, Category, Priority (`High`, `Medium`, `Low`), Status (`Open`, `In Progress`, `Resolved`, `Closed`), Reply Thread.
- **POST Actions:**
  - `reply`: Inserts into `support_ticket_replies` and updates ticket `updated_at`.
  - `status_change`: Updates `support_tickets.status`.
  - `delete`: Removes ticket and associated replies.
- **Database Tables:** `support_tickets`, `support_ticket_replies`, `schools`, `admin`.
- **Status:** **WORKING**.

---

#### Module 4.10: SaaS Business Intelligence & Financial Reports
- **File:** `admin/reports.php`
- **Purpose:** Executive reporting dashboard providing monthly revenue breakdowns, payment gateway distribution charts, school acquisition trends, and revenue export options.
- **Database Tables:** `schools`, `payments`, `subscriptions`.
- **Status:** **WORKING (Read-Only BI Engine)**.

---

#### Module 4.11: Platform Activity Logs (Audit Trail)
- **File:** `admin/activity-logs.php`
- **Purpose:** Immutable administrative audit log recording every sensitive operation performed on the platform.
- **Display Elements:** Timestamp, Admin User Name, Action Type, Target School, Description, IP Address, Status (`Success`, `Warning`, `Failure`).
- **Database Table:** `activity_logs`
- **Status:** **WORKING**.

---

#### Module 4.12: Admin Credential Management & Language Switching
- **Files:** `admin/change-password.php`, `admin/set-language.php`, `admin/login.php`, `admin/logout.php`.
- **`change-password.php`:** Enforces password complexity (minimum 8 characters, confirmation match), updates `admin.password_hash`, clears `must_change_password = 0`.
- **`set-language.php`:** Accepts GET `lang` parameter (`en` or `np`), persists to `$_SESSION['sanskaar_lang']` and cookie `sanskaar_lang` (valid 30 days), and redirects back to referring page.
- **`login.php` & `logout.php`:** Authentication verification against `admin` table and complete session cleanup.
- **Status:** **WORKING**.
