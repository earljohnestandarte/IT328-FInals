<?php

require_once 'config/config.php';
require_once 'config/Database.php';
require_once 'api/models/UserModel.php';

use App\Config\Database;
use Api\Models\UserModel;

if (isset($_GET['code'])) {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    $client->setAccessToken($token);

    $google_oauth = new Google\Service\Oauth2($client);
    $google_account_info = $google_oauth->userinfo->get();

    $google_user = [
        'first_name' => $google_account_info->givenName,
        'last_name' => $google_account_info->familyName,
        'email_address' => $google_account_info->email,
        'image_url' => $google_account_info->picture
    ];

    $_SESSION['google_user'] = $google_user;

    $action = $_SESSION['oauth_action'] ?? 'register';

    if ($action === 'login') {
        // For login, check if user exists and log them in
        $db = new Database();
        $connection = $db->connection('localhost', 'root', '', 'it328');
        $userModel = new UserModel($connection);

        $user = $userModel->getUserByEmail($google_user['email_address']);
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            unset($_SESSION['google_user']);
            unset($_SESSION['oauth_action']);
            header('Location: index.php?page=dashboard');
            exit;
        } else {
            // User not found, redirect to register
            unset($_SESSION['oauth_action']);
            header('Location: index.php?page=register&google=1');
            exit;
        }
    } else {
        // For register, redirect to register page
        unset($_SESSION['oauth_action']);
        header('Location: index.php?page=register&google=1');
        exit;
    }
} else {
    // No code, redirect to home
    header('Location: index.php');
    exit;
}
