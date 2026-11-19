# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 10: Complete Database Schema Reverse Engineering

---

### 1. Database Architecture & Summary

- **Target Database:** `sanskaar_db`
- **Database Engine:** MySQL 8.0+ / MariaDB InnoDB
- **Default Character Set:** `utf8mb4`
- **Default Collation:** `utf8mb4_unicode_ci` (Full native support for Nepali Devanagari script)
- **Total Tables:** 55 Tables
- **Multi-Tenancy Model:** Shared-schema partitioned by `school_id` foreign key

### 2. Master Table Inventory by Category

| Category | Table Name | Columns | Rows | Primary Module | Owner Role |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Authentication & Credential Sources | `admin` | 9 | 1 | Platform Super Admin user accounts and system credentials. | System |
| Authentication & Credential Sources | `staff_members` | 20 | 1 | Institutional faculty and staff credentials across all school roles (School_Manager, Principal, Teacher, Accountant, Staff, Clerk). | System |
| Authentication & Credential Sources | `students` | 36 | 0 | Enrolled student admissions, guardian information, and student portal credentials. | System |
| Authentication & Credential Sources | `users` | 13 | 0 | Legacy generic platform users table (dormant in current runtime, replaced by admin/staff_members/students). | System |
| Core Multi-Tenant SaaS & School Management | `schools` | 25 | 1 | Central multi-tenant registry of all affiliated school institutions. | System |
| Core Multi-Tenant SaaS & School Management | `subscription_plans` | 8 | 3 | SaaS subscription tiers (Basic, Standard, Premium) and feature limits. | System |
| Core Multi-Tenant SaaS & School Management | `subscriptions` | 19 | 0 | School active subscription cycles, billing frequencies, and renewal dates. | System |
| Core Multi-Tenant SaaS & School Management | `payments` | 11 | 0 | Platform payment gateway transaction ledger (eSewa, Khalti, Bank transfers). | System |
| Academic Architecture & Curriculum Management | `classes` | 8 | 0 | Academic wings and grades (Nursery to Class 12). | System |
| Academic Architecture & Curriculum Management | `sections` | 8 | 0 | Classroom sections (Section A, B, C) with room allocations and capacities. | System |
| Academic Architecture & Curriculum Management | `subjects` | 13 | 0 | Curriculum subjects with statutory Nepal CDC/NEB theory and practical credit splits. | System |
| Academic Architecture & Curriculum Management | `timetables` | 12 | 0 | Master weekly institutional timetable and period schedule. | System |
| Academic Architecture & Curriculum Management | `teacher_allocations` | 10 | 0 | Mapping between teachers, classes, sections, and assigned subjects. | System |
| Academic Architecture & Curriculum Management | `exams` | 10 | 0 | Terminal examination definitions and schedules. | System |
| Academic Architecture & Curriculum Management | `exam_marks` | 12 | 0 | Student marks ledger enforcing the mandatory CDC 35% theory pass threshold. | System |
| Academic Architecture & Curriculum Management | `homework` | 17 | 0 | Daily homework assignments posted by teachers. | System |
| Academic Architecture & Curriculum Management | `student_homework_status` | 6 | 0 | Per-student homework submission and completion toggles. | System |
| Academic Architecture & Curriculum Management | `assignments` | 12 | 0 | Term practical coursework and project assignments. | System |
| Academic Architecture & Curriculum Management | `assignment_submissions` | 11 | 0 | Digital student coursework file uploads, teacher grades, and feedback. | System |
| Academic Architecture & Curriculum Management | `study_materials` | 10 | 0 | Downloadable syllabus outlines, lecture notes, and digital reference books. | System |
| Academic Architecture & Curriculum Management | `lesson_plans` | 13 | 0 | Teacher weekly instructional pacing and curriculum lesson plans. | System |
| Academic Architecture & Curriculum Management | `worksheets` | 10 | 0 | Curriculum practice worksheets repository. | System |
| Academic Architecture & Curriculum Management | `question_papers` | 12 | 0 | Examination question papers and archive. | System |
| Attendance & Leave Management | `student_attendance` | 10 | 0 | Daily student roll call attendance register. | System |
| Attendance & Leave Management | `staff_attendance` | 9 | 0 | Faculty and personnel daily check-in and check-out logs. | System |
| Attendance & Leave Management | `student_leave_applications` | 11 | 0 | Student leave applications and Principal approval workflows. | System |
| Attendance & Leave Management | `staff_leave_applications` | 13 | 0 | Faculty and staff leave applications and approval workflows. | System |
| Financial Accounting & Fees Engine | `fee_structures` | 13 | 0 | Class-wise and category-wise fee heads and billing schedules. | System |
| Financial Accounting & Fees Engine | `fee_invoices` | 23 | 0 | Student monthly fee billing invoices and collection records. | System |
| Financial Accounting & Fees Engine | `fee_discounts` | 13 | 0 | Scholarship policies, sibling concessions, and fee waivers. | System |
| Financial Accounting & Fees Engine | `fee_fines` | 12 | 0 | Late payment grace periods and penalty surcharge rules. | System |
| Financial Accounting & Fees Engine | `accounting_vouchers` | 13 | 0 | Relational double-entry bookkeeping vouchers (Payment, Receipt, Journal, Contra). | System |
| Financial Accounting & Fees Engine | `bank_accounts` | 11 | 0 | Institutional bank accounts registry. | System |
| Financial Accounting & Fees Engine | `bank_transactions` | 10 | 0 | Banking transaction log (cheque deposits, withdrawals, transfers). | System |
| Financial Accounting & Fees Engine | `school_expenses` | 12 | 0 | Operational expenditure ledger with category breakdowns. | System |
| Financial Accounting & Fees Engine | `school_income` | 12 | 0 | Non-fee institutional revenue ledger (donations, rentals, grants). | System |
| Financial Accounting & Fees Engine | `staff_salaries` | 13 | 0 | Monthly staff payroll disbursement records. | System |
| Institutional Records, Certificates & Documents | `school_certificates` | 13 | 0 | Issued certificates (Character, Transfer, Bonafide) with official serial numbers. | System |
| Institutional Records, Certificates & Documents | `student_certificates` | 9 | 0 | Certificate requisition requests and status tracking. | System |
| Institutional Records, Certificates & Documents | `school_documents` | 8 | 0 | Digital institutional regulatory document vault. | System |
| Communication & Support Ticketing | `school_notices` | 12 | 0 | Institutional notice board bulletins. | System |
| Communication & Support Ticketing | `parent_messages` | 9 | 0 | Direct teacher/principal messaging with parents. | System |
| Communication & Support Ticketing | `school_sms_logs` | 11 | 0 | Sparrow SMS gateway transmission log. | System |
| Communication & Support Ticketing | `support_tickets` | 11 | 0 | Platform customer support tickets from schools. | System |
| Communication & Support Ticketing | `support_ticket_replies` | 7 | 0 | Support ticket conversation replies. | System |
| System Configuration & Automation Rules | `system_settings` | 6 | 10 | Global SaaS platform configuration (SMTP, payment gateways, branding). | System |
| System Configuration & Automation Rules | `school_settings` | 15 | 1 | School-level institutional parameters (B.S. calendar, receipt prefix, currency). | System |
| System Configuration & Automation Rules | `school_automation_rules` | 8 | 0 | Rule-based event triggers (e.g. automated SMS on student absence). | System |
| Logging & Audit Trails | `activity_logs` | 9 | 22 | Global platform administrative immutable audit trail. | System |
| Logging & Audit Trails | `school_activity_logs` | 9 | 8 | Institutional operational audit trail. | System |
|  Backup & Pre-P0 Recovery Tables | `admin_backup_p0` | 8 | 0 | Snapshot of admin table taken prior to P0 remediation. | System |
|  Backup & Pre-P0 Recovery Tables | `schools_backup_p0` | 25 | 0 | Snapshot of schools table taken prior to P0 remediation. | System |
|  Backup & Pre-P0 Recovery Tables | `staff_members_backup_p0` | 19 | 0 | Snapshot of staff_members table taken prior to P0 remediation. | System |
|  Backup & Pre-P0 Recovery Tables | `students_backup_p0` | 35 | 0 | Snapshot of students table taken prior to P0 remediation. | System |
|  Backup & Pre-P0 Recovery Tables | `assignment_submissions_backup_p0` | 10 | 0 | Snapshot of assignment_submissions table taken prior to P0 remediation. | System |

---

### 3. Detailed Table-by-Table Schema Specifications

## 1. Authentication & Credential Sources

### Table: `admin`
**Description:** Platform Super Admin user accounts and system credentials.

- **Row Count:** 1 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `name` | `varchar(255)` | No | - | NULL | - | - |
| `email` | `varchar(255)` | No | UNI | NULL | - | - |
| `password_hash` | `varchar(255)` | No | - | NULL | - | - |
| `must_change_password` | `tinyint(1)` | No | - | `0` | - | - |
| `role` | `varchar(50)` | Yes | - | `Platform_Admin` | - | - |
| `status` | `varchar(50)` | Yes | - | `Active` | - | - |
| `last_login_at` | `datetime` | Yes | - | NULL | - | - |
| `created_at` | `datetime` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `email`: (email)

---

### Table: `staff_members`
**Description:** Institutional faculty and staff credentials across all school roles (School_Manager, Principal, Teacher, Accountant, Staff, Clerk).

- **Row Count:** 1 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `staff_code` | `varchar(50)` | No | - | NULL | - | - |
| `name` | `varchar(150)` | No | - | NULL | - | - |
| `nepali_name` | `varchar(150)` | Yes | - | NULL | - | - |
| `email` | `varchar(100)` | No | - | NULL | - | - |
| `password_hash` | `varchar(255)` | Yes | - | NULL | - | - |
| `must_change_password` | `tinyint(1)` | No | - | `0` | - | - |
| `phone` | `varchar(50)` | Yes | - | NULL | - | - |
| `role` | `enum('School_Manager','Principal','Teacher','Accountant','Staff','Clerk')` | No | - | `Teacher` | - | - |
| `designation` | `varchar(100)` | Yes | - | `Senior Faculty` | - | - |
| `department` | `varchar(100)` | Yes | - | `General Academics` | - | - |
| `qualification` | `varchar(255)` | Yes | - | `M.Ed. / Master Degree` | - | - |
| `experience` | `varchar(50)` | Yes | - | `5 Years` | - | - |
| `salary` | `decimal(10,2)` | Yes | - | `45000.00` | - | - |
| `attendance_rate` | `varchar(20)` | Yes | - | `98.0%` | - | - |
| `status` | `enum('Active','On_Leave','Resigned','Inactive')` | Yes | - | `Active` | - | - |
| `joining_date` | `varchar(50)` | Yes | - | `2075-04-01 BS` | - | - |
| `photo` | `varchar(255)` | Yes | - | `https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_staff`: (school_id, role)

---

### Table: `students`
**Description:** Enrolled student admissions, guardian information, and student portal credentials.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `student_code` | `varchar(50)` | No | MUL | NULL | - | - |
| `roll_no` | `varchar(20)` | No | - | NULL | - | - |
| `name` | `varchar(150)` | No | - | NULL | - | - |
| `nepali_name` | `varchar(150)` | Yes | - | NULL | - | - |
| `gender` | `enum('Male','Female','Other')` | Yes | - | `Male` | - | - |
| `class_id` | `int` | No | - | NULL | - | - |
| `section_id` | `int` | Yes | - | NULL | - | - |
| `class_name` | `varchar(100)` | Yes | - | `Class 10 (SEE)` | - | - |
| `section_name` | `varchar(50)` | Yes | - | `A` | - | - |
| `admission_no` | `varchar(50)` | No | - | NULL | - | - |
| `admission_year` | `varchar(50)` | Yes | - | `2079 BS` | - | - |
| `dob_bs` | `varchar(50)` | Yes | - | `2067-04-15 BS` | - | - |
| `dob_ad` | `varchar(50)` | Yes | - | `2010-07-30` | - | - |
| `blood_group` | `varchar(10)` | Yes | - | `B+` | - | - |
| `house` | `varchar(50)` | Yes | - | `Sagarmatha` | - | - |
| `father_name` | `varchar(150)` | Yes | - | NULL | - | - |
| `mother_name` | `varchar(150)` | Yes | - | NULL | - | - |
| `guardian_name` | `varchar(150)` | Yes | - | NULL | - | - |
| `parent_phone` | `varchar(50)` | Yes | - | `+977 9851034567` | - | - |
| `guardian_phone` | `varchar(50)` | Yes | - | NULL | - | - |
| `email` | `varchar(100)` | Yes | - | NULL | - | - |
| `password_hash` | `varchar(255)` | Yes | - | NULL | - | - |
| `must_change_password` | `tinyint(1)` | No | - | `0` | - | - |
| `address` | `varchar(255)` | Yes | - | `Maharajgunj-3, Kathmandu` | - | - |
| `transport_route` | `varchar(150)` | Yes | - | `Bus Route #02` | - | - |
| `attendance_rate` | `decimal(5,2)` | Yes | - | `96.80` | - | - |
| `fee_status` | `enum('Paid','Partial','Overdue')` | Yes | - | `Paid` | - | - |
| `fee_category` | `varchar(50)` | Yes | - | `Regular` | - | - |
| `fee_due` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `gpa` | `varchar(20)` | Yes | - | `3.92` | - | - |
| `neb_symbol_no` | `varchar(50)` | Yes | - | `27014001A` | - | - |
| `status` | `enum('Active','Graduated','Suspended','Transferred','Inactive')` | Yes | - | `Active` | - | - |
| `photo` | `varchar(255)` | Yes | - | `https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=150` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_student`: (school_id, class_id)
- `idx_student_code`: (student_code)

---

### Table: `users`
**Description:** Legacy generic platform users table (dormant in current runtime, replaced by admin/staff_members/students).

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | PRI | NULL | auto_increment | - |
| `name` | `varchar(255)` | No | - | NULL | - | - |
| `email` | `varchar(255)` | No | UNI | NULL | - | - |
| `password_hash` | `varchar(255)` | No | - | NULL | - | - |
| `phone` | `varchar(20)` | Yes | - | NULL | - | - |
| `role` | `varchar(50)` | No | - | NULL | - | Super Admin, Support, Principal, Accountant, Teacher, Student |
| `organization` | `varchar(255)` | Yes | - | NULL | - | Name of the school or platform team |
| `two_factor_enabled` | `tinyint(1)` | Yes | - | `0` | - | - |
| `last_active_at` | `timestamp` | Yes | - | NULL | - | - |
| `status` | `enum('Active','Inactive','Suspended')` | Yes | - | `Active` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |
| `updated_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED on update CURRENT_TIMESTAMP | - |
| `deleted_at` | `timestamp` | Yes | - | NULL | - | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `email`: (email)

---

## 2. Core Multi-Tenant SaaS & School Management

### Table: `schools`
**Description:** Central multi-tenant registry of all affiliated school institutions.

- **Row Count:** 1 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_code` | `varchar(100)` | No | UNI | NULL | - | - |
| `name` | `varchar(255)` | No | - | NULL | - | - |
| `province` | `varchar(100)` | Yes | - | NULL | - | - |
| `city` | `varchar(100)` | Yes | - | NULL | - | - |
| `address` | `varchar(255)` | Yes | - | NULL | - | - |
| `contact_person` | `varchar(255)` | Yes | - | NULL | - | - |
| `phone` | `varchar(50)` | Yes | - | NULL | - | - |
| `email` | `varchar(255)` | Yes | - | NULL | - | - |
| `finance_contact` | `varchar(255)` | Yes | - | NULL | - | - |
| `finance_phone` | `varchar(50)` | Yes | - | NULL | - | - |
| `finance_email` | `varchar(255)` | Yes | - | NULL | - | - |
| `it_contact` | `varchar(255)` | Yes | - | NULL | - | - |
| `it_phone` | `varchar(50)` | Yes | - | NULL | - | - |
| `it_email` | `varchar(255)` | Yes | - | NULL | - | - |
| `student_count` | `int` | Yes | - | `0` | - | - |
| `teacher_count` | `int` | Yes | - | `0` | - | - |
| `plan_id` | `int` | Yes | MUL | NULL | - | - |
| `plan_tier` | `varchar(100)` | Yes | - | NULL | - | - |
| `monthly_billing_npr` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `monthly_billing` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `joined_date` | `date` | Yes | - | NULL | - | - |
| `renewal_date` | `date` | Yes | - | NULL | - | - |
| `status` | `varchar(50)` | Yes | - | `Active` | - | - |
| `created_at` | `datetime` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `school_code`: (school_code)
- `fk_schools_plan`: (plan_id)

**Foreign Keys:**
- `plan_id` references `subscription_plans(id)` [Constraint: `fk_schools_plan`]

---

### Table: `subscription_plans`
**Description:** SaaS subscription tiers (Basic, Standard, Premium) and feature limits.

- **Row Count:** 3 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `name` | `varchar(100)` | No | - | NULL | - | - |
| `price_npr` | `decimal(10,2)` | No | - | NULL | - | - |
| `description` | `varchar(255)` | Yes | - | NULL | - | - |
| `max_students` | `int` | Yes | - | NULL | - | - |
| `features` | `text` | Yes | - | NULL | - | - |
| `status` | `varchar(50)` | Yes | - | `Active` | - | - |
| `created_at` | `datetime` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)

---

### Table: `subscriptions`
**Description:** School active subscription cycles, billing frequencies, and renewal dates.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `plan_id` | `int` | No | MUL | NULL | - | - |
| `billing_cycle` | `enum('Monthly','Quarterly','Yearly')` | Yes | - | `Monthly` | - | - |
| `billing_mode` | `varchar(100)` | Yes | - | `Monthly Advance` | - | - |
| `price_npr` | `decimal(10,2)` | No | - | `0.00` | - | - |
| `start_date` | `date` | No | - | NULL | - | - |
| `current_period_start` | `date` | No | - | NULL | - | - |
| `current_period_end` | `date` | No | - | NULL | - | - |
| `renewal_date` | `date` | No | MUL | NULL | - | - |
| `expiry_date` | `date` | Yes | - | NULL | - | - |
| `trial_ends_at` | `date` | Yes | - | NULL | - | - |
| `status` | `enum('Active','Trial','Suspended','Cancelled','Expired')` | Yes | MUL | `Active` | - | - |
| `payment_status` | `enum('Paid','Pending','Overdue','Waived')` | Yes | - | `Paid` | - | - |
| `payment_reference` | `varchar(100)` | Yes | - | NULL | - | - |
| `auto_debit` | `tinyint(1)` | Yes | - | `1` | - | - |
| `notes` | `text` | Yes | - | NULL | - | - |
| `created_at` | `datetime` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |
| `updated_at` | `datetime` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED on update CURRENT_TIMESTAMP | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `fk_subscriptions_plan`: (plan_id)
- `idx_subscriptions_school`: (school_id)
- `idx_subscriptions_status`: (status)
- `idx_subscriptions_renewal`: (renewal_date)

**Foreign Keys:**
- `plan_id` references `subscription_plans(id)` [Constraint: `fk_subscriptions_plan`]
- `school_id` references `schools(id)` [Constraint: `fk_subscriptions_school`]

---

### Table: `payments`
**Description:** Platform payment gateway transaction ledger (eSewa, Khalti, Bank transfers).

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `reference_no` | `varchar(100)` | Yes | UNI | NULL | - | - |
| `amount` | `decimal(10,2)` | No | - | NULL | - | - |
| `gateway` | `varchar(100)` | Yes | - | NULL | - | - |
| `payment_date` | `datetime` | Yes | - | NULL | - | - |
| `status` | `varchar(50)` | Yes | - | `Settled` | - | - |
| `billing_period` | `varchar(50)` | Yes | - | NULL | - | - |
| `invoice_url` | `varchar(255)` | Yes | - | NULL | - | - |
| `notes` | `text` | Yes | - | NULL | - | - |
| `created_at` | `datetime` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `reference_no`: (reference_no)
- `school_id`: (school_id)

**Foreign Keys:**
- `school_id` references `schools(id)` [Constraint: `payments_ibfk_1`]

---

## 3. Academic Architecture & Curriculum Management

### Table: `classes`
**Description:** Academic wings and grades (Nursery to Class 12).

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `name` | `varchar(100)` | No | - | NULL | - | - |
| `wing` | `varchar(100)` | Yes | - | `Senior Wing` | - | - |
| `numeric_order` | `int` | Yes | - | `1` | - | - |
| `room_no` | `varchar(50)` | Yes | - | `Room 101` | - | - |
| `tuition_fee` | `decimal(10,2)` | Yes | - | `18000.00` | - | - |
| `status` | `enum('Active','Inactive')` | Yes | - | `Active` | - | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_class`: (school_id)

---

### Table: `sections`
**Description:** Classroom sections (Section A, B, C) with room allocations and capacities.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `class_id` | `int` | No | - | NULL | - | - |
| `name` | `varchar(50)` | No | - | NULL | - | - |
| `capacity` | `int` | Yes | - | `45` | - | - |
| `class_teacher_id` | `int` | Yes | - | NULL | - | - |
| `room_no` | `varchar(50)` | Yes | - | `Room 401` | - | - |
| `status` | `enum('Active','Inactive')` | Yes | - | `Active` | - | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_section`: (school_id, class_id)

---

### Table: `subjects`
**Description:** Curriculum subjects with statutory Nepal CDC/NEB theory and practical credit splits.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `class_id` | `int` | No | - | NULL | - | - |
| `subject_code` | `varchar(50)` | No | - | NULL | - | - |
| `name` | `varchar(150)` | No | - | NULL | - | - |
| `nepali_name` | `varchar(150)` | Yes | - | NULL | - | - |
| `credit_hours` | `decimal(4,1)` | Yes | - | `4.0` | - | - |
| `numeric_order` | `int` | Yes | - | `1` | - | - |
| `theory_cutoff` | `int` | Yes | - | `27` | - | - |
| `theory_full_marks` | `int` | Yes | - | `75` | - | - |
| `practical_full_marks` | `int` | Yes | - | `25` | - | - |
| `is_optional` | `tinyint(1)` | Yes | - | `0` | - | - |
| `status` | `enum('Active','Inactive')` | Yes | - | `Active` | - | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_subject`: (school_id, class_id)

---

### Table: `timetables`
**Description:** Master weekly institutional timetable and period schedule.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `class_id` | `int` | No | - | NULL | - | - |
| `section_id` | `int` | No | - | NULL | - | - |
| `day_of_week` | `enum('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday')` | No | - | NULL | - | - |
| `period_no` | `int` | No | - | NULL | - | - |
| `period_time` | `varchar(50)` | No | - | NULL | - | - |
| `subject_name` | `varchar(150)` | No | - | NULL | - | - |
| `teacher_name` | `varchar(150)` | No | - | NULL | - | - |
| `room_no` | `varchar(50)` | Yes | - | `Room 401` | - | - |
| `tag` | `varchar(50)` | Yes | - | `general` | - | - |
| `status` | `enum('Active','Inactive')` | Yes | - | `Active` | - | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_schedule`: (school_id, class_id, day_of_week)

---

### Table: `teacher_allocations`
**Description:** Mapping between teachers, classes, sections, and assigned subjects.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `teacher_id` | `int` | No | - | NULL | - | - |
| `class_id` | `int` | No | - | NULL | - | - |
| `section_id` | `int` | Yes | - | NULL | - | - |
| `subject_id` | `int` | Yes | - | NULL | - | - |
| `subject_name` | `varchar(150)` | No | - | NULL | - | - |
| `is_class_teacher` | `tinyint(1)` | Yes | - | `0` | - | - |
| `academic_year` | `varchar(50)` | Yes | - | `2083-84 BS` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_tch_alloc`: (school_id, teacher_id, class_id)

---

### Table: `exams`
**Description:** Terminal examination definitions and schedules.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `name` | `varchar(150)` | No | - | NULL | - | - |
| `term` | `varchar(50)` | Yes | - | `First Terminal` | - | - |
| `academic_year` | `varchar(50)` | Yes | - | `2083-84 BS` | - | - |
| `start_date` | `varchar(50)` | Yes | - | `2083-07-28` | - | - |
| `end_date` | `varchar(50)` | Yes | - | `2083-08-08` | - | - |
| `total_marks` | `int` | Yes | - | `100` | - | - |
| `status` | `enum('Scheduled','Ongoing','Completed','Published')` | Yes | - | `Published` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_exams`: (school_id)

---

### Table: `exam_marks`
**Description:** Student marks ledger enforcing the mandatory CDC 35% theory pass threshold.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `exam_id` | `int` | No | - | NULL | - | - |
| `student_id` | `int` | No | - | NULL | - | - |
| `subject_id` | `int` | No | - | NULL | - | - |
| `theory_marks` | `decimal(5,2)` | Yes | - | `0.00` | - | - |
| `practical_marks` | `decimal(5,2)` | Yes | - | `0.00` | - | - |
| `total_marks` | `decimal(5,2)` | Yes | - | `0.00` | - | - |
| `grade` | `varchar(10)` | Yes | - | `A+` | - | - |
| `grade_point` | `decimal(3,2)` | Yes | - | `4.00` | - | - |
| `remarks` | `varchar(255)` | Yes | - | `Outstanding performance` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `uk_exam_marks_st`: (school_id, exam_id, student_id, subject_id)
- `idx_exam_student`: (school_id, exam_id, student_id)

---

### Table: `homework`
**Description:** Daily homework assignments posted by teachers.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `homework_code` | `varchar(50)` | No | - | NULL | - | - |
| `class_id` | `int` | No | - | NULL | - | - |
| `section_id` | `int` | No | - | NULL | - | - |
| `class_name` | `varchar(100)` | Yes | - | `Class 10-A (SEE)` | - | - |
| `subject_name` | `varchar(150)` | No | - | NULL | - | - |
| `title` | `varchar(255)` | No | - | NULL | - | - |
| `description` | `text` | Yes | - | NULL | - | - |
| `teacher_name` | `varchar(150)` | No | - | NULL | - | - |
| `assigned_date` | `varchar(50)` | Yes | - | `22 Bhadra 2083` | - | - |
| `due_date` | `varchar(50)` | Yes | - | `26 Bhadra 2083` | - | - |
| `total_students` | `int` | Yes | - | `42` | - | - |
| `submitted_count` | `int` | Yes | - | `39` | - | - |
| `pending_count` | `int` | Yes | - | `3` | - | - |
| `status` | `enum('Active','Evaluated','Archived')` | Yes | - | `Active` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_hw`: (school_id, class_id)

---

### Table: `student_homework_status`
**Description:** Per-student homework submission and completion toggles.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `homework_id` | `int` | No | - | NULL | - | - |
| `student_id` | `int` | No | - | NULL | - | - |
| `is_completed` | `tinyint(1)` | Yes | - | `1` | - | - |
| `completed_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `uk_hw_student`: (school_id, homework_id, student_id)
- `idx_hw_stat_st`: (school_id, student_id)

---

### Table: `assignments`
**Description:** Term practical coursework and project assignments.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `class_id` | `int` | No | - | NULL | - | - |
| `subject_name` | `varchar(150)` | No | - | NULL | - | - |
| `title` | `varchar(255)` | No | - | NULL | - | - |
| `description` | `text` | Yes | - | NULL | - | - |
| `assigned_date` | `varchar(50)` | Yes | - | `2083-08-15` | - | - |
| `due_date` | `varchar(50)` | Yes | - | `2083-08-25` | - | - |
| `max_marks` | `int` | Yes | - | `25` | - | - |
| `submissions_count` | `int` | Yes | - | `38` | - | - |
| `status` | `enum('Active','Graded','Closed')` | Yes | - | `Active` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_assign`: (school_id, class_id)

---

### Table: `assignment_submissions`
**Description:** Digital student coursework file uploads, teacher grades, and feedback.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `assignment_id` | `int` | No | - | NULL | - | - |
| `student_id` | `int` | No | - | NULL | - | - |
| `file_path` | `varchar(255)` | Yes | - | NULL | - | - |
| `original_filename` | `varchar(255)` | Yes | - | NULL | - | - |
| `submission_text` | `text` | Yes | - | NULL | - | - |
| `marks_obtained` | `decimal(5,2)` | Yes | - | NULL | - | - |
| `feedback` | `text` | Yes | - | NULL | - | - |
| `status` | `enum('Pending','Submitted','Graded','Returned')` | Yes | - | `Submitted` | - | - |
| `submitted_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `uk_assign_student`: (school_id, assignment_id, student_id)
- `idx_sub_student`: (school_id, student_id)

---

### Table: `study_materials`
**Description:** Downloadable syllabus outlines, lecture notes, and digital reference books.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `class_id` | `int` | No | - | NULL | - | - |
| `subject_name` | `varchar(150)` | No | - | NULL | - | - |
| `title` | `varchar(255)` | No | - | NULL | - | - |
| `file_type` | `varchar(50)` | Yes | - | `PDF Document` | - | - |
| `file_size` | `varchar(50)` | Yes | - | `4.2 MB` | - | - |
| `downloads` | `int` | Yes | - | `184` | - | - |
| `uploaded_by` | `varchar(150)` | Yes | - | `Mrs. Sunita Shrestha` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_mat`: (school_id, class_id)

---

### Table: `lesson_plans`
**Description:** Teacher weekly instructional pacing and curriculum lesson plans.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `teacher_id` | `int` | No | - | NULL | - | - |
| `class_id` | `int` | No | - | NULL | - | - |
| `subject_name` | `varchar(150)` | No | - | NULL | - | - |
| `chapter_no` | `varchar(50)` | Yes | - | `Unit 3` | - | - |
| `chapter_title` | `varchar(255)` | No | - | NULL | - | - |
| `learning_objectives` | `text` | No | - | NULL | - | - |
| `teaching_aids` | `varchar(255)` | Yes | - | `Smart Board, CDC Textbook, GeoGebra Simulations` | - | - |
| `evaluation_method` | `varchar(255)` | Yes | - | `Oral Questions & Daily Practice Sheet` | - | - |
| `duration_periods` | `int` | Yes | - | `4` | - | - |
| `status` | `enum('Draft','Submitted','Approved','Completed')` | Yes | - | `Approved` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_lp_tch`: (school_id, teacher_id, class_id)

---

### Table: `worksheets`
**Description:** Curriculum practice worksheets repository.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `teacher_id` | `int` | No | - | NULL | - | - |
| `class_id` | `int` | No | - | NULL | - | - |
| `subject_name` | `varchar(150)` | No | - | NULL | - | - |
| `topic` | `varchar(255)` | No | - | NULL | - | - |
| `difficulty` | `enum('Standard','Advanced','Remedial')` | Yes | - | `Standard` | - | - |
| `total_items` | `int` | Yes | - | `15` | - | - |
| `content` | `text` | Yes | - | NULL | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_ws_tch`: (school_id, teacher_id)

---

### Table: `question_papers`
**Description:** Examination question papers and archive.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `teacher_id` | `int` | No | - | NULL | - | - |
| `class_id` | `int` | No | - | NULL | - | - |
| `subject_name` | `varchar(150)` | No | - | NULL | - | - |
| `exam_name` | `varchar(150)` | Yes | - | `Class Test / Model Exam` | - | - |
| `full_marks` | `int` | Yes | - | `75` | - | - |
| `pass_marks` | `int` | Yes | - | `27` | - | - |
| `duration` | `varchar(50)` | Yes | - | `3 Hours (180 mins)` | - | - |
| `specification_grid` | `varchar(255)` | Yes | - | `CDC Nepal Grade 10 Specification Grid` | - | - |
| `questions_json` | `text` | Yes | - | NULL | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_qp_tch`: (school_id, teacher_id)

---

## 4. Attendance & Leave Management

### Table: `student_attendance`
**Description:** Daily student roll call attendance register.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `student_id` | `int` | No | - | NULL | - | - |
| `class_id` | `int` | No | - | NULL | - | - |
| `attendance_date` | `date` | No | - | NULL | - | - |
| `attendance_date_bs` | `varchar(50)` | Yes | - | `2083-08-15` | - | - |
| `status` | `enum('Present','Absent','Late','Leave')` | No | - | `Present` | - | - |
| `sms_sent` | `tinyint(1)` | Yes | - | `1` | - | - |
| `remarks` | `varchar(255)` | Yes | - | NULL | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `uk_student_day`: (school_id, student_id, attendance_date)
- `idx_att_date`: (school_id, attendance_date)

---

### Table: `staff_attendance`
**Description:** Faculty and personnel daily check-in and check-out logs.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `staff_id` | `int` | No | - | NULL | - | - |
| `attendance_date` | `date` | No | - | NULL | - | - |
| `check_in` | `varchar(20)` | Yes | - | `09:28 AM` | - | - |
| `check_out` | `varchar(20)` | Yes | - | `04:32 PM` | - | - |
| `status` | `enum('Present','Late','Half_Day','Absent','On_Leave')` | Yes | - | `Present` | - | - |
| `remarks` | `varchar(255)` | Yes | - | `Biometric terminal Maharajgunj Main Gate` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `uk_staff_day`: (school_id, staff_id, attendance_date)
- `idx_staff_att`: (school_id, attendance_date)

---

### Table: `student_leave_applications`
**Description:** Student leave applications and Principal approval workflows.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `student_id` | `int` | No | - | NULL | - | - |
| `leave_type` | `enum('Sick Leave','Family Emergency','Festival / Cultural','Medical Appointment','Other')` | Yes | - | `Sick Leave` | - | - |
| `start_date` | `date` | No | - | NULL | - | - |
| `end_date` | `date` | No | - | NULL | - | - |
| `days_count` | `int` | Yes | - | `1` | - | - |
| `reason` | `text` | No | - | NULL | - | - |
| `status` | `enum('Pending','Approved','Rejected')` | Yes | - | `Pending` | - | - |
| `reviewed_by` | `varchar(150)` | Yes | - | NULL | - | - |
| `applied_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_leave_st`: (school_id, student_id)

---

### Table: `staff_leave_applications`
**Description:** Faculty and staff leave applications and approval workflows.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `staff_id` | `int` | No | - | NULL | - | - |
| `leave_type` | `enum('Casual Leave','Sick Leave','Festival Leave','Maternity/Paternity','Duty Leave')` | Yes | - | `Casual Leave` | - | - |
| `start_date` | `date` | No | - | NULL | - | - |
| `end_date` | `date` | No | - | NULL | - | - |
| `days_count` | `int` | Yes | - | `1` | - | - |
| `reason` | `text` | No | - | NULL | - | - |
| `substitute_teacher_id` | `int` | Yes | - | NULL | - | - |
| `substitute_notes` | `varchar(255)` | Yes | - | NULL | - | - |
| `status` | `enum('Pending','Approved','Rejected')` | Yes | - | `Pending` | - | - |
| `approved_by` | `varchar(150)` | Yes | - | NULL | - | - |
| `applied_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_leave_staff`: (school_id, staff_id)

---

## 5. Financial Accounting & Fees Engine

### Table: `fee_structures`
**Description:** Class-wise and category-wise fee heads and billing schedules.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `class_id` | `int` | No | - | NULL | - | - |
| `class_name` | `varchar(100)` | No | - | NULL | - | - |
| `monthly_tuition` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `quarterly_tuition` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `lab_fee` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `computer_fee` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `exam_fee` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `sports_fee` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `total_quarterly` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `academic_session` | `varchar(50)` | Yes | - | `2083-84 BS` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_fee_struct`: (school_id, class_id)

---

### Table: `fee_invoices`
**Description:** Student monthly fee billing invoices and collection records.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `student_id` | `int` | No | - | NULL | - | - |
| `invoice_no` | `varchar(50)` | No | UNI | NULL | - | - |
| `receipt_no` | `varchar(50)` | Yes | - | NULL | - | - |
| `quarter` | `varchar(100)` | Yes | - | `Quarter 2 (Shrawan - Ashwin 2083)` | - | - |
| `quarter_term` | `varchar(100)` | Yes | - | `Quarter 2 (Shrawan - Ashwin 2083)` | - | - |
| `tuition_fee` | `decimal(10,2)` | Yes | - | `18000.00` | - | - |
| `transport_fee` | `decimal(10,2)` | Yes | - | `4500.00` | - | - |
| `lab_fee` | `decimal(10,2)` | Yes | - | `2000.00` | - | - |
| `activity_fee` | `decimal(10,2)` | Yes | - | `1500.00` | - | - |
| `total_amount` | `decimal(10,2)` | Yes | - | `26000.00` | - | - |
| `discount` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `fine` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `net_payable` | `decimal(10,2)` | Yes | - | `26000.00` | - | - |
| `paid_amount` | `decimal(10,2)` | Yes | - | `26000.00` | - | - |
| `due_amount` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `payment_mode` | `varchar(50)` | Yes | - | `eSewa Wallet (Digital Pay)` | - | - |
| `transaction_id` | `varchar(100)` | Yes | - | NULL | - | - |
| `payment_date` | `varchar(50)` | Yes | - | `2026-08-15` | - | - |
| `issue_date` | `varchar(50)` | Yes | - | `2026-08-15` | - | - |
| `status` | `enum('Paid','Partial','Overdue')` | Yes | - | `Paid` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `invoice_no`: (invoice_no)
- `idx_school_invoice`: (school_id, student_id)

---

### Table: `fee_discounts`
**Description:** Scholarship policies, sibling concessions, and fee waivers.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `student_id` | `int` | No | - | NULL | - | - |
| `student_name` | `varchar(150)` | No | - | NULL | - | - |
| `class_name` | `varchar(100)` | Yes | - | `Class 10 (SEE)` | - | - |
| `discount_type` | `varchar(100)` | No | - | NULL | - | - |
| `code` | `varchar(50)` | Yes | - | `MERIT10` | - | - |
| `percentage` | `decimal(5,2)` | Yes | - | `0.00` | - | - |
| `amount` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `reason` | `varchar(255)` | Yes | - | `Academic Excellence / Merit Scholarship` | - | - |
| `approved_by` | `varchar(150)` | Yes | - | `Dr. Ram Bahadur Thapa (Principal)` | - | - |
| `status` | `enum('Active','Expired','Revoked')` | Yes | - | `Active` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_disc`: (school_id, student_id)

---

### Table: `fee_fines`
**Description:** Late payment grace periods and penalty surcharge rules.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `student_id` | `int` | No | - | NULL | - | - |
| `student_name` | `varchar(150)` | No | - | NULL | - | - |
| `invoice_no` | `varchar(50)` | Yes | - | NULL | - | - |
| `fine_reason` | `varchar(255)` | No | - | NULL | - | - |
| `amount` | `decimal(10,2)` | No | - | NULL | - | - |
| `applied_date` | `varchar(50)` | Yes | - | `2083-08-25` | - | - |
| `status` | `enum('Pending','Paid','Waived')` | Yes | - | `Pending` | - | - |
| `waived_by` | `varchar(150)` | Yes | - | NULL | - | - |
| `waiver_reason` | `varchar(255)` | Yes | - | NULL | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_fine`: (school_id, student_id)

---

### Table: `accounting_vouchers`
**Description:** Relational double-entry bookkeeping vouchers (Payment, Receipt, Journal, Contra).

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `voucher_no` | `varchar(50)` | No | UNI | NULL | - | - |
| `voucher_type` | `enum('Payment','Receipt','Journal','Contra')` | No | - | NULL | - | - |
| `voucher_date` | `varchar(50)` | Yes | - | `2083-08-15` | - | - |
| `debit_account` | `varchar(150)` | No | - | NULL | - | - |
| `credit_account` | `varchar(150)` | No | - | NULL | - | - |
| `amount` | `decimal(12,2)` | No | - | NULL | - | - |
| `narration` | `text` | No | - | NULL | - | - |
| `prepared_by` | `varchar(150)` | Yes | - | `Gopal Krishna Shrestha (Accountant)` | - | - |
| `approved_by` | `varchar(150)` | Yes | - | `School Manager` | - | - |
| `status` | `enum('Approved','Pending','Rejected')` | Yes | - | `Approved` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `voucher_no`: (voucher_no)
- `idx_school_vch`: (school_id, voucher_type)

---

### Table: `bank_accounts`
**Description:** Institutional bank accounts registry.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `bank_name` | `varchar(150)` | No | - | NULL | - | - |
| `account_name` | `varchar(150)` | No | - | NULL | - | - |
| `account_number` | `varchar(100)` | No | - | NULL | - | - |
| `branch` | `varchar(100)` | Yes | - | `Maharajgunj Branch` | - | - |
| `account_type` | `enum('Current','Escrow','Savings')` | Yes | - | `Current` | - | - |
| `opening_balance` | `decimal(12,2)` | Yes | - | `0.00` | - | - |
| `current_balance` | `decimal(12,2)` | Yes | - | `0.00` | - | - |
| `status` | `enum('Active','Inactive')` | Yes | - | `Active` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_bank`: (school_id)

---

### Table: `bank_transactions`
**Description:** Banking transaction log (cheque deposits, withdrawals, transfers).

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `bank_account_id` | `int` | No | - | NULL | - | - |
| `transaction_type` | `enum('Deposit','Withdrawal','Transfer')` | No | - | NULL | - | - |
| `amount` | `decimal(12,2)` | No | - | NULL | - | - |
| `reference_no` | `varchar(100)` | Yes | - | NULL | - | - |
| `description` | `varchar(255)` | No | - | NULL | - | - |
| `transaction_date` | `varchar(50)` | Yes | - | `2083-08-15` | - | - |
| `reconciled` | `tinyint(1)` | Yes | - | `1` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_btxn`: (school_id, bank_account_id)

---

### Table: `school_expenses`
**Description:** Operational expenditure ledger with category breakdowns.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `voucher_no` | `varchar(50)` | No | UNI | NULL | - | - |
| `category` | `varchar(100)` | No | - | `Utilities` | - | - |
| `title` | `varchar(255)` | No | - | NULL | - | - |
| `amount` | `decimal(10,2)` | No | - | NULL | - | - |
| `payment_method` | `varchar(50)` | Yes | - | `ConnectIPS / Bank Transfer` | - | - |
| `expense_date` | `varchar(50)` | Yes | - | `2083-08-10` | - | - |
| `paid_to` | `varchar(150)` | No | - | NULL | - | - |
| `approved_by` | `varchar(150)` | Yes | - | `School Manager` | - | - |
| `status` | `enum('Approved','Pending','Rejected')` | Yes | - | `Approved` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `voucher_no`: (voucher_no)
- `idx_school_expense`: (school_id, category)

---

### Table: `school_income`
**Description:** Non-fee institutional revenue ledger (donations, rentals, grants).

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `receipt_no` | `varchar(50)` | No | UNI | NULL | - | - |
| `source_head` | `varchar(100)` | No | - | NULL | - | - |
| `title` | `varchar(255)` | No | - | NULL | - | - |
| `amount` | `decimal(12,2)` | No | - | NULL | - | - |
| `payment_mode` | `varchar(50)` | Yes | - | `Cash` | - | - |
| `income_date` | `varchar(50)` | Yes | - | `2083-08-15` | - | - |
| `received_from` | `varchar(150)` | No | - | NULL | - | - |
| `remarks` | `text` | Yes | - | NULL | - | - |
| `recorded_by` | `varchar(150)` | Yes | - | `Chief Accountant` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `receipt_no`: (receipt_no)
- `idx_school_inc`: (school_id, source_head)

---

### Table: `staff_salaries`
**Description:** Monthly staff payroll disbursement records.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `staff_id` | `int` | No | - | NULL | - | - |
| `salary_month` | `varchar(50)` | No | - | NULL | - | - |
| `basic_salary` | `decimal(10,2)` | No | - | NULL | - | - |
| `allowance` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `deduction` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `net_salary` | `decimal(10,2)` | No | - | NULL | - | - |
| `status` | `enum('Paid','Pending','Processing')` | Yes | - | `Paid` | - | - |
| `paid_date` | `varchar(50)` | Yes | - | `2083-08-01` | - | - |
| `payment_method` | `varchar(100)` | Yes | - | `Direct Nabil Bank Transfer` | - | - |
| `transaction_ref` | `varchar(100)` | Yes | - | `NABIL/SAL/2083-08/109` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_staff_sal`: (school_id, salary_month)

---

## 6. Institutional Records, Certificates & Documents

### Table: `school_certificates`
**Description:** Issued certificates (Character, Transfer, Bonafide) with official serial numbers.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `student_id` | `int` | No | - | NULL | - | - |
| `cert_no` | `varchar(50)` | No | UNI | NULL | - | - |
| `cert_type` | `varchar(150)` | No | - | `Character Certificate` | - | - |
| `certificate_type` | `varchar(150)` | Yes | - | NULL | - | - |
| `purpose` | `varchar(255)` | Yes | - | NULL | - | - |
| `issue_date` | `varchar(50)` | Yes | - | `2083-08-15` | - | - |
| `conduct` | `varchar(100)` | Yes | - | `Good Moral Character` | - | - |
| `remarks` | `varchar(255)` | Yes | - | `Issued upon successful completion of academic session` | - | - |
| `issued_by` | `varchar(150)` | Yes | - | `Dr. Ram Bahadur Thapa (Principal)` | - | - |
| `status` | `enum('Issued','Pending','Approved','Rejected','Revoked')` | Yes | - | `Pending` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `cert_no`: (cert_no)
- `idx_school_cert`: (school_id, student_id)

---

### Table: `student_certificates`
**Description:** Certificate requisition requests and status tracking.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `student_id` | `int` | No | - | NULL | - | - |
| `certificate_type` | `varchar(100)` | No | - | NULL | - | - |
| `certificate_no` | `varchar(100)` | No | - | NULL | - | - |
| `issue_date` | `varchar(50)` | No | - | NULL | - | - |
| `conduct` | `varchar(100)` | Yes | - | `Good Moral Character` | - | - |
| `remarks` | `text` | Yes | - | NULL | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_cert`: (school_id, student_id)

---

### Table: `school_documents`
**Description:** Digital institutional regulatory document vault.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `title` | `varchar(255)` | No | - | NULL | - | - |
| `category` | `varchar(100)` | Yes | - | `Accreditation` | - | - |
| `file_type` | `varchar(50)` | Yes | - | `PDF Document` | - | - |
| `file_size` | `varchar(50)` | Yes | - | `2.4 MB` | - | - |
| `uploaded_by` | `varchar(150)` | Yes | - | `School Administration` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_doc`: (school_id, category)

---

## 7. Communication & Support Ticketing

### Table: `school_notices`
**Description:** Institutional notice board bulletins.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `notice_code` | `varchar(50)` | No | - | NULL | - | - |
| `title` | `varchar(255)` | No | - | NULL | - | - |
| `category` | `varchar(100)` | Yes | - | `Academic / Exam` | - | - |
| `audience` | `varchar(100)` | Yes | - | `Students & Parents` | - | - |
| `published_date` | `varchar(50)` | Yes | - | `20 Bhadra 2083` | - | - |
| `author` | `varchar(100)` | Yes | - | `School Administration` | - | - |
| `content` | `text` | Yes | - | NULL | - | - |
| `views` | `int` | Yes | - | `1420` | - | - |
| `status` | `enum('Active','Urgent','Archived')` | Yes | - | `Active` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_notices`: (school_id, status)

---

### Table: `parent_messages`
**Description:** Direct teacher/principal messaging with parents.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `student_id` | `int` | Yes | - | NULL | - | - |
| `parent_name` | `varchar(150)` | No | - | NULL | - | - |
| `phone` | `varchar(50)` | No | - | NULL | - | - |
| `message_text` | `text` | No | - | NULL | - | - |
| `status` | `enum('Sent','Failed','Pending')` | Yes | - | `Sent` | - | - |
| `sent_by` | `varchar(100)` | Yes | - | `Principal` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_msg`: (school_id)

---

### Table: `school_sms_logs`
**Description:** Sparrow SMS gateway transmission log.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `student_id` | `int` | Yes | - | NULL | - | - |
| `recipient_phone` | `varchar(50)` | No | - | NULL | - | - |
| `recipient_name` | `varchar(150)` | No | - | NULL | - | - |
| `message_text` | `text` | No | - | NULL | - | - |
| `sms_gateway` | `varchar(50)` | Yes | - | `Sparrow SMS Nepal` | - | - |
| `sent_by_role` | `varchar(50)` | Yes | - | `School Manager` | - | - |
| `sender_name` | `varchar(150)` | Yes | - | NULL | - | - |
| `status` | `enum('Delivered','Sent','Failed')` | Yes | - | `Delivered` | - | - |
| `sent_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_sms`: (school_id)

---

### Table: `support_tickets`
**Description:** Platform customer support tickets from schools.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `ticket_number` | `varchar(100)` | No | UNI | NULL | - | - |
| `subject` | `varchar(255)` | No | - | NULL | - | - |
| `description` | `text` | Yes | - | NULL | - | - |
| `priority` | `varchar(50)` | Yes | - | `Normal` | - | - |
| `status` | `varchar(50)` | Yes | - | `Open` | - | - |
| `reported_by` | `varchar(255)` | Yes | - | NULL | - | - |
| `assigned_to` | `int` | Yes | MUL | NULL | - | - |
| `created_at` | `datetime` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |
| `updated_at` | `datetime` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED on update CURRENT_TIMESTAMP | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `ticket_number`: (ticket_number)
- `school_id`: (school_id)
- `fk_support_tickets_admin`: (assigned_to)

**Foreign Keys:**
- `assigned_to` references `admin(id)` [Constraint: `fk_support_tickets_admin`]
- `school_id` references `schools(id)` [Constraint: `support_tickets_ibfk_1`]

---

### Table: `support_ticket_replies`
**Description:** Support ticket conversation replies.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `ticket_id` | `int` | No | MUL | NULL | - | - |
| `admin_id` | `int` | Yes | MUL | NULL | - | - |
| `sender_name` | `varchar(255)` | No | - | NULL | - | - |
| `sender_role` | `varchar(50)` | Yes | - | `Support Admin` | - | - |
| `message` | `text` | No | - | NULL | - | - |
| `created_at` | `datetime` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `fk_replies_admin`: (admin_id)
- `idx_replies_ticket`: (ticket_id)

**Foreign Keys:**
- `admin_id` references `admin(id)` [Constraint: `fk_replies_admin`]
- `ticket_id` references `support_tickets(id)` [Constraint: `fk_replies_ticket`]

---

## 8. System Configuration & Automation Rules

### Table: `system_settings`
**Description:** Global SaaS platform configuration (SMTP, payment gateways, branding).

- **Row Count:** 10 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `setting_key` | `varchar(100)` | No | UNI | NULL | - | - |
| `setting_value` | `text` | Yes | - | NULL | - | - |
| `category` | `varchar(100)` | Yes | - | NULL | - | - |
| `description` | `varchar(255)` | Yes | - | NULL | - | - |
| `created_at` | `datetime` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `setting_key`: (setting_key)

---

### Table: `school_settings`
**Description:** School-level institutional parameters (B.S. calendar, receipt prefix, currency).

- **Row Count:** 1 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | UNI | NULL | - | - |
| `academic_calendar` | `varchar(100)` | Yes | - | `Bikram Sambat (B.S.) / वि.सं.` | - | - |
| `currency` | `varchar(50)` | Yes | - | `NPR (रू) - Nepalese Rupee` | - | - |
| `default_language` | `varchar(50)` | Yes | - | `English (Nepal)` | - | - |
| `timezone` | `varchar(100)` | Yes | - | `Asia/Kathmandu (NPT GMT+5:45)` | - | - |
| `neb_attendance_threshold` | `int` | Yes | - | `75` | - | - |
| `absence_sms_cutoff_time` | `varchar(20)` | Yes | - | `10:15` | - | - |
| `send_fee_sms` | `tinyint(1)` | Yes | - | `1` | - | - |
| `enable_biometric_sync` | `tinyint(1)` | Yes | - | `1` | - | - |
| `flag_chronic_absentee` | `tinyint(1)` | Yes | - | `1` | - | - |
| `fee_receipt_prefix` | `varchar(50)` | Yes | - | `KVSS-2083-REC-` | - | - |
| `next_receipt_sequence` | `int` | Yes | - | `1084` | - | - |
| `admission_id_format` | `varchar(100)` | Yes | - | `KVSS-2083-[0-9]{4}` | - | - |
| `updated_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED on update CURRENT_TIMESTAMP | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `school_id`: (school_id)
- `idx_school_set`: (school_id)

---

### Table: `school_automation_rules`
**Description:** Rule-based event triggers (e.g. automated SMS on student absence).

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `rule_name` | `varchar(255)` | No | - | NULL | - | - |
| `trigger_event` | `varchar(150)` | No | - | NULL | - | - |
| `action_type` | `varchar(150)` | No | - | NULL | - | - |
| `is_active` | `tinyint(1)` | Yes | - | `1` | - | - |
| `last_run` | `varchar(50)` | Yes | - | `Today at 10:15 AM` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_auto`: (school_id)

---

## 9. Logging & Audit Trails

### Table: `activity_logs`
**Description:** Global platform administrative immutable audit trail.

- **Row Count:** 22 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `admin_id` | `int` | No | MUL | NULL | - | - |
| `target_tenant` | `varchar(255)` | Yes | - | NULL | - | - |
| `action_performed` | `varchar(255)` | No | - | NULL | - | - |
| `actor_user` | `varchar(255)` | No | - | NULL | - | - |
| `module` | `varchar(100)` | Yes | - | NULL | - | - |
| `ip_address` | `varchar(50)` | Yes | - | NULL | - | - |
| `security_state` | `varchar(50)` | Yes | - | NULL | - | - |
| `created_at` | `datetime` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `fk_activity_logs_admin`: (admin_id)

**Foreign Keys:**
- `admin_id` references `admin(id)` [Constraint: `fk_activity_logs_admin`]

---

### Table: `school_activity_logs`
**Description:** Institutional operational audit trail.

- **Row Count:** 8 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | PRI | NULL | auto_increment | - |
| `school_id` | `int` | No | MUL | NULL | - | - |
| `staff_id` | `int` | Yes | - | NULL | - | - |
| `actor_user` | `varchar(150)` | No | - | `School Manager` | - | - |
| `action_performed` | `varchar(255)` | No | - | NULL | - | - |
| `module` | `varchar(100)` | No | - | NULL | - | - |
| `ip_address` | `varchar(50)` | Yes | - | NULL | - | - |
| `security_state` | `enum('SUCCESS','FAILED','WARNING')` | Yes | - | `SUCCESS` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

**Indexes & Constraints:**
- `PRIMARY` (UNIQUE / PRIMARY): (id)
- `idx_school_logs`: (school_id, module)

---

## 10. Backup & Pre-P0 Recovery Tables

### Table: `admin_backup_p0`
**Description:** Snapshot of admin table taken prior to P0 remediation.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | - | `0` | - | - |
| `name` | `varchar(255)` | No | - | NULL | - | - |
| `email` | `varchar(255)` | No | - | NULL | - | - |
| `password_hash` | `varchar(255)` | No | - | NULL | - | - |
| `role` | `varchar(50)` | Yes | - | `Platform_Admin` | - | - |
| `status` | `varchar(50)` | Yes | - | `Active` | - | - |
| `last_login_at` | `datetime` | Yes | - | NULL | - | - |
| `created_at` | `datetime` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

---

### Table: `schools_backup_p0`
**Description:** Snapshot of schools table taken prior to P0 remediation.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | - | `0` | - | - |
| `school_code` | `varchar(100)` | No | - | NULL | - | - |
| `name` | `varchar(255)` | No | - | NULL | - | - |
| `province` | `varchar(100)` | Yes | - | NULL | - | - |
| `city` | `varchar(100)` | Yes | - | NULL | - | - |
| `address` | `varchar(255)` | Yes | - | NULL | - | - |
| `contact_person` | `varchar(255)` | Yes | - | NULL | - | - |
| `phone` | `varchar(50)` | Yes | - | NULL | - | - |
| `email` | `varchar(255)` | Yes | - | NULL | - | - |
| `finance_contact` | `varchar(255)` | Yes | - | NULL | - | - |
| `finance_phone` | `varchar(50)` | Yes | - | NULL | - | - |
| `finance_email` | `varchar(255)` | Yes | - | NULL | - | - |
| `it_contact` | `varchar(255)` | Yes | - | NULL | - | - |
| `it_phone` | `varchar(50)` | Yes | - | NULL | - | - |
| `it_email` | `varchar(255)` | Yes | - | NULL | - | - |
| `student_count` | `int` | Yes | - | `0` | - | - |
| `teacher_count` | `int` | Yes | - | `0` | - | - |
| `plan_id` | `int` | Yes | - | NULL | - | - |
| `plan_tier` | `varchar(100)` | Yes | - | NULL | - | - |
| `monthly_billing_npr` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `monthly_billing` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `joined_date` | `date` | Yes | - | NULL | - | - |
| `renewal_date` | `date` | Yes | - | NULL | - | - |
| `status` | `varchar(50)` | Yes | - | `Active` | - | - |
| `created_at` | `datetime` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

---

### Table: `staff_members_backup_p0`
**Description:** Snapshot of staff_members table taken prior to P0 remediation.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | - | `0` | - | - |
| `school_id` | `int` | No | - | NULL | - | - |
| `staff_code` | `varchar(50)` | No | - | NULL | - | - |
| `name` | `varchar(150)` | No | - | NULL | - | - |
| `nepali_name` | `varchar(150)` | Yes | - | NULL | - | - |
| `email` | `varchar(100)` | No | - | NULL | - | - |
| `password_hash` | `varchar(255)` | Yes | - | NULL | - | - |
| `phone` | `varchar(50)` | Yes | - | NULL | - | - |
| `role` | `enum('School_Manager','Principal','Teacher','Accountant','Staff','Clerk')` | No | - | `Teacher` | - | - |
| `designation` | `varchar(100)` | Yes | - | `Senior Faculty` | - | - |
| `department` | `varchar(100)` | Yes | - | `General Academics` | - | - |
| `qualification` | `varchar(255)` | Yes | - | `M.Ed. / Master Degree` | - | - |
| `experience` | `varchar(50)` | Yes | - | `5 Years` | - | - |
| `salary` | `decimal(10,2)` | Yes | - | `45000.00` | - | - |
| `attendance_rate` | `varchar(20)` | Yes | - | `98.0%` | - | - |
| `status` | `enum('Active','On_Leave','Resigned','Inactive')` | Yes | - | `Active` | - | - |
| `joining_date` | `varchar(50)` | Yes | - | `2075-04-01 BS` | - | - |
| `photo` | `varchar(255)` | Yes | - | `https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

---

### Table: `students_backup_p0`
**Description:** Snapshot of students table taken prior to P0 remediation.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | - | `0` | - | - |
| `school_id` | `int` | No | - | NULL | - | - |
| `student_code` | `varchar(50)` | No | - | NULL | - | - |
| `roll_no` | `varchar(20)` | No | - | NULL | - | - |
| `name` | `varchar(150)` | No | - | NULL | - | - |
| `nepali_name` | `varchar(150)` | Yes | - | NULL | - | - |
| `gender` | `enum('Male','Female','Other')` | Yes | - | `Male` | - | - |
| `class_id` | `int` | No | - | NULL | - | - |
| `section_id` | `int` | Yes | - | NULL | - | - |
| `class_name` | `varchar(100)` | Yes | - | `Class 10 (SEE)` | - | - |
| `section_name` | `varchar(50)` | Yes | - | `A` | - | - |
| `admission_no` | `varchar(50)` | No | - | NULL | - | - |
| `admission_year` | `varchar(50)` | Yes | - | `2079 BS` | - | - |
| `dob_bs` | `varchar(50)` | Yes | - | `2067-04-15 BS` | - | - |
| `dob_ad` | `varchar(50)` | Yes | - | `2010-07-30` | - | - |
| `blood_group` | `varchar(10)` | Yes | - | `B+` | - | - |
| `house` | `varchar(50)` | Yes | - | `Sagarmatha` | - | - |
| `father_name` | `varchar(150)` | Yes | - | NULL | - | - |
| `mother_name` | `varchar(150)` | Yes | - | NULL | - | - |
| `guardian_name` | `varchar(150)` | Yes | - | NULL | - | - |
| `parent_phone` | `varchar(50)` | Yes | - | `+977 9851034567` | - | - |
| `guardian_phone` | `varchar(50)` | Yes | - | NULL | - | - |
| `email` | `varchar(100)` | Yes | - | NULL | - | - |
| `password_hash` | `varchar(255)` | Yes | - | NULL | - | - |
| `address` | `varchar(255)` | Yes | - | `Maharajgunj-3, Kathmandu` | - | - |
| `transport_route` | `varchar(150)` | Yes | - | `Bus Route #02` | - | - |
| `attendance_rate` | `decimal(5,2)` | Yes | - | `96.80` | - | - |
| `fee_status` | `enum('Paid','Partial','Overdue')` | Yes | - | `Paid` | - | - |
| `fee_category` | `varchar(50)` | Yes | - | `Regular` | - | - |
| `fee_due` | `decimal(10,2)` | Yes | - | `0.00` | - | - |
| `gpa` | `varchar(20)` | Yes | - | `3.92` | - | - |
| `neb_symbol_no` | `varchar(50)` | Yes | - | `27014001A` | - | - |
| `status` | `enum('Active','Graduated','Suspended','Transferred','Inactive')` | Yes | - | `Active` | - | - |
| `photo` | `varchar(255)` | Yes | - | `https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=150` | - | - |
| `created_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

---

### Table: `assignment_submissions_backup_p0`
**Description:** Snapshot of assignment_submissions table taken prior to P0 remediation.

- **Row Count:** 0 records
- **Engine:** InnoDB | **Collation:** `utf8mb4_unicode_ci`

| Column | Type | Nullable | Key | Default | Extra | Comments |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `int` | No | - | `0` | - | - |
| `school_id` | `int` | No | - | NULL | - | - |
| `assignment_id` | `int` | No | - | NULL | - | - |
| `student_id` | `int` | No | - | NULL | - | - |
| `file_path` | `varchar(255)` | Yes | - | NULL | - | - |
| `submission_text` | `text` | Yes | - | NULL | - | - |
| `marks_obtained` | `decimal(5,2)` | Yes | - | NULL | - | - |
| `feedback` | `text` | Yes | - | NULL | - | - |
| `status` | `enum('Pending','Submitted','Graded','Returned')` | Yes | - | `Submitted` | - | - |
| `submitted_at` | `timestamp` | Yes | - | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | - |

---

