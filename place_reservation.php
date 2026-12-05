<?php
/**
 * Action: Place a Book Reservation
 * Any logged-in user can reserve an unavailable book
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

require_once __DIR__ . '/../models/Reservation.php';
require_once __DIR__ . '/../models/Member.php';

$redirect = BASE_URL . '/user/available_books.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirect);
    exit;
}

$bookId = (int)($_POST['book_id'] ?? 0);
$note   = trim($_POST['note'] ?? '');

if (!$bookId) {
    setFlash('error', 'Please select a book to reserve.');
    header('Location: ' . $redirect);
    exit;
}

$db          = getDB();
$resModel    = new Reservation();
$memberModel = new Member();

// Verify book exists
$bookStmt = $db->prepare("SELECT id, title, available_copies FROM books WHERE id = ?");
$bookStmt->execute([$bookId]);
$book = $bookStmt->fetch();

if (!$book) {
    setFlash('error', 'Book not found.');
    header('Location: ' . $redirect);
    exit;
}

// If book is actually available, redirect to borrow request instead
if ($book['available_copies'] > 0) {
    setFlash('info', '"' . $book['title'] . '" is currently available. You can submit a borrow request directly.');
    header('Location: ' . BASE_URL . '/user/borrow_request.php?book_id=' . $bookId);
    exit;
}

// Check for duplicate active reservation
if ($resModel->hasDuplicate($bookId, $_SESSION['user_id'])) {
    setFlash('error', 'You already have an active reservation for "' . $book['title'] . '".');
    header('Location: ' . BASE_URL . '/user/my_reservations.php');
    exit;
}

// Find the first active member to associate (same pattern as borrow_request)
$memberStmt = $db->query("SELECT id FROM members WHERE status = 'active' ORDER BY id ASC LIMIT 1");
$member     = $memberStmt->fetch();

if (!$member) {
    setFlash('error', 'No active members found. Please contact admin.');
    header('Location: ' . $redirect);
    exit;
}

// Place the reservation
$resId = $resModel->create([
    'book_id'     => $bookId,
    'member_id'   => $member['id'],
    'reserved_by' => $_SESSION['user_id'],
    'note'        => $note ?: null,
]);

if ($resId) {
    $queuePos = $resModel->getQueueLength($bookId);
    setFlash('success',
        'Reservation placed for "' . $book['title'] . '". ' .
        'You are #' . $queuePos . ' in the queue. ' .
        'You will be notified when the book becomes available.'
    );
    header('Location: ' . BASE_URL . '/user/my_reservations.php');
} else {
    setFlash('error', 'Failed to place reservation. Please try again.');
    header('Location: ' . $redirect);
}
exit;
