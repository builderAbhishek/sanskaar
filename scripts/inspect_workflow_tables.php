<?php
require_once __DIR__ . '/../config/database.php';

$tablesToInspect = [
    'student_attendance',
    'staff_attendance',
    'student_leave_applications',
    'teacher_allocations',
    'fee_structures',
    'fee_invoices',
    'accounting_vouchers',
    'assignments',
    'assignment_submissions'
];

foreach ($tablesToInspect as $tbl) {
    echo "=== TABLE: $tbl ===\n";
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM `$tbl`")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $c) {
            echo "  {$c['Field']} ({$c['Type']})\n";
        }
    } catch (Exception $e) {
        echo "  Error: " . $e->getMessage() . "\n";
    }
}
