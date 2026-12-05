<?php
require_once __DIR__ . '/../config/session.php';
requireAdmin();
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/Member.php';

$pageTitle = 'Manage Books';
$bookModel = new Book();

$perPage    = 10;
$page       = max(1, (int)($_GET['page'] ?? 1));
$offset     = ($page - 1) * $perPage;
$search     = trim($_GET['search'] ?? '');
$category   = trim($_GET['category'] ?? '');
$filter     = trim($_GET['filter'] ?? '');

// If filter=available, only show books with available copies
if ($filter === 'available') {
    $db = getDB();
    $sql = "SELECT * FROM books WHERE available_copies > 0";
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
    $countSql = str_replace("SELECT *", "SELECT COUNT(*)", $sql);
    $totalBooks = (int)$db->prepare($countSql)->execute($params) ? (int)$db->prepare($countSql)->execute($params) : 0;
    $stmt = $db->prepare($countSql); $stmt->execute($params);
    $totalBooks = (int)$stmt->fetchColumn();
    $sql .= " ORDER BY title ASC LIMIT $perPage OFFSET $offset";
    $stmt2 = $db->prepare($sql); $stmt2->execute($params);
    $books = $stmt2->fetchAll();
    $totalPages = (int)ceil($totalBooks / $perPage);
} else {
    $books      = $bookModel->getAll($search, $category, $perPage, $offset);
    $totalBooks = $bookModel->countAll($search, $category);
    $totalPages = (int)ceil($totalBooks / $perPage);
}
$categories = $bookModel->getCategories();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Toolbar -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <?php if ($filter === 'available'): ?>
        <div class="alert alert-info d-flex align-items-center gap-2 mb-0 py-2 px-3" style="font-size:.85rem;">
            <i class="bi bi-funnel-fill"></i>
            Showing <strong>available books only</strong>
            <a href="<?= BASE_URL ?>/admin/books.php" class="ms-2 btn btn-sm btn-outline-secondary py-0">
                <i class="bi bi-x me-1"></i>Clear filter
            </a>
        </div>
    <?php endif; ?>
    <form method="GET" class="d-flex flex-wrap gap-2 flex-grow-1">
        <div class="search-bar flex-grow-1" style="max-width:320px;">
            <i class="bi bi-search"></i>
            <input type="text" name="search" class="form-control live-search"
                   placeholder="Search title, author, ISBN…"
                   value="<?= htmlspecialchars($search) ?>">
        </div>
        <select name="category" class="form-select" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($search || $category): ?>
            <a href="<?= BASE_URL ?>/admin/books.php" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle me-1"></i>Clear
            </a>
        <?php endif; ?>
    </form>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBookModal">
        <i class="bi bi-plus-lg me-1"></i>Add Book
    </button>
</div>

<p class="text-muted small mb-3">
    Showing <?= min($offset+1, max($totalBooks,1)) ?>–<?= min($offset+$perPage, $totalBooks) ?> of <?= $totalBooks ?> books
</p>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>#</th><th>Title & Author</th><th>ISBN</th><th>Category</th>
                        <th>Year</th><th>Copies</th><th>Availability</th><th>Softcopy</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($books)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-5">
                            <i class="bi bi-journals fs-2 d-block mb-2"></i>No books found.
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($books as $book): ?>
                            <tr>
                                <td class="text-muted"><?= $book['id'] ?></td>
                                <td>
                                    <div class="fw-600"><?= htmlspecialchars($book['title']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($book['author']) ?></div>
                                </td>
                                <td class="text-muted small"><?= htmlspecialchars($book['isbn'] ?? '—') ?></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($book['category']) ?></span></td>
                                <td><?= $book['published_year'] ?? '—' ?></td>
                                <td><?= $book['total_copies'] ?></td>
                                <td>
                                    <?php if ($book['available_copies'] > 0): ?>
                                        <span class="avail-badge available">
                                            <i class="bi bi-check-circle-fill"></i><?= $book['available_copies'] ?> available
                                        </span>
                                    <?php else: ?>
                                        <span class="avail-badge unavailable">
                                            <i class="bi bi-x-circle-fill"></i>Unavailable
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($book['softcopy_path'])): ?>
                                        <span class="badge bg-success-soft text-success">
                                            <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                                        </span>
                                    <?php else: ?>
                                        <button class="btn btn-xs btn-outline-warning"
                                                data-bs-toggle="modal" data-bs-target="#editBookModal"
                                                data-bs-book='<?= htmlspecialchars(json_encode($book), ENT_QUOTES) ?>'
                                                title="Upload PDF to enable Read Online">
                                            <i class="bi bi-upload me-1"></i>Upload PDF
                                        </button>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <button class="btn btn-icon btn-outline-primary btn-sm"
                                                data-bs-toggle="modal" data-bs-target="#editBookModal"
                                                data-bs-book='<?= htmlspecialchars(json_encode($book), ENT_QUOTES) ?>'
                                                title="Edit"><i class="bi bi-pencil"></i></button>
                                        <a href="<?= BASE_URL ?>/actions/delete_book.php?id=<?= $book['id'] ?>"
                                           class="btn btn-icon btn-outline-danger btn-sm"
                                           data-confirm="Delete book &quot;<?= htmlspecialchars($book['title']) ?>&quot;?"
                                           title="Delete"><i class="bi bi-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-transparent d-flex justify-content-center py-3">
            <nav><ul class="pagination mb-0">
                <li class="page-item <?= $page<=1?'disabled':'' ?>">
                    <a class="page-link" href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($category) ?>"><i class="bi bi-chevron-left"></i></a>
                </li>
                <?php for ($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
                    <li class="page-item <?= $i===$page?'active':'' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($category) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page>=$totalPages?'disabled':'' ?>">
                    <a class="page-link" href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($category) ?>"><i class="bi bi-chevron-right"></i></a>
                </li>
            </ul></nav>
        </div>
    <?php endif; ?>
</div>

<!-- Add Book Modal -->
<div class="modal fade" id="addBookModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/actions/add_book.php" method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2 text-primary"></i>Add New Book</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required placeholder="Book title">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">ISBN</label>
                            <input type="text" name="isbn" class="form-control" placeholder="978-…">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Author <span class="text-danger">*</span></label>
                            <input type="text" name="author" class="form-control" required placeholder="Author name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <input type="text" name="category" class="form-control" required list="categoryList" placeholder="e.g. Fiction">
                            <datalist id="categoryList">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat) ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Publisher</label>
                            <input type="text" name="publisher" class="form-control" placeholder="Publisher name">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Published Year</label>
                            <input type="number" name="published_year" class="form-control" min="1000" max="<?= date('Y') ?>" placeholder="<?= date('Y') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Total Copies <span class="text-danger">*</span></label>
                            <input type="number" name="total_copies" class="form-control" min="1" value="1" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Brief description…"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">
                                <i class="bi bi-file-earmark-pdf me-1 text-danger"></i>
                                Softcopy (PDF) for Online Reading
                                <span class="text-muted fw-400">(optional)</span>
                            </label>
                            <input type="file" name="softcopy" class="form-control" accept=".pdf,application/pdf">
                            <div class="form-text">Upload a PDF file (max 50 MB). Users will be able to read it online.</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Book</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Book Modal -->
<div class="modal fade" id="editBookModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/actions/edit_book.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" id="editBookId">
                <input type="hidden" name="remove_softcopy" id="removeSoftcopy" value="0">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2 text-primary"></i>Edit Book</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="editTitle" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">ISBN</label>
                            <input type="text" name="isbn" id="editIsbn" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Author <span class="text-danger">*</span></label>
                            <input type="text" name="author" id="editAuthor" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <input type="text" name="category" id="editCategory" class="form-control" required list="categoryList">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Publisher</label>
                            <input type="text" name="publisher" id="editPublisher" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Published Year</label>
                            <input type="number" name="published_year" id="editYear" class="form-control" min="1000" max="<?= date('Y') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Total Copies <span class="text-danger">*</span></label>
                            <input type="number" name="total_copies" id="editCopies" class="form-control" min="1" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="editDescription" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">
                                <i class="bi bi-file-earmark-pdf me-1 text-danger"></i>
                                Softcopy (PDF) for Online Reading
                            </label>
                            <div id="editSoftcopyExisting" class="d-none mb-2">
                                <div class="d-flex align-items-center gap-2 p-2 rounded border bg-success-soft">
                                    <i class="bi bi-file-earmark-check text-success fs-5"></i>
                                    <span class="small text-success fw-600">PDF uploaded</span>
                                    <button type="button" class="btn btn-sm btn-outline-danger ms-auto" id="removeSoftcopyBtn">
                                        <i class="bi bi-trash me-1"></i>Remove
                                    </button>
                                </div>
                            </div>
                            <input type="file" name="softcopy" id="editSoftcopyInput" class="form-control" accept=".pdf,application/pdf">
                            <div class="form-text">Leave empty to keep existing. Upload new PDF to replace (max 50 MB).</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('editBookModal')?.addEventListener('show.bs.modal', function (e) {
    const b = JSON.parse(e.relatedTarget.dataset.bsBook);
    document.getElementById('editBookId').value      = b.id;
    document.getElementById('editTitle').value       = b.title;
    document.getElementById('editIsbn').value        = b.isbn || '';
    document.getElementById('editAuthor').value      = b.author;
    document.getElementById('editCategory').value    = b.category;
    document.getElementById('editPublisher').value   = b.publisher || '';
    document.getElementById('editYear').value        = b.published_year || '';
    document.getElementById('editCopies').value      = b.total_copies;
    document.getElementById('editDescription').value = b.description || '';

    // Softcopy state
    document.getElementById('removeSoftcopy').value = '0';
    document.getElementById('editSoftcopyInput').value = '';
    if (b.softcopy_path) {
        document.getElementById('editSoftcopyExisting').classList.remove('d-none');
    } else {
        document.getElementById('editSoftcopyExisting').classList.add('d-none');
    }
});

document.getElementById('removeSoftcopyBtn')?.addEventListener('click', function () {
    document.getElementById('removeSoftcopy').value = '1';
    document.getElementById('editSoftcopyExisting').classList.add('d-none');
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
