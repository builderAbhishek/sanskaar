<?php
// student/download-submission.php - Secure, Authorized File Download for Students
require_once __DIR__ . '/includes/db.php';
$student = student_auth_check();

$school_id = (int)$student['school_id'];
$student_id = (int)$student['id'];
$submission_id = (int)($_GET['id'] ?? 0);

if ($submission_id <= 0) {
    http_response_code(400);
    exit('Invalid submission request.');
}

try {
    $stmt = $pdo->prepare("
        SELECT sub.*, a.title as assignment_title
        FROM assignment_submissions sub
        JOIN assignments a ON a.id = sub.assignment_id
        WHERE sub.id = ? AND sub.student_id = ? AND sub.school_id = ?
        LIMIT 1
    ");
    $stmt->execute([$submission_id, $student_id, $school_id]);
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

    // Clear output buffering before streaming
    if (ob_get_level()) {
        ob_end_clean();
    }
    readfile($filePath);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    exit('Server error processing download request.');
}
