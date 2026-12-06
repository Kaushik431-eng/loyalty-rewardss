<?php
require __DIR__ . '/../../includes/bootstrap.php';
$user = require_admin();

$count = fn(string $sql) => (int) query($pdo, $sql)->fetchColumn();
$stats = [
    'Customers'       => $count("SELECT COUNT(*) FROM users WHERE role = 'customer'"),
    'Total codes'     => $count('SELECT COUNT(*) FROM codes'),
    'Redeemed codes'  => $count("SELECT COUNT(*) FROM codes WHERE status = 'redeemed'"),
    'Points issued'   => $count("SELECT COALESCE(SUM(points),0) FROM points_ledger WHERE type = 'earn'"),
    'Points not used' => $count('SELECT COALESCE(SUM(points),0) FROM points_ledger'),
    'Pending claims'  => $count("SELECT COUNT(*) FROM claims WHERE status = 'pending'"),
];
$byProduct = query($pdo, "SELECT p.name, COUNT(c.id) AS total,
    SUM(CASE WHEN c.status = 'redeemed' THEN 1 ELSE 0 END) AS used
    FROM products p
    JOIN batches b ON b.product_id = p.id
    JOIN codes c ON c.batch_id = b.id
    GROUP BY p.id, p.name")->fetchAll();

$title = 'Owner Dashboard';
$root = '../';
require __DIR__ . '/../../includes/header.php';
?>
<div class="row g-3 mb-4">
<?php foreach ($stats as $label => $value): ?>
    <div class="col-6 col-md-4">
        <div class="card card-body"><div><?= e($label) ?></div><div class="stat-number"><?= $value ?></div></div>
    </div>
<?php endforeach; ?>
</div>
<h2 class="h5">Product wise redemption</h2>
<table class="table table-bordered bg-white">
    <tr><th>Product</th><th>Codes</th><th>Redeemed</th></tr>
    <?php foreach ($byProduct as $row): ?>
        <tr><td><?= e($row['name']) ?></td><td><?= e($row['total']) ?></td><td><?= e($row['used']) ?></td></tr>
    <?php endforeach; ?>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
