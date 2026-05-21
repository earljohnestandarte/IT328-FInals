<?php

namespace Api\Controllers;

class PaymentController
{
    private $paymentModel;
    private $paypalClientId;
    private $paypalSecret;
    private $paypalSandboxUrl;
    private $paypalReturnUrl;
    private $paypalCancelUrl;

    public function __construct($paymentModel, array $paypalConfig)
    {
        $this->paymentModel = $paymentModel;
        $this->paypalClientId = $paypalConfig['client_id'];
        $this->paypalSecret = $paypalConfig['secret'];
        $this->paypalSandboxUrl = $paypalConfig['sandbox_url'];
        $this->paypalReturnUrl = $paypalConfig['return_url'];
        $this->paypalCancelUrl = $paypalConfig['cancel_url'];
    }

    public function summary(): void
    {
        $userId = $this->getAuthenticatedUserId();
        $payments = $this->paymentModel->getPaymentsByUserId($userId);
        echo json_encode(['success' => true, 'payments' => $payments]);
    }

    public function history(): void
    {
        $userId = $this->getAuthenticatedUserId();
        $logs = $this->paymentModel->getLogsByUserId($userId);
        echo json_encode(['success' => true, 'logs' => $logs]);
    }

    public function initiate(?array $input): void
    {
        $userId = $this->getAuthenticatedUserId();
        $paymentId = $this->getInputPaymentId($input);
        $payment = $this->paymentModel->getPaymentById($paymentId, $userId);

        if (!$payment || !in_array($payment['payment_status'], ['Pending', 'Failed'], true)) {
            http_response_code(400);
            echo json_encode(['error' => 'This payment due cannot be paid']);
            return;
        }

        $accessToken = $this->getPayPalAccessToken();
        if (!$accessToken) {
            http_response_code(502);
            echo json_encode(['error' => 'Unable to connect to PayPal Sandbox']);
            return;
        }

        $order = $this->createPayPalOrder($payment, $accessToken);
        $approveUrl = $this->getApproveUrl($order);

        if (!$approveUrl || empty($order['id'])) {
            $this->paymentModel->updatePaymentStatus($paymentId, $userId, 'Failed');
            $this->paymentModel->addLog($paymentId, $userId, 'Failed', $payment['payment_status'], 'Failed', json_encode($order));
            http_response_code(502);
            echo json_encode(['error' => $order['message'] ?? 'Failed to create PayPal order']);
            return;
        }

        $_SESSION['paypal_pending_orders'][$order['id']] = $paymentId;
        $this->paymentModel->addLog($paymentId, $userId, 'Initiated', $payment['payment_status'], $payment['payment_status'], json_encode($order));
        $this->paymentModel->updatePaymentStatus($paymentId, $userId, 'Pending');
        $this->paymentModel->addLog($paymentId, $userId, 'Pending', $payment['payment_status'], 'Pending', json_encode(['paypal_order_id' => $order['id']]));

        echo json_encode([
            'success' => true,
            'order_id' => $order['id'],
            'approval_url' => $approveUrl,
        ]);
    }

    public function complete(?array $input): void
    {
        $userId = $this->getAuthenticatedUserId();
        $paymentId = $this->getInputPaymentId($input);
        $orderId = trim((string)($input['order_id'] ?? ''));
        $payment = $this->paymentModel->getPaymentById($paymentId, $userId);

        if (!$payment || $orderId === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Valid payment and PayPal order are required']);
            return;
        }

        if (!in_array($payment['payment_status'], ['Pending', 'Failed'], true)) {
            http_response_code(409);
            echo json_encode(['error' => 'This payment due has already been processed']);
            return;
        }

        $accessToken = $this->getPayPalAccessToken();
        if (!$accessToken) {
            http_response_code(502);
            echo json_encode(['error' => 'Unable to connect to PayPal Sandbox']);
            return;
        }

        $capture = $this->capturePayPalOrder($orderId, $accessToken);
        $captureItem = $capture['purchase_units'][0]['payments']['captures'][0] ?? [];
        $capturedAmount = (float)($captureItem['amount']['value'] ?? 0);
        $expectedAmount = (float)$payment['amount'];

        if (($capture['status'] ?? '') === 'COMPLETED' && abs($capturedAmount - $expectedAmount) < 0.01) {
            $transactionId = $captureItem['id'] ?? ($capture['id'] ?? $orderId);
            $payerId = $capture['payer']['payer_id'] ?? null;

            $this->paymentModel->updatePaymentStatus($paymentId, $userId, 'Paid', $transactionId, $payerId, $orderId);
            $this->paymentModel->addLog($paymentId, $userId, 'Completed', $payment['payment_status'], 'Paid', json_encode($capture));
            unset($_SESSION['paypal_pending_orders'][$orderId]);

            echo json_encode([
                'success' => true,
                'transaction_id' => $transactionId,
                'status' => 'Paid',
            ]);
            return;
        }

        $this->paymentModel->updatePaymentStatus($paymentId, $userId, 'Failed');
        $this->paymentModel->addLog($paymentId, $userId, 'Failed', $payment['payment_status'], 'Failed', json_encode($capture));
        http_response_code(502);
        echo json_encode(['error' => $capture['message'] ?? 'PayPal payment capture failed']);
    }

    public function fail(?array $input): void
    {
        $userId = $this->getAuthenticatedUserId();
        $paymentId = $this->getInputPaymentId($input);
        $orderId = trim((string)($input['order_id'] ?? ''));
        $payment = $this->paymentModel->getPaymentById($paymentId, $userId);

        if (!$payment) {
            http_response_code(404);
            echo json_encode(['error' => 'Payment due not found']);
            return;
        }

        if ($payment['payment_status'] === 'Paid') {
            echo json_encode(['success' => true, 'status' => 'Paid']);
            return;
        }

        $payload = json_encode(['paypal_order_id' => $orderId, 'message' => 'PayPal payment was cancelled or failed']);
        $this->paymentModel->updatePaymentStatus($paymentId, $userId, 'Failed');
        $this->paymentModel->addLog($paymentId, $userId, 'Failed', $payment['payment_status'], 'Failed', $payload);

        if ($orderId !== '') {
            unset($_SESSION['paypal_pending_orders'][$orderId]);
        }

        echo json_encode(['success' => true, 'status' => 'Failed']);
    }

    public function notes(?array $input): void
    {
        $userId = $this->getAuthenticatedUserId();
        $paymentId = $this->getInputPaymentId($input);
        $payment = $this->paymentModel->getPaymentById($paymentId, $userId);

        if (!$payment) {
            http_response_code(404);
            echo json_encode(['error' => 'Payment due not found']);
            return;
        }

        $notes = trim((string)($input['notes'] ?? ''));
        $notes = $notes === '' ? null : mb_substr($notes, 0, 1000);

        $this->paymentModel->updateNotes($paymentId, $userId, $notes);
        $this->paymentModel->addLog(
            $paymentId,
            $userId,
            'Notes Updated',
            $payment['payment_status'],
            $payment['payment_status'],
            json_encode(['notes' => $notes])
        );

        echo json_encode(['success' => true, 'notes' => $notes]);
    }

    private function getAuthenticatedUserId(): int
    {
        if (empty($_SESSION['user_id']) || !filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT)) {
            http_response_code(401);
            echo json_encode(['error' => 'Authentication required']);
            exit;
        }

        return (int)$_SESSION['user_id'];
    }

    private function getInputPaymentId(?array $input): int
    {
        $paymentId = filter_var($input['payment_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$paymentId) {
            http_response_code(400);
            echo json_encode(['error' => 'Valid payment ID is required']);
            exit;
        }

        return (int)$paymentId;
    }

    private function getPayPalAccessToken(): ?string
    {
        $ch = curl_init($this->paypalSandboxUrl . '/v1/oauth2/token');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $this->paypalClientId . ':' . $this->paypalSecret);
        curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);

        $response = curl_exec($ch);
        $tokenData = json_decode($response, true);

        return $tokenData['access_token'] ?? null;
    }

    private function createPayPalOrder(array $payment, string $accessToken): array
    {
        $orderData = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => (string)$payment['id'],
                'description' => $payment['due_type'] . ' payment due',
                'amount' => [
                    'currency_code' => 'PHP',
                    'value' => number_format((float)$payment['amount'], 2, '.', ''),
                ],
            ]],
            'application_context' => [
                'return_url' => $this->paypalReturnUrl,
                'cancel_url' => $this->paypalCancelUrl,
                'brand_name' => 'OAuth Authentication App',
                'landing_page' => 'BILLING',
                'user_action' => 'PAY_NOW',
            ],
        ];

        $ch = curl_init($this->paypalSandboxUrl . '/v2/checkout/orders');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($orderData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken,
        ]);

        $response = curl_exec($ch);
        return json_decode($response, true) ?: [];
    }

    private function capturePayPalOrder(string $orderId, string $accessToken): array
    {
        $ch = curl_init($this->paypalSandboxUrl . '/v2/checkout/orders/' . urlencode($orderId) . '/capture');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, '{}');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken,
        ]);

        $response = curl_exec($ch);
        return json_decode($response, true) ?: [];
    }

    private function getApproveUrl(array $order): ?string
    {
        foreach (($order['links'] ?? []) as $link) {
            if (($link['rel'] ?? '') === 'approve') {
                return $link['href'];
            }
        }

        return null;
    }
}

if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    runPaymentController();
}

function runPaymentController(): void
{
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        exit(0);
    }

    require_once __DIR__ . '/../../config/config.php';
    require_once __DIR__ . '/../../config/Database.php';
    require_once __DIR__ . '/../models/PaymentModel.php';

    $db = new \App\Config\Database();
    $connection = $db->connection('localhost', 'root', '', 'it328');
    $paymentModel = new \Api\Models\PaymentModel($connection);
    $controller = new PaymentController($paymentModel, [
        'client_id' => $paypalClientId,
        'secret' => $paypalSecret,
        'sandbox_url' => $paypalSandboxUrl,
        'return_url' => $paypalReturnUrl,
        'cancel_url' => $paypalCancelUrl,
    ]);

    $action = trim((string)($_GET['action'] ?? ''));
    $input = json_decode(file_get_contents('php://input'), true);

    try {
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'summary') {
            $controller->summary();
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'history') {
            $controller->history();
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'initiate') {
            $controller->initiate($input);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'complete') {
            $controller->complete($input);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'fail') {
            $controller->fail($input);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'notes') {
            $controller->notes($input);
            return;
        }

        http_response_code(404);
        echo json_encode(['error' => 'Payment endpoint not found']);
    } catch (\Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
