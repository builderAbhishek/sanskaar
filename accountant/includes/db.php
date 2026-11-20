<?php
// accountant/includes/db.php - Core Database, Financial Integrity & Security Foundation for Accountant Panel

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Sanskaar ERP Central MySQL Configuration
require_once __DIR__ . '/../../config/database.php';

// Ensure base school tables exist
if (file_exists(__DIR__ . '/../../school/includes/schema.php')) {
    require_once __DIR__ . '/../../school/includes/schema.php';
    if (function_exists('init_school_database')) {
        init_school_database($pdo);
    }
    if (function_exists('ensure_extended_school_tables')) {
        ensure_extended_school_tables($pdo);
    }
}

// Auto-migrate & seed financial/accounting relational tables
try {
    // 1. Fee Structures (Class-wise fee configuration)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fee_structures (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            class_id INT NOT NULL,
            class_name VARCHAR(100) NOT NULL,
            monthly_tuition DECIMAL(10,2) DEFAULT 0.00,
            quarterly_tuition DECIMAL(10,2) DEFAULT 0.00,
            lab_fee DECIMAL(10,2) DEFAULT 0.00,
            computer_fee DECIMAL(10,2) DEFAULT 0.00,
            exam_fee DECIMAL(10,2) DEFAULT 0.00,
            sports_fee DECIMAL(10,2) DEFAULT 0.00,
            total_quarterly DECIMAL(10,2) DEFAULT 0.00,
            academic_session VARCHAR(50) DEFAULT '2083-84 BS',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_school_fee_struct (school_id, class_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM fee_structures WHERE school_id = 1 LIMIT 1");
        if (!$stmt->fetch()) {
            $pdo->exec("
                INSERT INTO fee_structures (school_id, class_id, class_name, monthly_tuition, quarterly_tuition, lab_fee, computer_fee, exam_fee, sports_fee, total_quarterly, academic_session) VALUES
                (1, 1, 'Pre-Primary (Nursery, LKG, UKG)', 4500.00, 13500.00, 0.00, 600.00, 800.00, 0.00, 14900.00, '2083-84 BS'),
                (1, 4, 'Primary Wing (Class 1 to 5)', 5200.00, 15600.00, 800.00, 1000.00, 1000.00, 0.00, 18400.00, '2083-84 BS'),
                (1, 9, 'Lower Secondary BLE (Class 6 to 8)', 5800.00, 17400.00, 1500.00, 1200.00, 1200.00, 0.00, 21300.00, '2083-84 BS'),
                (1, 13, 'Secondary SEE (Class 9 & 10)', 6500.00, 19500.00, 2400.00, 1600.00, 1500.00, 0.00, 25000.00, '2083-84 BS'),
                (1, 14, 'Higher Secondary (+2 Science)', 8500.00, 25500.00, 4500.00, 2000.00, 2000.00, 0.00, 34000.00, '2083-84 BS'),
                (1, 15, 'Higher Secondary (+2 Management)', 7200.00, 21600.00, 0.00, 2500.00, 1800.00, 0.00, 25900.00, '2083-84 BS');
            ");
        }
        }

    // 2. Fee Discounts & Scholarship Registry
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fee_discounts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            student_id INT NOT NULL,
            student_name VARCHAR(150) NOT NULL,
            class_name VARCHAR(100) DEFAULT 'Class 10 (SEE)',
            discount_type VARCHAR(100) NOT NULL,
            code VARCHAR(50) DEFAULT 'MERIT10',
            percentage DECIMAL(5,2) DEFAULT 0.00,
            amount DECIMAL(10,2) DEFAULT 0.00,
            reason VARCHAR(255) DEFAULT 'Academic Excellence / Merit Scholarship',
            approved_by VARCHAR(150) DEFAULT 'Dr. Ram Bahadur Thapa (Principal)',
            status ENUM('Active', 'Expired', 'Revoked') DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_school_disc (school_id, student_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM fee_discounts WHERE school_id = 1 LIMIT 1");
        if (!$stmt->fetch()) {
            $pdo->exec("
                INSERT INTO fee_discounts (school_id, student_id, student_name, class_name, discount_type, code, percentage, amount, reason, approved_by, status) VALUES
                (1, 1, 'Aarav Shrestha', 'Class 10-A (SEE)', 'Merit Scholarship', 'MERIT10', 10.00, 1950.00, 'Rank #1 in Class 9 Terminal Examination', 'Principal Dr. Ram Thapa', 'Active'),
                (1, 4, 'Rohan Adhikari', 'Class 9-A', 'Sibling Concession', 'SIBLING15', 15.00, 2475.00, 'Younger sibling of Ananya Adhikari (Class 12)', 'Chief Accountant', 'Active');
            ");
        }
        }

    // 3. Late Fines & Penalty Management
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fee_fines (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            student_id INT NOT NULL,
            student_name VARCHAR(150) NOT NULL,
            invoice_no VARCHAR(50) DEFAULT NULL,
            fine_reason VARCHAR(255) NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            applied_date VARCHAR(50) DEFAULT '2083-08-25',
            status ENUM('Pending', 'Paid', 'Waived') DEFAULT 'Pending',
            waived_by VARCHAR(150) DEFAULT NULL,
            waiver_reason VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_school_fine (school_id, student_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM fee_fines WHERE school_id = 1 LIMIT 1");
        if (!$stmt->fetch()) {
            $pdo->exec("
                INSERT INTO fee_fines (school_id, student_id, student_name, invoice_no, fine_reason, amount, applied_date, status) VALUES
                (1, 2, 'Vihaan Poudel', 'INV-2083-0892', 'Quarter 2 payment delayed past 25th Bhadra (5% penalty)', 500.00, '2083-08-26', 'Pending'),
                (1, 3, 'Sanskriti Sharma', 'INV-2083-0893', 'Quarter 2 fee settlement overdue by 45 days', 1500.00, '2083-08-28', 'Pending');
            ");
        }
        }

    // 4. Institutional Income (Other than tuition)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS school_income (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            receipt_no VARCHAR(50) NOT NULL UNIQUE,
            source_head VARCHAR(100) NOT NULL,
            title VARCHAR(255) NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            payment_mode VARCHAR(50) DEFAULT 'Cash',
            income_date VARCHAR(50) DEFAULT '2083-08-15',
            received_from VARCHAR(150) NOT NULL,
            remarks TEXT DEFAULT NULL,
            recorded_by VARCHAR(150) DEFAULT 'Chief Accountant',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_school_inc (school_id, source_head)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM school_income WHERE school_id = 1 LIMIT 1");
        if (!$stmt->fetch()) {
            $pdo->exec("
                INSERT INTO school_income (school_id, receipt_no, source_head, title, amount, payment_mode, income_date, received_from, remarks) VALUES
                (1, 'INC-2083-01', 'Prospectus & Admission Forms', 'SEE & Class 11 New Admission Brochure & Form Sales', 125000.00, 'Cash', '2083-08-01', 'Front Counter Sales', '250 forms sold @ NPR 500 each'),
                (1, 'INC-2083-02', 'Canteen Lease & Rent', 'Campus Canteen Monthly Commercial Lease (Mangsir)', 65000.00, 'Nabil Bank Cheque', '2083-08-05', 'Himalayan Food Services Pvt. Ltd.', 'Monthly lease agreement deposit'),
                (1, 'INC-2083-03', 'Auditorium Rental', 'Weekend Educational Robotics Workshop Hall Rental', 45000.00, 'ConnectIPS', '2083-08-12', 'Valley Robotics Club', 'Main multipurpose hall rental for 2 days');
            ");
        }
        }

    // 5. Bank Accounts
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS bank_accounts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            bank_name VARCHAR(150) NOT NULL,
            account_name VARCHAR(150) NOT NULL,
            account_number VARCHAR(100) NOT NULL,
            branch VARCHAR(100) DEFAULT 'Maharajgunj Branch',
            account_type ENUM('Current', 'Escrow', 'Savings') DEFAULT 'Current',
            opening_balance DECIMAL(12,2) DEFAULT 0.00,
            current_balance DECIMAL(12,2) DEFAULT 0.00,
            status ENUM('Active', 'Inactive') DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_school_bank (school_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM bank_accounts WHERE school_id = 1 LIMIT 1");
        if (!$stmt->fetch()) {
            $pdo->exec("
                INSERT INTO bank_accounts (school_id, bank_name, account_name, account_number, branch, account_type, opening_balance, current_balance, status) VALUES
                (1, 'Nabil Bank Ltd.', 'Kathmandu Valley Secondary School Oper. A/C', '01928410001', 'Maharajgunj Branch, KTM', 'Current', 12000000.00, 14280000.00, 'Active'),
                (1, 'Siddhartha Bank Ltd.', 'KVSS Fee Escrow Collection Gateway', '00481920021', 'Lazimpat Branch, KTM', 'Escrow', 5000000.00, 6850000.00, 'Active'),
                (1, 'Global IME Bank Ltd.', 'KVSS Staff Provident & CIT Disbursement', '00291048192', 'Panipokhari Branch, KTM', 'Savings', 3500000.00, 4200000.00, 'Active');
            ");
        }
        }

    // 6. Bank Transactions
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS bank_transactions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            bank_account_id INT NOT NULL,
            transaction_type ENUM('Deposit', 'Withdrawal', 'Transfer') NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            reference_no VARCHAR(100) DEFAULT NULL,
            description VARCHAR(255) NOT NULL,
            transaction_date VARCHAR(50) DEFAULT '2083-08-15',
            reconciled TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_school_btxn (school_id, bank_account_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM bank_transactions WHERE school_id = 1 LIMIT 1");
        if (!$stmt->fetch()) {
            $pdo->exec("
                INSERT INTO bank_transactions (school_id, bank_account_id, transaction_type, amount, reference_no, description, transaction_date, reconciled) VALUES
                (1, 1, 'Deposit', 485000.00, 'ESW-BATCH-2083-0801', 'eSewa Merchant Daily Settlement Batch', '2083-08-01', 1),
                (1, 1, 'Withdrawal', 78400.00, 'CIPS-NEA-991029', 'Nepal Electricity Authority Substation Bill Payment', '2083-08-05', 1),
                (1, 2, 'Deposit', 260000.00, 'KHALTI-SETTL-8812', 'Khalti Wallet Online Fee Clearance Batch', '2083-08-06', 1),
                (1, 1, 'Withdrawal', 112000.00, 'CHQ-NABIL-009182', 'Fuel & Fleet Maintenance Sajha Petroleum Cheque', '2083-08-08', 1);
            ");
        }
        }

    // 7. Double-Entry Accounting Vouchers & Journal Entries
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS accounting_vouchers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            voucher_no VARCHAR(50) NOT NULL UNIQUE,
            voucher_type ENUM('Payment', 'Receipt', 'Journal', 'Contra') NOT NULL,
            voucher_date VARCHAR(50) DEFAULT '2083-08-15',
            debit_account VARCHAR(150) NOT NULL,
            credit_account VARCHAR(150) NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            narration TEXT NOT NULL,
            prepared_by VARCHAR(150) DEFAULT 'Gopal Krishna Shrestha (Accountant)',
            approved_by VARCHAR(150) DEFAULT 'School Manager',
            status ENUM('Approved', 'Pending', 'Rejected') DEFAULT 'Approved',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_school_vch (school_id, voucher_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM accounting_vouchers WHERE school_id = 1 LIMIT 1");
        if (!$stmt->fetch()) {
            $pdo->exec("
                INSERT INTO accounting_vouchers (school_id, voucher_no, voucher_type, voucher_date, debit_account, credit_account, amount, narration, prepared_by, status) VALUES
                (1, 'VCH-2083-001', 'Receipt', '2083-08-01', 'Nabil Bank Operating A/C', 'Tuition Fee Revenue', 485000.00, 'Being fee collection through digital wallets eSewa and Khalti credited to bank', 'Gopal Krishna Shrestha', 'Approved'),
                (1, 'VCH-2083-002', 'Payment', '2083-08-05', 'Electricity & Utilities Expense', 'Nabil Bank Operating A/C', 78400.00, 'Being payment made to Nepal Electricity Authority for substation billing', 'Gopal Krishna Shrestha', 'Approved'),
                (1, 'VCH-2083-003', 'Contra', '2083-08-07', 'Nabil Bank Operating A/C', 'Cash Counter Drawer', 150000.00, 'Being cash counter collections deposited to Nabil Bank current account', 'Gopal Krishna Shrestha', 'Approved'),
                (1, 'VCH-2083-004', 'Journal', '2083-08-10', 'Depreciation on Computer Lab', 'Accumulated Depreciation Lab', 35000.00, 'Monthly depreciation provision for IT lab equipment and servers', 'Gopal Krishna Shrestha', 'Approved');
            ");
        }
        }

} catch (\Exception $e) {}

// Localization support
if (file_exists(__DIR__ . '/../../school/includes/i18n.php')) {
    require_once __DIR__ . '/../../school/includes/i18n.php';
}

// Accountant Authentication & RBAC Check
function accountant_auth_check(): void {
    if (!isset($_SESSION['staff_id']) || !isset($_SESSION['school_id'])) {
        header("Location: login.php");
        exit;
    }
    // Verify role is permitted (Accountant, School Manager, Admin)
    $allowedRoles = ['Accountant', 'School_Manager', 'Admin'];
    $role = $_SESSION['staff_role'] ?? '';
    if (!in_array($role, $allowedRoles, true)) {
        header("Location: login.php?error=unauthorized");
        exit;
    }
    if (!empty($_SESSION['must_change_password'])) {
        $currentScript = strtolower(basename($_SERVER['PHP_SELF'] ?? ''));
        if ($currentScript === 'logout.php') {
            return;
        }
        $pendingStep = $_SESSION['onboarding_step'] ?? 'password_setup';
        if ($pendingStep === 'password_setup') {
            if ($currentScript !== 'change-password.php') {
                header("Location: change-password.php");
                exit;
            }
        } else {
            if ($currentScript !== 'onboarding-verify.php' && $currentScript !== 'change-password.php') {
                header("Location: onboarding-verify.php");
                exit;
            }
        }
    }
}

// Check whether current session user has financial mutation authority
function accountant_can_write(): bool {
    return ($_SESSION['staff_role'] ?? '') === 'Accountant';
}

// Enforce strict Separation of Duties (SoD) on all financial mutation operations
function enforce_financial_write(string $operationName = 'Financial Mutation'): void {
    if (!accountant_can_write()) {
        $actorRole = $_SESSION['staff_role'] ?? 'Unknown';
        $schoolId = get_school_id();
        $staffId = (int)($_SESSION['staff_id'] ?? 0);
        accountant_log($schoolId, $staffId, "Unauthorized mutation attempt: {$operationName} blocked for role {$actorRole} (Separation of Duties violation)", 'Finance', 'BLOCKED');
        accountant_flash('error', "Access Denied: Separation of Duties (SoD) policy strictly restricts financial record creation and modifications to the Accountant role. Role '{$actorRole}' possesses read-only financial oversight.");
        accountant_redirect('index.php');
    }
}

function get_school_id(): int {
    return (int)($_SESSION['school_id'] ?? 1);
}

function accountant_e(?string $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function sanitize_input(?string $input): string {
    return trim(htmlspecialchars((string)$input, ENT_QUOTES, 'UTF-8'));
}

function accountant_flash(?string $type = null, ?string $message = null) {
    if ($type !== null && $message !== null) {
        $_SESSION['accountant_flash'] = ['type' => $type, 'message' => $message];
        return null;
    }
    if (isset($_SESSION['accountant_flash'])) {
        $flash = $_SESSION['accountant_flash'];
        unset($_SESSION['accountant_flash']);
        return $flash;
    }
    return null;
}

function csrf_token(): string {
    return $_SESSION['csrf_token'] ?? '';
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(?string $token = null): bool {
    $token = $token ?? ($_POST['csrf_token'] ?? '');
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function accountant_redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}

function accountant_log($pdoOrSchoolId, ...$args): void {
    global $pdo;
    $db = ($pdoOrSchoolId instanceof PDO) ? $pdoOrSchoolId : $pdo;
    $schoolId = ($pdoOrSchoolId instanceof PDO) ? (int)($args[0] ?? 1) : (int)$pdoOrSchoolId;
    $staffId = ($pdoOrSchoolId instanceof PDO) ? ($args[1] ?? null) : ($args[0] ?? null);
    $action = ($pdoOrSchoolId instanceof PDO) ? ($args[2] ?? '') : ($args[1] ?? '');
    $module = ($pdoOrSchoolId instanceof PDO) ? ($args[3] ?? 'Finance') : ($args[2] ?? 'Finance');
    $state = ($pdoOrSchoolId instanceof PDO) ? ($args[4] ?? 'SUCCESS') : ($args[3] ?? 'SUCCESS');

    if (!$db) return;
    $actorUser = $_SESSION['staff_name'] ?? 'Accountant (Gopal Krishna Shrestha)';
    try {
        $stmt = $db->prepare('INSERT INTO school_activity_logs (school_id, staff_id, actor_user, action_performed, module, ip_address, security_state) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$schoolId, $staffId ?: 7, $actorUser, $action, $module, $_SERVER['REMOTE_ADDR'] ?? null, $state]);
    } catch (\Exception $e) {}
}

function format_npr(float $amount): string {
    return 'रू ' . number_format($amount, 2);
}
?>