-- SQL for logout.php
-- Logout process only requires the admin table for session details
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'Platform_Admin',
    status VARCHAR(50) DEFAULT 'Active',
    
    last_login_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO admin (name, email, password_hash, role) VALUES 
('Super Admin', 'admin@sanskaar.io', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Platform_Admin')
ON DUPLICATE KEY UPDATE name=name;
