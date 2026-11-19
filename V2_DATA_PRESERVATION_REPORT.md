# SANSKAAR ERP — V2 DATA PRESERVATION REPORT

**Execution Timestamp:** 2026-11-19 01:00:00 (Asia/Kathmandu)  
**Target Environment:** Local XAMPP (PHP 8.2+, MySQL 8.0+)  
**Database Name:** `sanskaar_db`  
**Migration Mode:** Non-destructive In-Place Incremental Migration  

---

## 1. Executive Summary

This report certifies that the live database migration of **Sanskaar ERP** from the legacy schema to the **V2 Multi-Tenant Role-Separated Schema** was executed with **Zero Data Loss**. All existing school records, platform administrators, institutional managers, configuration settings, and structural metadata were fully preserved, validated, and linked into the new schema.

---

## 2. Pre-Migration Backup Verification

Before any database modifications or ALTER TABLE commands were executed, a complete verified mysqldump backup of `sanskaar_db` was created.

- **Backup File Location:** `F:\Developer Abhishek\Website\sanskaar\backups\sanskaar_db_pre_v2_migration_20261118_192532.sql`
- **File Size:** `75,765 bytes` (~73.99 KB)
- **Status:** Verified, non-empty, contains complete schema and data for 55 tables and 48 records.
- **Key Records Verified in Backup:**
  - `schools`: 1 active school (ID 7)
  - `staff_members`: 1 active manager (ID 1, Abhishek Chaudhary)
  - `admin`: 1 super admin (ID 1, admin@sanskaar.io)
  - `subscription_plans`: 4 plan tiers
  - `school_subscriptions`: 1 active subscription for School 7
  - `academic_years`: 1 active academic session for School 7

---

## 3. School ID 7 Preservation Details

The primary tenant record in the live database was **School ID 7 ("Bhartiya Institute of Technology")**. The V2 migration preserved this record in place without dropping, recreating, or re-indexing the table.

| Attribute | Value Before Migration | Value After V2 Migration | Status |
| :--- | :--- | :--- | :--- |
| **id** | `7` | `7` | **Preserved (Exact Match)** |
| **name** | `Bhartiya Institute of Technology` | `Bhartiya Institute of Technology` | **Preserved** |
| **code** | `NP-001` | `NP-001` | **Preserved** |
| **slug** | `bhartiya-institute-of-technology` | `bhartiya-institute-of-technology` | **Preserved** |
| **email** | `contact@bit.edu.np` | `contact@bit.edu.np` | **Preserved** |
| **phone** | `9800000000` | `9800000000` | **Preserved** |
| **address** | `Biratnagar, Morang` | `Biratnagar, Morang` | **Preserved** |
| **city** | `Biratnagar` | `Biratnagar` | **Preserved** |
| **state / province** | `Koshi` | `Koshi` | **Preserved** |
| **country_code** | *(null / default)* | `'NP'` | **Enhanced (V2 Standard)** |
| **currency_code** | *(null / default)* | `'NPR'` | **Enhanced (V2 Standard)** |
| **timezone** | *(null / default)* | `'Asia/Kathmandu'` | **Enhanced (V2 Standard)** |
| **locale** | *(null / default)* | `'en'` | **Enhanced (V2 Standard)** |
| **calendar_type** | *(null / default)* | `'BIKRAM_SAMBAT'` | **Enhanced (V2 Standard)** |
| **education_board** | *(null / default)* | `'NEB'` | **Enhanced (V2 Standard)** |
| **status** | `'active'` | `'ACTIVE'` | **Normalized to V2 Enum** |
| **created_at** | `2026-03-30 08:35:10` | `2026-03-30 08:35:10` | **Preserved** |

---

## 4. School Manager Preservation & Migration to `managers` Table

In the legacy database, the School Manager was stored in the generic `staff_members` table with `role = 'manager'`. Under V2, school managers have their own dedicated table `managers`.

The record was securely migrated to `managers` with strict verification of identity and credential integrity:

| Field | Source (`staff_members`) | Target (`managers`) | Verification Status |
| :--- | :--- | :--- | :--- |
| **id** | `1` | `1` | **Preserved Primary Key** |
| **school_id** | `7` | `7` | **Preserved Tenant Association** |
| **employee_code** | `'MGR-007'` | `'MGR-007'` | **Preserved** |
| **login_id** | `luckysingh955416@gmail.com` | `luckysingh955416@gmail.com` | **Mapped from email** |
| **first_name** | `'Abhishek'` | `'Abhishek'` | **Preserved** |
| **last_name** | `'Chaudhary'` | `'Chaudhary'` | **Preserved** |
| **email** | `'luckysingh955416@gmail.com'` | `'luckysingh955416@gmail.com'` | **Preserved** |
| **phone** | `'9800000000'` | `'9800000000'` | **Preserved** |
| **password_hash** | `$2y$10$U3... (Bcrypt)` | `$2y$10$U3... (Bcrypt)` | **100% Identical Hash Preserved** |
| **must_change_password** | `0` | `0` | **Preserved (No forced reset)** |
| **status** | `'active'` | `'ACTIVE'` | **Normalized to V2 Enum** |
| **joining_date** | `2026-03-30` | `2026-03-30` | **Preserved** |

**Legacy Table Safety:** `staff_members` table was NOT dropped. It remains in place as an immutable reference backup in the database.

---

## 5. Super Admin Preservation (`admin` Table)

The Super Admin user in `admin` table was preserved and upgraded with V2 columns:

| Field | Value | Preservation Note |
| :--- | :--- | :--- |
| **id** | `1` | Maintained primary key |
| **login_id** | `admin@sanskaar.io` | Populated from existing email |
| **username** | `admin` | Preserved |
| **email** | `admin@sanskaar.io` | Preserved |
| **name** | `System Administrator` | Preserved |
| **password_hash** | Valid Bcrypt hash | Hash intact and functional |
| **status** | `'ACTIVE'` | Normalized from legacy 'active' |

---

## 6. Subscriptions, Academic Years, and Dependent Records

All existing relational records connected to School 7 remain intact:
1. **`school_subscriptions`:** Active subscription linked to School ID 7 and Plan ID 2 ("Growth") preserved.
2. **`academic_years`:** Active academic year record (`2082-2083` / `2025-2026`) linked to School ID 7 preserved.
3. **`school_settings`:** Key-value configuration preserved and extended with V2 settings fields (`academic_year_label`, `calendar_type`, `currency_code`, etc.).

---

## 7. Zero Data Loss Conclusion

- **Tables Dropped:** `0`
- **Rows Deleted:** `0`
- **Passwords Overwritten:** `0`
- **Tenant Mismatches:** `0`
- **Migration Outcome:** **SUCCESSFUL & FULLY PRESERVED**
