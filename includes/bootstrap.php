<?php
// Har page sabse pehle yeh file include karta hai.
require __DIR__ . '/db.php';
require __DIR__ . '/services.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

// Har POST request par CSRF check
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && !hash_equals($_SESSION['csrf'], post('csrf'))) {
    http_response_code(403);
    exit('Invalid request. Page refresh karke dobara try karein.');
}

function post(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function redirect(string $url): void
{
    header("Location: $url");
    exit;
}

function flash(string $message, string $type = 'info'): void
{
    $_SESSION['flash'] = [$message, $type];
}

// Login check. Blocked user turant bahar ho jata hai.
function require_login(string $loginUrl = 'login.php'): array
{
    global $pdo;
    $user = query($pdo, "SELECT * FROM users WHERE id = ? AND status = 'active'",
        [$_SESSION['user_id'] ?? 0])->fetch();
    if (!$user) {
        unset($_SESSION['user_id']);
        redirect($loginUrl);
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login('../login.php');
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Access denied');
    }
    return $user;
}
