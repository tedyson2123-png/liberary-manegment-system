<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . (isAdmin() ? '/admin/dashboard.php' : '/user/books.php'));
    exit;
}

$token = trim($_GET['token'] ?? '');
$error = getFlash('error');

// Validate token
$tokenValid = false;
$tokenEmail = '';

if ($token) {
    $db   = getDB();
    $stmt = $db->prepare(
        "SELECT * FROM password_resets
         WHERE token = ? AND used = 0 AND expires_at > NOW()
         LIMIT 1"
    );
    $stmt->execute([$token]);
    $reset = $stmt->fetch();

    if ($reset) {
        $tokenValid = true;
        $tokenEmail = $reset['email'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — LibraryMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">

        <?php if (!$token || !$tokenValid): ?>
            <!-- Invalid / expired token -->
            <div class="text-center">
                <div class="auth-logo" style="background:#ef4444;">
                    <i class="bi bi-x-circle"></i>
                </div>
                <h1 class="auth-title">Link Expired</h1>
                <p class="text-muted mb-4">
                    This password reset link is invalid or has expired.<br>
                    Reset links are valid for <strong>1 hour</strong>.
                </p>
                <a href="<?= BASE_URL ?>/forgot_password.php" class="btn btn-primary w-100 mb-3">
                    <i class="bi bi-arrow-repeat me-2"></i>Request a New Link
                </a>
                <a href="<?= BASE_URL ?>/login.php" class="text-muted small">
                    <i class="bi bi-arrow-left me-1"></i>Back to Login
                </a>
            </div>

        <?php else: ?>
            <!-- Valid token — show reset form -->
            <div class="auth-logo" style="background:#10b981;">
                <i class="bi bi-shield-lock"></i>
            </div>
            <h1 class="auth-title">Set New Password</h1>
            <p class="auth-subtitle">Choose a strong password for <strong><?= htmlspecialchars($tokenEmail) ?></strong></p>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>/actions/reset_password_process.php" method="POST" novalidate>
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0">
                            <i class="bi bi-lock text-muted"></i>
                        </span>
                        <input type="password" id="newPassword" name="password"
                               class="form-control border-start-0"
                               placeholder="Min. 8 characters" required minlength="8">
                        <button class="btn btn-outline-secondary" type="button" id="toggleNew">
                            <i class="bi bi-eye" id="eyeNew"></i>
                        </button>
                    </div>
                    <!-- Password strength indicator -->
                    <div class="mt-2">
                        <div class="progress" style="height:4px;">
                            <div class="progress-bar" id="strengthBar" style="width:0%;transition:.3s;"></div>
                        </div>
                        <small class="text-muted" id="strengthText"></small>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Confirm New Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0">
                            <i class="bi bi-lock-fill text-muted"></i>
                        </span>
                        <input type="password" id="confirmPassword" name="confirm_password"
                               class="form-control border-start-0"
                               placeholder="Repeat new password" required>
                    </div>
                    <small class="text-danger d-none" id="matchError">Passwords do not match.</small>
                </div>

                <button type="submit" class="btn btn-success w-100 py-2 fw-600" id="submitBtn">
                    <i class="bi bi-check-circle me-2"></i>Reset Password
                </button>
            </form>

            <div class="text-center mt-3">
                <a href="<?= BASE_URL ?>/login.php" class="text-muted small">
                    <i class="bi bi-arrow-left me-1"></i>Back to Login
                </a>
            </div>
        <?php endif; ?>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Toggle password visibility
document.getElementById('toggleNew')?.addEventListener('click', function () {
    const p = document.getElementById('newPassword');
    const i = document.getElementById('eyeNew');
    p.type = p.type === 'password' ? 'text' : 'password';
    i.className = p.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
});

// Password strength meter
document.getElementById('newPassword')?.addEventListener('input', function () {
    const val = this.value;
    const bar = document.getElementById('strengthBar');
    const txt = document.getElementById('strengthText');
    let score = 0;
    if (val.length >= 8)  score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const levels = [
        { pct: 0,   cls: '',          label: '' },
        { pct: 25,  cls: 'bg-danger', label: 'Weak' },
        { pct: 50,  cls: 'bg-warning',label: 'Fair' },
        { pct: 75,  cls: 'bg-info',   label: 'Good' },
        { pct: 100, cls: 'bg-success',label: 'Strong' },
    ];
    const lvl = levels[score];
    bar.style.width   = lvl.pct + '%';
    bar.className     = 'progress-bar ' + lvl.cls;
    txt.textContent   = lvl.label;
});

// Match check
document.getElementById('confirmPassword')?.addEventListener('input', function () {
    const match = this.value === document.getElementById('newPassword').value;
    document.getElementById('matchError').classList.toggle('d-none', match);
    document.getElementById('submitBtn').disabled = !match;
});

document.querySelectorAll('.alert').forEach(el =>
    setTimeout(() => bootstrap.Alert.getOrCreateInstance(el).close(), 6000));
</script>
</body>
</html>
