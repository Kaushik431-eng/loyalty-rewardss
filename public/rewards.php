<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$ok, $message] = claim_reward($pdo, (int) $user['id'], (int) post('reward_id'));
    flash($message, $ok ? 'success' : 'danger');
    redirect('rewards.php');
}

$points = balance($pdo, (int) $user['id']);
$rewards = query($pdo, 'SELECT * FROM rewards WHERE active = 1 ORDER BY points_required')->fetchAll();

$title = "Rewards (aapke points: $points)";
require __DIR__ . '/../includes/header.php';
?>
<div class="row g-3">
<?php foreach ($rewards as $reward): ?>
    <div class="col-md-4">
        <div class="card card-body h-100">
            <h2 class="h5"><?= e($reward['name']) ?></h2>
            <p><?= e($reward['points_required']) ?> points | Stock: <?= e($reward['stock']) ?></p>
            <form method="POST" class="mt-auto">
                <?= csrf_field() ?>
                <input type="hidden" name="reward_id" value="<?= e($reward['id']) ?>">
                <button class="btn btn-primary" data-confirm="Yeh reward claim karna hai?"
                    <?= $points < $reward['points_required'] || $reward['stock'] < 1 ? 'disabled' : '' ?>>Claim</button>
            </form>
        </div>
    </div>
<?php endforeach; ?>
<?php if (!$rewards): ?><p>Abhi koi reward nahi hai.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
