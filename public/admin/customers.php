<?php
require __DIR__ . '/../../includes/bootstrap.php';
$user = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (in_array(post('status'), ['active', 'blocked'], true)) {
        query($pdo, "UPDATE users SET status = ? WHERE id = ? AND role = 'customer'",
            [post('status'), (int) post('user_id')]);
        flash('Customer status badal diya.', 'success');
    }
    redirect('customers.php');
}
$customers = query($pdo, "SELECT u.id, u.name, u.mobile, u.status, COALESCE(SUM(l.points), 0) AS points
    FROM users u LEFT JOIN points_ledger l ON l.user_id = u.id
    WHERE u.role = 'customer'
    GROUP BY u.id, u.name, u.mobile, u.status ORDER BY u.id DESC")->fetchAll();

$title = 'Customers';
$root = '../';
require __DIR__ . '/../../includes/header.php';
?>
<div class="table-responsive">
<table class="table table-bordered bg-white">
    <tr><th>Name</th><th>Mobile</th><th>Points</th><th>Status</th><th>Action</th></tr>
    <?php foreach ($customers as $c): $next = $c['status'] === 'active' ? 'blocked' : 'active'; ?>
        <tr>
            <td><?= e($c['name']) ?></td><td><?= e($c['mobile']) ?></td>
            <td><?= e($c['points']) ?></td><td><?= e($c['status']) ?></td>
            <td>
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= e($c['id']) ?>">
                    <button class="btn btn-sm btn-outline-danger" name="status" value="<?= $next ?>"
                        data-confirm="Pakka?"><?= $next === 'blocked' ? 'Block' : 'Unblock' ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
