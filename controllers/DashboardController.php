<?php

namespace App\Controllers;

class DashboardController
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

    public function dashboard()
    {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            header("Location: index.php?page=login");
            exit;
        }

        $userId = $_SESSION['user_id'];
        $user = null;
        $error = null;
        $success = null;

        // Check for flash messages
        if (isset($_SESSION['error'])) {
            $error = $_SESSION['error'];
            unset($_SESSION['error']);
        }
        if (isset($_SESSION['success'])) {
            $success = $_SESSION['success'];
            unset($_SESSION['success']);
        }

        // Get user profile via API
        $result = $this->makeApiRequest('user/' . $userId);

        if ($result['http_code'] === 200 && isset($result['response']['user'])) {
            $user = $result['response']['user'];
        } else {
            $error = $result['response']['error'] ?? 'Failed to load user profile';
        }

        require 'pages/dashboard.php';
    }

    public function updateProfile()
    {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            header("Location: index.php?page=login");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userId = $_SESSION['user_id'];

            // Validate required fields
            if (empty($_POST['first_name']) || empty($_POST['last_name'])) {
                $_SESSION['error'] = "First name and last name are required.";
                header("Location: index.php?page=dashboard");
                exit;
            }

            // Validate password match if password is provided
            if (!empty($_POST['password']) && $_POST['password'] !== $_POST['confirm_password']) {
                $_SESSION['error'] = "Passwords do not match.";
                header("Location: index.php?page=dashboard");
                exit;
            }

            // Prepare update data
            $updateData = [
                'first_name' => trim($_POST['first_name']),
                'last_name' => trim($_POST['last_name']),
                'password' => !empty($_POST['password']) ? $_POST['password'] : null,
                'contact_number' => $_POST['contact_number'] ?? null,
                'nickname' => $_POST['nickname'] ?? null,
                'sex' => $_POST['sex'] ?? null,
                'birth_date' => !empty($_POST['birth_date']) ? $_POST['birth_date'] : null,
                'birth_place' => $_POST['birth_place'] ?? null,
                'address' => $_POST['address'] ?? null
            ];

            // Make API request to update user
            $result = $this->makeApiRequest('user/' . $userId, 'PUT', $updateData);

            if ($result['http_code'] === 200 && isset($result['response']['success'])) {
                $_SESSION['success'] = "Profile updated successfully!";
                // Update session name if first/last name changed
                $_SESSION['user_name'] = $updateData['first_name'] . ' ' . $updateData['last_name'];
            } else {
                $_SESSION['error'] = $result['response']['error'] ?? 'Failed to update profile';
            }
        }

        header("Location: index.php?page=dashboard");
        exit;
    }
}
