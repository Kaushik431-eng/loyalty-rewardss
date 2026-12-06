<?php
require __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = register_user($pdo, post('name'), post('mobile'), post('password'));
    if (!$error) {
        flash('Account ban gaya. Ab login karein.', 'success');
        redirect('login.php');
    }
    flash($error, 'danger');
}

$title = 'Register';
require __DIR__ . '/../includes/header.php';
?>
<form method="POST" class="card card-body auth-card">
    <?= csrf_field() ?>
    <input class="form-control mb-3" name="name" placeholder="Naam" maxlength="100" required>
    <input class="form-control mb-3" name="mobile" placeholder="Mobile number" pattern="[6-9][0-9]{9}" required>
    <input class="form-control mb-3" type="password" name="password" placeholder="Password (min 8)" minlength="8" required>
    <button class="btn btn-primary">Register</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
