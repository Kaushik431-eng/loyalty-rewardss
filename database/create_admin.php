<?php
// Usage: php database/create_admin.php 9999999999 YourPassword "Owner Name"
if (PHP_SAPI !== 'cli') {
    exit('Command line only');
}
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/services.php';

[, $mobile, $password, $name] = array_pad($argv, 4, null);
if (!$mobile || !$password || !$name) {
    exit("Usage: php database/create_admin.php MOBILE PASSWORD \"NAME\"\n");
}
$error = register_user($pdo, $name, $mobile, $password, 'admin');
echo $error ? "$error\n" : "Admin created\n";
