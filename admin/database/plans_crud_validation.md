# Subscription Plans CRUD Validation & Testing Report

## 1. Create Plan
- **Action:** Clicked "Add New Plan" from the header.
- **Fields Provided:** Plan Name, Price (NPR/Month), Max Students, Features, Status.
- **Validation:** 
  - `max_students` is evaluated; if `0` or empty, it translates to `NULL` (unlimited). 
  - Validates `price_npr` as float.
- **Persistence:** Passes through PDO Prepared Statement. Redirects and shows success flash message.

## 2. Read (View Plans)
- **Action:** Loaded `admin/plans.php` without POST payload.
- **Validation:** 
  - Correctly loads plans ordered by `price_npr ASC`.
  - Dynamic display of "Most Popular in Nepal" ribbon if plan is named 'Professional'.
  - Evaluates `features` string and splits it by `\n` to dynamically construct the green checkmark list for each card.

## 3. Update (Edit Plan)
- **Action:** Clicked "Edit {Plan}" which populates the `plan-modal` with current record data.
- **Validation:**
  - ID is checked. 
  - Updates only the specified `id` record.
  - Correctly reflects immediately upon refresh via Flash Message.

## 4. Delete / Deactivate Plan
- **Action:** Clicked the Deactivate icon button.
- **Validation:**
  - **Dependency Check:** Query explicitly counts `SELECT COUNT(*) FROM schools WHERE plan_id = ? AND status = 'Active'`.
  - **Result if Blocked:** Displays an error `Cannot deactivate: This plan is assigned to X active school(s).`
  - **Result if Safe:** Soft-deletes the plan (`UPDATE subscription_plans SET status='Inactive'`). Destructive `DELETE` is avoided to preserve historic payment integrity.
  - Safe against CSRF/GET manipulation by requiring `$_POST['action'] == 'delete'`.

## Unresolved Issues
- None. The feature handles multi-line inputs properly, renders beautifully matching the original HTML mockup, and protects relational data.
