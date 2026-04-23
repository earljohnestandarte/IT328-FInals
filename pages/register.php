<?php
$googleUser = $_SESSION['google_user'] ?? null;
$isGoogleRegister = $isGoogleRegister ?? false;

if (!$isGoogleRegister) {
    require_once __DIR__ . '/../config/config.php';
    $googleRegisterUrl = $client->createAuthUrl();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - PHP Authentication App</title>
</head>

<body>
    <h1>User Registration</h1>

    <?php if (isset($error)): ?>
        <div style="color: red; margin-bottom: 20px;">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <?php if (!$isGoogleRegister): ?>
        <div style="margin-bottom: 20px;">
            <a href="<?php echo htmlspecialchars($googleRegisterUrl); ?>">
                <button type="button">Continue with Google</button>
            </a>
        </div>
        <p>Or complete the registration form below.</p>
    <?php else: ?>
        <div style="margin-bottom: 20px; color: #333;">
            <strong>Google data found.</strong> Please complete the remaining information below to finish registration.
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?page=register<?php echo $isGoogleRegister ? '&google=1' : ''; ?>">
        <?php if ($isGoogleRegister && $googleUser): ?>
            <input type="hidden" name="google_register" value="1">

            <div>
                <label for="first_name">First Name:</label><br>
                <input type="text" id="first_name" name="first_name" readonly
                    value="<?php echo htmlspecialchars($googleUser['first_name']); ?>">
            </div>

            <div>
                <label for="last_name">Last Name:</label><br>
                <input type="text" id="last_name" name="last_name" readonly
                    value="<?php echo htmlspecialchars($googleUser['last_name']); ?>">
            </div>

            <div>
                <label for="email_address">Email Address:</label><br>
                <input type="email" id="email_address" name="email_address" readonly
                    value="<?php echo htmlspecialchars($googleUser['email_address']); ?>">
            </div>

            <div>
                <label>Google Profile Image:</label><br>
                <?php if (!empty($googleUser['image_url'])): ?>
                    <img src="<?php echo htmlspecialchars($googleUser['image_url']); ?>" alt="Google Profile Image" style="max-width: 100px; max-height: 100px;">
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div>
                <label for="first_name">First Name:</label><br>
                <input type="text" id="first_name" name="first_name" required
                    value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>">
            </div>

            <div>
                <label for="last_name">Last Name:</label><br>
                <input type="text" id="last_name" name="last_name" required
                    value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>">
            </div>

            <div>
                <label for="email_address">Email Address:</label><br>
                <input type="email" id="email_address" name="email_address" required
                    value="<?php echo htmlspecialchars($_POST['email_address'] ?? ''); ?>">
            </div>

            <div>
                <label for="password">Password:</label><br>
                <input type="password" id="password" name="password" required>
            </div>
        <?php endif; ?>

        <div>
            <label for="contact_number">Contact Number:</label><br>
            <input type="text" id="contact_number" name="contact_number"
                value="<?php echo htmlspecialchars($_POST['contact_number'] ?? ''); ?>">
        </div>

        <div>
            <label for="nickname">Nickname:</label><br>
            <input type="text" id="nickname" name="nickname"
                value="<?php echo htmlspecialchars($_POST['nickname'] ?? ''); ?>">
        </div>

        <div>
            <label for="sex">Sex:</label><br>
            <select id="sex" name="sex">
                <option value="">Select</option>
                <option value="M" <?php echo ($_POST['sex'] ?? '') === 'M' ? 'selected' : ''; ?>>Male</option>
                <option value="F" <?php echo ($_POST['sex'] ?? '') === 'F' ? 'selected' : ''; ?>>Female</option>
            </select>
        </div>

        <div>
            <label for="birth_date">Birth Date:</label><br>
            <input type="date" id="birth_date" name="birth_date"
                value="<?php echo htmlspecialchars($_POST['birth_date'] ?? ''); ?>">
        </div>

        <div>
            <label for="birth_place">Birth Place:</label><br>
            <input type="text" id="birth_place" name="birth_place"
                value="<?php echo htmlspecialchars($_POST['birth_place'] ?? ''); ?>">
        </div>

        <div>
            <label for="address">Address:</label><br>
            <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
        </div>

        <div style="margin-top: 20px;">
            <button type="submit"><?php echo $isGoogleRegister ? 'Complete Google Registration' : 'Register'; ?></button>
        </div>
    </form>

    <div style="margin-top: 20px;">
        <a href="index.php?page=login">Already have an account? Login here</a>
    </div>
</body>

</html>