# SANSKAAR ERP — COMPLETE ARCHITECTURAL AUDIT REPORT

> [!NOTE]
> **PHASE 2 HARDENING UPDATE:**  
> Architectural defects identified in this baseline (such as dual-table mirror collisions and salary schema normalization) have been resolved.  
> Refer to **[QA_PHASE2_REMEDIATION_LOG.md](file:///F:/Developer%20Abhishek/Website/sanskaar/QA_PHASE2_REMEDIATION_LOG.md)** and **[QA_FULL_ERP_FINAL_PRODUCTION_READINESS_REPORT.md](file:///F:/Developer%20Abhishek/Website/sanskaar/QA_FULL_ERP_FINAL_PRODUCTION_READINESS_REPORT.md)** for final architecture certification.

**Project:** Sanskaar ERP (Multi-Tenant School Operating System for Nepal)  
**Environment:** Windows 11 • XAMPP • Apache 2.4 • PHP 8.2+ • MySQL 8.0 (InnoDB)  
**Audit Date:** 2026-11-19  
**Audit Standard:** Karpathy Engineering Guidelines ([SKILL.md](file:///C:/Users/kkuma/.agents/skills/karpathy-guidelines/SKILL.md))  
**Audit Mode:** STRICT READ-ONLY AUDIT (Zero application modifications, zero schema changes)  
**Target Database:** `sanskaar_db` (62 InnoDB tables)  

---

## 1. Architectural Overview & System Topology

Sanskaar ERP is designed as a multi-tenant Educational SaaS platform tailored for the educational ecosystem of Nepal. The system provides institutional tenant isolation (`school_id`), role-specific administrative portals, double-entry accounting, CDC letter grading, and bilingual support (English / Nepali).

### High-Level System Architecture

```mermaid
graph TD
    Client["Browser Client / Device"] --> NginxApache["Apache 2.4 / PHP 8.2+"]
    
    subgraph "SaaS Platform Level"
        AdminPortal["Super Admin Portal (/admin/)<br>15 PHP files • SaaS Infrastructure"]
    end
    
    subgraph "Institutional Level (Tenant Scoped by school_id)"
        ManagerPortal["School Manager Portal (/school/)<br>52 PHP files • Operational Core (FROZEN)"]
        PrincipalPortal["Principal Portal (/principal/)<br>31 PHP files • Academic Leadership"]
        AccountantPortal["Accountant Portal (/accountant/)<br>28 PHP files • Billing & Ledger"]
        TeacherPortal["Teacher Portal (/teacher/)<br>30 PHP files • Classes & Grades"]
        StudentPortal["Student Portal (/student/)<br>18 PHP files • Portal & Submissions"]
    end
    
    subgraph "Core Shared Foundation (/config/)"
        DatabaseCfg["database.php<br>PDO UTF-8 Connection Pool"]
        AuthSecurity["auth_security.php<br>CSRF, Throttling, Headers"]
        AuthService["auth_service.php<br>V2 Multi-Role Authenticator"]
    end
    
    subgraph "Database (sanskaar_db • 62 InnoDB Tables)"
        V2RoleTables["V2 Role Tables<br>admin, managers, principals,<br>accountants, teachers, students, staff"]
        TenantTables["Tenant Entities<br>classes, sections, subjects,<br>exams, homework, fee_invoices"]
        MirrorTables["Legacy Mirror Tables<br>staff_members, activity_logs"]
    end

    NginxApache --> AdminPortal
    NginxApache --> ManagerPortal
    NginxApache --> PrincipalPortal
    NginxApache --> AccountantPortal
    NginxApache --> TeacherPortal
    NginxApache --> StudentPortal

    AdminPortal --> CoreShared
    ManagerPortal --> CoreShared
    PrincipalPortal --> CoreShared
    AccountantPortal --> CoreShared
    TeacherPortal --> CoreShared
    StudentPortal --> CoreShared

    CoreShared --> DatabaseCfg
    DatabaseCfg --> V2RoleTables
    DatabaseCfg --> TenantTables
    DatabaseCfg --> MirrorTables
```

---

## 2. Directory & Portal Inventory

| Portal Directory | File Count | Role Ownership | Primary Responsibilities |
| :--- | :---: | :--- | :--- |
| **`admin/`** | 15 files (+ 6 includes) | `Platform_Admin` | Multi-school onboarding, subscription tiers, platform payments, global telemetry, and SaaS logs. |
| **`school/`** | 52 files (+ 7 includes) | `School_Manager` | Master operational management, timetable, class creation, admissions, and personnel directory. *(Frozen baseline, signed off)*. |
| **`principal/`** | 31 files (+ 5 includes) | `Principal` | Academic quality oversight, faculty evaluations, grade promotions, CDC report card sign-offs, and circulars. |
| **`accountant/`** | 28 files (+ 5 includes) | `Accountant` | Student fee invoicing, POS fee counter, double-entry vouchers, bank transactions, and payroll. |
| **`teacher/`** | 30 files (+ 5 includes) | `Teacher` | Daily classroom attendance, homework creation, lesson planning, and examination marks entry. |
| **`student/`** | 18 files (+ 5 includes) | `Student` | Attendance tracking, homework submissions, fee invoices, printable admit cards, and report cards. |
| **`config/`** | 3 files | Shared Core | Database connection, CSRF protection, session hardening, progressive rate-limiting, and V2 authentication. |
| **`uploads/`** | Storage | Shared | Media assets, student homework submissions, and institutional documents. |

---

## 3. Database Architecture: V2 Schema vs. Legacy Mirrors

### 3.1 Role Table Structure
The database schema operates under Sanskaar ERP V2 architecture where each user role occupies an independent database table with its own `AUTO_INCREMENT` primary key sequence:

| Role | V2 Primary Table | Unique Constraints | Login Enabled? |
| :--- | :--- | :--- | :---: |
| **Platform Administrator** | `admin` | `(email)`, `(login_id)` | **YES** |
| **School Manager** | `managers` | `(school_id, employee_code)`, `(school_id, login_id)` | **YES** |
| **Principal** | `principals` | `(school_id, employee_code)`, `(school_id, login_id)` | **YES** |
| **Accountant** | `accountants` | `(school_id, employee_code)`, `(school_id, login_id)` | **YES** |
| **Teacher** | `teachers` | `(school_id, employee_code)`, `(school_id, login_id)` | **YES** |
| **Student** | `students` | `(school_id, admission_no)`, `(school_id, student_code)` | **YES** |
| **Operational Staff & Clerks** | `staff` | `(school_id, employee_code)` | **NO** |

> [!IMPORTANT]
> **V2 Architectural Rule on Operational Personnel:**  
> Non-teaching operational staff (bus drivers, security guards, sweepers, and office clerks) enrolled in the `staff` table **do not have portal login accounts** by design (`config/auth_service.php:155-159`). They are recorded for HR, attendance (`staff_attendance`), and payroll (`staff_salaries`) purposes only.

### 3.2 Legacy Mirror Table (`staff_members`)
The ERP maintains a dual-write fallback mirror in `staff_members` for backward compatibility with older queries:
- `staff_members` has a single sequential primary key (`id INT AUTO_INCREMENT`).
- Each employee row mirrors their unique code into `staff_members.staff_code`.

### 3.3 Critical Architectural Finding: ID Collision in Mirror Updates (`DEF-ARCH-01`)
- **Finding ID:** `DEF-ARCH-01`
- **Severity:** **HIGH**
- **Affected Files:** `principal/teachers.php:118,140`, `school/teachers.php:91`, `teacher/my-profile.php:35`, `accountant/profile.php:31`, `principal/profile.php:31`.
- **Root Cause:** Dual-table update queries attempt to synchronize changes to `staff_members` using the primary table's `$id`:
  ```php
  // VULNERABLE PATTERN:
  $upStmt2 = $pdo->prepare("UPDATE staff_members SET status = 'Inactive' WHERE id = ? AND school_id = ?");
  $upStmt2->execute([$teacherId, $schoolId]);
  ```
- **Consequence:** Because each table (`teachers`, `managers`, `principals`, `staff_members`) maintains an independent `AUTO_INCREMENT` sequence, `$teacherId = 1` does **not** correspond to `$teacherId = 1` in `staff_members`. In School 7, `staff_members.id = 1` is the **School Manager**! Updating a teacher whose ID is 1 inadvertently overwrites the School Manager's mirror record!
- **Required Architectural Fix:** All mirror updates must match on `staff_code = ? AND school_id = ?` (guaranteed unique), never on mismatched primary key IDs.

---

## 4. Multi-Tenant Isolation Architecture

Institutional multi-tenancy is enforced through the tenant key `school_id`:
1. **Session Pinning:** Upon authentication, `$_SESSION['school_id']` is initialized from the database record and locked into the session.
2. **Helper Binding:** `get_school_id()` extracts `(int)$_SESSION['school_id']`.
3. **Query Parameterization:** All read and write queries across institutional tables bind `WHERE school_id = ?`.
4. **Tenant Barrier:** Cross-tenant access is structurally prevented because `school_id` cannot be overwritten by client-supplied GET or POST parameters.

---

## 5. Localization & Nepal Compliance

The codebase embeds deep compliance with Nepalese educational and regulatory frameworks:
- **Currency:** Nepalese Rupee (NPR), formatted via `format_npr()` and displayed with symbol `Rs. / NPR`.
- **Calendar & Session Tracking:** Native support for Bikram Sambat (BS) academic sessions (e.g. `2083-05-20`, `Mangsir 2083`).
- **Grading Standard:** Compliant with Nepal's National Examination Board (NEB) and Curriculum Development Centre (CDC) Letter Grading Guidelines 2078 (`compute_cdc_grade()` in `principal/includes/db.php`).
- **Telecom & SMS:** SMS notification hooks tailored for Sparrow SMS API endpoints.
- **Language Localization:** `i18n.php` dictionary supports runtime switching between English and Nepali (`नेपाली`).

---

## 6. Document & File Handling Architecture

- **Active File Uploads:** Audited across all portals. The sole active multipart file upload handler in the current codebase is `student/assignments.php` (homework & project submission).
- **Security Validation:**
  - File extension allowlist: `.pdf`, `.docx`, `.jpg`, `.png`, `.zip`.
  - MIME type verification: utilizes `finfo_file()` for server-side verification.
  - Storage collision prevention: utilizes `bin2hex(random_bytes(16))` for randomized target paths.
  - Upload target directory: `uploads/submissions/`.
- **Missing File Upload Features:** Class study materials (`study-materials.php`) and question papers (`question-papers.php`) currently record document metadata into `study_materials` and `question_papers` tables rather than handling multipart binary uploads.

---

## 7. Architectural Risk Summary

| Risk ID | Architecture Area | Risk Level | Description |
| :--- | :--- | :---: | :--- |
| **DEF-ARCH-01** | Mirror Table Sync | **HIGH** | Role table ID assumed equal to `staff_members.id`, causing cross-employee mirror record corruption. |
| **DEF-ARCH-02** | Notice Decoupling | **MEDIUM** | `teacher/notices.php` writes to `school_documents` instead of `school_notices`, isolating teacher notices from student view. |
| **DEF-ARCH-03** | Leave Workflow Disconnection | **MEDIUM** | Leave applications from students and teachers are saved to DB but have no management review interface in manager or principal portals. |
| **DEF-ARCH-04** | Promotion Section Orphanage | **MEDIUM** | Batch student promotion updates `class_id` without clearing or reassigning `section_id`. |
