<?php
declare(strict_types=1);
require_once __DIR__ . '/_api.php';

api_method('POST');
$userId = api_role(['student', 'employee', 'faculty']);
$data = json_body();
$foodId = $data['food_id'] ?? null;
$quantity = $data['quantity'] ?? null;

if (!is_int($foodId) || !is_int($quantity) || $quantity < 1 || $quantity > 20) {
    fail(422, 'food_id is required and quantity must be a whole number from 1 to 20.');
}

$pdo = db();
$statement = $pdo->prepare('SELECT price FROM food_items WHERE id = ? AND available = 1');
$statement->execute([$foodId]);
$price = $statement->fetchColumn();
$statement->closeCursor();

if ($price === false) {
    fail(404, 'Food item not found.');
}

$total = calculateLineTotal((float) $price, $quantity);
$pdo->beginTransaction();
$pdo->prepare("INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, 'pending')")
    ->execute([$userId, $total]);
$orderId = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO order_items (order_id, food_item_id, quantity, unit_price) VALUES (?, ?, ?, ?)')
    ->execute([$orderId, $foodId, $quantity, $price]);
$pdo->prepare("INSERT INTO payments (order_id, amount, payment_method, payment_status) VALUES (?, ?, 'cash', 'unpaid')")
    ->execute([$orderId, $total]);
$pdo->commit();
log_event('CREATE_ORDER', $userId, $orderId);

respond(201, ['success' => true, 'data' => ['id' => $orderId, 'total_amount' => $total, 'status' => 'pending']]);
