-- SQL for activity-logs.php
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

CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    target_tenant VARCHAR(255) NULL,
    action_performed VARCHAR(255) NOT NULL,
    actor_user VARCHAR(255) NOT NULL,
    module VARCHAR(100) NULL,
    ip_address VARCHAR(50),
    security_state VARCHAR(50),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO admin (name, email, password_hash, role) VALUES ('Super Admin', 'admin@sanskaar.io', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Platform_Admin') ON DUPLICATE KEY UPDATE name=name;

INSERT INTO activity_logs (admin_id, target_tenant, action_performed, actor_user, module, ip_address, security_state, created_at) VALUES 
(1, 'Kathmandu Valley Sec. School', 'Settled monthly SaaS fee रू 65,000', 'ConnectIPS Gateway', 'Payments', '103.94.188.12', 'SUCCESS', '2083-08-01 10:14:22'),
(1, 'Platform Global Config', 'Updated Sparrow SMS API Key credentials', 'Pooja Sharma', 'Settings', '103.111.45.2', 'ADMIN OPS', '2083-08-01 08:30:19');
