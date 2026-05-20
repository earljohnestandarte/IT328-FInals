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

use App\Config\Database;
use Api\Models\UserModel;

$db = new Database();
$connection = $db->connection('localhost', 'root', '', 'it328');
$userModel = new UserModel($connection);

try {
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate required fields
    if (empty($input['first_name']) || empty($input['last_name']) || empty($input['email_address'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'First name, last name, and email are required']);
        exit;
    }

    // Check if email exists
    if ($userModel->emailExists($input['email_address'])) {
        http_response_code(409);
        echo json_encode(['status' => 'error', 'message' => 'Email address already exists']);
        exit;
    }

    // Hash password if provided
    $password = null;
    if (!empty($input['password'])) {
        $passwordInfo = password_get_info($input['password']);
        $password = $passwordInfo['algo'] !== 0
            ? $input['password']
            : password_hash($input['password'], PASSWORD_DEFAULT);
    }

    // Prepare user data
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

    // Create user
    if ($userModel->createUser($userData)) {
        $newUser = $userModel->getUserByEmail($input['email_address']);
        http_response_code(201);
        echo json_encode([
            'status' => 'success',
            'message' => 'User registered successfully',
            'user' => ['id' => $newUser['id']]
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to register user']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
