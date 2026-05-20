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

    $lockMessage = getLoginLockMessage($email);
    if ($lockMessage) {
        http_response_code(429);
        echo json_encode(['status' => 'error', 'message' => $lockMessage]);
        exit;
    }

    $user = $userModel->getUserByEmail($email);
    if (!$user) {
        recordFailedLogin($email);
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'User not found']);
        exit;
    }

    if (empty($user['password'])) {
        recordFailedLogin($email);
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'This account uses Google sign-in. Please continue with Google.']);
        exit;
    }

    if (!password_verify($password, $user['password'])) {
        recordFailedLogin($email);
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Incorrect email address or password']);
        exit;
    }

    clearLoginAttempts($email);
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
