<?php
require_once __DIR__ . '/../config/session.php';
requireLogin(); // Any logged-in staff can process returns
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/Transaction.php';

$redirect = BASE_URL . '/user/my_books.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirect);
    exit;
}

$txId       = (int)($_POST['transaction_id'] ?? 0);
$returnDate = trim($_POST['return_date'] ?? date('Y-m-d'));

if (!$txId) {
    setFlash('error', 'Invalid transaction ID.');
    header('Location: ' . $redirect);
    exit;
}

$txModel   = new Transaction();
$bookModel = new Book();
$tx        = $txModel->findById($txId);

if (!$tx) {
    setFlash('error', 'Transaction not found.');
    header('Location: ' . $redirect);
    exit;
}

if ($tx['status'] === 'returned') {
    setFlash('info', 'This book has already been returned.');
    header('Location: ' . $redirect);
    exit;
}

$result = $txModel->returnBook($txId, $returnDate);

if ($result['success']) {
    $bookModel->incrementAvailable($tx['book_id']);
    $fineMsg = $result['fine'] > 0
        ? " A fine of ETB {$result['fine']} has been applied."
        : '';
    setFlash('success', "Book \"{$tx['book_title']}\" returned successfully.$fineMsg");
} else {
    setFlash('error', $result['message'] ?? 'Failed to process return.');
}

header('Location: ' . $redirect);
exit;
