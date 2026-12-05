<?php
require_once __DIR__ . '/../config/session.php';
requireAdmin();
require_once __DIR__ . '/../models/User.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0 || $id === (int)$_SESSION['user_id']) {
    setFlash('error', 'Cannot delete this user.');
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

$userModel = new User();
$user = $userModel->findById($id);

if (!$user) {
    setFlash('error', 'User not found.');
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

$db   = getDB();
$stmt = $db->prepare("DELETE FROM users WHERE id = ?");
$stmt->execute([$id]);

setFlash('success', 'User "' . $user['name'] . '" deleted.');
header('Location: ' . BASE_URL . '/admin/users.php');
exit;
