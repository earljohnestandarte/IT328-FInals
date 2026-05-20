<?php
require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$userName = $_SESSION['user_name'] ?? 'User';
$message = $_SESSION['paypal_message'] ?? null;
$error = $_SESSION['paypal_error'] ?? null;
unset($_SESSION['paypal_message']);
unset($_SESSION['paypal_error']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - PHP Authentication App</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/styles.css?v=receipt-notes-3">
</head>

<body>
    <div class="container">
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 style="margin: 0; font-size: 2rem; font-weight: 600;">Payments</h1>
                <a href="index.php?page=dashboard" class="btn btn-secondary" style="margin: 0;">Dashboard</a>
            </div>

            <p style="font-size: 1.1rem; color: #666; margin-bottom: 1rem;">Hello, <strong><?php echo htmlspecialchars($userName); ?></strong>.</p>

            <?php if ($message): ?>
                <div style="color: #16a34a; background-color: #dcfce3; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; border: 1px solid #86efac;">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div style="color: #dc2626; background-color: #fee2e2; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; border: 1px solid #f87171;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                <h2 style="margin: 0 0 1rem 0; font-size: 1.2rem;">Payment Summary</h2>
                <div class="payment-table-wrap">
                    <table class="payment-table">
                        <thead>
                            <tr>
                                <th>Due Type</th>
                                <th>Due Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Paid Date</th>
                                <th>Transaction ID</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="paymentSummaryBody">
                            <tr>
                                <td colspan="7" style="text-align: center; color: #737373;">Loading payments...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div style="background: #ffffff; border: 1px solid #e5e5e5; padding: 1rem; border-radius: 8px;">
                <h2 style="margin: 0 0 1rem 0; font-size: 1.2rem;">Payment History</h2>
                <div class="payment-table-wrap">
                    <table class="payment-table">
                        <thead>
                            <tr>
                                <th>Date &amp; Time</th>
                                <th>Due Type</th>
                                <th>Action Type</th>
                                <th>PayPal Response</th>
                            </tr>
                        </thead>
                        <tbody id="paymentHistoryBody">
                            <tr>
                                <td colspan="4" style="text-align: center; color: #737373;">Loading history...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="./assets/js/app.js"></script>
    <script src="./assets/js/api-client.js?v=1"></script>
    <script src="./assets/js/payment.js?v=retry-validation-1"></script>
</body>

</html>
