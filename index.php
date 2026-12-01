<?php

require_once __DIR__ . '/config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: canteen_shop.php');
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

            $sql = '
                SELECT id, full_name, username, password_hash, role, status
                FROM users
                WHERE username = ?
                LIMIT 1
            ';

            $statement = db()->prepare($sql);
            $statement->execute([$username]);

            $user = $statement->fetch();

            if (
                $user
                && $user['status'] === 'active'
                && password_verify($password, $user['password_hash'])
            ) {
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];

                log_event('LOGIN', (int) $user['id']);

                header('Location: canteen_shop.php');
                exit;
            }

            $error = 'Invalid username or password.';
        }

        elseif ($action === 'signup') {

            $fullName = trim($_POST['full_name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? '';

            $allowedRoles = [
                'student',
                'employee',
                'faculty'
            ];

            if (
                $fullName === ''
                || $username === ''
                || strlen($password) < 6
                || !in_array($role, $allowedRoles, true)
            ) {
                $error = 'Please complete all fields. Password must be at least 6 characters.';
            }

            else {

                $check = db()->prepare(
                    'SELECT id FROM users WHERE username = ?'
                );

                $check->execute([$username]);

                if ($check->fetch()) {
                    $error = 'Username already exists.';
                }

                else {

                    $sql = '
                        INSERT INTO users
                        (full_name, username, password_hash, role)
                        VALUES (?, ?, ?, ?)
                    ';

                    $statement = db()->prepare($sql);

                    $statement->execute([
                        $fullName,
                        $username,
                        password_hash($password, PASSWORD_DEFAULT),
                        $role
                    ]);

                    $success = 'Account created successfully. You can now sign in.';

                    log_event('SIGNUP');
                }
            }
        }

    } catch (Throwable $exception) {

        $error = 'System error. Please check that the MySQL databases are installed and configured.';
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>PPB Canteen - Sign In</title>

    <link
        rel="icon"
        type="image/png"
        href="assets/ppb-logo.png"
    >

    <link rel="stylesheet" href="assets/style.css">

</head>

<body class="auth-page">

    <div class="auth-overlay"></div>

    <main class="auth-wrap">

        <section class="brand-panel glass">

            <div class="logo-image-wrap">
                <img
                    src="assets/ppb-logo.png"
                    alt="PPB Canteen Logo"
                    class="logo-image"
                >
            </div>

            <div class="brand-title">
                PPB <span>Canteen</span>
            </div>

            <p>
                Fast, convenient campus food ordering for
                Students, Employees, and Faculty.
            </p>

            <div class="benefits">
                <span>✓ Browse menu</span>
                <span>✓ Order online</span>
                <span>✓ Track status</span>
            </div>

        </section>

        <section class="auth-card glass">

            <div class="tabs">

                <button
                    class="tab active"
                    data-target="loginBox"
                    type="button"
                >
                    Sign In
                </button>

                <button
                    class="tab"
                    data-target="signupBox"
                    type="button"
                >
                    Sign Up
                </button>

            </div>

            <?php if ($error): ?>

                <div class="alert error">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <?php if ($success): ?>

                <div class="alert success">
                    <?= e($success) ?>
                </div>

            <?php endif; ?>

            <form
                id="loginBox"
                class="auth-form"
                method="post"
            >

                <input
                    type="hidden"
                    name="action"
                    value="login"
                >

                <h1>Welcome back</h1>

                <p class="muted">
                    Sign in to order your meal.
                </p>

                <label>
                    Username

                    <input
                        type="text"
                        name="username"
                        required
                        autocomplete="username"
                    >
                </label>

                <label>
                    Password

                    <input
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                    >
                </label>

                <button
                    class="btn primary full"
                    type="submit"
                >
                    Sign In
                </button>

            </form>

            <form
                id="signupBox"
                class="auth-form hidden"
                method="post"
            >

                <input
                    type="hidden"
                    name="action"
                    value="signup"
                >

                <h1>Create account</h1>

                <p class="muted">
                    For Students, Employees, and Faculty.
                </p>

                <label>
                    Full name

                    <input
                        type="text"
                        name="full_name"
                        required
                    >
                </label>

                <label>
                    Username

                    <input
                        type="text"
                        name="username"
                        required
                    >
                </label>

                <label>
                    Role

                    <select name="role" required>

                        <option value="">
                            Select role
                        </option>

                        <option value="student">
                            Student
                        </option>

                        <option value="employee">
                            Employee
                        </option>

                        <option value="faculty">
                            Faculty
                        </option>

                    </select>

                </label>

                <label>
                    Password

                    <input
                        type="password"
                        name="password"
                        minlength="6"
                        required
                    >
                </label>

                <button
                    class="btn primary full"
                    type="submit"
                >
                    Create Account
                </button>

            </form>

        </section>

    </main>

    <script>

        document
            .querySelectorAll('.tab')
            .forEach(function (button) {

                button.addEventListener('click', function () {

                    document
                        .querySelectorAll('.tab')
                        .forEach(function (tab) {
                            tab.classList.remove('active');
                        });

                    button.classList.add('active');

                    document
                        .querySelectorAll('.auth-form')
                        .forEach(function (form) {
                            form.classList.add('hidden');
                        });

                    document
                        .getElementById(button.dataset.target)
                        .classList.remove('hidden');
                });
            });

    </script>

</body>

</html>
