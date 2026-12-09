<?php
declare(strict_types=1);
require_once __DIR__ . '/_api.php';

api_method('POST');
$data = json_body();
$_SESSION = [];

$statement = db()->prepare('SELECT id, full_name, password_hash, role, status FROM users WHERE username = ? LIMIT 1');
$statement->execute([trim((string) ($data['username'] ?? ''))]);
$user = $statement->fetch();

if (!$user || $user['status'] !== 'active' || !password_verify((string) ($data['password'] ?? ''), $user['password_hash'])) {
    fail(401, 'Invalid username or password.');
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['role'] = $user['role'];
log_event('LOGIN', (int) $user['id']);

respond(200, ['success' => true, 'data' => ['role' => $user['role']]]);
