# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 01: Project Overview, Architecture & Technology Stack

---

### 1. Executive Summary & Purpose

**Sanskaar ERP** is an enterprise-grade, multi-tenant School Management System and Software-as-a-Service (SaaS) platform tailored specifically to the administrative, academic, financial, and regulatory requirements of private and public educational institutions in **Nepal**. 

The system provides a centralized platform administration portal for the SaaS provider alongside isolated institutional portals for school stakeholders. The ERP is architected to respect national academic frameworks:
- **Nepal Curriculum Development Centre (CDC)** and **National Examinations Board (NEB)** grading standards (enforcing the mandatory 35% theory pass threshold, GPA computation, and terminal BroadSheet generation).
- **Bikram Sambat (B.S. / वि.सं.)** national calendar alongside Gregorian (A.D.) dates.
- **Nepalese Rupee (NPR / रू)** currency, local fee structures, late fine rules, and scholarship exemptions.
- **Bilingual interface** supporting real-time toggling between English and Nepali (Devanagari script).

This document serves as the foundational architectural blueprint for reverse-engineering the existing system and rebuilding it cleanly from scratch.

---

### 2. High-Level Project Information

| Parameter | Current System Value |
| :--- | :--- |
| **Project Name** | Sanskaar ERP (संस्कार ई.आर.पी.) |
| **Project Root Path** | `F:\Developer Abhishek\Website\sanskaar` |
| **Documentation Directory** | `F:\Developer Abhishek\Website\sanskaar\PROJECT_DOCUMENTATION` |
| **Local Web URL** | `http://localhost/` |
| **Primary Database** | `sanskaar_db` (MySQL 8.0+ / MariaDB InnoDB) |
| **Application Runtime** | PHP 8.1+ / PHP 8.2+ (Procedural with PDO Object-Oriented DB layer) |
| **Styling & CSS Framework** | Tailwind CSS (v3 CDN) + Custom Tokens (`assets/css/main.css`) |
| **Client-Side Scripting** | Vanilla JavaScript (ES6+), Alpine.js / Tailwind UI pattern |
| **Typography & Fonts** | Plus Jakarta Sans, Inter, Noto Sans Devanagari (Google Fonts) |
| **Iconography** | Lucide Icons / Heroicons (Inline SVG components) |
| **Localization Engine** | Custom Session/Cookie-persisted i18n Dictionary (`i18n.php` + `language.js`) |
| **SMS Gateway Integration** | Sparrow SMS API (Nepal telecom gateway integration stubs) |
| **Payment Gateways** | eSewa and Khalti payment gateway configurations |

---

### 3. Core Architectural Paradigm

Sanskaar ERP employs a **Single-Database Shared-Schema Multi-Tenant Architecture** partitioned by an integer tenant identifier (`school_id`).

```mermaid
graph TD
    subgraph SaaS_Platform_Level ["Platform Administration Layer (admin/)"]
        SuperAdmin["Super Admin / Platform Admin<br>(Table: admin)"]
        GlobalDB["Global Entities<br>(schools, subscription_plans, payments, system_settings)"]
    end

    subgraph Tenant_Boundary ["Tenant Isolation Boundary (WHERE school_id = :school_id)"]
        SchoolManager["School Manager<br>(Table: staff_members, role='School_Manager')"]
        Principal["Principal<br>(Table: staff_members, role='Principal')"]
        Accountant["Accountant<br>(Table: staff_members, role='Accountant')"]
        Teacher["Teacher<br>(Table: staff_members, role='Teacher')"]
        Student["Student & Parents<br>(Table: students)"]
    end

    SuperAdmin -->|Provisions & Manages| SchoolManager
    SchoolManager -->|Configures & Manages| Principal
    SchoolManager -->|Configures & Manages| Accountant
    Principal -->|Supervises & Allocates| Teacher
    Teacher -->|Teaches, Marks & Grades| Student
    Accountant -->|Bills & Collects Fees| Student
```

#### Key Architecture Principles:
1. **Tenant Isolation via Session Context:**
   Platform Admins access global records across all schools. School-level users have their tenant context bound into their session (`$_SESSION['school_id']`) upon authentication. All database read/write queries enforce `WHERE school_id = :school_id` to prevent cross-tenant data leaks (Insecure Direct Object References - IDOR).
2. **Three Credential Source Tables:**
   Rather than a single bloated users table, credentials and authentication records are maintained across three purpose-built tables:
   - `admin`: Stores Platform Administrators and SaaS support personnel.
   - `staff_members`: Stores institutional faculty, school managers, principals, accountants, teachers, and clerical staff.
   - `students`: Stores enrolled students, their guardians, admission details, and student portal login credentials.
   *(Note: A generic `users` table exists in the schema but is dormant in runtime code).*
3. **First-Login Credential Change Enforcer:**
   Every user account features a boolean flag `must_change_password`. Newly onboarded users with auto-generated initial credentials are intercepted by an authentication guard in `includes/db.php` and forced to change their password before accessing functional pages.
4. **Hierarchical Password Governance:**
   - Platform Admin resets School Manager passwords.
   - School Manager resets Principal, Accountant, Teacher, and Student passwords.
   - Teachers reset passwords for students enrolled in their assigned classrooms.
   - Students change their own passwords.

---

### 4. System Statistics & Footprint

Based on actual filesystem and database inspection conducted on the live project:

| Metric | Measured Value | Verification Source |
| :--- | :--- | :--- |
| **Total Files in Repository** | 617 files | Filesystem traversal |
| **Total PHP Source Files** | 273 files | Script inventory |
| **Total Database Tables** | 55 tables | `SHOW FULL TABLES` in `sanskaar_db` |
| **Core Operational Tables** | 46 tables | Excludes 5 backup/legacy tables & 4 dormant tables |
| **Distinct User Roles Discovered** | 6 active roles + 2 staff sub-roles | Code & DB enum inspection |
| **Total Functional Web Portals** | 6 isolated portals | Root directory inspection |
| **Total Operational Portal Pages** | 174 PHP pages | Exact page count across all 6 portals |
| - Super Admin (`/admin/`) | 15 PHP pages | `admin/*.php` |
| - School Manager (`/school/`) | 52 PHP pages | `school/*.php` |
| - Principal (`/principal/`) | 31 PHP pages | `principal/*.php` |
| - Accountant (`/accountant/`) | 28 PHP pages | `accountant/*.php` |
| - Teacher (`/teacher/`) | 30 PHP pages | `teacher/*.php` |
| - Student (`/student/`) | 18 PHP pages | `student/*.php` |

---

### 5. Functional Domains

Sanskaar ERP is divided into ten primary functional domains:

```mermaid
mindmap
  root((Sanskaar ERP))
    Platform SaaS Administration
      School Onboarding Desk
      Subscription Tiers
      Payment Gateway Records
      Global System Telemetry
    Academic Architecture
      Academic Sessions
      Class Wings & Grades
      Section Allotment
      Subject Matrix & Split
      Timetable Routine
    Faculty & Staff Administration
      Teacher Directory
      Class & Subject Allocation
      Non-Teaching Staff
      Staff Attendance Ledger
    Student Life & Enrollment
      Admissions POS Desk
      Student Directory & Profiles
      Parent Contact Directory
      ID Card Generation
    Classroom Operations
      Daily Roll Call
      Homework Desk
      Term Projects & Portfolios
      Digital Syllabus Repository
    Examination & Evaluation
      NEB/CDC Exam Setup
      Date Sheets & Routines
      35% Theory Pass Logic
      BroadSheet & Rank Matrix
      Printable Report Cards
    Double-Entry Financial Engine
      Class-wise Fee Structures
      Fee Invoices & POS Receipts
      Late Fines & Waivers
      Operating Income & Expenses
      Bank Accounts & Reconciliation
      Staff Payroll & Salaries
    Institutional Records & Certification
      Character Certificates
      Transfer Certificates
      Bonafide Certificates
      Regulatory Document Vault
    Communication & Community
      Notice Board Bulletins
      Formal Directives
      Sparrow SMS Gateway
      Parent Messaging
    AI & Predictive Analytics
      Chronic Absenteeism AI
      At-Risk Student Alerts
      AI Question Paper Synthesizer
      AI Worksheet Generator
```

---

### 6. Technical Stack Breakdown

#### 6.1 Backend Architecture
- **Language:** PHP 8.1+ / 8.2+
- **Database Driver:** PHP Data Objects (`PDO`) with prepared statements, strict parameter binding, and emulation disabled (`PDO::ATTR_EMULATE_PREPARES => false`).
- **Session Layer:** Native PHP sessions with hardened cookie directives (`SameSite=Lax`, `HttpOnly=true`, lifetime bound to browser session, HTTPS detection).
- **Security Foundation:** `config/auth_security.php` providing:
  - Cryptographically secure CSRF token generation (`bin2hex(random_bytes(32))`) and constant-time verification (`hash_equals`).
  - Brute-force rate limiting with progressive micro-sleeps and temporary lockouts.
  - Password hashing utilizing the robust `PASSWORD_DEFAULT` algorithm (Bcrypt, cost 10).

#### 6.2 Frontend Architecture
- **Styling:** Tailwind CSS utility-first framework loaded via CDN with supplementary institutional classes defined in `assets/css/main.css`.
- **Responsive Layout:** Responsive flexbox and grid layouts featuring fixed collapsible sidebars on desktop (`lg:w-64`) and slide-over drawers with backdrop overlays on mobile devices.
- **Client Interactions:** Vanilla JavaScript (`assets/js/language.js`, inline modal handlers, dynamic table filtering, print stylesheet triggers).
- **Internationalization (i18n):** Client-side DOM translation powered by `data-i18n` attributes mapped to nested dictionary objects, synchronized with server-side PHP dictionary includes (`includes/i18n.php`).

#### 6.3 Database Engine
- **Engine:** MySQL 8.0+ / MariaDB InnoDB storage engine.
- **Character Set & Collation:** `utf8mb4` with `utf8mb4_unicode_ci` to provide full native support for Nepali Devanagari script (नेपाली भाषा), emojis, and international names.
- **Referential Integrity:** InnoDB foreign keys configured with `ON DELETE CASCADE` or `ON DELETE SET NULL` on operational tables, coupled with soft-deactivation guards on financial tables.
