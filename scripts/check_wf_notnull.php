<?php
require_once __DIR__ . '/../config/database.php';
$tables = ['fee_structures', 'fee_invoices', 'accounting_vouchers', 'assignments', 'assignment_submissions', 'school_certificates', 'school_sms_logs', 'student_leave_applications', 'student_attendance', 'staff_attendance', 'teacher_allocations'];
foreach ($tables as $t) {
    echo "=== $t ===\n";
    $cols = $pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $c) {
        if ($c['Null'] === 'NO' && $c['Default'] === null && $c['Extra'] !== 'auto_increment') {
            echo "  NOT NULL: {$c['Field']} ({$c['Type']})\n";
        }
    }
}
