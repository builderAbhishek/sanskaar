# SANSKAAR ERP — PHP CODEBASE DEPENDENCY AUDIT
**Document Reference:** `V2-PHP-AUDIT-2083`  
**Scope:** Complete Codebase Scan Across All Portals  
**Key Finding:** 34 Files Reference Legacy `staff_members`, 17 Files Handle Authentication / Password Verifications

---

## 1. Summary of Legacy Database Dependencies

The legacy codebase previously assumed a centralized `staff_members` table storing all educational personnel under an ENUM role column (`'School_Manager'`, `'Principal'`, `'Teacher'`, `'Accountant'`, `'Staff'`, `'Clerk'`).

Under the **V2 Architecture**, each role authenticates and lives in its own dedicated table:
- School Manager -> `managers`
- Principal -> `principals`
- Teacher -> `teachers`
- Accountant -> `accountants`
- Staff & Clerk -> `staff` (Non-login)
- Student -> `students`
- Platform Admin -> `admin`

---

## 2. Inventory of the 34 Files Requiring SQL & Session Updates

| File Path | Legacy `staff_members` References | Required V2 Update Action |
| :--- | :---: | :--- |
| **`admin/schools.php`** | 10 | Update school onboarding to insert School Manager into `managers` table; update hierarchical password reset query to target `managers`. |
| **`admin/school-details.php`** | 7 | Update queries counting or listing school faculty/staff to query `managers`, `teachers`, `accountants`, and `staff`. |
| **`admin/users.php`** | 2 | Update unified directory subquery to union `managers`, `principals`, `teachers`, `accountants`, and `staff`. |
| **`school/login.php`** | 1 | Authenticate against `managers` table where `(email = ? OR login_id = ? OR employee_code = ?) AND status = 'ACTIVE'`. |
| **`school/change-password.php`** | 2 | Verify and update password in `managers` table. |
| **`school/profile.php`** | 4 | Read and update manager profile from `managers` table. |
| **`school/index.php`** | 1 | Count teachers from `teachers` and staff from `staff`. |
| **`school/teachers.php`** | 5 | Manage faculty in `teachers` table instead of `staff_members`. |
| **`school/staff.php`** | 6 | Manage non-teaching personnel in `staff` table and accountants in `accountants`. |
| **`school/roles-permissions.php`**| 2 | Read role definitions from role-specific tables. |
| **`school/salary.php`** | 2 | Read employee lists from `teachers`, `staff`, `principals`, and `accountants`. |
| **`school/sections.php`** | 2 | Select class teachers from `teachers` table. |
| **`school/teacher-attendance.php`**| 2 | Read faculty from `teachers` and log attendance in `staff_attendance`. |
| **`school/staff-attendance.php`** | 1 | Read personnel from `staff` and log in `staff_attendance`. |
| **`school/reports.php`** | 1 | Aggregate staff counts across role tables. |
| **`school/financial-reports.php`** | 1 | Aggregate payroll across role tables. |
| **`school/homework.php`** | 1 | Join homework with `teachers` table. |
| **`school/includes/schema.php`** | 2 | Update fallback schema definitions. |
| **`principal/login.php`** | 1 | Authenticate against `principals` table. |
| **`principal/change-password.php`**| 2 | Update password in `principals` table. |
| **`principal/profile.php`** | 4 | Manage principal profile in `principals` table. |
| **`principal/index.php`** | 1 | Count teachers from `teachers` table. |
| **`principal/teachers.php`** | 7 | Manage faculty and allocations against `teachers` table. |
| **`principal/sections.php`** | 2 | Select class teachers from `teachers` table. |
| **`principal/staff-attendance.php`**| 1 | Monitor attendance from `staff` and `staff_attendance`. |
| **`accountant/login.php`** | 1 | Authenticate against `accountants` table. |
| **`accountant/change-password.php`**| 2 | Update password in `accountants` table. |
| **`accountant/profile.php`** | 4 | Manage accountant profile in `accountants` table. |
| **`accountant/salary.php`** | 1 | Read employee records from role-specific tables. |
| **`accountant/payroll.php`** | 3 | Compute payroll across `teachers`, `staff`, `principals`, `accountants`. |
| **`teacher/login.php`** | 1 | Authenticate against `teachers` table. |
| **`teacher/change-password.php`** | 2 | Update password in `teachers` table. |
| **`teacher/my-profile.php`** | 4 | Manage teacher profile in `teachers` table. |
| **`teacher/index.php`** | 1 | Scoped teacher dashboard querying `teachers`. |

---

## 3. Session Variable Architecture & Harmonization

In the legacy implementation, `$_SESSION['staff_id']` was overloaded to represent whichever staff member was logged in.

Under V2, explicit role-specific primary key session variables are standardized:
- **Platform Admin:** `$_SESSION['admin_id']`, `$_SESSION['admin_role'] = 'Platform_Admin'`
- **School Manager:** `$_SESSION['manager_id']` (with backward-compatible alias `$_SESSION['staff_id']`), `$_SESSION['school_id']`
- **Principal:** `$_SESSION['principal_id']` (with alias `$_SESSION['staff_id']`), `$_SESSION['school_id']`
- **Teacher:** `$_SESSION['teacher_id']` (with alias `$_SESSION['staff_id']`), `$_SESSION['school_id']`
- **Accountant:** `$_SESSION['accountant_id']` (with alias `$_SESSION['staff_id']`), `$_SESSION['school_id']`
- **Student:** `$_SESSION['student_id']`, `$_SESSION['school_id']`

Maintaining the legacy alias `$_SESSION['staff_id']` alongside the primary role session variable ensures that existing reporting and logging routines continue to function without breaking backward compatibility during phased deployment.
