<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/register.php');
    exit;
}

$name            = trim($_POST['name'] ?? '');
$email           = trim($_POST['email'] ?? '');
$role            = 'librarian'; // Public registration always creates librarian — admin must be created by an existing admin
$password        = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

// Validation
$errors = [];

if (empty($name) || strlen($name) < 2) {
    $errors[] = 'Name must be at least 2 characters.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}
if (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters.';
}
if ($password !== $confirmPassword) {
    $errors[] = 'Passwords do not match.';
}

if (!empty($errors)) {
    setFlash('error', implode(' ', $errors));
    header('Location: ' . BASE_URL . '/register.php');
    exit;
}

$userModel = new User();

if ($userModel->emailExists($email)) {
    setFlash('error', 'An account with this email already exists.');
    header('Location: ' . BASE_URL . '/register.php');
    exit;
}

$userId = $userModel->create([
    'name'     => $name,
    'email'    => $email,
    'password' => $password,
    'role'     => $role,
]);

if ($userId) {
    setFlash('success', 'Account created successfully. Please sign in.');
    header('Location: ' . BASE_URL . '/login.php');
} else {
    setFlash('error', 'Registration failed. Please try again.');
    header('Location: ' . BASE_URL . '/register.php');
}
exit;
