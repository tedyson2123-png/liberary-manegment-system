<?php
require_once __DIR__ . '/../config/session.php';
requireLogin(); // Any logged-in staff can add members
require_once __DIR__ . '/../models/Member.php';

// Redirect back to members page
$redirect = BASE_URL . '/user/members.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirect);
    exit;
}

$name            = trim($_POST['name'] ?? '');
$email           = trim($_POST['email'] ?? '');
$phone           = trim($_POST['phone'] ?? '');
$address         = trim($_POST['address'] ?? '');
$gender          = $_POST['gender'] ?? '';
$dob             = $_POST['date_of_birth'] ?? '';
$membershipType  = $_POST['membership_type'] ?? 'student';
$membershipStart = $_POST['membership_start'] ?? '';
$membershipEnd   = $_POST['membership_end'] ?? '';
$status          = $_POST['status'] ?? 'active';

$errors = [];
if (empty($name)) $errors[] = 'Member name is required.';
if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}
if (empty($membershipStart)) $errors[] = 'Membership start date is required.';
if (empty($membershipEnd))   $errors[] = 'Membership end date is required.';
if (!empty($membershipStart) && !empty($membershipEnd) && $membershipEnd <= $membershipStart) {
    $errors[] = 'Membership end date must be after start date.';
}

if (!empty($errors)) {
    setFlash('error', implode(' ', $errors));
    header('Location: ' . $redirect);
    exit;
}

$memberModel = new Member();
$memberId    = $memberModel->create([
    'name'             => $name,
    'email'            => $email ?: null,
    'phone'            => $phone ?: null,
    'address'          => $address ?: null,
    'gender'           => $gender ?: null,
    'date_of_birth'    => $dob ?: null,
    'membership_type'  => $membershipType,
    'membership_start' => $membershipStart,
    'membership_end'   => $membershipEnd,
    'status'           => $status,
]);

if ($memberId) {
    setFlash('success', "Member \"$name\" registered successfully.");
} else {
    setFlash('error', 'Failed to register member. Please try again.');
}

header('Location: ' . $redirect);
exit;
