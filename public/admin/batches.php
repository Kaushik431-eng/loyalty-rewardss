<?php
require __DIR__ . '/../../includes/bootstrap.php';
$user = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'create') {
        $productId = (int) post('product_id');
        $batchNo = post('batch_no');
        $quantity = (int) post('quantity');

        if (!preg_match('/^[A-Za-z0-9_-]{1,50}$/', $batchNo) || $quantity < 1 || $quantity > 5000) {
            flash('Batch no (letters, numbers, - _) aur quantity 1 se 5000 dein.', 'danger');
        } elseif (query($pdo, 'SELECT id FROM batches WHERE batch_no = ?', [$batchNo])->fetch()) {
            flash('Yeh batch number pehle se hai.', 'danger');
        } elseif (!query($pdo, 'SELECT id FROM products WHERE id = ?', [$productId])->fetch()) {
            flash('Product select karein.', 'danger');
        } else {
            $codes = create_batch($pdo, $productId, $batchNo, $quantity, $env['CODE_SECRET']);
            // Plain codes sirf isi download mein milte hain
            header('Content-Type: text/csv');
            header("Content-Disposition: attachment; filename=\"codes_$batchNo.csv\"");
            echo "batch_no,code\n";
            foreach ($codes as $code) {
                echo "$batchNo,$code\n";
            }
            exit;
        }
    } elseif (in_array(post('action'), ['active', 'blocked'], true)) {
        query($pdo, 'UPDATE batches SET status = ? WHERE id = ?', [post('action'), (int) post('batch_id')]);
        flash('Batch status badal diya.', 'success');
    }
    redirect('batches.php');
}

$products = query($pdo, 'SELECT * FROM products ORDER BY name')->fetchAll();
$batches = query($pdo, "SELECT b.id, b.batch_no, b.status, p.name,
    COUNT(c.id) AS total, SUM(CASE WHEN c.status = 'redeemed' THEN 1 ELSE 0 END) AS used
    FROM batches b
    JOIN products p ON p.id = b.product_id
    LEFT JOIN codes c ON c.batch_id = b.id
    GROUP BY b.id, b.batch_no, b.status, p.name ORDER BY b.id DESC")->fetchAll();

$title = 'Batches and Codes';
$root = '../';
require __DIR__ . '/../../includes/header.php';
?>
<form method="POST" class="card card-body mb-4">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <div class="row g-2">
        <div class="col-md-4"><select class="form-select" name="product_id" required>
            <option value="">Product select karein</option>
            <?php foreach ($products as $p): ?><option value="<?= e($p['id']) ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="col-md-3"><input class="form-control" name="batch_no" placeholder="Batch no" required></div>
        <div class="col-md-2"><input class="form-control" type="number" name="quantity" min="1" max="5000" placeholder="Quantity" required></div>
        <div class="col-md-3"><button class="btn btn-primary w-100">Generate and download CSV</button></div>
    </div>
    <small class="text-muted mt-2">CSV sirf ek baar milti hai. Download ke baad page refresh karein.</small>
</form>

<div class="table-responsive">
<table class="table table-bordered bg-white">
    <tr><th>Batch</th><th>Product</th><th>Redeemed</th><th>Status</th><th>Action</th></tr>
    <?php foreach ($batches as $b): ?>
        <tr>
            <td><?= e($b['batch_no']) ?></td><td><?= e($b['name']) ?></td>
            <td><?= e($b['used']) ?> / <?= e($b['total']) ?></td><td><?= e($b['status']) ?></td>
            <td>
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="batch_id" value="<?= e($b['id']) ?>">
                    <?php if ($b['status'] !== 'active'): ?>
                        <button class="btn btn-sm btn-success" name="action" value="active">Activate</button>
                    <?php endif; ?>
                    <?php if ($b['status'] !== 'blocked'): ?>
                        <button class="btn btn-sm btn-danger" name="action" value="blocked" data-confirm="Batch block karna hai?">Block</button>
                    <?php endif; ?>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
