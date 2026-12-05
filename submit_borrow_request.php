<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/user/borrow_request.php');
    exit;
}

$bookId     = (int)($_POST['book_id'] ?? 0);
$note       = trim($_POST['note'] ?? '');
$borrowDays = (int)($_POST['borrow_days'] ?? 14);

// Validate borrow days
if (!in_array($borrowDays, [7, 14, 21, 30])) {
    $borrowDays = 14;
}

if (!$bookId) {
    setFlash('error', 'Please select a book.');
    header('Location: ' . BASE_URL . '/user/borrow_request.php');
    exit;
}

$db = getDB();

// Verify book exists
$bookStmt = $db->prepare("SELECT id, title FROM books WHERE id = ?");
$bookStmt->execute([$bookId]);
$book = $bookStmt->fetch();

if (!$book) {
    setFlash('error', 'Book not found.');
    header('Location: ' . BASE_URL . '/user/borrow_request.php');
    exit;
}

// Find the first active member to associate with this request
// (In a real system the logged-in user would have a member record)
$memberStmt = $db->query("SELECT id FROM members WHERE status = 'active' ORDER BY id ASC LIMIT 1");
$member     = $memberStmt->fetch();

if (!$member) {
    setFlash('error', 'No active members found in the system. Please contact admin.');
    header('Location: ' . BASE_URL . '/user/borrow_request.php');
    exit;
}

$memberId = $member['id'];

// Check for duplicate pending request from this user for this book
$dup = $db->prepare(
    "SELECT id FROM borrow_requests WHERE book_id = ? AND requested_by = ? AND status = 'pending'"
);
$dup->execute([$bookId, $_SESSION['user_id']]);
if ($dup->fetch()) {
    setFlash('error', 'You already have a pending request for "' . $book['title'] . '".');
    header('Location: ' . BASE_URL . '/user/borrow_request.php?book_id=' . $bookId);
    exit;
}

// Handle document upload
$documentPath = null;
if (!empty($_FILES['document']['name'])) {
    $file     = $_FILES['document'];
    $allowed  = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $maxSize  = 5 * 1024 * 1024; // 5 MB

    if (!in_array($ext, $allowed)) {
        setFlash('error', 'Invalid file type. Allowed: PDF, Word, JPG, PNG.');
        header('Location: ' . BASE_URL . '/user/borrow_request.php?book_id=' . $bookId);
        exit;
    }
    if ($file['size'] > $maxSize) {
        setFlash('error', 'File too large. Maximum size is 5 MB.');
        header('Location: ' . BASE_URL . '/user/borrow_request.php?book_id=' . $bookId);
        exit;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        setFlash('error', 'File upload failed. Please try again.');
        header('Location: ' . BASE_URL . '/user/borrow_request.php?book_id=' . $bookId);
        exit;
    }

    // Create uploads directory if it doesn't exist
    $uploadDir = __DIR__ . '/../uploads/requests/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $safeName     = time() . '_' . $_SESSION['user_id'] . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
    $destination  = $uploadDir . $safeName;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        $documentPath = 'uploads/requests/' . $safeName;
    } else {
        setFlash('error', 'Could not save the uploaded file. Please try again.');
        header('Location: ' . BASE_URL . '/user/borrow_request.php?book_id=' . $bookId);
        exit;
    }
}

// Insert borrow request
$stmt = $db->prepare(
    "INSERT INTO borrow_requests (member_id, book_id, requested_by, note, document_path, borrow_days, status, admin_note)
     VALUES (?, ?, ?, ?, ?, ?, 'pending', NULL)"
);
$stmt->execute([$memberId, $bookId, $_SESSION['user_id'], $note ?: null, $documentPath, $borrowDays]);

setFlash('success', 'Borrow request for "' . $book['title'] . '" submitted successfully. Awaiting admin approval.');
header('Location: ' . BASE_URL . '/user/my_requests.php');
exit;
