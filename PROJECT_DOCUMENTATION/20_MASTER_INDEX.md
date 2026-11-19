# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 20: Master Index & Executive Audit Summary

---

### 1. Executive Summary & Audit Scorecard

A complete, non-destructive, read-only reverse engineering audit of the **Sanskaar ERP** codebase and database (`sanskaar_db`) was conducted on **November 18, 2026**. 

The system was inspected across its physical directory structure, operational portals, authentication guards, business workflows, and live MySQL database schema. The final system is documented in 20 comprehensive markdown files located in:
`F:\Developer Abhishek\Website\sanskaar\PROJECT_DOCUMENTATION\`

#### Master Audit Scorecard:
- **Total Physical Repository Files:** 617 Files
- **Total PHP Source Files:** 273 PHP Files
- **Total Active Operational Web Pages:** 174 PHP Pages (Excluding includes and test scripts)
- **Total Database Tables:** 55 Tables (46 Core Operational, 5 Backup Snapshots, 4 Dormant/Legacy)
- **Total User Roles Discovered:** 6 Primary Active Roles + 2 Staff Sub-Roles
- **Total Functional Modules Cataloged:** 10 Core Functional Domains (~199 Features)
- **Total Backend Endpoints / Action Handlers:** 85+ Distinct Form POST Handlers & Streaming Routes
- **Feature Implementation Breakdown:**
  - **WORKING (End-to-End Verified):** 165 Features (~83%)
  - **PARTIAL (Heuristic / Stubs):** 16 Features (~8%)
  - **UI ONLY (Visual / Missing POST):** 18 Features (~9%)
  - **BROKEN / FATAL:** 0 Features (0%)
  - **MISSING:** 0 Features (0%)
- **Uninspected Files or Blocked Areas:** **None.** 100% of files, database tables, and routes were inspected directly via filesystem and database interrogation.

---

### 2. Master Table of Contents & Documentation Index

Click any link below to open the corresponding technical documentation:

| Document ID & Filename | Scope & Primary Contents |
| :--- | :--- |
| [01_PROJECT_OVERVIEW.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/01_PROJECT_OVERVIEW.md) | Executive summary, project metadata, vision, multi-tenant architecture, national standard alignment (Nepal CDC/NEB, Bikram Sambat, NPR), and high-level system statistics. |
| [02_PROJECT_STRUCTURE.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/02_PROJECT_STRUCTURE.md) | Full repository directory tree, file classifications (active controllers, shared components, static prototypes, migrations, test suites), and shared includes architecture (`db.php`, `header.php`, `footer.php`, `sidebar.php`, `topbar.php`). |
| [03_USER_ROLES_AND_HIERARCHY.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/03_USER_ROLES_AND_HIERARCHY.md) | Deep breakdown of all discovered roles (`Platform_Admin`, `School_Manager`, `Principal`, `Accountant`, `Teacher`, `Student`, `Staff`/`Clerk`, Parents), login endpoints, session variables, password reset authority, and Mermaid role hierarchy diagrams. |
| [04_MAIN_ADMIN_MODULES.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/04_MAIN_ADMIN_MODULES.md) | Deep audit of all 15 Platform Super Admin pages (`admin/`), SaaS telemetry, pricing tiers, payment ledger, support desk, activity logs, and a dedicated deep-dive into atomic **School Onboarding**. |
| [05_SCHOOL_MANAGER_MODULES.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/05_SCHOOL_MANAGER_MODULES.md) | Complete functional audit of all 52 School Manager modules (`school/`): admissions, academic wings, fee collection, staff payroll, examinations, Sparrow SMS, and AI pedagogical tools. |
| [06_PRINCIPAL_MODULES.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/06_PRINCIPAL_MODULES.md) | Complete functional audit of all 31 Principal modules (`principal/`): faculty allocation, academic oversight, terminal broadsheets, report card signing, leave approvals, and certificate studio. |
| [07_ACCOUNTANT_MODULES.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/07_ACCOUNTANT_MODULES.md) | Complete functional audit of all 28 Accountant modules (`accountant/`): cashier fee POS counter, printable tax receipts, overdue fee reminders, double-entry vouchers (JV/PV/RV/CV), general ledger, banking reconciliation, and staff payroll. |
| [08_TEACHER_MODULES.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/08_TEACHER_MODULES.md) | Complete functional audit of all 30 Teacher modules (`teacher/`): allocated classroom directory, student password resets, daily roll call, homework, coursework submissions & file grading, and CDC 35% theory marks entry. |
| [09_STUDENT_MODULES.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/09_STUDENT_MODULES.md) | Complete functional audit of all 18 Student modules (`student/`): personal attendance register, daily routine, coursework file upload desk, fee ledger, printable receipts, terminal report cards with GPA, and certificate requisitions. |
| [10_DATABASE_SCHEMA.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/10_DATABASE_SCHEMA.md) | Complete reverse-engineered schema for all 55 database tables in `sanskaar_db`, detailing column types, nullability, default values, primary keys, foreign keys, unique constraints, and row counts across 10 functional categories. |
| [11_DATABASE_ERD.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/11_DATABASE_ERD.md) | High-resolution Mermaid Entity Relationship Diagram (ERD), table dependency graph, foreign key constraints, cascade rules, and safe table creation order. |
| [12_ROLE_PERMISSION_MATRIX.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/12_ROLE_PERMISSION_MATRIX.md) | Comprehensive Role × Module permission matrix (Full Access, View Only, Limited Access, No Access) based on server-side code checks, tenant scoping rules, and hierarchical password governance. |
| [13_AUTHENTICATION_SECURITY.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/13_AUTHENTICATION_SECURITY.md) | Authentication lifecycles, Bcrypt password hashing (`PASSWORD_DEFAULT`), forced first-login password updates (`must_change_password`), session cookie security, multi-tenant IDOR defense (`get_school_id()`), CSRF verification, rate limiting, and file upload protection (`.htaccess`). |
| [14_BUSINESS_WORKFLOWS.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/14_BUSINESS_WORKFLOWS.md) | 28 end-to-end business workflows with step-by-step descriptions and Mermaid sequence diagrams: tenant onboarding, student enrollment, classroom roll call, coursework submission & grading, examination & broadsheet compilation, POS fee collection, and payroll. |
| [15_API_AND_BACKEND_INVENTORY.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/15_API_AND_BACKEND_INVENTORY.md) | Master inventory of all 85+ backend PHP action handlers, AJAX endpoints, and authenticated file streaming controllers, detailing HTTP methods, action parameters, affected tables, and role requirements. |
| [16_UI_DESIGN_SYSTEM.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/16_UI_DESIGN_SYSTEM.md) | Design language documentation: typography (`Plus Jakarta Sans`, `Inter`, `Noto Sans Devanagari`), role-based accent color tokens, responsive layout grid, component catalog (KPI cards, tables, inputs, modals), and the bilingual translation engine (`language.js` + `i18n.php`). |
| [17_FEATURE_IMPLEMENTATION_STATUS.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/17_FEATURE_IMPLEMENTATION_STATUS.md) | Exhaustive feature-by-feature implementation scorecard classifying 199 features as WORKING, PARTIAL, or UI ONLY, with verifiable technical evidence for each classification. |
| [18_KNOWN_ISSUES_AND_TECHNICAL_DEBT.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/18_KNOWN_ISSUES_AND_TECHNICAL_DEBT.md) | Detailed technical debt audit: public file upload folder risks, absent self-service password recovery, duplicate certificate tables (`school_certificates` vs `student_certificates`), dormant tables, redundant column names, and client-side ID card limitations. |
| [19_REBUILD_ROADMAP.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/19_REBUILD_ROADMAP.md) | Dependency-ordered, beginner-friendly rebuild blueprint divided into 11 logical phases with required database tables, pages, architectural explanations, and acceptance testing criteria for rebuilding Sanskaar ERP from scratch. |
| [20_MASTER_INDEX.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/20_MASTER_INDEX.md) | This master document: executive scorecard, complete table of contents, and quick-start rebuild orientation guide. |

---

### 3. Quick-Start Orientation for the Rebuild Developer

If you are rebuilding Sanskaar ERP yourself, follow this reading and execution sequence:
1. **Understand the Big Picture:** Read [01_PROJECT_OVERVIEW.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/01_PROJECT_OVERVIEW.md) and [03_USER_ROLES_AND_HIERARCHY.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/03_USER_ROLES_AND_HIERARCHY.md) to grasp the multi-tenant architecture and how roles relate to one another.
2. **Understand the Data Model:** Study [10_DATABASE_SCHEMA.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/10_DATABASE_SCHEMA.md) and [11_DATABASE_ERD.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/11_DATABASE_ERD.md) to see how tables, foreign keys, and indexes connect.
3. **Understand the Business Workflows:** Review [14_BUSINESS_WORKFLOWS.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/14_BUSINESS_WORKFLOWS.md) and [13_AUTHENTICATION_SECURITY.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/13_AUTHENTICATION_SECURITY.md) to understand how data moves from role to role.
4. **Learn from Past Mistakes:** Read [18_KNOWN_ISSUES_AND_TECHNICAL_DEBT.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/18_KNOWN_ISSUES_AND_TECHNICAL_DEBT.md) to avoid repeating legacy schema and security bugs.
5. **Execute the Rebuild Step-by-Step:** Follow [19_REBUILD_ROADMAP.md](file:///F:/Developer%20Abhishek/Website/sanskaar/PROJECT_DOCUMENTATION/19_REBUILD_ROADMAP.md) from Phase 1 through Phase 11.
