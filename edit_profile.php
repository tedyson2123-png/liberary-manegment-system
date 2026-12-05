<?php
require_once __DIR__ . '/../config/session.php';
requireLogin();
require_once __DIR__ . '/../models/User.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/user/profile.php');
    exit;
}

$id      = (int)$_SESSION['user_id'];
$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$pass    = $_POST['password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

$errors = [];
if (strlen($name) < 2)                          $errors[] = 'Name must be at least 2 characters.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
if (!empty($pass) && strlen($pass) < 8)         $errors[] = 'Password must be at least 8 characters.';
if (!empty($pass) && $pass !== $confirm)         $errors[] = 'Passwords do not match.';

if (!empty($errors)) {
    setFlash('error', implode(' ', $errors));
    header('Location: ' . BASE_URL . '/user/profile.php');
    exit;
}

$userModel = new User();
if ($userModel->emailExists($email, $id)) {
    setFlash('error', 'This email is already used by another account.');
    header('Location: ' . BASE_URL . '/user/profile.php');
    exit;
}

$data = ['name' => $name, 'email' => $email];
if (!empty($pass)) $data['password'] = $pass;

$userModel->update($id, $data);

$_SESSION['user_name']  = $name;
$_SESSION['user_email'] = $email;

setFlash('success', 'Profile updated successfully.');
header('Location: ' . BASE_URL . '/user/profile.php');
exit;
