<?php
// school/includes/schema.php - Complete School Manager Relational Schema & Auto-Migration

function init_school_database(PDO $pdo): void {
    static $initialized = false;
    if ($initialized) return;

    try {
        // 1. Ensure schools table exists (matching Admin)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS schools (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_code VARCHAR(50) NOT NULL UNIQUE,
                name VARCHAR(255) NOT NULL,
                nepali_name VARCHAR(255) DEFAULT NULL,
                province VARCHAR(100) DEFAULT 'Bagmati Province',
                city VARCHAR(100) DEFAULT 'Kathmandu',
                address VARCHAR(255) DEFAULT 'Maharajgunj-3, Kathmandu',
                phone VARCHAR(50) DEFAULT '+977 1 4720911',
                email VARCHAR(100) DEFAULT 'info@kvss.edu.np',
                contact_person VARCHAR(100) DEFAULT 'Dr. Ram Bahadur Thapa',
                principal_name VARCHAR(100) DEFAULT 'Prof. Dr. Ram Bahadur Thapa, M.Sc., Ph.D.',
                affiliation VARCHAR(150) DEFAULT 'Affiliated with National Examinations Board (NEB), Nepal',
                board VARCHAR(150) DEFAULT 'National Examinations Board (NEB), Government of Nepal',
                founded_year VARCHAR(50) DEFAULT '2054 BS (1997 AD)',
                academic_session VARCHAR(50) DEFAULT '2083-84 BS (2026-27 AD)',
                currency VARCHAR(10) DEFAULT 'रू',
                currency_code VARCHAR(10) DEFAULT 'NPR',
                student_count INT DEFAULT 1482,
                teacher_count INT DEFAULT 78,
                monthly_billing_npr DECIMAL(12,2) DEFAULT 65000.00,
                status ENUM('Active', 'Trial', 'Suspended', 'Inactive') DEFAULT 'Active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Seed default school if not present
        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM schools WHERE school_code = 'KVSS-27014' LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO schools (id, school_code, name, nepali_name, province, city, address, phone, email, contact_person, principal_name, student_count, teacher_count, monthly_billing_npr, status)
                    VALUES (1, 'KVSS-27014', 'Kathmandu Valley Secondary School', 'काठमाडौँ भ्याली माध्यमिक विद्यालय', 'Bagmati Province', 'Maharajgunj, Kathmandu', 'Maharajgunj-3, Ring Road, Kathmandu', '+977 1 4720911', 'info@kvss.edu.np', 'Prof. Dr. Ram Bahadur Thapa', 'Prof. Dr. Ram Bahadur Thapa, M.Sc., Ph.D.', 1482, 78, 65000.00, 'Active')
                ");
            }
        }

        // 2. Staff Members & Faculty Table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS staff_members (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                staff_code VARCHAR(50) NOT NULL,
                name VARCHAR(150) NOT NULL,
                nepali_name VARCHAR(150) DEFAULT NULL,
                email VARCHAR(100) NOT NULL,
                password_hash VARCHAR(255) DEFAULT NULL,
                phone VARCHAR(50) DEFAULT NULL,
                role ENUM('School_Manager', 'Principal', 'Teacher', 'Accountant', 'Staff', 'Clerk') NOT NULL DEFAULT 'Teacher',
                designation VARCHAR(100) DEFAULT 'Senior Faculty',
                department VARCHAR(100) DEFAULT 'General Academics',
                qualification VARCHAR(255) DEFAULT 'M.Ed. / Master Degree',
                experience VARCHAR(50) DEFAULT '5 Years',
                salary DECIMAL(10,2) DEFAULT 45000.00,
                attendance_rate VARCHAR(20) DEFAULT '98.0%',
                status ENUM('Active', 'On_Leave', 'Resigned', 'Inactive') DEFAULT 'Active',
                joining_date VARCHAR(50) DEFAULT '2075-04-01 BS',
                photo VARCHAR(255) DEFAULT 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_school_staff (school_id, role)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Seed initial staff members if empty
        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM staff_members WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $defaultHash = password_hash('SanskaarKVSS2083', PASSWORD_DEFAULT);
                $pdo->exec("
                    INSERT INTO staff_members (school_id, staff_code, name, email, password_hash, role, designation, department, qualification, experience, salary, attendance_rate, status) VALUES
                    (1, 'MGR-001', 'School Manager (Admin)', 'manager@kvss.edu.np', '$defaultHash', 'School_Manager', 'Chief Operations Director', 'School Management', 'M.B.A. (TU), M.Ed.', '18 Years', 95000.00, '99.5%', 'Active'),
                    (1, 'PRN-001', 'Prof. Dr. Ram Bahadur Thapa', 'principal@kvss.edu.np', '$defaultHash', 'Principal', 'Principal & PGT Physics', 'Science', 'M.Sc. Physics (TU), Ph.D., B.Ed.', '24 Years', 115000.00, '98.5%', 'Active'),
                    (1, 'TCH-002', 'Mrs. Sunita Shrestha', 'sunita.shrestha@kvss.edu.np', '$defaultHash', 'Teacher', 'HOD Mathematics & SEE Coordinator', 'Mathematics', 'M.Sc. Pure Math (TU), B.Ed.', '16 Years', 82000.00, '96.4%', 'Active'),
                    (1, 'TCH-003', 'Mr. Rajesh Adhikari', 'rajesh.adhikari@kvss.edu.np', '$defaultHash', 'Teacher', 'PGT Chemistry & Science Lead', 'Science', 'M.Sc. Chemistry (TU), B.Ed.', '14 Years', 76000.00, '94.5%', 'Active'),
                    (1, 'TCH-004', 'Mrs. Ananya Bhattarai', 'ananya.bhattarai@kvss.edu.np', '$defaultHash', 'Teacher', 'HOD English & Vice-Principal', 'Languages', 'M.A. English (Gold Medalist, TU)', '17 Years', 85000.00, '97.8%', 'Active'),
                    (1, 'TCH-005', 'Mr. Bikram Gurung', 'bikram.gurung@kvss.edu.np', '$defaultHash', 'Teacher', 'HOD Computer Science & AI', 'Information Technology', 'M.Sc. CSIT (TU), B.E.', '11 Years', 82000.00, '99.0%', 'Active'),
                    (1, 'TCH-006', 'Pandit Dilli Prasad Dahal', 'dilli.dahal@kvss.edu.np', '$defaultHash', 'Teacher', 'HOD Nepali & Sanskrit', 'Nepali Studies', 'M.A. Nepali Literature, Acharya', '21 Years', 78000.00, '98.2%', 'Active'),
                    (1, 'ACC-001', 'Gopal Krishna Shrestha', 'accounts@kvss.edu.np', '$defaultHash', 'Accountant', 'Chief Accountant', 'Accounts & Audit', 'M.Com, Chartered Accountant (Inter)', '15 Years', 65000.00, '98.0%', 'Active'),
                    (1, 'STF-002', 'Meena Kumari Shakya', 'library@kvss.edu.np', '$defaultHash', 'Staff', 'Chief Librarian', 'Library', 'B.Lib.Sc, M.A.', '12 Years', 52000.00, '96.5%', 'Active');
                ");
            }
        }

        // 3. Classes Table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS classes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                name VARCHAR(100) NOT NULL,
                wing VARCHAR(100) DEFAULT 'Senior Wing',
                numeric_order INT DEFAULT 1,
                room_no VARCHAR(50) DEFAULT 'Room 101',
                tuition_fee DECIMAL(10,2) DEFAULT 18000.00,
                status ENUM('Active', 'Inactive') DEFAULT 'Active',
                INDEX idx_school_class (school_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Seed classes if empty
        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM classes WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO classes (school_id, name, wing, numeric_order, room_no, tuition_fee) VALUES
                    (1, 'Nursery', 'Early Childhood Wing', 1, 'Room 101', 12000.00),
                    (1, 'LKG', 'Early Childhood Wing', 2, 'Room 102', 12000.00),
                    (1, 'UKG', 'Early Childhood Wing', 3, 'Room 103', 12000.00),
                    (1, 'Class 1', 'Primary Wing', 4, 'Room 201', 14000.00),
                    (1, 'Class 2', 'Primary Wing', 5, 'Room 202', 14000.00),
                    (1, 'Class 3', 'Primary Wing', 6, 'Room 203', 14000.00),
                    (1, 'Class 4', 'Primary Wing', 7, 'Room 204', 15000.00),
                    (1, 'Class 5', 'Primary Wing', 8, 'Room 205', 15000.00),
                    (1, 'Class 6', 'Middle Wing', 9, 'Room 301', 16000.00),
                    (1, 'Class 7', 'Middle Wing', 10, 'Room 302', 16000.00),
                    (1, 'Class 8 (BLE)', 'Basic Education Wing', 11, 'Room 303', 16500.00),
                    (1, 'Class 9', 'Secondary Wing', 12, 'Room 304', 17000.00),
                    (1, 'Class 10 (SEE)', 'Secondary Wing', 13, 'Room 401', 18000.00),
                    (1, 'Class 11 (NEB Science)', 'Higher Secondary Wing', 14, 'Room 501', 22000.00),
                    (1, 'Class 11 (NEB Mgmt)', 'Higher Secondary Wing', 15, 'Room 502', 19000.00),
                    (1, 'Class 12 (NEB Science)', 'Higher Secondary Wing', 16, 'Room 503', 22000.00),
                    (1, 'Class 12 (NEB Mgmt)', 'Higher Secondary Wing', 17, 'Room 504', 19000.00);
                ");
            }
        }

        // 4. Sections Table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS sections (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                class_id INT NOT NULL,
                name VARCHAR(50) NOT NULL,
                capacity INT DEFAULT 45,
                class_teacher_id INT DEFAULT NULL,
                room_no VARCHAR(50) DEFAULT 'Room 401',
                status ENUM('Active', 'Inactive') DEFAULT 'Active',
                INDEX idx_school_section (school_id, class_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Seed sections
        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM sections WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO sections (school_id, class_id, name, capacity, class_teacher_id, room_no) VALUES
                    (1, 13, 'Section A', 45, 3, 'Room 401'),
                    (1, 13, 'Section B', 45, 4, 'Room 402'),
                    (1, 13, 'Section C', 40, 5, 'Room 403'),
                    (1, 12, 'Section A', 45, 4, 'Room 304'),
                    (1, 12, 'Section B', 45, 5, 'Room 305'),
                    (1, 11, 'Section A', 45, 6, 'Room 303'),
                    (1, 11, 'Section B', 45, 7, 'Room 302'),
                    (1, 14, 'Section Science-A', 50, 2, 'Lab Wing 501');
                ");
            }
        }

        // 5. Subjects Table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS subjects (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                class_id INT NOT NULL,
                subject_code VARCHAR(50) NOT NULL,
                name VARCHAR(150) NOT NULL,
                nepali_name VARCHAR(150) DEFAULT NULL,
                credit_hours DECIMAL(4,1) DEFAULT 4.0,
                theory_cutoff INT DEFAULT 27,
                theory_full_marks INT DEFAULT 75,
                practical_full_marks INT DEFAULT 25,
                is_optional TINYINT(1) DEFAULT 0,
                status ENUM('Active', 'Inactive') DEFAULT 'Active',
                INDEX idx_school_subject (school_id, class_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Seed subjects
        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM subjects WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO subjects (school_id, class_id, subject_code, name, nepali_name, credit_hours, theory_full_marks, practical_full_marks, is_optional) VALUES
                    (1, 13, 'NEP-101', 'Compulsory Nepali', 'अनिवार्य नेपाली', 4.0, 75, 25, 0),
                    (1, 13, 'ENG-102', 'Compulsory English', 'अंग्रेजी', 4.0, 75, 25, 0),
                    (1, 13, 'MTH-103', 'Compulsory Mathematics', 'अनिवार्य गणित', 5.0, 75, 25, 0),
                    (1, 13, 'SCI-104', 'Science and Technology', 'विज्ञान तथा प्रविधि', 5.0, 75, 25, 0),
                    (1, 13, 'SOC-105', 'Social Studies & Human Values', 'सामाजिक अध्ययन', 4.0, 75, 25, 0),
                    (1, 13, 'OPM-106', 'Optional I: Additional Mathematics', 'ऐच्छिक गणित', 4.0, 75, 25, 1),
                    (1, 13, 'CSC-107', 'Optional II: Computer Science & AI', 'कम्प्युटर विज्ञान', 4.0, 50, 50, 1);
                ");
            }
        }

        // 6. Students Table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS students (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                student_code VARCHAR(50) NOT NULL,
                roll_no VARCHAR(20) NOT NULL,
                name VARCHAR(150) NOT NULL,
                nepali_name VARCHAR(150) DEFAULT NULL,
                gender ENUM('Male', 'Female', 'Other') DEFAULT 'Male',
                class_id INT NOT NULL,
                section_id INT DEFAULT NULL,
                class_name VARCHAR(100) DEFAULT 'Class 10 (SEE)',
                section_name VARCHAR(50) DEFAULT 'A',
                admission_no VARCHAR(50) NOT NULL,
                admission_year VARCHAR(50) DEFAULT '2079 BS',
                dob_bs VARCHAR(50) DEFAULT '2067-04-15 BS',
                dob_ad VARCHAR(50) DEFAULT '2010-07-30',
                blood_group VARCHAR(10) DEFAULT 'B+',
                house VARCHAR(50) DEFAULT 'Sagarmatha',
                father_name VARCHAR(150) DEFAULT NULL,
                mother_name VARCHAR(150) DEFAULT NULL,
                guardian_name VARCHAR(150) DEFAULT NULL,
                parent_phone VARCHAR(50) DEFAULT '+977 9851034567',
                email VARCHAR(100) DEFAULT NULL,
                address VARCHAR(255) DEFAULT 'Maharajgunj-3, Kathmandu',
                transport_route VARCHAR(150) DEFAULT 'Bus Route #02',
                attendance_rate DECIMAL(5,2) DEFAULT 96.80,
                fee_status ENUM('Paid', 'Partial', 'Overdue') DEFAULT 'Paid',
                fee_due DECIMAL(10,2) DEFAULT 0.00,
                gpa VARCHAR(20) DEFAULT '3.92',
                neb_symbol_no VARCHAR(50) DEFAULT '27014001A',
                status ENUM('Active', 'Graduated', 'Suspended', 'Transferred', 'Inactive') DEFAULT 'Active',
                photo VARCHAR(255) DEFAULT 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=150',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_school_student (school_id, class_id),
                INDEX idx_student_code (student_code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Seed 105+ students if empty
        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM students WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $firstNamesBoy = ["Aarav", "Rohan", "Bibek", "Sujan", "Anup", "Kiran", "Prashant", "Roshan", "Dipesh", "Santosh", "Manish", "Bikash", "Samir", "Bishal", "Nabin", "Ashish", "Suraj", "Umesh", "Sanjay", "Milan"];
                $firstNamesGirl = ["Diya", "Ananya", "Pooja", "Prativa", "Shristi", "Alina", "Sushma", "Pabitra", "Manisha", "Kritika", "Smarika", "Bandana", "Bipana", "Swastika", "Archana", "Rejina", "Sneha", "Kusum", "Deepa"];
                $lastNames = ["Shrestha", "Shakya", "Adhikari", "Thapa", "Poudel", "Karki", "Basnet", "Sharma", "Gurung", "Tamang", "Magar", "Rai", "Bhattarai", "Pandey", "Bhandari", "Maharjan", "Bajracharya", "Dahal", "Ghimire", "Acharya"];
                $bloodGroups = ["A+", "B+", "O+", "AB+", "A-", "B-", "O-"];
                $houses = ["Sagarmatha", "Annapurna", "Machhapuchhre", "Lhotse"];
    
                // 1. Aarav Shrestha (Star Student)
                $pdo->exec("
                    INSERT INTO students (school_id, student_code, roll_no, name, nepali_name, gender, class_id, section_id, class_name, section_name, admission_no, admission_year, dob_bs, blood_group, house, father_name, mother_name, guardian_name, parent_phone, email, address, transport_route, attendance_rate, fee_status, fee_due, gpa, neb_symbol_no, photo)
                    VALUES (1, 'KVSS-2083-001', '01', 'Aarav Shrestha', 'आरव श्रेष्ठ', 'Male', 13, 1, 'Class 10 (SEE)', 'A', 'ADM-2078-1001', '2078 BS', '2067-01-12 BS', 'B+', 'Sagarmatha', 'Mr. Rajesh Shrestha', 'Dr. Anjali Shrestha', 'Mr. Rajesh Shrestha', '+977 9851034567', 'aarav.shrestha@kvss.edu.np', 'Maharajgunj-3, Kathmandu', 'Bus Route #02', 96.80, 'Paid', 0.00, '3.92', '27014001A', 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=150');
                ");
    
                // 2. Diya Shakya (Partial Fee)
                $pdo->exec("
                    INSERT INTO students (school_id, student_code, roll_no, name, nepali_name, gender, class_id, section_id, class_name, section_name, admission_no, admission_year, dob_bs, blood_group, house, father_name, mother_name, guardian_name, parent_phone, email, address, transport_route, attendance_rate, fee_status, fee_due, gpa, neb_symbol_no, photo)
                    VALUES (1, 'KVSS-2083-002', '02', 'Diya Shakya', 'दिया शाक्य', 'Female', 13, 1, 'Class 10 (SEE)', 'A', 'ADM-2078-1002', '2078 BS', '2067-03-15 BS', 'O+', 'Annapurna', 'Mr. Surendra Shakya', 'Mrs. Rita Shakya', 'Mr. Surendra Shakya', '+977 9841234567', 'diya.shakya@kvss.edu.np', 'Patan Dhoka, Lalitpur', 'Bus Route #04', 92.50, 'Partial', 8500.00, '3.80', '27014002B', 'https://images.unsplash.com/photo-1517841905240-472988babdf9?w=150');
                ");
    
                // 3. Vihaan Poudel (Overdue Fee)
                $pdo->exec("
                    INSERT INTO students (school_id, student_code, roll_no, name, nepali_name, gender, class_id, section_id, class_name, section_name, admission_no, admission_year, dob_bs, blood_group, house, father_name, mother_name, guardian_name, parent_phone, email, address, transport_route, attendance_rate, fee_status, fee_due, gpa, neb_symbol_no, photo)
                    VALUES (1, 'KVSS-2083-003', '03', 'Vihaan Poudel', 'विहान पौडेल', 'Male', 13, 1, 'Class 10 (SEE)', 'A', 'ADM-2078-1003', '2078 BS', '2067-05-20 BS', 'A+', 'Machhapuchhre', 'Mr. Keshav Poudel', 'Mrs. Rama Poudel', 'Mr. Keshav Poudel', '+977 9861234567', 'vihaan.poudel@kvss.edu.np', 'Baluwatar, Kathmandu', 'Self / Walk', 73.20, 'Overdue', 26000.00, '3.25', '27014003C', 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=150');
                ");
    
                // Insert 102 more students across classes
                $insertStmt = $pdo->prepare("
                    INSERT INTO students (school_id, student_code, roll_no, name, gender, class_id, section_id, class_name, section_name, admission_no, admission_year, dob_bs, blood_group, house, father_name, mother_name, guardian_name, parent_phone, email, address, transport_route, attendance_rate, fee_status, fee_due, gpa, neb_symbol_no)
                    VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, '2079 BS', '2068-04-10 BS', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
    
                for ($i = 4; $i <= 105; $i++) {
                    $isBoy = ($i % 2 === 0);
                    $fName = $isBoy ? $firstNamesBoy[$i % count($firstNamesBoy)] : $firstNamesGirl[$i % count($firstNamesGirl)];
                    $lName = $lastNames[$i % count($lastNames)];
                    $fullName = "$fName $lName";
                    $code = "KVSS-2083-" . str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                    $roll = str_pad((string)(($i % 35) + 1), 2, '0', STR_PAD_LEFT);
                    $classId = (($i % 12) + 4); // Classes 4 to 15
                    $sec = ($i % 2 === 0) ? 'A' : 'B';
                    $secId = ($i % 2 === 0) ? 1 : 2;
                    $adm = "ADM-2079-" . (1000 + $i);
                    $bg = $bloodGroups[$i % count($bloodGroups)];
                    $house = $houses[$i % count($houses)];
                    $father = "Mr. Ramesh $lName";
                    $mother = "Mrs. Gita $lName";
                    $phone = "+977 98" . (41000000 + ($i * 12347) % 8999999);
                    $email = strtolower($fName) . ".$i@kvss.edu.np";
                    $addr = "Ward No. " . (($i % 15) + 1) . ", Maharajgunj, Kathmandu";
                    $transport = ($i % 4 === 0) ? "Self / Walk" : "Bus Route #" . (($i % 6) + 1);
                    $att = number_format(72 + (($i * 13) % 27), 2);
                    $feeStatusArr = ["Paid", "Paid", "Paid", "Partial", "Overdue"];
                    $feeStat = $feeStatusArr[$i % 5];
                    $due = ($feeStat === 'Paid') ? 0.00 : (($feeStat === 'Partial') ? 8500.00 : 26000.00);
                    $gpa = number_format(3.10 + (($i * 7) % 9) / 10, 2);
                    $symbol = "27014" . str_pad((string)$i, 3, '0', STR_PAD_LEFT) . chr(65 + ($i % 3));
    
                    $insertStmt->execute([
                        $code, $roll, $fullName, $isBoy ? 'Male' : 'Female', $classId, $secId, "Class " . ($classId - 3), $sec, $adm,
                        $bg, $house, $father, $mother, $father, $phone, $email, $addr, $transport, $att, $feeStat, $due, $gpa, $symbol
                    ]);
                }
        }
        }

        // 7. Fee Invoices & Records Table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS fee_invoices (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                student_id INT NOT NULL,
                invoice_no VARCHAR(50) NOT NULL UNIQUE,
                receipt_no VARCHAR(50) DEFAULT NULL,
                quarter VARCHAR(100) DEFAULT 'Quarter 2 (Shrawan - Ashwin 2083)',
                tuition_fee DECIMAL(10,2) DEFAULT 18000.00,
                transport_fee DECIMAL(10,2) DEFAULT 4500.00,
                lab_fee DECIMAL(10,2) DEFAULT 2000.00,
                activity_fee DECIMAL(10,2) DEFAULT 1500.00,
                total_amount DECIMAL(10,2) DEFAULT 26000.00,
                discount DECIMAL(10,2) DEFAULT 0.00,
                fine DECIMAL(10,2) DEFAULT 0.00,
                net_payable DECIMAL(10,2) DEFAULT 26000.00,
                paid_amount DECIMAL(10,2) DEFAULT 26000.00,
                payment_mode VARCHAR(50) DEFAULT 'eSewa Wallet (Digital Pay)',
                transaction_id VARCHAR(100) DEFAULT NULL,
                payment_date VARCHAR(50) DEFAULT '2026-08-15',
                status ENUM('Paid', 'Partial', 'Overdue') DEFAULT 'Paid',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_school_invoice (school_id, student_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Seed initial fee records
        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM fee_invoices WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO fee_invoices (school_id, student_id, invoice_no, receipt_no, quarter, tuition_fee, transport_fee, lab_fee, activity_fee, total_amount, discount, fine, net_payable, paid_amount, payment_mode, transaction_id, payment_date, status) VALUES
                    (1, 1, 'INV-2083-0891', 'REC-2083-4412', 'Quarter 2 (Shrawan - Ashwin 2083)', 18000, 4500, 2000, 1500, 26000, 1000, 0, 25000, 25000, 'eSewa Wallet (Digital Pay)', 'ESEWA/9928172630/NP', '2026-08-15', 'Paid'),
                    (1, 2, 'INV-2083-0892', 'REC-2083-4413', 'Quarter 2 (Shrawan - Ashwin 2083)', 18000, 4500, 2000, 1500, 26000, 0, 500, 26500, 18000, 'Khalti Wallet', 'KHALTI/44810291/CLEARED', '2026-08-20', 'Partial'),
                    (1, 3, 'INV-2083-0893', NULL, 'Quarter 2 (Shrawan - Ashwin 2083)', 18000, 4500, 2000, 1500, 26000, 0, 1500, 27500, 0, NULL, NULL, NULL, 'Overdue'),
                    (1, 4, 'INV-2083-0894', 'REC-2083-4414', 'Quarter 2 (Shrawan - Ashwin 2083)', 16500, 4000, 1800, 1200, 23500, 1500, 0, 22000, 22000, 'ConnectIPS (Nabil Bank A/C)', 'CIPS/NABIL/8821901', '2026-08-10', 'Paid');
                ");
            }
        }

        // 8. Timetable Schedule Table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS timetables (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                class_id INT NOT NULL,
                section_id INT NOT NULL,
                day_of_week ENUM('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday') NOT NULL,
                period_no INT NOT NULL,
                period_time VARCHAR(50) NOT NULL,
                subject_name VARCHAR(150) NOT NULL,
                teacher_name VARCHAR(150) NOT NULL,
                room_no VARCHAR(50) DEFAULT 'Room 401',
                tag VARCHAR(50) DEFAULT 'general',
                status ENUM('Active', 'Inactive') DEFAULT 'Active',
                INDEX idx_school_schedule (school_id, class_id, day_of_week)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Seed Timetable for Class 10-A
        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM timetables WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO timetables (school_id, class_id, section_id, day_of_week, period_no, period_time, subject_name, teacher_name, room_no, tag) VALUES
                    (1, 13, 1, 'Sunday', 1, '10:00 - 10:45 AM', 'Compulsory Math', 'Mrs. Sunita Shrestha', 'Room 401', 'math'),
                    (1, 13, 1, 'Sunday', 2, '10:45 - 11:30 AM', 'Physics (Science)', 'Prof. Dr. Ram Thapa', 'Science Lab', 'science'),
                    (1, 13, 1, 'Sunday', 3, '11:45 - 12:30 PM', 'Compulsory English', 'Mrs. Ananya Bhattarai', 'Room 401', 'lang'),
                    (1, 13, 1, 'Sunday', 4, '12:30 - 01:15 PM', 'अनिवार्य नेपाली', 'Pt. Dilli Dahal', 'Room 401', 'lang'),
                    (1, 13, 1, 'Sunday', 5, '01:50 - 02:35 PM', 'Optional Math', 'Mrs. Sunita Shrestha', 'Room 401', 'math'),
                    (1, 13, 1, 'Sunday', 6, '02:35 - 03:20 PM', 'Computer Science & AI', 'Mr. Bikram Gurung', 'IT Lab', 'tech'),
                    (1, 13, 1, 'Sunday', 7, '03:20 - 04:00 PM', 'Social Studies', 'Mr. Deepak Karki', 'Room 401', 'social'),
                    (1, 13, 1, 'Monday', 1, '10:00 - 10:45 AM', 'Chemistry (Science)', 'Mr. Rajesh Adhikari', 'Chem Lab', 'science'),
                    (1, 13, 1, 'Monday', 2, '10:45 - 11:30 AM', 'Compulsory Math', 'Mrs. Sunita Shrestha', 'Room 401', 'math'),
                    (1, 13, 1, 'Monday', 3, '11:45 - 12:30 PM', 'अनिवार्य नेपाली', 'Pt. Dilli Dahal', 'Room 401', 'lang'),
                    (1, 13, 1, 'Monday', 4, '12:30 - 01:15 PM', 'Compulsory English', 'Mrs. Ananya Bhattarai', 'Room 401', 'lang'),
                    (1, 13, 1, 'Monday', 5, '01:50 - 02:35 PM', 'Social Studies', 'Mr. Deepak Karki', 'Room 401', 'social'),
                    (1, 13, 1, 'Monday', 6, '02:35 - 03:20 PM', 'Optional Math', 'Mrs. Sunita Shrestha', 'Room 401', 'math'),
                    (1, 13, 1, 'Monday', 7, '03:20 - 04:00 PM', 'Library & Research', 'Ms. Meena Shakya', 'Library', 'library');
                ");
            }
        }

        // 9. Homework Table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS homework (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                homework_code VARCHAR(50) NOT NULL,
                class_id INT NOT NULL,
                section_id INT NOT NULL,
                class_name VARCHAR(100) DEFAULT 'Class 10-A (SEE)',
                subject_name VARCHAR(150) NOT NULL,
                title VARCHAR(255) NOT NULL,
                description TEXT DEFAULT NULL,
                teacher_name VARCHAR(150) NOT NULL,
                assigned_date VARCHAR(50) DEFAULT '22 Bhadra 2083',
                due_date VARCHAR(50) DEFAULT '26 Bhadra 2083',
                total_students INT DEFAULT 42,
                submitted_count INT DEFAULT 39,
                pending_count INT DEFAULT 3,
                status ENUM('Active', 'Evaluated', 'Archived') DEFAULT 'Active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_school_hw (school_id, class_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Seed Homework
        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM homework WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO homework (school_id, homework_code, class_id, section_id, class_name, subject_name, title, description, teacher_name, assigned_date, due_date, total_students, submitted_count, pending_count, status) VALUES
                    (1, 'HW-101', 13, 1, 'Class 10-A (SEE)', 'Compulsory Mathematics', 'SEE Model Problems: Quadratic Equations & Circle Theorems', 'Solve CDC Curriculum Chapter 4 Exercises 4.2 & 4.3 in registers.', 'Mrs. Sunita Shrestha', '22 Bhadra 2083', '26 Bhadra 2083', 42, 39, 3, 'Active'),
                    (1, 'HW-102', 13, 1, 'Class 10-A (SEE)', 'Science & Technology', 'Lab Practical: Ohm\'s Law Verification & Equivalent Resistance', 'Plot V-I linear curve on graph sheet and determine circuit resistance.', 'Prof. Dr. Ram Thapa', '20 Bhadra 2083', '25 Bhadra 2083', 42, 41, 1, 'Active'),
                    (1, 'HW-103', 13, 1, 'Class 10-A (SEE)', 'अनिवार्य नेपाली', 'व्याकरण अभ्यास: पदवर्ग पहिचान र वाक्य संश्लेषण', 'पाठ्यपुस्तक पाठ ५ बाट २५ वटा नाम, सर्वनाम र विशेषण पहिचान गरी लेख्नुहोस्।', 'Pt. Dilli Dahal', '19 Bhadra 2083', '24 Bhadra 2083', 42, 42, 0, 'Evaluated');
                ");
            }
        }

        // 10. School Notices Table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS school_notices (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                notice_code VARCHAR(50) NOT NULL,
                title VARCHAR(255) NOT NULL,
                category VARCHAR(100) DEFAULT 'Academic / Exam',
                audience VARCHAR(100) DEFAULT 'Students & Parents',
                published_date VARCHAR(50) DEFAULT '20 Bhadra 2083',
                author VARCHAR(100) DEFAULT 'School Administration',
                content TEXT DEFAULT NULL,
                views INT DEFAULT 1420,
                status ENUM('Active', 'Urgent', 'Archived') DEFAULT 'Active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_school_notices (school_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Seed Notices
        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM school_notices WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO school_notices (school_id, notice_code, title, category, audience, published_date, author, content, views, status) VALUES
                    (1, 'NOT-2083-042', 'Schedule for First Terminal Examination & SEE Model Test 2083', 'Academic / Exam', 'Students & Parents', '20 Bhadra 2083 (05 Sep 2026)', 'Examination Controller', 'The First Terminal Examination commences on 28th Ashwin 2083. Full marks: 75 Theory + 25 Practical.', 1420, 'Active'),
                    (1, 'NOT-2083-041', 'Quarter 2 Fee Settlement Notice & eSewa/Khalti Online Clearance', 'Finance', 'Parents', '15 Bhadra 2083', 'Accounts Department', 'Parents who have pending dues for Quarter 2 are requested to clear them before 30th Bhadra via digital gateways.', 1890, 'Urgent'),
                    (1, 'NOT-2083-040', 'Inter-School Science, Robotics & AI Conclave \"Valley Innovate 2083\"', 'Event', 'All School', '10 Bhadra 2083', 'IT Department', 'KVSS is proud to host 28 Valley schools for the Drone Simulator and AI Innovation Arena on 12th Ashwin 2083.', 1120, 'Active');
                ");
            }
        }

        // 11. Examinations & Results Table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS exams (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                name VARCHAR(150) NOT NULL,
                term VARCHAR(50) DEFAULT 'First Terminal',
                academic_year VARCHAR(50) DEFAULT '2083-84 BS',
                start_date VARCHAR(50) DEFAULT '2083-07-28',
                end_date VARCHAR(50) DEFAULT '2083-08-08',
                total_marks INT DEFAULT 100,
                status ENUM('Scheduled', 'Ongoing', 'Completed', 'Published') DEFAULT 'Published',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_school_exams (school_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM exams WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO exams (school_id, name, term, academic_year, start_date, end_date, status) VALUES
                    (1, 'First Terminal Examination 2083', 'Term 1', '2083-84 BS', '2083-05-15', '2083-05-25', 'Published'),
                    (1, 'SEE Pre-Board Mock Exam 2083', 'SEE Pre-Board', '2083-84 BS', '2083-08-10', '2083-08-20', 'Scheduled');
                ");
            }
        }

        // 12. Exam Marks Table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS exam_marks (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                exam_id INT NOT NULL,
                student_id INT NOT NULL,
                subject_id INT NOT NULL,
                theory_marks DECIMAL(5,2) DEFAULT 0.00,
                practical_marks DECIMAL(5,2) DEFAULT 0.00,
                total_marks DECIMAL(5,2) DEFAULT 0.00,
                grade VARCHAR(10) DEFAULT 'A+',
                grade_point DECIMAL(3,2) DEFAULT 4.00,
                remarks VARCHAR(255) DEFAULT 'Outstanding performance',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_exam_student (school_id, exam_id, student_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Seed Marks for Aarav Shrestha
        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM exam_marks WHERE school_id = 1 AND student_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO exam_marks (school_id, exam_id, student_id, subject_id, theory_marks, practical_marks, total_marks, grade, grade_point, remarks) VALUES
                    (1, 1, 1, 1, 68.00, 24.00, 92.00, 'A+', 4.00, 'Excellent command over literary analysis'),
                    (1, 1, 1, 2, 71.00, 24.00, 95.00, 'A+', 4.00, 'Outstanding grammar and writing skills'),
                    (1, 1, 1, 3, 74.00, 25.00, 99.00, 'A+', 4.00, 'Flawless mathematical reasoning'),
                    (1, 1, 1, 4, 72.00, 24.00, 96.00, 'A+', 4.00, 'Solid understanding of physics and chemistry'),
                    (1, 1, 1, 5, 67.00, 23.00, 90.00, 'A+', 4.00, 'Active civic and social awareness'),
                    (1, 1, 1, 6, 70.00, 24.00, 94.00, 'A+', 4.00, 'High aptitude for advanced vectors & calculus'),
                    (1, 1, 1, 7, 48.00, 49.00, 97.00, 'A+', 4.00, 'Superior coding and computational skill');
                ");
            }
        }

        // 13. Daily Attendance Roll Call Table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS student_attendance (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                student_id INT NOT NULL,
                class_id INT NOT NULL,
                attendance_date DATE NOT NULL,
                attendance_date_bs VARCHAR(50) DEFAULT '2083-08-15',
                status ENUM('Present', 'Absent', 'Late', 'Leave') NOT NULL DEFAULT 'Present',
                sms_sent TINYINT(1) DEFAULT 1,
                remarks VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uk_student_day (school_id, student_id, attendance_date),
                INDEX idx_att_date (school_id, attendance_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 14. School Expenses Table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS school_expenses (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                voucher_no VARCHAR(50) NOT NULL UNIQUE,
                category VARCHAR(100) NOT NULL DEFAULT 'Utilities',
                title VARCHAR(255) NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                payment_method VARCHAR(50) DEFAULT 'ConnectIPS / Bank Transfer',
                expense_date VARCHAR(50) DEFAULT '2083-08-10',
                paid_to VARCHAR(150) NOT NULL,
                approved_by VARCHAR(150) DEFAULT 'School Manager',
                status ENUM('Approved', 'Pending', 'Rejected') DEFAULT 'Approved',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_school_expense (school_id, category)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM school_expenses WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO school_expenses (school_id, voucher_no, category, title, amount, payment_method, expense_date, paid_to) VALUES
                    (1, 'EXP-2083-0101', 'Utilities', 'NEA Electricity Tariff (Campus Main Transformer)', 48500.00, 'ConnectIPS', '2083-08-05', 'Nepal Electricity Authority'),
                    (1, 'EXP-2083-0102', 'Internet & Cloud', 'Dedicated Leased Fiber Bandwidth (100 Mbps)', 22000.00, 'eSewa Corporate', '2083-08-06', 'Nepal Telecom Fiber'),
                    (1, 'EXP-2083-0103', 'Laboratories', 'Chemistry Reagents & Physics Lab Supplies', 35000.00, 'Cheque (Nabil Bank)', '2083-08-08', 'Scientific Suppliers Kathmandu');
                ");
            }
        }

        // 15. Activity / Audit Logs Table for School
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS school_activity_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                staff_id INT DEFAULT NULL,
                actor_user VARCHAR(150) NOT NULL DEFAULT 'School Manager',
                action_performed VARCHAR(255) NOT NULL,
                module VARCHAR(100) NOT NULL,
                ip_address VARCHAR(50) DEFAULT NULL,
                security_state ENUM('SUCCESS', 'FAILED', 'WARNING') DEFAULT 'SUCCESS',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_school_logs (school_id, module)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $initialized = true;
    } catch (\Exception $e) {
        // Silently skip if table creation succeeds or exists
    }

    ensure_extended_school_tables($pdo);
}

function ensure_extended_school_tables(PDO $pdo): void {
    try {
        // Assignments
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS assignments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                class_id INT NOT NULL,
                subject_name VARCHAR(150) NOT NULL,
                title VARCHAR(255) NOT NULL,
                description TEXT DEFAULT NULL,
                assigned_date VARCHAR(50) DEFAULT '2083-08-15',
                due_date VARCHAR(50) DEFAULT '2083-08-25',
                max_marks INT DEFAULT 25,
                submissions_count INT DEFAULT 38,
                status ENUM('Active', 'Graded', 'Closed') DEFAULT 'Active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_school_assign (school_id, class_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM assignments WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO assignments (school_id, class_id, subject_name, title, description, assigned_date, due_date, max_marks, submissions_count, status) VALUES
                    (1, 13, 'Science & Tech', 'Renewable Energy Field Model Project', 'Design working prototype or chart illustrating solar-hydro hybrid micro-grid.', '2083-08-10', '2083-08-28', 25, 40, 'Active'),
                    (1, 13, 'Computer Science', 'Python Data Structures & Algorithm Script', 'Implement binary search and bubble sort with time complexity comments.', '2083-08-12', '2083-08-24', 25, 39, 'Active'),
                    (1, 13, 'Social Studies', 'Local Governance & Municipality Budget Analysis', 'Interview Ward Chairperson and document fiscal allocation for education.', '2083-08-01', '2083-08-18', 25, 42, 'Graded');
                ");
            }
        }

        // Study Materials
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS study_materials (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                class_id INT NOT NULL,
                subject_name VARCHAR(150) NOT NULL,
                title VARCHAR(255) NOT NULL,
                file_type VARCHAR(50) DEFAULT 'PDF Document',
                file_size VARCHAR(50) DEFAULT '4.2 MB',
                downloads INT DEFAULT 184,
                uploaded_by VARCHAR(150) DEFAULT 'Mrs. Sunita Shrestha',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_school_mat (school_id, class_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM study_materials WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO study_materials (school_id, class_id, subject_name, title, file_type, file_size, downloads, uploaded_by) VALUES
                    (1, 13, 'Mathematics', 'SEE Curriculum Class 10 Model Questions & Solution Key', 'PDF Document', '8.4 MB', 342, 'Mrs. Sunita Shrestha'),
                    (1, 13, 'Science & Tech', 'Electricity & Magnetism Hand-Illustrated Lab Notes', 'PDF Document', '6.1 MB', 289, 'Mr. Rajesh Adhikari'),
                    (1, 13, 'अनिवार्य नेपाली', 'कक्षा १० व्याकरण र रचना मार्गदर्शन पुस्तिका २०८३', 'PDF Document', '3.8 MB', 215, 'Pandit Dilli Dahal');
                ");
            }
        }

        // Staff Attendance
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS staff_attendance (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                staff_id INT NOT NULL,
                attendance_date DATE NOT NULL,
                check_in VARCHAR(20) DEFAULT '09:28 AM',
                check_out VARCHAR(20) DEFAULT '04:32 PM',
                status ENUM('Present', 'Late', 'Half_Day', 'Absent', 'On_Leave') DEFAULT 'Present',
                remarks VARCHAR(255) DEFAULT 'Biometric terminal Maharajgunj Main Gate',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uk_staff_day (school_id, staff_id, attendance_date),
                INDEX idx_staff_att (school_id, attendance_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Staff Salaries
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS staff_salaries (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                staff_id INT NOT NULL,
                salary_month VARCHAR(50) NOT NULL,
                basic_salary DECIMAL(10,2) NOT NULL,
                allowance DECIMAL(10,2) DEFAULT 0.00,
                deduction DECIMAL(10,2) DEFAULT 0.00,
                net_salary DECIMAL(10,2) NOT NULL,
                status ENUM('Paid', 'Pending', 'Processing') DEFAULT 'Paid',
                paid_date VARCHAR(50) DEFAULT '2083-08-01',
                payment_method VARCHAR(100) DEFAULT 'Direct Nabil Bank Transfer',
                transaction_ref VARCHAR(100) DEFAULT 'NABIL/SAL/2083-08/109',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_staff_sal (school_id, salary_month)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM staff_salaries WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO staff_salaries (school_id, staff_id, salary_month, basic_salary, allowance, deduction, net_salary, status, paid_date, payment_method, transaction_ref) VALUES
                    (1, 1, 'Shrawan 2083', 95000.00, 10000.00, 2000.00, 103000.00, 'Paid', '2083-05-02', 'Nabil Bank Direct Deposit', 'SAL-2083-05-01'),
                    (1, 2, 'Shrawan 2083', 115000.00, 15000.00, 2500.00, 127500.00, 'Paid', '2083-05-02', 'Nabil Bank Direct Deposit', 'SAL-2083-05-02'),
                    (1, 3, 'Shrawan 2083', 82000.00, 8000.00, 1500.00, 88500.00, 'Paid', '2083-05-02', 'Nabil Bank Direct Deposit', 'SAL-2083-05-03'),
                    (1, 7, 'Shrawan 2083', 65000.00, 6000.00, 1000.00, 70000.00, 'Paid', '2083-05-02', 'Nabil Bank Direct Deposit', 'SAL-2083-05-04');
                ");
            }
        }

        // School Certificates Desk
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS school_certificates (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                student_id INT NOT NULL,
                cert_no VARCHAR(100) NOT NULL UNIQUE,
                cert_type VARCHAR(150) NOT NULL DEFAULT 'Character Certificate',
                certificate_type VARCHAR(150) DEFAULT NULL,
                purpose VARCHAR(255) DEFAULT NULL,
                issue_date VARCHAR(50) DEFAULT '2083-08-15',
                conduct VARCHAR(100) DEFAULT 'Good Moral Character',
                remarks VARCHAR(255) DEFAULT 'Issued upon successful completion of academic session',
                issued_by VARCHAR(150) DEFAULT 'Dr. Ram Bahadur Thapa (Principal)',
                status ENUM('Issued', 'Pending', 'Approved', 'Rejected', 'Revoked') DEFAULT 'Pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_school_cert (school_id, student_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM school_certificates WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO school_certificates (school_id, student_id, cert_no, cert_type, issue_date, remarks, issued_by, status) VALUES
                    (1, 1, 'CERT-2083-0041', 'Bonafide Certificate', '2083-08-12', 'Issued for Nepal Youth Science Olympiad participant verification', 'Principal Dr. Ram Thapa', 'Issued'),
                    (1, 2, 'CERT-2083-0042', 'Character Certificate', '2083-08-10', 'High moral conduct and consistent academic diligence', 'Principal Dr. Ram Thapa', 'Issued');
                ");
            }
        }

        // School Documents
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS school_documents (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                category VARCHAR(100) DEFAULT 'Accreditation',
                file_type VARCHAR(50) DEFAULT 'PDF Document',
                file_size VARCHAR(50) DEFAULT '2.4 MB',
                uploaded_by VARCHAR(150) DEFAULT 'School Administration',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_school_doc (school_id, category)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM school_documents WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO school_documents (school_id, title, category, file_type, file_size, uploaded_by) VALUES
                    (1, 'NEB School Affiliation Renewal Certificate 2083', 'Accreditation', 'PDF Document', '3.2 MB', 'School Administration'),
                    (1, 'Kathmandu Metropolitan City Education Department Approval Letter', 'Legal & Approval', 'PDF Document', '1.8 MB', 'School Administration'),
                    (1, 'Annual Academic Calendar & Holiday List 2083-84 BS', 'Academic Policy', 'PDF Document', '4.5 MB', 'Vice-Principal Office');
                ");
            }
        }

        // Sparrow SMS & Communication Logs
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS school_sms_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                student_id INT DEFAULT NULL,
                recipient_phone VARCHAR(50) NOT NULL,
                recipient_name VARCHAR(150) NOT NULL,
                message_text TEXT NOT NULL,
                sms_gateway VARCHAR(50) DEFAULT 'Sparrow SMS Nepal',
                sent_by_role VARCHAR(50) DEFAULT 'School Manager',
                sender_name VARCHAR(150) DEFAULT NULL,
                status ENUM('Delivered', 'Sent', 'Failed') DEFAULT 'Delivered',
                sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_school_sms (school_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM school_sms_logs WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO school_sms_logs (school_id, recipient_phone, recipient_name, message_text, sms_gateway, status) VALUES
                    (1, '+977 9851034567', 'Rajesh Shrestha (Parent)', 'Dear Parent, Aarav Shrestha was marked PRESENT at Kathmandu Valley Secondary School at 09:30 AM.', 'Sparrow SMS Nepal', 'Delivered'),
                    (1, '+977 9861234567', 'Keshav Poudel (Parent)', 'Dear Parent, Quarter 2 fee invoice of Rs. 26000 for Vihaan Poudel is overdue. Please settle via eSewa/Khalti.', 'Sparrow SMS Nepal', 'Delivered'),
                    (1, '+977 9841234567', 'Surendra Shakya (Parent)', 'Dear Parent, First Terminal Examination 2083 routines have been published. Download via KVSS ERP.', 'Sparrow SMS Nepal', 'Delivered');
                ");
            }
        }

        // School Automation Rules
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS school_automation_rules (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                rule_name VARCHAR(255) NOT NULL,
                trigger_event VARCHAR(150) NOT NULL,
                action_type VARCHAR(150) NOT NULL,
                is_active TINYINT(1) DEFAULT 1,
                last_run VARCHAR(50) DEFAULT 'Today at 10:15 AM',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_school_auto (school_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM school_automation_rules WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO school_automation_rules (school_id, rule_name, trigger_event, action_type, is_active, last_run) VALUES
                    (1, 'Daily Roll Call Absence Alert', 'Roll call finalized at 10:15 AM', 'Trigger instant Sparrow SMS alert to absent student guardian', 1, 'Today at 10:15 AM'),
                    (1, 'Quarterly Invoice Generation', 'First day of Shrawan, Kartik, Magh, Baisakh', 'Generate digital fee invoices with PDF tax receipt format', 1, '01 Shrawan 2083'),
                    (1, 'Fee Default Reminder Ping', 'Fee unpaid 15 days past due date', 'Send automated WhatsApp and SMS payment gateway link', 1, 'Yesterday at 04:00 PM'),
                    (1, 'Nightly Database Cloud Backup', 'Every day at 02:00 AM', 'Encrypted MySQL dump with SHA-256 verification', 1, 'Today at 02:00 AM');
                ");
            }
        }

        // School Settings Table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS school_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL UNIQUE,
                academic_calendar VARCHAR(100) DEFAULT 'Bikram Sambat (B.S.) / वि.सं.',
                currency VARCHAR(50) DEFAULT 'NPR (रू) - Nepalese Rupee',
                default_language VARCHAR(50) DEFAULT 'English (Nepal)',
                timezone VARCHAR(100) DEFAULT 'Asia/Kathmandu (NPT GMT+5:45)',
                neb_attendance_threshold INT DEFAULT 75,
                absence_sms_cutoff_time VARCHAR(20) DEFAULT '10:15',
                send_fee_sms TINYINT(1) DEFAULT 1,
                enable_biometric_sync TINYINT(1) DEFAULT 1,
                flag_chronic_absentee TINYINT(1) DEFAULT 1,
                fee_receipt_prefix VARCHAR(50) DEFAULT 'KVSS-2083-REC-',
                next_receipt_sequence INT DEFAULT 1084,
                admission_id_format VARCHAR(100) DEFAULT 'KVSS-2083-[0-9]{4}',
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_school_set (school_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (defined('SANSKAAR_ENABLE_DEMO_SEED') && SANSKAAR_ENABLE_DEMO_SEED === true) {
            $stmt = $pdo->query("SELECT id FROM school_settings WHERE school_id = 1 LIMIT 1");
            if (!$stmt->fetch()) {
                $pdo->exec("
                    INSERT INTO school_settings (school_id, academic_calendar, currency, default_language, timezone, neb_attendance_threshold, absence_sms_cutoff_time, send_fee_sms, enable_biometric_sync, flag_chronic_absentee, fee_receipt_prefix, next_receipt_sequence, admission_id_format)
                    VALUES (1, 'Bikram Sambat (B.S.) / वि.सं.', 'NPR (रू) - Nepalese Rupee', 'English (Nepal)', 'Asia/Kathmandu (NPT GMT+5:45)', 75, '10:15', 1, 1, 1, 'KVSS-2083-REC-', 1084, 'KVSS-2083-[0-9]{4}');
                ");
            }
        }

        // Safe Alter Migrations for Consistency Across All Pages
        try {
            $pdo->exec("ALTER TABLE exam_marks ADD UNIQUE KEY uk_exam_marks_st (school_id, exam_id, student_id, subject_id)");
        } catch (\Exception $e) {}

        try {
            $pdo->exec("ALTER TABLE students ADD COLUMN guardian_phone VARCHAR(50) DEFAULT NULL AFTER parent_phone");
            $pdo->exec("UPDATE students SET guardian_phone = parent_phone WHERE guardian_phone IS NULL");
        } catch (\Exception $e) {}

        try {
            $pdo->exec("ALTER TABLE students ADD COLUMN fee_category VARCHAR(50) DEFAULT 'Regular' AFTER fee_status");
        } catch (\Exception $e) {}

        try {
            $pdo->exec("ALTER TABLE fee_invoices ADD COLUMN quarter_term VARCHAR(100) DEFAULT 'Quarter 2 (Shrawan - Ashwin 2083)' AFTER quarter");
            $pdo->exec("UPDATE fee_invoices SET quarter_term = quarter WHERE quarter_term IS NULL");
        } catch (\Exception $e) {}

        try {
            $pdo->exec("ALTER TABLE fee_invoices ADD COLUMN due_amount DECIMAL(10,2) DEFAULT 0.00 AFTER paid_amount");
        } catch (\Exception $e) {}

        try {
            $pdo->exec("ALTER TABLE fee_invoices ADD COLUMN issue_date VARCHAR(50) DEFAULT '2026-08-15' AFTER payment_date");
            $pdo->exec("UPDATE fee_invoices SET issue_date = payment_date WHERE issue_date IS NULL");
        } catch (\Exception $e) {}

        try {
            $pdo->exec("ALTER TABLE subjects ADD COLUMN numeric_order INT DEFAULT 1 AFTER credit_hours");
        } catch (\Exception $e) {}

        try {
            $pdo->exec("ALTER TABLE staff_members ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER password_hash");
        } catch (\Exception $e) {}

        try {
            $pdo->exec("ALTER TABLE students ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER password_hash");
        } catch (\Exception $e) {}

        try {
            $pdo->exec("ALTER TABLE admin ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER password_hash");
        } catch (\Exception $e) {}

        try {
            $pdo->exec("ALTER TABLE assignment_submissions ADD COLUMN original_filename VARCHAR(255) DEFAULT NULL AFTER file_path");
        } catch (\Exception $e) {}

    } catch (\Exception $e) {
        // Silently skip if table creation succeeds or exists
    }
}
