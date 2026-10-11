-- SQL for plans.php
CREATE TABLE IF NOT EXISTS subscription_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price_npr DECIMAL(10,2) NOT NULL,
    max_students INT,
    features TEXT,
    status VARCHAR(50) DEFAULT 'Active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO subscription_plans (id, name, price_npr, max_students, status) VALUES 
(1, 'Basic', 15000.00, 400, 'Active'),
(2, 'Professional', 35000.00, 1200, 'Active'),
(3, 'Enterprise', 65000.00, NULL, 'Active')
ON DUPLICATE KEY UPDATE name=name;
