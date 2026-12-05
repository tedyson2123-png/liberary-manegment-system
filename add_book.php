<?php
require_once __DIR__ . '/../config/session.php';
requireAdmin();
require_once __DIR__ . '/../models/Book.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

$title         = trim($_POST['title'] ?? '');
$author        = trim($_POST['author'] ?? '');
$isbn          = trim($_POST['isbn'] ?? '');
$category      = trim($_POST['category'] ?? '');
$publisher     = trim($_POST['publisher'] ?? '');
$publishedYear = (int)($_POST['published_year'] ?? 0);
$totalCopies   = (int)($_POST['total_copies'] ?? 1);
$description   = trim($_POST['description'] ?? '');

$errors = [];
if (empty($title))    $errors[] = 'Book title is required.';
if (empty($author))   $errors[] = 'Author name is required.';
if (empty($category)) $errors[] = 'Category is required.';
if ($totalCopies < 1) $errors[] = 'Total copies must be at least 1.';
if ($publishedYear && ($publishedYear < 1000 || $publishedYear > (int)date('Y'))) {
    $errors[] = 'Please enter a valid published year.';
}

if (!empty($errors)) {
    setFlash('error', implode(' ', $errors));
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

$bookModel = new Book();

if (!empty($isbn) && $bookModel->findByIsbn($isbn)) {
    setFlash('error', 'A book with this ISBN already exists.');
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

// Handle softcopy PDF upload
$softcopyPath = null;
if (!empty($_FILES['softcopy']['name'])) {
    $file     = $_FILES['softcopy'];
    $allowed  = ['application/pdf'];
    $maxSize  = 50 * 1024 * 1024; // 50 MB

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

    $ext          = 'pdf';
    $safeName     = preg_replace('/[^a-z0-9_-]/', '_', strtolower($title));
    $filename     = $safeName . '_' . time() . '.' . $ext;
    $destination  = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        setFlash('error', 'Failed to upload softcopy file.');
        header('Location: ' . BASE_URL . '/admin/books.php');
        exit;
    }

    $softcopyPath = 'uploads/softcopies/' . $filename;
}

$bookId = $bookModel->create([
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

if ($bookId) {
    setFlash('success', "Book \"$title\" added successfully." . ($softcopyPath ? ' Softcopy uploaded.' : ''));
} else {
    setFlash('error', 'Failed to add book. Please try again.');
}

header('Location: ' . BASE_URL . '/admin/books.php');
exit;
