<?php
// teacher/includes/db.php - Core Database, Academic Permissions & Security Foundation for Teacher Portal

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

// Centralized localization engine
if (file_exists(__DIR__ . '/../../admin/includes/i18n.php')) {
    require_once __DIR__ . '/../../admin/includes/i18n.php';
}

// Auto-migrate & seed teacher-specific relational tables & assignments
try {
    // 1. Teacher Class & Subject Allocation Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS teacher_allocations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            teacher_id INT NOT NULL,
            class_id INT NOT NULL,
            section_id INT DEFAULT NULL,
            subject_id INT DEFAULT NULL,
            subject_name VARCHAR(150) NOT NULL,
            is_class_teacher TINYINT(1) DEFAULT 0,
            academic_year VARCHAR(50) DEFAULT '2083-84 BS',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_tch_alloc (school_id, teacher_id, class_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // Seed allocations for default teachers if empty
    if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM teacher_allocations WHERE school_id = 1 LIMIT 1");
        if (!$stmt->fetch()) {
            $pdo->exec("
                INSERT INTO teacher_allocations (school_id, teacher_id, class_id, section_id, subject_id, subject_name, is_class_teacher) VALUES
                (1, 3, 13, 1, 3, 'Compulsory Mathematics', 1),
                (1, 3, 13, 2, 3, 'Compulsory Mathematics', 0),
                (1, 3, 13, 1, 6, 'Optional I: Additional Mathematics', 0),
                (1, 3, 12, 1, 3, 'Compulsory Mathematics', 0),
                (1, 4, 13, 1, 4, 'Science and Technology', 0),
                (1, 4, 13, 2, 4, 'Science and Technology', 1),
                (1, 5, 13, 1, 2, 'Compulsory English', 0),
                (1, 6, 13, 1, 7, 'Optional II: Computer Science & AI', 0),
                (1, 7, 13, 1, 1, 'Compulsory Nepali', 0);
            ");
        }
        }

    // 2. Staff Leave Applications Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS staff_leave_applications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            staff_id INT NOT NULL,
            leave_type ENUM('Casual Leave', 'Sick Leave', 'Festival Leave', 'Maternity/Paternity', 'Duty Leave') DEFAULT 'Casual Leave',
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            days_count INT DEFAULT 1,
            reason TEXT NOT NULL,
            substitute_teacher_id INT DEFAULT NULL,
            substitute_notes VARCHAR(255) DEFAULT NULL,
            status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
            approved_by VARCHAR(150) DEFAULT NULL,
            applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_leave_staff (school_id, staff_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM staff_leave_applications WHERE school_id = 1 LIMIT 1");
        if (!$stmt->fetch()) {
            $pdo->exec("
                INSERT INTO staff_leave_applications (school_id, staff_id, leave_type, start_date, end_date, days_count, reason, status, approved_by) VALUES
                (1, 3, 'Casual Leave', '2083-08-20', '2083-08-21', 2, 'Attending NEB Mathematics Curriculum Orientation Workshop at Sanothimi', 'Approved', 'Principal Dr. Ram Bahadur Thapa'),
                (1, 4, 'Sick Leave', '2083-08-10', '2083-08-11', 1, 'Seasonal Flu & Medical Recovery', 'Approved', 'Principal Dr. Ram Bahadur Thapa');
            ");
        }
        }

    // 3. Lesson Plans Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS lesson_plans (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            teacher_id INT NOT NULL,
            class_id INT NOT NULL,
            subject_name VARCHAR(150) NOT NULL,
            chapter_no VARCHAR(50) DEFAULT 'Unit 3',
            chapter_title VARCHAR(255) NOT NULL,
            learning_objectives TEXT NOT NULL,
            teaching_aids VARCHAR(255) DEFAULT 'Smart Board, CDC Textbook, GeoGebra Simulations',
            evaluation_method VARCHAR(255) DEFAULT 'Oral Questions & Daily Practice Sheet',
            duration_periods INT DEFAULT 4,
            status ENUM('Draft', 'Submitted', 'Approved', 'Completed') DEFAULT 'Approved',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_lp_tch (school_id, teacher_id, class_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM lesson_plans WHERE school_id = 1 LIMIT 1");
        if (!$stmt->fetch()) {
            $pdo->exec("
                INSERT INTO lesson_plans (school_id, teacher_id, class_id, subject_name, chapter_no, chapter_title, learning_objectives, status) VALUES
                (1, 3, 13, 'Compulsory Mathematics', 'Unit 3', 'Compound Interest & Depreciation', 'Students will calculate annual and semi-annual compound interest and compound depreciation in practical business contexts.', 'Approved'),
                (1, 3, 13, 'Compulsory Mathematics', 'Unit 7', 'Mensuration: Volume & TSA of Combined Solids', 'Derive and apply formulas for cone mounted on hemisphere and cylinder with hemispherical ends.', 'Approved'),
                (1, 4, 13, 'Science & Tech', 'Unit 4', 'Heredity & Mendel Laws of Inheritance', 'Explain monohybrid and dihybrid cross with Punnett squares and DNA structure basics.', 'Approved');
            ");
        }
        }

    // 4. Question Papers Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS question_papers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            teacher_id INT NOT NULL,
            class_id INT NOT NULL,
            subject_name VARCHAR(150) NOT NULL,
            exam_name VARCHAR(150) DEFAULT 'Class Test / Model Exam',
            full_marks INT DEFAULT 75,
            pass_marks INT DEFAULT 27,
            duration VARCHAR(50) DEFAULT '3 Hours (180 mins)',
            specification_grid VARCHAR(255) DEFAULT 'CDC Nepal Grade 10 Specification Grid',
            questions_json TEXT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_qp_tch (school_id, teacher_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM question_papers WHERE school_id = 1 LIMIT 1");
        if (!$stmt->fetch()) {
            $pdo->exec("
                INSERT INTO question_papers (school_id, teacher_id, class_id, subject_name, exam_name, full_marks, pass_marks, duration) VALUES
                (1, 3, 13, 'Compulsory Mathematics', 'Class 10 SEE Model Question Paper 2083', 75, 27, '3 Hours'),
                (1, 4, 13, 'Science & Tech', 'First Terminal Examination 2083', 75, 27, '3 Hours');
            ");
        }
        }

    // 5. Worksheets Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS worksheets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            teacher_id INT NOT NULL,
            class_id INT NOT NULL,
            subject_name VARCHAR(150) NOT NULL,
            topic VARCHAR(255) NOT NULL,
            difficulty ENUM('Standard', 'Advanced', 'Remedial') DEFAULT 'Standard',
            total_items INT DEFAULT 15,
            content TEXT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ws_tch (school_id, teacher_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM worksheets WHERE school_id = 1 LIMIT 1");
        if (!$stmt->fetch()) {
            $pdo->exec("
                INSERT INTO worksheets (school_id, teacher_id, class_id, subject_name, topic, difficulty, total_items) VALUES
                (1, 3, 13, 'Compulsory Mathematics', 'Compound Interest Word Problems & Graphing', 'Standard', 12),
                (1, 4, 13, 'Science & Tech', 'Heredity & Monohybrid Cross Drills', 'Standard', 15);
            ");
        }
        }

} catch (\Exception $e) {
    // Continue cleanly if tables already configured
}

// Authentication & Authorization Guard
function teacher_auth_check(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $isLoggedIn = !empty($_SESSION['staff_id']);
    $userRole = $_SESSION['staff_role'] ?? '';

    if (!$isLoggedIn || $userRole !== 'Teacher') {
        header("Location: login.php");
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

function get_school_id(): int {
    return (int)($_SESSION['school_id'] ?? 1);
}

function get_teacher_id(): int {
    return (int)($_SESSION['teacher_id'] ?? ($_SESSION['staff_id'] ?? 0));
}

// RBAC: Check if teacher has access to specified class
function teacher_has_class_access(PDO $pdo, int $schoolId, int $teacherId, int $classId): bool {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM teacher_allocations WHERE school_id = ? AND teacher_id = ? AND class_id = ?");
        $stmt->execute([$schoolId, $teacherId, $classId]);
        return (int)$stmt->fetchColumn() > 0;
    } catch (\Exception $e) {
        return false;
    }
}

// CSRF Helpers
function verify_csrf(): bool {
    $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function csrf_field(): string {
    $token = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

function teacher_redirect(string $url): void {
    header("Location: " . $url);
    exit;
}

// Flash Messages
function teacher_flash(string $type, string $message): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['teacher_flash'] = ['type' => $type, 'message' => $message];
}

function get_teacher_flash(): ?array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $flash = $_SESSION['teacher_flash'] ?? null;
    unset($_SESSION['teacher_flash']);
    return $flash;
}

// Audit Logging
function teacher_log(PDO $pdo, int $schoolId, int $staffId, string $action, string $module = 'Academics', string $state = 'SUCCESS'): void {
    try {
        $actor = $_SESSION['staff_name'] ?? 'Faculty Member';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("
            INSERT INTO school_activity_logs (school_id, staff_id, actor_user, action_performed, module, ip_address, security_state)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$schoolId, $staffId, $actor, $action, $module, $ip, $state]);
    } catch (\Exception $e) {
        // Logging fail safe
    }
}
