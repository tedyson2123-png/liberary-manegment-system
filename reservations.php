<?php
/**
 * Admin: Reservations Management
 * View all reservations, manage queue, notify members
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

require_once __DIR__ . '/../models/Reservation.php';

$pageTitle = 'Reservations';
$resModel  = new Reservation();

// Expire stale notifications on every load
$resModel->expireOldNotifications();

$statusFilter = trim($_GET['status'] ?? '');
$perPage      = 15;
$page         = max(1, (int)($_GET['page'] ?? 1));
$offset       = ($page - 1) * $perPage;

$total      = $resModel->countAll($statusFilter);
$totalPages = (int)ceil($total / $perPage);
$reservations = $resModel->getAll($statusFilter, $perPage, $offset);

// Summary counts
$waitingCount  = $resModel->getWaitingCount();
$notifiedCount = $resModel->getNotifiedCount();
$totalCount    = $resModel->getTotalCount();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Page Header -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h4 class="fw-700 mb-1"><i class="bi bi-bookmark-heart me-2 text-primary"></i>Reservations</h4>
        <p class="text-muted small mb-0">Manage the book hold queue — notify members when books become available.</p>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <a href="?status=waiting" class="text-decoration-none">
            <div class="stat-card stat-card-link">
                <div class="stat-icon bg-warning-soft"><i class="bi bi-hourglass-split"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= $waitingCount ?></div>
                    <div class="stat-label">Waiting in Queue</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-4">
        <a href="?status=notified" class="text-decoration-none">
            <div class="stat-card stat-card-link">
                <div class="stat-icon bg-success-soft"><i class="bi bi-bell-fill"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= $notifiedCount ?></div>
                    <div class="stat-label">Notified (Pending Pickup)</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-4">
        <a href="?" class="text-decoration-none">
            <div class="stat-card stat-card-link">
                <div class="stat-icon bg-primary-soft"><i class="bi bi-bookmark-check"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= $totalCount ?></div>
                    <div class="stat-label">Total Reservations</div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Filter Tabs -->
<div class="d-flex flex-wrap gap-2 mb-3">
    <?php
    $tabs = [
        ''          => ['All',              'bi-list-ul',         'secondary'],
        'waiting'   => ['Waiting',          'bi-hourglass-split', 'warning'],
        'notified'  => ['Notified',         'bi-bell-fill',       'success'],
        'collected' => ['Collected',        'bi-check-circle',    'primary'],
        'cancelled' => ['Cancelled',        'bi-x-circle',        'danger'],
        'expired'   => ['Expired',          'bi-clock-history',   'secondary'],
    ];
    foreach ($tabs as $val => [$label, $icon, $color]):
    ?>
        <a href="?status=<?= urlencode($val) ?>"
           class="btn btn-sm btn-<?= $statusFilter === $val ? $color : 'outline-'.$color ?>">
            <i class="bi <?= $icon ?> me-1"></i><?= $label ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Reservations Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Book</th>
                        <th>Member</th>
                        <th>Requested By</th>
                        <th>Queue</th>
                        <th>Status</th>
                        <th>Reserved On</th>
                        <th>Expires</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reservations)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="bi bi-bookmark-x fs-2 d-block mb-2"></i>
                                No reservations found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($reservations as $res): ?>
                            <tr>
                                <td class="text-muted">#<?= $res['id'] ?></td>
                                <td>
                                    <div class="fw-600"><?= htmlspecialchars($res['book_title']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($res['author']) ?></div>
                                </td>
                                <td>
                                    <div class="fw-600"><?= htmlspecialchars($res['member_name']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($res['member_code']) ?></div>
                                    <?php if ($res['member_email']): ?>
                                        <div class="text-muted small">
                                            <i class="bi bi-envelope me-1"></i><?= htmlspecialchars($res['member_email']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small"><?= htmlspecialchars($res['reserved_by_name']) ?></td>
                                <td>
                                    <?php if (in_array($res['status'], ['waiting','notified'])): ?>
                                        <span class="badge bg-primary-soft text-primary fs-6 px-3 py-2">
                                            #<?= $res['queue_position'] ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $badge = match($res['status']) {
                                        'waiting'   => ['bg-warning text-dark',   'bi-hourglass-split', 'Waiting'],
                                        'notified'  => ['bg-success text-white',  'bi-bell-fill',       'Notified'],
                                        'collected' => ['bg-primary text-white',  'bi-check-circle',    'Collected'],
                                        'cancelled' => ['bg-danger text-white',   'bi-x-circle',        'Cancelled'],
                                        'expired'   => ['bg-secondary text-white','bi-clock-history',   'Expired'],
                                        default     => ['bg-secondary text-white','bi-question-circle', 'Unknown'],
                                    };
                                    ?>
                                    <span class="badge <?= $badge[0] ?>">
                                        <i class="bi <?= $badge[1] ?> me-1"></i><?= $badge[2] ?>
                                    </span>
                                </td>
                                <td class="text-muted small">
                                    <?= date('M d, Y', strtotime($res['created_at'])) ?>
                                </td>
                                <td class="text-muted small">
                                    <?php if ($res['expires_at']): ?>
                                        <?php $expired = strtotime($res['expires_at']) < time(); ?>
                                        <span class="<?= $expired ? 'text-danger fw-600' : '' ?>">
                                            <?= date('M d, Y', strtotime($res['expires_at'])) ?>
                                        </span>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-1 flex-wrap">
                                        <?php if ($res['status'] === 'waiting'): ?>
                                            <!-- Notify next in queue for this book -->
                                            <a href="<?= BASE_URL ?>/actions/notify_reservation.php?book_id=<?= $res['book_id'] ?>"
                                               class="btn btn-xs btn-success"
                                               title="Notify this member"
                                               onclick="return confirm('Notify <?= htmlspecialchars(addslashes($res['member_name'])) ?> that the book is ready?')">
                                                <i class="bi bi-bell me-1"></i>Notify
                                            </a>
                                        <?php endif; ?>
                                        <?php if (in_array($res['status'], ['waiting','notified'])): ?>
                                            <a href="<?= BASE_URL ?>/actions/cancel_reservation.php?id=<?= $res['id'] ?>"
                                               class="btn btn-xs btn-outline-danger"
                                               onclick="return confirm('Cancel this reservation?')">
                                                <i class="bi bi-x-circle me-1"></i>Cancel
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-transparent d-flex justify-content-center py-3">
            <nav><ul class="pagination mb-0">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page-1 ?>&status=<?= urlencode($statusFilter) ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
                <?php for ($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&status=<?= urlencode($statusFilter) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page+1 ?>&status=<?= urlencode($statusFilter) ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
            </ul></nav>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
