# School Details Field Mapping

This document maps the UI fields on the School Details and All Schools (Create) screens to the `schools` database table.

## Original Schema Fields Used
| UI Field | Database Column | Notes |
|---|---|---|
| Institution Name | `name` | Used in Create & Edit forms. |
| School Code (NEB/EMIS) | `school_code` | Used in Create & Edit forms. Unique identifier. |
| Province | `province` | Standard dropdown. |
| Principal Name | `contact_person` | Serves as the primary contact head of the institution. |
| Principal Phone | `phone` | Phone for the principal contact. |
| Status | `status` | Active or Inactive (deactivated). |
| Total Students | `student_count` | Included during school creation. |
| Subscription Plan | `plan_id` | Chosen during school creation. Links to `subscription_plans`. |

## Newly Added Schema Fields (Migration: 01_add_school_details_columns.sql)
The following fields were added to support missing key contact roles and granular address information natively displayed in the UI:

| UI Field | Database Column | Notes |
|---|---|---|
| City / District | `city` | Originally in UI layout but missing from create. Added to create modal. |
| Address | `address` | Full address context. |
| School/Principal Email | `email` | Primary institutional email. |
| Finance Admin Name | `finance_contact` | Key contact for billing. |
| Finance Admin Phone | `finance_phone` | - |
| Finance Admin Email | `finance_email` | - |
| IT Admin Name | `it_contact` | Key contact for system administration. |
| IT Admin Phone | `it_phone` | - |
| IT Admin Email | `it_email` | - |

## Architectural Decisions
* We preserved the original table structure and gracefully extended it via a migration file `01_add_school_details_columns.sql`.
* "Feature Entitlements" cards in the UI remain UI constructs, driven by the `plan_id`, rather than discrete columns in the `schools` table.
