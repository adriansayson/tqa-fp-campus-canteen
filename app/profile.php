<?php

require_once __DIR__ . '/config.php';

require_role(['student', 'employee', 'faculty']);

$pdo = db();
$userId = (int) $_SESSION['user_id'];
$message = '';
$error = '';

$statement = $pdo->prepare('SELECT id, full_name, username, role, status FROM users WHERE id = ?');
$statement->execute([$userId]);
$user = $statement->fetch();

if (!$user) {
    exit('User account not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'update_profile') {
            $fullName = trim($_POST['full_name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $newPassword = $_POST['new_password'] ?? '';

            if ($fullName === '' || $username === '') {
                throw new RuntimeException('Full name and username are required.');
            }

            $check = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id <> ?');
            $check->execute([$username, $userId]);

            if ($check->fetch()) {
                throw new RuntimeException('That username is already being used.');
            }

            if ($newPassword !== '') {
                if (strlen($newPassword) < 8) {
                    throw new RuntimeException('New password must be at least 8 characters.');
                }

                $statement = $pdo->prepare(
                    'UPDATE users SET full_name = ?, username = ?, password_hash = ? WHERE id = ?'
                );
                $statement->execute([
                    $fullName,
                    $username,
                    password_hash($newPassword, PASSWORD_DEFAULT),
                    $userId
                ]);
            } else {
                $statement = $pdo->prepare(
                    'UPDATE users SET full_name = ?, username = ? WHERE id = ?'
                );
                $statement->execute([$fullName, $username, $userId]);
            }

            $_SESSION['full_name'] = $fullName;
            $_SESSION['username'] = $username;
            $message = 'Profile updated successfully.';

            $statement = $pdo->prepare('SELECT id, full_name, username, role, status FROM users WHERE id = ?');
            $statement->execute([$userId]);
            $user = $statement->fetch();
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPB Canteen - Profile</title>
    <link rel="icon" type="image/png" href="assets/ppb-logo.png">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="shop-page">
<header class="topbar">
    <a class="brand" href="canteen_shop.php">
        <div class="shop-logo-wrap">
            <img src="assets/ppb-logo.png" alt="PPB Canteen Logo" class="shop-logo">
        </div>
        <div>
            <strong>PPB <span>Canteen</span></strong>
            <small>Campus Food Ordering</small>
        </div>
    </a>

    <nav>
        <a href="canteen_shop.php">Menu</a>
        <a href="canteen_shop.php#orders">My Orders</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="logout">Log out</a>
    </nav>
</header>

<main class="container">
    <section class="hero glass fade-up">
        <div>
            <span class="eyebrow">MY PROFILE</span>
            <h1>Manage your account.</h1>
            <p>Update your personal information and keep your PPB Canteen account current.</p>
        </div>
        <div class="welcome">
            Welcome, <b><?= e($user['full_name']) ?></b><br>
            <span><?= e(ucfirst($user['role'])) ?></span>
        </div>
    </section>

    <?php if ($message): ?>
        <div class="alert success slide-in"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert error slide-in"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="panel glass profile-panel fade-up">
        <div class="section-head">
            <div>
                <span class="eyebrow">ACCOUNT INFORMATION</span>
                <h2>Personal profile</h2>
            </div>
        </div>

        <form method="post" class="admin-form">
            <input type="hidden" name="action" value="update_profile">

            <label>
                Full name
                <input type="text" name="full_name" value="<?= e($user['full_name']) ?>" required>
            </label>

            <label>
                Username
                <input type="text" name="username" value="<?= e($user['username']) ?>" required>
            </label>

            <label>
                New password
                <input type="password" name="new_password" minlength="8" placeholder="Leave blank to keep current password">
            </label>

            <label>
                Role
                <input type="text" value="<?= e(ucfirst($user['role'])) ?>" disabled>
            </label>

            <div class="form-actions">
                <button class="btn primary" type="submit">Save Profile</button>
                <a class="btn ghost" href="canteen_shop.php">Back to Menu</a>
            </div>
        </form>
    </section>
</main>

<script src="assets/app.js"></script>
</body>
</html>
