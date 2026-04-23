<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once 'config/Database.php';
require_once 'models/User.php';

use App\Config\Database;
use App\Models\User;

// Database connection
$db = new Database();
$connection = $db->connection('localhost', 'root', '', 'it328');
$userModel = new User($connection);

// Get the request method and path
$method = $_SERVER['REQUEST_METHOD'];
$request = $_SERVER['REQUEST_URI'];

// Remove query string from request URI
$request = explode('?', $request)[0];

// Parse the endpoint
$endpoint = str_replace('/IT328/OAuth/api.php', '', $request);
$endpoint = trim($endpoint, '/');

// Get JSON input for POST/PUT requests
$input = json_decode(file_get_contents('php://input'), true);

try {
    switch ($method) {
        case 'GET':
            handleGet($endpoint, $userModel);
            break;
        case 'POST':
            handlePost($endpoint, $input, $userModel);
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

function handleGet($endpoint, $userModel)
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

function handlePost($endpoint, $input, $userModel)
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

        $user = $userModel->authenticateUser($email, $password);
        if ($user) {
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
        } else {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid email or password']);
        }
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
    }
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
        if (empty($input['first_name']) || empty($input['last_name'])) {
            http_response_code(400);
            echo json_encode(['error' => 'First name and last name are required']);
            return;
        }

        // Hash password if provided
        $password = $existingUser['password']; // Keep existing password
        if (!empty($input['password'])) {
            $password = password_hash($input['password'], PASSWORD_DEFAULT);
        }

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
