# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 15: API, AJAX & Backend Action Handler Inventory

---

### 1. Overview of Backend Request Architecture

Sanskaar ERP handles mutations via **Synchronous POST Form Submissions** with CSRF protection and PRG (Post-Redirect-Get) pattern, supplemented by file upload streaming handlers and asynchronous AJAX controllers.

### 2. Platform Administration Endpoints (`admin/`)

| Endpoint | HTTP Method | Action Param | Purpose | Database Tables | Auth Role |
| :--- | :---: | :--- | :--- | :--- | :--- |
| `admin/login.php` | `POST` | `login` | Super Admin authentication | `admin` | Public |
| `admin/logout.php` | `GET` | - | Session destruction | None | Authenticated |
| `admin/schools.php` | `POST` | `create` | Onboard new school tenant & provision manager | `schools`, `staff_members`, `school_settings`, `activity_logs` | Platform_Admin |
| `admin/schools.php` | `POST` | `update` | Update school metadata and billing info | `schools`, `activity_logs` | Platform_Admin |
| `admin/schools.php` | `POST` | `deactivate` | Soft-deactivate school | `schools`, `activity_logs` | Platform_Admin |
| `admin/schools.php` | `POST` | `activate` | Reactivate inactive school | `schools`, `activity_logs` | Platform_Admin |
| `admin/schools.php` | `POST` | `delete` | Delete school or deactivate if payments exist | `schools`, `payments`, `subscriptions`, `activity_logs` | Platform_Admin |
| `admin/schools.php` | `POST` | `reset_manager_password` | Reset School Manager password hierarchically | `staff_members`, `schools`, `activity_logs` | Platform_Admin |
| `admin/school-details.php` | `POST` | `update` | Update individual school profile | `schools` | Platform_Admin |
| `admin/school-details.php` | `POST` | `delete` | Deactivate school from details view | `schools` | Platform_Admin |
| `admin/users.php` | `POST` | `create` | Provision new Platform Super Admin | `admin`, `activity_logs` | Platform_Admin |
| `admin/users.php` | `POST` | `delete` | Remove Platform Admin (cannot delete self) | `admin`, `activity_logs` | Platform_Admin |
| `admin/plans.php` | `POST` | `create` | Create new SaaS pricing plan | `subscription_plans` | Platform_Admin |
| `admin/plans.php` | `POST` | `update` | Edit subscription plan pricing/features | `subscription_plans` | Platform_Admin |
| `admin/plans.php` | `POST` | `delete` | Delete unused pricing plan | `subscription_plans`, `schools` | Platform_Admin |
| `admin/subscriptions.php` | `POST` | `create` | Provision subscription cycle for school | `subscriptions`, `schools` | Platform_Admin |
| `admin/subscriptions.php` | `POST` | `renew` | Renew existing subscription period | `subscriptions`, `schools` | Platform_Admin |
| `admin/subscriptions.php` | `POST` | `change_status` | Override subscription status | `subscriptions` | Platform_Admin |
| `admin/payments.php` | `POST` | `create` | Record SaaS platform payment | `payments`, `schools` | Platform_Admin |
| `admin/payments.php` | `POST` | `update` | Edit payment notes/period | `payments` | Platform_Admin |
| `admin/system-settings.php` | `POST` | `update_settings` | Update global SMTP/Gateway settings | `system_settings` | Platform_Admin |
| `admin/support.php` | `POST` | `reply` | Reply to school support ticket | `support_ticket_replies`, `support_tickets` | Platform_Admin |
| `admin/support.php` | `POST` | `status_change` | Update ticket status (Open/Resolved) | `support_tickets` | Platform_Admin |
| `admin/change-password.php` | `POST` | `change_pwd` | Update Super Admin password | `admin` | Platform_Admin |
| `admin/set-language.php` | `GET` | `lang` | Switch UI language (en/np) | Session / Cookie | Public |

### 3. School Manager Action Handlers (`school/`)

| Endpoint | HTTP Method | Action / Purpose | Database Tables Affected | Auth Role |
| :--- | :---: | :--- | :--- | :--- |
| `school/login.php` | `POST` | School Manager authentication | `staff_members`, `schools` | Public |
| `school/change-password.php` | `POST` | First-login & voluntary password update | `staff_members` | School_Manager |
| `school/admissions.php` | `POST` | Enroll new student & provision credentials | `students`, `fee_invoices` | School_Manager |
| `school/students.php` | `POST` | Update student details, reset password, change status | `students` | School_Manager |
| `school/classes.php` | `POST` | Create/edit academic classes & base tuition fees | `classes` | School_Manager |
| `school/sections.php` | `POST` | Create/edit sections & room allocations | `sections` | School_Manager |
| `school/subjects.php` | `POST` | Add/update subjects & CDC theory/practical splits | `subjects` | School_Manager |
| `school/timetable.php` | `POST` | Save master weekly class routine | `timetables` | School_Manager |
| `school/teachers.php` | `POST` | Onboard faculty & provision teacher portal accounts | `staff_members` | School_Manager |
| `school/staff.php` | `POST` | Onboard non-teaching staff & accountants | `staff_members` | School_Manager |
| `school/attendance.php` | `POST` | Submit batch student roll call attendance | `student_attendance`, `students` | School_Manager |
| `school/teacher-attendance.php` | `POST` | Log faculty check-in / check-out | `staff_attendance` | School_Manager |
| `school/fee-structure.php` | `POST` | Define class fee heads & amounts | `fee_structures` | School_Manager |
| `school/fees.php` | `POST` | Generate monthly fee invoices across grades | `fee_invoices` | School_Manager |
| `school/fee-collection.php` | `POST` | Cashier POS fee settlement & voucher generation | `fee_invoices`, `accounting_vouchers` | School_Manager |
| `school/expenses.php` | `POST` | Log school operational expenses | `school_expenses`, `accounting_vouchers` | School_Manager |
| `school/salary.php` | `POST` | Disburse monthly employee salary | `staff_salaries`, `accounting_vouchers` | School_Manager |
| `school/exams.php` | `POST` | Create terminal examination definitions | `exams` | School_Manager |
| `school/exam-schedule.php` | `POST` | Publish exam routine date sheet | `exams` | School_Manager |
| `school/marks-entry.php` | `POST` | Batch mark entry with CDC 35% validation | `exam_marks` | School_Manager |
| `school/certificates.php` | `POST` | Issue Character/Transfer/Bonafide certificate | `school_certificates` | School_Manager |
| `school/notices.php` | `POST` | Publish school notice board announcement | `school_notices` | School_Manager |
| `school/notifications.php` | `POST` | Dispatch Sparrow SMS broadcast to parents | `school_sms_logs` | School_Manager |
| `school/school-settings.php` | `POST` | Save institutional logo, calendar, currency | `school_settings`, `schools` | School_Manager |

### 4. Principal Action Handlers (`principal/`)

| Endpoint | HTTP Method | Action / Purpose | Database Tables Affected | Auth Role |
| :--- | :---: | :--- | :--- | :--- |
| `principal/login.php` | `POST` | Principal authentication | `staff_members`, `schools` | Public |
| `principal/teachers.php` | `POST` | Allocate teachers to classes, sections & subjects | `teacher_allocations` | Principal |
| `principal/promotions.php` | `POST` | Annual batch student promotion to next grade | `students` | Principal |
| `principal/certificates.php` | `POST` | Approve & issue student certificate requisitions | `school_certificates` | Principal |
| `principal/parent-communication.php`| `POST` | Send targeted parent SMS & notices | `school_sms_logs`, `parent_messages` | Principal |
| `principal/marks-entry.php` | `POST` | Administrative grade verification & marks override | `exam_marks` | Principal |

### 5. Accountant Action Handlers (`accountant/`)

| Endpoint | HTTP Method | Action / Purpose | Database Tables Affected | Auth Role |
| :--- | :---: | :--- | :--- | :--- |
| `accountant/login.php` | `POST` | Accountant authentication | `staff_members`, `schools` | Public |
| `accountant/fee-collection.php` | `POST` | Settle student fee invoices & issue tax receipt | `fee_invoices`, `accounting_vouchers` | Accountant |
| `accountant/fee-structure.php` | `POST` | Add/modify class fee heads and amounts | `fee_structures` | Accountant |
| `accountant/discounts.php` | `POST` | Configure scholarship rules & fee concessions | `fee_discounts` | Accountant |
| `accountant/fines.php` | `POST` | Set late fee penalties and grace periods | `fee_fines` | Accountant |
| `accountant/vouchers.php` | `POST` | Create Payment, Receipt, Journal, Contra vouchers | `accounting_vouchers` | Accountant |
| `accountant/income.php` | `POST` | Log non-fee institutional revenues | `school_income`, `accounting_vouchers` | Accountant |
| `accountant/expenses.php` | `POST` | Log operating expenses | `school_expenses`, `accounting_vouchers` | Accountant |
| `accountant/bank-transactions.php` | `POST` | Record bank deposits, cheques, EFTs | `bank_transactions`, `accounting_vouchers` | Accountant |
| `accountant/salary.php` | `POST` | Disburse employee payroll and log voucher | `staff_salaries`, `accounting_vouchers` | Accountant |
| `accountant/pending-fees.php` | `POST` | Dispatch overdue fee SMS reminders | `school_sms_logs` | Accountant |

### 6. Teacher Action Handlers (`teacher/`)

| Endpoint | HTTP Method | Action / Purpose | Database Tables Affected | Auth Role |
| :--- | :---: | :--- | :--- | :--- |
| `teacher/login.php` | `POST` | Teacher authentication | `staff_members`, `schools` | Public |
| `teacher/my-students.php` | `POST` | Reset password for student in assigned class | `students` | Teacher |
| `teacher/class-attendance.php` | `POST` | Mark daily student roll call | `student_attendance`, `students` | Teacher |
| `teacher/create-homework.php` | `POST` | Create daily homework assignment | `homework` | Teacher |
| `teacher/create-assignment.php` | `POST` | Create term project with guidelines & attachments | `assignments` | Teacher |
| `teacher/assignments.php` | `POST` | Grade student coursework submission & add remarks | `assignment_submissions` | Teacher |
| `teacher/download-submission.php`| `GET` | Authenticated binary file streaming | `assignment_submissions` | Teacher |
| `teacher/marks-entry.php` | `POST` | Input exam marks with CDC 35% validation | `exam_marks` | Teacher |
| `teacher/study-materials.php` | `POST` | Upload syllabus notes and reference PDFs | `study_materials` | Teacher |
| `teacher/lesson-plans.php` | `POST` | Save weekly instructional lesson plan | `lesson_plans` | Teacher |
| `teacher/leave-application.php` | `POST` | Submit faculty leave application | `staff_leave_applications` | Teacher |

### 7. Student Action Handlers (`student/`)

| Endpoint | HTTP Method | Action / Purpose | Database Tables Affected | Auth Role |
| :--- | :---: | :--- | :--- | :--- |
| `student/login.php` | `POST` | Student portal authentication | `students`, `schools` | Public |
| `student/change-password.php` | `POST` | First-login password change & voluntary update | `students` | Student |
| `student/homework.php` | `POST` | Toggle personal homework completion status | `student_homework_status` | Student |
| `student/assignments.php` | `POST` (multipart) | Upload coursework submission file (PDF/DOCX) | `assignment_submissions` | Student |
| `student/download-submission.php`| `GET` | Download student's own submitted file | `assignment_submissions` | Student |
| `student/certificates.php` | `POST` | Submit certificate requisition (Character/Transfer) | `school_certificates` | Student |

