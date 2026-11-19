# SANSKAAR ERP — OLD TO NEW V2 SCHEMA MAPPING
**Document Reference:** `V2-SCHEMA-MAPPING-2083`  
**Target Schema:** `database/sanskaar_erp_v2_schema.sql`  
**Source Database:** `sanskaar_db` (Live)

---

## 1. Role-Specific Entity Mapping

The legacy `staff_members` table is bifurcated into five distinct role-specific tables:

```mermaid
classDiagram
    class Legacy_Staff_Members {
        +int id
        +int school_id
        +varchar staff_code
        +varchar name
        +varchar email
        +varchar password_hash
        +tinyint must_change_password
        +varchar phone
        +enum role
        +varchar designation
        +varchar department
        +varchar qualification
        +varchar experience
        +decimal salary
        +varchar attendance_rate
        +enum status
        +varchar joining_date
        +varchar photo
        +timestamp created_at
    }

    class V2_Managers {
        +bigint id
        +bigint school_id
        +varchar employee_code
        +varchar name
        +varchar login_id
        +varchar email
        +varchar password_hash
        +tinyint must_change_password
        +varchar phone
        +varchar designation
        +enum status
        +date joining_date
        +varchar photo_path
        +datetime last_login_at
        +datetime password_changed_at
        +datetime created_at
        +datetime updated_at
    }

    class V2_Principals {
        +bigint id
        +bigint school_id
        +varchar employee_code
        +varchar name
        +varchar login_id
        +varchar email
        +varchar password_hash
        +tinyint must_change_password
        +varchar phone
        +varchar designation
        +enum status
        +date joining_date
        +varchar photo_path
        +datetime last_login_at
        +datetime password_changed_at
        +datetime created_at
        +datetime updated_at
    }

    class V2_Teachers {
        +bigint id
        +bigint school_id
        +varchar employee_code
        +varchar name
        +varchar login_id
        +varchar email
        +varchar password_hash
        +tinyint must_change_password
        +varchar phone
        +varchar designation
        +varchar qualification
        +varchar department
        +decimal experience_years
        +enum status
        +date joining_date
        +varchar photo_path
        +datetime last_login_at
        +datetime password_changed_at
        +datetime created_at
        +datetime updated_at
    }

    class V2_Accountants {
        +bigint id
        +bigint school_id
        +varchar employee_code
        +varchar name
        +varchar login_id
        +varchar email
        +varchar password_hash
        +tinyint must_change_password
        +varchar phone
        +varchar designation
        +enum status
        +date joining_date
        +varchar photo_path
        +datetime last_login_at
        +datetime password_changed_at
        +datetime created_at
        +datetime updated_at
    }

    class V2_Staff {
        +bigint id
        +bigint school_id
        +varchar employee_code
        +enum staff_type
        +varchar name
        +varchar phone
        +varchar email
        +varchar designation
        +varchar department
        +varchar qualification
        +date joining_date
        +decimal salary_amount
        +enum status
        +varchar photo_path
        +datetime created_at
        +datetime updated_at
    }

    Legacy_Staff_Members --> V2_Managers : role = 'School_Manager'
    Legacy_Staff_Members --> V2_Principals : role = 'Principal'
    Legacy_Staff_Members --> V2_Teachers : role = 'Teacher'
    Legacy_Staff_Members --> V2_Accountants : role = 'Accountant'
    Legacy_Staff_Members --> V2_Staff : role IN ('Staff', 'Clerk')
```

---

## 2. Field-by-Field Column Transformation Rules

### 2.1 `staff_members` -> `managers` (School Managers)
| Old Field (`staff_members`) | Target Field (`managers`) | Transformation Logic / Default |
| :--- | :--- | :--- |
| `id` | `id` | Direct copy (`1`) |
| `school_id` | `school_id` | Direct copy (`7`) |
| `staff_code` | `employee_code` | Direct copy (`MGR-007`) |
| `name` | `name` | Direct copy (`Abhishek Chaudhary`) |
| `email` | `login_id` | Direct copy (`luckysingh955416@gmail.com`) |
| `email` | `email` | Direct copy (`luckysingh955416@gmail.com`) |
| `password_hash` | `password_hash` | Direct copy (Bcrypt hash preserved) |
| `must_change_password` | `must_change_password` | Direct copy (`0`) |
| `phone` | `phone` | Direct copy (`8917738295`) |
| `designation` | `designation` | Direct copy (`Institutional Principal & Manager`) |
| `status` | `status` | Uppercase: `'Active'` -> `'ACTIVE'` |
| `joining_date` | `joining_date` | Date conversion (or `NULL` if Nepali text) |
| `photo` | `photo_path` | Direct copy (Unsplash photo URL) |
| *New V2* | `last_login_at` | `NULL` |
| *New V2* | `password_changed_at` | `NULL` |
| `created_at` | `created_at` | Direct copy |
| *New V2* | `updated_at` | `NOW()` |

---

### 2.2 `staff_members` -> `teachers` (Teaching Faculty)
| Old Field (`staff_members`) | Target Field (`teachers`) | Transformation Logic |
| :--- | :--- | :--- |
| `staff_code` | `employee_code` | Direct copy |
| `email` | `login_id` & `email` | Direct copy |
| `qualification` | `qualification` | Direct copy |
| `department` | `department` | Direct copy |
| `experience` | `experience_years` | Numeric extraction (e.g. `'5 Years'` -> `5.0`) |
| `photo` | `photo_path` | Direct copy |
| `status` | `status` | Uppercase conversion (`'ACTIVE'`, `'INACTIVE'`, `'ON_LEAVE'`) |

---

### 2.3 `staff_members` -> `staff` (Non-Login Personnel)
| Old Field (`staff_members`) | Target Field (`staff`) | Transformation Logic |
| :--- | :--- | :--- |
| `role` | `staff_type` | If `role = 'Clerk'`, set `'CLERK'`; otherwise `'STAFF'`. |
| `salary` | `salary_amount` | Direct decimal copy |
| `password_hash` | *OMITTED* | **Strict Rule:** Staff and Clerk have NO login credentials. |
| `must_change_password` | *OMITTED* | Not applicable. |

---

### 2.4 `schools` Table Evolution
| Old Field | V2 Field | Transformation & Migration Action |
| :--- | :--- | :--- |
| `id` | `id` | Preserved (`7`). Type widened to `BIGINT UNSIGNED`. |
| `school_code` | `school_code` | Preserved (`NP-001`). Type set to `VARCHAR(40)`. |
| `name` | `name` | Preserved (`Bhartiya Institute of Technology`). |
| *New V2* | `country_code` | Added `CHAR(2) NOT NULL DEFAULT 'NP'`. Set `'NP'`. |
| *New V2* | `currency_code` | Added `CHAR(3) NOT NULL DEFAULT 'NPR'`. Set `'NPR'`. |
| *New V2* | `timezone` | Added `VARCHAR(64) NOT NULL DEFAULT 'Asia/Kathmandu'`. |
| *New V2* | `locale` | Added `VARCHAR(16) NOT NULL DEFAULT 'en'`. |
| *New V2* | `calendar_type` | Added `VARCHAR(24) NOT NULL DEFAULT 'BIKRAM_SAMBAT'`. |
| *New V2* | `education_board` | Added `VARCHAR(100) DEFAULT 'NEB'`. Set `'NEB'`. |
| `status` | `status` | Normalized to `'ACTIVE'`. |
| `province`, `city`, `address` | *PRESERVED* | Retained in table for operational UI continuity. |
| `contact_person`, `phone`, `email` | *PRESERVED* | Retained in table for administrative contact directory. |
| `plan_id`, `plan_tier`, `monthly_billing_npr` | *PRESERVED* | Retained in table for SaaS billing calculations. |

---

### 2.5 `admin` Table Evolution
| Old Field | V2 Field | Transformation & Migration Action |
| :--- | :--- | :--- |
| `id` | `id` | Preserved (`1`). |
| `name` | `name` | Preserved (`Abhishek Chaudhary`). |
| *New V2* | `login_id` | Added `VARCHAR(190) NOT NULL`. Populated from `email` (`admin@sanskaar.io`). |
| `email` | `email` | Preserved (`admin@sanskaar.io`). |
| `password_hash` | `password_hash` | Preserved (Bcrypt hash). |
| `must_change_password` | `must_change_password` | Preserved (`0`). |
| `status` | `status` | Normalized to `'ACTIVE'`. |
| `last_login_at` | `last_login_at` | Preserved (`2026-11-18 21:12:53`). |
| *New V2* | `password_changed_at` | Added `DATETIME DEFAULT NULL`. |
| *New V2* | `updated_at` | Added `DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`. |

---

### 2.6 `students` Table Evolution
| Old Field | V2 Field | Transformation & Migration Action |
| :--- | :--- | :--- |
| `student_code` | `student_code` | Preserved. Unique constraint added with `school_id`. |
| `admission_no` | `admission_no` | Preserved. Unique constraint added with `school_id`. |
| `dob_ad` | `date_of_birth` | Date conversion (`YYYY-MM-DD`). |
| `dob_bs` | `date_of_birth_local` | Stored as local Bikram Sambat date string. |
| `gender` | `gender` | Normalized to uppercase (`'MALE' / 'FEMALE' / 'OTHER'`). |
| *New V2* | `login_id` | Added `VARCHAR(190) DEFAULT NULL`. Populated with `student_code` or `email`. |
| `parent_phone` | `guardian_phone` / `father_phone` | Copied to parent phone columns. |
| `photo` | `photo_path` | Renamed / mapped. |
| `password_hash` | `password_hash` | Preserved. |

---

### 2.7 Composite Foreign Key Enhancements (Tenant Isolation)
In the V2 schema, academic base tables feature composite unique keys `(school_id, id)` allowing child tables to enforce strict tenant isolation at the foreign key constraint level:
- `classes`: `UNIQUE KEY uq_classes_school_id (school_id, id)`
- `sections`: `CONSTRAINT fk_sections_class FOREIGN KEY (school_id, class_id) REFERENCES classes(school_id, id)`
- `subjects`: `CONSTRAINT fk_subjects_class FOREIGN KEY (school_id, class_id) REFERENCES classes(school_id, id)`
- `students`: `CONSTRAINT fk_students_class FOREIGN KEY (school_id, class_id) REFERENCES classes(school_id, id)`
- `teacher_allocations`:
  - `FOREIGN KEY (school_id, teacher_id) REFERENCES teachers(school_id, id)`
  - `FOREIGN KEY (school_id, class_id) REFERENCES classes(school_id, id)`
  - `FOREIGN KEY (school_id, section_id) REFERENCES sections(school_id, id)`
  - `FOREIGN KEY (school_id, subject_id) REFERENCES subjects(school_id, id)`
