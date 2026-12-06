<?php
require __DIR__ . '/../../includes/bootstrap.php';
$user = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = post('name');
    $points = (int) post('points');
    $id = (int) post('id');

    if ($name === '' || $points < 1) {
        flash('Naam aur points (1 ya zyada) dein.', 'danger');
    } elseif ($id) {
        query($pdo, 'UPDATE products SET name = ?, points = ? WHERE id = ?', [$name, $points, $id]);
        flash('Product update ho gaya.', 'success');
    } else {
        query($pdo, 'INSERT INTO products (name, points) VALUES (?,?)', [$name, $points]);
        flash('Product add ho gaya.', 'success');
    }
    redirect('products.php');
}
$products = query($pdo, 'SELECT * FROM products ORDER BY id')->fetchAll();

$title = 'Products';
$root = '../';
require __DIR__ . '/../../includes/header.php';
?>
<?php foreach (array_merge($products, [['id' => 0, 'name' => '', 'points' => '']]) as $p): ?>
    <form method="POST" class="row g-2 mb-2">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($p['id']) ?>">
        <div class="col-6"><input class="form-control" name="name" value="<?= e($p['name']) ?>" placeholder="Naya product" required></div>
        <div class="col-3"><input class="form-control" type="number" min="1" name="points" value="<?= e($p['points']) ?>" placeholder="Points" required></div>
        <div class="col-3"><button class="btn btn-primary w-100"><?= $p['id'] ? 'Save' : 'Add' ?></button></div>
    </form>
<?php endforeach; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
