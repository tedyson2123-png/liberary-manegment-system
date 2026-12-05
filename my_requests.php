<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$pageTitle = 'My Requests';
$db        = getDB();
$userId    = (int)$_SESSION['user_id'];

$filter = trim($_GET['filter'] ?? '');

$sql = "SELECT br.*, b.title as book_title, b.author, b.category, b.available_copies,
               m.name as member_name, m.member_id as member_code
        FROM borrow_requests br
        JOIN books b   ON br.book_id   = b.id
        JOIN members m ON br.member_id = m.id
        WHERE br.requested_by = ?";
$params = [$userId];

if ($filter) {
    $sql .= " AND br.status = ?";
    $params[] = $filter;
}
$sql .= " ORDER BY br.requested_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Counts
$counts = $db->prepare("SELECT status, COUNT(*) as cnt FROM borrow_requests WHERE requested_by = ? GROUP BY status");
$counts->execute([$userId]);
$statusCounts = array_column($counts->fetchAll(), 'cnt', 'status');

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Summary -->
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon bg-warning-soft"><i class="bi bi-hourglass-split"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= $statusCounts['pending'] ?? 0 ?></div>
                <div class="stat-label">Pending</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-check-circle"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= $statusCounts['approved'] ?? 0 ?></div>
                <div class="stat-label">Approved</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon bg-danger-soft"><i class="bi bi-x-circle"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= $statusCounts['rejected'] ?? 0 ?></div>
                <div class="stat-label">Rejected</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Tabs -->
<div class="d-flex gap-2 mb-4 flex-wrap">
    <a href="?" class="btn btn-sm <?= $filter === '' ? 'btn-primary' : 'btn-outline-secondary' ?>">All</a>
    <a href="?filter=pending"  class="btn btn-sm <?= $filter === 'pending'  ? 'btn-warning text-dark' : 'btn-outline-warning' ?>">
        <i class="bi bi-hourglass-split me-1"></i>Pending
    </a>
    <a href="?filter=approved" class="btn btn-sm <?= $filter === 'approved' ? 'btn-success' : 'btn-outline-success' ?>">
        <i class="bi bi-check-circle me-1"></i>Approved
    </a>
    <a href="?filter=rejected" class="btn btn-sm <?= $filter === 'rejected' ? 'btn-danger' : 'btn-outline-danger' ?>">
        <i class="bi bi-x-circle me-1"></i>Rejected
    </a>
    <a href="<?= BASE_URL ?>/user/borrow_request.php" class="btn btn-sm btn-primary ms-auto">
        <i class="bi bi-plus-lg me-1"></i>New Request
    </a>
</div>

<!-- Requests List -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Book</th>
                        <th>Member</th>
                        <th>Requested</th>
                        <th>Status</th>
                        <th>Admin Response</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                No requests yet.
                                <a href="<?= BASE_URL ?>/user/borrow_request.php" class="d-block mt-2 btn btn-sm btn-primary">
                                    <i class="bi bi-send me-1"></i>Make your first request
                                </a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $req): ?>
                            <tr>
                                <td class="text-muted">#<?= $req['id'] ?></td>
                                <td>
                                    <div class="fw-600"><?= htmlspecialchars($req['book_title']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($req['author']) ?></div>
                                    <span class="badge bg-light text-dark border small"><?= htmlspecialchars($req['category']) ?></span>
                                </td>
                                <td>
                                    <div class="fw-600"><?= htmlspecialchars($req['member_name']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($req['member_code']) ?></div>
                                </td>
                                <td class="text-muted small">
                                    <?= date('M d, Y', strtotime($req['requested_at'])) ?><br>
                                    <span class="text-muted"><?= date('H:i', strtotime($req['requested_at'])) ?></span>
                                </td>
                                <td>
                                    <?php if ($req['status'] === 'pending'): ?>
                                        <span class="badge-status badge-issued">Pending</span>
                                    <?php elseif ($req['status'] === 'approved'): ?>
                                        <span class="badge-status badge-returned">Approved ✓</span>
                                    <?php else: ?>
                                        <span class="badge-status badge-overdue">Rejected ✗</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($req['admin_note']): ?>
                                        <div class="p-2 rounded-2 small mb-2
                                            <?= $req['status'] === 'approved'
                                                ? 'bg-success-soft text-success border border-success-subtle'
                                                : 'bg-danger-soft text-danger border border-danger-subtle' ?>">
                                            <div class="fw-600 mb-1">
                                                <?php if ($req['status'] === 'approved'): ?>
                                                    <i class="bi bi-check-circle-fill me-1"></i>Approved — Admin Note:
                                                <?php else: ?>
                                                    <i class="bi bi-x-circle-fill me-1"></i>Rejected — Reason:
                                                <?php endif; ?>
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
                                    <?php elseif ($req['status'] === 'pending'): ?>
                                        <span class="text-muted small">
                                            <i class="bi bi-hourglass me-1"></i>Awaiting response…
                                        </span>
                                    <?php endif; ?>
                                    <?php if (!empty($req['admin_document_path'])): ?>
                                        <a href="<?= BASE_URL ?>/<?= htmlspecialchars($req['admin_document_path']) ?>"
                                           target="_blank"
                                           class="btn btn-sm btn-outline-primary mt-1">
                                            <i class="bi bi-file-earmark-arrow-down me-1"></i>Admin Document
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
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
