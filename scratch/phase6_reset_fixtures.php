<?php
/**
 * Phase 6 Test Fixture Reset Script (Isolated DB: sanskaar_test_db)
 */
require_once __DIR__ . '/bootstrap_test_db.php';
require_once __DIR__ . '/../config/database.php';
global $pdo;

echo "Resetting test fixtures in: " . $pdo->query("SELECT DATABASE()")->fetchColumn() . "\n";

$fixtures = [
    'admin' => [
        'id' => 1,
        'role' => 'Super Admin',
        'identifier' => 'admin@test.sanskaar.local',
        'temp_pass' => 'Adm!TempInit#901'
    ],
    'managers' => [
        'id' => 101,
        'role' => 'School Manager',
        'school_code' => 'TEST-SCH-01',
        'identifier' => 'manager.alpha@test.sanskaar.local',
        'temp_pass' => 'Mgr!TempInit#902'
    ],
    'principals' => [
        'id' => 101,
        'role' => 'Principal',
        'school_code' => 'TEST-SCH-01',
        'identifier' => 'principal.alpha@test.sanskaar.local',
        'temp_pass' => 'Prn!TempInit@903'
    ],
    'accountants' => [
        'id' => 101,
        'role' => 'Accountant',
        'school_code' => 'TEST-SCH-01',
        'identifier' => 'accountant.alpha@test.sanskaar.local',
        'temp_pass' => 'Acc!TempInit@904'
    ],
    'teachers' => [
        'id' => 101,
        'role' => 'Teacher',
        'school_code' => 'TEST-SCH-01',
        'identifier' => 'tch.math@test.sanskaar.local',
        'temp_pass' => 'Tch!TempInit@905'
    ],
    'students' => [
        'id' => 101,
        'role' => 'Student',
        'school_code' => 'TEST-SCH-01',
        'identifier' => 'STU-101-01',
        'temp_pass' => 'Stu!TempInit@906'
    ]
];

foreach ($fixtures as $table => $fix) {
    $hash = password_hash($fix['temp_pass'], PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("UPDATE $table SET password_hash = ?, must_change_password = 1, password_changed_at = NULL WHERE id = ?");
    $stmt->execute([$hash, $fix['id']]);
    echo "  [RESET] Table {$table} (ID: {$fix['id']}) set must_change_password = 1, password_changed_at = NULL\n";
}

echo "\nFixtures successfully reset.\n";
file_put_contents(__DIR__ . '/phase6_fixtures.json', json_encode($fixtures, JSON_PRETTY_PRINT));
