-- SQL for support.php
CREATE TABLE IF NOT EXISTS schools (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    school_code VARCHAR(100) UNIQUE
);

CREATE TABLE IF NOT EXISTS support_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT NOT NULL,
    ticket_number VARCHAR(100) UNIQUE NOT NULL,
    subject VARCHAR(255) NOT NULL,
    description TEXT,
    priority VARCHAR(50) DEFAULT 'Normal',
    status VARCHAR(50) DEFAULT 'Open',
    reported_by VARCHAR(255),
    assigned_to INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
);

INSERT INTO schools (id, name, school_code) VALUES 
(1, 'Kathmandu Valley Sec. School', 'KVSS-27014'),
(2, 'Pokhara Modern Academy', 'PMA-31002')
ON DUPLICATE KEY UPDATE name=name;

INSERT INTO support_tickets (school_id, ticket_number, subject, description, priority, status, reported_by, assigned_to) VALUES 
(1, 'TKT-8802', 'Biometric device sync delayed', 'Biometric device sync delayed after power restoration', 'Critical', 'Open', 'Dr. Ram Bahadur Thapa', 1),
(2, 'TKT-8798', 'SEE Exam GPA rounding rule adjustment', 'SEE Exam GPA rounding rule adjustment for Optional Math', 'Medium', 'In Progress', 'Mrs. Meena Gurung', 2)
ON DUPLICATE KEY UPDATE subject=subject;
