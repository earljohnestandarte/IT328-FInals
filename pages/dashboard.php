<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - PHP Authentication App</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/styles.css">
</head>

<body>
    <div class="dashboard">
        <aside class="sidebar">
            <h2 style="margin-bottom: 2rem; font-size: 1.5rem; font-weight: 600;">Dashboard</h2>
            <nav>
                <ul class="sidebar-nav">
                    <li><a href="#" class="link">Profile</a></li>
                    <li><a href="index.php?page=logout" class="link" style="color: #dc2626;">Logout</a></li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">

            <div style="margin-bottom: 2rem; text-align: center;">
                <?php if (isset($_SESSION['user_name'])): ?>
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 25%, #f093fb 50%, #f5576c 75%, #4facfe 100%); background-clip: text; -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-size: 2.5rem; font-weight: 700; margin-bottom: 0.5rem; animation: rainbowGlow 3s ease-in-out infinite alternate;">
                        Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!
                    </div>
                    <p style="color: #6b7280; font-size: 1.1rem; margin-bottom: 1rem; font-style: italic;">We're glad to see you again</p>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div style="color: #dc2626; background-color: #fee2e2; padding: 1rem; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 1rem; animation: slideIn 0.3s ease;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($success)): ?>
                    <div style="color: #16a34a; background-color: #dcfce3; padding: 1rem; border-radius: 6px; border: 1px solid #86efac; margin-bottom: 1rem; animation: slideIn 0.3s ease;">
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 style="font-size: 2rem; font-weight: 600;">Your Profile</h1>
                <?php if ($user): ?>
                    <button id="edit-profile-btn" class="btn btn-primary">Edit Profile</button>
                <?php endif; ?>
            </div>

            <?php if ($user): ?>
                <div class="profile-grid">

                    <div class="profile-item">
                        <div class="profile-avatar" style="overflow: hidden; display: flex; align-items: center; justify-content: center;">
                            <?php if (!empty($user['image_url'])): ?>
                                <img src="<?php echo htmlspecialchars($user['image_url']); ?>" alt="Profile" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <?php echo htmlspecialchars(strtoupper(substr($user['first_name'], 0, 1))); ?>
                            <?php endif; ?>
                        </div>
                        <div class="profile-info">
                            <h3><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h3>
                            <p>Full Name</p>
                        </div>
                    </div>

                    <div class="profile-item">
                        <div class="profile-avatar">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" />
                                <polyline points="22,6 12,13 2,6" />
                            </svg>
                        </div>
                        <div class="profile-info">
                            <h3><?php echo htmlspecialchars($user['email_address']); ?></h3>
                            <p>Email Address</p>
                        </div>
                    </div>

                    <div class="profile-item">
                        <div class="profile-avatar">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                            </svg>
                        </div>
                        <div class="profile-info">
                            <h3><?php echo !empty($user['contact_number']) ? htmlspecialchars($user['contact_number']) : '<span style="color:#9ca3af;">Not set</span>'; ?></h3>
                            <p>Contact Number</p>
                        </div>
                    </div>

                    <div class="profile-item">
                        <div class="profile-avatar">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                <circle cx="12" cy="7" r="4" />
                            </svg>
                        </div>
                        <div class="profile-info">
                            <h3><?php echo !empty($user['nickname']) ? htmlspecialchars($user['nickname']) : '<span style="color:#9ca3af;">Not set</span>'; ?></h3>
                            <p>Nickname</p>
                        </div>
                    </div>

                    <div class="profile-item">
                        <div class="profile-avatar">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10" />
                                <path d="M16 16s-1.5-2-4-2-4 2-4 2" />
                                <line x1="9" y1="9" x2="9.01" y2="9" />
                                <line x1="15" y1="9" x2="15.01" y2="9" />
                            </svg>
                        </div>
                        <div class="profile-info">
                            <?php
                            $sexLabel = '<span style="color:#9ca3af;">Not set</span>';
                            if (($user['sex'] ?? '') === 'M') $sexLabel = 'Male';
                            elseif (($user['sex'] ?? '') === 'F') $sexLabel = 'Female';
                            ?>
                            <h3><?php echo $sexLabel; ?></h3>
                            <p>Sex</p>
                        </div>
                    </div>

                    <div class="profile-item">
                        <div class="profile-avatar">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                                <line x1="16" y1="2" x2="16" y2="6" />
                                <line x1="8" y1="2" x2="8" y2="6" />
                                <line x1="3" y1="10" x2="21" y2="10" />
                            </svg>
                        </div>
                        <div class="profile-info">
                            <h3><?php echo !empty($user['birth_date']) ? htmlspecialchars($user['birth_date']) : '<span style="color:#9ca3af;">Not set</span>'; ?></h3>
                            <p>Birth Date</p>
                        </div>
                    </div>

                    <div class="profile-item">
                        <div class="profile-avatar">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                                <circle cx="12" cy="10" r="3" />
                            </svg>
                        </div>
                        <div class="profile-info">
                            <h3><?php echo !empty($user['birth_place']) ? htmlspecialchars($user['birth_place']) : '<span style="color:#9ca3af;">Not set</span>'; ?></h3>
                            <p>Birth Place</p>
                        </div>
                    </div>

                    <div class="profile-item" style="grid-column: 1 / -1;">
                        <div class="profile-avatar">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                                <polyline points="9,22 9,12 15,12 15,22" />
                            </svg>
                        </div>
                        <div class="profile-info">
                            <h3><?php echo !empty($user['address']) ? nl2br(htmlspecialchars($user['address'])) : '<span style="color:#9ca3af;">Not set</span>'; ?></h3>
                            <p>Address</p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div style="padding: 2rem; text-align: center; color: #6b7280; background: #f9fafb; border-radius: 8px;">
                    <p>Unable to load your profile information.</p>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <?php if ($user): ?>
        <div id="edit-profile-modal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">Edit Profile</h2>
                    <button type="button" class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="edit-profile-form" method="POST" action="index.php?page=update-profile">

                        <div class="form-group">
                            <label for="edit_first_name" class="form-label">First Name <small style="color: gray; font-weight: normal;">(Cannot be changed)</small></label>
                            <input type="text" id="edit_first_name" name="first_name" class="form-input" readonly style="background-color: #f9fafb; cursor: not-allowed; color: #6b7280;" value="<?php echo htmlspecialchars($user['first_name']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="edit_last_name" class="form-label">Last Name <small style="color: gray; font-weight: normal;">(Cannot be changed)</small></label>
                            <input type="text" id="edit_last_name" name="last_name" class="form-input" readonly style="background-color: #f9fafb; cursor: not-allowed; color: #6b7280;" value="<?php echo htmlspecialchars($user['last_name']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="edit_email_address" class="form-label">Email Address <small style="color: gray; font-weight: normal;">(Cannot be changed)</small></label>
                            <input type="email" id="edit_email_address" name="email_address" class="form-input" readonly style="background-color: #f9fafb; cursor: not-allowed; color: #6b7280;" value="<?php echo htmlspecialchars($user['email_address']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="edit_password" class="form-label">New Password (leave blank to keep current)</label>
                            <input type="password" id="edit_password" name="password" class="form-input">
                        </div>

                        <div class="form-group">
                            <label for="edit_confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" id="edit_confirm_password" name="confirm_password" class="form-input">
                        </div>

                        <div class="form-group">
                            <label for="edit_contact_number" class="form-label">Contact Number</label>
                            <input type="tel" id="edit_contact_number" name="contact_number" class="form-input" value="<?php echo htmlspecialchars($user['contact_number'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="edit_nickname" class="form-label">Nickname</label>
                            <input type="text" id="edit_nickname" name="nickname" class="form-input" value="<?php echo htmlspecialchars($user['nickname'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="edit_sex" class="form-label">Sex</label>
                            <select id="edit_sex" name="sex" class="form-select">
                                <option value="">Select</option>
                                <option value="M" <?php echo ($user['sex'] ?? '') === 'M' ? 'selected' : ''; ?>>Male</option>
                                <option value="F" <?php echo ($user['sex'] ?? '') === 'F' ? 'selected' : ''; ?>>Female</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="edit_birth_date" class="form-label">Birth Date</label>
                            <input type="date" id="edit_birth_date" name="birth_date" class="form-input" value="<?php echo htmlspecialchars($user['birth_date'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="edit_birth_place" class="form-label">Birth Place</label>
                            <input type="text" id="edit_birth_place" name="birth_place" class="form-input" value="<?php echo htmlspecialchars($user['birth_place'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="edit_address" class="form-label">Address</label>
                            <textarea id="edit_address" name="address" class="form-input form-textarea" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-cancel modal-close-btn">Cancel</button>
                    <button type="submit" form="edit-profile-form" class="btn btn-primary">Save Changes</button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="toast-container"></div>

    <script src="./assets/js/app.js"></script>

</body>

</html>