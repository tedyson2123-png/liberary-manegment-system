<?php
require_once __DIR__ . '/../config/session.php';
requireAdmin();
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/../models/User.php';

$pageTitle   = 'Admin Dashboard';
$bookModel   = new Book();
$memberModel = new Member();
$userModel   = new User();
$db          = getDB();

$totalBooks     = $bookModel->getTotalCount();
$availableBooks = $bookModel->getAvailableCount();
$totalMembers   = $memberModel->getTotalCount();
$activeMembers  = $memberModel->getActiveCount();
$totalUsers     = count($userModel->getAll());

// Borrow request counts
$pendingCount  = (int)$db->query("SELECT COUNT(*) FROM borrow_requests WHERE status='pending'")->fetchColumn();
$approvedCount = (int)$db->query("SELECT COUNT(*) FROM borrow_requests WHERE status='approved'")->fetchColumn();

// Recent borrow requests
$recentRequests = $db->query(
    "SELECT br.*, u.name as user_name, b.title as book_title
     FROM borrow_requests br
     JOIN users u ON br.requested_by = u.id
     JOIN books b ON br.book_id = b.id
     ORDER BY br.requested_at DESC LIMIT 8"
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Admin Stats -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <a href="<?= BASE_URL ?>/admin/books.php" class="text-decoration-none">
            <div class="stat-card stat-card-link">
                <div class="stat-icon bg-primary-soft"><i class="bi bi-journals"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= number_format($totalBooks) ?></div>
                    <div class="stat-label">Total Books</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="<?= BASE_URL ?>/admin/books.php" class="text-decoration-none">
            <div class="stat-card stat-card-link">
                <div class="stat-icon bg-info-soft"><i class="bi bi-book"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= number_format($availableBooks) ?></div>
                    <div class="stat-label">Available Books</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="<?= BASE_URL ?>/user/members.php" class="text-decoration-none">
            <div class="stat-card stat-card-link">
                <div class="stat-icon bg-success-soft"><i class="bi bi-people"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= number_format($totalMembers) ?></div>
                    <div class="stat-label">Total Members</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="<?= BASE_URL ?>/admin/borrow_requests.php" class="text-decoration-none">
            <div class="stat-card stat-card-link">
                <div class="stat-icon bg-warning-soft"><i class="bi bi-hourglass-split"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= number_format($pendingCount) ?></div>
                    <div class="stat-label">Pending Requests</div>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <a href="<?= BASE_URL ?>/user/members.php?status=active" class="text-decoration-none">
            <div class="stat-card stat-card-link">
                <div class="stat-icon bg-success-soft"><i class="bi bi-person-check"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= number_format($activeMembers) ?></div>
                    <div class="stat-label">Active Members</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="<?= BASE_URL ?>/admin/borrow_requests.php?status=approved" class="text-decoration-none">
            <div class="stat-card stat-card-link">
                <div class="stat-icon bg-success-soft"><i class="bi bi-check-circle"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= number_format($approvedCount) ?></div>
                    <div class="stat-label">Approved Requests</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="<?= BASE_URL ?>/admin/users.php" class="text-decoration-none">
            <div class="stat-card stat-card-link">
                <div class="stat-icon bg-primary-soft"><i class="bi bi-shield-check"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= number_format($totalUsers) ?></div>
                    <div class="stat-label">System Users</div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Admin Quick Actions -->
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header"><i class="bi bi-lightning me-2 text-primary"></i>Admin Quick Actions</div>
            <div class="card-body d-flex flex-wrap gap-2">
                <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-outline-primary">
                    <i class="bi bi-people-fill me-1"></i>Manage Users
                </a>
                <a href="<?= BASE_URL ?>/admin/books.php" class="btn btn-outline-success">
                    <i class="bi bi-journals me-1"></i>Manage Books
                </a>
                <a href="<?= BASE_URL ?>/admin/borrow_requests.php" class="btn btn-outline-warning">
                    <i class="bi bi-inbox me-1"></i>Borrow Requests
                </a>
                <a href="<?= BASE_URL ?>/admin/reports.php" class="btn btn-outline-secondary">
                    <i class="bi bi-bar-chart-line me-1"></i>View Reports
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Recent Borrow Requests -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-inbox me-2 text-primary"></i>Recent Borrow Requests</span>
        <a href="<?= BASE_URL ?>/admin/borrow_requests.php" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>#</th><th>User</th><th>Book</th><th>Requested</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($recentRequests)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No borrow requests yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentRequests as $req): ?>
                            <tr>
                                <td class="text-muted">#<?= $req['id'] ?></td>
                                <td class="fw-600"><?= htmlspecialchars($req['user_name']) ?></td>
                                <td><?= htmlspecialchars($req['book_title']) ?></td>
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
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
