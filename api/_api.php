<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $code, array $body): never
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

function fail(int $code, string $message): never
{
    respond($code, ['success' => false, 'message' => $message]);
}

function api_method(string $method): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        fail(405, 'Method not allowed.');
    }
}

function api_role(array $roles): int
{
    if (empty($_SESSION['user_id'])) {
        fail(401, 'Authentication required.');
    }
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        fail(403, 'Access denied.');
    }
    return (int) $_SESSION['user_id'];
}

/** Requiring a JSON content type also blocks plain cross-site form posts. */
function json_body(): array
{
    if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        fail(415, 'Send the request body as JSON.');
    }
    $data = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($data)) {
        fail(400, 'Invalid JSON.');
    }
    return $data;
}
