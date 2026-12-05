<?php
/**
 * Action: Manually notify the next person in queue for a book
 * Admin only — also called automatically when a book is returned
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

require_once __DIR__ . '/../models/Reservation.php';

$redirect = BASE_URL . '/admin/reservations.php';

$bookId = (int)($_GET['book_id'] ?? 0);

if (!$bookId) {
    setFlash('error', 'Invalid book ID.');
    header('Location: ' . $redirect);
    exit;
}

$db       = getDB();
$resModel = new Reservation();

// Verify book exists
$bookStmt = $db->prepare("SELECT id, title FROM books WHERE id = ?");
$bookStmt->execute([$bookId]);
$book = $bookStmt->fetch();

if (!$book) {
    setFlash('error', 'Book not found.');
    header('Location: ' . $redirect);
    exit;
}

$notified = $resModel->notifyNext($bookId);

if ($notified) {
    // In a real system you would send an email here via mail()
    // For now we log it and show a flash message
    error_log(
        "[RESERVATION NOTIFY] Book: {$book['title']} | " .
        "Member: {$notified['member_name']} ({$notified['member_email']}) | " .
        "Queue pos: {$notified['queue_position']} | " .
        "Expires: " . date('Y-m-d H:i:s', strtotime('+3 days'))
    );

    setFlash('success',
        'Notification sent to ' . $notified['member_name'] .
        ' for "' . $book['title'] . '". ' .
        'They have 3 days to collect the book.'
    );
} else {
    setFlash('info', 'No one is waiting in the queue for "' . $book['title'] . '".');
}

header('Location: ' . $redirect);
exit;
