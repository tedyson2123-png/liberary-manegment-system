<?php
/**
 * User: My Reservations
 * Shows the current user's book hold/reservation queue entries
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

require_once __DIR__ . '/../models/Reservation.php';

$pageTitle = 'My Reservations';
$resModel  = new Reservation();
$user      = currentUser();

// Expire any stale notifications first
$resModel->expireOldNotifications();

$statusFilter = trim($_GET['status'] ?? '');
$reservations = $resModel->getByUser($user['id'], $statusFilter);

// Counts per status for summary cards
$allRes      = $resModel->getByUser($user['id']);
$countWait   = count(array_filter($allRes, fn($r) => $r['status'] === 'waiting'));
$countNotify = count(array_filter($allRes, fn($r) => $r['status'] === 'notified'));
$countDone   = count(array_filter($allRes, fn($r) => in_array($r['status'], ['collected','cancelled','expired'])));

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Page Header -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h4 class="fw-700 mb-1"><i class="bi bi-bookmark-heart me-2 text-primary"></i>My Reservations</h4>
        <p class="text-muted small mb-0">Books you have placed a hold on — you'll be notified when they become available.</p>
    </div>
    <a href="<?= BASE_URL ?>/user/available_books.php" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i>Reserve a Book
    </a>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <a href="?status=waiting" class="text-decoration-none">
            <div class="stat-card stat-card-link">
                <div class="stat-icon bg-warning-soft"><i class="bi bi-hourglass-split"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= $countWait ?></div>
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
                    <div class="stat-value"><?= $countNotify ?></div>
                    <div class="stat-label">Ready to Collect</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-4">
        <a href="?" class="text-decoration-none">
            <div class="stat-card stat-card-link">
                <div class="stat-icon bg-primary-soft"><i class="bi bi-bookmark-check"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= count($allRes) ?></div>
                    <div class="stat-label">Total Reservations</div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Filter Tabs -->
<div class="card mb-3 border-0 bg-transparent p-0">
    <div class="d-flex flex-wrap gap-2">
        <?php
        $tabs = [
            ''          => ['All',              'bi-list-ul',         'secondary'],
            'waiting'   => ['Waiting',          'bi-hourglass-split', 'warning'],
            'notified'  => ['Ready to Collect', 'bi-bell-fill',       'success'],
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
                        <th>Queue Position</th>
                        <th>Status</th>
                        <th>Reserved On</th>
                        <th>Expires</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reservations)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-bookmark-x fs-2 d-block mb-2"></i>
                                No reservations found.
                                <a href="<?= BASE_URL ?>/user/available_books.php" class="btn btn-sm btn-primary mt-2 d-block mx-auto" style="width:fit-content;">
                                    <i class="bi bi-search me-1"></i>Browse Books
                                </a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($reservations as $res): ?>
                            <tr>
                                <td class="text-muted">#<?= $res['id'] ?></td>
                                <td>
                                    <div class="fw-600"><?= htmlspecialchars($res['book_title']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($res['author']) ?></div>
                                    <span class="badge bg-light text-dark border small"><?= htmlspecialchars($res['category']) ?></span>
                                </td>
                                <td>
                                    <?php if (in_array($res['status'], ['waiting','notified'])): ?>
                                        <span class="badge bg-primary-soft text-primary fs-6 px-3 py-2">
                                            #<?= $res['queue_position'] ?>
                                        </span>
                                        <div class="text-muted small mt-1">in queue</div>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $badge = match($res['status']) {
                                        'waiting'   => ['bg-warning text-dark',  'bi-hourglass-split', 'Waiting'],
                                        'notified'  => ['bg-success text-white', 'bi-bell-fill',       'Ready to Collect'],
                                        'collected' => ['bg-primary text-white', 'bi-check-circle',    'Collected'],
                                        'cancelled' => ['bg-danger text-white',  'bi-x-circle',        'Cancelled'],
                                        'expired'   => ['bg-secondary text-white','bi-clock-history',  'Expired'],
                                        default     => ['bg-secondary text-white','bi-question-circle','Unknown'],
                                    };
                                    ?>
                                    <span class="badge <?= $badge[0] ?>">
                                        <i class="bi <?= $badge[1] ?> me-1"></i><?= $badge[2] ?>
                                    </span>
                                    <?php if ($res['status'] === 'notified' && $res['expires_at']): ?>
                                        <div class="text-danger small mt-1">
                                            <i class="bi bi-clock me-1"></i>
                                            Collect by <?= date('M d, Y', strtotime($res['expires_at'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small">
                                    <?= date('M d, Y', strtotime($res['created_at'])) ?>
                                </td>
                                <td class="text-muted small">
                                    <?= $res['expires_at'] ? date('M d, Y', strtotime($res['expires_at'])) : '—' ?>
                                </td>
                                <td>
                                    <?php if (in_array($res['status'], ['waiting','notified'])): ?>
                                        <a href="<?= BASE_URL ?>/actions/cancel_reservation.php?id=<?= $res['id'] ?>"
                                           class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('Cancel this reservation for \'<?= htmlspecialchars(addslashes($res['book_title'])) ?>\'?')">
                                            <i class="bi bi-x-circle me-1"></i>Cancel
                                        </a>
                                    <?php elseif ($res['status'] === 'notified'): ?>
                                        <a href="<?= BASE_URL ?>/user/borrow_request.php?book_id=<?= $res['book_id'] ?>"
                                           class="btn btn-sm btn-success">
                                            <i class="bi bi-send me-1"></i>Borrow Now
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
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

<!-- How it works -->
<div class="card mt-4 border-0" style="background:#f8fafc;">
    <div class="card-body">
        <h6 class="fw-600 mb-3"><i class="bi bi-info-circle me-2 text-primary"></i>How Reservations Work</h6>
        <div class="row g-3">
            <div class="col-sm-3 text-center">
                <div class="step-circle">1</div>
                <p class="small text-muted mt-2 mb-0">Find an unavailable book and click <strong>Reserve</strong></p>
            </div>
            <div class="col-sm-3 text-center">
                <div class="step-circle">2</div>
                <p class="small text-muted mt-2 mb-0">You join the <strong>queue</strong> — your position is shown</p>
            </div>
            <div class="col-sm-3 text-center">
                <div class="step-circle">3</div>
                <p class="small text-muted mt-2 mb-0">When the book is returned, you are <strong>notified</strong> automatically</p>
            </div>
            <div class="col-sm-3 text-center">
                <div class="step-circle">4</div>
                <p class="small text-muted mt-2 mb-0">Collect within <strong>3 days</strong> or the reservation expires</p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
