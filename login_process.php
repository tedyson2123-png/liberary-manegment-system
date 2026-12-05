<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Basic validation
if (empty($email) || empty($password)) {
    setFlash('error', 'Email and password are required.');
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    setFlash('error', 'Please enter a valid email address.');
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$userModel = new User();
$user = $userModel->findByEmail($email);

if (!$user || !$userModel->verifyPassword($password, $user['password'])) {
    setFlash('error', 'Invalid email or password. Please try again.');
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

// Regenerate session ID to prevent fixation
session_regenerate_id(true);

$_SESSION['user_id']    = $user['id'];
$_SESSION['user_name']  = $user['name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role']  = $user['role'];

setFlash('success', 'Welcome back, ' . $user['name'] . '!');

// Role-based redirect — admin goes to admin panel, librarians go to Browse Books
if ($user['role'] === 'admin') {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
} else {
    header('Location: ' . BASE_URL . '/user/books.php');
}
exit;
