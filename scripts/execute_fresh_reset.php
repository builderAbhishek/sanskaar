<?php
/**
 * scripts/execute_fresh_reset.php
 * Executes the database cleanup and preserves the Main Super Admin account.
 */

require_once __DIR__ . '/../config/database.php';

echo "=== SANSKAAR ERP: EXECUTING DATABASE RESET & ADMIN PRESERVATION ===\n\n";

$tablesToClear = [
    'accounting_vouchers',
    'activity_logs',
    'admin_backup_p0',
    'assignment_submissions',
    'assignment_submissions_backup_p0',
    'assignments',
    'bank_accounts',
    'bank_transactions',
    'classes',
    'exam_marks',
    'exams',
    'fee_discounts',
    'fee_fines',
    'fee_invoices',
    'fee_structures',
    'homework',
    'lesson_plans',
    'parent_messages',
    'payments',
    'question_papers',
    'school_activity_logs',
    'school_automation_rules',
    'school_certificates',
    'school_documents',
    'school_expenses',
    'school_income',
    'school_notices',
    'school_settings',
    'school_sms_logs',
    'schools',
    'schools_backup_p0',
    'sections',
    'staff_attendance',
    'staff_leave_applications',
    'staff_members',
    'staff_members_backup_p0',
    'staff_salaries',
    'student_attendance',
    'student_certificates',
    'student_homework_status',
    'student_leave_applications',
    'students',
    'students_backup_p0',
    'study_materials',
    'subjects',
    'subscriptions',
    'support_ticket_replies',
    'support_tickets',
    'teacher_allocations',
    'timetables',
    'users',
    'worksheets'
];

try {
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");

    $recordsDeleted = [];
    $totalDeleted = 0;

    foreach ($tablesToClear as $table) {
        $count = (int)$pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        $pdo->exec("DELETE FROM `$table`;");
        $recordsDeleted[$table] = $count;
        $totalDeleted += $count;
        printf("Cleaned table: %-35s (Deleted: %d rows)\n", $table, $count);
    }

    // Reset AUTO_INCREMENT for all cleared tables
    foreach ($tablesToClear as $table) {
        try {
            $pdo->exec("ALTER TABLE `$table` AUTO_INCREMENT = 1;");
        } catch (\Throwable $t) {}
    }

    // Clean any other admin accounts except ID 1
    $otherAdminsCount = (int)$pdo->query("SELECT COUNT(*) FROM admin WHERE id != 1")->fetchColumn();
    $pdo->exec("DELETE FROM admin WHERE id != 1;");
    if ($otherAdminsCount > 0) {
        printf("Removed other admin records: %d rows\n", $otherAdminsCount);
        $totalDeleted += $otherAdminsCount;
    }

    // Configure Main Super Admin account
    $newHash = password_hash('SanskaarAdmin2083#', PASSWORD_DEFAULT);
    $upStmt = $pdo->prepare("
        UPDATE admin 
        SET 
            name = 'Abhishek Chaudhary',
            email = 'admin@sanskaar.io',
            role = 'Platform_Admin',
            status = 'Active',
            password_hash = ?,
            must_change_password = 0,
            last_login_at = NULL
        WHERE id = 1
    ");
    $upStmt->execute([$newHash]);

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    echo "\n=== RESET SUCCESSFUL ===\n";
    echo "Total tables cleaned: " . count($tablesToClear) . "\n";
    echo "Total records deleted: $totalDeleted\n";

    // Verify Admin record
    $admin = $pdo->query("SELECT id, name, email, role, status, must_change_password FROM admin WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
    echo "\nPreserved Main Super Admin:\n";
    print_r($admin);

    // Save summary json for reporting
    file_put_contents(__DIR__ . '/reset_summary.json', json_encode([
        'totalDeleted' => $totalDeleted,
        'recordsDeleted' => $recordsDeleted,
        'admin' => $admin,
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT));

} catch (\Throwable $e) {
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "ERROR EXECUTING RESET: " . $e->getMessage() . "\n";
    exit(1);
}
