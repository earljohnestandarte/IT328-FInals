<?php

require_once 'config/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once 'config/Database.php';
require_once 'models/User.php';
require_once 'api/models/PaymentModel.php';

use App\Config\Database;
use App\Models\User;
use Api\Models\PaymentModel;

// Database connection
$db = new Database();
$connection = $db->connection('localhost', 'root', '', 'it328');
$userModel = new User($connection);
$paymentModel = new PaymentModel($connection);

function getLoginAttemptStorePath(): string
{
    return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'oauth_login_attempts.json';
}

function getLoginAttemptKey(string $email): string
{
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    return hash('sha256', strtolower(trim($email)) . '|' . $ipAddress);
}

function readLoginAttempts(): array
{
    $path = getLoginAttemptStorePath();
    if (!is_file($path)) {
        return [];
    }

    $data = json_decode((string)file_get_contents($path), true);
    return is_array($data) ? $data : [];
}

function writeLoginAttempts(array $attempts): void
{
    file_put_contents(getLoginAttemptStorePath(), json_encode($attempts));
}

function getLoginLockMessage(string $email): ?string
{
    $attempts = readLoginAttempts();
    $key = getLoginAttemptKey($email);
    $record = $attempts[$key] ?? null;

    if (!$record || empty($record['locked_until'])) {
        return null;
    }

    if ($record['locked_until'] <= time()) {
        unset($attempts[$key]);
        writeLoginAttempts($attempts);
        return null;
    }

    $minutes = (int)ceil(($record['locked_until'] - time()) / 60);
    return 'Too many failed login attempts. Please try again in ' . $minutes . ' minute(s).';
}

function recordFailedLogin(string $email): void
{
    $attempts = readLoginAttempts();
    $key = getLoginAttemptKey($email);
    $record = $attempts[$key] ?? ['count' => 0, 'locked_until' => null];
    $record['count'] = (int)$record['count'] + 1;

    if ($record['count'] >= 5) {
        $record['locked_until'] = time() + (15 * 60);
    }

    $attempts[$key] = $record;
    writeLoginAttempts($attempts);
}

function clearLoginAttempts(string $email): void
{
    $attempts = readLoginAttempts();
    unset($attempts[getLoginAttemptKey($email)]);
    writeLoginAttempts($attempts);
}

// Get the request method and path
$method = $_SERVER['REQUEST_METHOD'];
$endpoint = trim($_GET['endpoint'] ?? '', '/');

if ($endpoint === '') {
    $request = $_SERVER['REQUEST_URI'];
    $request = explode('?', $request)[0];
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/IT328/OAuth/api.php';
    $endpoint = str_replace($scriptName, '', $request);
    $endpoint = trim($endpoint, '/');
}

// Get JSON input for POST/PUT requests
$input = json_decode(file_get_contents('php://input'), true);

try {
    switch ($method) {
        case 'GET':
            handleGet($endpoint, $userModel, $paymentModel);
            break;
        case 'POST':
            handlePost($endpoint, $input, $userModel, $paymentModel);
            break;
        case 'PUT':
            handlePut($endpoint, $input, $userModel);
            break;
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function handleGet($endpoint, $userModel, $paymentModel)
{
    if ($endpoint === 'user/check-email') {
        $email = $_GET['email'] ?? '';
        if (empty($email)) {
            http_response_code(400);
            echo json_encode(['error' => 'Email parameter required']);
            return;
        }

        $user = $userModel->getUserByEmail($email);
        echo json_encode([
            'exists' => $user !== null,
            'user' => $user ? ['id' => $user['id']] : null
        ]);
    } elseif ($endpoint === 'payment/summary') {
        $userId = getAuthenticatedUserId();
        $payments = $paymentModel->getPaymentsByUserId($userId);
        echo json_encode(['success' => true, 'payments' => $payments]);
    } elseif ($endpoint === 'payment/history') {
        $userId = getAuthenticatedUserId();
        $logs = $paymentModel->getLogsByUserId($userId);
        echo json_encode(['success' => true, 'logs' => $logs]);
    } elseif (preg_match('/^user\/(\d+)$/', $endpoint, $matches)) {
        $userId = (int)$matches[1];
        $user = $userModel->getUser($userId);

        if (!$user) {
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
            return;
        }

        echo json_encode(['user' => $user]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
    }
}

function handlePost($endpoint, $input, $userModel, $paymentModel)
{
    if ($endpoint === 'user/register') {
        // Validate required fields
        $required = ['first_name', 'last_name', 'email_address'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                http_response_code(400);
                echo json_encode(['error' => ucfirst(str_replace('_', ' ', $field)) . ' is required']);
                return;
            }
        }

        // Check if email already exists
        $existingUser = $userModel->getUserByEmail($input['email_address']);
        if ($existingUser) {
            http_response_code(409);
            echo json_encode(['error' => 'Email address already exists']);
            return;
        }

        // Hash password if provided
        $password = null;
        if (!empty($input['password'])) {
            $password = password_hash($input['password'], PASSWORD_DEFAULT);
        }

        $userData = [
            'first_name' => trim($input['first_name']),
            'last_name' => trim($input['last_name']),
            'image_url' => $input['image_url'] ?? null,
            'email_address' => trim($input['email_address']),
            'password' => $password,
            'contact_number' => $input['contact_number'] ?? null,
            'nickname' => $input['nickname'] ?? null,
            'sex' => $input['sex'] ?? null,
            'birth_date' => $input['birth_date'] ?? null,
            'birth_place' => $input['birth_place'] ?? null,
            'address' => $input['address'] ?? null
        ];

        if ($userModel->createUser($userData)) {
            $newUser = $userModel->getUserByEmail($input['email_address']);
            echo json_encode([
                'success' => true,
                'message' => 'User registered successfully',
                'user' => ['id' => $newUser['id']]
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to register user']);
        }
    } elseif ($endpoint === 'user/login') {
        $email = $input['email_address'] ?? '';
        $password = $input['password'] ?? '';

        if (empty($email) || empty($password)) {
            http_response_code(400);
            echo json_encode(['error' => 'Email and password are required']);
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['error' => 'A valid email address is required']);
            return;
        }

        $lockMessage = getLoginLockMessage($email);
        if ($lockMessage) {
            http_response_code(429);
            echo json_encode(['error' => $lockMessage]);
            return;
        }

        $user = $userModel->getUserByEmail($email);
        if (!$user) {
            recordFailedLogin($email);
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
            return;
        }

        if (empty($user['password'])) {
            recordFailedLogin($email);
            http_response_code(401);
            echo json_encode(['error' => 'This account uses Google sign-in. Please continue with Google.']);
            return;
        }

        if (!password_verify($password, $user['password'])) {
            recordFailedLogin($email);
            http_response_code(401);
            echo json_encode(['error' => 'Incorrect email address or password']);
            return;
        }

        clearLoginAttempts($email);
        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'user' => [
                'id' => $user['id'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'email_address' => $user['email_address']
            ]
        ]);
    } elseif ($endpoint === 'payment/initiate') {
        handlePaymentInitiate($input, $paymentModel);
    } elseif ($endpoint === 'payment/complete') {
        handlePaymentComplete($input, $paymentModel);
    } elseif ($endpoint === 'payment/fail') {
        handlePaymentFail($input, $paymentModel);
    } elseif ($endpoint === 'payment/notes') {
        handlePaymentNotes($input, $paymentModel);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
    }
}

function getAuthenticatedUserId(): int
{
    if (empty($_SESSION['user_id']) || !filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT)) {
        http_response_code(401);
        echo json_encode(['error' => 'Authentication required']);
        exit;
    }

    return (int)$_SESSION['user_id'];
}

function getInputPaymentId(?array $input): int
{
    $paymentId = filter_var($input['payment_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$paymentId) {
        http_response_code(400);
        echo json_encode(['error' => 'Valid payment ID is required']);
        exit;
    }

    return (int)$paymentId;
}

function getPayPalAccessToken(): ?string
{
    global $paypalClientId, $paypalSecret, $paypalSandboxUrl;

    $ch = curl_init($paypalSandboxUrl . '/v1/oauth2/token');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, $paypalClientId . ':' . $paypalSecret);
    curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);

    $response = curl_exec($ch);
    $tokenData = json_decode($response, true);

    return $tokenData['access_token'] ?? null;
}

function handlePaymentInitiate(?array $input, $paymentModel): void
{
    global $paypalSandboxUrl, $paypalReturnUrl, $paypalCancelUrl;

    $userId = getAuthenticatedUserId();
    $paymentId = getInputPaymentId($input);
    $payment = $paymentModel->getPaymentById($paymentId, $userId);

    if (!$payment || !in_array($payment['payment_status'], ['Pending', 'Failed'], true)) {
        http_response_code(400);
        echo json_encode(['error' => 'This payment due cannot be paid']);
        return;
    }

    $accessToken = getPayPalAccessToken();
    if (!$accessToken) {
        http_response_code(502);
        echo json_encode(['error' => 'Unable to connect to PayPal Sandbox']);
        return;
    }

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
            'return_url' => $paypalReturnUrl,
            'cancel_url' => $paypalCancelUrl,
            'brand_name' => 'OAuth Authentication App',
            'landing_page' => 'BILLING',
            'user_action' => 'PAY_NOW',
        ],
    ];

    // PayPal order creation happens here; approval redirects the user to Sandbox Checkout.
    $ch = curl_init($paypalSandboxUrl . '/v2/checkout/orders');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($orderData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken,
    ]);

    $response = curl_exec($ch);
    $order = json_decode($response, true) ?: [];
    $approveUrl = null;

    foreach (($order['links'] ?? []) as $link) {
        if (($link['rel'] ?? '') === 'approve') {
            $approveUrl = $link['href'];
            break;
        }
    }

    if (!$approveUrl || empty($order['id'])) {
        $paymentModel->updatePaymentStatus($paymentId, $userId, 'Failed');
        $paymentModel->addLog($paymentId, $userId, 'Failed', $payment['payment_status'], 'Failed', json_encode($order));
        http_response_code(502);
        echo json_encode(['error' => $order['message'] ?? 'Failed to create PayPal order']);
        return;
    }

    $_SESSION['paypal_pending_orders'][$order['id']] = $paymentId;
    $paymentModel->addLog($paymentId, $userId, 'Initiated', $payment['payment_status'], $payment['payment_status'], json_encode($order));
    $paymentModel->updatePaymentStatus($paymentId, $userId, 'Pending');
    $paymentModel->addLog($paymentId, $userId, 'Pending', $payment['payment_status'], 'Pending', json_encode(['paypal_order_id' => $order['id']]));

    echo json_encode([
        'success' => true,
        'order_id' => $order['id'],
        'approval_url' => $approveUrl,
    ]);
}

function handlePaymentComplete(?array $input, $paymentModel): void
{
    global $paypalSandboxUrl;

    $userId = getAuthenticatedUserId();
    $paymentId = getInputPaymentId($input);
    $orderId = trim((string)($input['order_id'] ?? ''));
    $payment = $paymentModel->getPaymentById($paymentId, $userId);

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

    $accessToken = getPayPalAccessToken();
    if (!$accessToken) {
        http_response_code(502);
        echo json_encode(['error' => 'Unable to connect to PayPal Sandbox']);
        return;
    }

    // Capture finalizes the PayPal order and provides the transaction IDs stored in payment.
    $ch = curl_init($paypalSandboxUrl . '/v2/checkout/orders/' . urlencode($orderId) . '/capture');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, '{}');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken,
    ]);

    $response = curl_exec($ch);
    $capture = json_decode($response, true) ?: [];
    $captureItem = $capture['purchase_units'][0]['payments']['captures'][0] ?? [];
    $capturedAmount = (float)($captureItem['amount']['value'] ?? 0);
    $expectedAmount = (float)$payment['amount'];

    if (($capture['status'] ?? '') === 'COMPLETED' && abs($capturedAmount - $expectedAmount) < 0.01) {
        $transactionId = $captureItem['id'] ?? ($capture['id'] ?? $orderId);
        $payerId = $capture['payer']['payer_id'] ?? null;

        $paymentModel->updatePaymentStatus($paymentId, $userId, 'Paid', $transactionId, $payerId, $orderId);
        $paymentModel->addLog($paymentId, $userId, 'Completed', $payment['payment_status'], 'Paid', json_encode($capture));
        unset($_SESSION['paypal_pending_orders'][$orderId]);

        echo json_encode([
            'success' => true,
            'transaction_id' => $transactionId,
            'status' => 'Paid',
        ]);
        return;
    }

    $paymentModel->updatePaymentStatus($paymentId, $userId, 'Failed');
    $paymentModel->addLog($paymentId, $userId, 'Failed', $payment['payment_status'], 'Failed', json_encode($capture));
    http_response_code(502);
    echo json_encode(['error' => $capture['message'] ?? 'PayPal payment capture failed']);
}

function handlePaymentFail(?array $input, $paymentModel): void
{
    $userId = getAuthenticatedUserId();
    $paymentId = getInputPaymentId($input);
    $orderId = trim((string)($input['order_id'] ?? ''));
    $payment = $paymentModel->getPaymentById($paymentId, $userId);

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
    $paymentModel->updatePaymentStatus($paymentId, $userId, 'Failed');
    $paymentModel->addLog($paymentId, $userId, 'Failed', $payment['payment_status'], 'Failed', $payload);

    if ($orderId !== '') {
        unset($_SESSION['paypal_pending_orders'][$orderId]);
    }

    echo json_encode(['success' => true, 'status' => 'Failed']);
}

function handlePaymentNotes(?array $input, $paymentModel): void
{
    $userId = getAuthenticatedUserId();
    $paymentId = getInputPaymentId($input);
    $payment = $paymentModel->getPaymentById($paymentId, $userId);

    if (!$payment) {
        http_response_code(404);
        echo json_encode(['error' => 'Payment due not found']);
        return;
    }

    $notes = trim((string)($input['notes'] ?? ''));
    $notes = $notes === '' ? null : mb_substr($notes, 0, 1000);

    $paymentModel->updateNotes($paymentId, $userId, $notes);
    $paymentModel->addLog(
        $paymentId,
        $userId,
        'Notes Updated',
        $payment['payment_status'],
        $payment['payment_status'],
        json_encode(['notes' => $notes])
    );

    echo json_encode(['success' => true, 'notes' => $notes]);
}

function handlePut($endpoint, $input, $userModel)
{
    if (preg_match('/^user\/(\d+)$/', $endpoint, $matches)) {
        $userId = (int)$matches[1];

        // Check if user exists
        $existingUser = $userModel->getUser($userId);
        if (!$existingUser) {
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
            return;
        }

        // Validate required fields
        $requiredFields = [
            'first_name' => 'First name',
            'last_name' => 'Last name',
            'contact_number' => 'Contact number',
            'nickname' => 'Nickname',
            'sex' => 'Sex',
            'birth_date' => 'Birth date',
            'birth_place' => 'Birth place',
            'address' => 'Address'
        ];

        foreach ($requiredFields as $field => $label) {
            if (empty(trim((string)($input[$field] ?? '')))) {
                http_response_code(400);
                echo json_encode(['error' => $label . ' is required']);
                return;
            }
        }

        // Hash password if provided
        $password = $existingUser['password']; // Keep existing password
        if (!empty($input['password'])) {
            $passwordInfo = password_get_info($input['password']);
            $password = $passwordInfo['algo'] !== 0
                ? $input['password']
                : password_hash($input['password'], PASSWORD_DEFAULT);
        }

        $updateData = [
            'first_name' => trim($input['first_name']),
            'last_name' => trim($input['last_name']),
            'password' => $password,
            'contact_number' => trim($input['contact_number']),
            'nickname' => trim($input['nickname']),
            'sex' => $input['sex'],
            'birth_date' => $input['birth_date'],
            'birth_place' => trim($input['birth_place']),
            'address' => trim($input['address'])
        ];

        if ($userModel->updateUser($userId, $updateData)) {
            echo json_encode([
                'success' => true,
                'message' => 'User updated successfully'
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update user']);
        }
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
    }
}
