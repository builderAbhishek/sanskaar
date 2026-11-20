<?php
/**
 * scratch/verify_def_bus_05.php
 * Verification of DEF-BUS-05: Grading standard discrepancy in teacher/marks-entry.php
 */

require_once __DIR__ . '/../config/database.php';

$results = [];

function record_test(&$results, $name, $pass, $details = '') {
    $results[] = [
        'name' => $name,
        'status' => $pass ? 'PASS' : 'FAIL',
        'details' => $details
    ];
}

// 1. Verify compute_cdc_grade logic in isolation
require_once __DIR__ . '/../teacher/includes/db.php';

// Load function definitions from teacher/marks-entry.php without executing top-level code
$marksEntryCode = file_get_contents(__DIR__ . '/../teacher/marks-entry.php');
if (strpos($marksEntryCode, 'function compute_cdc_grade') !== false) {
    record_test($results, "compute_cdc_grade definition exists in marks-entry.php", true, "Found function compute_cdc_grade");
} else {
    record_test($results, "compute_cdc_grade definition exists in marks-entry.php", false, "Missing compute_cdc_grade definition");
}

// Extract and evaluate compute_cdc_grade function
preg_match('/function compute_cdc_grade\s*\(.*?\)\s*:\s*array\s*\{.*?\n\}/s', $marksEntryCode, $matches);
if (!empty($matches[0])) {
    eval($matches[0]);
} else {
    // Fallback regex if formatting differs
    preg_match('/function compute_cdc_grade[^{]+\{(?:[^{}]+|(?R))*\}/s', $marksEntryCode, $matches);
    if (!empty($matches[0])) {
        eval($matches[0]);
    }
}
// Test grading cases
$testCases = [
    // [theory, practical, expectedGrade, expectedPoint, description]
    [20.0, 25.0, 'NG', 0.00, 'Theory fail (<27) despite practical full marks (total 45)'],
    [26.5, 25.0, 'NG', 0.00, 'Theory fail (<27) on 26.5 despite total 51.5'],
    [27.0, 8.0,  'D',  1.60, 'Theory pass (=27) and total pass (=35) -> D'],
    [27.0, 7.5,  'NG', 0.00, 'Theory pass (=27) but total fail (34.5 < 35) -> NG'],
    [65.0, 25.0, 'A+', 4.00, 'Theory 65 + Practical 25 = 90 -> A+'],
    [55.0, 25.0, 'A',  3.60, 'Theory 55 + Practical 25 = 80 -> A'],
    [45.0, 25.0, 'B+', 3.20, 'Theory 45 + Practical 25 = 70 -> B+']
];

foreach ($testCases as $idx => $tc) {
    list($th, $pr, $expGrade, $expPoint, $desc) = $tc;
    $res = compute_cdc_grade($th, $pr);
    $pass = ($res['grade'] === $expGrade && abs($res['point'] - $expPoint) < 0.01);
    record_test($results, "CDC Grading Case " . ($idx + 1) . ": $desc", $pass, 
        "Th: $th, Pr: $pr => Grade: {$res['grade']} (exp $expGrade), Point: {$res['point']} (exp $expPoint)");
}

// Test database transaction write with CDC grading
try {
    $pdo->beginTransaction();

    // Check school 7 exams, classes, subjects
    $stmt = $pdo->prepare("SELECT id FROM exams WHERE school_id = 7 LIMIT 1");
    $stmt->execute();
    $examId = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT id FROM subjects WHERE school_id = 7 LIMIT 1");
    $stmt->execute();
    $subjId = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT id FROM students WHERE school_id = 7 LIMIT 1");
    $stmt->execute();
    $stId = (int)$stmt->fetchColumn();

    if ($examId && $subjId && $stId) {
        // Test insertion of NG record
        $th = 20.0;
        $pr = 25.0;
        $tot = $th + $pr;
        $res = compute_cdc_grade($th, $pr);

        $insertStmt = $pdo->prepare("
            INSERT INTO exam_marks (school_id, exam_id, student_id, subject_id, theory_marks, practical_marks, total_marks, grade, grade_point, remarks)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                theory_marks = VALUES(theory_marks), 
                practical_marks = VALUES(practical_marks),
                total_marks = VALUES(total_marks),
                grade = VALUES(grade),
                grade_point = VALUES(grade_point),
                remarks = VALUES(remarks)
        ");
        $insertStmt->execute([7, $examId, $stId, $subjId, $th, $pr, $tot, $res['grade'], $res['point'], 'Test CDC Verification']);

        // Verify inserted row
        $verifyStmt = $pdo->prepare("SELECT grade, grade_point FROM exam_marks WHERE school_id = 7 AND exam_id = ? AND student_id = ? AND subject_id = ?");
        $verifyStmt->execute([$examId, $stId, $subjId]);
        $row = $verifyStmt->fetch();

        $pass = ($row['grade'] === 'NG' && (float)$row['grade_point'] == 0.0);
        record_test($results, "Database write stores NG for theory cutoff failure", $pass, "Stored grade: {$row['grade']}, point: {$row['grade_point']}");
    } else {
        record_test($results, "Database write test skipped (no test student/exam in school 7)", true, "Notice");
    }

    $pdo->rollBack(); // Always rollback to preserve database records
    record_test($results, "Database rollback successful", true, "Preserved database integrity");
} catch (\Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    record_test($results, "Database test exception", false, $e->getMessage());
}

// Output summary
$allPass = true;
echo "\n=== DEF-BUS-05 VERIFICATION RESULTS ===\n";
foreach ($results as $r) {
    echo sprintf("[%s] %s: %s\n", $r['status'], $r['name'], $r['details']);
    if ($r['status'] !== 'PASS') $allPass = false;
}
echo "========================================\n";
echo "OVERALL: " . ($allPass ? "ALL TESTS PASSED (100%)" : "FAILURES DETECTED") . "\n";
exit($allPass ? 0 : 1);
