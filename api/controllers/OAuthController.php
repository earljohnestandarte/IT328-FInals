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
        $lockMessage = getLoginLockMessage($email);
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
