<?php
date_default_timezone_set('Asia/Kolkata');

$envFile = __DIR__ . '/../.env';
if (!is_file($envFile)) {
    exit('.env file nahi mili. .env.example ko copy karke .env banayein.');
}
$env = parse_ini_file($envFile);

$dsn = $env['DB_DSN'] ?? "mysql:host={$env['DB_HOST']};dbname={$env['DB_NAME']};charset=utf8mb4";

$pdo = new PDO($dsn, $env['DB_USER'] ?? null, $env['DB_PASS'] ?? null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
