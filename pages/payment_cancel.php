<?php
require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$orderId = filter_input(INPUT_GET, 'token', FILTER_SANITIZE_SPECIAL_CHARS);
$paymentId = $orderId && isset($_SESSION['paypal_pending_orders'][$orderId])
    ? (int)$_SESSION['paypal_pending_orders'][$orderId]
    : null;

if ($paymentId) {
    $sessionId = session_id();
    session_write_close();

    $ch = curl_init('http://localhost/IT328/OAuth/api/controllers/PaymentController.php?action=fail');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'payment_id' => $paymentId,
        'order_id' => $orderId,
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Cookie: PHPSESSID=' . $sessionId,
    ]);
    curl_exec($ch);

    session_start();
}

$_SESSION['paypal_error'] = 'PayPal payment was cancelled by the user.';
header('Location: index.php?page=payment');
exit;
