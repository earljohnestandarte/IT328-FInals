<?php

require_once 'config/config.php';

if (isset($_GET['code'])) {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    $client->setAccessToken($token);

    $google_oauth = new Google\Service\Oauth2($client);
    $google_account_info = $google_oauth->userinfo->get();

    $google_data = [
        'first_name' => $google_account_info->givenName,
        'last_name' => $google_account_info->familyName,
        'email_address' => $google_account_info->email,
        'image_url' => $google_account_info->picture
    ];

    // Use cURL to call OAuthController API
    $ch = curl_init('http://localhost/IT328/OAuth/api/controllers/OAuthController.php');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($google_data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = json_decode($response, true);

    if ($httpCode === 200 && isset($result['status']) && $result['status'] === 'success') {
        if ($result['action'] === 'login') {
            // User exists, log them in and redirect to dashboard
            $_SESSION['user_id'] = $result['user']['id'];
            $_SESSION['user_name'] = $result['user']['first_name'] . ' ' . $result['user']['last_name'];
            header('Location: index.php?page=dashboard');
            exit;
        } elseif ($result['action'] === 'register') {
            // User does not exist, set prefill data and redirect to register
            $_SESSION['google_prefill'] = $result['prefill'];
            header('Location: index.php?page=register');
            exit;
        }
    } else {
        // Error handling
        $_SESSION['oauth_error'] = $result['message'] ?? 'OAuth processing failed';
        $targetPage = ($_SESSION['oauth_action'] ?? 'login') === 'register' ? 'register' : 'login';
        header('Location: index.php?page=' . $targetPage);
        exit;
    }
} else {
    // No code, redirect to home
    header('Location: index.php');
    exit;
}
