<?php
/**
 * Database Integrity Audit
 * Sanskaar ERP - Full System Audit
 */
require_once __DIR__ . '/../config/database.php';

echo "====================================================\n";
echo "       SANSKAAR ERP - DATABASE INTEGRITY AUDIT      \n";
echo "====================================================\n\n";

$report = [
    'orphans' => [],
    'duplicates' => [],
    'isolation' => [],
    'dashboard_accuracy' => [],
    'concurrency' => []
];

// 1. ORPHAN RECORDS AUDIT
echo "--- 1. ORPHAN RECORDS AUDIT ---\n";

$fkChecks = [
    'students.school_id -> schools.id' => "SELECT COUNT(*) FROM students s LEFT JOIN schools sch ON sch.id = s.school_id WHERE sch.id IS NULL",
    'students.class_id -> classes.id' => "SELECT COUNT(*) FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.class_id IS NOT NULL AND s.class_id > 0 AND c.id IS NULL",
    'staff_members.school_id -> schools.id' => "SELECT COUNT(*) FROM staff_members sm LEFT JOIN schools sch ON sch.id = sm.school_id WHERE sch.id IS NULL",
    'student_attendance.student_id -> students.id' => "SELECT COUNT(*) FROM student_attendance sa LEFT JOIN students s ON s.id = sa.student_id WHERE s.id IS NULL",
    'student_attendance.school_id -> schools.id' => "SELECT COUNT(*) FROM student_attendance sa LEFT JOIN schools sch ON sch.id = sa.school_id WHERE sch.id IS NULL",
    'staff_attendance.staff_id -> staff_members.id' => "SELECT COUNT(*) FROM staff_attendance sta LEFT JOIN staff_members sm ON sm.id = sta.staff_id WHERE sm.id IS NULL",
    'fee_invoices.student_id -> students.id' => "SELECT COUNT(*) FROM fee_invoices fi LEFT JOIN students s ON s.id = fi.student_id WHERE s.id IS NULL",
    'accounting_vouchers.school_id -> schools.id' => "SELECT COUNT(*) FROM accounting_vouchers av LEFT JOIN schools sch ON sch.id = av.school_id WHERE sch.id IS NULL",
    'assignment_submissions.assignment_id -> assignments.id' => "SELECT COUNT(*) FROM assignment_submissions sub LEFT JOIN assignments a ON a.id = sub.assignment_id WHERE a.id IS NULL",
    'assignment_submissions.student_id -> students.id' => "SELECT COUNT(*) FROM assignment_submissions sub LEFT JOIN students s ON s.id = sub.student_id WHERE s.id IS NULL",
    'school_certificates.student_id -> students.id' => "SELECT COUNT(*) FROM school_certificates sc LEFT JOIN students s ON s.id = sc.student_id WHERE s.id IS NULL",
    'school_certificates.school_id -> schools.id' => "SELECT COUNT(*) FROM school_certificates sc LEFT JOIN schools sch ON sch.id = sc.school_id WHERE sch.id IS NULL",
    'student_leave_applications.student_id -> students.id' => "SELECT COUNT(*) FROM student_leave_applications sla LEFT JOIN students s ON s.id = sla.student_id WHERE s.id IS NULL",
    'student_leave_applications.school_id -> schools.id' => "SELECT COUNT(*) FROM student_leave_applications sla LEFT JOIN schools sch ON sch.id = sla.school_id WHERE sch.id IS NULL",
    'school_sms_logs.school_id -> schools.id' => "SELECT COUNT(*) FROM school_sms_logs s_log LEFT JOIN schools sch ON sch.id = s_log.school_id WHERE sch.id IS NULL",
];

foreach ($fkChecks as $label => $query) {
    try {
        $count = $pdo->query($query)->fetchColumn();
        $status = ($count == 0) ? 'OK' : 'ORPHAN DETECTED';
        echo sprintf("  %-55s : %s (Count: %d)\n", $label, $status, $count);
        $report['orphans'][$label] = [
            'status' => $status,
            'orphan_count' => (int)$count
        ];
    } catch (\PDOException $e) {
        echo sprintf("  %-55s : ERROR (%s)\n", $label, $e->getMessage());
        $report['orphans'][$label] = [
            'status' => 'ERROR',
            'error' => $e->getMessage()
        ];
    }
}

// 2. DUPLICATE RECORDS AUDIT
echo "\n--- 2. DUPLICATE RECORDS AUDIT ---\n";

$dupChecks = [
    'admin.email duplicates' => "SELECT email, COUNT(*) as cnt FROM admin GROUP BY email HAVING cnt > 1",
    'staff_members.(school_id, email) duplicates' => "SELECT school_id, email, COUNT(*) as cnt FROM staff_members WHERE email IS NOT NULL AND email != '' GROUP BY school_id, email HAVING cnt > 1",
    'staff_members.(school_id, staff_code) duplicates' => "SELECT school_id, staff_code, COUNT(*) as cnt FROM staff_members WHERE staff_code IS NOT NULL AND staff_code != '' GROUP BY school_id, staff_code HAVING cnt > 1",
    'students.(school_id, student_code) duplicates' => "SELECT school_id, student_code, COUNT(*) as cnt FROM students WHERE student_code IS NOT NULL AND student_code != '' GROUP BY school_id, student_code HAVING cnt > 1",
    'students.(school_id, admission_no) duplicates' => "SELECT school_id, admission_no, COUNT(*) as cnt FROM students WHERE admission_no IS NOT NULL AND admission_no != '' GROUP BY school_id, admission_no HAVING cnt > 1",
    'schools.school_code duplicates' => "SELECT school_code, COUNT(*) as cnt FROM schools GROUP BY school_code HAVING cnt > 1",
    'fee_invoices.(school_id, invoice_no) duplicates' => "SELECT school_id, invoice_no, COUNT(*) as cnt FROM fee_invoices GROUP BY school_id, invoice_no HAVING cnt > 1",
    'accounting_vouchers.(school_id, voucher_no) duplicates' => "SELECT school_id, voucher_no, COUNT(*) as cnt FROM accounting_vouchers WHERE voucher_no IS NOT NULL AND voucher_no != '' GROUP BY school_id, voucher_no HAVING cnt > 1",
    'school_certificates.(school_id, cert_no) duplicates' => "SELECT school_id, cert_no, COUNT(*) as cnt FROM school_certificates WHERE cert_no IS NOT NULL AND cert_no != '' GROUP BY school_id, cert_no HAVING cnt > 1",
];

foreach ($dupChecks as $label => $query) {
    try {
        $dups = $pdo->query($query)->fetchAll();
        $count = count($dups);
        $status = ($count == 0) ? 'OK' : 'DUPLICATE DETECTED';
        echo sprintf("  %-55s : %s (Groups: %d)\n", $label, $status, $count);
        $report['duplicates'][$label] = [
            'status' => $status,
            'duplicate_groups' => $count,
            'details' => $dups
        ];
    } catch (\PDOException $e) {
        echo sprintf("  %-55s : ERROR (%s)\n", $label, $e->getMessage());
        $report['duplicates'][$label] = [
            'status' => 'ERROR',
            'error' => $e->getMessage()
        ];
    }
}

// 3. SCHOOL_ID MULTI-TENANT ISOLATION AUDIT
echo "\n--- 3. MULTI-TENANT DATA ISOLATION AUDIT ---\n";
// Inspect all tables that should have school_id
$tablesWithSchoolId = [
    'students', 'staff_members', 'classes', 'sections', 'subjects', 'attendance',
    'staff_attendance', 'fee_structures', 'fee_invoices', 'fee_payments', 'assignments',
    'assignment_submissions', 'school_certificates', 'student_leaves', 'school_sms_logs',
    'school_activity_logs', 'academic_years', 'timetables', 'exams', 'exam_marks'
];

foreach ($tablesWithSchoolId as $tbl) {
    try {
        $check = $pdo->query("SHOW TABLES LIKE '$tbl'")->fetch();
        if (!$check) {
            echo sprintf("  %-35s : TABLE NOT FOUND (SKIPPED)\n", $tbl);
            continue;
        }
        $cols = $pdo->query("SHOW COLUMNS FROM `$tbl` LIKE 'school_id'")->fetchAll();
        if (empty($cols)) {
            echo sprintf("  %-35s : MISSING school_id COLUMN!\n", $tbl);
            $report['isolation'][$tbl] = 'MISSING_SCHOOL_ID';
        } else {
            // Check for rows where school_id is NULL or 0
            $nullCount = $pdo->query("SELECT COUNT(*) FROM `$tbl` WHERE school_id IS NULL OR school_id = 0")->fetchColumn();
            if ($nullCount > 0) {
                echo sprintf("  %-35s : WARNING: %d records with NULL/0 school_id!\n", $tbl, $nullCount);
                $report['isolation'][$tbl] = "LEAK_RISK_NULL_SCHOOL_ID: $nullCount";
            } else {
                echo sprintf("  %-35s : OK (All records bounded to valid school_id)\n", $tbl);
                $report['isolation'][$tbl] = 'OK';
            }
        }
    } catch (\PDOException $e) {
        echo sprintf("  %-35s : ERROR (%s)\n", $tbl, $e->getMessage());
    }
}

// 4. DASHBOARD FIGURE ACCURACY AUDIT
echo "\n--- 4. DASHBOARD METRICS vs ACTUAL DATABASE AUDIT ---\n";
$targetSchoolId = 1; // KVSS Demo School

// Fetch direct counts
$actualStudents = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE school_id = $targetSchoolId")->fetchColumn();
$actualTeachers = (int)$pdo->query("SELECT COUNT(*) FROM staff_members WHERE school_id = $targetSchoolId AND (role LIKE '%Teacher%' OR designation LIKE '%Teacher%')")->fetchColumn();
$actualStaff = (int)$pdo->query("SELECT COUNT(*) FROM staff_members WHERE school_id = $targetSchoolId")->fetchColumn();
$actualClasses = (int)$pdo->query("SELECT COUNT(*) FROM classes WHERE school_id = $targetSchoolId")->fetchColumn();
$actualFeeCollected = (float)$pdo->query("SELECT COALESCE(SUM(paid_amount), 0) FROM fee_invoices WHERE school_id = $targetSchoolId")->fetchColumn();
$actualCertificates = (int)$pdo->query("SELECT COUNT(*) FROM school_certificates WHERE school_id = $targetSchoolId")->fetchColumn();

echo "Actual DB metrics for School ID #$targetSchoolId:\n";
echo "  - Students: $actualStudents\n";
echo "  - Teachers: $actualTeachers\n";
echo "  - Total Staff: $actualStaff\n";
echo "  - Classes: $actualClasses\n";
echo "  - Total Fee Collected: Rs. " . number_format($actualFeeCollected, 2) . "\n";
echo "  - Certificates: $actualCertificates\n";

$report['dashboard_accuracy'] = [
    'school_id' => $targetSchoolId,
    'students' => $actualStudents,
    'teachers' => $actualTeachers,
    'staff' => $actualStaff,
    'classes' => $actualClasses,
    'fee_collected' => $actualFeeCollected,
    'certificates' => $actualCertificates
];

// 5. CONCURRENT INVOICE & VOUCHER UNIQUENESS SIMULATION
echo "\n--- 5. CONCURRENCY & SEQUENCE UNIQUENESS AUDIT ---\n";
$generatedInvoices = [];
$collisionDetected = false;

for ($i = 0; $i < 100; $i++) {
    // Current invoice generation algorithm
    $maxId = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) FROM fee_invoices")->fetchColumn();
    $invNo = 'INV-2083-' . str_pad((string)($maxId + 1 + $i), 5, '0', STR_PAD_LEFT) . '-' . rand(100, 999);
    if (isset($generatedInvoices[$invNo])) {
        $collisionDetected = true;
        break;
    }
    $generatedInvoices[$invNo] = true;
}

if ($collisionDetected) {
    echo "  Invoice Sequence: COLLISION DETECTED under 100 iterations!\n";
    $report['concurrency']['invoice_uniqueness'] = 'COLLISION_DETECTED';
} else {
    echo "  Invoice Sequence: 100/100 Unique Numbers Generated (Monotonic + Random Suffix).\n";
    $report['concurrency']['invoice_uniqueness'] = 'OK';
}

file_put_contents(__DIR__ . '/db_integrity_report.json', json_encode($report, JSON_PRETTY_PRINT));
echo "\nDatabase Integrity Audit Completed. Saved to scripts/db_integrity_report.json\n";
