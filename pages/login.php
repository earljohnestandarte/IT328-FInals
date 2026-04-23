<?php

require_once __DIR__ . '/../config/config.php';

$authClient = $client->createAuthUrl();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PHP Authentication App</title>
</head>

<body>
    <h1>Login</h1>

    <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>
        <div style="color: green; margin-bottom: 20px;">
            Registration successful! Please login with your credentials.
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div style="color: red; margin-bottom: 20px;">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <h2>Standard Login</h2>
    <form method="POST" action="index.php?page=login">
        <div>
            <label for="email_address">Email Address:</label><br>
            <input type="email" id="email_address" name="email_address" required
                value="<?php echo htmlspecialchars($_POST['email_address'] ?? ''); ?>">
        </div>

        <div>
            <label for="password">Password:</label><br>
            <input type="password" id="password" name="password" required>
        </div>

        <div style="margin-top: 20px;">
            <button type="submit">Login</button>
        </div>
    </form>

    <h2>Or Login with Google</h2>
    <a href="<?php echo htmlspecialchars($authClient); ?>">
        <button>Sign in with Google</button>
    </a>

    <div style="margin-top: 20px;">
        <a href="index.php?page=register">Don't have an account? Register here</a>
    </div>
</body>

</html>