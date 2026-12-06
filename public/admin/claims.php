<?php
require __DIR__ . '/../../includes/bootstrap.php';
$user = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ok = update_claim($pdo, (int) post('claim_id'), post('status'));
    flash($ok ? 'Claim update ho gaya.' : 'Yeh change allowed nahi hai.', $ok ? 'success' : 'danger');
    redirect('claims.php');
}
$claims = query($pdo, 'SELECT c.*, u.name AS customer, u.mobile, r.name AS reward FROM claims c
    JOIN users u ON u.id = c.user_id
    JOIN rewards r ON r.id = c.reward_id ORDER BY c.id DESC')->fetchAll();
$actions = ['pending' => ['approved', 'rejected'], 'approved' => ['delivered', 'rejected']];

$title = 'Reward Claims';
$root = '../';
require __DIR__ . '/../../includes/header.php';
?>
<div class="table-responsive">
<table class="table table-bordered bg-white">
    <tr><th>Date</th><th>Customer</th><th>Mobile</th><th>Reward</th><th>Points</th><th>Status</th><th>Action</th></tr>
    <?php foreach ($claims as $c): ?>
        <tr>
            <td><?= e($c['created_at']) ?></td><td><?= e($c['customer']) ?></td><td><?= e($c['mobile']) ?></td>
            <td><?= e($c['reward']) ?></td><td><?= e($c['points_spent']) ?></td><td><?= e($c['status']) ?></td>
            <td>
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="claim_id" value="<?= e($c['id']) ?>">
                    <?php foreach ($actions[$c['status']] ?? [] as $status): ?>
                        <button class="btn btn-sm btn-outline-primary" name="status" value="<?= $status ?>"
                            data-confirm="Status <?= $status ?> karna hai?"><?= ucfirst($status) ?></button>
                    <?php endforeach; ?>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
