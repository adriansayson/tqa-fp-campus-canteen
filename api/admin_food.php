<?php
declare(strict_types=1);
require_once __DIR__ . '/_api.php';

api_method('GET');
api_role(['admin']);

$foods = db()->query('SELECT id, name, price, available FROM food_items ORDER BY id')->fetchAll();
respond(200, ['success' => true, 'data' => $foods]);
