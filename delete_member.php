<?php
require_once __DIR__ . '/../config/session.php';
requireAdmin(); // Only admins can delete members
require_once __DIR__ . '/../models/Member.php';

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    setFlash('error', 'Invalid member ID.');
    header('Location: ' . BASE_URL . '/user/members.php');
    exit;
}

$memberModel = new Member();
$member      = $memberModel->findById($id);

if (!$member) {
    setFlash('error', 'Member not found.');
    header('Location: ' . BASE_URL . '/user/members.php');
    exit;
}

if ($memberModel->delete($id)) {
    setFlash('success', "Member \"{$member['name']}\" deleted successfully.");
} else {
    setFlash('error', 'Failed to delete member. They may have active transactions.');
}

header('Location: ' . BASE_URL . '/user/members.php');
exit;
