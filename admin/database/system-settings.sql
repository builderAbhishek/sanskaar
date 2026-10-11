-- SQL for system-settings.php
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    category VARCHAR(100),
    description VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO system_settings (setting_key, setting_value, category, description) VALUES 
('currency', 'Nepalese Rupee (रू / NPR)', 'Localization', 'Standard Currency'),
('timezone', 'Asia/Kathmandu', 'Localization', 'Timezone'),
('esewa_merchant_code', 'EPAYTEST_SANSKAAR_PROD_9921', 'Payments', 'eSewa Merchant Code'),
('khalti_secret_key', 'live_secret_key_99818819448194910481094', 'Payments', 'Khalti Secret Key'),
('sparrow_sms_key', 'sparrow_sms_token_np_992817410', 'SMS', 'Sparrow SMS API Key'),
('enforce_2fa', '1', 'Security', 'Enforce Two-Factor Auth for all Principals'),
('audit_log_fee_deletions', '1', 'Security', 'Mandatory Audit Log for Student Fee Deletions'),
('academic_calendar', 'bs_ad', 'Localization', 'Primary Academic Calendar'),
('ui_language', 'en_np', 'Localization', 'Default UI Language'),
('auto_daily_snapshot', '1', 'Security', 'Automatic daily snapshot at 02:00 AM NPT')
ON DUPLICATE KEY UPDATE setting_value=setting_value;
