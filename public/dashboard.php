<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_login();

$history = query(
    $pdo,
    'SELECT points, type, created_at FROM points_ledger
    WHERE user_id = ? ORDER BY id DESC LIMIT 20',
    [$user['id']]
)->fetchAll();
$claims = query($pdo, 'SELECT r.name, c.points_spent, c.status, c.created_at FROM claims c
    JOIN rewards r ON r.id = c.reward_id WHERE c.user_id = ? ORDER BY c.id DESC', [$user['id']])->fetchAll();

$title = 'Namaste, ' . $user['name'];
require __DIR__ . '/../includes/header.php';
?>
<div class="card card-body mb-4">
    <div>Aapke points</div>
    <div class="stat-number"><?= balance($pdo, (int) $user['id']) ?></div>
</div>

<h2 class="h5">Points history</h2>
<div class="table-responsive">
    <table class="table table-bordered bg-white">
        <tr>
            <th>Date</th>
            <th>Type</th>
            <th>Points</th>
        </tr>
        <?php foreach ($history as $row): ?>
            <tr>
                <td><?= e($row['created_at']) ?></td>
                <td><?= e($row['type']) ?></td>
                <td><?= e($row['points']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<h2 class="h5">Mere claims</h2>
<div class="table-responsive">
    <table class="table table-bordered bg-white">
        <tr>
            <th>Date</th>
            <th>Reward</th>
            <th>Points</th>
            <th>Status</th>
        </tr>
        <?php foreach ($claims as $row): ?>
            <tr>
                <td><?= e($row['created_at']) ?></td>
                <td><?= e($row['name']) ?></td>
                <td><?= e($row['points_spent']) ?></td>
                <td><?= e($row['status']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>