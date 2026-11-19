# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 03: User Roles, Authentication Sources & Management Hierarchy

---

### 1. Comprehensive Role Discovery

Based on analysis of the database schema (`admin`, `staff_members`, `students`, `users`), authentication endpoints (`*/login.php`), and access control guards (`*/includes/db.php`), the Sanskaar ERP system defines the following roles:

```mermaid
graph TD
    classDef sa fill:#4338ca,stroke:#312e81,color:#ffffff,stroke-width:2px;
    classDef sm fill:#0284c7,stroke:#0369a1,color:#ffffff,stroke-width:2px;
    classDef pr fill:#059669,stroke:#047857,color:#ffffff,stroke-width:2px;
    classDef ac fill:#d97706,stroke:#b45309,color:#ffffff,stroke-width:2px;
    classDef tc fill:#7c3aed,stroke:#6d28d9,color:#ffffff,stroke-width:2px;
    classDef st fill:#2563eb,stroke:#1d4ed8,color:#ffffff,stroke-width:2px;
    classDef cl fill:#64748b,stroke:#475569,color:#ffffff,stroke-width:2px;

    SuperAdmin["Platform Super Admin<br>Table: admin<br>Role: 'Platform_Admin'"]:::sa
    SchoolManager["School Manager<br>Table: staff_members<br>Role: 'School_Manager'"]:::sm
    Principal["Principal (Academic Head)<br>Table: staff_members<br>Role: 'Principal'"]:::pr
    Accountant["Accountant (Finance/Cashier)<br>Table: staff_members<br>Role: 'Accountant'"]:::ac
    Teacher["Teacher (Faculty)<br>Table: staff_members<br>Role: 'Teacher'"]:::tc
    StaffClerk["Clerk & Non-Teaching Staff<br>Table: staff_members<br>Role: 'Staff' / 'Clerk'"]:::cl
    Student["Enrolled Student<br>Table: students<br>Role: 'Student'"]:::st
    Parent["Parent / Guardian<br>Stored in students record<br>Portal: via student login"]:::st

    SuperAdmin -->|Provisions Tenant & Resets Credentials| SchoolManager
    SchoolManager -->|Provisions & Manages| Principal
    SchoolManager -->|Provisions & Manages| Accountant
    SchoolManager -->|Provisions & Manages| Teacher
    SchoolManager -->|Provisions & Manages| StaffClerk
    SchoolManager -->|Admits & Manages Credentials| Student

    Principal -->|Supervises Curriculum & Allocates| Teacher
    Principal -->|Supervises Attendance| StaffClerk
    Principal -->|Approves Leaves & Issues Certs| Student

    Accountant -->|Generates Invoices & Collects Fees| Student
    Accountant -->|Disburses Payroll| Teacher
    Accountant -->|Disburses Payroll| StaffClerk

    Teacher -->|Marks Attendance & Grades| Student
    Teacher -->|Resets Credentials of Assigned| Student
    Teacher -->|Sends Notices & SMS to| Parent
```

---

### 2. Detailed Role Specifications

#### 2.1 Main Super Admin (Platform Admin)
- **Exact Stored Role Value:** `'Platform_Admin'` (also `'Super Admin'` in legacy references).
- **Authentication Source Table:** `admin`
- **Login URL:** `http://localhost/admin/login.php`
- **Dashboard URL:** `http://localhost/admin/index.php`
- **Authentication Logic:**
  ```sql
  SELECT id, name, email, password_hash, must_change_password, role, status 
  FROM admin 
  WHERE (LOWER(email) = LOWER(?) OR LOWER(name) = LOWER(?)) AND role IN ('Platform_Admin', 'Super Admin')
  ```
- **Session Variables Set:**
  - `$_SESSION['admin_id']` (int)
  - `$_SESSION['admin_name']` (string)
  - `$_SESSION['admin_role']` (`'Platform_Admin'`)
  - `$_SESSION['must_change_password']` (int: 0 or 1)
- **Password Management:**
  - Hashes passwords using `password_hash($password, PASSWORD_DEFAULT)` (Bcrypt).
  - Can change own password via `admin/change-password.php`.
  - Can reset passwords for School Managers in `admin/schools.php`.
- **Pages Accessible:** All 15 files in `admin/`.
- **Pages Restricted:** Restricted from entering school-level operational panels (`school/`, `principal/`, etc.) without logging in under an institutional credential.
- **Key Responsibilities:** Tenant onboarding, SaaS subscription management, payment tracking, global settings, audit logs, platform telemetry.

---

#### 2.2 School Manager (Institutional Administrator)
- **Exact Stored Role Value:** `'School_Manager'` (enum in `staff_members.role`).
- **Authentication Source Table:** `staff_members` (joined with `schools` on `staff_members.school_id = schools.id`).
- **Login URL:** `http://localhost/school/login.php`
- **Dashboard URL:** `http://localhost/school/index.php`
- **Authentication Logic:**
  ```sql
  SELECT sm.id, sm.school_id, sm.staff_code, sm.name, sm.email, sm.password_hash, 
         sm.must_change_password, sm.role, sm.status, s.school_code, s.name as school_name, s.status as school_status
  FROM staff_members sm
  JOIN schools s ON s.id = sm.school_id
  WHERE (LOWER(sm.email) = LOWER(?) OR LOWER(sm.staff_code) = LOWER(?))
    AND sm.role = 'School_Manager'
    AND sm.status = 'Active'
    AND s.status = 'Active'
  ```
- **Session Variables Set:**
  - `$_SESSION['staff_id']` (int)
  - `$_SESSION['user_id']` (int)
  - `$_SESSION['staff_name']` (string)
  - `$_SESSION['staff_role']` (`'School_Manager'`)
  - `$_SESSION['user_type']` (`'school_manager'`)
  - `$_SESSION['school_id']` (int - Critical multi-tenant context)
  - `$_SESSION['school_code']` (string)
  - `$_SESSION['school_name']` (string)
  - `$_SESSION['must_change_password']` (int: 0 or 1)
- **Password Management:**
  - Forced first-login change intercepted by `school/includes/db.php` -> `school/change-password.php`.
  - Can reset passwords for Principal, Accountant, Teachers, Staff, and Students.
- **Pages Accessible:** All 52 files in `school/`.
- **Key Responsibilities:** Full institutional configuration, academic wing setup, staff hiring, student enrollment, fee policy, exam setup, Sparrow SMS broadcasts.

---

#### 2.3 Principal (Academic Supervisor)
- **Exact Stored Role Value:** `'Principal'` (enum in `staff_members.role`).
- **Authentication Source Table:** `staff_members` (joined with `schools`).
- **Login URL:** `http://localhost/principal/login.php`
- **Dashboard URL:** `http://localhost/principal/index.php`
- **Session Variables Set:**
  - `$_SESSION['staff_id']` (int)
  - `$_SESSION['principal_id']` (int)
  - `$_SESSION['staff_name']` (string)
  - `$_SESSION['staff_role']` (`'Principal'`)
  - `$_SESSION['school_id']` (int)
  - `$_SESSION['school_code']` (string)
  - `$_SESSION['school_name']` (string)
  - `$_SESSION['must_change_password']` (int: 0 or 1)
- **Key Responsibilities:** Teacher subject and class allocations, syllabus tracking, daily student/staff attendance oversight, terminal examinations, CDC 35% marks verification, broadsheet approval, student certificate issuance, grade promotions.

---

#### 2.4 Accountant (Finance Officer & Cashier)
- **Exact Stored Role Value:** `'Accountant'` (enum in `staff_members.role`).
- **Authentication Source Table:** `staff_members` (joined with `schools`).
- **Login URL:** `http://localhost/accountant/login.php`
- **Dashboard URL:** `http://localhost/accountant/index.php`
- **Session Variables Set:**
  - `$_SESSION['staff_id']` (int)
  - `$_SESSION['accountant_id']` (int)
  - `$_SESSION['staff_name']` (string)
  - `$_SESSION['staff_role']` (`'Accountant'`)
  - `$_SESSION['school_id']` (int)
  - `$_SESSION['school_code']` (string)
  - `$_SESSION['school_name']` (string)
  - `$_SESSION['must_change_password']` (int: 0 or 1)
- **Key Responsibilities:** Fee structure setup, student fee invoicing, cashier POS collection counter, printable tax receipts, overdue fee reminders, double-entry vouchers (Payment/Receipt/Journal/Contra), school expenses, staff payroll disbursement, bank reconciliations.

---

#### 2.5 Teacher (Classroom Faculty)
- **Exact Stored Role Value:** `'Teacher'` (enum in `staff_members.role`).
- **Authentication Source Table:** `staff_members` (joined with `schools`).
- **Login URL:** `http://localhost/teacher/login.php`
- **Dashboard URL:** `http://localhost/teacher/index.php`
- **Session Variables Set:**
  - `$_SESSION['staff_id']` (int)
  - `$_SESSION['teacher_id']` (int)
  - `$_SESSION['staff_name']` (string)
  - `$_SESSION['staff_role']` (`'Teacher'`)
  - `$_SESSION['school_id']` (int)
  - `$_SESSION['school_code']` (string)
  - `$_SESSION['school_name']` (string)
  - `$_SESSION['must_change_password']` (int: 0 or 1)
- **Key Responsibilities:** Daily student roll call attendance, homework assignments, coursework term projects, downloading and grading student submissions, terminal examination marks entry, study material uploads, lesson planning, student password resets for assigned classes.

---

#### 2.6 Student
- **Exact Stored Role Value:** `'Student'`
- **Authentication Source Table:** `students` (joined with `schools`).
- **Login URL:** `http://localhost/student/login.php`
- **Dashboard URL:** `http://localhost/student/index.php`
- **Authentication Logic:**
  ```sql
  SELECT s.id, s.school_id, s.student_code, s.admission_no, s.name, s.email, 
         s.class_id, s.section_id, s.class_name, s.section_name, s.photo, 
         s.password_hash, s.must_change_password, s.status,
         sch.school_code, sch.name as school_name, sch.status as school_status
  FROM students s
  JOIN schools sch ON sch.id = s.school_id
  WHERE (LOWER(s.email) = LOWER(?) OR LOWER(s.student_code) = LOWER(?) OR LOWER(s.admission_no) = LOWER(?))
    AND s.status = 'Active'
    AND sch.status = 'Active'
  ```
- **Session Variables Set:**
  - `$_SESSION['student_id']` (int)
  - `$_SESSION['student_code']` (string)
  - `$_SESSION['student_name']` (string)
  - `$_SESSION['student_role']` (`'Student'`)
  - `$_SESSION['school_id']` (int)
  - `$_SESSION['school_code']` (string)
  - `$_SESSION['student_class_id']` (int)
  - `$_SESSION['student_class_name']` (string)
  - `$_SESSION['student_photo']` (string)
  - `$_SESSION['must_change_password']` (int: 0 or 1)
- **Key Responsibilities:** View personal attendance and timetables, complete daily homework, upload assignment files, view fee ledgers and download receipts, access terminal exam report cards, submit certificate requests.

---

#### 2.7 Other Identified Roles

1. **Non-Teaching Staff & Clerks:**
   - Stored in `staff_members` with `role = 'Staff'` or `role = 'Clerk'`.
   - Included in payroll (`staff_salaries`) and biometric attendance (`staff_attendance`).
   - *Status:* Managed administratively by School Manager via `school/staff.php`. Does not possess a dedicated portal directory; clerical users operate under School Manager or Accountant supervision.
2. **Parents / Guardians:**
   - Parent demographic details (`father_name`, `mother_name`, `guardian_name`, `parent_phone`, `guardian_phone`) are normalized directly on the `students` table.
   - Teachers and Principals communicate with parents via `parent_messages` and SMS broadcasts (`school_sms_logs`).
   - *Status:* No independent `/parent/` login portal exists in the codebase. Parents access the student's progress and fee invoices via the student portal or receive direct SMS alerts.
3. **Legacy `users` Table:**
   - Table `users` contains a comment: `'Super Admin, Support, Principal, Accountant, Teacher, Student'`.
   - *Status:* Currently empty (0 rows) and not referenced by any live login controller. The system evolved to use `admin`, `staff_members`, and `students` directly.

---

### 3. Password Management & Credential Reset Matrix

| Actor Initiating Reset | Target User | Method | Initial Password Pattern | Forced First-Login Change? |
| :--- | :--- | :--- | :--- | :--- |
| **Super Admin** | School Manager | `admin/schools.php` | `Mgr!<hex>#<rand>` | **Yes** (`must_change_password = 1`) |
| **Super Admin** | Platform Admin | `admin/users.php` | `Adm!<hex>#<rand>` | **Yes** (`must_change_password = 1`) |
| **School Manager** | Principal | `school/teachers.php` | `Prc!<hex>#<rand>` | **Yes** (`must_change_password = 1`) |
| **School Manager** | Accountant | `school/staff.php` | `Acc!<hex>#<rand>` | **Yes** (`must_change_password = 1`) |
| **School Manager** | Teacher | `school/teachers.php` | `Tch!<hex>#<rand>` | **Yes** (`must_change_password = 1`) |
| **School Manager** | Student | `school/students.php` | `Std!<hex>#<rand>` | **Yes** (`must_change_password = 1`) |
| **Teacher** | Assigned Student | `teacher/my-students.php`| Auto or Manual | **Yes** (`must_change_password = 1`) |
| **Any User** | Self | `*/change-password.php` | User Chosen (Min 8 chars)| Clears flag (`must_change_password = 0`) |

---

### 4. Session Destruction & Logout Flow

All six portals feature a dedicated `logout.php` endpoint (`admin/logout.php`, `school/logout.php`, etc.):
1. Resumes session via `session_start()`.
2. Empties session memory: `$_SESSION = [];`.
3. Overwrites session cookie with an expired timestamp (`time() - 42000`).
4. Destroys server-side session file: `session_destroy()`.
5. Emits HTTP redirect to the portal's corresponding `login.php`.
