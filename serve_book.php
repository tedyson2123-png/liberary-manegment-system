<?php
/**
 * Secure PDF server — streams softcopy PDFs only to logged-in users.
 * Direct file access to uploads/ is blocked; all reads go through here.
 */
require_once __DIR__ . '/../config/session.php';
requireLogin();
require_once __DIR__ . '/../models/Book.php';

$bookId = (int)($_GET['id'] ?? 0);
if (!$bookId) {
    http_response_code(400);
    exit('Invalid request.');
}

$bookModel = new Book();
$book      = $bookModel->findById($bookId);

if (!$book || empty($book['softcopy_path'])) {
    http_response_code(404);
    exit('Softcopy not available.');
}

$filePath = realpath(__DIR__ . '/../' . $book['softcopy_path']);
$uploadDir = realpath(__DIR__ . '/../uploads/softcopies/');

// Security: ensure the resolved path is inside the uploads directory
if (!$filePath || !$uploadDir || strpos($filePath, $uploadDir) !== 0) {
    http_response_code(403);
    exit('Access denied.');
}

if (!file_exists($filePath)) {
    http_response_code(404);
    exit('File not found.');
}

// Stream the PDF
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');

readfile($filePath);
exit;
