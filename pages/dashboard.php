<?php
require_once __DIR__ . '/../config/Database.php';

use App\Config\Database;

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$userId = $_SESSION['user_id'];
$user = null;
$error = null;
$success = null;

// Handle profile update via cURL to API
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requiredFields = [
        'first_name' => 'First name',
        'last_name' => 'Last name'
    ];

    foreach ($requiredFields as $field => $label) {
        if (empty(trim((string)($_POST[$field] ?? '')))) {
            $error = $label . ' is required.';
            break;
        }
    }

    if (!$error) {
        $newPassword = !empty($_POST['password'])
            ? password_hash($_POST['password'], PASSWORD_DEFAULT)
            : null;

        // Call UpdateProfileController API via cURL
        $ch = curl_init('http://localhost/IT328/OAuth/api/controllers/UpdateProfileController.php');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'id' => $userId,
            'first_name' => trim($_POST['first_name']),
            'last_name' => trim($_POST['last_name']),
            'password' => $newPassword,
            'contact_number' => trim($_POST['contact_number'] ?? '') ?: null,
            'nickname' => trim($_POST['nickname'] ?? '') ?: null,
            'sex' => trim($_POST['sex'] ?? '') ?: null,
            'birth_date' => !empty($_POST['birth_date']) ? $_POST['birth_date'] : null,
            'birth_place' => trim($_POST['birth_place'] ?? '') ?: null,
            'address' => trim($_POST['address'] ?? '') ?: null
        ]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $result = json_decode($response, true);

        if ($response === false) {
            $error = 'Update API request failed: ' . $curlError;
        } elseif (!is_array($result)) {
            $error = 'Update API returned an invalid response.';
        } elseif ($httpCode === 200 && isset($result['status']) && $result['status'] === 'success') {
            $success = 'Profile updated successfully!';
            $_SESSION['user_name'] = trim($_POST['first_name']) . ' ' . trim($_POST['last_name']);
        } else {
            $error = $result['message'] ?? 'Failed to update profile.';
        }
    }
}

// Get user profile via cURL to API
$ch = curl_init('http://localhost/IT328/OAuth/api/controllers/ProfileController.php?id=' . $userId);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

$result = json_decode($response, true);

if ($httpCode === 200 && isset($result['status']) && $result['status'] === 'success') {
    $user = $result['user'];
} else {
    $error = $result['message'] ?? 'Failed to load user profile.';
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - PHP Authentication App</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/styles.css?v=profile-photo-1">
</head>

<body>
    <div class="container">
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 style="margin: 0; font-size: 2rem; font-weight: 600;">Dashboard</h1>
                <a href="index.php?page=logout" class="btn btn-secondary" style="margin: 0;">Logout</a>
            </div>

            <?php if (isset($_SESSION['user_name'])): ?>
                <p style="font-size: 1.1rem; color: #666; margin-bottom: 1rem;">Welcome, <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong>!</p>

                <div style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                        <h2 style="margin: 0; font-size: 1.2rem;">Payment Summary</h2>
                        <a href="index.php?page=payment" class="btn btn-secondary" style="padding: 0.55rem 1rem;">Open Payments</a>
                    </div>
                    <div class="payment-table-wrap">
                        <table class="payment-table">
                            <thead>
                                <tr>
                                    <th>Due Type</th>
                                    <th>Due Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Paid Date</th>
                                    <th>Transaction ID</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="paymentSummaryBody">
                                <tr>
                                    <td colspan="7" style="text-align: center; color: #737373;">Loading payments...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div style="background: #ffffff; border: 1px solid #e5e5e5; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                    <h2 style="margin: 0 0 1rem 0; font-size: 1.2rem;">Payment History</h2>
                    <div class="payment-table-wrap">
                        <table class="payment-table">
                            <thead>
                                <tr>
                                    <th>Date &amp; Time</th>
                                    <th>Due Type</th>
                                    <th>Action Type</th>
                                    <th>PayPal Response</th>
                                </tr>
                            </thead>
                            <tbody id="paymentHistoryBody">
                                <tr>
                                    <td colspan="4" style="text-align: center; color: #737373;">Loading history...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div style="color: #dc2626; background-color: #fee2e2; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; border: 1px solid #f87171;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($success)): ?>
                <div style="color: #16a34a; background-color: #dcfce3; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; border: 1px solid #86efac;">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <?php if ($user): ?>
                <h2 style="margin-top: 0; margin-bottom: 1.5rem; font-size: 1.5rem; font-weight: 600;">Your Profile</h2>

                <?php if (!empty($user['image_url']) && filter_var($user['image_url'], FILTER_VALIDATE_URL)): ?>
                    <div class="profile-photo-wrap">
                        <div class="profile-photo-fallback">
                            <?php echo htmlspecialchars(strtoupper(substr($user['first_name'] ?? 'U', 0, 1) . substr($user['last_name'] ?? '', 0, 1))); ?>
                        </div>
                        <img
                            src="<?php echo htmlspecialchars($user['image_url'], ENT_QUOTES, 'UTF-8'); ?>"
                            alt="Profile photo"
                            class="profile-photo-img"
                            referrerpolicy="no-referrer"
                            loading="lazy"
                            decoding="async"
                            onerror="this.style.display='none';">
                    </div>
                <?php endif; ?>

                <form method="POST" action="index.php?page=dashboard">
                    <div class="form-group">
                        <label for="first_name" class="form-label">First Name</label>
                        <input type="text" id="first_name" name="first_name" class="form-input" required value="<?php echo htmlspecialchars($user['first_name']); ?>">
                    </div>

                    <div class="form-group">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" id="last_name" name="last_name" class="form-input" required value="<?php echo htmlspecialchars($user['last_name']); ?>">
                    </div>

                    <div class="form-group">
                        <label for="email_address" class="form-label">Email Address</label>
                        <input type="email" id="email_address" name="email_address" class="form-input" readonly value="<?php echo htmlspecialchars($user['email_address']); ?>" readonly>
                        <small style="color: #999; display: block; margin-top: 0.25rem;">Cannot be changed</small>
                    </div>

                    <div class="form-group">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="password" id="new_password" name="password" class="form-input" placeholder="Leave blank to keep current password">
                    </div>

                    <div class="form-group">
                        <label for="contact_number" class="form-label">Contact Number</label>
                        <input type="text" id="contact_number" name="contact_number" class="form-input" value="<?php echo htmlspecialchars($user['contact_number'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="nickname" class="form-label">Nickname</label>
                        <input type="text" id="nickname" name="nickname" class="form-input" value="<?php echo htmlspecialchars($user['nickname'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="sex" class="form-label">Sex</label>
                        <select id="sex" name="sex" class="form-input">
                            <option value="" disabled selected hidden>Select</option>
                            <option value="M" <?php echo ($user['sex'] ?? '') === 'M' ? 'selected' : ''; ?>>Male</option>
                            <option value="F" <?php echo ($user['sex'] ?? '') === 'F' ? 'selected' : ''; ?>>Female</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="birth_date" class="form-label">Birth Date</label>
                        <input type="date" id="birth_date" name="birth_date" class="form-input" value="<?php echo htmlspecialchars($user['birth_date'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="birth_place" class="form-label">Birth Place</label>
                        <input type="text" id="birth_place" name="birth_place" class="form-input" value="<?php echo htmlspecialchars($user['birth_place'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="address" class="form-label">Address</label>
                        <textarea id="address" name="address" class="form-input" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Account Created</label>
                        <p style="margin: 0; color: #666; font-size: 0.9rem;"><?php echo htmlspecialchars($user['created_at']); ?></p>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Last Updated</label>
                        <p style="margin: 0; color: #666; font-size: 0.9rem;"><?php echo htmlspecialchars($user['updated_at']); ?></p>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full" style="margin-top: 1.5rem;">Update Profile</button>
                </form>
            <?php else: ?>
                <p style="color: #666;">Unable to load your profile information.</p>
            <?php endif; ?>
        </div>
    </div>

    <script src="./assets/js/app.js"></script>
    <script src="./assets/js/api-client.js?v=modular-1"></script>
    <script src="./assets/js/payment.js?v=notes-display-1"></script>
</body>

</html>
