<?php

namespace App\Controllers;

use Google\Service\OAuth2;

class AuthController
{
    private $apiBaseUrl = 'http://localhost/IT328/OAuth/api.php';

    private function makeApiRequest($endpoint, $method = 'GET', $data = null)
    {
        $url = $this->apiBaseUrl . '/' . $endpoint;

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

        if ($data !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Content-Length: ' . strlen(json_encode($data))
            ]);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        return [
            'response' => json_decode($response, true),
            'http_code' => $httpCode
        ];
    }

    public function register()
    {
        $isGoogleRegister = isset($_GET['google']) && $_GET['google'] === '1' && isset($_SESSION['google_user']);
        $googleUser = $_SESSION['google_user'] ?? null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['google_register'])) {
                if (!$googleUser) {
                    $error = "Google registration session expired. Please try again.";
                    require 'pages/register.php';
                    return;
                }

                $userData = [
                    'first_name' => trim($googleUser['first_name']),
                    'last_name' => trim($googleUser['last_name']),
                    'email_address' => trim($googleUser['email_address']),
                    'image_url' => $googleUser['image_url'],
                    'password' => null,
                    'contact_number' => $_POST['contact_number'] ?? null,
                    'nickname' => $_POST['nickname'] ?? null,
                    'sex' => $_POST['sex'] ?? null,
                    'birth_date' => !empty($_POST['birth_date']) ? $_POST['birth_date'] : null,
                    'birth_place' => $_POST['birth_place'] ?? null,
                    'address' => $_POST['address'] ?? null
                ];

                $result = $this->makeApiRequest('user/register', 'POST', $userData);

                if ($result['http_code'] === 200 && isset($result['response']['success'])) {
                    $_SESSION['user_id'] = $result['response']['user']['id'];
                    $_SESSION['user_name'] = $userData['first_name'] . ' ' . $userData['last_name'];
                    unset($_SESSION['google_user']);
                    header("Location: index.php?page=dashboard");
                    exit;
                }

                $error = $result['response']['error'] ?? 'Registration failed';
                require 'pages/register.php';
                return;
            }

            // Standard registration flow
            if (
                empty($_POST['first_name']) || empty($_POST['last_name']) ||
                empty($_POST['email_address']) || empty($_POST['password'])
            ) {
                $error = "First name, last name, email, and password are required.";
                require 'pages/register.php';
                return;
            }

            $userData = [
                'first_name' => trim($_POST['first_name']),
                'last_name' => trim($_POST['last_name']),
                'email_address' => trim($_POST['email_address']),
                'password' => $_POST['password'],
                'contact_number' => $_POST['contact_number'] ?? null,
                'nickname' => $_POST['nickname'] ?? null,
                'sex' => $_POST['sex'] ?? null,
                'birth_date' => !empty($_POST['birth_date']) ? $_POST['birth_date'] : null,
                'birth_place' => $_POST['birth_place'] ?? null,
                'address' => $_POST['address'] ?? null,
                'image_url' => null
            ];

            $result = $this->makeApiRequest('user/register', 'POST', $userData);

            if ($result['http_code'] === 200 && isset($result['response']['success'])) {
                header("Location: index.php?page=login&status=success");
                exit;
            }

            $error = $result['response']['error'] ?? 'Registration failed';
            require 'pages/register.php';
            return;
        }

        require 'pages/register.php';
    }

    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email_address'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($email) || empty($password)) {
                $error = "Email and password are required.";
                require 'pages/login.php';
                return;
            }

            // Make API request
            $result = $this->makeApiRequest('user/login', 'POST', [
                'email_address' => $email,
                'password' => $password
            ]);

            if ($result['http_code'] === 200 && isset($result['response']['success'])) {
                // Store user ID in session
                $_SESSION['user_id'] = $result['response']['user']['id'];
                $_SESSION['user_name'] = $result['response']['user']['first_name'] . ' ' . $result['response']['user']['last_name'];

                // Redirect to dashboard
                header("Location: index.php?page=dashboard");
                exit;
            } else {
                $error = $result['response']['error'] ?? 'Login failed';
                require 'pages/login.php';
                return;
            }
        }

        require 'pages/login.php';
    }

    public function googleCallback()
    {
        require_once __DIR__ . '/../config/config.php';

        if (isset($_GET['code'])) {
            $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
            $client->setAccessToken($token);

            // Fetch user profile
            $googleService = new OAuth2($client);
            $userInfo = $googleService->userinfo->get();

            // Check if user exists via API
            $checkResult = $this->makeApiRequest('user/check-email?email=' . urlencode($userInfo->email));

            if ($checkResult['http_code'] === 200) {
                if (!$checkResult['response']['exists']) {
                    $_SESSION['google_user'] = [
                        'first_name' => $userInfo->givenName,
                        'last_name' => $userInfo->familyName,
                        'email_address' => $userInfo->email,
                        'image_url' => $userInfo->picture
                    ];

                    header('Location: index.php?page=register&google=1');
                    exit();
                }

                $userId = $checkResult['response']['user']['id'];
                $_SESSION['user_id'] = $userId;
                $_SESSION['user_name'] = $userInfo->givenName . ' ' . $userInfo->familyName;
                header('Location: index.php?page=dashboard');
                exit();
            }

            die("Failed to check user existence");
        }

        die("Invalid OAuth callback");
    }
}
