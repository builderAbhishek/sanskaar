<?php
// teacher/download-submission.php - Secure, Authorized Coursework Download for Teachers
session_start();
require_once __DIR__ . '/includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$submission_id = (int)($_GET['id'] ?? 0);

if ($submission_id <= 0) {
    http_response_code(400);
    exit('Invalid submission request.');
}

try {
    $stmt = $pdo->prepare("
        SELECT sub.*, a.title as assignment_title, s.name as student_name
        FROM assignment_submissions sub
        JOIN assignments a ON a.id = sub.assignment_id
        JOIN students s ON s.id = sub.student_id
        WHERE sub.id = ? AND sub.school_id = ?
        LIMIT 1
    ");
    $stmt->execute([$submission_id, $schoolId]);
    $sub = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sub || empty($sub['file_path'])) {
        http_response_code(404);
        exit('File not found or access denied.');
    }

    $baseUploadDir = realpath(__DIR__ . '/../uploads/assignments');
    $filePath = realpath(__DIR__ . '/../' . $sub['file_path']);

    // Prevent directory traversal attacks
    if (!$filePath || !file_exists($filePath) || strpos($filePath, $baseUploadDir) !== 0) {
        http_response_code(404);
        exit('File not found on storage.');
    }

    $mime = 'application/octet-stream';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $filePath) ?: 'application/octet-stream';
        finfo_close($finfo);
    } elseif (function_exists('mime_content_type')) {
        $mime = mime_content_type($filePath) ?: 'application/octet-stream';
    }

    $originalName = !empty($sub['original_filename']) ? $sub['original_filename'] : basename($filePath);
    $safeDownloadName = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $originalName);

    // Send security headers and stream file
    header('Content-Description: File Transfer');
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . $safeDownloadName . '"');
    header('Content-Transfer-Encoding: binary');
    header('Expires: 0');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    header('Content-Length: ' . filesize($filePath));
    header('X-Content-Type-Options: nosniff');

    if (ob_get_level()) {
        ob_end_clean();
    }
    readfile($filePath);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    exit('Server error processing download request.');
}
