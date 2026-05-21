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

if (!$orderId || !$paymentId) {
    $_SESSION['paypal_error'] = 'PayPal returned an invalid payment response.';
    header('Location: index.php?page=payment');
    exit;
}

$sessionId = session_id();
session_write_close();

$ch = curl_init('http://localhost/IT328/OAuth/api/controllers/PaymentController.php?action=complete');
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

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$result = json_decode($response, true) ?: [];

session_start();

if ($httpCode === 200 && isset($result['success']) && $result['success'] === true) {
    $_SESSION['paypal_capture'] = [
        'order_id' => $orderId,
        'transaction_id' => $result['transaction_id'] ?? 'N/A',
        'status' => $result['status'] ?? 'Paid',
    ];
    $_SESSION['paypal_message'] = 'Your PayPal Checkout payment has been completed successfully.';
    header('Location: index.php?page=payment_confirmation');
    exit;
}

$_SESSION['paypal_error'] = $result['error'] ?? 'Payment capture failed.';
header('Location: index.php?page=payment');
exit;
