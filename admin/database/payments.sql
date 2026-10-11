-- SQL for payments.php
CREATE TABLE IF NOT EXISTS schools (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    school_code VARCHAR(100) UNIQUE,
    city VARCHAR(100)
);

CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT NOT NULL,
    reference_no VARCHAR(100) UNIQUE,
    amount DECIMAL(10,2) NOT NULL,
    gateway VARCHAR(100),
    payment_date DATETIME,
    status VARCHAR(50) DEFAULT 'Settled',
    invoice_url VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
);

INSERT INTO schools (id, name, school_code, city) VALUES 
(1, 'Kathmandu Valley Sec. School', 'KVSS-27014', 'Kathmandu'),
(2, 'Pokhara Modern Academy', 'PMA-31002', 'Pokhara')
ON DUPLICATE KEY UPDATE name=name;

INSERT INTO payments (school_id, reference_no, amount, gateway, payment_date, status) VALUES 
(1, 'TXN-0001', 65000.00, 'ConnectIPS', '2083-08-01 10:14:00', 'Settled'),
(2, 'TXN-0002', 35000.00, 'eSewa', '2083-08-02 11:20:00', 'Settled')
ON DUPLICATE KEY UPDATE amount=amount;
