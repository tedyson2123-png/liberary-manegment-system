<?php
require_once __DIR__ . '/../config/session.php';
requireAdmin();
require_once __DIR__ . '/../models/Book.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

$id            = (int)($_POST['id'] ?? 0);
$title         = trim($_POST['title'] ?? '');
$author        = trim($_POST['author'] ?? '');
$isbn          = trim($_POST['isbn'] ?? '');
$category      = trim($_POST['category'] ?? '');
$publisher     = trim($_POST['publisher'] ?? '');
$publishedYear = (int)($_POST['published_year'] ?? 0);
$totalCopies   = (int)($_POST['total_copies'] ?? 1);
$description   = trim($_POST['description'] ?? '');

if (!$id) {
    setFlash('error', 'Invalid book ID.');
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

$errors = [];
if (empty($title))    $errors[] = 'Book title is required.';
if (empty($author))   $errors[] = 'Author name is required.';
if (empty($category)) $errors[] = 'Category is required.';
if ($totalCopies < 1) $errors[] = 'Total copies must be at least 1.';

if (!empty($errors)) {
    setFlash('error', implode(' ', $errors));
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

$bookModel   = new Book();
$existingBook = $bookModel->findById($id);

if (!$existingBook) {
    setFlash('error', 'Book not found.');
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

if (!empty($isbn) && $bookModel->findByIsbn($isbn, $id)) {
    setFlash('error', 'Another book with this ISBN already exists.');
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

// Handle softcopy PDF upload (keep existing if no new file uploaded)
$softcopyPath = $existingBook['softcopy_path'];

if (!empty($_FILES['softcopy']['name'])) {
    $file    = $_FILES['softcopy'];
    $allowed = ['application/pdf'];
    $maxSize = 50 * 1024 * 1024; // 50 MB

    if (!in_array($file['type'], $allowed)) {
        setFlash('error', 'Softcopy must be a PDF file.');
        header('Location: ' . BASE_URL . '/admin/books.php');
        exit;
    }
    if ($file['size'] > $maxSize) {
        setFlash('error', 'Softcopy PDF must be under 50 MB.');
        header('Location: ' . BASE_URL . '/admin/books.php');
        exit;
    }

    $uploadDir = __DIR__ . '/../uploads/softcopies/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $safeName    = preg_replace('/[^a-z0-9_-]/', '_', strtolower($title));
    $filename    = $safeName . '_' . time() . '.pdf';
    $destination = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        setFlash('error', 'Failed to upload softcopy file.');
        header('Location: ' . BASE_URL . '/admin/books.php');
        exit;
    }

    // Delete old softcopy if it exists
    if ($softcopyPath && file_exists(__DIR__ . '/../' . $softcopyPath)) {
        unlink(__DIR__ . '/../' . $softcopyPath);
    }

    $softcopyPath = 'uploads/softcopies/' . $filename;
}

// Allow removing softcopy
if (isset($_POST['remove_softcopy']) && $_POST['remove_softcopy'] === '1') {
    if ($softcopyPath && file_exists(__DIR__ . '/../' . $softcopyPath)) {
        unlink(__DIR__ . '/../' . $softcopyPath);
    }
    $softcopyPath = null;
}

$updated = $bookModel->update($id, [
    'isbn'           => $isbn ?: null,
    'title'          => $title,
    'author'         => $author,
    'category'       => $category,
    'publisher'      => $publisher ?: null,
    'published_year' => $publishedYear ?: null,
    'total_copies'   => $totalCopies,
    'description'    => $description ?: null,
    'softcopy_path'  => $softcopyPath,
]);

if ($updated) {
    setFlash('success', "Book \"$title\" updated successfully.");
} else {
    setFlash('error', 'Failed to update book. Please try again.');
}

header('Location: ' . BASE_URL . '/admin/books.php');
exit;
