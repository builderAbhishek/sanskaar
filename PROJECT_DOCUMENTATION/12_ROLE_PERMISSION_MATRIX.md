# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 12: Role-Permission Matrix & Access Control Rules

---

### 1. Matrix Overview & Permission Definitions

This matrix defines the server-side access rights across all operational domains and portals. Every permission is grounded in actual codebase inspection (`includes/db.php` checks, session validation, and database `WHERE` clauses), not merely UI menu visibility.

#### Permission Levels:
- **Full Access (FA):** Can Create, Read, Update, and Delete (CRUD) records within the tenant or platform boundary.
- **View Only (VO):** Can read, search, and export data, but cannot mutate records.
- **Limited Access (LA):** Can interact with a restricted subset of records (e.g. teachers only accessing their assigned classrooms; students only accessing their own profile and grades).
- **No Access (NA):** Endpoint returns HTTP 403/404, or redirects to login/dashboard.

---

### 2. Comprehensive Role × Module Permission Matrix

| Functional Module | Platform Admin (`admin`) | School Manager (`school`) | Principal (`principal`) | Accountant (`accountant`) | Teacher (`teacher`) | Student / Parent (`student`) |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| **SaaS Platform & Multi-Tenant Onboarding** | **FA** | **NA** | **NA** | **NA** | **NA** | **NA** |
| **SaaS Subscriptions & Platform Payments** | **FA** | **VO** | **NA** | **NA** | **NA** | **NA** |
| **Platform Activity Logs & Audit Trail** | **FA** | **NA** | **NA** | **NA** | **NA** | **NA** |
| **Global System Settings & Gateways** | **FA** | **NA** | **NA** | **NA** | **NA** | **NA** |
| **School Institutional Settings & Profile** | **NA** | **FA** | **VO** | **VO** | **NA** | **NA** |
| **Academic Sessions, Wings & Classes** | **NA** | **FA** | **FA** | **VO** | **VO** | **NA** |
| **Classroom Sections & Room Allocation** | **NA** | **FA** | **FA** | **VO** | **VO** | **NA** |
| **Subjects Matrix & CDC Pass Thresholds**| **NA** | **FA** | **FA** | **NA** | **VO** | **NA** |
| **Master Timetable Routine** | **NA** | **FA** | **FA** | **NA** | **LA** *(Own Schedule)*| **LA** *(Class Routine)*|
| **Faculty & Staff HR Directory** | **VO** *(Across schools)*| **FA** | **VO** | **VO** | **NA** | **NA** |
| **Teacher Subject & Class Allocations** | **NA** | **FA** | **FA** | **NA** | **VO** *(Own Classes)* | **NA** |
| **Student Admissions Desk** | **NA** | **FA** | **FA** | **VO** | **NA** | **NA** |
| **Student Directory & Profiles** | **VO** *(Across schools)*| **FA** | **FA** | **VO** | **LA** *(Assigned Classes)*| **LA** *(Own Profile)*|
| **Daily Student Attendance (Roll Call)** | **NA** | **FA** | **VO** | **NA** | **LA** *(Assigned Classes)*| **LA** *(Own Records)*|
| **Staff Attendance & Biometrics** | **NA** | **FA** | **FA** | **VO** | **LA** *(Own History)* | **NA** |
| **Student Leave Applications** | **NA** | **FA** | **FA** *(Approve)* | **NA** | **VO** | **LA** *(Submit Own)* |
| **Daily Homework Desk** | **NA** | **VO** | **VO** | **NA** | **LA** *(Create/Grade Own)*| **LA** *(View/Toggle Own)*|
| **Term Projects & Coursework Submissions**| **NA** | **VO** | **VO** | **NA** | **LA** *(Create/Grade Own)*| **LA** *(Upload/View Own)*|
| **Digital Study Materials & Syllabi** | **NA** | **FA** | **FA** | **NA** | **FA** *(Upload)* | **VO** *(Download)* |
| **Examination Definition & Date Sheets** | **NA** | **FA** | **FA** | **NA** | **VO** | **VO** *(View Routine)*|
| **CDC Marks Entry (Theory/Practical)** | **NA** | **FA** | **FA** *(Admin Override)*| **NA** | **LA** *(Assigned Subjects)*| **NA** |
| **Results Broadsheet & Report Cards** | **NA** | **FA** | **FA** *(Sign/Approve)*| **NA** | **LA** *(Assigned Classes)*| **LA** *(Own Report Card)*|
| **Annual Grade Promotions Desk** | **NA** | **FA** | **FA** | **NA** | **NA** | **NA** |
| **Fee Structure Configuration** | **NA** | **FA** | **NA** | **FA** | **NA** | **NA** |
| **Student Invoicing & Fee Ledgers** | **NA** | **FA** | **NA** | **FA** | **NA** | **LA** *(Own Invoices)* |
| **Cashier Fee Collection POS & Receipts** | **NA** | **FA** | **NA** | **FA** | **NA** | **LA** *(Print Own)* |
| **Scholarships & Late Fine Rules** | **NA** | **FA** | **NA** | **FA** | **NA** | **NA** |
| **Cash Book & General Ledger** | **NA** | **FA** | **NA** | **FA** | **NA** | **NA** |
| **Double-Entry Vouchers (JV/PV/RV/CV)** | **NA** | **FA** | **NA** | **FA** | **NA** | **NA** |
| **Bank Accounts & Cheque Reconciliation**| **NA** | **FA** | **NA** | **FA** | **NA** | **NA** |
| **Staff Salary Payroll Disbursement** | **NA** | **FA** | **NA** | **FA** | **NA** | **NA** |
| **Official Certificates (Character/Transfer)**| **NA** | **FA** | **FA** *(Approve/Issue)*| **NA** | **VO** | **LA** *(Submit Request)*|
| **Sparrow SMS Broadcast Gateway** | **NA** | **FA** | **FA** | **LA** *(Fee Reminders)*| **LA** *(Class Parents)*| **VO** *(View Received)*|
| **Notice Board Bulletins & Circulars** | **NA** | **FA** | **FA** | **VO** | **VO** | **VO** |
| **Customer Support Tickets** | **FA** *(Resolve)* | **FA** *(Submit)* | **NA** | **NA** | **NA** | **NA** |
| **Hierarchical Password Reset Operations**| **LA** *(Reset Manager)*| **FA** *(Reset All)*| **NA** | **NA** | **LA** *(Reset Assigned)*| **LA** *(Change Own)*|

---

### 3. Action-Level Security & Scoping Rules

#### 3.1 Tenant Data Isolation Scoping
All school-level portals (`school`, `principal`, `accountant`, `teacher`, `student`) strictly bind their queries to `$_SESSION['school_id']`:
```php
// Enforced in db helpers and page controllers
$schoolId = (int)$_SESSION['school_id'];
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ? AND school_id = ?");
$stmt->execute([$studentId, $schoolId]);
```
Any attempt to access or modify a record belonging to another institution (`school_id != session.school_id`) fails automatically with a 404 or empty query result.

#### 3.2 Teacher Classroom Scoping
A Teacher's read/write authority is further restricted by their active classroom allocations in `teacher_allocations`:
```sql
-- Dynamic subquery scoping student operations to teacher's allocations
SELECT s.* 
FROM students s
JOIN teacher_allocations ta 
  ON ta.class_id = s.class_id 
 AND (ta.section_id = s.section_id OR ta.section_id IS NULL)
WHERE ta.teacher_id = :teacher_id 
  AND ta.school_id = :school_id
```

#### 3.3 Student Self-Service Scoping
A Student's read/write authority is locked to their exact primary key:
```sql
SELECT * FROM fee_invoices WHERE student_id = :student_id AND school_id = :school_id
```
A student cannot view invoices, grades, attendance, or submissions belonging to any other student.

---

### 4. Hierarchical Password Governance Rules

1. **Super Admin Authority:**
   - Can reset passwords for any School Manager in `admin/schools.php`.
   - Cannot view plain-text existing passwords.
   - Resets set `staff_members.must_change_password = 1`.
2. **School Manager Authority:**
   - Can reset passwords for Principal, Accountant, Teachers, Staff, Clerks, and Students within their own school.
   - Resets set `must_change_password = 1`.
3. **Teacher Authority:**
   - Can reset passwords ONLY for students enrolled in classes assigned to them.
   - Resets set `students.must_change_password = 1`.
   - Cannot reset other teachers, accountants, or administrators.
4. **Self-Service Password Updates:**
   - Any user can change their own password in `change-password.php` after supplying their current password and a new password conforming to complexity rules (minimum 8 characters).
   - Successfully changing password clears `must_change_password = 0`.
