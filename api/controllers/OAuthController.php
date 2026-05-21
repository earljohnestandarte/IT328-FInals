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
    $firstName = $input['first_name'] ?? '';
    $lastName = $input['last_name'] ?? '';
    $imageUrl = $input['image_url'] ?? '';

    if (empty($email) || empty($firstName) || empty($lastName)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Email, first name, and last name are required']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'A valid email address is required']);
        exit;
    }

    // Check if user exists
    $existingUser = $userModel->getUserByEmail($email);

    if ($existingUser) {
        $lockMessage = $loginAttemptService->getLockMessage($email);
        if ($lockMessage) {
            http_response_code(429);
            echo json_encode(['status' => 'error', 'message' => $lockMessage]);
            exit;
        }

        // User exists, return login action
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'action' => 'login',
            'user' => [
                'id' => $existingUser['id'],
                'first_name' => $existingUser['first_name'],
                'last_name' => $existingUser['last_name'],
                'email_address' => $existingUser['email_address']
            ]
        ]);
    } else {
        // User does not exist, return register action with prefill
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'action' => 'register',
            'prefill' => [
                'email_address' => $email,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'image_url' => $imageUrl
            ]
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
