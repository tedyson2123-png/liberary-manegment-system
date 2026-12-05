<?php
require_once __DIR__ . '/../config/session.php';
requireAdmin();
require_once __DIR__ . '/../models/Transaction.php';

$pageTitle = 'Fine Management';
$txModel   = new Transaction();
$txModel->updateOverdueStatus();

$db = getDB();

// Summary
$totalFines   = $txModel->getTotalFines();
$paidFines    = (float)$db->query("SELECT COALESCE(SUM(fine_amount),0) FROM transactions WHERE fine_paid = 1 AND fine_amount > 0")->fetchColumn();
$unpaidCount  = (int)$db->query("SELECT COUNT(*) FROM transactions WHERE fine_paid = 0 AND fine_amount > 0")->fetchColumn();

// All transactions with fines
$fineFilter = trim($_GET['filter'] ?? '');
$sql = "SELECT t.*, b.title as book_title, m.name as member_name, m.member_id as member_code
        FROM transactions t
        JOIN books b ON t.book_id = b.id
        JOIN members m ON t.member_id = m.id
        WHERE t.fine_amount > 0";
if ($fineFilter === 'unpaid') $sql .= " AND t.fine_paid = 0";
if ($fineFilter === 'paid')   $sql .= " AND t.fine_paid = 1";
$sql .= " ORDER BY t.created_at DESC";
$fines = $db->query($sql)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon bg-danger-soft"><i class="bi bi-currency-dollar"></i></div>
            <div class="stat-info">
                <div class="stat-value">ETB <?= number_format($totalFines, 2) ?></div>
                <div class="stat-label">Unpaid Fines</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-check-circle"></i></div>
            <div class="stat-info">
                <div class="stat-value">ETB <?= number_format($paidFines, 2) ?></div>
                <div class="stat-label">Collected Fines</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon bg-warning-soft"><i class="bi bi-exclamation-circle"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= $unpaidCount ?></div>
                <div class="stat-label">Pending Cases</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="d-flex gap-2 mb-4">
    <a href="?filter=" class="btn btn-sm <?= $fineFilter === '' ? 'btn-primary' : 'btn-outline-secondary' ?>">All</a>
    <a href="?filter=unpaid" class="btn btn-sm <?= $fineFilter === 'unpaid' ? 'btn-danger' : 'btn-outline-danger' ?>">Unpaid</a>
    <a href="?filter=paid"   class="btn btn-sm <?= $fineFilter === 'paid'   ? 'btn-success' : 'btn-outline-success' ?>">Paid</a>
</div>

<!-- Fines Table -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-cash-coin me-2 text-danger"></i>Fine Records</span>
        <span class="text-muted small"><?= count($fines) ?> records</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Book</th>
                        <th>Member</th>
                        <th>Due Date</th>
                        <th>Return Date</th>
                        <th>Fine Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($fines)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-check-circle text-success fs-2 d-block mb-2"></i>
                                No fines found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($fines as $f): ?>
                            <tr>
                                <td class="text-muted">#<?= $f['id'] ?></td>
                                <td class="fw-600"><?= htmlspecialchars($f['book_title']) ?></td>
                                <td>
                                    <div class="fw-600"><?= htmlspecialchars($f['member_name']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($f['member_code']) ?></div>
                                </td>
                                <td class="text-danger small fw-600"><?= date('M d, Y', strtotime($f['due_date'])) ?></td>
                                <td class="small text-muted">
                                    <?= $f['return_date'] ? date('M d, Y', strtotime($f['return_date'])) : '—' ?>
                                </td>
                                <td>
                                    <span class="fw-700 <?= $f['fine_paid'] ? 'text-success' : 'text-danger' ?>">
                                        ETB <?= number_format($f['fine_amount'], 2) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($f['fine_paid']): ?>
                                        <span class="badge-status badge-returned">Paid</span>
                                    <?php else: ?>
                                        <span class="badge-status badge-overdue">Unpaid</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!$f['fine_paid']): ?>
                                        <a href="<?= BASE_URL ?>/actions/mark_fine_paid.php?id=<?= $f['id'] ?>"
                                           class="btn btn-sm btn-success"
                                           data-confirm="Mark fine of ETB <?= number_format($f['fine_amount'], 2) ?> as paid for &quot;<?= htmlspecialchars($f['member_name']) ?>&quot;?">
                                            <i class="bi bi-check-lg me-1"></i>Mark Paid
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">Collected</span>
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
