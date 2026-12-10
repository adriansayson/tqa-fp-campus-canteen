<?php

require_once __DIR__ . '/../config.php';
require_role(['admin']);

$pdo = db();
$adminId = (int) $_SESSION['user_id'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int) ($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'update_user') {
            $fullName = trim($_POST['full_name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $role = $_POST['role'] ?? '';

            if (!validateUserUpdate($fullName, $username, $role)) {
                throw new RuntimeException('Enter a name, a username containing @, and a valid role.');
            }

            $check = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id <> ?');
            $check->execute([$username, $userId]);
            if ($check->fetch()) {
                throw new RuntimeException('That username is already in use.');
            }

            $statement = $pdo->prepare(
                "UPDATE users SET full_name = ?, username = ?, role = ?
                 WHERE id = ? AND role IN ('student', 'employee', 'faculty')"
            );
            $statement->execute([$fullName, $username, $role, $userId]);

            $exists = $pdo->prepare("SELECT 1 FROM users WHERE id = ? AND role IN ('student', 'employee', 'faculty')");
            $exists->execute([$userId]);
            if (!$exists->fetchColumn()) {
                throw new RuntimeException('Customer account not found.');
            }

            log_event('UPDATE_USER', $adminId);
            $message = 'User account updated.';
        }

        if ($action === 'toggle_user') {
            $statement = $pdo->prepare(
                "UPDATE users SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE id = ? AND role <> 'admin'"
            );
            $statement->execute([$userId]);
            log_event('UPDATE_USER_STATUS', $adminId);
            $message = 'User status updated.';
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$users = $pdo->query(
    "SELECT id, full_name, username, role, status, created_at
     FROM users
     WHERE role IN ('student', 'employee', 'faculty')
     ORDER BY id DESC"
)->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPB Canteen - Users</title>
    <link rel="icon" type="image/png" href="../assets/ppb-logo.png">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="dashboard-page">
<header class="topbar">
    <a class="brand" href="admin_dashboard.php"><div class="shop-logo-wrap"><img src="../assets/ppb-logo.png" alt="PPB Canteen Logo" class="shop-logo"></div><div><strong>PPB <span>Canteen</span></strong><small>User Management</small></div></a>
    <nav><a href="admin_dashboard.php">Dashboard</a><a href="food.php">Food</a><a href="users.php">Users</a><a href="staff.php">Staff</a><a href="../logout.php" class="logout">Log out</a></nav>
</header>
<main class="container">
    <section class="hero glass fade-up"><div><span class="eyebrow">USER MANAGEMENT</span><h1>Manage customer accounts.</h1><p>Activate or deactivate Student, Employee, and Faculty accounts.</p></div><div class="welcome">Welcome, <b><?= e($_SESSION['full_name']) ?></b><br><span>Administrator</span></div></section>
    <?php if ($message): ?><div class="alert success slide-in"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert error slide-in"><?= e($error) ?></div><?php endif; ?>
    <section class="panel glass"><div class="section-head"><div><span class="eyebrow">CUSTOMER ACCOUNTS</span><h2>Students, Employees, and Faculty</h2></div></div>
        <div class="admin-table"><table><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Created</th><th>Action</th></tr></thead><tbody>
        <?php if (!$users): ?><tr><td colspan="6" class="muted">No customer accounts found.</td></tr><?php endif; ?>
        <?php foreach ($users as $user): ?><tr>
            <td><?= e($user['full_name']) ?></td><td><?= e($user['username']) ?></td><td><?= e(ucfirst($user['role'])) ?></td>
            <td><span class="status <?= $user['status'] === 'active' ? 'completed' : 'cancelled' ?>"><?= e(ucfirst($user['status'])) ?></span></td>
            <td><?= e(date('M d, Y', strtotime($user['created_at']))) ?></td>
            <td>
                <details class="edit-user"><summary>Edit account</summary>
                <form method="post" class="user-edit-form"><input type="hidden" name="action" value="update_user"><input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                    <input type="text" name="full_name" value="<?= e($user['full_name']) ?>" required maxlength="120" aria-label="Full name">
                    <input type="text" name="username" value="<?= e($user['username']) ?>" required maxlength="80" aria-label="Username">
                    <select name="role" aria-label="Role"><?php foreach (['student', 'employee', 'faculty'] as $r): ?><option value="<?= $r ?>"<?= $user['role'] === $r ? ' selected' : '' ?>><?= ucfirst($r) ?></option><?php endforeach; ?></select>
                    <button class="text-btn" type="submit">Save account</button>
                </form></details>
                <form method="post"><input type="hidden" name="action" value="toggle_user"><input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>"><button class="text-btn" type="submit">Activate / Deactivate</button></form></td>
        </tr><?php endforeach; ?>
        </tbody></table></div>
    </section>
</main>
<script src="../assets/app.js"></script>
</body>
</html>
