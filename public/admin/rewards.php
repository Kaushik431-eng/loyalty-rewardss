<?php
require __DIR__ . '/../../includes/bootstrap.php';
$user = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) post('id');
    $name = post('name');
    $points = (int) post('points_required');
    $stock = (int) post('stock');
    $active = isset($_POST['active']) ? 1 : 0;

    if ($name === '' || $points < 1 || $stock < 0) {
        flash('Sahi naam, points aur stock dein.', 'danger');
    } elseif ($id) {
        query($pdo, 'UPDATE rewards SET name=?, points_required=?, stock=?, active=? WHERE id=?',
            [$name, $points, $stock, $active, $id]);
        flash('Reward update ho gaya.', 'success');
    } else {
        query($pdo, 'INSERT INTO rewards (name, points_required, stock, active) VALUES (?,?,?,?)',
            [$name, $points, $stock, $active]);
        flash('Reward add ho gaya.', 'success');
    }
    redirect('rewards.php');
}
$rewards = query($pdo, 'SELECT * FROM rewards ORDER BY id')->fetchAll();
$blank = ['id' => 0, 'name' => '', 'points_required' => '', 'stock' => '', 'active' => 1];

$title = 'Manage Rewards';
$root = '../';
require __DIR__ . '/../../includes/header.php';
?>
<?php foreach (array_merge($rewards, [$blank]) as $r): ?>
    <form method="POST" class="row g-2 mb-2 align-items-center">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($r['id']) ?>">
        <div class="col-md-4"><input class="form-control" name="name" value="<?= e($r['name']) ?>" placeholder="Naya reward" required></div>
        <div class="col-4 col-md-2"><input class="form-control" type="number" min="1" name="points_required" value="<?= e($r['points_required']) ?>" placeholder="Points" required></div>
        <div class="col-4 col-md-2"><input class="form-control" type="number" min="0" name="stock" value="<?= e($r['stock']) ?>" placeholder="Stock" required></div>
        <div class="col-4 col-md-2"><label><input type="checkbox" name="active" <?= $r['active'] ? 'checked' : '' ?>> Active</label></div>
        <div class="col-md-2"><button class="btn btn-primary w-100"><?= $r['id'] ? 'Save' : 'Add' ?></button></div>
    </form>
<?php endforeach; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
