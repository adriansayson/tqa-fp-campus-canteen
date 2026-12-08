<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    $foods = db()->query(
        "SELECT id, name, description, price, image
         FROM food_items WHERE available = 1 ORDER BY name"
    )->fetchAll();

    echo json_encode(['success' => true, 'data' => $foods], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to retrieve food items.']);
}
