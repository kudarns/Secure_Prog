<?php

declare(strict_types=1);

require_once __DIR__ . '/Env.php';

Env::load(__DIR__ . '/../.env');

$dbHost = Env::get('DB_HOST', '127.0.0.1');
$dbName = Env::get('DB_NAME', 'medic_vault_db');
$dbUser = Env::get('DB_USER');
$dbPass = Env::get('DB_PASS');

if ($dbUser === null || $dbPass === null) {
    http_response_code(500);
    error_log('[db_config] Missing DB_USER/DB_PASS environment configuration.');
    die('Server misconfiguration.');
}

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

try {
    $conn = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    error_log('[db_config] Database connection failure: ' . $e->getMessage());
    die('Database connection failure.');
}
