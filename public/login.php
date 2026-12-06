<?php
require __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$found, $error] = login_user($pdo, post('mobile'), post('password'), $_SERVER['REMOTE_ADDR']);
    if ($found) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $found['id'];
        redirect('index.php');
    }
    flash($error, 'danger');
}

$title = 'Login';
require __DIR__ . '/../includes/header.php';
?>
<form method="POST" class="card card-body auth-card">
    <?= csrf_field() ?>
    <input class="form-control mb-3" name="mobile" placeholder="Mobile number" required>
    <input class="form-control mb-3" type="password" name="password" placeholder="Password" required>
    <button class="btn btn-primary">Login</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
