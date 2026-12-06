<?php
// $title zaroori. $user login pages par set hota hai. $root admin pages par '../' hota hai.
$root ??= '';
$user ??= null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | Loyalty Rewards</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= $root ?>assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="<?= $root ?>index.php">Loyalty Rewards</a>
        <div class="d-flex flex-wrap gap-3 align-items-center">
        <?php if (!$user): ?>
            <a class="link-light" href="login.php">Login</a>
            <a class="link-light" href="register.php">Register</a>
        <?php else: ?>
            <?php $links = $user['role'] === 'admin'
                ? ['admin/dashboard.php' => 'Dashboard', 'admin/products.php' => 'Products',
                   'admin/batches.php' => 'Batches', 'admin/rewards.php' => 'Rewards',
                   'admin/claims.php' => 'Claims', 'admin/customers.php' => 'Customers',
                   'admin/logs.php' => 'Logs']
                : ['dashboard.php' => 'Dashboard', 'redeem.php' => 'Redeem Code', 'rewards.php' => 'Rewards'];
            foreach ($links as $url => $label): ?>
                <a class="link-light" href="<?= $root . $url ?>"><?= $label ?></a>
            <?php endforeach; ?>
            <form method="POST" action="<?= $root ?>logout.php">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-light">Logout</button>
            </form>
        <?php endif; ?>
        </div>
    </div>
</nav>
<main class="container py-4">
    <h1 class="h3 mb-3"><?= e($title) ?></h1>
    <?php if (isset($_SESSION['flash'])): [$message, $type] = $_SESSION['flash']; unset($_SESSION['flash']); ?>
        <div class="alert alert-<?= e($type) ?>"><?= e($message) ?></div>
    <?php endif; ?>
