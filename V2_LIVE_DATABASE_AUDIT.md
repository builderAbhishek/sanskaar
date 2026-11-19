# SANSKAAR ERP — LIVE DATABASE AUDIT & V2 COMPARISON
**Document Reference:** `V2-AUDIT-2083-LIVE`  
**Execution Timestamp:** 2026-11-18 19:25:32 UTC (2026-11-19 00:55:32 Local)  
**Database Name:** `sanskaar_db`  
**Target Schema Reference:** `database/sanskaar_erp_v2_schema.sql`  
**Backup Verification:** Verified file at `backups/sanskaar_db_pre_v2_migration_20261118_192532.sql` (73.99 KB, 55 tables, 48 rows)

---

## 1. Executive Summary

A comprehensive, non-destructive audit of the live database `sanskaar_db` was performed prior to executing the V2 schema migration. The existing database contains operational records that must be preserved with strict referential integrity.

### Critical Live Records Discovered:
1. **Active Institution (`schools`):**
   - **ID:** `7`
   - **School Code:** `NP-001`
   - **School Name:** `Bhartiya Institute of Technology`
   - **Location:** Tola- Bargadahi, Madarahna Urf Dattpur, Siddharthnagar, Bagmati Province / UP
   - **Contact Person:** Abhishek Chaudhary (Phone: `8917738295`, Email: `luckysingh955416@gmail.com`)
   - **Plan:** Plan ID `1` (Basic), Monthly Billing: `15002.01` NPR
   - **Status:** `Active`
2. **School Manager Account (`staff_members`):**
   - **ID:** `1`
   - **School ID:** `7`
   - **Staff Code:** `MGR-007`
   - **Name:** `Abhishek Chaudhary`
   - **Email / Login:** `luckysingh955416@gmail.com`
   - **Role:** `School_Manager`
   - **Password Hash:** Valid Bcrypt hash (`must_change_password = 0`)
   - **Status:** `Active`
3. **Platform Super Admin (`admin`):**
   - **ID:** `1`
   - **Name:** `Abhishek Chaudhary`
   - **Email:** `admin@sanskaar.io`
   - **Role:** `Platform_Admin`
   - **Password Hash:** Valid Bcrypt hash (`must_change_password = 0`)
   - **Status:** `Active`
4. **Subscription Plans (`subscription_plans`):**
   - 3 active SaaS pricing plans: `Basic` (ID 1), `Professional` (ID 2), `Enterprise` (ID 3).
5. **System Settings (`system_settings`):**
   - 10 configuration rows (currency, timezone, eSewa, Khalti, Sparrow SMS, 2FA enforcements).
6. **School Settings (`school_settings`):**
   - 1 configuration row bound to `school_id = 7`.
7. **Platform Activity Logs (`activity_logs`):**
   - 23 historical audit trail records.

---

## 2. Table-by-Table Structural Comparison: Live vs. V2

The attached V2 SQL defines **21 core identity & tenant foundation tables**. The live database contains **55 tables** (46 operational, 5 backup snapshots, 4 legacy/dormant).

```mermaid
graph TD
    subgraph Live_Staff_Members ["Legacy Table: staff_members"]
        SM[staff_members<br>Holds all employee roles]
    end

    subgraph V2_Role_Tables ["Target V2: Role-Specific Identity Tables"]
        M[managers<br>School Manager (Login: YES)]
        P[principals<br>Principal (Login: YES)]
        T[teachers<br>Teacher (Login: YES)]
        A[accountants<br>Accountant (Login: YES)]
        S[staff<br>Staff & Clerk (Login: NO)]
    end

    SM -->|role='School_Manager'| M
    SM -->|role='Principal'| P
    SM -->|role='Teacher'| T
    SM -->|role='Accountant'| A
    SM -->|role IN ('Staff','Clerk')| S
```

### 2.1 The 21 V2 Foundation Tables

| Table Name | Exists in Live? | Status in Live | Target Action Required |
| :--- | :---: | :---: | :--- |
| **`schools`** | **YES** | 25 cols, 1 row (ID 7) | Add V2 columns (`country_code`, `currency_code`, `timezone`, `locale`, `calendar_type`, `education_board`), preserve existing contact fields, update status enum. |
| **`admin`** | **YES** | 9 cols, 1 row (ID 1) | Add `login_id` (populate from `email`), `password_changed_at`, `updated_at`. |
| **`managers`** | **NO** | Missing | Create table with composite key `(school_id, id)`. Migrate `staff_members` row 1 into `managers`. |
| **`principals`** | **NO** | Missing | Create table with composite key `(school_id, id)`. |
| **`teachers`** | **NO** | Missing | Create table with composite key `(school_id, id)` and columns `qualification`, `department`, `experience_years`. |
| **`accountants`** | **NO** | Missing | Create table with composite key `(school_id, id)`. |
| **`staff`** | **NO** | Missing | Create table with `staff_type ENUM('STAFF','CLERK')` without login fields. |
| **`students`** | **YES** | 36 cols, 0 rows | Align columns with V2 (`login_id`, `photo_path`, `date_of_birth`, etc.), add composite unique keys `(school_id, id)`, `(school_id, student_code)`. |
| **`classes`** | **YES** | 8 cols, 0 rows | Add `sort_order`, add composite unique key `uq_classes_school_id (school_id, id)`. |
| **`sections`** | **YES** | 8 cols, 0 rows | Add composite unique key `uq_sections_school_id (school_id, id)`, foreign key to `classes(school_id, id)`. |
| **`subjects`** | **YES** | 13 cols, 0 rows | Add composite unique key `uq_subjects_school_id (school_id, id)`, foreign key to `classes(school_id, id)`. |
| **`teacher_allocations`** | **YES** | 10 cols, 0 rows | Add composite unique key, foreign key to `teachers(school_id, id)`. |
| **`student_attendance`** | **YES** | 10 cols, 0 rows | Update foreign keys to `students(school_id, id)` and `classes(school_id, id)`. |
| **`staff_attendance`** | **YES** | 9 cols, 0 rows | Update foreign key to `staff(school_id, id)`. |
| **`fee_invoices`** | **YES** | 23 cols, 0 rows | Add `subtotal`, `discount_total`, `fine_total`, `currency_code`, composite unique key `(school_id, id)`. |
| **`fee_invoice_items`** | **NO** | Missing | Create table with foreign key to `fee_invoices(school_id, id) ON DELETE CASCADE`. |
| **`fee_payments`** | **NO** | Missing | Create table with foreign key to `fee_invoices(school_id, id)` and `accountants(school_id, id)`. |
| **`exams`** | **YES** | 10 cols, 0 rows | Add composite unique key `uq_exams_school_id (school_id, id)`. |
| **`exam_marks`** | **YES** | 12 cols, 0 rows | Update foreign keys to `exams(school_id, id)`, `students(school_id, id)`, `subjects(school_id, id)`. |
| **`school_settings`** | **YES** | 15 cols, 1 row (ID 1) | Align columns with V2 (`calendar_type`, `currency_code`, `language_code`, `grading_profile`), preserve school 7 configuration. |
| **`activity_logs`** | **YES** | 9 cols, 23 rows | Add `school_id`, `actor_role`, `actor_id`, `target_type`, `target_id`, `metadata`. |

---

### 2.2 Operational Module Tables (Preserved Outside V2 Foundation)

The following 34 operational module tables are not replaced by the V2 identity foundation. They power functional ERP workflows and must remain intact, with foreign keys updated to point to the new role tables:

1. `timetables`
2. `homework`
3. `student_homework_status`
4. `assignments`
5. `assignment_submissions`
6. `study_materials`
7. `lesson_plans`
8. `worksheets`
9. `question_papers`
10. `student_leave_applications`
11. `staff_leave_applications`
12. `fee_structures`
13. `fee_discounts`
14. `fee_fines`
15. `accounting_vouchers`
16. `bank_accounts`
17. `bank_transactions`
18. `school_expenses`
19. `school_income`
20. `staff_salaries`
21. `school_certificates`
22. `school_documents`
23. `school_notices`
24. `parent_messages`
25. `school_sms_logs`
26. `school_automation_rules`
27. `school_activity_logs`
28. `subscription_plans` (3 rows preserved)
29. `subscriptions`
30. `payments`
31. `support_tickets`
32. `support_ticket_replies`
33. `system_settings` (10 rows preserved)
34. `staff_members` (Retained as read-only legacy backup during phase transition)

---

## 3. Data Integrity & Pre-Migration Risk Assessment

1. **School ID 7 Integrity:**
   `schools.id = 7` is referenced by `staff_members` (row 1), `school_settings` (row 1), and `activity_logs`. The migration must **NEVER** re-number School 7 to School 1.
2. **Credential Integrity:**
   Manager Abhishek Chaudhary (`staff_code = 'MGR-007'`, `email = luckysingh955416@gmail.com`) has a known, valid Bcrypt hash. This hash must be copied exactly into `managers` without alteration so that login continues to work seamlessly.
3. **Admin ID 1 Integrity:**
   Super Admin Abhishek Chaudhary (`admin@sanskaar.io`) has a valid Bcrypt hash. `login_id` must be populated with `'admin@sanskaar.io'` or `'admin'` to satisfy the `NOT NULL UNIQUE` constraint of V2.
