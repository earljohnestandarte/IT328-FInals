<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../api/models/TransactionModel.php';

use App\Config\Database;
use Api\Models\TransactionModel;

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$userId = $_SESSION['user_id'];

$database = new Database();
$connection = $database->connection('localhost', 'root', '', 'it328');
$transactionModel = new TransactionModel($connection);

if ($transactionModel->isUserPaid($userId)) {
    // User has already paid, redirect to dashboard
    header('Location: index.php?page=dashboard');
    exit;
}

$userName = $_SESSION['user_name'] ?? 'User';

$error = $_SESSION['paypal_error'] ?? null;
unset($_SESSION['paypal_error']);

if (!$error) {
    $amount = '17500.00';
    $description = 'Post-login PayPal Checkout';
    $orderId = uniqid('ORDER_');

    $_SESSION['paypal_order'] = [
        'order_id' => $orderId,
        'amount' => $amount,
        'description' => $description,
        'created_at' => date('c'),
    ];

    $orderData = [
        'intent' => 'CAPTURE',
        'purchase_units' => [
            [
                'reference_id' => $orderId,
                'description' => $description,
                'amount' => [
                    'currency_code' => 'PHP',
                    'value' => $amount,
                    'breakdown' => [
                        'item_total' => [
                            'currency_code' => 'PHP',
                            'value' => $amount,
                        ],
                    ],
                ],
                'items' => [
                    [
                        'name' => 'Account Login Payment',
                        'description' => 'Payment triggered immediately after user login',
                        'unit_amount' => [
                            'currency_code' => 'PHP',
                            'value' => $amount,
                        ],
                        'quantity' => '1',
                        'category' => 'DIGITAL_GOODS',
                    ],
                ],
            ],
        ],
        'application_context' => [
            'return_url' => $paypalReturnUrl,
            'cancel_url' => $paypalCancelUrl,
            'brand_name' => 'OAuth Authentication App',
            'landing_page' => 'BILLING',
            'user_action' => 'PAY_NOW',
        ],
    ];

    $ch = curl_init($paypalSandboxUrl . '/v1/oauth2/token');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, $paypalClientId . ':' . $paypalSecret);
    curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);

    $response = curl_exec($ch);
    $tokenData = json_decode($response, true);
    $accessToken = $tokenData['access_token'] ?? null;

    if (!$accessToken) {
        $error = 'Unable to retrieve PayPal access token.';
    } else {
        $ch = curl_init($paypalSandboxUrl . '/v2/checkout/orders');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($orderData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken,
        ]);

        $response = curl_exec($ch);
        $order = json_decode($response, true);

        if (isset($order['id']) && isset($order['links']) && is_array($order['links'])) {
            foreach ($order['links'] as $link) {
                if ($link['rel'] === 'approve') {
                    header('Location: ' . $link['href']);
                    exit;
                }
            }
            $error = 'PayPal approval URL not found.';
        } else {
            $error = 'Failed to create PayPal order: ' . ($order['message'] ?? 'Unknown error.');
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PayPal Payment</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/styles.css">
</head>

<body>
    <div class="container">
        <div class="card card-centered">
            <h1 style="text-align: center; margin-bottom: 1.5rem;">PayPal Checkout</h1>
            <p style="color: #555; margin-bottom: 1rem;">Hello, <?php echo htmlspecialchars($userName); ?>. Your PayPal payment order is being created.</p>

            <?php if (isset($error)): ?>
                <div style="color: #dc2626; background-color: #fee2e2; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; border: 1px solid #f87171;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
                <a href="index.php?page=dashboard" class="btn btn-secondary btn-full">Go to Dashboard</a>
            <?php else: ?>
                <div style="color: #2563eb; background-color: #dbeafe; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; border: 1px solid #93c5fd;">
                    Redirecting to PayPal. If you are not redirected automatically, please refresh the page.
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>