<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - PHP Authentication App</title>
</head>

<body>
    <h1>Welcome to your Dashboard</h1>

    <?php if (isset($_SESSION['user_name'])): ?>
        <p>Hello, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div style="color: red; margin-bottom: 20px;">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($success)): ?>
        <div style="color: green; margin-bottom: 20px;">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <?php if ($user): ?>
        <h2>Your Profile</h2>

        <form method="POST" action="index.php?page=update-profile">
            <div>
                <label for="first_name">First Name:</label><br>
                <input type="text" id="first_name" name="first_name" readonly
                    value="<?php echo htmlspecialchars($user['first_name']); ?>">
                <small style="color: gray;">(Cannot be changed)</small>
            </div>

            <div>
                <label for="last_name">Last Name:</label><br>
                <input type="text" id="last_name" name="last_name" readonly
                    value="<?php echo htmlspecialchars($user['last_name']); ?>">
                <small style="color: gray;">(Cannot be changed)</small>
            </div>

            <div>
                <label for="email_address">Email Address:</label><br>
                <input type="email" id="email_address" name="email_address" readonly
                    value="<?php echo htmlspecialchars($user['email_address']); ?>">
                <small style="color: gray;">(Cannot be changed)</small>
            </div>

            <div>
                <label for="password">New Password (leave blank to keep current):</label><br>
                <input type="password" id="password" name="password">
            </div>

            <div>
                <label for="contact_number">Contact Number:</label><br>
                <input type="text" id="contact_number" name="contact_number"
                    value="<?php echo htmlspecialchars($user['contact_number'] ?? ''); ?>">
            </div>

            <div>
                <label for="nickname">Nickname:</label><br>
                <input type="text" id="nickname" name="nickname"
                    value="<?php echo htmlspecialchars($user['nickname'] ?? ''); ?>">
            </div>

            <div>
                <label for="sex">Sex:</label><br>
                <select id="sex" name="sex">
                    <option value="">Select</option>
                    <option value="M" <?php echo ($user['sex'] ?? '') === 'M' ? 'selected' : ''; ?>>Male</option>
                    <option value="F" <?php echo ($user['sex'] ?? '') === 'F' ? 'selected' : ''; ?>>Female</option>
                </select>
            </div>

            <div>
                <label for="birth_date">Birth Date:</label><br>
                <input type="date" id="birth_date" name="birth_date"
                    value="<?php echo htmlspecialchars($user['birth_date'] ?? ''); ?>">
            </div>

            <div>
                <label for="birth_place">Birth Place:</label><br>
                <input type="text" id="birth_place" name="birth_place"
                    value="<?php echo htmlspecialchars($user['birth_place'] ?? ''); ?>">
            </div>

            <div>
                <label for="address">Address:</label><br>
                <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
            </div>

            <?php if ($user['image_url']): ?>
                <div>
                    <label>Profile Image:</label><br>
                    <img src="<?php echo htmlspecialchars($user['image_url']); ?>" alt="Profile Image" style="max-width: 100px; max-height: 100px;">
                    <small style="color: gray;">(From Google OAuth - cannot be changed)</small>
                </div>
            <?php endif; ?>

            <div>
                <label>Account Created:</label><br>
                <span><?php echo htmlspecialchars($user['created_at']); ?></span>
                <small style="color: gray;">(Read-only)</small>
            </div>

            <div>
                <label>Last Updated:</label><br>
                <span><?php echo htmlspecialchars($user['updated_at']); ?></span>
                <small style="color: gray;">(Read-only)</small>
            </div>

            <div style="margin-top: 20px;">
                <button type="submit">Update Profile</button>
            </div>
        </form>
    <?php else: ?>
        <p>Unable to load your profile information.</p>
    <?php endif; ?>

    <div style="margin-top: 30px;">
        <a href="index.php?page=logout">Logout</a>
    </div>
</body>

</html>