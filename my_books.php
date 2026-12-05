<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$pageTitle = 'My Borrow Requests';
$db        = getDB();
$user      = currentUser();

$perPage = 10;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;
$status  = trim($_GET['status'] ?? '');

// Fetch this user's borrow requests
$sql    = "SELECT br.*, b.title as book_title, b.author, b.category
           FROM borrow_requests br
           JOIN books b ON br.book_id = b.id
           WHERE br.requested_by = ?";
$params = [$user['id']];
if ($status) {
    $sql    .= " AND br.status = ?";
    $params[] = $status;
}
$sql .= " ORDER BY br.requested_at DESC";

// Count
$countSql  = str_replace("SELECT br.*, b.title as book_title, b.author, b.category", "SELECT COUNT(*)", $sql);
$countStmt = $db->prepare($countSql);
$countStmt->execute($params);
$totalTx = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($totalTx / $perPage);

// Paginated
$sql .= " LIMIT $perPage OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Toolbar -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <form method="GET" class="d-flex flex-wrap gap-2">
        <select name="status" class="form-select" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Borrow Requests</option>
            <option value="pending"  <?= $status === 'pending'  ? 'selected' : '' ?>>Pending</option>
            <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Approved</option>
            <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Rejected</option>
        </select>
        <?php if ($status): ?>
            <a href="<?= BASE_URL ?>/user/my_books.php" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle me-1"></i>Clear
            </a>
        <?php endif; ?>
    </form>
    <a href="<?= BASE_URL ?>/user/borrow_request.php" class="btn btn-primary">
        <i class="bi bi-send me-1"></i>New Request
    </a>
</div>

<p class="text-muted small mb-3">
    Showing <?= min($offset+1, max($totalTx,1)) ?>–<?= min($offset+$perPage, $totalTx) ?> of <?= $totalTx ?> borrow requests
</p>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>#</th><th>Book</th><th>Requested</th><th>Status</th><th>Admin Response</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-5">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>No borrow requests found.
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($requests as $req): ?>
                            <tr>
                                <td class="text-muted">#<?= $req['id'] ?></td>
                                <td>
                                    <div class="fw-600"><?= htmlspecialchars($req['book_title']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($req['author']) ?></div>
                                    <?php if (!empty($req['borrow_days'])): ?>
                                        <span class="badge bg-primary-soft text-primary mt-1">
                                            <i class="bi bi-calendar me-1"></i><?= $req['borrow_days'] ?> days
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small"><?= date('M d, Y', strtotime($req['requested_at'])) ?></td>
                                <td>
                                    <?php
                                    $badgeClass = match($req['status']) {
                                        'pending'  => 'bg-warning text-dark',
                                        'approved' => 'bg-success text-white',
                                        'rejected' => 'bg-danger text-white',
                                        default    => 'bg-secondary text-white'
                                    };
                                    ?>
                                    <span class="badge <?= $badgeClass ?>"><?= ucfirst($req['status']) ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($req['admin_note'])): ?>
                                        <div class="p-2 rounded-2 small
                                            <?= $req['status'] === 'approved'
                                                ? 'bg-success-soft text-success border border-success-subtle'
                                                : 'bg-danger-soft text-danger border border-danger-subtle' ?>">
                                            <div class="fw-600 mb-1">
                                                <?= $req['status'] === 'approved'
                                                    ? '<i class="bi bi-check-circle-fill me-1"></i>Approved — Admin Note:'
                                                    : '<i class="bi bi-x-circle-fill me-1"></i>Rejected — Reason:' ?>
                                            </div>
                                            <?= htmlspecialchars($req['admin_note']) ?>
                                        </div>
                                    <?php elseif ($req['status'] === 'rejected'): ?>
                                        <div class="p-2 rounded-2 small bg-danger-soft text-danger border border-danger-subtle">
                                            <i class="bi bi-x-circle-fill me-1"></i>
                                            <strong>Request Rejected</strong> — No reason provided.
                                        </div>
                                    <?php elseif ($req['status'] === 'approved'): ?>
                                        <div class="p-2 rounded-2 small bg-success-soft text-success border border-success-subtle">
                                            <i class="bi bi-check-circle-fill me-1"></i>
                                            <strong>Request Approved</strong>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small">
                                            <i class="bi bi-hourglass me-1"></i>Awaiting admin response…
                                        </span>
                                    <?php endif; ?>
                                    <?php if (!empty($req['admin_document_path'])): ?>
                                        <a href="<?= BASE_URL ?>/<?= htmlspecialchars($req['admin_document_path']) ?>"
                                           target="_blank" class="btn btn-xs btn-outline-success mt-1">
                                            <i class="bi bi-file-earmark-check me-1"></i>View Doc
                                        </a>
                                    <?php endif; ?>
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
                    <a class="page-link" href="?page=<?= $page-1 ?>&status=<?= urlencode($status) ?>"><i class="bi bi-chevron-left"></i></a>
                </li>
                <?php for ($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
                    <li class="page-item <?= $i===$page?'active':'' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&status=<?= urlencode($status) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page>=$totalPages?'disabled':'' ?>">
                    <a class="page-link" href="?page=<?= $page+1 ?>&status=<?= urlencode($status) ?>"><i class="bi bi-chevron-right"></i></a>
                </li>
            </ul></nav>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
