# Sanskaar ERP v2.1 — First-Time Account Onboarding Role Matrix

**Document Reference:** `FIRST_TIME_ONBOARDING_ROLE_MATRIX.md`  
**Date:** November 20, 2026  
**System Version:** Sanskaar ERP v2.1 Enterprise Edition  
**Compliance Standard:** Karpathy Guidelines for Secure, Minimalist, Zero-Migration Architectural Design  

---

## 1. Role-by-Role Onboarding Specification Matrix

Sanskaar ERP v2.1 enforces strict role separation across six distinct authentication portals. Each role authenticates against its dedicated database table, receives cryptographically unpredictable initial credentials, undergoes mandatory first-time password rotation, validates role-specific particulars, and unlocks the respective operational workspace.

| Role | Portal Endpoint | Provisioning Authority | Database Table | Login Identifier(s) | Initial Temporary Password Format | Verification Checklist & Scope | Primary Dashboard Target | Separation of Duties & Boundary Governance |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **Super Admin** | `/admin/` | System Bootstrap / Existing Super Admin | `admin` | `login_id`, `email` | `Adm!` + 6-char hex + `@` + 3-digit random (CSPRNG) | Verify Platform Admin Name, Email, Emergency Contact; acknowledge cloud multi-tenant infrastructure & data security obligations | `index.php` (Platform Overview) | Isolated from individual school operational and financial data; governance over multi-tenant lifecycle only |
| **School Manager** | `/school/` | Super Admin (`admin/schools.php`) | `managers` | `employee_code`, `login_id`, `email` | `Mgr!` + 6-char hex + `@` + 3-digit random (CSPRNG) | Verify Institutional Identity, Official Contact, School Code (`TEST-SCH-01`), affiliation details; acknowledge institutional governance | `index.php` (Institutional Control) | Read-only access to academic grading; non-disbursement access to accounting; primary administrative authority for school |
| **Principal** | `/principal/` | Authorized School Manager (`school/staff.php`) | `principals` | `employee_code`, `login_id`, `email` | `Prn!` + 6-char hex + `@` + 3-digit random (CSPRNG) | Verify Academic Leadership Designation, Contact Number, Academic Division; acknowledge grading integrity & curriculum standards | `index.php` (Academic Leadership) | Academic authority; dual-control approver for purchase vouchers and payroll; strictly isolated from bursar cash intake |
| **Accountant** | `/accountant/` | Authorized School Manager (`school/staff.php`) | `accountants` | `employee_code`, `login_id`, `email` | `Acc!` + 6-char hex + `@` + 3-digit random (CSPRNG) | Verify Bursar Designation, Contact Phone, Financial Office; acknowledge dual-control disbursement rules & SoD compliance | `index.php` (Financial Workspace) | Initiates fee collections, expense vouchers, and payroll; strictly prohibited from self-approving expenditures |
| **Teacher** | `/teacher/` | Authorized School Manager / Principal (`school/teachers.php`, `principal/teachers.php`) | `teachers` | `employee_code`, `login_id`, `email` | `Tch!` + 6-char hex + `@` + 3-digit random (CSPRNG) | Verify Teaching Department, Qualifications, Contact Mobile, Allocated Classes/Subjects; acknowledge evaluation ethics | `index.php` (Faculty Workspace) | Marks entry and classroom attendance for assigned subjects/sections; strictly locked out of fee management and financial ledgers |
| **Student** | `/student/` | Authorized School Manager / Principal (`school/admissions.php`, `principal/admissions.php`) | `students` | `student_code`, `admission_no` (with School Code) | `Stu!` + 6-char hex + `@` + 3-digit random (CSPRNG) | Verify Student Name, Admission No, Enrolled Class/Section, Guardian Particulars; optionally update personal email; acknowledge student code | `index.php` (Student Portal) | Read-only access to fee receipts, academic progress, and notices; strictly locked out of all administrative faculties |

---

## 2. Onboarding Lifecycle Stages

Every provisioned account moves through a deterministic four-step progression:

```
[ Step 1: Account Provisioned ]
              │
              ▼ (Authorized Administrator securely delivers initial credentials)
[ Step 2: First-Time Authentication ]
              │
              ▼ (System detects must_change_password = 1 && password_changed_at IS NULL)
[ Step 3: Mandatory Password Setup ]
              │
              ▼ (User submits valid new password >= 8 chars, distinct from temporary)
[ Step 4: Role Profile Verification & Policy Acknowledgment ]
              │
              ▼ (User verifies particulars and checks mandatory acknowledgment)
[ Onboarding Complete: Full Dashboard Access Unlocked ]
```

---

## 3. Profile Verification: Permitted vs. Immutable Attributes

To maintain institutional integrity and prevent unauthorized elevation of privilege during onboarding, Sanskaar ERP v2.1 enforces strict immutability on organizational bindings:

### A. Immutable Fields (System-Enforced Read-Only)
- **Institutional Identity:** `school_id`, `school_code`, `school_name`
- **System Identifiers:** `id`, `employee_code`, `student_code`, `admission_no`
- **Core Security Role:** `role`, `status`, `account_type`
- **Academic Placement:** Assigned Classes, Assigned Sections, Academic Stream, Affiliation Level
- **Financial Bounds:** Basic Salary, Fee Group, Fee Category, Ledger Allocations

### B. Permitted Editable Fields
- **Platform Admin:** Full Name, Emergency Contact Phone
- **School Manager:** Full Name, Primary Contact Phone
- **Principal:** Full Name, Contact Mobile
- **Accountant:** Full Name, Office Extension / Mobile
- **Teacher:** Full Name, Contact Mobile (Qualifications and Department are presented for review; corrections routed to School Manager)
- **Student:** Personal / Notification Email (Guardian details, house, class, and roll number are presented for review; corrections routed to School Admissions Office)

---

## 4. Separation of Duties (SoD) & Governance Enforcements

1. **No Generic Accounts:** No universal `users` table exists. Each role authenticates against its specialized table (`admin`, `managers`, `principals`, `accountants`, `teachers`, `students`).
2. **Support Staff Exclusion:** Clerks, bus drivers, and peons receive no system login accounts; operational workflows record them as staff metadata only.
3. **Parent/Guardian Policy:** Parents access student information strictly via student-specific credentials or student report cards; no separate parent login accounts are provisioned.
4. **Deferred Policy Status:** The Principal executive salary self-approval condition remains documented as an `OPEN GOVERNANCE ISSUE — AWAITING MANAGEMENT DECISION` with zero unauthorized modifications to financial logic.
