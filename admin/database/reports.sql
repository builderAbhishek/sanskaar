-- SQL for reports.php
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
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO schools (school_code, name, city, province, plan_tier, monthly_billing, student_count, status) VALUES 
('KVSS-27014', 'Kathmandu Valley Sec. School', 'Kathmandu', 'Bagmati', 'Enterprise', 65000.00, 1482, 'Active'),
('PMA-31002', 'Pokhara Modern Academy', 'Pokhara', 'Gandaki', 'Professional', 35000.00, 850, 'Active')
ON DUPLICATE KEY UPDATE name=name;
