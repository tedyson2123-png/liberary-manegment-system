<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();
require_once __DIR__ . '/../models/Book.php';

$pageTitle = 'Request a Book';
$bookModel = new Book();

// Pre-select book if passed via URL
$preselectedBookId = (int)($_GET['book_id'] ?? 0);
$preselectedBook   = $preselectedBookId ? $bookModel->findById($preselectedBookId) : null;

// Category filter for book dropdown
$filterCat  = trim($_GET['cat'] ?? '');
$categories = $bookModel->getCategories();

// Load books — filtered by category if selected
$allBooks = $bookModel->getAll('', $filterCat, 0, 0);

// Category icons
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

<div class="row justify-content-center">
    <div class="col-lg-8">

        <?php if ($preselectedBook): ?>
            <!-- Selected book preview -->
            <div class="card mb-4 border-primary">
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
                        <?php if ($preselectedBook['available_copies'] > 0): ?>
                            <span class="avail-badge available">
                                <i class="bi bi-check-circle-fill"></i>
                                <?= $preselectedBook['available_copies'] ?> / <?= $preselectedBook['total_copies'] ?> available
                            </span>
                        <?php else: ?>
                            <span class="avail-badge unavailable">
                                <i class="bi bi-x-circle-fill"></i>Currently unavailable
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
                <i class="bi bi-send me-2 text-primary"></i>Submit Borrow Request
            </div>
            <div class="card-body">
                <form action="<?= BASE_URL ?>/actions/submit_borrow_request.php"
                      method="POST">

                    <!-- ── STEP 1: Category Filter ── -->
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

                    <!-- ── STEP 2: Book Selection ── -->
                    <div class="mb-3">
                        <label class="form-label fw-600">
                            Select Book <span class="text-danger">*</span>
                            <?php if ($filterCat): ?>
                                <span class="badge bg-primary-soft text-primary ms-1"><?= htmlspecialchars($filterCat) ?></span>
                            <?php endif; ?>
                        </label>
                        <select name="book_id" class="form-select" required>
                            <option value="">— Choose a book —</option>
                            <?php foreach ($allBooks as $book): ?>
                                <option value="<?= $book['id'] ?>"
                                    <?= $book['id'] == $preselectedBookId ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($book['title']) ?>
                                    — <?= htmlspecialchars($book['author']) ?>
                                    <?php if (!$filterCat): ?>
                                        (<?= htmlspecialchars($book['category']) ?>)
                                    <?php endif; ?>
                                    — <?= $book['available_copies'] > 0
                                            ? '✓ '.$book['available_copies'].' available'
                                            : '✗ Unavailable' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">
                            <i class="bi bi-info-circle me-1"></i>
                            You can request unavailable books — admin will notify you when ready.
                        </div>
                    </div>

                    <!-- ── STEP 3: Borrow Period ── -->
                    <div class="mb-3">
                        <label class="form-label fw-600">
                            Borrow Period <span class="text-danger">*</span>
                        </label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ([7 => '1 Week', 14 => '2 Weeks', 21 => '3 Weeks', 30 => '1 Month'] as $days => $label): ?>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio"
                                           name="borrow_days" id="period_<?= $days ?>"
                                           value="<?= $days ?>"
                                           <?= $days === 14 ? 'checked' : '' ?> required>
                                    <label class="form-check-label" for="period_<?= $days ?>">
                                        <?= $label ?>
                                        <small class="text-muted">(<?= $days ?> days)</small>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="form-text">
                            <i class="bi bi-calendar-check me-1"></i>
                            Due date will be calculated from the day the admin approves your request.
                        </div>
                    </div>

                    <!-- ── STEP 4: Note to Admin ── -->
                    <div class="mb-3">
                        <label class="form-label fw-600">
                            Note to Admin
                            <span class="text-muted fw-400">(optional)</span>
                        </label>
                        <textarea name="note" class="form-control" rows="3"
                                  placeholder="e.g. Needed for research project, preferred pickup date, urgency…"></textarea>
                    </div>

                    <!-- Submit -->
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-send me-1"></i>Submit Request
                        </button>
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
                <h6 class="fw-600 mb-3"><i class="bi bi-info-circle me-2 text-primary"></i>How it works</h6>
                <div class="row g-3">
                    <div class="col-sm-3 text-center">
                        <div class="step-circle">1</div>
                        <p class="small text-muted mt-2 mb-0">Select a book & submit request</p>
                    </div>
                    <div class="col-sm-3 text-center">
                        <div class="step-circle">2</div>
                        <p class="small text-muted mt-2 mb-0">Admin reviews your request</p>
                    </div>
                    <div class="col-sm-3 text-center">
                        <div class="step-circle">3</div>
                        <p class="small text-muted mt-2 mb-0">You receive approval or rejection</p>
                    </div>
                    <div class="col-sm-3 text-center">
                        <div class="step-circle">4</div>
                        <p class="small text-muted mt-2 mb-0">Collect book from library</p>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
