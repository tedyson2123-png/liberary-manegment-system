<?php
require_once __DIR__ . '/../config/session.php';
requireLogin();
require_once __DIR__ . '/../models/Book.php';

$bookModel = new Book();
$bookId    = (int)($_GET['id'] ?? 0);
$book      = $bookId ? $bookModel->findById($bookId) : null;

if (!$book || empty($book['softcopy_path'])) {
    setFlash('error', 'This book does not have an online softcopy available.');
    header('Location: ' . BASE_URL . '/user/books.php');
    exit;
}

// Verify the file actually exists on disk
$filePath = __DIR__ . '/../' . $book['softcopy_path'];
if (!file_exists($filePath)) {
    setFlash('error', 'The softcopy file could not be found. Please contact the library.');
    header('Location: ' . BASE_URL . '/user/books.php');
    exit;
}

$pageTitle = 'Read: ' . $book['title'];

$catIcons = [
    'Fiction'     => 'bi-book',
    'Non-Fiction' => 'bi-journal-text',
    'Science'     => 'bi-flask',
    'Technology'  => 'bi-cpu',
    'History'     => 'bi-hourglass',
    'Biography'   => 'bi-person-lines-fill',
    'Self-Help'   => 'bi-lightbulb',
    'Children'    => 'bi-stars',
    'Reference'   => 'bi-bookmark-star',
    'Arts'        => 'bi-palette',
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Book Info Bar -->
<div class="d-flex align-items-center gap-3 mb-3 flex-wrap">
    <div class="book-cover" style="width:52px;height:52px;border-radius:10px;font-size:1.4rem;flex-shrink:0;">
        <i class="<?= $catIcons[$book['category']] ?? 'bi-book' ?>"></i>
    </div>
    <div class="flex-grow-1">
        <h5 class="fw-700 mb-0"><?= htmlspecialchars($book['title']) ?></h5>
        <p class="text-muted small mb-0">
            <?= htmlspecialchars($book['author']) ?>
            &nbsp;·&nbsp;
            <span class="badge bg-light text-dark border"><?= htmlspecialchars($book['category']) ?></span>
            <?php if ($book['published_year']): ?>
                &nbsp;·&nbsp; <?= $book['published_year'] ?>
            <?php endif; ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/user/borrow_request.php?book_id=<?= $book['id'] ?>"
           class="btn btn-sm btn-outline-primary">
            <i class="bi bi-send me-1"></i>Borrow Physical Copy
        </a>
        <a href="<?= BASE_URL ?>/user/books.php" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>
</div>

<!-- PDF Viewer -->
<div class="card p-0 overflow-hidden" style="height: calc(100vh - 220px); min-height: 500px;">
    <div class="card-header d-flex align-items-center justify-content-between py-2">
        <span class="small fw-600">
            <i class="bi bi-file-earmark-pdf me-2 text-danger"></i>
            <?= htmlspecialchars($book['title']) ?> — Online Reader
        </span>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/user/serve_book.php?id=<?= $book['id'] ?>"
               target="_blank"
               class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrows-fullscreen me-1"></i>Open Full Screen
            </a>
        </div>
    </div>
    <iframe
        src="<?= BASE_URL ?>/user/serve_book.php?id=<?= $book['id'] ?>#toolbar=1&navpanes=1&scrollbar=1"
        class="w-100 h-100 border-0"
        title="<?= htmlspecialchars($book['title']) ?>"
        allowfullscreen>
        <p class="p-4 text-muted">
            Your browser does not support inline PDF viewing.
            <a href="<?= BASE_URL ?>/user/serve_book.php?id=<?= $book['id'] ?>" target="_blank">
                Click here to open the PDF.
            </a>
        </p>
    </iframe>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
