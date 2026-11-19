# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 11: Database Entity Relationship Diagram (ERD) & Relational Mapping

---

### 1. High-Level Entity Relationship Diagram (Mermaid)

The diagram below illustrates the relational architecture of Sanskaar ERP, organized across its primary operational clusters: SaaS Multi-Tenancy, Academic Core, Student Life, Examinations & Grading, Financial Double-Entry Accounting, and Communications.

```mermaid
erDiagram
    %% SaaS & Multi-Tenancy Core
    schools ||--o{ staff_members : "employs"
    schools ||--o{ students : "enrolls"
    schools ||--o{ classes : "maintains"
    schools ||--o{ fee_structures : "defines"
    schools ||--o{ fee_invoices : "bills"
    schools ||--o{ accounting_vouchers : "records"
    schools ||--o{ subscriptions : "holds"
    schools ||--o{ payments : "makes"
    schools ||--o| school_settings : "configures"
    schools ||--o{ school_notices : "publishes"
    schools ||--o{ school_certificates : "issues"

    subscription_plans ||--o{ schools : "selected_by"
    subscription_plans ||--o{ subscriptions : "governs"

    %% Academic Hierarchy
    classes ||--o{ sections : "subdivided_into"
    classes ||--o{ subjects : "teaches"
    classes ||--o{ students : "contains"
    classes ||--o{ timetables : "scheduled_for"
    classes ||--o{ exams : "evaluated_in"

    sections ||--o{ students : "placed_in"
    sections ||--o{ timetables : "allocated_to"

    %% Staff & Pedagogical Allocations
    staff_members ||--o{ teacher_allocations : "assigned_via"
    classes ||--o{ teacher_allocations : "allocated_class"
    sections ||--o{ teacher_allocations : "allocated_section"
    subjects ||--o{ teacher_allocations : "allocated_subject"

    staff_members ||--o{ staff_attendance : "logs_presence"
    staff_members ||--o{ staff_leave_applications : "applies_leave"
    staff_members ||--o{ staff_salaries : "receives_payroll"
    staff_members ||--o{ homework : "assigns_homework"
    staff_members ||--o{ assignments : "assigns_projects"
    staff_members ||--o{ study_materials : "uploads_materials"
    staff_members ||--o{ lesson_plans : "drafts_plans"

    %% Student Life & Attendance
    students ||--o{ student_attendance : "marked_in"
    students ||--o{ student_leave_applications : "submits_leave"
    students ||--o{ student_homework_status : "completes_homework"
    homework ||--o{ student_homework_status : "tracked_for"

    %% Coursework & Submissions
    assignments ||--o{ assignment_submissions : "submitted_under"
    students ||--o{ assignment_submissions : "submits_file"

    %% Examinations & CDC Marks Entry
    exams ||--o{ exam_marks : "records_scores"
    subjects ||--o{ exam_marks : "graded_for"
    students ||--o{ exam_marks : "scored_by"

    %% Financial Accounting & Fees
    fee_structures ||--o{ fee_invoices : "generates"
    students ||--o{ fee_invoices : "billed_to"
    schools ||--o{ bank_accounts : "operates"
    bank_accounts ||--o{ bank_transactions : "transacts_through"
    accounting_vouchers ||--o{ bank_transactions : "linked_to"
    schools ||--o{ school_expenses : "incurs"
    schools ||--o{ school_income : "earns"

    %% Support & Communication
    schools ||--o{ support_tickets : "submits"
    support_tickets ||--o{ support_ticket_replies : "threaded_with"
    schools ||--o{ school_sms_logs : "dispatches_sms"
```

---

### 2. Domain-by-Domain Relational Details

#### 2.1 Multi-Tenant SaaS Cluster
- **`schools`** acts as the root tenant boundary.
  - Foreign key relations:
    - `subscription_plans(id) <- schools(plan_id)`
    - `schools(id) <- subscriptions(school_id)`
    - `schools(id) <- payments(school_id)`
    - `schools(id) <- school_settings(school_id)` [1-to-1]
- **`admin`** operates globally outside the tenant boundary, orchestrating SaaS plans, payments, and global configurations.

#### 2.2 Academic Core Cluster
- **`classes`** defines the grade level.
  - `classes(id) <- sections(class_id)`: Cascade delete allows deleting sections when a class is deleted.
  - `classes(id) <- subjects(class_id)`: Links compulsory and optional subjects to specific grade levels.
  - `classes(id) <- students(class_id)`: Enrolled student cohort.
- **`teacher_allocations`** acts as the associative entity joining `staff_members`, `classes`, `sections`, and `subjects`. It dictates exactly which students and grading desks a teacher can access.

#### 2.3 Coursework & Evaluation Cluster
- **`homework`** -> **`student_homework_status`**: Tracks per-student completion status without altering the master assignment record.
- **`assignments`** -> **`assignment_submissions`**: Links uploaded student coursework files (PDF, DOCX) to the project assignment, storing student notes, teacher marks, and feedback.
- **`exams`** -> **`exam_marks`**: Stores terminal exam performance partitioned by `student_id`, `subject_id`, and `exam_id`. Enforces theory vs. practical mark splits and CDC passing conditions.

#### 2.4 Double-Entry Accounting Cluster
- **`fee_structures`** -> **`fee_invoices`**: Templates monthly and term fee charges into student debt ledgers.
- **`accounting_vouchers`**: Implements relational double-entry bookkeeping across four voucher types (`Payment`, `Receipt`, `Journal`, `Contra`).
  - Fee payments generate `Receipt` vouchers.
  - Expense approvals generate `Payment` vouchers.
  - Staff payroll generates `Payment` vouchers.
  - Bank movements generate `Contra` vouchers.

---

### 3. Table Dependency & Creation Order

When rebuilding the database from scratch, tables must be created in the following strict dependency sequence to avoid foreign key resolution errors:

```mermaid
graph TD
    %% Level 0
    L0_1[system_settings]
    L0_2[admin]
    L0_3[subscription_plans]
    L0_4[users]

    %% Level 1
    L1_1[schools]
    L0_3 --> L1_1

    %% Level 2
    L2_1[subscriptions]
    L2_2[payments]
    L2_3[school_settings]
    L2_4[classes]
    L2_5[staff_members]
    L2_6[bank_accounts]
    L2_7[support_tickets]
    L2_8[school_documents]
    L2_9[school_notices]
    L1_1 --> L2_1
    L1_1 --> L2_2
    L1_1 --> L2_3
    L1_1 --> L2_4
    L1_1 --> L2_5
    L1_1 --> L2_6
    L1_1 --> L2_7
    L1_1 --> L2_8
    L1_1 --> L2_9

    %% Level 3
    L3_1[sections]
    L3_2[subjects]
    L3_3[students]
    L3_4[fee_structures]
    L3_5[accounting_vouchers]
    L3_6[staff_attendance]
    L3_7[staff_leave_applications]
    L3_8[staff_salaries]
    L3_9[support_ticket_replies]
    L2_4 --> L3_1
    L2_4 --> L3_2
    L2_4 --> L3_3
    L2_4 --> L3_4
    L1_1 --> L3_5
    L2_5 --> L3_6
    L2_5 --> L3_7
    L2_5 --> L3_8
    L2_7 --> L3_9

    %% Level 4
    L4_1[teacher_allocations]
    L4_2[timetables]
    L4_3[fee_invoices]
    L4_4[student_attendance]
    L4_5[student_leave_applications]
    L4_6[school_certificates]
    L4_7[exams]
    L4_8[homework]
    L4_9[assignments]
    L4_10[study_materials]
    L4_11[bank_transactions]
    L2_5 --> L4_1
    L3_1 --> L4_1
    L3_2 --> L4_1
    L3_3 --> L4_3
    L3_4 --> L4_3
    L3_3 --> L4_4
    L3_3 --> L4_5
    L3_3 --> L4_6
    L2_4 --> L4_7
    L2_5 --> L4_8
    L2_5 --> L4_9
    L2_6 --> L4_11

    %% Level 5
    L5_1[exam_marks]
    L5_2[student_homework_status]
    L5_3[assignment_submissions]
    L4_7 --> L5_1
    L3_2 --> L5_1
    L3_3 --> L5_1
    L4_8 --> L5_2
    L3_3 --> L5_2
    L4_9 --> L5_3
    L3_3 --> L5_3
```

---

### 4. Referential Integrity & Cascade Rules

1. **Tenant Deletion Safeguard:**
   Deleting a school row in `schools` is intercepted by administrative logic: if payments or active subscriptions exist, the system enforces a soft-deactivation (`status = 'Inactive'`) to preserve the financial audit ledger.
2. **Academic Cascade:**
   - Deleting a `class` will cascade delete child `sections` and `subjects`.
   - Deleting a `student` will cascade delete child records in `student_attendance`, `assignment_submissions`, `student_homework_status`, and `exam_marks`.
3. **Financial Protection:**
   Foreign keys on `fee_invoices`, `accounting_vouchers`, and `payments` do not permit cascade deletion. Invoices and vouchers are permanently preserved for statutory accounting compliance.
