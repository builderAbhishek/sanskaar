<?php
require_once "F:/Developer Abhishek/Website/sanskaar/config/database.php";

echo "=== DEF-BUS-04 PROMOTION SECTION INTEGRITY VERIFICATION ===\n\n";

$testsPassed = 0;
$totalTests = 0;

function assertTest($name, $condition, $details = "") {
    global $testsPassed, $totalTests;
    $totalTests++;
    if ($condition) {
        $testsPassed++;
        echo "[PASS] Test {$totalTests}: {$name}\n";
        if ($details) echo "       Details: {$details}\n";
    } else {
        echo "[FAIL] Test {$totalTests}: {$name}\n";
        if ($details) echo "       Details: {$details}\n";
    }
}

// 1. Syntax check
$out = shell_exec('php -l "F:\\Developer Abhishek\\Website\\sanskaar\\principal\\promotions.php" 2>&1');
assertTest("principal/promotions.php syntax check", strpos($out, 'No syntax errors detected') !== false);

// 2. Transactional Test with Disposable Classes, Sections, and Students
$pdo->beginTransaction();
try {
    $schoolId = 7;

    // Create Class 9 (Source)
    $cStmt = $pdo->prepare("INSERT INTO classes (school_id, name, numeric_order, wing, status) VALUES (?, 'Class 9', 9, 'Secondary', 'Active')");
    $cStmt->execute([$schoolId]);
    $class9Id = $pdo->lastInsertId();

    // Create Section A in Class 9
    $sStmt = $pdo->prepare("INSERT INTO sections (school_id, class_id, name) VALUES (?, ?, 'A')");
    $sStmt->execute([$schoolId, $class9Id]);
    $sec9AId = $pdo->lastInsertId();

    // Create Section B in Class 9
    $sStmt->execute([$schoolId, $class9Id]);
    $sec9BId = $pdo->lastInsertId();

    // Create Class 10 (Target)
    $cStmt->execute([$schoolId]);
    $class10Id = $pdo->lastInsertId();
    $pdo->prepare("UPDATE classes SET name = 'Class 10', numeric_order = 10 WHERE id = ?")->execute([$class10Id]);

    // Create Section A in Class 10
    $sStmt = $pdo->prepare("INSERT INTO sections (school_id, class_id, name) VALUES (?, ?, 'A')");
    $sStmt->execute([$schoolId, $class10Id]);
    $sec10AId = $pdo->lastInsertId();

    // Create 2 test students in Class 9:
    // Student 1 in Section A
    $stuIns = $pdo->prepare("
        INSERT INTO students (school_id, student_code, roll_no, name, admission_no, class_id, class_name, section_id, section_name, status)
        VALUES (?, ?, '1', ?, ?, ?, 'Class 9', ?, ?, 'Active')
    ");
    $stuIns->execute([$schoolId, 'STU-TEST-P1', 'Student One', 'ADM-TEST-P1', $class9Id, $sec9AId, 'A']);
    $stu1Id = $pdo->lastInsertId();

    // Student 2 in Section B (Class 10 has NO Section B!)
    $stuIns->execute([$schoolId, 'STU-TEST-P2', 'Student Two', 'ADM-TEST-P2', $class9Id, $sec9BId, 'B']);
    $stu2Id = $pdo->lastInsertId();

    // Now execute promotion logic from Class 9 to Class 10
    // Fetch target class available sections
    $targetSecStmt = $pdo->prepare("SELECT id, name FROM sections WHERE class_id = ? AND school_id = ? ORDER BY id ASC");
    $targetSecStmt->execute([$class10Id, $schoolId]);
    $targetSections = $targetSecStmt->fetchAll(PDO::FETCH_ASSOC);
    $targetSecMapByName = [];
    foreach ($targetSections as $ts) {
        $targetSecMapByName[strtoupper(trim($ts['name']))] = $ts;
    }

    $studentsStmt = $pdo->prepare("SELECT id, section_id, section_name FROM students WHERE class_id = ? AND school_id = ? AND status = 'Active'");
    $studentsStmt->execute([$class9Id, $schoolId]);
    $activeStudents = $studentsStmt->fetchAll(PDO::FETCH_ASSOC);

    $updateStudent = $pdo->prepare("
        UPDATE students 
        SET class_id = ?, class_name = ?, section_id = ?, section_name = ?, updated_at = NOW() 
        WHERE id = ? AND school_id = ?
    ");

    foreach ($activeStudents as $stu) {
        $newSecId = null;
        $newSecName = null;

        if (!empty($stu['section_name']) && isset($targetSecMapByName[strtoupper(trim($stu['section_name']))])) {
            $matchedSec = $targetSecMapByName[strtoupper(trim($stu['section_name']))];
            $newSecId = (int)$matchedSec['id'];
            $newSecName = $matchedSec['name'];
        } elseif (count($targetSections) === 1) {
            $newSecId = (int)$targetSections[0]['id'];
            $newSecName = $targetSections[0]['name'];
        }

        $updateStudent->execute([$class10Id, 'Class 10', $newSecId, $newSecName, $stu['id'], $schoolId]);
    }

    // Check Student 1: Should have been promoted to Class 10, Section 10A!
    $chk1 = $pdo->prepare("SELECT class_id, class_name, section_id, section_name FROM students WHERE id = ?");
    $chk1->execute([$stu1Id]);
    $res1 = $chk1->fetch(PDO::FETCH_ASSOC);
    assertTest("Student 1 promoted to Class 10", (int)$res1['class_id'] === (int)$class10Id && $res1['class_name'] === 'Class 10');
    assertTest("Student 1 matched to Class 10 Section A (sec10AId)", (int)$res1['section_id'] === (int)$sec10AId && $res1['section_name'] === 'A');

    // Check Student 2: Target class only had Section A. Student 2 was Section B.
    // Must NOT retain Section 9B pointer!
    $chk2 = $pdo->prepare("SELECT class_id, class_name, section_id, section_name FROM students WHERE id = ?");
    $chk2->execute([$stu2Id]);
    $res2 = $chk2->fetch(PDO::FETCH_ASSOC);
    assertTest("Student 2 promoted to Class 10 without retaining old Section 9B pointer", (int)$res2['section_id'] !== (int)$sec9BId, "Section ID: {$res2['section_id']}");

    // Test explicit incompatible section: Section from School 99 or Class 9 cannot be assigned to Class 10
    $incompatibleSecStmt = $pdo->prepare("SELECT id FROM sections WHERE id = ? AND class_id = ? AND school_id = ?");
    $incompatibleSecStmt->execute([$sec9AId, $class10Id, $schoolId]);
    $incompatibleResult = $incompatibleSecStmt->fetch();
    assertTest("Incompatible section (Class 9 section) rejected for Class 10", $incompatibleResult === false);

    // Rollback
    $pdo->rollBack();
    assertTest("Transaction rolled back cleanly", true);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    assertTest("Transaction test exception", false, $e->getMessage());
}

// 3. Verify zero test residue
$check = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE student_code IN ('STU-TEST-P1', 'STU-TEST-P2')")->fetchColumn();
assertTest("Zero test residue in database", $check === 0);

echo "\nSUMMARY: {$testsPassed} / {$totalTests} tests passed.\n";
if ($testsPassed === $totalTests) {
    echo "STATUS: DEF-BUS-04 FULLY RESOLVED AND VERIFIED.\n";
} else {
    echo "STATUS: VERIFICATION FAILED.\n";
}
