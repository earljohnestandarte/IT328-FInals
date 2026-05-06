<?php
require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$paypalCapture = $_SESSION['paypal_capture'] ?? null;
$paypalOrder = $_SESSION['paypal_order'] ?? null;

if (!$paypalCapture) {
    header('Location: index.php?page=dashboard');
    exit;
}

unset($_SESSION['paypal_capture']);
unset($_SESSION['paypal_order']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Confirmation</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/styles.css">
</head>

<body>
    <div class="container">
        <div class="card card-centered">
            <h1 style="text-align: center; margin-bottom: 1rem;">Payment Confirmed</h1>
            <p style="color: #374151; margin-bottom: 1.5rem;">Your PayPal Checkout payment has been completed successfully.</p>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 1.25rem; border-radius: 12px; margin-bottom: 1.5rem;">
                <p><strong>Order ID:</strong> <?php echo htmlspecialchars($paypalCapture['order_id']); ?></p>
                <p><strong>Transaction ID:</strong> <?php echo htmlspecialchars($paypalCapture['transaction_id']); ?></p>
                <p><strong>Amount:</strong> <?php echo htmlspecialchars($paypalCapture['amount']); ?> <?php echo htmlspecialchars($paypalCapture['currency']); ?></p>
                <p><strong>Status:</strong> <?php echo htmlspecialchars($paypalCapture['status']); ?></p>
            </div>

            <a href="index.php?page=dashboard" class="btn btn-primary btn-full">Go to Dashboard</a>
        </div>
    </div>
</body>

</html>