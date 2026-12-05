<?php
require_once __DIR__ . '/../config/session.php';
requireAdmin(); // Only admins can delete books
require_once __DIR__ . '/../models/Book.php';

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    setFlash('error', 'Invalid book ID.');
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

$bookModel = new Book();
$book      = $bookModel->findById($id);

if (!$book) {
    setFlash('error', 'Book not found.');
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

if ($book['available_copies'] < $book['total_copies']) {
    setFlash('error', 'Cannot delete book — some copies are currently issued.');
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

if ($bookModel->delete($id)) {
    setFlash('success', "Book \"{$book['title']}\" deleted successfully.");
} else {
    setFlash('error', 'Failed to delete book. Please try again.');
}

header('Location: ' . BASE_URL . '/admin/books.php');
exit;
