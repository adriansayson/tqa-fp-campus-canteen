<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit;
}

try {
    $statement = db()->prepare(
        "SELECT o.id, o.total_amount, o.status, o.created_at,
                COALESCE(p.payment_status, 'unpaid') AS payment_status,
                GROUP_CONCAT(CONCAT(f.name, ' x', oi.quantity) SEPARATOR ', ') AS items
         FROM orders o
         LEFT JOIN order_items oi ON oi.order_id = o.id
         LEFT JOIN food_items f ON f.id = oi.food_item_id
         LEFT JOIN payments p ON p.order_id = o.id
         WHERE o.user_id = ?
         GROUP BY o.id
         ORDER BY o.id DESC"
    );
    $statement->execute([(int) $_SESSION['user_id']]);
    echo json_encode(['success' => true, 'data' => $statement->fetchAll()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to retrieve orders.']);
}
