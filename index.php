<?php

require_once __DIR__ . '/config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . role_home($_SESSION['role']));
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'login') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            $statement = db()->prepare(
                'SELECT id, full_name, username, password_hash, role, status
                 FROM users
                 WHERE username = ?
                 LIMIT 1'
            );
            $statement->execute([$username]);
            $user = $statement->fetch();

            if ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];

                log_event('LOGIN', (int) $user['id']);

                header('Location: ' . role_home($user['role']));
                exit;
            }

            $error = 'Invalid username or password.';
        } elseif ($action === 'signup') {
            $fullName = trim($_POST['full_name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? '';

            $allowedRoles = ['student', 'employee', 'faculty'];

            if ($fullName === '' || $username === '' || strlen($password) < 6 || !in_array($role, $allowedRoles, true)) {
                $error = 'Please complete all fields. Password must be at least 6 characters.';
            } elseif (!str_contains($username, '@')) {
                $error = 'Username must contain @.';
            } else {
                $check = db()->prepare('SELECT id FROM users WHERE username = ?');
                $check->execute([$username]);

                if ($check->fetch()) {
                    $error = 'Username already exists.';
                } else {
                    $statement = db()->prepare(
                        'INSERT INTO users (full_name, username, password_hash, role)
                         VALUES (?, ?, ?, ?)'
                    );
                    $statement->execute([
                        $fullName,
                        $username,
                        password_hash($password, PASSWORD_DEFAULT),
                        $role
                    ]);

                    log_event('SIGNUP');
                    $success = 'Account created successfully. You can now sign in.';
                }
            }
        }
    } catch (Throwable $exception) {
        $error = 'System error. Please check the database setup.';
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPB Canteen - Sign In</title>
    <link rel="icon" type="image/png" href="assets/ppb-logo.png">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-page">
    <div class="auth-overlay"></div>

    <main class="auth-wrap">
        <section class="brand-panel glass fade-up">
            <div class="logo-image-wrap">
                <img src="assets/ppb-logo.png" alt="PPB Canteen Logo" class="logo-image">
            </div>

            <div class="brand-title">PPB <span>Canteen</span></div>

            <p>
                A convenient campus food ordering system for Students,
                Employees, and Faculty.
            </p>

            <div class="benefits">
                <span>✓ Browse menu</span>
                <span>✓ Order online</span>
                <span>✓ Track status</span>
                <span>✓ Faster service</span>
            </div>
        </section>

        <section class="auth-card glass fade-up delay-1">
            <div class="tabs">
                <button class="tab active" data-target="loginBox" type="button">Sign In</button>
                <button class="tab" data-target="signupBox" type="button">Sign Up</button>
            </div>

            <?php if ($error): ?>
                <div class="alert error"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert success"><?= e($success) ?></div>
            <?php endif; ?>

            <form id="loginBox" class="auth-form" method="post">
                <input type="hidden" name="action" value="login">

                <h1>Welcome back</h1>
                <p class="muted">Sign in to access your PPB Canteen account.</p>

                <label>
                    Username
                    <input type="text" name="username" required autocomplete="username" placeholder="yourname@example.com">
                </label>

                <label>
                    Password
                    <input type="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
                </label>

                <button class="btn primary" type="submit">Sign In</button>
            </form>

            <form id="signupBox" class="auth-form hidden" method="post">
                <input type="hidden" name="action" value="signup">

                <h1>Create account</h1>
                <p class="muted">Register as a Student, Employee, or Faculty member.</p>

                <label>
                    Full Name
                    <input type="text" name="full_name" required>
                </label>

                <label>
                    Username
                    <input type="text" name="username" required placeholder="yourname@example.com">
                </label>

                <label>
                    Password
                    <input type="password" name="password" minlength="6" required>
                </label>

                <label>
                    User Type
                    <select name="role" required>
                        <option value="">Select user type</option>
                        <option value="student">Student</option>
                        <option value="employee">Employee</option>
                        <option value="faculty">Faculty</option>
                    </select>
                </label>

                <button class="btn primary" type="submit">Create Account</button>
            </form>

            <div class="demo-box">
                <strong>System accounts</strong>
                <small>Admin and Canteen Staff accounts are created automatically by the database setup.</small>
            </div>
        </section>
    </main>

    <script src="assets/app.js"></script>
</body>
</html>
