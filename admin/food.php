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
        if ($action === 'add_food') {
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $price = (float) ($_POST['price'] ?? 0);
            $image = trim($_POST['image'] ?? '');

            if ($name === '' || $description === '' || $price <= 0 || $image === '') {
                throw new RuntimeException('Complete all food fields with a valid price and image filename.');
            }

            $statement = $pdo->prepare(
                'INSERT INTO food_items (name, description, price, image, available) VALUES (?, ?, ?, ?, 1)'
            );
            $statement->execute([$name, $description, $price, $image]);
            log_event('CREATE_FOOD', $adminId);
            $message = 'Food item added successfully.';
        }

        if ($action === 'update_food') {
            $id = (int) $_POST['food_id'];
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $price = (float) ($_POST['price'] ?? 0);
            $image = trim($_POST['image'] ?? '');
            $available = isset($_POST['available']) ? 1 : 0;

            if ($name === '' || $description === '' || $price <= 0 || $image === '') {
                throw new RuntimeException('Food information is incomplete.');
            }

            $statement = $pdo->prepare(
                'UPDATE food_items SET name = ?, description = ?, price = ?, image = ?, available = ? WHERE id = ?'
            );
            $statement->execute([$name, $description, $price, $image, $available, $id]);
            log_event('UPDATE_FOOD', $adminId);
            $message = 'Food item updated successfully.';
        }

        if ($action === 'delete_food') {
            $id = (int) $_POST['food_id'];
            $check = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE food_item_id = ?');
            $check->execute([$id]);

            if ((int) $check->fetchColumn() > 0) {
                $pdo->prepare('UPDATE food_items SET available = 0 WHERE id = ?')->execute([$id]);
                $message = 'Food item was deactivated because it has previous orders.';
            } else {
                $pdo->prepare('DELETE FROM food_items WHERE id = ?')->execute([$id]);
                $message = 'Food item deleted successfully.';
            }

            log_event('DELETE_OR_DEACTIVATE_FOOD', $adminId);
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$foodItems = $pdo->query('SELECT * FROM food_items ORDER BY id DESC')->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPB Canteen - Food Management</title>
    <link rel="icon" type="image/png" href="../assets/ppb-logo.png">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="dashboard-page">
<header class="topbar">
    <a class="brand" href="admin_dashboard.php"><div class="shop-logo-wrap"><img src="../assets/ppb-logo.png" alt="PPB Canteen Logo" class="shop-logo"></div><div><strong>PPB <span>Canteen</span></strong><small>Food Management</small></div></a>
    <nav><a href="admin_dashboard.php">Dashboard</a><a href="food.php">Food</a><a href="users.php">Users</a><a href="staff.php">Staff</a><a href="../logout.php" class="logout">Log out</a></nav>
</header>
<main class="container">
    <section class="hero glass fade-up"><div><span class="eyebrow">FOOD MANAGEMENT</span><h1>Manage the menu.</h1><p>Add, edit, deactivate, or remove food items and their prices.</p></div><div class="welcome">Welcome, <b><?= e($_SESSION['full_name']) ?></b><br><span>Administrator</span></div></section>
    <?php if ($message): ?><div class="alert success slide-in"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert error slide-in"><?= e($error) ?></div><?php endif; ?>

    <section class="panel glass">
        <div class="section-head"><div><span class="eyebrow">ADD FOOD</span><h2>New food item</h2></div></div>
        <form method="post" class="admin-form">
            <input type="hidden" name="action" value="add_food">
            <input type="text" name="name" placeholder="Food name" required>
            <input type="number" name="price" step="0.01" min="1" placeholder="Price" required>
            <input type="text" name="image" placeholder="Image filename, e.g. adobo.jpg" required>
            <textarea name="description" placeholder="Food description" required></textarea>
            <button class="btn primary" type="submit">Add Food</button>
        </form>
    </section>

    <section class="panel glass">
        <div class="section-head"><div><span class="eyebrow">MENU ITEMS</span><h2>Current food items</h2></div></div>
        <div class="admin-table"><table><thead><tr><th>Food</th><th>Price</th><th>Available</th><th>Action</th></tr></thead><tbody>
        <?php foreach ($foodItems as $food): ?>
            <tr>
                <td><strong><?= e($food['name']) ?></strong><br><small><?= e($food['description']) ?></small></td>
                <td>₱<?= number_format((float) $food['price'], 2) ?></td>
                <td><?= $food['available'] ? 'Yes' : 'No' ?></td>
                <td>
                    <details><summary class="action-link">Edit</summary>
                        <form method="post" class="edit-form">
                            <input type="hidden" name="action" value="update_food">
                            <input type="hidden" name="food_id" value="<?= (int) $food['id'] ?>">
                            <input type="text" name="name" value="<?= e($food['name']) ?>" required>
                            <input type="number" name="price" step="0.01" min="1" value="<?= e((string) $food['price']) ?>" required>
                            <input type="text" name="image" value="<?= e($food['image']) ?>" required>
                            <textarea name="description" required><?= e($food['description']) ?></textarea>
                            <label class="check"><input type="checkbox" name="available" <?= $food['available'] ? 'checked' : '' ?>> Available</label>
                            <button class="btn small primary" type="submit">Save Changes</button>
                        </form>
                    </details>
                    <form method="post" class="inline-form"><input type="hidden" name="action" value="delete_food"><input type="hidden" name="food_id" value="<?= (int) $food['id'] ?>"><button class="text-btn danger" type="submit" data-confirm="Delete or deactivate this food item?">Delete / Deactivate</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </section>
</main>
<script src="../assets/app.js"></script>
</body>
</html>
