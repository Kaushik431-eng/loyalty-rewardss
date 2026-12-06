<?php
require __DIR__ . '/../includes/bootstrap.php';

if (isset($_SESSION['user_id'])) {
    $user = require_login();
    redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'dashboard.php');
}
redirect('login.php');
