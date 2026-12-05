<?php
require_once __DIR__ . '/../config/session.php';
requireLogin();
require_once __DIR__ . '/../models/User.php';

$pageTitle = 'My Profile';
$userModel = new User();
$user      = $userModel->findById((int)$_SESSION['user_id']);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row g-4">
    <!-- Profile Card -->
    <div class="col-lg-4">
        <div class="card text-center p-4">
            <div class="user-avatar mx-auto mb-3" style="width:72px;height:72px;font-size:1.8rem;">
                <?= strtoupper(substr($user['name'], 0, 1)) ?>
            </div>
            <h5 class="fw-700 mb-1"><?= htmlspecialchars($user['name']) ?></h5>
            <p class="text-muted small mb-2"><?= htmlspecialchars($user['email']) ?></p>
            <span class="badge bg-primary-soft text-primary px-3 py-1 rounded-pill">
                <?= ucfirst($user['role']) ?>
            </span>
            <hr>
            <p class="text-muted small mb-0">
                <i class="bi bi-calendar me-1"></i>
                Member since <?= date('M Y', strtotime($user['created_at'])) ?>
            </p>
        </div>
    </div>

    <!-- Edit Profile -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-pencil me-2 text-primary"></i>Edit Profile</div>
            <div class="card-body">
                <form action="<?= BASE_URL ?>/actions/edit_profile.php" method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required
                                   value="<?= htmlspecialchars($user['name']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" required
                                   value="<?= htmlspecialchars($user['email']) ?>">
                        </div>
                        <div class="col-12">
                            <hr class="my-1">
                            <p class="text-muted small mb-2">Leave password fields blank to keep current password.</p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">New Password</label>
                            <input type="password" name="password" class="form-control"
                                   placeholder="Min. 8 characters">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control"
                                   placeholder="Repeat new password">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>Save Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
