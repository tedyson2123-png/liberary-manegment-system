<?php
require_once __DIR__ . '/../config/session.php';
requireAdmin();
require_once __DIR__ . '/../models/User.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

$id    = (int)($_POST['id'] ?? 0);
$name  = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$role  = $_POST['role'] ?? 'librarian';
$pass  = $_POST['password'] ?? '';

$errors = [];
if ($id <= 0)                                   $errors[] = 'Invalid user.';
if (strlen($name) < 2)                          $errors[] = 'Name must be at least 2 characters.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
if (!in_array($role, ['admin', 'librarian']))   $errors[] = 'Invalid role.';
if (!empty($pass) && strlen($pass) < 8)         $errors[] = 'Password must be at least 8 characters.';

if (!empty($errors)) {
    setFlash('error', implode(' ', $errors));
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

$userModel = new User();
if ($userModel->emailExists($email, $id)) {
    setFlash('error', 'This email is already used by another account.');
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

$data = ['name' => $name, 'email' => $email, 'role' => $role];
if (!empty($pass)) $data['password'] = $pass;

$userModel->update($id, $data);

// Update session if editing own account
if ($id === (int)$_SESSION['user_id']) {
    $_SESSION['user_name']  = $name;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_role']  = $role;
}

setFlash('success', 'User updated successfully.');
header('Location: ' . BASE_URL . '/admin/users.php');
exit;
