<?php

require_once __DIR__ . '/../config.php';

require_role(['staff']);

$pdo = db();
$staffId = (int) $_SESSION['user_id'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $orderId = (int) ($_POST['order_id'] ?? 0);

    try {
        if ($action === 'confirm_payment') {
            $payment = $pdo->prepare(
                "SELECT p.payment_status, o.status
                 FROM payments p JOIN orders o ON o.id = p.order_id
                 WHERE p.order_id = ?"
            );
            $payment->execute([$orderId]);
            $paymentRow = $payment->fetch();

            if (!$paymentRow || in_array($paymentRow['status'], ['completed', 'cancelled'], true)) {
                throw new RuntimeException('Payment cannot be confirmed for this order.');
            }

            if ($paymentRow['payment_status'] !== 'paid') {
                $pdo->prepare(
                    "UPDATE payments SET payment_status = 'paid', paid_at = NOW(), processed_by = ? WHERE order_id = ?"
                )->execute([$staffId, $orderId]);
                log_event('CONFIRM_PAYMENT', $staffId, $orderId);
            }
            $message = "Payment for Order #$orderId has been confirmed.";
        }

        if ($action === 'update_status') {
            $newStatus = $_POST['status'] ?? '';
            $allowed = ['preparing', 'ready', 'completed', 'cancelled'];

            if (!in_array($newStatus, $allowed, true)) {
                throw new RuntimeException('Invalid order status.');
            }

            if ($newStatus === 'completed') {
                $paymentCheck = $pdo->prepare('SELECT payment_status FROM payments WHERE order_id = ?');
                $paymentCheck->execute([$orderId]);
                if (!canCompleteOrder((string) $paymentCheck->fetchColumn())) {
                    throw new RuntimeException('Confirm payment before completing this order.');
                }
            }

            $statement = $pdo->prepare(
                "UPDATE orders
                 SET status = ?, staff_id = ?
                 WHERE id = ? AND status NOT IN ('completed', 'cancelled')"
            );
            $statement->execute([$newStatus, $staffId, $orderId]);

            if (!$statement->rowCount()) {
                throw new RuntimeException('This order can no longer be updated.');
            }

            log_event('UPDATE_ORDER_' . strtoupper($newStatus), $staffId, $orderId);
            $message = "Order #$orderId updated to " . ucfirst($newStatus) . '.';
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

$sql = "SELECT o.id, o.total_amount, o.status, o.created_at,
               u.full_name, u.username,
               p.payment_status, p.payment_method,
               GROUP_CONCAT(CONCAT(f.name, ' x', oi.quantity) SEPARATOR ', ') AS items
        FROM orders o
        JOIN users u ON u.id = o.user_id
        JOIN order_items oi ON oi.order_id = o.id
        JOIN food_items f ON f.id = oi.food_item_id
        LEFT JOIN payments p ON p.order_id = o.id
        WHERE 1 = 1";
$params = [];

if ($search !== '') {
    $sql .= " AND (u.full_name LIKE ? OR u.username LIKE ? OR CAST(o.id AS CHAR) LIKE ?)";
    $term = '%' . $search . '%';
    $params = [$term, $term, $term];
}

if ($status !== '') {
    $sql .= " AND o.status = ?";
    $params[] = $status;
}

$sql .= " GROUP BY o.id ORDER BY o.id DESC";

$statement = $pdo->prepare($sql);
$statement->execute($params);
$orders = $statement->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPB Canteen - Staff</title>
    <link rel="icon" type="image/png" href="../assets/ppb-logo.png">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="dashboard-page">
<header class="topbar">
    <a class="brand" href="staff_dashboard.php">
        <div class="shop-logo-wrap"><img src="../assets/ppb-logo.png" alt="PPB Canteen Logo" class="shop-logo"></div>
        <div><strong>PPB <span>Canteen</span></strong><small>Canteen Staff</small></div>
    </a>
    <nav>
        <a href="staff_dashboard.php">Orders</a>
        <a href="../logout.php" class="logout">Log out</a>
    </nav>
</header>

<main class="container">
    <section class="hero glass fade-up">
        <div>
            <span class="eyebrow">STAFF WORKSPACE</span>
            <h1>Process customer orders.</h1>
            <p>Review incoming orders, update their status, and record completed transactions.</p>
        </div>
        <div class="welcome">Welcome, <b><?= e($_SESSION['full_name']) ?></b><br><span>Canteen Staff</span></div>
    </section>

    <?php if ($message): ?><div class="alert success slide-in"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert error slide-in"><?= e($error) ?></div><?php endif; ?>

    <section class="panel glass">
        <div class="section-head">
            <div><span class="eyebrow">ORDER QUEUE</span><h2>Customer orders</h2></div>
        </div>

        <form class="filter-form" method="get">
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search customer, username, or order #">
            <select name="status">
                <option value="">All statuses</option>
                <?php foreach (['pending','preparing','ready','completed','cancelled'] as $option): ?>
                    <option value="<?= $option ?>" <?= $status === $option ? 'selected' : '' ?>><?= ucfirst($option) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn primary" type="submit">Search</button>
            <a class="btn ghost" href="staff_dashboard.php">Clear</a>
        </form>

        <div class="staff-orders">
            <?php if (!$orders): ?>
                <p class="muted">No orders found.</p>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <article class="order-card glass hover-lift">
                        <div class="order-card-head">
                            <div>
                                <span class="eyebrow">ORDER #<?= $order['id'] ?></span>
                                <h3><?= e($order['full_name']) ?></h3>
                                <p class="muted"><?= e($order['username']) ?> · <?= e(date('M d, Y h:i A', strtotime($order['created_at']))) ?></p>
                            </div>
                            <span class="status <?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span>
                        </div>
                        <p><strong>Items:</strong> <?= e($order['items']) ?></p>
                        <div class="order-meta">
                            <span>Total: <b>₱<?= number_format((float) $order['total_amount'], 2) ?></b></span>
                            <span>Payment: <b><?= e(ucfirst($order['payment_status'] ?? 'unpaid')) ?></b></span>
                        </div>

                        <?php if (!in_array($order['status'], ['completed', 'cancelled'], true)): ?>
                            <?php if (($order['payment_status'] ?? 'unpaid') !== 'paid'): ?>
                                <form method="post" class="status-form">
                                    <input type="hidden" name="action" value="confirm_payment">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <button class="btn secondary" type="submit">Confirm Payment</button>
                                </form>
                            <?php endif; ?>
                            <form method="post" class="status-form">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <select name="status" required>
                                    <option value="">Choose next status</option>
                                    <option value="preparing">Preparing</option>
                                    <option value="ready">Ready</option>
                                    <option value="completed">Completed</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                                <button class="btn primary" type="submit">Update Order</button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</main>
</body>
</html>
