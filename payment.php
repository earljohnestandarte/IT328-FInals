<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/api/models/TransactionModel.php';

use App\Config\Database;
use Api\Models\TransactionModel;

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$userId = $_SESSION['user_id'];

$database = new Database();
$connection = $database->connection('localhost', 'root', '', 'it328');
$transactionModel = new TransactionModel($connection);

if ($transactionModel->isUserPaid($userId)) {
    // User has already paid, redirect to dashboard
    header('Location: index.php?page=dashboard');
    exit;
}

header('Location: index.php?page=payment');
exit;
