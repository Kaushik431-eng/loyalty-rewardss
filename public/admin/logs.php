<?php
require __DIR__ . '/../../includes/bootstrap.php';
$user = require_admin();

$logs = query($pdo, "SELECT a.*, u.mobile FROM attempt_logs a
    LEFT JOIN users u ON u.id = a.user_id
    WHERE a.result <> 'success' ORDER BY a.id DESC LIMIT 100")->fetchAll();

$title = 'Failed and Blocked Attempts';
$root = '../';
require __DIR__ . '/../../includes/header.php';
?>
<div class="table-responsive">
<table class="table table-bordered bg-white">
    <tr><th>Date</th><th>Mobile</th><th>IP</th><th>Action</th><th>Result</th></tr>
    <?php foreach ($logs as $log): ?>
        <tr><td><?= e($log['created_at']) ?></td><td><?= e($log['mobile'] ?? '-') ?></td>
            <td><?= e($log['ip']) ?></td><td><?= e($log['action']) ?></td><td><?= e($log['result']) ?></td></tr>
    <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
