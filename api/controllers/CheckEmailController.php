<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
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
    // Get email from query parameter
    $email = $_GET['email'] ?? '';
    if (empty($email)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Email parameter is required']);
        exit;
    }

    // Check if email exists
    $user = $userModel->getUserByEmail($email);

    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'message' => 'Email check completed',
        'exists' => $user !== null,
        'user' => $user ? ['id' => $user['id']] : null
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
