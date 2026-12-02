<?php

require_once __DIR__ . '/../config.php';
require_role(['admin']);

$pdo = db();
$adminId = (int) $_SESSION['user_id'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add_staff') {
            $fullName = trim($_POST['full_name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($fullName === '' || $username === '' || strlen($password) < 8) {
                throw new RuntimeException('Complete the fields. Password must be at least 8 characters.');
            }

            $check = $pdo->prepare('SELECT id FROM users WHERE username = ?');
            $check->execute([$username]);
            if ($check->fetch()) {
                throw new RuntimeException('That username is already in use.');
            }

            $statement = $pdo->prepare(
                'INSERT INTO users (full_name, username, password_hash, role, status) VALUES (?, ?, ?, \'staff\', \'active\')'
            );
            $statement->execute([$fullName, $username, password_hash($password, PASSWORD_DEFAULT)]);
            log_event('CREATE_STAFF_ACCOUNT', $adminId);
            $message = 'Canteen staff account created successfully.';
        }

        if ($action === 'toggle_staff') {
            $staffId = (int) $_POST['staff_id'];
            $statement = $pdo->prepare(
                "UPDATE users SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE id = ? AND role = 'staff'"
            );
            $statement->execute([$staffId]);
            log_event('UPDATE_STAFF_STATUS', $adminId);
            $message = 'Staff account status updated.';
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$staff = $pdo->query(
    "SELECT id, full_name, username, status, created_at FROM users WHERE role = 'staff' ORDER BY id DESC"
)->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPB Canteen - Staff Management</title>
    <link rel="icon" type="image/png" href="../assets/ppb-logo.png">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="dashboard-page">
<header class="topbar">
    <a class="brand" href="admin_dashboard.php"><div class="shop-logo-wrap"><img src="../assets/ppb-logo.png" alt="PPB Canteen Logo" class="shop-logo"></div><div><strong>PPB <span>Canteen</span></strong><small>Staff Management</small></div></a>
    <nav><a href="admin_dashboard.php">Dashboard</a><a href="food.php">Food</a><a href="users.php">Users</a><a href="staff.php">Staff</a><a href="../logout.php" class="logout">Log out</a></nav>
</header>
<main class="container">
    <section class="hero glass fade-up"><div><span class="eyebrow">STAFF MANAGEMENT</span><h1>Manage canteen staff.</h1><p>Create staff accounts and control their active status.</p></div><div class="welcome">Welcome, <b><?= e($_SESSION['full_name']) ?></b><br><span>Administrator</span></div></section>
    <?php if ($message): ?><div class="alert success slide-in"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert error slide-in"><?= e($error) ?></div><?php endif; ?>

    <section class="panel glass"><div class="section-head"><div><span class="eyebrow">CREATE STAFF</span><h2>New staff account</h2></div></div>
        <form method="post" class="admin-form">
            <input type="hidden" name="action" value="add_staff">
            <input type="text" name="full_name" placeholder="Full name" required>
            <input type="email" name="username" placeholder="staff@example.com" required>
            <input type="password" name="password" minlength="8" placeholder="Password" required>
            <button class="btn primary" type="submit">Create Staff Account</button>
        </form>
    </section>

    <section class="panel glass"><div class="section-head"><div><span class="eyebrow">STAFF ACCOUNTS</span><h2>Current canteen staff</h2></div></div>
        <div class="admin-table"><table><thead><tr><th>Name</th><th>Username</th><th>Status</th><th>Created</th><th>Action</th></tr></thead><tbody>
        <?php if (!$staff): ?><tr><td colspan="5" class="muted">No staff accounts found.</td></tr><?php endif; ?>
        <?php foreach ($staff as $member): ?><tr>
            <td><?= e($member['full_name']) ?></td><td><?= e($member['username']) ?></td>
            <td><span class="status <?= $member['status'] === 'active' ? 'completed' : 'cancelled' ?>"><?= e(ucfirst($member['status'])) ?></span></td>
            <td><?= e(date('M d, Y', strtotime($member['created_at']))) ?></td>
            <td><form method="post"><input type="hidden" name="action" value="toggle_staff"><input type="hidden" name="staff_id" value="<?= (int) $member['id'] ?>"><button class="text-btn" type="submit">Activate / Deactivate</button></form></td>
        </tr><?php endforeach; ?>
        </tbody></table></div>
    </section>
</main>
<script src="../assets/app.js"></script>
</body>
</html>
