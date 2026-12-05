<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$pageTitle = 'Borrow Requests';
$db        = getDB();

$filter = trim($_GET['filter'] ?? 'pending');

$sql = "SELECT br.*,
               b.title AS book_title, b.author, b.category, b.available_copies,
               m.name  AS member_name, m.member_id AS member_code,
               u.name  AS requested_by_name
        FROM borrow_requests br
        JOIN books   b ON br.book_id      = b.id
        JOIN members m ON br.member_id    = m.id
        JOIN users   u ON br.requested_by = u.id";

$params = [];
if ($filter && $filter !== 'all') {
    $sql .= " WHERE br.status = ?";
    $params[] = $filter;
}
$sql .= " ORDER BY br.requested_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Status counts
$cntStmt = $db->query("SELECT status, COUNT(*) AS cnt FROM borrow_requests GROUP BY status");
$counts  = array_column($cntStmt->fetchAll(), 'cnt', 'status');

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon bg-warning-soft"><i class="bi bi-hourglass-split"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= $counts['pending']  ?? 0 ?></div>
                <div class="stat-label">Pending</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-check-circle"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= $counts['approved'] ?? 0 ?></div>
                <div class="stat-label">Approved</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon bg-danger-soft"><i class="bi bi-x-circle"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= $counts['rejected'] ?? 0 ?></div>
                <div class="stat-label">Rejected</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Tabs -->
<div class="d-flex gap-2 mb-4 flex-wrap">
    <a href="?filter=pending"
       class="btn btn-sm <?= $filter === 'pending'  ? 'btn-warning text-dark' : 'btn-outline-warning' ?>">
        <i class="bi bi-hourglass-split me-1"></i>
        Pending <?= isset($counts['pending']) ? "({$counts['pending']})" : '(0)' ?>
    </a>
    <a href="?filter=approved"
       class="btn btn-sm <?= $filter === 'approved' ? 'btn-success' : 'btn-outline-success' ?>">
        <i class="bi bi-check-circle me-1"></i>Approved
    </a>
    <a href="?filter=rejected"
       class="btn btn-sm <?= $filter === 'rejected' ? 'btn-danger'  : 'btn-outline-danger' ?>">
        <i class="bi bi-x-circle me-1"></i>Rejected
    </a>
    <a href="?filter=all"
       class="btn btn-sm <?= $filter === 'all'      ? 'btn-secondary' : 'btn-outline-secondary' ?>">
        All
    </a>
</div>

<!-- Requests Table -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span>
            <i class="bi bi-inbox me-2 text-primary"></i>
            <?= ucfirst($filter) ?> Requests
        </span>
        <span class="text-muted small"><?= count($requests) ?> record<?= count($requests) !== 1 ? 's' : '' ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Book</th>
                        <th>Requested By</th>
                        <th>User Note & File</th>
                        <th>Date</th>
                        <th>Stock</th>
                        <th>Status & Admin Response</th>
                        <th style="min-width:130px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                No <?= $filter !== 'all' ? $filter : '' ?> requests found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $req): ?>
                            <tr>
                                <!-- # -->
                                <td class="text-muted small">#<?= $req['id'] ?></td>

                                <!-- Book -->
                                <td>
                                    <div class="fw-600"><?= htmlspecialchars($req['book_title']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($req['author']) ?></div>
                                    <span class="badge bg-light text-dark border small">
                                        <?= htmlspecialchars($req['category']) ?>
                                    </span>
                                </td>

                                <!-- Requested By -->
                                <td>
                                    <div class="fw-600 small"><?= htmlspecialchars($req['requested_by_name']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($req['member_name']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($req['member_code']) ?></div>
                                </td>

                                <!-- User Note & File -->
                                <td style="max-width:160px;">
                                    <?php if (!empty($req['note'])): ?>
                                        <p class="small text-muted mb-1">
                                            <i class="bi bi-chat-left-text me-1"></i>
                                            <?= htmlspecialchars($req['note']) ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if (!empty($req['document_path'])): ?>
                                        <a href="<?= BASE_URL ?>/<?= htmlspecialchars($req['document_path']) ?>"
                                           target="_blank"
                                           class="btn btn-xs btn-outline-primary">
                                            <i class="bi bi-file-earmark-arrow-down me-1"></i>User Doc
                                        </a>
                                    <?php elseif (empty($req['note'])): ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Date -->
                                <td class="text-muted small">
                                    <?= date('M d, Y', strtotime($req['requested_at'])) ?><br>
                                    <?= date('H:i',    strtotime($req['requested_at'])) ?>
                                    <?php if (!empty($req['borrow_days'])): ?>
                                        <br><span class="badge bg-primary-soft text-primary mt-1">
                                            <i class="bi bi-calendar me-1"></i><?= $req['borrow_days'] ?> days
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Stock -->
                                <td>
                                    <?php if ($req['available_copies'] > 0): ?>
                                        <span class="avail-badge available">
                                            <i class="bi bi-check-circle-fill"></i>
                                            <?= $req['available_copies'] ?> avail.
                                        </span>
                                    <?php else: ?>
                                        <span class="avail-badge unavailable">
                                            <i class="bi bi-x-circle-fill"></i>None
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Status & Admin Response -->
                                <td style="max-width:200px;">
                                    <?php if ($req['status'] === 'pending'): ?>
                                        <span class="badge-status badge-issued">Pending</span>
                                    <?php elseif ($req['status'] === 'approved'): ?>
                                        <span class="badge-status badge-returned">✓ Approved</span>
                                    <?php else: ?>
                                        <span class="badge-status badge-overdue">✗ Rejected</span>
                                    <?php endif; ?>

                                    <?php if (!empty($req['admin_note'])): ?>
                                        <div class="mt-1 p-2 rounded-2 small
                                            <?= $req['status'] === 'approved' ? 'bg-success-soft text-success' : 'bg-danger-soft text-danger' ?>">
                                            <i class="bi bi-chat-left-text me-1"></i>
                                            <?= htmlspecialchars($req['admin_note']) ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($req['admin_document_path'])): ?>
                                        <a href="<?= BASE_URL ?>/<?= htmlspecialchars($req['admin_document_path']) ?>"
                                           target="_blank"
                                           class="btn btn-xs btn-outline-success mt-1">
                                            <i class="bi bi-file-earmark-check me-1"></i>Admin Doc
                                        </a>
                                    <?php endif; ?>

                                    <?php if (!empty($req['responded_at'])): ?>
                                        <div class="text-muted" style="font-size:.68rem;margin-top:4px;">
                                            <?= date('M d, Y H:i', strtotime($req['responded_at'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Action -->
                                <td>
                                    <?php if ($req['status'] === 'pending'): ?>
                                        <button class="btn btn-sm btn-success mb-1 w-100"
                                                data-bs-toggle="modal"
                                                data-bs-target="#respondModal"
                                                data-req-id="<?= $req['id'] ?>"
                                                data-action="approved"
                                                data-book="<?= htmlspecialchars($req['book_title'], ENT_QUOTES) ?>"
                                                data-requester="<?= htmlspecialchars($req['requested_by_name'], ENT_QUOTES) ?>">
                                            <i class="bi bi-check-lg me-1"></i>Approve
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger w-100"
                                                data-bs-toggle="modal"
                                                data-bs-target="#respondModal"
                                                data-req-id="<?= $req['id'] ?>"
                                                data-action="rejected"
                                                data-book="<?= htmlspecialchars($req['book_title'], ENT_QUOTES) ?>"
                                                data-requester="<?= htmlspecialchars($req['requested_by_name'], ENT_QUOTES) ?>">
                                            <i class="bi bi-x-lg me-1"></i>Reject
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted small">Responded</span>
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

<!-- ══════════════════════════════════════════════
     RESPOND MODAL — message + file attachment
     ══════════════════════════════════════════════ -->
<div class="modal fade" id="respondModal" tabindex="-1" aria-labelledby="respondModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/actions/respond_borrow_request.php"
                  method="POST"
                  enctype="multipart/form-data"
                  id="respondForm">

                <input type="hidden" name="request_id" id="modalReqId">
                <input type="hidden" name="action"     id="modalAction">
                <input type="hidden" name="filter"     value="<?= htmlspecialchars($filter) ?>">

                <!-- Header -->
                <div class="modal-header" id="modalHeader">
                    <h5 class="modal-title" id="respondModalLabel">Respond to Request</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <!-- Body -->
                <div class="modal-body">

                    <!-- Request info banner -->
                    <div class="alert d-flex gap-3 align-items-start" id="modalAlert">
                        <i class="bi bi-book fs-4 flex-shrink-0"></i>
                        <div>
                            <div class="fw-600" id="modalBook"></div>
                            <div class="small text-muted">Requested by: <span id="modalRequester"></span></div>
                        </div>
                    </div>

                    <!-- Response message -->
                    <div class="mb-3">
                        <label class="form-label fw-600">
                            Response Message
                            <span class="text-muted fw-400 small">(optional — shown to the user)</span>
                        </label>
                        <textarea name="admin_note"
                                  id="modalNote"
                                  class="form-control"
                                  rows="3"
                                  placeholder="e.g. Book is ready for pickup on Monday at 9am…"></textarea>
                    </div>

                    <!-- File attachment -->
                    <div class="mb-2">
                        <label class="form-label fw-600">
                            Attach Response Document
                            <span class="text-muted fw-400 small">(optional — PDF, Word, Image, max 5 MB)</span>
                        </label>

                        <div class="response-upload-box" id="adminUploadBox">
                            <!-- Hidden real input -->
                            <input type="file"
                                   name="admin_document"
                                   id="adminDocInput"
                                   accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                                   style="display:none;">

                            <!-- Click target -->
                            <div class="response-upload-placeholder" id="adminPlaceholder">
                                <i class="bi bi-cloud-upload fs-3 text-muted d-block mb-1"></i>
                                <p class="text-muted small mb-1">
                                    <strong>Click to choose a file</strong> or drag &amp; drop here
                                </p>
                                <p class="text-muted small mb-0">PDF · Word · JPG · PNG — max 5 MB</p>
                            </div>

                            <!-- Preview after selection -->
                            <div class="response-upload-preview d-none" id="adminPreview">
                                <i class="bi bi-file-earmark-check fs-3 text-success d-block mb-1"></i>
                                <p class="fw-600 small mb-0" id="adminFileName"></p>
                                <p class="text-muted small mb-2" id="adminFileSize"></p>
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        id="adminRemoveFile">
                                    <i class="bi bi-x me-1"></i>Remove file
                                </button>
                            </div>
                        </div>

                        <div class="form-text mt-1">
                            <i class="bi bi-shield-check me-1 text-success"></i>
                            The user will see a download link for this document in their My Requests page.
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" class="btn" id="modalSubmitBtn">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════
     JAVASCRIPT
     ══════════════════════════════════════════════ -->
<script>
(function () {
    const modal       = document.getElementById('respondModal');
    const reqIdInput  = document.getElementById('modalReqId');
    const actionInput = document.getElementById('modalAction');
    const bookEl      = document.getElementById('modalBook');
    const reqEl       = document.getElementById('modalRequester');
    const alertEl     = document.getElementById('modalAlert');
    const titleEl     = document.getElementById('respondModalLabel');
    const noteEl      = document.getElementById('modalNote');
    const submitBtn   = document.getElementById('modalSubmitBtn');

    const uploadBox   = document.getElementById('adminUploadBox');
    const fileInput   = document.getElementById('adminDocInput');
    const placeholder = document.getElementById('adminPlaceholder');
    const preview     = document.getElementById('adminPreview');
    const fileNameEl  = document.getElementById('adminFileName');
    const fileSizeEl  = document.getElementById('adminFileSize');
    const removeBtn   = document.getElementById('adminRemoveFile');

    // ── Open modal ──────────────────────────────
    modal?.addEventListener('show.bs.modal', function (e) {
        const btn      = e.relatedTarget;
        const action   = btn.dataset.action;
        const isApprove = action === 'approved';

        reqIdInput.value  = btn.dataset.reqId;
        actionInput.value = action;
        bookEl.textContent = btn.dataset.book;
        reqEl.textContent  = btn.dataset.requester;

        titleEl.textContent      = isApprove ? '✅ Approve Request' : '❌ Reject Request';
        alertEl.className        = 'alert d-flex gap-3 align-items-start ' + (isApprove ? 'alert-success' : 'alert-danger');
        submitBtn.className      = 'btn ' + (isApprove ? 'btn-success' : 'btn-danger');
        submitBtn.textContent    = isApprove ? 'Approve' : 'Reject';
        noteEl.value             = '';
        noteEl.placeholder       = isApprove
            ? 'e.g. Book is ready for pickup on Monday at 9am…'
            : 'e.g. Book is currently unavailable, please try again next week…';

        // Reset file upload
        resetUpload();
    });

    // ── Upload box click ─────────────────────────
    uploadBox?.addEventListener('click', function (e) {
        if (e.target !== removeBtn && !removeBtn?.contains(e.target)) {
            fileInput.click();
        }
    });

    // ── File selected ────────────────────────────
    fileInput?.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            const f = this.files[0];
            if (f.size > 5 * 1024 * 1024) {
                alert('File is too large. Maximum allowed size is 5 MB.');
                this.value = '';
                return;
            }
            fileNameEl.textContent = f.name;
            fileSizeEl.textContent = (f.size / 1024).toFixed(1) + ' KB';
            placeholder.classList.add('d-none');
            preview.classList.remove('d-none');
        }
    });

    // ── Remove file ──────────────────────────────
    removeBtn?.addEventListener('click', function (e) {
        e.stopPropagation();
        resetUpload();
    });

    // ── Drag & drop ──────────────────────────────
    uploadBox?.addEventListener('dragover',  e => { e.preventDefault(); uploadBox.classList.add('drag-over'); });
    uploadBox?.addEventListener('dragleave', ()  => uploadBox.classList.remove('drag-over'));
    uploadBox?.addEventListener('drop', function (e) {
        e.preventDefault();
        uploadBox.classList.remove('drag-over');
        if (e.dataTransfer.files.length) {
            fileInput.files = e.dataTransfer.files;
            fileInput.dispatchEvent(new Event('change'));
        }
    });

    function resetUpload() {
        fileInput.value = '';
        placeholder.classList.remove('d-none');
        preview.classList.add('d-none');
        fileNameEl.textContent = '';
        fileSizeEl.textContent = '';
    }
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
