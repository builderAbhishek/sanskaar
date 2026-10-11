# Sanskaar ERP System Settings Mapping

This document details the mapping between the HTML fields found in `admin/html/system-settings.html` and the `system_settings` database table.

## Fields Inventory & Mapping

| UI Field Name | Input Type | DB Table | DB Key / Column | Notes |
|---|---|---|---|---|
| Standard Currency | Text (`currency`) | `system_settings` | `setting_key` = 'currency' | Stored as text. Value e.g., 'Nepalese Rupee (रू / NPR)' |
| Timezone | Text (`timezone`) | `system_settings` | `setting_key` = 'timezone' | Stored as text. Default 'Asia/Kathmandu' |
| Primary Academic Calendar | Select (`academic_calendar`) | `system_settings` | `setting_key` = 'academic_calendar' | Options: `bs_ad` (default), `ad_only` |
| Default UI Language | Select (`ui_language`) | `system_settings` | `setting_key` = 'ui_language' | Options: `en_np` (default), `np_en` |
| eSewa Merchant Code (SC_CODE) | Text (`esewa_merchant_code`) | `system_settings` | `setting_key` = 'esewa_merchant_code' | Contains merchant code string. Live Prod config. |
| Khalti Secret Key (Live) | Password (`khalti_secret_key`) | `system_settings` | `setting_key` = 'khalti_secret_key' | Sensitive setting. Kept masked in UI (type=password). |
| Sparrow SMS Nepal API Key | Password (`sparrow_sms_key`) | `system_settings` | `setting_key` = 'sparrow_sms_key' | Sensitive API Key. Masked in UI. |
| Enforce Two-Factor Auth | Checkbox (`enforce_2fa`) | `system_settings` | `setting_key` = 'enforce_2fa' | Boolean '1' or '0'. |
| Mandatory Audit Log | Checkbox (`audit_log_fee_deletions`) | `system_settings` | `setting_key` = 'audit_log_fee_deletions' | Boolean '1' or '0'. |
| Automatic daily snapshot | Checkbox (`auto_daily_snapshot`) | `system_settings` | `setting_key` = 'auto_daily_snapshot' | Boolean '1' or '0'. |

## Zero-Omission Guarantee
Every input field, checkbox, and select dropdown from the original `admin/html/system-settings.html` has been successfully accounted for and mapped directly to the `system_settings` table using the Key-Value (EAV-lite) pattern suitable for platform configurations.

## Architecture
- **Helper Scripts:** The save logic relies on PDO prepared statements using `INSERT ... ON DUPLICATE KEY UPDATE` to avoid throwing errors if a setting doesn't exist yet while handling existing updates efficiently.
- **Security Check:** `system-settings.php` verifies the session variables to ensure only authenticated users can save configurations.
- **Database Scope:** These settings are Platform-wide configurations and are stored under the general `system_settings` table.
