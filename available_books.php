<?php
require_once __DIR__ . '/../config/session.php';
requireLogin();
require_once __DIR__ . '/../models/Book.php';

$pageTitle = 'Available Books';
$bookModel = new Book();

$search     = trim($_GET['search'] ?? '');
$category   = trim($_GET['category'] ?? '');
$categories = $bookModel->getCategories();

// Only available books
$db   = getDB();
$sql  = "SELECT * FROM books WHERE available_copies > 0";
$params = [];
if ($search) {
    $sql .= " AND (title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
    $like = "%$search%";
    $params = [$like, $like, $like];
}
if ($category) {
    $sql .= " AND category = ?";
    $params[] = $category;
}
$sql .= " ORDER BY title ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$catIcons = [
    'Fiction'        => 'bi-book',
    'Non-Fiction'    => 'bi-journal-text',
    'Science'        => 'bi-flask',
    'Technology'     => 'bi-cpu',
    'History'        => 'bi-hourglass',
    'Biography'      => 'bi-person-lines-fill',
    'Self-Help'      => 'bi-lightbulb',
    'Children'       => 'bi-stars',
    'Reference'      => 'bi-bookmark-star',
    'Arts'           => 'bi-palette',
    'Academic Books' => 'bi-mortarboard',
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Summary Banner -->
<div class="alert alert-success d-flex align-items-center gap-3 mb-4">
    <i class="bi bi-check-circle-fill fs-3"></i>
    <div>
        <strong><?= count($books) ?> books</strong> are currently available to borrow.
        <span class="text-muted small ms-2">Click "Request" to submit a borrow request.</span>
    </div>
</div>

<!-- Category Tabs -->
<div class="category-tabs mb-4">
    <a href="<?= BASE_URL ?>/user/available_books.php" class="cat-tab <?= $category === '' ? 'active' : '' ?>">
        <i class="bi bi-grid-3x3-gap"></i> All
    </a>
    <?php foreach ($categories as $cat): ?>
        <a href="?category=<?= urlencode($cat) ?>" class="cat-tab <?= $category === $cat ? 'active' : '' ?>">
            <i class="<?= $catIcons[$cat] ?? 'bi-tag' ?>"></i> <?= htmlspecialchars($cat) ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Search -->
<form method="GET" class="d-flex gap-2 mb-4">
    <?php if ($category): ?>
        <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
    <?php endif; ?>
    <div class="search-bar flex-grow-1" style="max-width:380px;">
        <i class="bi bi-search"></i>
        <input type="text" name="search" class="form-control live-search"
               placeholder="Search available books…"
               value="<?= htmlspecialchars($search) ?>">
    </div>
    <?php if ($search || $category): ?>
        <a href="<?= BASE_URL ?>/user/available_books.php" class="btn btn-outline-secondary">
            <i class="bi bi-x-circle me-1"></i>Clear
        </a>
    <?php endif; ?>
</form>

<!-- Books Grid -->
<div class="row g-3">
    <?php if (empty($books)): ?>
        <div class="col-12">
            <div class="card text-center py-5">
                <i class="bi bi-book fs-1 text-muted d-block mb-2"></i>
                <p class="text-muted">No available books match your search.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($books as $book): ?>
            <div class="col-sm-6 col-md-4 col-xl-3">
                <!-- Entire card is clickable and opens the choice modal -->
                <div class="card h-100 book-card border-success-subtle"
                     style="cursor:pointer;"
                     data-bs-toggle="modal"
                     data-bs-target="#bookChoiceModal"
                     data-book-id="<?= $book['id'] ?>"
                     data-book-title="<?= htmlspecialchars($book['title'], ENT_QUOTES) ?>"
                     data-book-author="<?= htmlspecialchars($book['author'], ENT_QUOTES) ?>"
                     data-has-softcopy="<?= !empty($book['softcopy_path']) ? '1' : '0' ?>">
                    <div class="book-cover">
                        <i class="<?= $catIcons[$book['category']] ?? 'bi-book' ?>"></i>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <h6 class="fw-600 mb-1 text-truncate"><?= htmlspecialchars($book['title']) ?></h6>
                        <p class="text-muted small mb-1"><?= htmlspecialchars($book['author']) ?></p>
                        <span class="badge bg-light text-dark border small mb-2 w-fit">
                            <i class="<?= $catIcons[$book['category']] ?? 'bi-tag' ?> me-1"></i>
                            <?= htmlspecialchars($book['category']) ?>
                        </span>
                        <?php if ($book['description']): ?>
                            <p class="text-muted small text-truncate-2 mb-2"><?= htmlspecialchars($book['description']) ?></p>
                        <?php endif; ?>
                        <div class="mt-auto d-flex align-items-center justify-content-between">
                            <span class="avail-badge available">
                                <i class="bi bi-check-circle-fill"></i>
                                <?= $book['available_copies'] ?> / <?= $book['total_copies'] ?>
                            </span>
                            <span class="text-muted small"><i class="bi bi-hand-index me-1"></i>Click to choose</span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- ── Book Choice Modal ── -->
<div class="modal fade" id="bookChoiceModal" tabindex="-1" aria-labelledby="bookChoiceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:8px;border:none;">
            <div class="modal-header" style="background:var(--primary);color:#fff;border-radius:8px 8px 0 0;border-bottom:3px solid var(--accent);">
                <h5 class="modal-title" id="bookChoiceModalLabel">
                    <i class="bi bi-book-half me-2"></i><span id="modalBookTitle">Book Title</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center py-4">
                <p class="text-muted mb-1" id="modalBookAuthor"></p>
                <p class="fw-600 mb-4" style="color:var(--primary);">What would you like to do with this book?</p>
                <div class="d-flex gap-3 justify-content-center flex-wrap">
                    <!-- Borrow -->
                    <a id="modalBorrowBtn"
                       href="#"
                       class="d-flex flex-column align-items-center gap-2 p-4 rounded-3 text-decoration-none"
                       style="background:#dce8f7;color:var(--primary);min-width:130px;border:2px solid transparent;transition:all .2s;">
                        <i class="bi bi-send" style="font-size:2rem;"></i>
                        <span class="fw-700">Borrow</span>
                        <small class="text-muted" style="font-size:.75rem;">Request to borrow</small>
                    </a>
                    <!-- Read Online -->
                    <a id="modalReadBtn"
                       href="#"
                       class="d-flex flex-column align-items-center gap-2 p-4 rounded-3 text-decoration-none"
                       style="background:#d1fae5;color:#065f46;min-width:130px;border:2px solid transparent;transition:all .2s;">
                        <i class="bi bi-book" style="font-size:2rem;"></i>
                        <span class="fw-700">Read Online</span>
                        <small class="text-muted" style="font-size:.75rem;">Read digital copy</small>
                    </a>
                </div>
                <!-- shown when no softcopy available -->
                <p id="modalNoSoftcopy" class="text-muted small mt-3 d-none">
                    <i class="bi bi-info-circle me-1"></i>No digital copy available for this book.
                </p>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('bookChoiceModal');
    if (!modal) return;
    modal.addEventListener('show.bs.modal', function (e) {
        var card       = e.relatedTarget;
        var id         = card.dataset.bookId;
        var title      = card.dataset.bookTitle;
        var author     = card.dataset.bookAuthor;
        var hasSoft    = card.dataset.hasSoftcopy === '1';
        var base       = '<?= BASE_URL ?>';

        document.getElementById('modalBookTitle').textContent  = title;
        document.getElementById('modalBookAuthor').textContent = author;
        document.getElementById('modalBorrowBtn').href         = base + '/user/borrow_request.php?book_id=' + id;

        var readBtn      = document.getElementById('modalReadBtn');
        var noSoftcopy   = document.getElementById('modalNoSoftcopy');

        if (hasSoft) {
            readBtn.href                  = base + '/user/read_book.php?id=' + id;
            readBtn.style.opacity         = '1';
            readBtn.style.pointerEvents   = 'auto';
            noSoftcopy.classList.add('d-none');
        } else {
            readBtn.href                  = '#';
            readBtn.style.opacity         = '.4';
            readBtn.style.pointerEvents   = 'none';
            noSoftcopy.classList.remove('d-none');
        }
    });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
