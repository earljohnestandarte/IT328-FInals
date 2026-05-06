<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../api/models/TransactionModel.php';
require_once __DIR__ . '/../api/controllers/TransactionController.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

if (!isset($_GET['token'])) {
    $_SESSION['paypal_error'] = 'PayPal returned an invalid response.';
    header('Location: index.php?page=payment');
    exit;
}

$orderId = $_GET['token'];

$db = new App\Config\Database();
$connection = $db->connection('localhost', 'root', '', 'it328');
$transactionModel = new Api\Models\TransactionModel($connection);

$result = capturePayPalTransaction(
    $orderId,
    $_SESSION['user_id'],
    $transactionModel,
    $paypalClientId,
    $paypalSecret,
    $paypalSandboxUrl
);

if ($result['success'] === true) {
    $capture = $result['capture'];
    $_SESSION['paypal_capture'] = [
        'transaction_id' => $capture['id'] ?? 'N/A',
        'amount' => $capture['purchase_units'][0]['payments']['captures'][0]['amount']['value'] ?? 'N/A',
        'currency' => $capture['purchase_units'][0]['payments']['captures'][0]['amount']['currency_code'] ?? 'N/A',
        'status' => $capture['status'],
        'order_id' => $orderId,
    ];

    header('Location: index.php?page=payment_confirmation');
    exit;
}

$_SESSION['paypal_error'] = $result['message'] ?? 'Payment capture failed.';
header('Location: index.php?page=payment');
exit;
