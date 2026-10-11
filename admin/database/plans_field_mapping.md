# Subscription Plans Field Mapping

This document maps the UI fields on the Plans page (`admin/plans.php`) and its Create/Edit modal to the underlying `subscription_plans` database table.

## Schema Fields & UI Mapping
| UI Field | Database Column | Notes |
|---|---|---|
| Plan Name | `name` | E.g. Basic, Professional, Enterprise |
| Price (NPR / Month) | `price_npr` | DECIMAL(10,2) used for billing display. |
| Max Students | `max_students` | Displays "Unlimited" in UI if null or 0. |
| Description | `description` | Added via migration to support the short subtitle description under the pricing info in the card UI. |
| Features | `features` | TEXT column containing newline-separated features (e.g. `Everything in Basic Plan\neSewa & Khalti...`). Mapped in UI to individual `<li>`/`<div class="flex items-center">` checkmarks. |
| Status | `status` | Active or Inactive. Determines availability and is updated during Deactivate action. |

## Architectural Constraints
- We preserved the native schema as much as possible rather than over-engineering `plan_features` into a complex normalized table, as `features` as a TEXT blob was already defined in the existing SQL dump and is adequate for rendering frontend bullets.
- Added `description` since the HTML heavily relied on it and it wasn't in the DB.
