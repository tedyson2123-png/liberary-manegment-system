<?php
require_once __DIR__ . '/../config/session.php';
requireAdmin(); // Only admins can mark fines as paid

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    setFlash('error', 'Invalid transaction ID.');
    header('Location: ' . BASE_URL . '/admin/fines.php');
    exit;
}

$db   = getDB();
$stmt = $db->prepare("SELECT * FROM transactions WHERE id = ? AND fine_amount > 0");
$stmt->execute([$id]);
$tx = $stmt->fetch();

if (!$tx) {
    setFlash('error', 'Fine record not found.');
    header('Location: ' . BASE_URL . '/admin/fines.php');
    exit;
}

if ($tx['fine_paid']) {
    setFlash('info', 'This fine has already been marked as paid.');
    header('Location: ' . BASE_URL . '/admin/fines.php');
    exit;
}

$stmt = $db->prepare("UPDATE transactions SET fine_paid = 1 WHERE id = ?");
$stmt->execute([$id]);

setFlash('success', 'Fine of ETB ' . number_format($tx['fine_amount'], 2) . ' marked as paid.');
header('Location: ' . BASE_URL . '/admin/fines.php');
exit;
