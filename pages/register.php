<?php
require_once __DIR__ . '/../config/config.php';

$_SESSION['oauth_action'] = 'register';
$googleRegisterUrl = $client->createAuthUrl();
$error = $_SESSION['oauth_error'] ?? null;
unset($_SESSION['oauth_error']);

$isGooglePrefill = isset($_SESSION['google_prefill']);
$googlePrefill = $_SESSION['google_prefill'] ?? null;

function callJsonApi(string $url, string $method = 'GET', ?array $payload = null): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }

    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false) {
        return ['ok' => false, 'http_code' => 0, 'data' => null, 'message' => 'API request failed: ' . $curlError];
    }

    $data = json_decode($response, true);
    if (!is_array($data)) {
        return ['ok' => false, 'http_code' => $httpCode, 'data' => null, 'message' => 'API returned an invalid response.'];
    }

    return ['ok' => $httpCode >= 200 && $httpCode < 300, 'http_code' => $httpCode, 'data' => $data, 'message' => $data['message'] ?? null];
}

function emailExistsViaApi(string $email): array
{
    $result = callJsonApi('http://localhost/IT328/OAuth/api/controllers/CheckEmailController.php', 'POST', [
        'email' => $email
    ]);

    if (!$result['ok']) {
        return ['ok' => false, 'exists' => false, 'message' => $result['message'] ?? 'Unable to verify email address.'];
    }

    return ['ok' => true, 'exists' => (bool)($result['data']['exists'] ?? false), 'message' => $result['message']];
}

// Handle standard registration via cURL to API
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['google_register'])) {
    $requiredFields = ['first_name', 'last_name', 'email_address', 'password'];
    foreach ($requiredFields as $field) {
        if (empty($_POST[$field])) {
            $error = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
            break;
        }
    }

    if (!$error) {
        $email = trim($_POST['email_address']);
        $emailCheck = emailExistsViaApi($email);

        if (!$emailCheck['ok']) {
            $error = $emailCheck['message'];
        } elseif ($emailCheck['exists']) {
            $error = 'Email address already exists.';
        }
    }

    if (!$error) {
        $apiResult = callJsonApi('http://localhost/IT328/OAuth/api/controllers/RegisterController.php', 'POST', [
            'first_name' => trim($_POST['first_name']),
            'last_name' => trim($_POST['last_name']),
            'email_address' => trim($_POST['email_address']),
            'password' => password_hash($_POST['password'], PASSWORD_DEFAULT),
            'contact_number' => $_POST['contact_number'] ?? null,
            'nickname' => $_POST['nickname'] ?? null,
            'sex' => $_POST['sex'] ?? null,
            'birth_date' => !empty($_POST['birth_date']) ? $_POST['birth_date'] : null,
            'birth_place' => $_POST['birth_place'] ?? null,
            'address' => $_POST['address'] ?? null,
            'image_url' => null
        ]);

        if ($apiResult['http_code'] === 201 && isset($apiResult['data']['status']) && $apiResult['data']['status'] === 'success') {
            header('Location: index.php?page=login&status=success');
            exit;
        } else {
            $error = $apiResult['message'] ?? 'Registration failed. Please try again.';
        }
    }
}

// Handle Google registration completion via cURL to API
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['google_register'])) {
    if (!$googlePrefill) {
        $error = 'Google registration session expired. Please try again.';
    } else {
        $emailCheck = emailExistsViaApi($googlePrefill['email_address']);

        if (!$emailCheck['ok']) {
            $error = $emailCheck['message'];
        } elseif ($emailCheck['exists']) {
            $error = 'Email address already exists.';
        }
    }

    if (!$error && $googlePrefill) {
        $apiResult = callJsonApi('http://localhost/IT328/OAuth/api/controllers/RegisterController.php', 'POST', [
            'first_name' => trim($googlePrefill['first_name']),
            'last_name' => trim($googlePrefill['last_name']),
            'email_address' => trim($googlePrefill['email_address']),
            'image_url' => $googlePrefill['image_url'],
            'password' => null,
            'contact_number' => $_POST['contact_number'] ?? null,
            'nickname' => $_POST['nickname'] ?? null,
            'sex' => $_POST['sex'] ?? null,
            'birth_date' => !empty($_POST['birth_date']) ? $_POST['birth_date'] : null,
            'birth_place' => $_POST['birth_place'] ?? null,
            'address' => $_POST['address'] ?? null
        ]);

        if ($apiResult['http_code'] === 201 && isset($apiResult['data']['status']) && $apiResult['data']['status'] === 'success') {
            $_SESSION['user_id'] = $apiResult['data']['user']['id'];
            $_SESSION['user_name'] = $googlePrefill['first_name'] . ' ' . $googlePrefill['last_name'];
            unset($_SESSION['google_prefill']);
            header('Location: index.php?page=dashboard');
            exit;
        } else {
            $error = $apiResult['message'] ?? 'Registration failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - PHP Authentication App</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/styles.css?v=profile-photo-1">
</head>

<body>
    <div class="container">
        <div class="card card-centered">
            <h1 style="text-align: center; margin-bottom: 2rem; font-size: 2rem; font-weight: 600;">Create Account</h1>

            <?php if (isset($error)): ?>
                <div style="color: #dc2626; background-color: #fee2e2; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; text-align: center; border: 1px solid #f87171;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!$isGooglePrefill): ?>
                <div style="margin-bottom: 1.5rem; text-align: center;">
                    <a href="<?php echo htmlspecialchars($googleRegisterUrl); ?>" class="btn btn-secondary btn-full" style="display: flex; justify-content: center; align-items: center; gap: 10px; text-decoration: none;">
                        <svg width="18" height="18" viewBox="0 0 24 24">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" />
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" />
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" />
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" />
                        </svg>
                        Continue with Google
                    </a>
                </div>
                <div class="divider"><span>OR</span></div>
            <?php else: ?>
                <div style="margin-bottom: 1.5rem; color: #059669; background-color: #d1fae5; padding: 0.75rem; border-radius: 6px; text-align: center; border: 1px solid #6ee7b7; font-size: 0.9rem;">
                    <strong>Google data found.</strong> Please complete the remaining fields.
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php?page=register<?php echo $isGooglePrefill ? '&google=1' : ''; ?>">
                <?php if ($isGooglePrefill && $googlePrefill): ?>
                    <input type="hidden" name="google_register" value="1">

                    <div class="form-group">
                        <label class="form-label">First Name</label>
                        <input type="text" class="form-input" readonly value="<?php echo htmlspecialchars($googlePrefill['first_name']); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Last Name</label>
                        <input type="text" class="form-input" readonly value="<?php echo htmlspecialchars($googlePrefill['last_name']); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-input" readonly value="<?php echo htmlspecialchars($googlePrefill['email_address']); ?>">
                    </div>

                    <?php if (!empty($googlePrefill['image_url']) && filter_var($googlePrefill['image_url'], FILTER_VALIDATE_URL)): ?>
                        <div class="form-group">
                            <label class="form-label">Google Profile Image</label>
                            <div class="google-photo-preview">
                                <div class="profile-photo-fallback">
                                    <?php echo htmlspecialchars(strtoupper(substr($googlePrefill['first_name'] ?? 'U', 0, 1) . substr($googlePrefill['last_name'] ?? '', 0, 1))); ?>
                                </div>
                                <img
                                    src="<?php echo htmlspecialchars($googlePrefill['image_url'], ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="Google profile photo"
                                    class="profile-photo-img"
                                    referrerpolicy="no-referrer"
                                    loading="lazy"
                                    decoding="async"
                                    onerror="this.style.display='none';">
                            </div>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="form-group">
                        <label for="first_name" class="form-label">First Name</label>
                        <input type="text" id="first_name" name="first_name" class="form-input" required value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" id="last_name" name="last_name" class="form-input" required value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="email_address" class="form-label">Email Address</label>
                        <input type="email" id="email_address" name="email_address" class="form-input" required value="<?php echo htmlspecialchars($_POST['email_address'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" class="form-input" required>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="contact_number" class="form-label">Contact Number</label>
                    <input type="text" id="contact_number" name="contact_number" class="form-input" value="<?php echo htmlspecialchars($_POST['contact_number'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="nickname" class="form-label">Nickname</label>
                    <input type="text" id="nickname" name="nickname" class="form-input" value="<?php echo htmlspecialchars($_POST['nickname'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="sex" class="form-label">Sex</label>
                    <select id="sex" name="sex" class="form-input">
                        <option value="" disabled selected hidden>Select</option>
                        <option value="M" <?php echo ($_POST['sex'] ?? '') === 'M' ? 'selected' : ''; ?>>Male</option>
                        <option value="F" <?php echo ($_POST['sex'] ?? '') === 'F' ? 'selected' : ''; ?>>Female</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="birth_date" class="form-label">Birth Date</label>
                    <input type="date" id="birth_date" name="birth_date" class="form-input" value="<?php echo htmlspecialchars($_POST['birth_date'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="birth_place" class="form-label">Birth Place</label>
                    <input type="text" id="birth_place" name="birth_place" class="form-input" value="<?php echo htmlspecialchars($_POST['birth_place'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="address" class="form-label">Address</label>
                    <textarea id="address" name="address" class="form-input" rows="3"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-full"><?php echo $isGooglePrefill ? 'Complete Google Registration' : 'Sign Up'; ?></button>
            </form>

            <p style="text-align: center; margin-top: 1.5rem; font-size: 0.9rem;">
                Already have an account? <a href="index.php?page=login" class="link">Sign in</a>
            </p>
        </div>
    </div>

    <script src="./assets/js/app.js"></script>
</body>

</html>
