<?php

require_once __DIR__ . '/config.php';

require_login();

$pdo = db();
$userId = (int) $_SESSION['user_id'];

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    try {

        if ($action === 'place_order') {

            $items = json_decode(
                $_POST['items_json'] ?? '[]',
                true
            );

            if (!is_array($items) || empty($items)) {
                throw new RuntimeException('Your cart is empty.');
            }

            $pdo->beginTransaction();

            $total = 0;
            $cleanItems = [];

            $foodIds = array_map(
                'intval',
                array_keys($items)
            );

            $placeholders = implode(
                ',',
                array_fill(0, count($foodIds), '?')
            );

            $sql = "
                SELECT id, name, price, available
                FROM food_items
                WHERE id IN ($placeholders)
            ";

            $statement = $pdo->prepare($sql);
            $statement->execute($foodIds);

            foreach ($statement as $food) {

                $foodId = (int) $food['id'];

                $quantity = max(
                    0,
                    min(
                        20,
                        (int) ($items[$foodId] ?? 0)
                    )
                );

                if (
                    $quantity > 0
                    && (int) $food['available'] === 1
                ) {

                    $lineTotal =
                        $quantity * (float) $food['price'];

                    $total += $lineTotal;

                    $cleanItems[] = [
                        'id' => $foodId,
                        'quantity' => $quantity,
                        'price' => (float) $food['price']
                    ];
                }
            }

            if (empty($cleanItems)) {
                throw new RuntimeException(
                    'No available items are in your cart.'
                );
            }

            $insertOrder = $pdo->prepare(
                "INSERT INTO orders
                (user_id, total_amount, status)
                VALUES (?, ?, 'pending')"
            );

            $insertOrder->execute([
                $userId,
                $total
            ]);

            $orderId = (int) $pdo->lastInsertId();

            $insertItem = $pdo->prepare(
                "INSERT INTO order_items
                (order_id, food_item_id, quantity, unit_price)
                VALUES (?, ?, ?, ?)"
            );

            foreach ($cleanItems as $item) {

                $insertItem->execute([
                    $orderId,
                    $item['id'],
                    $item['quantity'],
                    $item['price']
                ]);
            }

            $pdo->commit();

            log_event(
                'CREATE_ORDER',
                $userId,
                $orderId
            );

            $message =
                "Order #$orderId placed successfully.";
        }

        elseif ($action === 'cancel_order') {

            $orderId = (int) ($_POST['order_id'] ?? 0);

            $statement = $pdo->prepare(
                "UPDATE orders
                SET status = 'cancelled'
                WHERE id = ?
                AND user_id = ?
                AND status = 'pending'"
            );

            $statement->execute([
                $orderId,
                $userId
            ]);

            if ($statement->rowCount()) {

                $message =
                    "Order #$orderId cancelled.";

                log_event(
                    'CANCEL_ORDER',
                    $userId,
                    $orderId
                );
            }

            else {
                $error =
                    'Only pending orders can be cancelled.';
            }
        }

    } catch (Throwable $exception) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = $exception->getMessage();
    }
}

$foods = $pdo
    ->query(
        "SELECT *
        FROM food_items
        WHERE available = 1
        ORDER BY id"
    )
    ->fetchAll();

$recentOrdersStatement = $pdo->prepare(
    "SELECT
        id,
        total_amount,
        status,
        created_at
    FROM orders
    WHERE user_id = ?
    ORDER BY id DESC
    LIMIT 10"
);

$recentOrdersStatement->execute([$userId]);

$orders = $recentOrdersStatement->fetchAll();

$historyStatement = $pdo->prepare(
    "SELECT
        o.id,
        o.total_amount,
        o.status,
        o.created_at,
        GROUP_CONCAT(
            CONCAT(f.name, ' x', oi.quantity)
            SEPARATOR ', '
        ) AS items
    FROM orders o
    JOIN order_items oi
        ON oi.order_id = o.id
    JOIN food_items f
        ON f.id = oi.food_item_id
    WHERE o.user_id = ?
    GROUP BY o.id
    ORDER BY o.id DESC"
);

$historyStatement->execute([$userId]);

$history = $historyStatement->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>PPB Canteen - Menu</title>

    <link
        rel="icon"
        type="image/png"
        href="assets/ppb-logo.png"
    >

    <link rel="stylesheet" href="assets/style.css">

</head>

<body class="shop-page">

    <header class="topbar">

        <a
            class="brand"
            href="canteen_shop.php"
        >

            <div class="shop-logo-wrap">
                <img
                    src="assets/ppb-logo.png"
                    alt="PPB Canteen Logo"
                    class="shop-logo"
                >
            </div>

            <div>

                <strong>
                    PPB <span>Canteen</span>
                </strong>

                <small>
                    Campus Food Ordering
                </small>

            </div>

        </a>

        <nav>

            <a href="#menu">
                Menu
            </a>

            <a href="#orders">
                My Orders
            </a>

            <a href="#history">
                History
            </a>

            <a
                href="logout.php"
                class="logout"
            >
                Log out
            </a>

        </nav>

    </header>

    <main class="container">

        <section class="hero glass">

            <div>

                <span class="eyebrow">
                    FRESH • CONVENIENT • CAMPUS-READY
                </span>

                <h1>
                    Good food, less waiting.
                </h1>

                <p>
                    PPB Canteen lets you browse the available menu,
                    build your order, and monitor its status before
                    heading to the canteen.
                </p>

            </div>

            <div class="welcome">

                Welcome,
                <b>
                    <?= e($_SESSION['full_name']) ?>
                </b>

                <br>

                <span>
                    <?= e(ucfirst($_SESSION['role'])) ?>
                </span>

            </div>

        </section>

        <?php if ($message): ?>

            <div class="alert success">
                <?= e($message) ?>
            </div>

        <?php endif; ?>

        <?php if ($error): ?>

            <div class="alert error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <section id="menu">

            <div class="section-head">

                <div>

                    <span class="eyebrow">
                        TODAY'S MENU
                    </span>

                    <h2>
                        Choose your meal
                    </h2>

                </div>

                <div class="cart-pill">
                    Cart
                    <b id="cartCount">0</b>
                </div>

            </div>

            <div class="shop-grid">

                <div class="food-grid">

                    <?php foreach ($foods as $food): ?>

                        <article class="food-card glass">

                            <img
                                src="food_pictures/<?= e($food['image']) ?>"
                                alt="<?= e($food['name']) ?>"
                            >

                            <div class="food-body">

                                <div class="food-top">

                                    <h3>
                                        <?= e($food['name']) ?>
                                    </h3>

                                    <span class="price">
                                        ₱<?= number_format(
                                            (float) $food['price'],
                                            2
                                        ) ?>
                                    </span>

                                </div>

                                <p>
                                    <?= e($food['description']) ?>
                                </p>

                                <button
                                    class="btn add"
                                    type="button"
                                    data-id="<?= $food['id'] ?>"
                                    data-name="<?= e($food['name']) ?>"
                                    data-price="<?= $food['price'] ?>"
                                >
                                    Add to cart
                                </button>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

                <aside class="cart glass">

                    <h3>
                        Your Order
                    </h3>

                    <div
                        id="cartItems"
                        class="cart-items"
                    >
                        <p class="muted">
                            Your cart is empty.
                        </p>
                    </div>

                    <div class="total">

                        <span>
                            Total
                        </span>

                        <b id="cartTotal">
                            ₱0.00
                        </b>

                    </div>

                    <form
                        method="post"
                        id="orderForm"
                    >

                        <input
                            type="hidden"
                            name="action"
                            value="place_order"
                        >

                        <input
                            type="hidden"
                            name="items_json"
                            id="itemsJson"
                        >

                        <button
                            class="btn primary full"
                            id="placeBtn"
                            type="submit"
                            disabled
                        >
                            Place Order
                        </button>

                    </form>

                </aside>

            </div>

        </section>

        <section
            id="orders"
            class="panel glass"
        >

            <div class="section-head">

                <div>

                    <span class="eyebrow">
                        LIVE STATUS
                    </span>

                    <h2>
                        Recent orders
                    </h2>

                </div>

            </div>

            <div class="order-list">

                <?php if (!$orders): ?>

                    <p class="muted">
                        No orders yet.
                    </p>

                <?php else: ?>

                    <?php foreach ($orders as $order): ?>

                        <div class="order-row">

                            <div>

                                <b>
                                    #<?= $order['id'] ?>
                                </b>

                                <span>
                                    <?= e(
                                        date(
                                            'M d, Y h:i A',
                                            strtotime($order['created_at'])
                                        )
                                    ) ?>
                                </span>

                            </div>

                            <div>

                                <strong>
                                    ₱<?= number_format(
                                        (float) $order['total_amount'],
                                        2
                                    ) ?>
                                </strong>

                                <span
                                    class="status <?= e($order['status']) ?>"
                                >
                                    <?= e(
                                        ucfirst($order['status'])
                                    ) ?>
                                </span>

                            </div>

                            <?php if ($order['status'] === 'pending'): ?>

                                <form
                                    method="post"
                                    onsubmit="return confirm('Cancel this order?')"
                                >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="cancel_order"
                                    >

                                    <input
                                        type="hidden"
                                        name="order_id"
                                        value="<?= $order['id'] ?>"
                                    >

                                    <button
                                        class="text-btn danger"
                                        type="submit"
                                    >
                                        Cancel
                                    </button>

                                </form>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </section>

        <section
            id="history"
            class="panel glass"
        >

            <span class="eyebrow">
                ORDER HISTORY
            </span>

            <h2>
                Past orders
            </h2>

            <div class="history-table">

                <table>

                    <thead>

                        <tr>
                            <th>Order</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (!$history): ?>

                            <tr>

                                <td
                                    colspan="5"
                                    class="muted"
                                >
                                    No order history.
                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($history as $item): ?>

                                <tr>

                                    <td>
                                        #<?= $item['id'] ?>
                                    </td>

                                    <td>
                                        <?= e($item['items']) ?>
                                    </td>

                                    <td>
                                        ₱<?= number_format(
                                            (float) $item['total_amount'],
                                            2
                                        ) ?>
                                    </td>

                                    <td>

                                        <span
                                            class="status <?= e($item['status']) ?>"
                                        >
                                            <?= e(
                                                ucfirst($item['status'])
                                            ) ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?= e(
                                            date(
                                                'M d, Y',
                                                strtotime($item['created_at'])
                                            )
                                        ) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

    <script>

        const cart = {};

        function formatPrice(number)
        {
            return '₱' + Number(number).toFixed(2);
        }

        function renderCart()
        {
            const cartBox =
                document.getElementById('cartItems');

            const keys =
                Object.keys(cart);

            const cartCount =
                keys.reduce(
                    function (total, key) {
                        return total + cart[key].quantity;
                    },
                    0
                );

            document.getElementById('cartCount').textContent =
                cartCount;

            if (keys.length === 0) {

                cartBox.innerHTML =
                    '<p class="muted">Your cart is empty.</p>';

                document.getElementById('placeBtn').disabled =
                    true;

                document.getElementById('cartTotal').textContent =
                    '₱0.00';

                document.getElementById('itemsJson').value =
                    '';

                return;
            }

            let total = 0;

            cartBox.innerHTML = '';

            keys.forEach(function (key) {

                const item = cart[key];

                total +=
                    item.price * item.quantity;

                const row =
                    document.createElement('div');

                row.className =
                    'cart-item';

                row.innerHTML = `
                    <div>
                        <b>${item.name}</b>
                        <small>${formatPrice(item.price)} each</small>
                    </div>

                    <div class="qty">
                        <button
                            type="button"
                            onclick="changeQuantity(${key}, -1)"
                        >
                            −
                        </button>

                        <span>
                            ${item.quantity}
                        </span>

                        <button
                            type="button"
                            onclick="changeQuantity(${key}, 1)"
                        >
                            +
                        </button>
                    </div>
                `;

                cartBox.appendChild(row);
            });

            document.getElementById('cartTotal').textContent =
                formatPrice(total);

            document.getElementById('placeBtn').disabled =
                false;

            updateItemsInput();
        }

        function changeQuantity(id, change)
        {
            if (!cart[id]) {
                return;
            }

            cart[id].quantity += change;

            if (cart[id].quantity <= 0) {
                delete cart[id];
            }

            if (
                cart[id]
                && cart[id].quantity > 20
            ) {
                cart[id].quantity = 20;
            }

            renderCart();
        }

        function updateItemsInput()
        {
            const items = {};

            Object.keys(cart).forEach(function (key) {

                items[key] =
                    cart[key].quantity;
            });

            document.getElementById('itemsJson').value =
                JSON.stringify(items);
        }

        document
            .querySelectorAll('.add')
            .forEach(function (button) {

                button.addEventListener(
                    'click',
                    function () {

                        const id =
                            button.dataset.id;

                        if (!cart[id]) {

                            cart[id] = {
                                name:
                                    button.dataset.name,

                                price:
                                    Number(
                                        button.dataset.price
                                    ),

                                quantity:
                                    0
                            };
                        }

                        cart[id].quantity += 1;

                        if (cart[id].quantity > 20) {
                            cart[id].quantity = 20;
                        }

                        renderCart();
                    }
                );
            });

        document
            .getElementById('orderForm')
            .addEventListener(
                'submit',
                function () {

                    updateItemsInput();

                    if (
                        Object.keys(cart).length === 0
                    ) {
                        return false;
                    }

                    return true;
                }
            );

    </script>

</body>

</html>
