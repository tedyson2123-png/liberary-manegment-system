<?php
/**
 * Action: Save Site Settings
 * Admin only — saves all site-wide settings to the database.
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

require_once __DIR__ . '/../models/Setting.php';

$redirect = BASE_URL . '/admin/settings.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirect);
    exit;
}

$settingModel = new Setting();

// Allowed setting keys — only save known keys for security
$allowed = [
    'site_name',
    'site_subtitle',
    'site_email',
    'site_phone',
    'site_address',
    'fine_per_day',
    'max_borrow_days',
    'pickup_days',
    'footer_text',
];

$errors = [];

// Validate required fields
$siteName = trim($_POST['site_name'] ?? '');
if (empty($siteName)) {
    $errors[] = 'Library name is required.';
}

$finePerDay = (float)($_POST['fine_per_day'] ?? 0);
if ($finePerDay < 0) {
    $errors[] = 'Fine rate cannot be negative.';
}

$maxBorrowDays = (int)($_POST['max_borrow_days'] ?? 0);
if ($maxBorrowDays < 1) {
    $errors[] = 'Maximum borrow period must be at least 1 day.';
}

$pickupDays = (int)($_POST['pickup_days'] ?? 0);
if ($pickupDays < 1) {
    $errors[] = 'Pickup window must be at least 1 day.';
}

if (!empty($errors)) {
    setFlash('error', implode(' ', $errors));
    header('Location: ' . $redirect);
    exit;
}

// Build data array from POST — only allowed keys
$data = [];
foreach ($allowed as $key) {
    if (isset($_POST[$key])) {
        $data[$key] = trim($_POST[$key]);
    }
}

// Save all settings
$settingModel->saveMany($data);

setFlash('success', 'Settings saved successfully. Changes are now live across the website.');
header('Location: ' . $redirect);
exit;
