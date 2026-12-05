<?php
/**
 * User: Reserve a Book (Hold Queue)
 * For books that are currently unavailable
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/Reservation.php';

$pageTitle = 'Reserve a Book';
$bookModel = new Book();
$resModel  = new Reservation();
$user      = currentUser();

// Pre-select book if passed via URL
$preselectedBookId = (int)($_GET['book_id'] ?? 0);
$preselectedBook   = $preselectedBookId ? $bookModel->findById($preselectedBookId) : null;

// Category filter for book dropdown — only show unavailable books
$filterCat  = trim($_GET['cat'] ?? '');
$categories = $bookModel->getCategories();

$db     = getDB();
$sql    = "SELECT * FROM books WHERE available_copies = 0";
$params = [];
if ($filterCat) {
    $sql    .= " AND category = ?";
    $params[] = $filterCat;
}
$sql .= " ORDER BY title ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$unavailableBooks = $stmt->fetchAll();

// Category icons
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

<div class="row justify-content-center">
    <div class="col-lg-8">

        <!-- Info Banner -->
        <div class="alert alert-warning d-flex align-items-start gap-3 mb-4">
            <i class="bi bi-bookmark-heart-fill fs-3 text-warning mt-1"></i>
            <div>
                <strong>Book Reservation / Hold Queue</strong><br>
                <span class="small">
                    Reserve an unavailable book and you'll be automatically notified when it's returned.
                    Your position in the queue is shown so you know when to expect it.
                </span>
            </div>
        </div>

        <?php if ($preselectedBook): ?>
            <!-- Selected book preview -->
            <div class="card mb-4 border-warning">
                <div class="card-body d-flex gap-3 align-items-center">
                    <div class="book-cover" style="width:64px;height:64px;border-radius:10px;font-size:1.6rem;flex-shrink:0;">
                        <i class="<?= $catIcons[$preselectedBook['category']] ?? 'bi-book' ?>"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h6 class="fw-700 mb-0"><?= htmlspecialchars($preselectedBook['title']) ?></h6>
                        <p class="text-muted small mb-1">
                            <?= htmlspecialchars($preselectedBook['author']) ?> &nbsp;·&nbsp;
                            <span class="badge bg-light text-dark border"><?= htmlspecialchars($preselectedBook['category']) ?></span>
                        </p>
                        <span class="avail-badge unavailable">
                            <i class="bi bi-x-circle-fill"></i>Currently unavailable
                        </span>
                        <?php
                        $queueLen = $resModel->getQueueLength($preselectedBook['id']);
                        if ($queueLen > 0):
                        ?>
                            <span class="badge bg-warning text-dark ms-2">
                                <i class="bi bi-people me-1"></i><?= $queueLen ?> in queue
                            </span>
                        <?php endif; ?>
                    </div>
                    <a href="<?= BASE_URL ?>/user/books.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i>Change
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <i class="bi bi-bookmark-heart me-2 text-warning"></i>Place a Reservation / Hold
            </div>
            <div class="card-body">
                <form action="<?= BASE_URL ?>/actions/place_reservation.php"
                      method="POST">

                    <!-- Category Filter -->
                    <div class="mb-3">
                        <label class="form-label fw-600">Filter by Category</label>
                        <div class="category-tabs">
                            <a href="?<?= $preselectedBookId ? 'book_id='.$preselectedBookId.'&' : '' ?>cat="
                               class="cat-tab <?= $filterCat === '' ? 'active' : '' ?>">
                                <i class="bi bi-grid-3x3-gap"></i> All
                            </a>
                            <?php foreach ($categories as $cat): ?>
                                <a href="?<?= $preselectedBookId ? 'book_id='.$preselectedBookId.'&' : '' ?>cat=<?= urlencode($cat) ?>"
                                   class="cat-tab <?= $filterCat === $cat ? 'active' : '' ?>">
                                    <i class="<?= $catIcons[$cat] ?? 'bi-tag' ?>"></i>
                                    <?= htmlspecialchars($cat) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Book Selection -->
                    <div class="mb-3">
                        <label class="form-label fw-600">
                            Select Book to Reserve <span class="text-danger">*</span>
                        </label>
                        <?php if (empty($unavailableBooks)): ?>
                            <div class="alert alert-success">
                                <i class="bi bi-check-circle me-2"></i>
                                All books are currently available!
                                <a href="<?= BASE_URL ?>/user/borrow_request.php" class="alert-link">Submit a borrow request instead.</a>
                            </div>
                        <?php else: ?>
                            <select name="book_id" class="form-select" required>
                                <option value="">— Choose an unavailable book to reserve —</option>
                                <?php foreach ($unavailableBooks as $book): ?>
                                    <?php $qLen = $resModel->getQueueLength($book['id']); ?>
                                    <option value="<?= $book['id'] ?>"
                                        <?= $book['id'] == $preselectedBookId ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($book['title']) ?>
                                        — <?= htmlspecialchars($book['author']) ?>
                                        <?php if (!$filterCat): ?>
                                            (<?= htmlspecialchars($book['category']) ?>)
                                        <?php endif; ?>
                                        — ✗ Unavailable
                                        <?= $qLen > 0 ? ' · ' . $qLen . ' in queue' : ' · No queue' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">
                                <i class="bi bi-info-circle me-1"></i>
                                Only unavailable books are shown. For available books,
                                <a href="<?= BASE_URL ?>/user/borrow_request.php">submit a borrow request</a>.
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Note -->
                    <div class="mb-4">
                        <label class="form-label fw-600">
                            Note <span class="text-muted fw-400">(optional)</span>
                        </label>
                        <textarea name="note" class="form-control" rows="3"
                                  placeholder="e.g. Needed urgently for exam, any preferred pickup time…"></textarea>
                    </div>

                    <!-- Submit -->
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-warning px-4"
                                <?= empty($unavailableBooks) ? 'disabled' : '' ?>>
                            <i class="bi bi-bookmark-heart me-1"></i>Place Reservation
                        </button>
                        <a href="<?= BASE_URL ?>/user/my_reservations.php" class="btn btn-outline-secondary">
                            <i class="bi bi-list-ul me-1"></i>My Reservations
                        </a>
                        <a href="<?= BASE_URL ?>/user/books.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i>Back to Books
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- How it works -->
        <div class="card mt-3 border-0" style="background:#f8fafc;">
            <div class="card-body">
                <h6 class="fw-600 mb-3"><i class="bi bi-info-circle me-2 text-primary"></i>How Reservations Work</h6>
                <div class="row g-3">
                    <div class="col-sm-3 text-center">
                        <div class="step-circle">1</div>
                        <p class="small text-muted mt-2 mb-0">Select an unavailable book and place a hold</p>
                    </div>
                    <div class="col-sm-3 text-center">
                        <div class="step-circle">2</div>
                        <p class="small text-muted mt-2 mb-0">You join the queue — your position is tracked</p>
                    </div>
                    <div class="col-sm-3 text-center">
                        <div class="step-circle">3</div>
                        <p class="small text-muted mt-2 mb-0">When the book is returned, you are notified automatically</p>
                    </div>
                    <div class="col-sm-3 text-center">
                        <div class="step-circle">4</div>
                        <p class="small text-muted mt-2 mb-0">Collect within 3 days or the reservation expires</p>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
