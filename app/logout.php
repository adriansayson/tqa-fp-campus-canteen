<?php

require_once __DIR__ . '/config.php';

if (!empty($_SESSION['user_id'])) {
    log_event('LOGOUT', (int) $_SESSION['user_id']);
}

$_SESSION = [];
session_destroy();

header('Location: index.php');
exit;
