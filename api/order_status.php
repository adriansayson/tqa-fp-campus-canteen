<?php
declare(strict_types=1);
require_once __DIR__ . '/_api.php';

api_method('POST');
$staffId = api_role(['staff']);
$data = json_body();
$orderId = (int) ($data['order_id'] ?? 0);
$status = $data['status'] ?? '';

if (!in_array($status, ['preparing', 'ready', 'completed', 'cancelled'], true)) {
    fail(422, 'Invalid order status.');
}

if ($status === 'completed') {
    $payment = db()->prepare('SELECT payment_status FROM payments WHERE order_id = ?');
    $payment->execute([$orderId]);
    $paymentStatus = (string) $payment->fetchColumn();
    $payment->closeCursor();
    if (!canCompleteOrder($paymentStatus)) {
        fail(409, 'Confirm payment before completing this order.');
    }
}

$statement = db()->prepare(
    "UPDATE orders SET status = ?, staff_id = ? WHERE id = ? AND status NOT IN ('completed', 'cancelled')"
);
$statement->execute([$status, $staffId, $orderId]);

if (!$statement->rowCount()) {
    fail(409, 'This order cannot be updated.');
}

log_event('UPDATE_ORDER_' . strtoupper($status), $staffId, $orderId);
respond(200, ['success' => true, 'data' => ['id' => $orderId, 'status' => $status]]);
