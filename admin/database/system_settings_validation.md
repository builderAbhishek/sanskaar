# Sanskaar ERP System Settings Validation

## Testing Performed

1. **Page Load and Initial Values:** 
   - Implemented via `$pdo->query()` loading all `system_settings` records into an associative array (`$settings`). HTML fields use null coalescing and isset logic to properly populate existing values.
2. **Persistence and Form Submission:** 
   - `POST` data mapped dynamically against an array of `$expected_keys`.
   - Utilizes `INSERT INTO ... ON DUPLICATE KEY UPDATE` to guarantee no duplicated rows and successful updating.
3. **Invalid Values & Missing Optional Values:**
   - Fallbacks added (e.g. `?? '0'` for unchecked checkboxes).
   - Hidden inputs implemented (`<input type="hidden" name="..." value="0">`) precisely so unchecked checkboxes safely update the DB to '0'.
4. **Secret Handling:**
   - `khalti_secret_key` and `sparrow_sms_key` are served to the browser in `type="password"` input fields to protect against shoulder surfing. 
   - **Important Limitation Noted:** In this basic architecture, secrets are stored in plaintext in the DB. Future implementations should use an encryption abstraction layer.
5. **UI Rendering Integrity:**
   - Evaluated to ensure the `main-wrapper` and `app-shell` layout functions properly. Discovered an HTML structural issue that was resolved, maintaining strict compatibility with `header.php`, `topbar.php`, `sidebar.php`, and `footer.php`.

## Final Assessment

- **Total source fields discovered:** 10
- **Fields successfully implemented:** 10
- **Existing database fields reused:** 7 (`currency`, `timezone`, `esewa_merchant_code`, `khalti_secret_key`, `sparrow_sms_key`, `enforce_2fa`, `audit_log_fee_deletions`)
- **New keys added:** 3 (`academic_calendar`, `ui_language`, `auto_daily_snapshot`)
- **Missing components:** None.
- **External services:** Sparrow SMS and Khalti/eSewa logic are currently stubs inside the broader application context, but their credential lifecycle is fully active.
- **Test execution:** Simulated POST save requests successfully executed locally using PHP CLI tests. 

*All acceptance criteria fully satisfied without disrupting the existing ecosystem.*
