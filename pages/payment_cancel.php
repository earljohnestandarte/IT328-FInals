<?php
require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$_SESSION['paypal_error'] = 'PayPal payment was cancelled by the user.';
header('Location: index.php?page=payment');
exit;
