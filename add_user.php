<?php
require_once __DIR__ . '/../config/session.php';
requireAdmin();
require_once __DIR__ . '/../models/User.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

$name            = trim($_POST['name'] ?? '');
$email           = trim($_POST['email'] ?? '');
$role            = $_POST['role'] ?? 'librarian';
$password        = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

$errors = [];
if (strlen($name) < 2)                        $errors[] = 'Name must be at least 2 characters.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
if (!in_array($role, ['admin', 'librarian']))   $errors[] = 'Invalid role.';
if (strlen($password) < 8)                     $errors[] = 'Password must be at least 8 characters.';
if ($password !== $confirmPassword)             $errors[] = 'Passwords do not match.';

if (!empty($errors)) {
    setFlash('error', implode(' ', $errors));
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

$userModel = new User();
if ($userModel->emailExists($email)) {
    setFlash('error', 'An account with this email already exists.');
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

$userModel->create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => $role]);
setFlash('success', 'User "' . $name . '" added successfully.');
header('Location: ' . BASE_URL . '/admin/users.php');
exit;
