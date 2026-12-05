<?php
/**
 * Action: Cancel a Reservation
 * Users can cancel their own waiting reservations
 * Admins can cancel any reservation
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

require_once __DIR__ . '/../models/Reservation.php';

$redirect = BASE_URL . '/user/my_reservations.php';

$resId = (int)($_GET['id'] ?? 0);

if (!$resId) {
    setFlash('error', 'Invalid reservation ID.');
    header('Location: ' . $redirect);
    exit;
}

$resModel = new Reservation();
$res      = $resModel->findById($resId);

if (!$res) {
    setFlash('error', 'Reservation not found.');
    header('Location: ' . $redirect);
    exit;
}

// Only the owner or an admin can cancel
if ($res['reserved_by'] != $_SESSION['user_id'] && !isAdmin()) {
    setFlash('error', 'You do not have permission to cancel this reservation.');
    header('Location: ' . $redirect);
    exit;
}

// Can only cancel waiting or notified reservations
if (!in_array($res['status'], ['waiting', 'notified'])) {
    setFlash('error', 'This reservation cannot be cancelled (status: ' . $res['status'] . ').');
    header('Location: ' . $redirect);
    exit;
}

if ($resModel->cancel($resId)) {
    setFlash('success', 'Reservation for "' . $res['book_title'] . '" has been cancelled.');
} else {
    setFlash('error', 'Failed to cancel reservation. Please try again.');
}

// Admins go back to admin reservations page
if (isAdmin() && strpos($_SERVER['HTTP_REFERER'] ?? '', '/admin/') !== false) {
    header('Location: ' . BASE_URL . '/admin/reservations.php');
} else {
    header('Location: ' . $redirect);
}
exit;
