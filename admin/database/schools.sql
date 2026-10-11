-- SQL for schools.php
CREATE TABLE IF NOT EXISTS subscription_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price_npr DECIMAL(10,2) NOT NULL,
    max_students INT,
    features TEXT,
    status VARCHAR(50) DEFAULT 'Active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS schools (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_code VARCHAR(100) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    province VARCHAR(100),
    city VARCHAR(100),
    contact_person VARCHAR(255),
    phone VARCHAR(50),
    student_count INT DEFAULT 0,
    teacher_count INT DEFAULT 0,
    plan_id INT,
    plan_tier VARCHAR(100),
    monthly_billing_npr DECIMAL(10,2) DEFAULT 0.00,
    monthly_billing DECIMAL(10,2) DEFAULT 0.00,
    joined_date DATE,
    renewal_date DATE,
    status VARCHAR(50) DEFAULT 'Active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (plan_id) REFERENCES subscription_plans(id) ON DELETE SET NULL
);

INSERT INTO subscription_plans (id, name, price_npr, max_students, status) VALUES 
(1, 'Basic', 15000.00, 400, 'Active'),
(2, 'Professional', 35000.00, 1200, 'Active'),
(3, 'Enterprise', 65000.00, NULL, 'Active')
ON DUPLICATE KEY UPDATE name=name;

INSERT INTO schools (school_code, name, city, province, contact_person, phone, plan_id, plan_tier, monthly_billing_npr, monthly_billing, student_count, status) VALUES 
('KVSS-27014', 'Kathmandu Valley Sec. School', 'Kathmandu', 'Bagmati', 'Dr. Ram Bahadur Thapa', '+977 1 4720911', 3, 'Enterprise', 65000.00, 65000.00, 1482, 'Active'),
('PMA-31002', 'Pokhara Modern Academy', 'Pokhara', 'Gandaki', 'Mrs. Meena Gurung', '+977 61 520441', 2, 'Professional', 35000.00, 35000.00, 850, 'Active')
ON DUPLICATE KEY UPDATE name=name;
