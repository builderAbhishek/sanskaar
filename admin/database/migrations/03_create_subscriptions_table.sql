-- Migration 03: Create subscriptions table and backfill existing school subscriptions
CREATE TABLE IF NOT EXISTS subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT NOT NULL,
    plan_id INT NOT NULL,
    billing_cycle ENUM('Monthly', 'Quarterly', 'Yearly') DEFAULT 'Monthly',
    billing_mode VARCHAR(100) DEFAULT 'Monthly Advance',
    price_npr DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    start_date DATE NOT NULL,
    current_period_start DATE NOT NULL,
    current_period_end DATE NOT NULL,
    renewal_date DATE NOT NULL,
    expiry_date DATE DEFAULT NULL,
    trial_ends_at DATE DEFAULT NULL,
    status ENUM('Active', 'Trial', 'Suspended', 'Cancelled', 'Expired') DEFAULT 'Active',
    payment_status ENUM('Paid', 'Pending', 'Overdue', 'Waived') DEFAULT 'Paid',
    payment_reference VARCHAR(100) DEFAULT NULL,
    auto_debit TINYINT(1) DEFAULT 1,
    notes TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_subscriptions_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    CONSTRAINT fk_subscriptions_plan FOREIGN KEY (plan_id) REFERENCES subscription_plans(id) ON DELETE RESTRICT,
    INDEX idx_subscriptions_school (school_id),
    INDEX idx_subscriptions_status (status),
    INDEX idx_subscriptions_renewal (renewal_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ensure existing schools have consistent plan_id
UPDATE schools SET plan_id = 3, monthly_billing_npr = 65000.00, monthly_billing = 65000.00 WHERE id = 1 AND (plan_id IS NULL OR plan_id = 0);
UPDATE schools SET plan_id = 2, monthly_billing_npr = 35000.00, monthly_billing = 35000.00 WHERE id = 2 AND (plan_id IS NULL OR plan_id = 0);

-- Backfill initial subscription records for all existing schools
INSERT INTO subscriptions (school_id, plan_id, billing_cycle, billing_mode, price_npr, start_date, current_period_start, current_period_end, renewal_date, status, payment_status, payment_reference, auto_debit)
SELECT 
    s.id AS school_id,
    COALESCE(s.plan_id, 1) AS plan_id,
    'Monthly' AS billing_cycle,
    'Monthly Advance' AS billing_mode,
    COALESCE(NULLIF(s.monthly_billing_npr, 0), NULLIF(s.monthly_billing, 0), p.price_npr, 15000.00) AS price_npr,
    COALESCE(s.joined_date, CURDATE()) AS start_date,
    COALESCE(s.joined_date, CURDATE()) AS current_period_start,
    COALESCE(s.renewal_date, DATE_ADD(COALESCE(s.joined_date, CURDATE()), INTERVAL 1 MONTH)) AS current_period_end,
    COALESCE(s.renewal_date, DATE_ADD(COALESCE(s.joined_date, CURDATE()), INTERVAL 1 MONTH)) AS renewal_date,
    COALESCE(s.status, 'Active') AS status,
    'Paid' AS payment_status,
    'TXN-INIT-SETTLED' AS payment_reference,
    1 AS auto_debit
FROM schools s
LEFT JOIN subscription_plans p ON p.id = COALESCE(s.plan_id, 1)
WHERE s.id NOT IN (SELECT school_id FROM subscriptions);
