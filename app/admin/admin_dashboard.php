<?php

require_once __DIR__ . '/../config.php';

require_role(['admin']);

$pdo = db();
$message = '';
$error = '';

$stats = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM users WHERE role IN ('student','employee','faculty')) AS customers,
        (SELECT COUNT(*) FROM orders) AS orders_count,
        (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'paid') AS revenue,
        (SELECT COUNT(*) FROM food_items WHERE available = 1) AS available_food,
        (SELECT COUNT(*) FROM payments WHERE payment_status = 'paid') AS paid_transactions"
)->fetch();

$recentOrders = $pdo->query(
    "SELECT o.id, u.full_name, o.total_amount, o.status, o.created_at,
            COALESCE(p.payment_status, 'unpaid') AS payment_status,
            COALESCE(p.amount, o.total_amount) AS payment_amount
     FROM orders o
     JOIN users u ON u.id = o.user_id
     LEFT JOIN payments p ON p.order_id = o.id
     ORDER BY o.id DESC
     LIMIT 10"
)->fetchAll();

$bestSellers = $pdo->query(
    "SELECT f.name, SUM(oi.quantity) AS quantity_sold,
            SUM(oi.quantity * oi.unit_price) AS sales
     FROM order_items oi
     JOIN food_items f ON f.id = oi.food_item_id
     JOIN orders o ON o.id = oi.order_id
     WHERE o.status <> 'cancelled'
     GROUP BY f.id, f.name
     ORDER BY quantity_sold DESC
     LIMIT 7"
)->fetchAll();

$dailyOrders = $pdo->query(
    "SELECT DATE(created_at) AS order_date, COUNT(*) AS order_count
     FROM orders
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(created_at)
     ORDER BY order_date"
)->fetchAll();

$dailyRevenue = $pdo->query(
    "SELECT DATE(paid_at) AS paid_date, COALESCE(SUM(amount), 0) AS revenue
     FROM payments
     WHERE payment_status = 'paid'
       AND paid_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(paid_at)
     ORDER BY paid_date"
)->fetchAll();

$reportDates = [];
for ($day = 6; $day >= 0; $day--) {
    $date = date('Y-m-d', strtotime("-$day days"));
    $reportDates[$date] = [
        'label' => date('M d', strtotime($date)),
        'orders' => 0,
        'revenue' => 0
    ];
}

foreach ($dailyOrders as $row) {
    if (isset($reportDates[$row['order_date']])) {
        $reportDates[$row['order_date']]['orders'] = (int) $row['order_count'];
    }
}

foreach ($dailyRevenue as $row) {
    if (isset($reportDates[$row['paid_date']])) {
        $reportDates[$row['paid_date']]['revenue'] = (float) $row['revenue'];
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPB Canteen - Administrator Dashboard</title>
    <link rel="icon" type="image/png" href="../assets/ppb-logo.png">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="dashboard-page">
<header class="topbar">
    <a class="brand" href="admin_dashboard.php">
        <div class="shop-logo-wrap"><img src="../assets/ppb-logo.png" alt="PPB Canteen Logo" class="shop-logo"></div>
        <div><strong>PPB <span>Canteen</span></strong><small>Administrator</small></div>
    </a>
    <nav>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="food.php">Food</a>
        <a href="users.php">Users</a>
        <a href="staff.php">Staff</a>
        <a href="../logout.php" class="logout">Log out</a>
    </nav>
</header>

<main class="container">
    <section class="hero glass fade-up">
        <div>
            <span class="eyebrow">ADMINISTRATOR DASHBOARD</span>
            <h1>Manage the canteen from one place.</h1>
            <p>Orders, transactions, and reports are shown here. Menu, users, and staff management have their own pages.</p>
        </div>
        <div class="welcome">Welcome, <b><?= e($_SESSION['full_name']) ?></b><br><span>Administrator</span></div>
    </section>

    <section class="stat-grid">
        <div class="stat-card glass hover-lift"><span>Customers</span><strong><?= (int) $stats['customers'] ?></strong></div>
        <div class="stat-card glass hover-lift"><span>Total Orders</span><strong><?= (int) $stats['orders_count'] ?></strong></div>
        <div class="stat-card glass hover-lift"><span>Paid Revenue</span><strong>₱<?= number_format((float) $stats['revenue'], 2) ?></strong></div>
        <div class="stat-card glass hover-lift"><span>Paid Transactions</span><strong><?= (int) $stats['paid_transactions'] ?></strong></div>
    </section>

    <section class="panel glass chart-panel fade-up">
        <div class="section-head">
            <div><span class="eyebrow">ACTIVITY GRAPH</span><h2>Orders and paid revenue — last 7 days</h2></div>
        </div>
        <div class="chart-wrap">
            <canvas id="salesChart"></canvas>
        </div>
    </section>

    <section id="orders" class="panel glass">
        <div class="section-head">
            <div><span class="eyebrow">ORDERS</span><h2>Recent customer orders</h2></div>
        </div>
        <div class="admin-table">
            <table>
                <thead>
                    <tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Payment</th><th>Date</th></tr>
                </thead>
                <tbody>
                <?php if (!$recentOrders): ?>
                    <tr><td colspan="6" class="muted">No orders found.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td>#<?= (int) $order['id'] ?></td>
                            <td><?= e($order['full_name']) ?></td>
                            <td>₱<?= number_format((float) $order['total_amount'], 2) ?></td>
                            <td><span class="status <?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span></td>
                            <td><?= e(ucfirst($order['payment_status'])) ?></td>
                            <td><?= e(date('M d, Y h:i A', strtotime($order['created_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section id="transactions" class="panel glass">
        <div class="section-head">
            <div><span class="eyebrow">TRANSACTIONS</span><h2>Recent payment transactions</h2></div>
        </div>
        <div class="admin-table">
            <table>
                <thead>
                    <tr><th>Order</th><th>Customer</th><th>Amount</th><th>Payment</th><th>Status</th><th>Date</th></tr>
                </thead>
                <tbody>
                <?php if (!$recentOrders): ?>
                    <tr><td colspan="6" class="muted">No transactions found.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td>#<?= (int) $order['id'] ?></td>
                            <td><?= e($order['full_name']) ?></td>
                            <td>₱<?= number_format((float) $order['payment_amount'], 2) ?></td>
                            <td>Cash / Recorded</td>
                            <td><?= e(ucfirst($order['payment_status'])) ?></td>
                            <td><?= e(date('M d, Y h:i A', strtotime($order['created_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section id="reports" class="two-col">
        <div class="panel glass">
            <div class="section-head"><div><span class="eyebrow">REPORT</span><h2>Best-selling food</h2></div></div>
            <?php if (!$bestSellers): ?>
                <p class="muted">No sales data yet.</p>
            <?php else: ?>
                <div class="report-list">
                    <?php foreach ($bestSellers as $item): ?>
                        <div class="report-row">
                            <span><?= e($item['name']) ?></span>
                            <b><?= (int) $item['quantity_sold'] ?> sold</b>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="panel glass">
            <div class="section-head"><div><span class="eyebrow">REPORT SUMMARY</span><h2>Sales overview</h2></div></div>
            <div class="report-list">
                <div class="report-row"><span>Available food</span><b><?= (int) $stats['available_food'] ?></b></div>
                <div class="report-row"><span>Customer orders</span><b><?= (int) $stats['orders_count'] ?></b></div>
                <div class="report-row"><span>Paid revenue</span><b>₱<?= number_format((float) $stats['revenue'], 2) ?></b></div>
                <div class="report-row"><span>Paid transactions</span><b><?= (int) $stats['paid_transactions'] ?></b></div>
            </div>
        </div>
    </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const chartLabels = <?= json_encode(array_column(array_values($reportDates), 'label')) ?>;
const orderData = <?= json_encode(array_column(array_values($reportDates), 'orders')) ?>;
const revenueData = <?= json_encode(array_column(array_values($reportDates), 'revenue')) ?>;

new Chart(document.getElementById('salesChart'), {
    type: 'line',
    data: {
        labels: chartLabels,
        datasets: [
            {
                label: 'Orders',
                data: orderData,
                tension: 0.35
            },
            {
                label: 'Paid Revenue',
                data: revenueData,
                tension: 0.35,
                yAxisID: 'revenueAxis'
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        scales: {
            y: { beginAtZero: true, title: { display: true, text: 'Orders' } },
            revenueAxis: { beginAtZero: true, position: 'right', title: { display: true, text: 'Paid revenue (₱)' } }
        }
    }
});
</script>
<script src="../assets/app.js"></script>
</body>
</html>
