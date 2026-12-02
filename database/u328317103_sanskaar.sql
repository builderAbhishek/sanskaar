-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Nov 27, 2026 at 06:20 PM
-- Server version: 11.8.9-MariaDB-log
-- PHP Version: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u328317103_sanskaar`
--

-- --------------------------------------------------------

--
-- Table structure for table `accountants`
--

CREATE TABLE `accountants` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `school_id` bigint(20) UNSIGNED NOT NULL,
  `employee_code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `login_id` varchar(190) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 1,
  `phone` varchar(30) DEFAULT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE','SUSPENDED','ON_LEAVE') NOT NULL DEFAULT 'ACTIVE',
  `joining_date` date DEFAULT NULL,
  `photo_path` varchar(500) DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `password_changed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `accounting_vouchers`
--

CREATE TABLE `accounting_vouchers` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `voucher_no` varchar(50) NOT NULL,
  `voucher_type` enum('Payment','Receipt','Journal','Contra') NOT NULL,
  `voucher_date` varchar(50) DEFAULT '2083-08-15',
  `debit_account` varchar(150) NOT NULL,
  `credit_account` varchar(150) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `narration` text NOT NULL,
  `prepared_by` varchar(150) DEFAULT 'Gopal Krishna Shrestha (Accountant)',
  `approved_by` varchar(150) DEFAULT 'School Manager',
  `status` enum('Approved','Pending','Rejected') NOT NULL DEFAULT 'Pending',
  `approval_date` datetime DEFAULT NULL,
  `rejection_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `school_id` bigint(20) UNSIGNED DEFAULT NULL,
  `actor_role` enum('ADMIN','MANAGER','PRINCIPAL','TEACHER','ACCOUNTANT','STUDENT','SYSTEM') NOT NULL DEFAULT 'SYSTEM',
  `actor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(120) NOT NULL DEFAULT '',
  `target_type` varchar(80) DEFAULT NULL,
  `target_id` bigint(20) UNSIGNED DEFAULT NULL,
  `admin_id` int(11) NOT NULL,
  `target_tenant` varchar(255) DEFAULT NULL,
  `action_performed` varchar(255) NOT NULL,
  `actor_user` varchar(255) NOT NULL,
  `module` varchar(100) DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `security_state` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `school_id`, `actor_role`, `actor_id`, `action`, `target_type`, `target_id`, `admin_id`, `target_tenant`, `action_performed`, `actor_user`, `module`, `ip_address`, `security_state`, `created_at`, `metadata`) VALUES
(1, NULL, 'SYSTEM', NULL, '', NULL, NULL, 1, NULL, 'Platform Administrator Authentication Successful', 'Abhishek Chaudhary', 'Authentication', '157.119.83.28', 'SUCCESS', '2026-11-20 18:03:22', NULL),
(2, NULL, 'SYSTEM', NULL, '', NULL, NULL, 1, NULL, 'Platform Administrator Logged Out', 'Abhishek Chaudhary', 'Authentication', '157.119.83.28', 'SUCCESS', '2026-11-20 18:03:55', NULL),
(3, NULL, 'SYSTEM', NULL, '', NULL, NULL, 1, NULL, 'Platform Administrator Authentication Successful', 'Abhishek Chaudhary', 'Authentication', '157.119.83.28', 'SUCCESS', '2026-11-20 18:04:02', NULL),
(4, NULL, 'SYSTEM', NULL, '', NULL, NULL, 1, NULL, 'Platform Administrator Authentication Successful', 'Abhishek Chaudhary', 'Authentication', '157.119.83.28', 'SUCCESS', '2026-11-20 18:08:39', NULL),
(5, NULL, 'SYSTEM', NULL, '', NULL, NULL, 1, '1', 'Onboarded school: Shree Buddha Padma Secondary School (NP-01) & provisioned School Manager (shreebuddhapadma@gmail.com)', 'Abhishek Chaudhary', 'Schools', '157.119.83.28', 'Success', '2026-11-20 18:32:23', NULL),
(6, NULL, 'SYSTEM', NULL, '', NULL, NULL, 1, '3', 'Onboarded school: Abhishek Chaudhary (NP-02) & provisioned School Manager (kkumarch96@gmail.com / NP02/MGR/01)', 'Abhishek Chaudhary', 'Schools', '157.119.83.28', 'Success', '2026-11-20 19:22:40', NULL),
(7, NULL, 'SYSTEM', NULL, '', NULL, NULL, 1, NULL, 'Platform Administrator Authentication Successful', 'Abhishek Chaudhary', 'Authentication', '157.119.83.2', 'SUCCESS', '2026-11-27 18:03:37', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `login_id` varchar(190) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `role` varchar(50) DEFAULT 'Platform_Admin',
  `status` varchar(50) DEFAULT 'Active',
  `last_login_at` datetime DEFAULT NULL,
  `password_changed_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `name`, `login_id`, `email`, `password_hash`, `must_change_password`, `role`, `status`, `last_login_at`, `password_changed_at`, `created_at`, `updated_at`) VALUES
(1, 'Abhishek Chaudhary', 'admin@sanskaar.io', 'admin@sanskaar.io', '$2y$10$OGpcyIidJTOs7cyJypmqX.V2GV5X1Rhw9SCM3yHA5JRQYtWtNTFsa', 0, 'Platform_Admin', 'ACTIVE', '2026-11-27 18:03:37', '2026-11-19 01:22:12', '2026-10-11 00:57:25', '2026-11-27 18:03:37');

-- --------------------------------------------------------

--
-- Table structure for table `admin_backup_p0`
--

CREATE TABLE `admin_backup_p0` (
  `id` int(11) NOT NULL DEFAULT 0,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` varchar(50) DEFAULT 'Platform_Admin',
  `status` varchar(50) DEFAULT 'Active',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_name` varchar(150) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `assigned_date` varchar(50) DEFAULT '2083-08-15',
  `due_date` varchar(50) DEFAULT '2083-08-25',
  `max_marks` int(11) DEFAULT 25,
  `submissions_count` int(11) DEFAULT 38,
  `status` enum('Active','Graded','Closed') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assignment_submissions`
--

CREATE TABLE `assignment_submissions` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `original_filename` varchar(255) DEFAULT NULL,
  `submission_text` text DEFAULT NULL,
  `marks_obtained` decimal(5,2) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `status` enum('Pending','Submitted','Graded','Returned') DEFAULT 'Submitted',
  `submitted_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assignment_submissions_backup_p0`
--

CREATE TABLE `assignment_submissions_backup_p0` (
  `id` int(11) NOT NULL DEFAULT 0,
  `school_id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `submission_text` text DEFAULT NULL,
  `marks_obtained` decimal(5,2) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `status` enum('Pending','Submitted','Graded','Returned') DEFAULT 'Submitted',
  `submitted_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bank_accounts`
--

CREATE TABLE `bank_accounts` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `bank_name` varchar(150) NOT NULL,
  `account_name` varchar(150) NOT NULL,
  `account_number` varchar(100) NOT NULL,
  `branch` varchar(100) DEFAULT 'Maharajgunj Branch',
  `account_type` enum('Current','Escrow','Savings') DEFAULT 'Current',
  `opening_balance` decimal(12,2) DEFAULT 0.00,
  `current_balance` decimal(12,2) DEFAULT 0.00,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bank_transactions`
--

CREATE TABLE `bank_transactions` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `bank_account_id` int(11) NOT NULL,
  `transaction_type` enum('Deposit','Withdrawal','Transfer') NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `transaction_date` varchar(50) DEFAULT '2083-08-15',
  `reconciled` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `sort_order` smallint(6) DEFAULT NULL,
  `wing` varchar(100) DEFAULT 'Senior Wing',
  `numeric_order` int(11) DEFAULT 1,
  `room_no` varchar(50) DEFAULT 'Room 101',
  `tuition_fee` decimal(10,2) DEFAULT 18000.00,
  `status` enum('Active','Inactive') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `school_id`, `name`, `sort_order`, `wing`, `numeric_order`, `room_no`, `tuition_fee`, `status`) VALUES
(1, 3, 'Grade 9', NULL, 'Secondary Wing', 9, 'Room 401', 18000.00, 'Active'),
(2, 3, 'Grade 10', NULL, 'Secondary Wing', 10, 'Room 402', 18000.00, 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `exams`
--

CREATE TABLE `exams` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `term` varchar(50) DEFAULT 'First Terminal',
  `academic_year` varchar(50) DEFAULT '2083-84 BS',
  `start_date` varchar(50) DEFAULT '2083-07-28',
  `end_date` varchar(50) DEFAULT '2083-08-08',
  `total_marks` int(11) DEFAULT 100,
  `status` enum('Scheduled','Ongoing','Completed','Published') DEFAULT 'Published',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_marks`
--

CREATE TABLE `exam_marks` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `theory_marks` decimal(5,2) DEFAULT 0.00,
  `practical_marks` decimal(5,2) DEFAULT 0.00,
  `total_marks` decimal(5,2) DEFAULT 0.00,
  `grade` varchar(10) DEFAULT 'A+',
  `grade_point` decimal(3,2) DEFAULT 4.00,
  `remarks` varchar(255) DEFAULT 'Outstanding performance',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_marks`
--

INSERT INTO `exam_marks` (`id`, `school_id`, `exam_id`, `student_id`, `subject_id`, `theory_marks`, `practical_marks`, `total_marks`, `grade`, `grade_point`, `remarks`, `created_at`) VALUES
(1, 3, 1, 15, 1, 68.00, 24.00, 92.00, 'A+', 4.00, 'Good', '2026-11-20 19:59:54'),
(2, 3, 1, 14, 1, 68.00, 24.00, 92.00, 'A+', 4.00, 'Good', '2026-11-20 20:03:20');

-- --------------------------------------------------------

--
-- Table structure for table `fee_discounts`
--

CREATE TABLE `fee_discounts` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `student_name` varchar(150) NOT NULL,
  `class_name` varchar(100) DEFAULT 'Class 10 (SEE)',
  `discount_type` varchar(100) NOT NULL,
  `code` varchar(50) DEFAULT 'MERIT10',
  `percentage` decimal(5,2) DEFAULT 0.00,
  `amount` decimal(10,2) DEFAULT 0.00,
  `reason` varchar(255) DEFAULT 'Academic Excellence / Merit Scholarship',
  `approved_by` varchar(150) DEFAULT 'Dr. Ram Bahadur Thapa (Principal)',
  `status` enum('Active','Expired','Revoked') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fee_fines`
--

CREATE TABLE `fee_fines` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `student_name` varchar(150) NOT NULL,
  `invoice_no` varchar(50) DEFAULT NULL,
  `fine_reason` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `applied_date` varchar(50) DEFAULT '2083-08-25',
  `status` enum('Pending','Paid','Waived') DEFAULT 'Pending',
  `waived_by` varchar(150) DEFAULT NULL,
  `waiver_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fee_invoices`
--

CREATE TABLE `fee_invoices` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `invoice_no` varchar(50) NOT NULL,
  `receipt_no` varchar(50) DEFAULT NULL,
  `quarter` varchar(100) DEFAULT 'Quarter 2 (Shrawan - Ashwin 2083)',
  `quarter_term` varchar(100) DEFAULT 'Quarter 2 (Shrawan - Ashwin 2083)',
  `tuition_fee` decimal(10,2) DEFAULT 18000.00,
  `transport_fee` decimal(10,2) DEFAULT 4500.00,
  `lab_fee` decimal(10,2) DEFAULT 2000.00,
  `activity_fee` decimal(10,2) DEFAULT 1500.00,
  `total_amount` decimal(10,2) DEFAULT 26000.00,
  `discount` decimal(10,2) DEFAULT 0.00,
  `fine` decimal(10,2) DEFAULT 0.00,
  `net_payable` decimal(10,2) DEFAULT 26000.00,
  `paid_amount` decimal(10,2) DEFAULT 26000.00,
  `due_amount` decimal(10,2) DEFAULT 0.00,
  `payment_mode` varchar(50) DEFAULT 'eSewa Wallet (Digital Pay)',
  `transaction_id` varchar(100) DEFAULT NULL,
  `payment_date` varchar(50) DEFAULT '2026-08-15',
  `issue_date` varchar(50) DEFAULT '2026-08-15',
  `due_date` date DEFAULT NULL,
  `currency_code` char(3) NOT NULL DEFAULT 'NPR',
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `fine_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` enum('Paid','Partial','Overdue') DEFAULT 'Paid',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fee_invoice_items`
--

CREATE TABLE `fee_invoice_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `school_id` bigint(20) UNSIGNED NOT NULL,
  `invoice_id` bigint(20) UNSIGNED NOT NULL,
  `fee_head` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT 1.00,
  `unit_amount` decimal(14,2) NOT NULL,
  `line_amount` decimal(14,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fee_payments`
--

CREATE TABLE `fee_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `school_id` bigint(20) UNSIGNED NOT NULL,
  `invoice_id` bigint(20) UNSIGNED NOT NULL,
  `receipt_no` varchar(60) NOT NULL,
  `payment_date` datetime NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `currency_code` char(3) NOT NULL,
  `payment_method` varchar(40) NOT NULL,
  `transaction_ref` varchar(120) DEFAULT NULL,
  `received_by_accountant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('SUCCESS','PENDING','FAILED','REFUNDED') NOT NULL DEFAULT 'SUCCESS'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fee_structures`
--

CREATE TABLE `fee_structures` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `class_name` varchar(100) NOT NULL,
  `monthly_tuition` decimal(10,2) DEFAULT 0.00,
  `quarterly_tuition` decimal(10,2) DEFAULT 0.00,
  `lab_fee` decimal(10,2) DEFAULT 0.00,
  `computer_fee` decimal(10,2) DEFAULT 0.00,
  `exam_fee` decimal(10,2) DEFAULT 0.00,
  `sports_fee` decimal(10,2) DEFAULT 0.00,
  `total_quarterly` decimal(10,2) DEFAULT 0.00,
  `academic_session` varchar(50) DEFAULT '2083-84 BS',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `homework`
--

CREATE TABLE `homework` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `homework_code` varchar(50) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `class_name` varchar(100) DEFAULT 'Class 10-A (SEE)',
  `subject_name` varchar(150) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `teacher_name` varchar(150) NOT NULL,
  `assigned_date` varchar(50) DEFAULT '22 Bhadra 2083',
  `due_date` varchar(50) DEFAULT '26 Bhadra 2083',
  `total_students` int(11) DEFAULT 42,
  `submitted_count` int(11) DEFAULT 39,
  `pending_count` int(11) DEFAULT 3,
  `status` enum('Active','Evaluated','Archived') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lesson_plans`
--

CREATE TABLE `lesson_plans` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_name` varchar(150) NOT NULL,
  `chapter_no` varchar(50) DEFAULT 'Unit 3',
  `chapter_title` varchar(255) NOT NULL,
  `learning_objectives` text NOT NULL,
  `teaching_aids` varchar(255) DEFAULT 'Smart Board, CDC Textbook, GeoGebra Simulations',
  `evaluation_method` varchar(255) DEFAULT 'Oral Questions & Daily Practice Sheet',
  `duration_periods` int(11) DEFAULT 4,
  `status` enum('Draft','Submitted','Approved','Completed') DEFAULT 'Approved',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `managers`
--

CREATE TABLE `managers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `school_id` bigint(20) UNSIGNED NOT NULL,
  `employee_code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `login_id` varchar(190) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 1,
  `phone` varchar(30) DEFAULT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE','SUSPENDED','ON_LEAVE') NOT NULL DEFAULT 'ACTIVE',
  `joining_date` date DEFAULT NULL,
  `photo_path` varchar(500) DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `password_changed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `managers`
--

INSERT INTO `managers` (`id`, `school_id`, `employee_code`, `name`, `login_id`, `email`, `password_hash`, `must_change_password`, `phone`, `designation`, `status`, `joining_date`, `photo_path`, `last_login_at`, `password_changed_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'MGR-001', 'राजेश गुप्ता', 'shreebuddhapadma@gmail.com', 'shreebuddhapadma@gmail.com', '$2y$10$YT62PuoYbqVZRYxBU6ndOOTE4eNFXDvLeLvGfK2Feb5UnTuR31Lte', 1, '+977-76-560042', 'Institutional Principal & Manager', 'ACTIVE', '2026-11-20', NULL, '2026-11-20 18:48:02', '2026-11-20 18:33:32', '2026-11-20 18:32:23', '2026-11-20 18:48:02'),
(2, 3, 'NP02/MGR/01', 'Abhishek Chaudhary', 'kkumarch96@gmail.com', 'kkumarch96@gmail.com', '$2y$10$gAd/bejurkCE3Tz14f.mXuwExTj/qTQjWZQydeZElLDX3p/I5W0hW', 0, '+917379839937', 'Institutional Principal & Manager', 'ACTIVE', '2026-11-20', NULL, '2026-11-27 18:05:01', '2026-11-20 19:24:10', '2026-11-20 19:22:40', '2026-11-27 18:05:01');

-- --------------------------------------------------------

--
-- Table structure for table `parent_messages`
--

CREATE TABLE `parent_messages` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `parent_name` varchar(150) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `message_text` text NOT NULL,
  `status` enum('Sent','Failed','Pending') DEFAULT 'Sent',
  `sent_by` varchar(100) DEFAULT 'Principal',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `gateway` varchar(100) DEFAULT NULL,
  `payment_date` datetime DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Settled',
  `billing_period` varchar(50) DEFAULT NULL,
  `invoice_url` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `principals`
--

CREATE TABLE `principals` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `school_id` bigint(20) UNSIGNED NOT NULL,
  `employee_code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `login_id` varchar(190) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 1,
  `phone` varchar(30) DEFAULT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE','SUSPENDED','ON_LEAVE') NOT NULL DEFAULT 'ACTIVE',
  `joining_date` date DEFAULT NULL,
  `photo_path` varchar(500) DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `password_changed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `principals`
--

INSERT INTO `principals` (`id`, `school_id`, `employee_code`, `name`, `login_id`, `email`, `password_hash`, `must_change_password`, `phone`, `designation`, `status`, `joining_date`, `photo_path`, `last_login_at`, `password_changed_at`, `created_at`, `updated_at`) VALUES
(9908, 3, 'NP02/PRN/01', 'Abhishek Chaudhary P', 'luckysingh955416@gmail.com', 'luckysingh955416@gmail.com', '$2y$10$8TC.UbvqXr0UiJUKYEPaZuL.MQOqqaGkP5HZIaYvGT/i6GuCSq0Wi', 0, '9090909090', 'Principal', 'ACTIVE', '2026-11-20', NULL, '2026-11-20 20:27:59', '2026-11-20 20:30:50', '2026-11-20 20:23:45', '2026-11-20 20:31:30');

-- --------------------------------------------------------

--
-- Table structure for table `question_papers`
--

CREATE TABLE `question_papers` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_name` varchar(150) NOT NULL,
  `exam_name` varchar(150) DEFAULT 'Class Test / Model Exam',
  `full_marks` int(11) DEFAULT 75,
  `pass_marks` int(11) DEFAULT 27,
  `duration` varchar(50) DEFAULT '3 Hours (180 mins)',
  `specification_grid` varchar(255) DEFAULT 'CDC Nepal Grade 10 Specification Grid',
  `questions_json` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `schools`
--

CREATE TABLE `schools` (
  `id` int(11) NOT NULL,
  `school_code` varchar(100) NOT NULL,
  `name` varchar(255) NOT NULL,
  `nepali_name` varchar(255) DEFAULT NULL,
  `country_code` char(2) NOT NULL DEFAULT 'NP',
  `currency_code` char(3) NOT NULL DEFAULT 'NPR',
  `timezone` varchar(64) NOT NULL DEFAULT 'Asia/Kathmandu',
  `locale` varchar(16) NOT NULL DEFAULT 'en',
  `calendar_type` varchar(24) NOT NULL DEFAULT 'BIKRAM_SAMBAT',
  `education_board` varchar(100) DEFAULT 'NEB',
  `province` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `finance_contact` varchar(255) DEFAULT NULL,
  `finance_phone` varchar(50) DEFAULT NULL,
  `finance_email` varchar(255) DEFAULT NULL,
  `it_contact` varchar(255) DEFAULT NULL,
  `it_phone` varchar(50) DEFAULT NULL,
  `it_email` varchar(255) DEFAULT NULL,
  `student_count` int(11) DEFAULT 0,
  `teacher_count` int(11) DEFAULT 0,
  `plan_id` int(11) DEFAULT NULL,
  `plan_tier` varchar(100) DEFAULT NULL,
  `monthly_billing_npr` decimal(10,2) DEFAULT 0.00,
  `monthly_billing` decimal(10,2) DEFAULT 0.00,
  `joined_date` date DEFAULT NULL,
  `renewal_date` date DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Active',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `schools`
--

INSERT INTO `schools` (`id`, `school_code`, `name`, `nepali_name`, `country_code`, `currency_code`, `timezone`, `locale`, `calendar_type`, `education_board`, `province`, `city`, `address`, `contact_person`, `phone`, `email`, `finance_contact`, `finance_phone`, `finance_email`, `it_contact`, `it_phone`, `it_email`, `student_count`, `teacher_count`, `plan_id`, `plan_tier`, `monthly_billing_npr`, `monthly_billing`, `joined_date`, `renewal_date`, `status`, `created_at`, `updated_at`) VALUES
(1, 'NP-01', 'Shree Buddha Padma Secondary School', NULL, 'NP', 'NPR', 'Asia/Kathmandu', 'en', 'BIKRAM_SAMBAT', 'NEB', 'Lumbini Province', 'Kapilvastu', 'Ward-2, Taulihawa, Kapilvastu district, Province No. 5, Nepal - 32800', 'राजेश गुप्ता', '+977-76-560042', 'shreebuddhapadma@gmail.com', 'मनोज कुमार थारू', '9847275782', '', 'शिव धारी केवट', '9748842946', '', 1000, 13, 2, 'Professional', 35000.00, 35000.00, '2026-11-20', '2027-11-20', 'Active', '2026-11-20 18:32:23', '2026-11-20 18:32:23'),
(3, 'NP-02', 'Buddhaland Publiuc School', 'बुद्धालैंड पब्लिक स्कूल', 'NP', 'NPR', 'Asia/Kathmandu', 'en', 'BIKRAM_SAMBAT', 'NEB', 'Bagmati Province', 'Sidhart Nagar', 'Ganakul, Shohratgarh', 'Abhishek Chaudhary', '+917379839937', 'kkumarch96@gmail.com', '', '', '', '', '', '', 1000, 23, 1, 'Basic', 15002.01, 15002.01, '2026-11-20', '2027-11-20', 'Active', '2026-11-20 19:22:40', '2026-11-20 20:26:59');

-- --------------------------------------------------------

--
-- Table structure for table `schools_backup_p0`
--

CREATE TABLE `schools_backup_p0` (
  `id` int(11) NOT NULL DEFAULT 0,
  `school_code` varchar(100) NOT NULL,
  `name` varchar(255) NOT NULL,
  `province` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `finance_contact` varchar(255) DEFAULT NULL,
  `finance_phone` varchar(50) DEFAULT NULL,
  `finance_email` varchar(255) DEFAULT NULL,
  `it_contact` varchar(255) DEFAULT NULL,
  `it_phone` varchar(50) DEFAULT NULL,
  `it_email` varchar(255) DEFAULT NULL,
  `student_count` int(11) DEFAULT 0,
  `teacher_count` int(11) DEFAULT 0,
  `plan_id` int(11) DEFAULT NULL,
  `plan_tier` varchar(100) DEFAULT NULL,
  `monthly_billing_npr` decimal(10,2) DEFAULT 0.00,
  `monthly_billing` decimal(10,2) DEFAULT 0.00,
  `joined_date` date DEFAULT NULL,
  `renewal_date` date DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Active',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `school_activity_logs`
--

CREATE TABLE `school_activity_logs` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `actor_user` varchar(150) NOT NULL DEFAULT 'School Manager',
  `action_performed` varchar(255) NOT NULL,
  `module` varchar(100) NOT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `security_state` enum('SUCCESS','FAILED','WARNING') DEFAULT 'SUCCESS',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `school_activity_logs`
--

INSERT INTO `school_activity_logs` (`id`, `school_id`, `staff_id`, `actor_user`, `action_performed`, `module`, `ip_address`, `security_state`, `created_at`) VALUES
(1, 1, 1, 'राजेश गुप्ता', 'School Manager Login Successful', 'Authentication', '157.119.83.28', 'SUCCESS', '2026-11-20 18:33:16'),
(2, 1, 1, 'राजेश गुप्ता', 'School Manager completed initial password setup step', 'Security', '157.119.83.28', 'SUCCESS', '2026-11-20 18:33:32'),
(3, 1, 1, 'राजेश गुप्ता', 'Failed password change - Invalid current password', 'Security', '157.119.83.28', 'FAILED', '2026-11-20 18:36:10'),
(4, 1, 1, 'राजेश गुप्ता', 'School Manager Logged Out', 'Authentication', '157.119.83.28', 'SUCCESS', '2026-11-20 18:36:21'),
(5, 1, 1, 'राजेश गुप्ता', 'School Manager Login Successful', 'Authentication', '157.119.83.28', 'SUCCESS', '2026-11-20 18:36:32'),
(6, 0, 1, 'School Manager', 'Failed school manager login attempt under code: NP-001', 'Authentication', '157.119.83.28', 'FAILED', '2026-11-20 18:43:21'),
(7, 0, 1, 'School Manager', 'Failed school manager login attempt under code: NP-001', 'Authentication', '157.119.83.28', 'FAILED', '2026-11-20 18:43:31'),
(8, 0, 1, 'School Manager', 'Failed school manager login attempt under code: NP-001', 'Authentication', '157.119.83.28', 'FAILED', '2026-11-20 18:43:47'),
(9, 1, 1, 'राजेश गुप्ता', 'School Manager Login Successful', 'Authentication', '157.119.83.28', 'SUCCESS', '2026-11-20 18:44:30'),
(10, 1, 1, 'राजेश गुप्ता', 'School Manager Login Successful', 'Authentication', '157.119.83.28', 'SUCCESS', '2026-11-20 18:48:02'),
(11, 1, 1, 'राजेश गुप्ता', 'School Manager Logged Out', 'Authentication', '157.119.83.28', 'SUCCESS', '2026-11-20 19:23:23'),
(12, 3, 2, 'Abhishek Chaudhary', 'School Manager Login Successful', 'Authentication', '157.119.83.28', 'SUCCESS', '2026-11-20 19:23:53'),
(13, 3, 2, 'Abhishek Chaudhary', 'School Manager completed initial password setup step', 'Security', '157.119.83.28', 'SUCCESS', '2026-11-20 19:24:10'),
(14, 3, 2, 'Abhishek Chaudhary', 'School Manager \'Abhishek Chaudhary\' completed first-time profile verification & onboarding', 'Onboarding', '157.119.83.28', 'SUCCESS', '2026-11-20 19:24:22'),
(15, 3, 2, 'Abhishek Chaudhary', 'Updated School Settings & Policies', 'SETTINGS', '157.119.83.28', 'SUCCESS', '2026-11-20 19:33:32'),
(16, 3, 2, 'Abhishek Chaudhary', 'Added new class Grade 9', 'Academics', '157.119.83.28', 'SUCCESS', '2026-11-20 19:35:49'),
(17, 3, 2, 'Abhishek Chaudhary', 'Added new class Grade 10', 'Academics', '157.119.83.28', 'SUCCESS', '2026-11-20 19:36:18'),
(18, 3, 2, 'Abhishek Chaudhary', 'Added new section: Section A for Class #1', 'Academics', '157.119.83.28', 'SUCCESS', '2026-11-20 19:36:41'),
(19, 3, 2, 'Abhishek Chaudhary', 'Added new section: Section B for Class #1', 'Academics', '157.119.83.28', 'SUCCESS', '2026-11-20 19:36:57'),
(20, 3, 2, 'Abhishek Chaudhary', 'Added new section: Section A for Class #2', 'Academics', '157.119.83.28', 'SUCCESS', '2026-11-20 19:37:06'),
(21, 3, 2, 'Abhishek Chaudhary', 'Added curriculum subject: MTH-01 - Math', 'Academics', '157.119.83.28', 'SUCCESS', '2026-11-20 19:37:46'),
(22, 3, 2, 'Abhishek Chaudhary', 'Enrolled Abhishek Chaudhary (NP02-2083-001, Adm: ADM-2083-1001) | Type: New | Citizenship/ID: 86 | Disability: None | Caste: OBC | Father Occ: Agri | Mother Occ: Home | Temp Addr: House #2h, Mahrajgunj, Ward 2, Tauliyahwa, Lumbni, Lumbini Province | ', 'Admissions', '157.119.83.28', 'SUCCESS', '2026-11-20 19:49:55'),
(23, 3, 2, 'Abhishek Chaudhary', 'Enrolled Lucky Singh (NP02-2083-015, Adm: ADM-2083-1015) | Type: New | Citizenship/ID:  | Disability: None | Caste: OBC | Father Occ: Agri | Mother Occ:  | Temp Addr: House #2h, Tauliyahwa, Lumbni, Koshi Province | Reg No:  | Prev:  () | ECD: Not App', 'Admissions', '157.119.83.28', 'SUCCESS', '2026-11-20 19:58:38'),
(24, 3, 2, 'Abhishek Chaudhary', 'Enrolled new faculty member Lucky Singh (TCH-001)', 'People', '157.119.83.28', 'SUCCESS', '2026-11-20 20:06:39'),
(25, 3, 2, 'Abhishek Chaudhary', 'Added Principal: Abhishek Chaudhary P (NP02/PRN/01)', 'System', '157.119.83.28', 'SUCCESS', '2026-11-20 20:23:45'),
(26, 3, 2, 'Abhishek Chaudhary', 'Updated school profile details for Buddhaland Publiuc School', 'System', '157.119.83.28', 'SUCCESS', '2026-11-20 20:24:59'),
(27, 3, 2, 'Abhishek Chaudhary', 'Updated school profile details for Buddhaland Publiuc School', 'System', '157.119.83.28', 'SUCCESS', '2026-11-20 20:26:59'),
(28, 3, 9908, 'Abhishek Chaudhary P', 'Principal Login Successful', 'Authentication', '157.119.83.28', 'SUCCESS', '2026-11-20 20:27:59'),
(29, 3, 9908, 'Abhishek Chaudhary P', 'Principal completed initial password setup step', 'Security', '157.119.83.28', 'SUCCESS', '2026-11-20 20:30:50'),
(30, 3, 9908, 'Abhishek Chaudhary P', 'Principal \'Abhishek Chaudhary P\' completed first-time profile verification & onboarding', 'Onboarding', '157.119.83.28', 'SUCCESS', '2026-11-20 20:31:30'),
(31, 3, 9908, 'Abhishek Chaudhary P', 'Generated official report: EMIS Annual Student Census', 'Reports', '157.119.83.28', 'SUCCESS', '2026-11-20 20:34:27'),
(32, 3, 9908, 'Abhishek Chaudhary P', 'Generated official report: EMIS Annual Student Census', 'Reports', '157.119.83.28', 'SUCCESS', '2026-11-20 20:34:29'),
(33, 3, 9908, 'Abhishek Chaudhary P', 'Promoted 2 students from Class #1 to Class #2', 'Administration', '157.119.83.28', 'SUCCESS', '2026-11-20 20:37:36'),
(34, 3, 9908, 'Abhishek Chaudhary P', 'Promoted 0 students from Class #1 to Class #2', 'Administration', '157.119.83.28', 'SUCCESS', '2026-11-20 20:37:55'),
(35, 3, 9908, 'Abhishek Chaudhary P', 'Promoted 2 students from Class #2 to Class #1', 'Administration', '157.119.83.28', 'SUCCESS', '2026-11-20 20:38:03'),
(36, 3, 9908, 'Abhishek Chaudhary P', 'Promoted 2 candidates to Grade 10 with section validation', 'Administration', '157.119.83.28', 'SUCCESS', '2026-11-20 20:38:49'),
(37, 0, 1, 'School Manager', 'Failed school manager login attempt under code: NP-02', 'Authentication', '157.119.83.2', 'FAILED', '2026-11-27 18:04:56'),
(38, 3, 2, 'Abhishek Chaudhary', 'School Manager Login Successful', 'Authentication', '157.119.83.2', 'SUCCESS', '2026-11-27 18:05:01');

-- --------------------------------------------------------

--
-- Table structure for table `school_automation_rules`
--

CREATE TABLE `school_automation_rules` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `rule_name` varchar(255) NOT NULL,
  `trigger_event` varchar(150) NOT NULL,
  `action_type` varchar(150) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `last_run` varchar(50) DEFAULT 'Today at 10:15 AM',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `school_certificates`
--

CREATE TABLE `school_certificates` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `cert_no` varchar(50) NOT NULL,
  `cert_type` varchar(150) NOT NULL DEFAULT 'Character Certificate',
  `certificate_type` varchar(150) DEFAULT NULL,
  `purpose` varchar(255) DEFAULT NULL,
  `issue_date` varchar(50) DEFAULT '2083-08-15',
  `conduct` varchar(100) DEFAULT 'Good Moral Character',
  `remarks` varchar(255) DEFAULT 'Issued upon successful completion of academic session',
  `issued_by` varchar(150) DEFAULT 'Dr. Ram Bahadur Thapa (Principal)',
  `status` enum('Issued','Pending','Approved','Rejected','Revoked') DEFAULT 'Pending',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `school_documents`
--

CREATE TABLE `school_documents` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `category` varchar(100) DEFAULT 'Accreditation',
  `file_type` varchar(50) DEFAULT 'PDF Document',
  `file_size` varchar(50) DEFAULT '2.4 MB',
  `uploaded_by` varchar(150) DEFAULT 'School Administration',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `school_expenses`
--

CREATE TABLE `school_expenses` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `voucher_no` varchar(50) NOT NULL,
  `category` varchar(100) NOT NULL DEFAULT 'Utilities',
  `title` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT 'ConnectIPS / Bank Transfer',
  `expense_date` varchar(50) DEFAULT '2083-08-10',
  `paid_to` varchar(150) NOT NULL,
  `approved_by` varchar(150) DEFAULT 'School Manager',
  `status` enum('Approved','Pending','Rejected') DEFAULT 'Approved',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `school_income`
--

CREATE TABLE `school_income` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `receipt_no` varchar(50) NOT NULL,
  `source_head` varchar(100) NOT NULL,
  `title` varchar(255) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_mode` varchar(50) DEFAULT 'Cash',
  `income_date` varchar(50) DEFAULT '2083-08-15',
  `received_from` varchar(150) NOT NULL,
  `remarks` text DEFAULT NULL,
  `recorded_by` varchar(150) DEFAULT 'Chief Accountant',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `school_notices`
--

CREATE TABLE `school_notices` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `notice_code` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `category` varchar(100) DEFAULT 'Academic / Exam',
  `audience` varchar(100) DEFAULT 'Students & Parents',
  `published_date` varchar(50) DEFAULT '20 Bhadra 2083',
  `author` varchar(100) DEFAULT 'School Administration',
  `content` text DEFAULT NULL,
  `views` int(11) DEFAULT 1420,
  `status` enum('Active','Urgent','Archived') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `school_settings`
--

CREATE TABLE `school_settings` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `academic_calendar` varchar(100) DEFAULT 'Bikram Sambat (B.S.) / वि.सं.',
  `currency` varchar(50) DEFAULT 'NPR (रू) - Nepalese Rupee',
  `default_language` varchar(50) DEFAULT 'English (Nepal)',
  `timezone` varchar(100) DEFAULT 'Asia/Kathmandu (NPT GMT+5:45)',
  `neb_attendance_threshold` int(11) DEFAULT 75,
  `absence_sms_cutoff_time` varchar(20) DEFAULT '10:15',
  `send_fee_sms` tinyint(1) DEFAULT 1,
  `enable_biometric_sync` tinyint(1) DEFAULT 1,
  `flag_chronic_absentee` tinyint(1) DEFAULT 1,
  `fee_receipt_prefix` varchar(50) DEFAULT 'KVSS-2083-REC-',
  `next_receipt_sequence` int(11) DEFAULT 1084,
  `admission_id_format` varchar(100) DEFAULT 'KVSS-2083-[0-9]{4}',
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `academic_year_label` varchar(40) DEFAULT NULL,
  `academic_year_start` date DEFAULT NULL,
  `academic_year_end` date DEFAULT NULL,
  `calendar_type` varchar(24) NOT NULL DEFAULT 'BIKRAM_SAMBAT',
  `currency_code` char(3) NOT NULL DEFAULT 'NPR',
  `language_code` varchar(16) NOT NULL DEFAULT 'en',
  `grading_profile` varchar(80) DEFAULT 'NEB_LETTER_GRADING_2082'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `school_settings`
--

INSERT INTO `school_settings` (`id`, `school_id`, `academic_calendar`, `currency`, `default_language`, `timezone`, `neb_attendance_threshold`, `absence_sms_cutoff_time`, `send_fee_sms`, `enable_biometric_sync`, `flag_chronic_absentee`, `fee_receipt_prefix`, `next_receipt_sequence`, `admission_id_format`, `updated_at`, `academic_year_label`, `academic_year_start`, `academic_year_end`, `calendar_type`, `currency_code`, `language_code`, `grading_profile`) VALUES
(1, 1, 'Bikram Sambat (B.S.) / वि.सं.', 'NPR (रू) - Nepalese Rupee', 'English (Nepal)', 'Asia/Kathmandu (NPT GMT+5:45)', 75, '10:15', 1, 1, 1, 'NP-01-REC-', 1001, 'NP-01-[0-9]{4}', '2026-11-20 18:32:23', NULL, NULL, NULL, 'BIKRAM_SAMBAT', 'NPR', 'en', 'NEB_LETTER_GRADING_2082'),
(2, 3, 'Bikram Sambat (B.S.) / वि.सं.', 'NPR (रू) - Nepalese Rupee', 'English (Nepal)', 'Asia/Kathmandu (NPT GMT+5:45)', 75, '10:15', 1, 1, 1, 'NP02/REC-', 1001, 'NP-02-[0-9]{4}', '2026-11-20 19:33:32', NULL, NULL, NULL, 'BIKRAM_SAMBAT', 'NPR', 'en', 'NEB_LETTER_GRADING_2082');

-- --------------------------------------------------------

--
-- Table structure for table `school_sms_logs`
--

CREATE TABLE `school_sms_logs` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `recipient_phone` varchar(50) NOT NULL,
  `recipient_name` varchar(150) NOT NULL,
  `message_text` text NOT NULL,
  `sms_gateway` varchar(50) DEFAULT 'Sparrow SMS Nepal',
  `sent_by_role` varchar(50) DEFAULT 'School Manager',
  `sender_name` varchar(150) DEFAULT NULL,
  `status` enum('Delivered','Sent','Failed') DEFAULT 'Delivered',
  `sent_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sections`
--

CREATE TABLE `sections` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `capacity` int(11) DEFAULT 45,
  `class_teacher_id` int(11) DEFAULT NULL,
  `room_no` varchar(50) DEFAULT 'Room 401',
  `status` enum('Active','Inactive') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sections`
--

INSERT INTO `sections` (`id`, `school_id`, `class_id`, `name`, `capacity`, `class_teacher_id`, `room_no`, `status`) VALUES
(1, 3, 1, 'Section A', 45, NULL, 'Room 401', 'Active'),
(2, 3, 1, 'Section B', 45, NULL, 'Room 402', 'Active'),
(3, 3, 2, 'Section A', 45, NULL, 'Room 403', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `school_id` bigint(20) UNSIGNED NOT NULL,
  `employee_code` varchar(50) NOT NULL,
  `staff_type` enum('STAFF','CLERK') NOT NULL,
  `name` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `qualification` varchar(255) DEFAULT NULL,
  `joining_date` date DEFAULT NULL,
  `salary_amount` decimal(12,2) DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE','ON_LEAVE','RESIGNED') NOT NULL DEFAULT 'ACTIVE',
  `photo_path` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staff_attendance`
--

CREATE TABLE `staff_attendance` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `check_in` varchar(20) DEFAULT '09:28 AM',
  `check_out` varchar(20) DEFAULT '04:32 PM',
  `status` enum('Present','Late','Half_Day','Absent','On_Leave') DEFAULT 'Present',
  `remarks` varchar(255) DEFAULT 'Biometric terminal Maharajgunj Main Gate',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staff_leave_applications`
--

CREATE TABLE `staff_leave_applications` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `leave_type` enum('Casual Leave','Sick Leave','Festival Leave','Maternity/Paternity','Duty Leave') DEFAULT 'Casual Leave',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `days_count` int(11) DEFAULT 1,
  `reason` text NOT NULL,
  `substitute_teacher_id` int(11) DEFAULT NULL,
  `substitute_notes` varchar(255) DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `approved_by` varchar(150) DEFAULT NULL,
  `applied_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staff_members`
--

CREATE TABLE `staff_members` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `staff_code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `nepali_name` varchar(150) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `phone` varchar(50) DEFAULT NULL,
  `role` enum('School_Manager','Principal','Teacher','Accountant','Staff','Clerk') NOT NULL DEFAULT 'Teacher',
  `designation` varchar(100) DEFAULT 'Senior Faculty',
  `department` varchar(100) DEFAULT 'General Academics',
  `qualification` varchar(255) DEFAULT 'M.Ed. / Master Degree',
  `experience` varchar(50) DEFAULT '5 Years',
  `salary` decimal(10,2) DEFAULT 45000.00,
  `attendance_rate` varchar(20) DEFAULT '98.0%',
  `status` enum('Active','On_Leave','Resigned','Inactive') DEFAULT 'Active',
  `joining_date` varchar(50) DEFAULT '2075-04-01 BS',
  `photo` varchar(255) DEFAULT 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff_members`
--

INSERT INTO `staff_members` (`id`, `school_id`, `staff_code`, `name`, `nepali_name`, `email`, `password_hash`, `must_change_password`, `phone`, `role`, `designation`, `department`, `qualification`, `experience`, `salary`, `attendance_rate`, `status`, `joining_date`, `photo`, `created_at`) VALUES
(1, 1, 'MGR-001', 'राजेश गुप्ता', NULL, 'shreebuddhapadma@gmail.com', '$2y$10$YT62PuoYbqVZRYxBU6ndOOTE4eNFXDvLeLvGfK2Feb5UnTuR31Lte', 1, '+977-76-560042', 'School_Manager', 'Institutional Principal & Manager', 'Administration', 'M.Ed. / Master Degree', '5 Years', 75000.00, '98.0%', 'Active', '2075-04-01 BS', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150', '2026-11-20 18:32:23'),
(2, 3, 'NP02/MGR/01', 'Abhishek Chaudhary', NULL, 'kkumarch96@gmail.com', '$2y$10$gAd/bejurkCE3Tz14f.mXuwExTj/qTQjWZQydeZElLDX3p/I5W0hW', 0, '+917379839937', 'School_Manager', 'Institutional Principal & Manager', 'Administration', 'M.Ed. / Master Degree', '5 Years', 75000.00, '98.0%', 'Active', '2075-04-01 BS', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150', '2026-11-20 19:22:40'),
(3, 3, 'TCH-001', 'Lucky Singh', NULL, 'luckysingh955416@gmail.com', '$2y$10$5Ca8cW6qdodpoOpLLg1j6O0Ayw/lbq.oLdbEWYi.qL9e2oxS7mpLK', 1, '8917738295', 'Teacher', 'Senior Faculty', 'Science', 'M.Sc. / B.Ed. (TU)', '5 Years', 75000.00, '98.0%', 'Active', '2075-04-01 BS', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150', '2026-11-20 20:06:39');

-- --------------------------------------------------------

--
-- Table structure for table `staff_members_backup_p0`
--

CREATE TABLE `staff_members_backup_p0` (
  `id` int(11) NOT NULL DEFAULT 0,
  `school_id` int(11) NOT NULL,
  `staff_code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `nepali_name` varchar(150) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `role` enum('School_Manager','Principal','Teacher','Accountant','Staff','Clerk') NOT NULL DEFAULT 'Teacher',
  `designation` varchar(100) DEFAULT 'Senior Faculty',
  `department` varchar(100) DEFAULT 'General Academics',
  `qualification` varchar(255) DEFAULT 'M.Ed. / Master Degree',
  `experience` varchar(50) DEFAULT '5 Years',
  `salary` decimal(10,2) DEFAULT 45000.00,
  `attendance_rate` varchar(20) DEFAULT '98.0%',
  `status` enum('Active','On_Leave','Resigned','Inactive') DEFAULT 'Active',
  `joining_date` varchar(50) DEFAULT '2075-04-01 BS',
  `photo` varchar(255) DEFAULT 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staff_salaries`
--

CREATE TABLE `staff_salaries` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `salary_month` varchar(50) NOT NULL,
  `basic_salary` decimal(10,2) NOT NULL,
  `allowance` decimal(10,2) DEFAULT 0.00,
  `deduction` decimal(10,2) DEFAULT 0.00,
  `net_salary` decimal(10,2) NOT NULL,
  `status` enum('Pending','Submitted','Approved','Paid','Rejected','Processing') NOT NULL DEFAULT 'Pending',
  `approved_by` varchar(150) DEFAULT NULL,
  `approval_date` datetime DEFAULT NULL,
  `rejection_reason` varchar(255) DEFAULT NULL,
  `paid_date` varchar(50) DEFAULT '2083-08-01',
  `payment_method` varchar(100) DEFAULT 'Direct Nabil Bank Transfer',
  `transaction_ref` varchar(100) DEFAULT 'NABIL/SAL/2083-08/109',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_code` varchar(50) NOT NULL,
  `roll_no` varchar(20) NOT NULL,
  `name` varchar(150) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `date_of_birth_local` varchar(32) DEFAULT NULL,
  `nepali_name` varchar(150) DEFAULT NULL,
  `gender` enum('Male','Female','Other') DEFAULT 'Male',
  `class_id` int(11) NOT NULL,
  `section_id` int(11) DEFAULT NULL,
  `admission_date` date DEFAULT NULL,
  `academic_year_id` bigint(20) UNSIGNED DEFAULT NULL,
  `class_name` varchar(100) DEFAULT 'Class 10 (SEE)',
  `section_name` varchar(50) DEFAULT 'A',
  `previous_school` varchar(200) DEFAULT NULL,
  `previous_class` varchar(100) DEFAULT NULL,
  `ecd_type` varchar(80) DEFAULT 'Not Applicable',
  `scholarship_info` varchar(150) DEFAULT NULL,
  `documents_verified` text DEFAULT NULL,
  `document_remarks` text DEFAULT NULL,
  `admission_no` varchar(50) NOT NULL,
  `registration_no` varchar(100) DEFAULT NULL,
  `admission_year` varchar(50) DEFAULT '2079 BS',
  `dob_bs` varchar(50) DEFAULT '2067-04-15 BS',
  `dob_ad` varchar(50) DEFAULT '2010-07-30',
  `blood_group` varchar(10) DEFAULT 'B+',
  `disability_status` varchar(100) DEFAULT 'None',
  `caste_ethnicity` varchar(100) DEFAULT NULL,
  `nationality` varchar(80) DEFAULT 'Nepali',
  `citizenship_no` varchar(100) DEFAULT NULL,
  `house` varchar(50) DEFAULT 'Sagarmatha',
  `father_name` varchar(150) DEFAULT NULL,
  `father_phone` varchar(30) DEFAULT NULL,
  `father_occupation` varchar(120) DEFAULT NULL,
  `mother_name` varchar(150) DEFAULT NULL,
  `mother_phone` varchar(30) DEFAULT NULL,
  `mother_occupation` varchar(120) DEFAULT NULL,
  `guardian_name` varchar(150) DEFAULT NULL,
  `guardian_relation` varchar(60) DEFAULT NULL,
  `parent_phone` varchar(50) DEFAULT '+977 9851034567',
  `guardian_phone` varchar(50) DEFAULT NULL,
  `guardian_email` varchar(190) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `address` varchar(255) DEFAULT 'Maharajgunj-3, Kathmandu',
  `temp_address` varchar(255) DEFAULT NULL,
  `login_id` varchar(190) DEFAULT NULL,
  `transport_route` varchar(150) DEFAULT 'Bus Route #02',
  `attendance_rate` decimal(5,2) DEFAULT 96.80,
  `fee_status` enum('Paid','Partial','Overdue') DEFAULT 'Paid',
  `fee_category` varchar(50) DEFAULT 'Regular',
  `fee_due` decimal(10,2) DEFAULT 0.00,
  `gpa` varchar(20) DEFAULT '3.92',
  `neb_symbol_no` varchar(50) DEFAULT '27014001A',
  `status` enum('Active','Graduated','Suspended','Transferred','Inactive') DEFAULT 'Active',
  `photo_path` varchar(500) DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `password_changed_at` datetime DEFAULT NULL,
  `photo` varchar(255) DEFAULT 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=150',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `school_id`, `student_code`, `roll_no`, `name`, `first_name`, `middle_name`, `last_name`, `date_of_birth`, `date_of_birth_local`, `nepali_name`, `gender`, `class_id`, `section_id`, `admission_date`, `academic_year_id`, `class_name`, `section_name`, `previous_school`, `previous_class`, `ecd_type`, `scholarship_info`, `documents_verified`, `document_remarks`, `admission_no`, `registration_no`, `admission_year`, `dob_bs`, `dob_ad`, `blood_group`, `disability_status`, `caste_ethnicity`, `nationality`, `citizenship_no`, `house`, `father_name`, `father_phone`, `father_occupation`, `mother_name`, `mother_phone`, `mother_occupation`, `guardian_name`, `guardian_relation`, `parent_phone`, `guardian_phone`, `guardian_email`, `email`, `password_hash`, `must_change_password`, `address`, `temp_address`, `login_id`, `transport_route`, `attendance_rate`, `fee_status`, `fee_category`, `fee_due`, `gpa`, `neb_symbol_no`, `status`, `photo_path`, `last_login_at`, `password_changed_at`, `photo`, `created_at`, `updated_at`) VALUES
(14, 3, 'NP02-2083-001', '01', 'Abhishek Chaudhary', NULL, NULL, NULL, '2004-03-29', '2078-07-23', 'अभिषेक चौधरी', 'Male', 2, 3, '2026-11-20', NULL, 'Grade 10', 'Section A', NULL, NULL, 'Not Applicable', NULL, NULL, NULL, 'ADM-2083-1001', NULL, '2083-84 BS', '2078-07-23', '2004-03-29', 'A+', 'None', NULL, 'Nepali', NULL, 'Annapurna', 'Raj Kumar', '9898789656', NULL, 'Munni', '7887675687', NULL, 'Raj Kumar', '', '9999999999', '9999999999', NULL, 'luckysingh955416@gmail.com', '$2y$10$djLnHsCDGblYpgmf8zYame.M7GWPr8ge69GBNnEFsD6sqcuwSpuiq', 1, 'House #2h, Mahrajgunj, Ward 2, Tauliyahwa, Lumbni, Lumbini Province', NULL, 'NP02-2083-001', 'Self / Walk', 100.00, 'Paid', 'Regular', 0.00, '4.00', '27014001A', 'Active', 'uploads/students/stu_3_1795204195_bd4c88.jpg', NULL, NULL, 'uploads/students/stu_3_1795204195_bd4c88.jpg', '2026-11-20 19:49:55', '2026-11-20 20:38:49'),
(15, 3, 'NP02-2083-015', '02', 'Lucky Singh', NULL, NULL, NULL, '2026-10-29', '2078-07-23', 'Lucky Singh', 'Male', 2, 3, '2026-11-20', NULL, 'Grade 10', 'Section A', NULL, NULL, 'Not Applicable', NULL, NULL, NULL, 'ADM-2083-1015', NULL, '2083-84 BS', '2078-07-23', '2026-10-29', 'A+', 'None', NULL, 'Nepali', NULL, 'Sagarmatha', 'Lucky Singh', '9898789656', NULL, 'Lucky Singh', '', NULL, 'Lucky Singh', '', '9999999999', '9999999999', NULL, 'luckysingh955416@gmail.com', '$2y$10$wAB6Rw.KcKiX6.id.dM6N.h0D0OGSej1LKIt7.vNC8NpRpbKzywQi', 1, 'House #2h, Tauliyahwa, Lumbni, Koshi Province', NULL, 'NP02-2083-015', 'Self / Walk', 100.00, 'Paid', 'Regular', 0.00, '4.00', '27014015A', 'Active', NULL, NULL, NULL, 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=150', '2026-11-20 19:58:38', '2026-11-20 20:38:49');

-- --------------------------------------------------------

--
-- Table structure for table `students_backup_p0`
--

CREATE TABLE `students_backup_p0` (
  `id` int(11) NOT NULL DEFAULT 0,
  `school_id` int(11) NOT NULL,
  `student_code` varchar(50) NOT NULL,
  `roll_no` varchar(20) NOT NULL,
  `name` varchar(150) NOT NULL,
  `nepali_name` varchar(150) DEFAULT NULL,
  `gender` enum('Male','Female','Other') DEFAULT 'Male',
  `class_id` int(11) NOT NULL,
  `section_id` int(11) DEFAULT NULL,
  `class_name` varchar(100) DEFAULT 'Class 10 (SEE)',
  `section_name` varchar(50) DEFAULT 'A',
  `admission_no` varchar(50) NOT NULL,
  `admission_year` varchar(50) DEFAULT '2079 BS',
  `dob_bs` varchar(50) DEFAULT '2067-04-15 BS',
  `dob_ad` varchar(50) DEFAULT '2010-07-30',
  `blood_group` varchar(10) DEFAULT 'B+',
  `house` varchar(50) DEFAULT 'Sagarmatha',
  `father_name` varchar(150) DEFAULT NULL,
  `mother_name` varchar(150) DEFAULT NULL,
  `guardian_name` varchar(150) DEFAULT NULL,
  `parent_phone` varchar(50) DEFAULT '+977 9851034567',
  `guardian_phone` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT 'Maharajgunj-3, Kathmandu',
  `transport_route` varchar(150) DEFAULT 'Bus Route #02',
  `attendance_rate` decimal(5,2) DEFAULT 96.80,
  `fee_status` enum('Paid','Partial','Overdue') DEFAULT 'Paid',
  `fee_category` varchar(50) DEFAULT 'Regular',
  `fee_due` decimal(10,2) DEFAULT 0.00,
  `gpa` varchar(20) DEFAULT '3.92',
  `neb_symbol_no` varchar(50) DEFAULT '27014001A',
  `status` enum('Active','Graduated','Suspended','Transferred','Inactive') DEFAULT 'Active',
  `photo` varchar(255) DEFAULT 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=150',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_attendance`
--

CREATE TABLE `student_attendance` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `attendance_date_bs` varchar(50) DEFAULT '2083-08-15',
  `status` enum('Present','Absent','Late','Leave') NOT NULL DEFAULT 'Present',
  `sms_sent` tinyint(1) DEFAULT 1,
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_certificates`
--

CREATE TABLE `student_certificates` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `certificate_type` varchar(100) NOT NULL,
  `certificate_no` varchar(100) NOT NULL,
  `issue_date` varchar(50) NOT NULL,
  `conduct` varchar(100) DEFAULT 'Good Moral Character',
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_certificates`
--

INSERT INTO `student_certificates` (`id`, `school_id`, `student_id`, `certificate_type`, `certificate_no`, `issue_date`, `conduct`, `remarks`, `created_at`) VALUES
(1, 3, 14, 'Character Certificate', 'CC-2083-0014', '2083-08-15 BS', 'Good Moral Character', NULL, '2026-11-20 20:32:53'),
(2, 3, 14, 'Character Certificate', 'CC-2083-0014', '2083-08-15 BS', 'Good Moral Character', NULL, '2026-11-20 20:38:24');

-- --------------------------------------------------------

--
-- Table structure for table `student_homework_status`
--

CREATE TABLE `student_homework_status` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `homework_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `is_completed` tinyint(1) DEFAULT 1,
  `completed_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_leave_applications`
--

CREATE TABLE `student_leave_applications` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `leave_type` enum('Sick Leave','Family Emergency','Festival / Cultural','Medical Appointment','Other') DEFAULT 'Sick Leave',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `days_count` int(11) DEFAULT 1,
  `reason` text NOT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `reviewed_by` varchar(150) DEFAULT NULL,
  `applied_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `study_materials`
--

CREATE TABLE `study_materials` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_name` varchar(150) NOT NULL,
  `title` varchar(255) NOT NULL,
  `file_type` varchar(50) DEFAULT 'PDF Document',
  `file_size` varchar(50) DEFAULT '4.2 MB',
  `downloads` int(11) DEFAULT 184,
  `uploaded_by` varchar(150) DEFAULT 'Mrs. Sunita Shrestha',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `nepali_name` varchar(150) DEFAULT NULL,
  `credit_hours` decimal(4,1) DEFAULT 4.0,
  `numeric_order` int(11) DEFAULT 1,
  `theory_cutoff` int(11) DEFAULT 27,
  `theory_full_marks` int(11) DEFAULT 75,
  `practical_full_marks` int(11) DEFAULT 25,
  `is_optional` tinyint(1) DEFAULT 0,
  `status` enum('Active','Inactive') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `school_id`, `class_id`, `subject_code`, `name`, `nepali_name`, `credit_hours`, `numeric_order`, `theory_cutoff`, `theory_full_marks`, `practical_full_marks`, `is_optional`, `status`) VALUES
(1, 3, 1, 'MTH-01', 'Math', 'गणित', 4.0, 1, 27, 75, 25, 0, 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `billing_cycle` enum('Monthly','Quarterly','Yearly') DEFAULT 'Monthly',
  `billing_mode` varchar(100) DEFAULT 'Monthly Advance',
  `price_npr` decimal(10,2) NOT NULL DEFAULT 0.00,
  `start_date` date NOT NULL,
  `current_period_start` date NOT NULL,
  `current_period_end` date NOT NULL,
  `renewal_date` date NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `trial_ends_at` date DEFAULT NULL,
  `status` enum('Active','Trial','Suspended','Cancelled','Expired') DEFAULT 'Active',
  `payment_status` enum('Paid','Pending','Overdue','Waived') DEFAULT 'Paid',
  `payment_reference` varchar(100) DEFAULT NULL,
  `auto_debit` tinyint(1) DEFAULT 1,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscription_plans`
--

CREATE TABLE `subscription_plans` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `price_npr` decimal(10,2) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `max_students` int(11) DEFAULT NULL,
  `features` text DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Active',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscription_plans`
--

INSERT INTO `subscription_plans` (`id`, `name`, `price_npr`, `description`, `max_students`, `features`, `status`, `created_at`) VALUES
(1, 'Basic', 15002.01, 'Core ERP operations with basic fee management and student data.', 400, 'Student Admissions & Bio Data\r\nDaily Roll Call Attendance\r\nOffline Fee Receipts (NPR)\r\nBasic Terminal Report Cards', 'Active', '2026-10-11 00:58:30'),
(2, 'Professional', 35000.00, 'Comprehensive operations with online fees, NEB grading, and automated parent SMS.', 1200, 'Everything in Basic Plan\neSewa & Khalti Online Fee Gateway\nNEB-Compliant SEE Grade Sheets & GPA\n10,000 Bulk Nepal SMS Credits / month\nMobile Student & Parent Web App', 'Active', '2026-10-11 00:58:30'),
(3, 'Enterprise', 65000.00, 'Full AI features, biometric device sync, multi-branch support, and 24/7 dedicated engineer.', NULL, 'Everything in Professional Plan\nAI Question Paper & Worksheet Studio\nBiometric Hardware Live Sync API\nConnectIPS Direct Interbank Clearing\nUnlimited SMS & WhatsApp Notifications\nCustom Domain & Dedicated Database', 'Active', '2026-10-11 00:58:30');

-- --------------------------------------------------------

--
-- Table structure for table `support_tickets`
--

CREATE TABLE `support_tickets` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `ticket_number` varchar(100) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `priority` varchar(50) DEFAULT 'Normal',
  `status` varchar(50) DEFAULT 'Open',
  `reported_by` varchar(255) DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_ticket_replies`
--

CREATE TABLE `support_ticket_replies` (
  `id` int(11) NOT NULL,
  `ticket_id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `sender_name` varchar(255) NOT NULL,
  `sender_role` varchar(50) DEFAULT 'Support Admin',
  `message` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `category`, `description`, `created_at`) VALUES
(1, 'currency', 'Nepalese Rupee (रू / NPR)', 'Localization', 'Standard Currency', '2026-10-11 00:58:07'),
(2, 'timezone', 'Asia/Kathmandu', 'Localization', 'Timezone', '2026-10-11 00:58:07'),
(3, 'esewa_merchant_code', '0', 'Payments', 'eSewa Merchant Code', '2026-10-11 00:58:07'),
(4, 'khalti_secret_key', '0', 'Payments', 'Khalti Secret Key', '2026-10-11 00:58:07'),
(5, 'sparrow_sms_key', '0', 'SMS', 'Sparrow SMS API Key', '2026-10-11 00:58:07'),
(6, 'enforce_2fa', '1', 'Security', 'Enforce Two-Factor Auth for all Principals', '2026-10-11 00:58:07'),
(7, 'audit_log_fee_deletions', '1', 'Security', 'Mandatory Audit Log for Student Fee Deletions', '2026-10-11 00:58:07'),
(10, 'academic_calendar', 'ad_only', NULL, NULL, '2026-10-11 01:42:27'),
(11, 'ui_language', 'en_np', NULL, NULL, '2026-10-11 01:42:27'),
(17, 'auto_daily_snapshot', '1', NULL, NULL, '2026-10-11 01:42:27');

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `school_id` bigint(20) UNSIGNED NOT NULL,
  `employee_code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `login_id` varchar(190) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 1,
  `phone` varchar(30) DEFAULT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `qualification` varchar(255) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `experience_years` decimal(4,1) DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE','SUSPENDED','ON_LEAVE') NOT NULL DEFAULT 'ACTIVE',
  `joining_date` date DEFAULT NULL,
  `photo_path` varchar(500) DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `password_changed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`id`, `school_id`, `employee_code`, `name`, `login_id`, `email`, `password_hash`, `must_change_password`, `phone`, `designation`, `qualification`, `department`, `experience_years`, `status`, `joining_date`, `photo_path`, `last_login_at`, `password_changed_at`, `created_at`, `updated_at`) VALUES
(15, 3, 'TCH-001', 'Lucky Singh', 'luckysingh955416@gmail.com', 'luckysingh955416@gmail.com', '$2y$10$5Ca8cW6qdodpoOpLLg1j6O0Ayw/lbq.oLdbEWYi.qL9e2oxS7mpLK', 1, '8917738295', 'Senior Faculty', 'M.Sc. / B.Ed. (TU)', 'Science', 5.0, 'ACTIVE', '2026-11-20', NULL, NULL, NULL, '2026-11-20 20:06:39', '2026-11-20 20:06:39');

-- --------------------------------------------------------

--
-- Table structure for table `teacher_allocations`
--

CREATE TABLE `teacher_allocations` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `subject_name` varchar(150) NOT NULL,
  `is_class_teacher` tinyint(1) DEFAULT 0,
  `academic_year` varchar(50) DEFAULT '2083-84 BS',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `timetables`
--

CREATE TABLE `timetables` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `day_of_week` enum('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday') NOT NULL,
  `period_no` int(11) NOT NULL,
  `period_time` varchar(50) NOT NULL,
  `subject_name` varchar(150) NOT NULL,
  `teacher_name` varchar(150) NOT NULL,
  `room_no` varchar(50) DEFAULT 'Room 401',
  `tag` varchar(50) DEFAULT 'general',
  `status` enum('Active','Inactive') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `timetables`
--

INSERT INTO `timetables` (`id`, `school_id`, `class_id`, `section_id`, `day_of_week`, `period_no`, `period_time`, `subject_name`, `teacher_name`, `room_no`, `tag`, `status`) VALUES
(1, 3, 1, 1, 'Sunday', 1, '10:00 - 10:45 AM', 'jh', 'jh', 'Room 401', 'general', 'Active'),
(2, 3, 1, 1, 'Monday', 2, '10:00 - 10:45 AM', 'jh', 'jh', 'Room 401', 'general', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` varchar(50) NOT NULL COMMENT 'Super Admin, Support, Principal, Accountant, Teacher, Student',
  `organization` varchar(255) DEFAULT NULL COMMENT 'Name of the school or platform team',
  `two_factor_enabled` tinyint(1) DEFAULT 0,
  `last_active_at` timestamp NULL DEFAULT NULL,
  `status` enum('Active','Inactive','Suspended') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `worksheets`
--

CREATE TABLE `worksheets` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_name` varchar(150) NOT NULL,
  `topic` varchar(255) NOT NULL,
  `difficulty` enum('Standard','Advanced','Remedial') DEFAULT 'Standard',
  `total_items` int(11) DEFAULT 15,
  `content` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accountants`
--
ALTER TABLE `accountants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_accountants_school_id` (`school_id`,`id`),
  ADD UNIQUE KEY `uq_accountants_code` (`school_id`,`employee_code`),
  ADD UNIQUE KEY `uq_accountants_login` (`school_id`,`login_id`),
  ADD UNIQUE KEY `uq_accountants_email` (`school_id`,`email`);

--
-- Indexes for table `accounting_vouchers`
--
ALTER TABLE `accounting_vouchers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `voucher_no` (`voucher_no`),
  ADD KEY `idx_school_vch` (`school_id`,`voucher_type`);

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_activity_logs_admin` (`admin_id`);

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `uq_admin_login` (`login_id`);

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_assign` (`school_id`,`class_id`);

--
-- Indexes for table `assignment_submissions`
--
ALTER TABLE `assignment_submissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_assign_student` (`school_id`,`assignment_id`,`student_id`),
  ADD KEY `idx_sub_student` (`school_id`,`student_id`);

--
-- Indexes for table `bank_accounts`
--
ALTER TABLE `bank_accounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_bank` (`school_id`);

--
-- Indexes for table `bank_transactions`
--
ALTER TABLE `bank_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_btxn` (`school_id`,`bank_account_id`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_classes_school_id` (`school_id`,`id`),
  ADD KEY `idx_school_class` (`school_id`);

--
-- Indexes for table `exams`
--
ALTER TABLE `exams`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_exams_school_id` (`school_id`,`id`),
  ADD KEY `idx_school_exams` (`school_id`);

--
-- Indexes for table `exam_marks`
--
ALTER TABLE `exam_marks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_exam_marks_st` (`school_id`,`exam_id`,`student_id`,`subject_id`),
  ADD KEY `idx_exam_student` (`school_id`,`exam_id`,`student_id`);

--
-- Indexes for table `fee_discounts`
--
ALTER TABLE `fee_discounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_disc` (`school_id`,`student_id`);

--
-- Indexes for table `fee_fines`
--
ALTER TABLE `fee_fines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_fine` (`school_id`,`student_id`);

--
-- Indexes for table `fee_invoices`
--
ALTER TABLE `fee_invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_no` (`invoice_no`),
  ADD UNIQUE KEY `uq_invoice_school_id` (`school_id`,`id`),
  ADD KEY `idx_school_invoice` (`school_id`,`student_id`);

--
-- Indexes for table `fee_invoice_items`
--
ALTER TABLE `fee_invoice_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_invoice_items` (`school_id`,`invoice_id`);

--
-- Indexes for table `fee_payments`
--
ALTER TABLE `fee_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_receipt_no` (`school_id`,`receipt_no`),
  ADD KEY `idx_fee_payment_invoice_date` (`school_id`,`invoice_id`,`payment_date`);

--
-- Indexes for table `fee_structures`
--
ALTER TABLE `fee_structures`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_fee_struct` (`school_id`,`class_id`);

--
-- Indexes for table `homework`
--
ALTER TABLE `homework`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_hw` (`school_id`,`class_id`);

--
-- Indexes for table `lesson_plans`
--
ALTER TABLE `lesson_plans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_lp_tch` (`school_id`,`teacher_id`,`class_id`);

--
-- Indexes for table `managers`
--
ALTER TABLE `managers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_managers_school_id` (`school_id`,`id`),
  ADD UNIQUE KEY `uq_managers_code` (`school_id`,`employee_code`),
  ADD UNIQUE KEY `uq_managers_login` (`school_id`,`login_id`),
  ADD UNIQUE KEY `uq_managers_email` (`school_id`,`email`);

--
-- Indexes for table `parent_messages`
--
ALTER TABLE `parent_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_msg` (`school_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reference_no` (`reference_no`),
  ADD KEY `school_id` (`school_id`);

--
-- Indexes for table `principals`
--
ALTER TABLE `principals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_principals_school_id` (`school_id`,`id`),
  ADD UNIQUE KEY `uq_principals_code` (`school_id`,`employee_code`),
  ADD UNIQUE KEY `uq_principals_login` (`school_id`,`login_id`),
  ADD UNIQUE KEY `uq_principals_email` (`school_id`,`email`);

--
-- Indexes for table `question_papers`
--
ALTER TABLE `question_papers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_qp_tch` (`school_id`,`teacher_id`);

--
-- Indexes for table `schools`
--
ALTER TABLE `schools`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `school_code` (`school_code`),
  ADD KEY `fk_schools_plan` (`plan_id`);

--
-- Indexes for table `school_activity_logs`
--
ALTER TABLE `school_activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_logs` (`school_id`,`module`);

--
-- Indexes for table `school_automation_rules`
--
ALTER TABLE `school_automation_rules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_auto` (`school_id`);

--
-- Indexes for table `school_certificates`
--
ALTER TABLE `school_certificates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cert_no` (`cert_no`),
  ADD KEY `idx_school_cert` (`school_id`,`student_id`);

--
-- Indexes for table `school_documents`
--
ALTER TABLE `school_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_doc` (`school_id`,`category`);

--
-- Indexes for table `school_expenses`
--
ALTER TABLE `school_expenses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `voucher_no` (`voucher_no`),
  ADD KEY `idx_school_expense` (`school_id`,`category`);

--
-- Indexes for table `school_income`
--
ALTER TABLE `school_income`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `receipt_no` (`receipt_no`),
  ADD KEY `idx_school_inc` (`school_id`,`source_head`);

--
-- Indexes for table `school_notices`
--
ALTER TABLE `school_notices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_notices` (`school_id`,`status`);

--
-- Indexes for table `school_settings`
--
ALTER TABLE `school_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `school_id` (`school_id`),
  ADD KEY `idx_school_set` (`school_id`);

--
-- Indexes for table `school_sms_logs`
--
ALTER TABLE `school_sms_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_sms` (`school_id`);

--
-- Indexes for table `sections`
--
ALTER TABLE `sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sections_school_id` (`school_id`,`id`),
  ADD KEY `idx_school_section` (`school_id`,`class_id`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_staff_school_id` (`school_id`,`id`),
  ADD UNIQUE KEY `uq_staff_code` (`school_id`,`employee_code`),
  ADD KEY `idx_staff_type_status` (`school_id`,`staff_type`,`status`);

--
-- Indexes for table `staff_attendance`
--
ALTER TABLE `staff_attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_staff_day` (`school_id`,`staff_id`,`attendance_date`),
  ADD KEY `idx_staff_att` (`school_id`,`attendance_date`);

--
-- Indexes for table `staff_leave_applications`
--
ALTER TABLE `staff_leave_applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_leave_staff` (`school_id`,`staff_id`);

--
-- Indexes for table `staff_members`
--
ALTER TABLE `staff_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_staff_members_school_code` (`school_id`,`staff_code`),
  ADD KEY `idx_school_staff` (`school_id`,`role`);

--
-- Indexes for table `staff_salaries`
--
ALTER TABLE `staff_salaries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_staff_sal` (`school_id`,`salary_month`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_students_school_id` (`school_id`,`id`),
  ADD UNIQUE KEY `uq_students_code` (`school_id`,`student_code`),
  ADD UNIQUE KEY `uq_students_admission` (`school_id`,`admission_no`),
  ADD UNIQUE KEY `uq_students_login` (`school_id`,`login_id`),
  ADD KEY `idx_school_student` (`school_id`,`class_id`),
  ADD KEY `idx_student_code` (`student_code`);

--
-- Indexes for table `student_attendance`
--
ALTER TABLE `student_attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_student_day` (`school_id`,`student_id`,`attendance_date`),
  ADD KEY `idx_att_date` (`school_id`,`attendance_date`);

--
-- Indexes for table `student_certificates`
--
ALTER TABLE `student_certificates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_cert` (`school_id`,`student_id`);

--
-- Indexes for table `student_homework_status`
--
ALTER TABLE `student_homework_status`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_hw_student` (`school_id`,`homework_id`,`student_id`),
  ADD KEY `idx_hw_stat_st` (`school_id`,`student_id`);

--
-- Indexes for table `student_leave_applications`
--
ALTER TABLE `student_leave_applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_leave_st` (`school_id`,`student_id`);

--
-- Indexes for table `study_materials`
--
ALTER TABLE `study_materials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_mat` (`school_id`,`class_id`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_subjects_school_id` (`school_id`,`id`),
  ADD KEY `idx_school_subject` (`school_id`,`class_id`);

--
-- Indexes for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_subscriptions_plan` (`plan_id`),
  ADD KEY `idx_subscriptions_school` (`school_id`),
  ADD KEY `idx_subscriptions_status` (`status`),
  ADD KEY `idx_subscriptions_renewal` (`renewal_date`);

--
-- Indexes for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ticket_number` (`ticket_number`),
  ADD KEY `school_id` (`school_id`),
  ADD KEY `fk_support_tickets_admin` (`assigned_to`);

--
-- Indexes for table `support_ticket_replies`
--
ALTER TABLE `support_ticket_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_replies_admin` (`admin_id`),
  ADD KEY `idx_replies_ticket` (`ticket_id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_teachers_school_id` (`school_id`,`id`),
  ADD UNIQUE KEY `uq_teachers_code` (`school_id`,`employee_code`),
  ADD UNIQUE KEY `uq_teachers_login` (`school_id`,`login_id`),
  ADD UNIQUE KEY `uq_teachers_email` (`school_id`,`email`);

--
-- Indexes for table `teacher_allocations`
--
ALTER TABLE `teacher_allocations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tch_alloc` (`school_id`,`teacher_id`,`class_id`);

--
-- Indexes for table `timetables`
--
ALTER TABLE `timetables`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_schedule` (`school_id`,`class_id`,`day_of_week`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `worksheets`
--
ALTER TABLE `worksheets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ws_tch` (`school_id`,`teacher_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accountants`
--
ALTER TABLE `accountants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `accounting_vouchers`
--
ALTER TABLE `accounting_vouchers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `assignment_submissions`
--
ALTER TABLE `assignment_submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bank_accounts`
--
ALTER TABLE `bank_accounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bank_transactions`
--
ALTER TABLE `bank_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_marks`
--
ALTER TABLE `exam_marks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `fee_discounts`
--
ALTER TABLE `fee_discounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fee_fines`
--
ALTER TABLE `fee_fines`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fee_invoices`
--
ALTER TABLE `fee_invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `fee_invoice_items`
--
ALTER TABLE `fee_invoice_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fee_payments`
--
ALTER TABLE `fee_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fee_structures`
--
ALTER TABLE `fee_structures`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `homework`
--
ALTER TABLE `homework`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lesson_plans`
--
ALTER TABLE `lesson_plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `managers`
--
ALTER TABLE `managers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `parent_messages`
--
ALTER TABLE `parent_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `principals`
--
ALTER TABLE `principals`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9909;

--
-- AUTO_INCREMENT for table `question_papers`
--
ALTER TABLE `question_papers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `schools`
--
ALTER TABLE `schools`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `school_activity_logs`
--
ALTER TABLE `school_activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `school_automation_rules`
--
ALTER TABLE `school_automation_rules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `school_certificates`
--
ALTER TABLE `school_certificates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `school_documents`
--
ALTER TABLE `school_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `school_expenses`
--
ALTER TABLE `school_expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `school_income`
--
ALTER TABLE `school_income`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `school_notices`
--
ALTER TABLE `school_notices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `school_settings`
--
ALTER TABLE `school_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `school_sms_logs`
--
ALTER TABLE `school_sms_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sections`
--
ALTER TABLE `sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9919;

--
-- AUTO_INCREMENT for table `staff_attendance`
--
ALTER TABLE `staff_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `staff_leave_applications`
--
ALTER TABLE `staff_leave_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `staff_members`
--
ALTER TABLE `staff_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `staff_salaries`
--
ALTER TABLE `staff_salaries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `student_attendance`
--
ALTER TABLE `student_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_certificates`
--
ALTER TABLE `student_certificates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `student_homework_status`
--
ALTER TABLE `student_homework_status`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_leave_applications`
--
ALTER TABLE `student_leave_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `study_materials`
--
ALTER TABLE `study_materials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `support_tickets`
--
ALTER TABLE `support_tickets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `support_ticket_replies`
--
ALTER TABLE `support_ticket_replies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=237;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `teacher_allocations`
--
ALTER TABLE `teacher_allocations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `timetables`
--
ALTER TABLE `timetables`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `worksheets`
--
ALTER TABLE `worksheets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `fk_activity_logs_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `schools`
--
ALTER TABLE `schools`
  ADD CONSTRAINT `fk_schools_plan` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `fk_subscriptions_plan` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`),
  ADD CONSTRAINT `fk_subscriptions_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD CONSTRAINT `fk_support_tickets_admin` FOREIGN KEY (`assigned_to`) REFERENCES `admin` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `support_tickets_ibfk_1` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `support_ticket_replies`
--
ALTER TABLE `support_ticket_replies`
  ADD CONSTRAINT `fk_replies_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_replies_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
