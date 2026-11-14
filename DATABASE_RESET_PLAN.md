# Sanskaar ERP – Database Reset Plan & Safety Verification

**Date:** 2026-11-11 14:28:00  
**Database:** `sanskaar_db` on MySQL 8.0.46 (127.0.0.1)  
**Environment:** Development / Pre-Launch  

---

## 1. Safety Checks & Backup Verification

### A. Backups Generated & Verified
1. **Primary Backup:** `F:\Developer Abhishek\Website\sanskaar\backups\sanskaar_db_backup_20261111_085707.sql` (414.27 KB)
2. **Secondary External Backup:** `C:\Users\kkuma\.gemini\antigravity\brain\01f0b0d8-aeaa-4fb5-a911-b537cc1069c5\sanskaar_db_backup_20261111_085707.sql` (414.27 KB)
- **Status:** Verified complete DDL (`CREATE TABLE`) and all data `INSERT` statements for all 55 tables (564 total rows).
- **Triggers:** Checked via `SHOW TRIGGERS` — 0 triggers exist.

---

## 2. Table Classification & Execution Strategy

### Strategy Rules:
1. **Never DROP database or tables.** All table structures, column definitions, data types, indexes, and constraints remain 100% intact.
2. **Disable foreign key checks** (`SET FOREIGN_KEY_CHECKS = 0;`) during data deletion inside a single ACID database transaction.
3. **Execute `DELETE FROM {table};`** and reset `AUTO_INCREMENT = 1` for all transactional tables.
4. **Re-enable foreign key checks** (`SET FOREIGN_KEY_CHECKS = 1;`).

---

### Table Inventory (55 Total Tables)

#### Preserved Tables (3 Tables):
1. **`admin`**: Preserves exactly 1 Main Super Admin record.
   - Name: `Abhishek Chaudhary`
   - Email: `admin@sanskaar.io`
   - Role: `Platform_Admin`
   - Status: `Active`
   - `must_change_password`: `0`
2. **`system_settings`**: Preserves 10 default platform configuration parameters (currency, timezone, SMS/payment provider keys, platform name).
3. **`subscription_plans`**: Preserves 3 default tiers (Starter, Professional, Enterprise) required for school provisioning foreign key integrity.

#### Cleaned Tables (52 Tables):
| # | Table Name | Existing Rows | Action | Reason |
|---|---|---|---|---|
| 1 | `accounting_vouchers` | 4 | DELETE | Demo accounting vouchers |
| 2 | `activity_logs` | 83 | DELETE | Historical audit logs |
| 3 | `admin_backup_p0` | 1 | DELETE | Temporary P0 backup table |
| 4 | `assignment_submissions` | 1 | DELETE | Student assignment submissions |
| 5 | `assignment_submissions_backup_p0` | 0 | DELETE | Temporary P0 backup table |
| 6 | `assignments` | 3 | DELETE | Sample homework/assignments |
| 7 | `bank_accounts` | 3 | DELETE | Demo institutional bank accounts |
| 8 | `bank_transactions` | 4 | DELETE | Demo bank transactions |
| 9 | `classes` | 17 | DELETE | Demo classes |
| 10 | `exam_marks` | 7 | DELETE | Demo exam mark entries |
| 11 | `exams` | 2 | DELETE | Demo term exams |
| 12 | `fee_discounts` | 2 | DELETE | Demo fee concessions |
| 13 | `fee_fines` | 2 | DELETE | Demo fine policies |
| 14 | `fee_invoices` | 4 | DELETE | Demo fee invoices |
| 15 | `fee_structures` | 6 | DELETE | Demo fee tiers |
| 16 | `homework` | 3 | DELETE | Demo homework records |
| 17 | `lesson_plans` | 3 | DELETE | Demo teacher lesson plans |
| 18 | `parent_messages` | 0 | DELETE | Communication logs |
| 19 | `payments` | 0 | DELETE | Gateway payment logs |
| 20 | `question_papers` | 2 | DELETE | Demo test papers |
| 21 | `school_activity_logs` | 88 | DELETE | Tenant activity logs |
| 22 | `school_automation_rules` | 4 | DELETE | Demo automation rules |
| 23 | `school_certificates` | 5 | DELETE | Issued certificates |
| 24 | `school_documents` | 3 | DELETE | School uploaded docs |
| 25 | `school_expenses` | 3 | DELETE | Demo expense records |
| 26 | `school_income` | 3 | DELETE | Demo income records |
| 27 | `school_notices` | 3 | DELETE | Demo announcements |
| 28 | `school_settings` | 1 | DELETE | Demo tenant settings |
| 29 | `school_sms_logs` | 3 | DELETE | Outgoing SMS test logs |
| 30 | `schools` | 2 | DELETE | Demo schools (KVSS & HC Public) |
| 31 | `schools_backup_p0` | 2 | DELETE | Temporary P0 backup table |
| 32 | `sections` | 8 | DELETE | Demo sections |
| 33 | `staff_attendance` | 0 | DELETE | Staff punch logs |
| 34 | `staff_leave_applications` | 2 | DELETE | Demo leave requests |
| 35 | `staff_members` | 10 | DELETE | Demo staff & school managers |
| 36 | `staff_members_backup_p0` | 9 | DELETE | Temporary P0 backup table |
| 37 | `staff_salaries` | 4 | DELETE | Demo payroll ledger |
| 38 | `student_attendance` | 0 | DELETE | Daily attendance records |
| 39 | `student_certificates` | 4 | DELETE | Issued student certificates |
| 40 | `student_homework_status` | 0 | DELETE | Homework tracking logs |
| 41 | `student_leave_applications` | 0 | DELETE | Student leave requests |
| 42 | `students` | 105 | DELETE | Demo student directory |
| 43 | `students_backup_p0` | 105 | DELETE | Temporary P0 backup table |
| 44 | `study_materials` | 3 | DELETE | Demo study materials |
| 45 | `subjects` | 7 | DELETE | Demo academic subjects |
| 46 | `subscriptions` | 2 | DELETE | Demo tenant subscriptions |
| 47 | `support_ticket_replies` | 0 | DELETE | Ticket conversations |
| 48 | `support_tickets` | 2 | DELETE | Demo support tickets |
| 49 | `teacher_allocations` | 9 | DELETE | Faculty subject mapping |
| 50 | `timetables` | 14 | DELETE | Demo routine schedules |
| 51 | `users` | 0 | DELETE | Empty legacy table |
| 52 | `worksheets` | 2 | DELETE | Demo worksheet records |

---

## 3. Main Super Admin Preservation Details
- **Table:** `admin`
- **Action:** Retain record `id = 1`
- **Fields Updated:**
  - `name`: `'Abhishek Chaudhary'`
  - `email`: `'admin@sanskaar.io'`
  - `role`: `'Platform_Admin'`
  - `status`: `'Active'`
  - `must_change_password`: `0`
  - `password_hash`: `password_hash('SanskaarAdmin2083#', PASSWORD_DEFAULT)`
- **Safety:** Enables seamless login with `admin@sanskaar.io` / `SanskaarAdmin2083#` both in dev and standard bcrypt production verification.
