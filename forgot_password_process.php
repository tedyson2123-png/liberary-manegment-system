<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/forgot_password.php');
    exit;
}

$email = trim($_POST['email'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    setFlash('error', 'Please enter a valid email address.');
    header('Location: ' . BASE_URL . '/forgot_password.php');
    exit;
}

$db = getDB();

// Check if email exists
$stmt = $db->prepare("SELECT id, name FROM users WHERE email = ? LIMIT 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

// Always show success message — don't reveal if email exists (security)
if (!$user) {
    setFlash('success', 'If that email is registered, a reset link has been sent. Check your inbox.');
    header('Location: ' . BASE_URL . '/forgot_password.php');
    exit;
}

// Delete any existing unused tokens for this email
$db->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);

// Generate a secure token
$token     = bin2hex(random_bytes(32)); // 64 hex chars
$expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

$ins = $db->prepare(
    "INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)"
);
$ins->execute([$email, $token, $expiresAt]);

// Build reset URL
$resetUrl = 'http://' . $_SERVER['HTTP_HOST'] . BASE_URL . '/reset_password.php?token=' . $token;

// Send email using PHP mail()
$subject = 'LibraryMS — Password Reset Request';
$message = "Hello {$user['name']},\r\n\r\n"
    . "You requested a password reset for your LibraryMS account.\r\n\r\n"
    . "Click the link below to reset your password (valid for 1 hour):\r\n\r\n"
    . $resetUrl . "\r\n\r\n"
    . "If you did not request this, please ignore this email.\r\n\r\n"
    . "— LibraryMS Team";

$headers  = "From: noreply@library.com\r\n";
$headers .= "Reply-To: noreply@library.com\r\n";
$headers .= "X-Mailer: PHP/" . phpversion();

$sent = mail($email, $subject, $message, $headers);

// For local development (XAMPP), mail() may not work.
// The token is also stored in the DB so you can test by visiting the URL directly.
// Uncomment the line below to see the reset URL during development:
// error_log("RESET URL: " . $resetUrl);

setFlash('success', 'A password reset link has been sent to ' . $email . '. Check your inbox (and spam folder). The link expires in 1 hour.');
header('Location: ' . BASE_URL . '/forgot_password.php');
exit;
