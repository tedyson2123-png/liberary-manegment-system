<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$token           = trim($_POST['token'] ?? '');
$password        = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

// Validate inputs
if (empty($token)) {
    setFlash('error', 'Invalid reset token.');
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if (strlen($password) < 8) {
    setFlash('error', 'Password must be at least 8 characters.');
    header('Location: ' . BASE_URL . '/reset_password.php?token=' . urlencode($token));
    exit;
}

if ($password !== $confirmPassword) {
    setFlash('error', 'Passwords do not match.');
    header('Location: ' . BASE_URL . '/reset_password.php?token=' . urlencode($token));
    exit;
}

$db = getDB();

// Validate token — must exist, unused, and not expired
$stmt = $db->prepare(
    "SELECT * FROM password_resets
     WHERE token = ? AND used = 0 AND expires_at > NOW()
     LIMIT 1"
);
$stmt->execute([$token]);
$reset = $stmt->fetch();

if (!$reset) {
    setFlash('error', 'This reset link is invalid or has expired. Please request a new one.');
    header('Location: ' . BASE_URL . '/forgot_password.php');
    exit;
}

// Find the user
$userStmt = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
$userStmt->execute([$reset['email']]);
$user = $userStmt->fetch();

if (!$user) {
    setFlash('error', 'Account not found.');
    header('Location: ' . BASE_URL . '/forgot_password.php');
    exit;
}

// Update password
$hashed = password_hash($password, PASSWORD_BCRYPT);
$db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed, $user['id']]);

// Mark token as used
$db->prepare("UPDATE password_resets SET used = 1 WHERE token = ?")->execute([$token]);

// Clean up old tokens for this email
$db->prepare("DELETE FROM password_resets WHERE email = ? AND used = 1")->execute([$reset['email']]);

setFlash('success', 'Password reset successfully. You can now sign in with your new password.');
header('Location: ' . BASE_URL . '/login.php');
exit;
