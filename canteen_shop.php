<?php

require_once __DIR__ . '/config.php';

require_role(['student', 'employee', 'faculty']);

$pdo = db();
$userId = (int) $_SESSION['user_id'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'place_order') {
            $items = json_decode($_POST['items_json'] ?? '[]', true);

            if (!is_array($items) || empty($items)) {
                throw new RuntimeException('Your cart is empty.');
            }

            $pdo->beginTransaction();
            $total = 0;
            $cleanItems = [];
            $foodIds = array_map('intval', array_keys($items));
            $placeholders = implode(',', array_fill(0, count($foodIds), '?'));

            $statement = $pdo->prepare(
                "SELECT id, price, available
                 FROM food_items
                 WHERE id IN ($placeholders)"
            );
            $statement->execute($foodIds);

            foreach ($statement as $food) {
                $foodId = (int) $food['id'];
                $quantity = max(0, min(20, (int) ($items[$foodId] ?? 0)));

                if ($quantity > 0 && (int) $food['available'] === 1) {
                    $price = (float) $food['price'];
                    $total += $quantity * $price;
                    $cleanItems[] = [
                        'id' => $foodId,
                        'quantity' => $quantity,
                        'price' => $price
                    ];
                }
            }

            if (!$cleanItems) {
                throw new RuntimeException('No available items are in your cart.');
            }

            $statement = $pdo->prepare(
                "INSERT INTO orders (user_id, total_amount, status)
                 VALUES (?, ?, 'pending')"
            );
            $statement->execute([$userId, $total]);
            $orderId = (int) $pdo->lastInsertId();

            $itemStatement = $pdo->prepare(
                "INSERT INTO order_items
                 (order_id, food_item_id, quantity, unit_price)
                 VALUES (?, ?, ?, ?)"
            );

            foreach ($cleanItems as $item) {
                $itemStatement->execute([
                    $orderId,
                    $item['id'],
                    $item['quantity'],
                    $item['price']
                ]);
            }

            $paymentStatement = $pdo->prepare(
                "INSERT INTO payments
                 (order_id, amount, payment_method, payment_status)
                 VALUES (?, ?, 'cash', 'unpaid')"
            );
            $paymentStatement->execute([$orderId, $total]);

            $pdo->commit();
            log_event('CREATE_ORDER', $userId, $orderId);
            $message = "Order #$orderId placed successfully.";
        }

        if ($action === 'cancel_order') {
            $orderId = (int) ($_POST['order_id'] ?? 0);

            $statement = $pdo->prepare(
                "UPDATE orders
                 SET status = 'cancelled'
                 WHERE id = ? AND user_id = ? AND status = 'pending'"
            );
            $statement->execute([$orderId, $userId]);

            if ($statement->rowCount()) {
                $pdo->prepare(
                    "UPDATE payments SET payment_status = 'cancelled'
                     WHERE order_id = ?"
                )->execute([$orderId]);

                log_event('CANCEL_ORDER', $userId, $orderId);
                $message = "Order #$orderId cancelled.";
            } else {
                $error = 'Only pending orders can be cancelled.';
            }
        }

        if ($action === 'update_order') {
            $orderId = (int) ($_POST['order_id'] ?? 0);
            $submitted = $_POST['qty'] ?? [];

            if (!is_array($submitted)) {
                throw new RuntimeException('Invalid order update.');
            }

            $pdo->beginTransaction();

            // Lock the order so staff cannot change its status while it is being edited.
            $statement = $pdo->prepare(
                "SELECT id FROM orders
                 WHERE id = ? AND user_id = ? AND status = 'pending'
                 FOR UPDATE"
            );
            $statement->execute([$orderId, $userId]);

            if (!$statement->fetch()) {
                throw new RuntimeException('Only your pending orders can be updated.');
            }

            $statement = $pdo->prepare(
                'SELECT id, unit_price FROM order_items WHERE order_id = ?'
            );
            $statement->execute([$orderId]);

            $lines = [];
            foreach ($statement as $row) {
                $lines[] = [
                    'id' => (int) $row['id'],
                    'unit_price' => (float) $row['unit_price'],
                    'quantity' => clampOrderQuantity((int) ($submitted[$row['id']] ?? 0))
                ];
            }

            $kept = array_filter($lines, fn ($line) => $line['quantity'] > 0);
            if (!$kept) {
                throw new RuntimeException('An order needs at least one item. Use Cancel to cancel the whole order.');
            }

            $update = $pdo->prepare('UPDATE order_items SET quantity = ? WHERE id = ? AND order_id = ?');
            $delete = $pdo->prepare('DELETE FROM order_items WHERE id = ? AND order_id = ?');
            foreach ($lines as $line) {
                if ($line['quantity'] > 0) {
                    $update->execute([$line['quantity'], $line['id'], $orderId]);
                } else {
                    $delete->execute([$line['id'], $orderId]);
                }
            }

            $newTotal = calculateOrderTotal($lines);
            $pdo->prepare('UPDATE orders SET total_amount = ? WHERE id = ?')->execute([$newTotal, $orderId]);
            $pdo->prepare(
                "UPDATE payments SET amount = ? WHERE order_id = ? AND payment_status = 'unpaid'"
            )->execute([$newTotal, $orderId]);

            $pdo->commit();
            log_event('UPDATE_ORDER', $userId, $orderId);
            $message = "Order #$orderId updated. New total: ₱" . number_format($newTotal, 2) . '.';
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $exception->getMessage();
    }
}

$foods = $pdo->query(
    "SELECT * FROM food_items WHERE available = 1 ORDER BY id"
)->fetchAll();

$statement = $pdo->prepare(
    "SELECT o.id, o.total_amount, o.status, o.created_at,
            (SELECT GROUP_CONCAT(CONCAT(f.name, ' x', oi.quantity) ORDER BY oi.id SEPARATOR ', ')
             FROM order_items oi
             JOIN food_items f ON f.id = oi.food_item_id
             WHERE oi.order_id = o.id) AS items
     FROM orders o
     WHERE o.user_id = ?
     ORDER BY o.id DESC
     LIMIT 10"
);
$statement->execute([$userId]);
$orders = $statement->fetchAll();

// Line items of the pending orders, used by the Edit form.
$pendingLines = [];
$pendingIds = array_map('intval', array_column(array_filter($orders, fn ($o) => $o['status'] === 'pending'), 'id'));
if ($pendingIds) {
    $marks = implode(',', array_fill(0, count($pendingIds), '?'));
    $statement = $pdo->prepare(
        "SELECT oi.id, oi.order_id, oi.quantity, f.name
         FROM order_items oi
         JOIN food_items f ON f.id = oi.food_item_id
         WHERE oi.order_id IN ($marks)
         ORDER BY oi.id"
    );
    $statement->execute($pendingIds);
    foreach ($statement as $line) {
        $pendingLines[(int) $line['order_id']][] = $line;
    }
}

$statement = $pdo->prepare(
    "SELECT o.id, o.total_amount, o.status, o.created_at,
            GROUP_CONCAT(CONCAT(f.name, ' x', oi.quantity) SEPARATOR ', ') AS items
     FROM orders o
     JOIN order_items oi ON oi.order_id = o.id
     JOIN food_items f ON f.id = oi.food_item_id
     WHERE o.user_id = ?
     GROUP BY o.id
     ORDER BY o.id DESC"
);
$statement->execute([$userId]);
$history = $statement->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPB Canteen - Menu</title>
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
        <a href="#menu">Menu</a>
        <a href="#orders">My Orders</a>
        <a href="#history">History</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="logout">Log out</a>
    </nav>
</header>

<main class="container">
    <section class="hero glass fade-up">
        <div>
            <span class="eyebrow">FRESH • CONVENIENT • CAMPUS-READY</span>
            <h1>Good food, less waiting.</h1>
            <p>
                Browse the available menu, build your order, and monitor its status
                before heading to the canteen.
            </p>
        </div>
        <div class="welcome">
            Welcome, <b><?= e($_SESSION['full_name']) ?></b><br>
            <span><?= e(ucfirst($_SESSION['role'])) ?></span>
        </div>
    </section>

    <?php if ($message): ?>
        <div class="alert success slide-in"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert error slide-in"><?= e($error) ?></div>
    <?php endif; ?>

    <section id="menu">
        <div class="section-head">
            <div>
                <span class="eyebrow">TODAY'S MENU</span>
                <h2>Choose your meal</h2>
            </div>
            <div class="cart-pill">Cart <b id="cartCount">0</b></div>
        </div>

        <div class="menu-search-wrap">
            <label class="menu-search-label" for="foodSearch">Search the menu</label>
            <div class="menu-search-box">
                <span class="menu-search-icon" aria-hidden="true">⌕</span>
                <input
                    type="search"
                    id="foodSearch"
                    class="menu-search-input"
                    placeholder="Search food by name or description..."
                    autocomplete="off"
                    aria-describedby="foodSearchStatus"
                >
                <button type="button" id="clearFoodSearch" class="menu-search-clear" aria-label="Clear search" hidden>Clear</button>
            </div>
            <p id="foodSearchStatus" class="menu-search-status" aria-live="polite"><?= count($foods) ?> menu item(s) available.</p>
        </div>

        <div class="shop-grid">
            <div>
                <div class="food-grid" id="foodGrid">
                <?php foreach ($foods as $food): ?>
                    <article class="food-card glass hover-lift" data-search="<?= e($food['name'] . ' ' . $food['description']) ?>">
                        <img src="food_pictures/<?= e($food['image']) ?>" alt="<?= e($food['name']) ?>">
                        <div class="food-body">
                            <div class="food-top">
                                <h3><?= e($food['name']) ?></h3>
                                <span class="price">₱<?= number_format((float) $food['price'], 2) ?></span>
                            </div>
                            <p><?= e($food['description']) ?></p>
                            <button class="btn add" type="button"
                                data-id="<?= $food['id'] ?>"
                                data-name="<?= e($food['name']) ?>"
                                data-price="<?= $food['price'] ?>">
                                Add to cart
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>
                </div>
                <p id="noFoodResults" class="no-food-results muted" hidden>No menu items match your search. Try another keyword.</p>
            </div>

            <aside class="cart glass">
                <h3>Your Order</h3>
                <div id="cartItems" class="cart-items">
                    <p class="muted">Your cart is empty.</p>
                </div>
                <div class="total">
                    <span>Total</span>
                    <b id="cartTotal">₱0.00</b>
                </div>
                <form method="post" id="orderForm">
                    <input type="hidden" name="action" value="place_order">
                    <input type="hidden" name="items_json" id="itemsJson">
                    <button class="btn primary full" id="placeBtn" type="submit" disabled>
                        Place Order
                    </button>
                </form>
            </aside>
        </div>
    </section>

    <section id="orders" class="panel glass">
        <div class="section-head">
            <div>
                <span class="eyebrow">LIVE STATUS</span>
                <h2>Recent orders</h2>
            </div>
        </div>

        <div class="order-list">
            <?php if (!$orders): ?>
                <p class="muted">No orders yet.</p>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <div class="order-row hover-lift" data-order-id="<?= (int) $order['id'] ?>">
                        <div>
                            <strong>Order #<?= $order['id'] ?></strong>
                            <span><?= e(date('M d, Y h:i A', strtotime($order['created_at']))) ?></span>
                            <span class="order-items"><?= e($order['items'] ?? '') ?></span>
                        </div>
                        <div>
                            <span class="status <?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span>
                        </div>
                        <div class="order-actions">
                            <strong>₱<?= number_format((float) $order['total_amount'], 2) ?></strong>
                            <?php if ($order['status'] === 'pending'): ?>
                                <form method="post">
                                    <input type="hidden" name="action" value="cancel_order">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <button class="text-btn danger" type="submit" data-confirm="Cancel this pending order?">Cancel</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <?php if ($order['status'] === 'pending' && !empty($pendingLines[(int) $order['id']])): ?>
                            <details class="edit-order">
                                <summary>Edit order</summary>
                                <form method="post" class="edit-order-form">
                                    <input type="hidden" name="action" value="update_order">
                                    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                    <?php foreach ($pendingLines[(int) $order['id']] as $line): ?>
                                        <label>
                                            <?= e($line['name']) ?>
                                            <input type="number" name="qty[<?= (int) $line['id'] ?>]" value="<?= (int) $line['quantity'] ?>" min="0" max="20" step="1" required aria-label="Quantity for <?= e($line['name']) ?>">
                                        </label>
                                    <?php endforeach; ?>
                                    <small class="muted">Quantity 0 removes an item (maximum 20 each).</small>
                                    <button class="btn primary" type="submit">Save changes</button>
                                </form>
                            </details>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <section id="history" class="panel glass">
        <div class="section-head">
            <div>
                <span class="eyebrow">ORDER HISTORY</span>
                <h2>Previous orders</h2>
            </div>
        </div>

        <div class="history-table">
            <?php if (!$history): ?>
                <p class="muted">Your order history is empty.</p>
            <?php else: ?>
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
                        <?php foreach ($history as $row): ?>
                            <tr>
                                <td>#<?= $row['id'] ?></td>
                                <td><?= e($row['items']) ?></td>
                                <td>₱<?= number_format((float) $row['total_amount'], 2) ?></td>
                                <td><span class="status <?= e($row['status']) ?>"><?= e(ucfirst($row['status'])) ?></span></td>
                                <td><?= e(date('M d, Y h:i A', strtotime($row['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </section>
</main>

<script>
const cart = {};
const cartItems = document.getElementById('cartItems');
const cartCount = document.getElementById('cartCount');
const cartTotal = document.getElementById('cartTotal');
const itemsJson = document.getElementById('itemsJson');
const placeBtn = document.getElementById('placeBtn');
const foodSearch = document.getElementById('foodSearch');
const clearFoodSearch = document.getElementById('clearFoodSearch');
const foodSearchStatus = document.getElementById('foodSearchStatus');
const noFoodResults = document.getElementById('noFoodResults');
const foodCards = Array.from(document.querySelectorAll('.food-card'));

function filterFoodMenu() {
    const keyword = foodSearch.value.trim().toLocaleLowerCase();
    let visibleCount = 0;

    foodCards.forEach(function (card) {
        const searchableText = (card.dataset.search || '').toLocaleLowerCase();
        const matches = searchableText.includes(keyword);
        card.hidden = !matches;

        if (matches) {
            visibleCount++;
        }
    });

    clearFoodSearch.hidden = keyword.length === 0;
    noFoodResults.hidden = visibleCount !== 0;
    foodSearchStatus.textContent = keyword
        ? visibleCount + ' of ' + foodCards.length + ' menu item(s) found.'
        : foodCards.length + ' menu item(s) available.';
}

foodSearch.addEventListener('input', filterFoodMenu);
clearFoodSearch.addEventListener('click', function () {
    foodSearch.value = '';
    filterFoodMenu();
    foodSearch.focus();
});

function renderCart() {
    cartItems.innerHTML = '';
    let total = 0;
    let count = 0;

    Object.values(cart).forEach(function (item) {
        total += item.price * item.quantity;
        count += item.quantity;

        const row = document.createElement('div');
        row.className = 'cart-item fade-up';
        row.innerHTML = `
            <div>
                <b>${item.name}</b>
                <small>₱${item.price.toFixed(2)} each</small>
            </div>
            <div class="qty">
                <button type="button" onclick="changeQty(${item.id}, -1)">−</button>
                <span>${item.quantity}</span>
                <button type="button" onclick="changeQty(${item.id}, 1)">+</button>
            </div>
        `;
        cartItems.appendChild(row);
    });

    if (count === 0) {
        cartItems.innerHTML = '<p class="muted">Your cart is empty.</p>';
    }

    cartCount.textContent = count;
    cartTotal.textContent = '₱' + total.toFixed(2);
    itemsJson.value = JSON.stringify(
        Object.fromEntries(
            Object.values(cart).map(function (item) {
                return [item.id, item.quantity];
            })
        )
    );
    placeBtn.disabled = count === 0;
}

function addToCart(id, name, price) {
    if (!cart[id]) {
        cart[id] = { id: id, name: name, price: price, quantity: 0 };
    }

    cart[id].quantity = Math.min(20, cart[id].quantity + 1);
    renderCart();
}

function changeQty(id, amount) {
    if (!cart[id]) {
        return;
    }

    cart[id].quantity += amount;

    if (cart[id].quantity <= 0) {
        delete cart[id];
    }

    if (cart[id]) {
        cart[id].quantity = Math.min(20, cart[id].quantity);
    }

    renderCart();
}

document.querySelectorAll('.add').forEach(function (button) {
    button.addEventListener('click', function () {
        addToCart(
            Number(button.dataset.id),
            button.dataset.name,
            Number(button.dataset.price)
        );
    });
});

renderCart();
</script>
</body>
</html>
