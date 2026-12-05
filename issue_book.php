<?php
require_once __DIR__ . '/../config/session.php';
requireLogin(); // Any logged-in staff can issue books
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/../models/Transaction.php';

$redirect = BASE_URL . '/user/my_books.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirect);
    exit;
}

$bookId    = (int)($_POST['book_id'] ?? 0);
$memberId  = (int)($_POST['member_id'] ?? 0);
$issueDate = trim($_POST['issue_date'] ?? '');
$dueDate   = trim($_POST['due_date'] ?? '');
$notes     = trim($_POST['notes'] ?? '');

$errors = [];
if (!$bookId)          $errors[] = 'Please select a book.';
if (!$memberId)        $errors[] = 'Please select a member.';
if (empty($issueDate)) $errors[] = 'Issue date is required.';
if (empty($dueDate))   $errors[] = 'Due date is required.';
if (!empty($issueDate) && !empty($dueDate) && $dueDate <= $issueDate) {
    $errors[] = 'Due date must be after issue date.';
}

if (!empty($errors)) {
    setFlash('error', implode(' ', $errors));
    header('Location: ' . $redirect);
    exit;
}

$bookModel   = new Book();
$memberModel = new Member();
$txModel     = new Transaction();

$book   = $bookModel->findById($bookId);
$member = $memberModel->findById($memberId);

if (!$book) {
    setFlash('error', 'Book not found.');
    header('Location: ' . $redirect);
    exit;
}
if (!$member) {
    setFlash('error', 'Member not found.');
    header('Location: ' . $redirect);
    exit;
}
if ($book['available_copies'] < 1) {
    setFlash('error', 'No copies of this book are currently available.');
    header('Location: ' . $redirect);
    exit;
}
if ($member['status'] !== 'active') {
    setFlash('error', 'Member account is not active.');
    header('Location: ' . $redirect);
    exit;
}
if ($member['membership_end'] < date('Y-m-d')) {
    setFlash('error', "Member's membership has expired.");
    header('Location: ' . $redirect);
    exit;
}

$txId = $txModel->issue([
    'book_id'    => $bookId,
    'member_id'  => $memberId,
    'issued_by'  => $_SESSION['user_id'],
    'issue_date' => $issueDate,
    'due_date'   => $dueDate,
    'notes'      => $notes ?: null,
]);

if ($txId) {
    $bookModel->decrementAvailable($bookId);
    setFlash('success', "Book \"{$book['title']}\" issued to {$member['name']} successfully.");
} else {
    setFlash('error', 'Failed to issue book. Please try again.');
}

header('Location: ' . $redirect);
exit;
