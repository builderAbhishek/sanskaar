<?php
require_once __DIR__ . '/../config/database.php';

echo "--- ROLES IN STAFF_MEMBERS ---\n";
$roles = $pdo->query("SELECT DISTINCT role, designation FROM staff_members")->fetchAll(PDO::FETCH_ASSOC);
print_r($roles);

echo "\n--- STAFF_MEMBERS OVERVIEW ---\n";
$staff = $pdo->query("SELECT id, school_id, staff_code, name, email, role, designation, must_change_password FROM staff_members")->fetchAll(PDO::FETCH_ASSOC);
print_r($staff);

echo "\n--- SCHOOLS OVERVIEW ---\n";
$schools = $pdo->query("SELECT id, school_code, name, email, contact_person, phone FROM schools")->fetchAll(PDO::FETCH_ASSOC);
print_r($schools);

echo "\n--- TEACHER ALLOCATIONS SAMPLE ---\n";
$allocs = $pdo->query("SELECT ta.*, sm.name as teacher_name, c.name as class_name, s.name as section_name FROM teacher_allocations ta JOIN staff_members sm ON sm.id = ta.teacher_id JOIN classes c ON c.id = ta.class_id LEFT JOIN sections s ON s.id = ta.section_id LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
print_r($allocs);
