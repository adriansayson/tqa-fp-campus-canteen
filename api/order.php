<?php
declare(strict_types=1);
require_once __DIR__ . '/_api.php';

api_method('GET');
$userId = api_role(['student', 'employee', 'faculty', 'staff', 'admin']);
$orderId = (int) ($_GET['id'] ?? 0);

$statement = db()->prepare('SELECT id, user_id, total_amount, status, created_at FROM orders WHERE id = ?');
$statement->execute([$orderId]);
$order = $statement->fetch();
$statement->closeCursor();

$isStaff = in_array($_SESSION['role'], ['staff', 'admin'], true);
if (!$order || (!$isStaff && (int) $order['user_id'] !== $userId)) {
    fail(404, 'Order not found.');
}

$items = db()->prepare(
    'SELECT f.name, oi.quantity, oi.unit_price
     FROM order_items oi JOIN food_items f ON f.id = oi.food_item_id
     WHERE oi.order_id = ?'
);
$items->execute([$orderId]);
unset($order['user_id']);
$order['items'] = $items->fetchAll();

respond(200, ['success' => true, 'data' => $order]);
