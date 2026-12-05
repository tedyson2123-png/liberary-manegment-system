<?php
require_once __DIR__ . '/../config/session.php';
requireAdmin();
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/Member.php';

$pageTitle   = 'Reports';
$bookModel   = new Book();
$memberModel = new Member();
$db          = getDB();

$totalBooks     = $bookModel->getTotalCount();
$availableBooks = $bookModel->getAvailableCount();
$totalMembers   = $memberModel->getTotalCount();
$activeMembers  = $memberModel->getActiveCount();

// Borrow request stats
$pendingCount  = (int)$db->query("SELECT COUNT(*) FROM borrow_requests WHERE status='pending'")->fetchColumn();
$approvedCount = (int)$db->query("SELECT COUNT(*) FROM borrow_requests WHERE status='approved'")->fetchColumn();
$rejectedCount = (int)$db->query("SELECT COUNT(*) FROM borrow_requests WHERE status='rejected'")->fetchColumn();
$totalRequests = $pendingCount + $approvedCount + $rejectedCount;

// Most requested books (from borrow_requests)
$topBooks = $db->query(
    "SELECT b.title, b.author, COUNT(br.id) as borrow_count
     FROM borrow_requests br
     JOIN books b ON br.book_id = b.id
     GROUP BY b.id ORDER BY borrow_count DESC LIMIT 10"
)->fetchAll();

// Most active users (from borrow_requests)
$topUsers = $db->query(
    "SELECT u.name, u.email, COUNT(br.id) as borrow_count
     FROM borrow_requests br
     JOIN users u ON br.requested_by = u.id
     GROUP BY u.id ORDER BY borrow_count DESC LIMIT 10"
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-primary-soft"><i class="bi bi-journals"></i></div>
            <div class="stat-info"><div class="stat-value"><?= number_format($totalBooks) ?></div><div class="stat-label">Total Books</div></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-info-soft"><i class="bi bi-book"></i></div>
            <div class="stat-info"><div class="stat-value"><?= number_format($availableBooks) ?></div><div class="stat-label">Available Books</div></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-people"></i></div>
            <div class="stat-info"><div class="stat-value"><?= number_format($totalMembers) ?></div><div class="stat-label">Total Members</div></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-warning-soft"><i class="bi bi-inbox"></i></div>
            <div class="stat-info"><div class="stat-value"><?= number_format($totalRequests) ?></div><div class="stat-label">Total Requests</div></div>
        </div>
    </div>
</div>

<!-- Request Status Summary -->
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon bg-warning-soft"><i class="bi bi-hourglass-split"></i></div>
            <div class="stat-info"><div class="stat-value"><?= number_format($pendingCount) ?></div><div class="stat-label">Pending</div></div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-check-circle"></i></div>
            <div class="stat-info"><div class="stat-value"><?= number_format($approvedCount) ?></div><div class="stat-label">Approved</div></div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon bg-danger-soft"><i class="bi bi-x-circle"></i></div>
            <div class="stat-info"><div class="stat-value"><?= number_format($rejectedCount) ?></div><div class="stat-label">Rejected</div></div>
        </div>
    </div>
</div>

<!-- Top Books & Users -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-trophy me-2 text-warning"></i>Most Requested Books</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>#</th><th>Title</th><th>Author</th><th>Requests</th></tr></thead>
                        <tbody>
                            <?php if (empty($topBooks)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">No data yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($topBooks as $i => $book): ?>
                                    <tr>
                                        <td class="text-muted"><?= $i+1 ?></td>
                                        <td class="fw-600"><?= htmlspecialchars($book['title']) ?></td>
                                        <td class="text-muted small"><?= htmlspecialchars($book['author']) ?></td>
                                        <td><span class="badge bg-primary-soft text-primary fw-600"><?= $book['borrow_count'] ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-person-check me-2 text-success"></i>Most Active Users</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>#</th><th>User</th><th>Email</th><th>Requests</th></tr></thead>
                        <tbody>
                            <?php if (empty($topUsers)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">No data yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($topUsers as $i => $u): ?>
                                    <tr>
                                        <td class="text-muted"><?= $i+1 ?></td>
                                        <td class="fw-600"><?= htmlspecialchars($u['name']) ?></td>
                                        <td class="text-muted small"><?= htmlspecialchars($u['email']) ?></td>
                                        <td><span class="badge bg-success-soft text-success fw-600"><?= $u['borrow_count'] ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
