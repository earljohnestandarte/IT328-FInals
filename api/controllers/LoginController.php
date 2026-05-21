<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../services/LoginAttemptService.php';

use App\Config\Database;
use Api\Models\UserModel;
use Api\Services\LoginAttemptService;

$db = new Database();
$connection = $db->connection('localhost', 'root', '', 'it328');
$userModel = new UserModel($connection);
$loginAttemptService = new LoginAttemptService();

try {
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate required fields
    $email = $input['email_address'] ?? '';
    $password = $input['password'] ?? '';

    if (empty($email) || empty($password)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Email and password are required']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'A valid email address is required']);
        exit;
    }

    $lockMessage = $loginAttemptService->getLockMessage($email);
    if ($lockMessage) {
        http_response_code(429);
        echo json_encode(['status' => 'error', 'message' => $lockMessage]);
        exit;
    }

    $user = $userModel->getUserByEmail($email);
    if (!$user) {
        $loginAttemptService->recordFailure($email);
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'User not found']);
        exit;
    }

    if (empty($user['password'])) {
        $loginAttemptService->recordFailure($email);
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'This account uses Google sign-in. Please continue with Google.']);
        exit;
    }

    if (!password_verify($password, $user['password'])) {
        $loginAttemptService->recordFailure($email);
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Incorrect email address or password']);
        exit;
    }

    $loginAttemptService->clear($email);
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'message' => 'Login successful',
        'user' => [
            'id' => $user['id'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'email_address' => $user['email_address']
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
