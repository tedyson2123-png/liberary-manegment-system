<?php
require_once __DIR__ . '/../config/session.php';
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/user/members.php');
} else {
    header('Location: ' . BASE_URL . '/login.php');
}
exit;
