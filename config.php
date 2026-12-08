<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/lib/business_rules.php';

const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_USER = 'root';
const DB_PASS = '';
const DB_MAIN = 'ppb_canteen';
const DB_LOGS = 'ppb_canteen_logs';

function db(string $database = DB_MAIN): PDO
{
    static $connections = [];

    if (!isset($connections[$database])) {
        $dsn = 'mysql:host=' . DB_HOST
            . ';port=' . DB_PORT
            . ';dbname=' . $database
            . ';charset=utf8mb4';

        $connections[$database] = new PDO(
            $dsn,
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
    }

    return $connections[$database];
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }
}

function require_role(array $roles): void
{
    require_login();

    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        http_response_code(403);
        exit('Access denied.');
    }
}

function role_home(string $role): string
{
    if ($role === 'staff') {
        return 'staff/staff_dashboard.php';
    }

    if ($role === 'admin') {
        return 'admin/admin_dashboard.php';
    }

    return 'canteen_shop.php';
}

function log_event(
    string $action,
    ?int $userId = null,
    ?int $orderId = null
): void {
    try {
        $sql = '
            INSERT INTO audit_logs
            (user_id, order_id, action, ip_address)
            VALUES (?, ?, ?, ?)
        ';

        db(DB_LOGS)
            ->prepare($sql)
            ->execute([
                $userId,
                $orderId,
                $action,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
    } catch (Throwable $ignore) {
        // Logging must not prevent the main system from working.
    }
}
