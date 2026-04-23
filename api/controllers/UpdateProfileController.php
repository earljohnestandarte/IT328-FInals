<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'PUT') {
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
    $userId = $input['id'] ?? null;
    if (!$userId || !is_numeric($userId)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'User ID is required and must be numeric']);
        exit;
    }

    if (empty($input['first_name']) || empty($input['last_name'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'First name and last name are required']);
        exit;
    }

    // Check if user exists
    $existingUser = $userModel->getUserById((int)$userId);
    if (!$existingUser) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'User not found']);
        exit;
    }

    // Hash password if provided
    $password = $existingUser['password']; // Keep existing password
    if (!empty($input['password'])) {
        $password = password_hash($input['password'], PASSWORD_DEFAULT);
    }

    // Prepare update data
    $updateData = [
        'first_name' => trim($input['first_name']),
        'last_name' => trim($input['last_name']),
        'password' => $password,
        'contact_number' => $input['contact_number'] ?? null,
        'nickname' => $input['nickname'] ?? null,
        'sex' => $input['sex'] ?? null,
        'birth_date' => $input['birth_date'] ?? null,
        'birth_place' => $input['birth_place'] ?? null,
        'address' => $input['address'] ?? null
    ];

    // Update user
    if ($userModel->updateUser($userId, $updateData)) {
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => 'User updated successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to update user']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
