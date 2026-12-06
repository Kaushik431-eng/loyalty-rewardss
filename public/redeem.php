<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$ok, $message] = redeem_code(
        $pdo,
        (int) $user['id'],
        post('code'),
        $_SERVER['REMOTE_ADDR'],
        $env['CODE_SECRET']
    );
    flash($message, $ok ? 'success' : 'danger');
    redirect('redeem.php');
}

$title = 'Redeem Code';
require __DIR__ . '/../includes/header.php';
?>
<form method="POST" class="card card-body auth-card">
    <?= csrf_field() ?>
    <label class="form-label" for="code">Box ke andar wale card ka code</label>
    <input class="form-control code-input mb-3" id="code" name="code" maxlength="20" required>
    <button class="btn btn-primary">Redeem</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>