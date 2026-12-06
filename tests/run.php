<?php
// Run: php tests/run.php   (in-memory SQLite, asli database ko touch nahi karta)
date_default_timezone_set('Asia/Kolkata');
require __DIR__ . '/../includes/services.php';
require __DIR__ . '/helpers.php';

$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec(sqlite_schema());

$passed = 0;
$failed = 0;
function check(string $name, bool $condition): void
{
    global $passed, $failed;
    $condition ? $passed++ : $failed++;
    echo ($condition ? 'PASS  ' : 'FAIL  ') . $name . PHP_EOL;
}

$secret = 'test-secret';
register_user($pdo, 'Asha', '9000000001', 'password123');   // id 1
register_user($pdo, 'Ravi', '9000000002', 'password123');   // id 2
check('Duplicate mobile reject', register_user($pdo, 'X', '9000000001', 'password123') !== null);
check('Short password reject', register_user($pdo, 'X', '9000000003', '123') !== null);
check('Correct login', login_user($pdo, '9000000001', 'password123', '1.1.1.1')[0] !== null);
check('Wrong password reject', login_user($pdo, '9000000001', 'wrong', '1.1.1.1')[0] === null);

query($pdo, "INSERT INTO products (name, points) VALUES ('Soap box', 50)");
$codes = create_batch($pdo, 1, 'B1', 4, $secret);
check('4 unique codes of 12 chars', count(array_unique($codes)) === 4 && strlen($codes[0]) === 12);
check('Plain code is not stored',
    !query($pdo, 'SELECT id FROM codes WHERE code_hash = ?', [$codes[0]])->fetch());

check('Inactive batch code reject', !redeem_code($pdo, 1, $codes[0], '2.2.2.2', $secret)[0]);
query($pdo, "UPDATE batches SET status = 'active' WHERE id = 1");
check('Valid code adds points', redeem_code($pdo, 1, $codes[0], '2.2.2.2', $secret)[0] && balance($pdo, 1) === 50);
check('Same user cannot reuse', !redeem_code($pdo, 1, $codes[0], '2.2.2.2', $secret)[0]);
check('Other user cannot reuse', !redeem_code($pdo, 2, $codes[0], '3.3.3.3', $secret)[0] && balance($pdo, 2) === 0);
check('Lowercase with hyphen works',
    redeem_code($pdo, 1, strtolower(substr($codes[1], 0, 4) . '-' . substr($codes[1], 4)), '2.2.2.2', $secret)[0]);

for ($i = 0; $i < 5; $i++) {
    redeem_code($pdo, 2, 'WRONGCODE000', '3.3.3.3', $secret);
}
check('Blocked after 5 wrong attempts', !redeem_code($pdo, 2, $codes[2], '3.3.3.3', $secret)[0]);

query($pdo, "UPDATE batches SET status = 'blocked' WHERE id = 1");
check('Blocked batch code reject', !redeem_code($pdo, 1, $codes[3], '4.4.4.4', $secret)[0]);

query($pdo, "INSERT INTO rewards (name, points_required, stock) VALUES ('Mug', 60, 1)");
query($pdo, "INSERT INTO rewards (name, points_required, stock) VALUES ('Bag', 500, 5)");
check('Not enough points reject', !claim_reward($pdo, 1, 2)[0]);
check('Claim succeeds', claim_reward($pdo, 1, 1)[0] && balance($pdo, 1) === 40);
query($pdo, "INSERT INTO points_ledger (user_id, points, type, created_at) VALUES (1, 100, 'earn', ?)", [now()]);
check('Out of stock reject', !claim_reward($pdo, 1, 1)[0] && balance($pdo, 1) === 140);

check('Pending cannot jump to delivered', !update_claim($pdo, 1, 'delivered'));
check('Reject refunds points and stock', update_claim($pdo, 1, 'rejected') && balance($pdo, 1) === 200
    && (int) query($pdo, 'SELECT stock FROM rewards WHERE id = 1')->fetchColumn() === 1);
check('No double refund', !update_claim($pdo, 1, 'rejected') && balance($pdo, 1) === 200);

query($pdo, "UPDATE users SET status = 'blocked' WHERE id = 1");
check('Blocked customer cannot login', login_user($pdo, '9000000001', 'password123', '5.5.5.5')[0] === null);

echo PHP_EOL . "Passed: $passed, Failed: $failed" . PHP_EOL;
exit($failed ? 1 : 0);
