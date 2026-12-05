<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/borrow_requests.php');
    exit;
}

$requestId = (int)($_POST['request_id'] ?? 0);
$action    = $_POST['action'] ?? '';
$adminNote = trim($_POST['admin_note'] ?? '');
$filter    = $_POST['filter'] ?? 'pending';

if (!$requestId || !in_array($action, ['approved', 'rejected'])) {
    setFlash('error', 'Invalid request.');
    header('Location: ' . BASE_URL . '/admin/borrow_requests.php?filter=' . urlencode($filter));
    exit;
}

$db   = getDB();
$stmt = $db->prepare(
    "SELECT br.*, b.title, b.available_copies FROM borrow_requests br
     JOIN books b ON br.book_id = b.id WHERE br.id = ?"
);
$stmt->execute([$requestId]);
$req = $stmt->fetch();

if (!$req) {
    setFlash('error', 'Request not found.');
    header('Location: ' . BASE_URL . '/admin/borrow_requests.php?filter=' . urlencode($filter));
    exit;
}

if ($req['status'] !== 'pending') {
    setFlash('info', 'This request has already been responded to.');
    header('Location: ' . BASE_URL . '/admin/borrow_requests.php?filter=' . urlencode($filter));
    exit;
}

// Handle admin response document upload
$adminDocPath = null;
if (!empty($_FILES['admin_document']['name'])) {
    $file    = $_FILES['admin_document'];
    $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $maxSize = 5 * 1024 * 1024;

    if (!in_array($ext, $allowed)) {
        setFlash('error', 'Invalid file type. Allowed: PDF, Word, JPG, PNG.');
        header('Location: ' . BASE_URL . '/admin/borrow_requests.php?filter=' . urlencode($filter));
        exit;
    }
    if ($file['size'] > $maxSize) {
        setFlash('error', 'File too large. Maximum 5 MB.');
        header('Location: ' . BASE_URL . '/admin/borrow_requests.php?filter=' . urlencode($filter));
        exit;
    }
    if ($file['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/responses/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $safeName    = time() . '_admin_' . $requestId . '.' . $ext;
        $destination = $uploadDir . $safeName;
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            $adminDocPath = 'uploads/responses/' . $safeName;
        }
    }
}

// Update request — add admin_document_path column if needed
try {
    $db->exec("ALTER TABLE borrow_requests ADD COLUMN IF NOT EXISTS admin_document_path VARCHAR(500) DEFAULT NULL");
} catch (PDOException $e) { /* already exists */ }

$upd = $db->prepare(
    "UPDATE borrow_requests
     SET status = ?, admin_note = ?, admin_document_path = ?, responded_at = NOW()
     WHERE id = ?"
);
$upd->execute([$action, $adminNote ?: null, $adminDocPath, $requestId]);

if ($action === 'approved') {
    setFlash('success', "Request for \"{$req['title']}\" approved successfully.");
} else {
    setFlash('info', "Request for \"{$req['title']}\" rejected.");
}

header('Location: ' . BASE_URL . '/admin/borrow_requests.php?filter=' . urlencode($filter));
exit;
