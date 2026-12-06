<?php
// Business logic. Har function ko $pdo milta hai, isliye tests mein bhi chalta hai.

const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
const CODE_LENGTH = 12;
const WINDOW_SECONDS = 900;   // 15 minute
const USER_FAIL_LIMIT = 5;
const IP_FAIL_LIMIT = 20;

function now(): string
{
    return date('Y-m-d H:i:s');
}

function query(PDO $pdo, string $sql, array $params = []): PDOStatement
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function register_user(PDO $pdo, string $name, string $mobile, string $password, string $role = 'customer'): ?string
{
    $name = trim($name);
    if ($name === '' || strlen($name) > 100) {
        return 'Naam sahi likhein.';
    }
    if (!preg_match('/^[6-9][0-9]{9}$/', $mobile)) {
        return 'Mobile number 10 digit ka hona chahiye.';
    }
    if (strlen($password) < 8) {
        return 'Password kam se kam 8 characters ka ho.';
    }
    if (query($pdo, 'SELECT id FROM users WHERE mobile = ?', [$mobile])->fetch()) {
        return 'Yeh mobile number pehle se registered hai.';
    }
    query($pdo, 'INSERT INTO users (name, mobile, password_hash, role, created_at) VALUES (?,?,?,?,?)',
        [$name, $mobile, password_hash($password, PASSWORD_DEFAULT), $role, now()]);
    return null;
}

function log_attempt(PDO $pdo, ?int $userId, string $ip, string $action, string $result): void
{
    query($pdo, 'INSERT INTO attempt_logs (user_id, ip, action, result, created_at) VALUES (?,?,?,?,?)',
        [$userId, $ip, $action, $result, now()]);
}

function too_many_attempts(PDO $pdo, ?int $userId, string $ip, string $action): bool
{
    $since = date('Y-m-d H:i:s', time() - WINDOW_SECONDS);
    $sql = "SELECT COUNT(*) FROM attempt_logs WHERE action = ? AND result = 'fail' AND created_at > ? AND ";

    if ($userId !== null
        && query($pdo, $sql . 'user_id = ?', [$action, $since, $userId])->fetchColumn() >= USER_FAIL_LIMIT) {
        return true;
    }
    return query($pdo, $sql . 'ip = ?', [$action, $since, $ip])->fetchColumn() >= IP_FAIL_LIMIT;
}

function login_user(PDO $pdo, string $mobile, string $password, string $ip): array
{
    $user = query($pdo, 'SELECT * FROM users WHERE mobile = ?', [$mobile])->fetch() ?: null;
    $userId = $user ? (int) $user['id'] : null;

    if (too_many_attempts($pdo, $userId, $ip, 'login')) {
        return [null, 'Bahut galat attempts. 15 minute baad try karein.'];
    }
    if (!$user || !password_verify($password, $user['password_hash']) || $user['status'] !== 'active') {
        log_attempt($pdo, $userId, $ip, 'login', 'fail');
        return [null, 'Mobile ya password galat hai, ya account blocked hai.'];
    }
    log_attempt($pdo, $userId, $ip, 'login', 'success');
    return [$user, null];
}

function normalize_code(string $code): string
{
    return strtoupper(preg_replace('/[\s-]+/', '', $code));
}

function hash_code(string $code, string $secret): string
{
    return hash_hmac('sha256', normalize_code($code), $secret);
}

function random_code(): string
{
    $code = '';
    for ($i = 0; $i < CODE_LENGTH; $i++) {
        $code .= CODE_ALPHABET[random_int(0, strlen(CODE_ALPHABET) - 1)];
    }
    return $code;
}

// Naya batch banata hai aur plain codes return karta hai. DB mein sirf hash jata hai.
function create_batch(PDO $pdo, int $productId, string $batchNo, int $quantity, string $secret): array
{
    $pdo->beginTransaction();
    try {
        query($pdo, "INSERT INTO batches (product_id, batch_no, status, created_at) VALUES (?,?,'inactive',?)",
            [$productId, $batchNo, now()]);
        $batchId = (int) $pdo->lastInsertId();

        $insert = $pdo->prepare('INSERT INTO codes (batch_id, code_hash) VALUES (?,?)');
        $codes = [];
        for ($i = 0; $i < $quantity; $i++) {
            $code = random_code();
            $insert->execute([$batchId, hash_code($code, $secret)]);
            $codes[] = $code;
        }
        $pdo->commit();
        return $codes;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function redeem_code(PDO $pdo, int $userId, string $code, string $ip, string $secret): array
{
    if (too_many_attempts($pdo, $userId, $ip, 'redeem')) {
        log_attempt($pdo, $userId, $ip, 'redeem', 'blocked');
        return [false, 'Bahut galat attempts. 15 minute baad try karein.'];
    }
    $hash = hash_code($code, $secret);

    $pdo->beginTransaction();
    try {
        // Ek hi query check bhi karti hai aur update bhi, isliye code do baar use nahi hota
        $updated = query($pdo, "UPDATE codes SET status = 'redeemed', redeemed_by = ?, redeemed_at = ?
            WHERE code_hash = ? AND status = 'unused'
            AND batch_id IN (SELECT id FROM batches WHERE status = 'active')",
            [$userId, now(), $hash])->rowCount();

        if ($updated !== 1) {
            $pdo->rollBack();
            log_attempt($pdo, $userId, $ip, 'redeem', 'fail');
            return [false, 'Code invalid hai, active nahi hai, ya use ho chuka hai.'];
        }

        $row = query($pdo, 'SELECT c.id, p.points FROM codes c
            JOIN batches b ON b.id = c.batch_id
            JOIN products p ON p.id = b.product_id
            WHERE c.code_hash = ?', [$hash])->fetch();

        query($pdo, "INSERT INTO points_ledger (user_id, code_id, points, type, created_at) VALUES (?,?,?,'earn',?)",
            [$userId, $row['id'], $row['points'], now()]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    log_attempt($pdo, $userId, $ip, 'redeem', 'success');
    return [true, "{$row['points']} points add ho gaye!"];
}

function balance(PDO $pdo, int $userId): int
{
    return (int) query($pdo, 'SELECT COALESCE(SUM(points), 0) FROM points_ledger WHERE user_id = ?', [$userId])
        ->fetchColumn();
}

function claim_reward(PDO $pdo, int $userId, int $rewardId): array
{
    $pdo->beginTransaction();
    try {
        // User row lock: ek user ki do claim request ek saath balance kharch nahi kar sakti
        query($pdo, 'UPDATE users SET lock_version = lock_version + 1 WHERE id = ?', [$userId]);

        $reward = query($pdo, 'SELECT * FROM rewards WHERE id = ? AND active = 1', [$rewardId])->fetch();
        if (!$reward) {
            $pdo->rollBack();
            return [false, 'Reward available nahi hai.'];
        }
        if (balance($pdo, $userId) < $reward['points_required']) {
            $pdo->rollBack();
            return [false, 'Points kam hain.'];
        }
        if (query($pdo, 'UPDATE rewards SET stock = stock - 1 WHERE id = ? AND stock > 0', [$rewardId])
            ->rowCount() !== 1) {
            $pdo->rollBack();
            return [false, 'Stock khatam hai.'];
        }
        query($pdo, "INSERT INTO claims (user_id, reward_id, points_spent, status, created_at)
            VALUES (?,?,?,'pending',?)", [$userId, $rewardId, $reward['points_required'], now()]);
        query($pdo, "INSERT INTO points_ledger (user_id, claim_id, points, type, created_at) VALUES (?,?,?,'spend',?)",
            [$userId, $pdo->lastInsertId(), -$reward['points_required'], now()]);
        $pdo->commit();
        return [true, 'Claim bhej diya gaya hai.'];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Allowed: pending -> approved/rejected, approved -> delivered/rejected
function update_claim(PDO $pdo, int $claimId, string $newStatus): bool
{
    $allowedFrom = [
        'approved'  => ['pending'],
        'delivered' => ['approved'],
        'rejected'  => ['pending', 'approved'],
    ];
    if (!isset($allowedFrom[$newStatus])) {
        return false;
    }
    $from = $allowedFrom[$newStatus];
    $marks = implode(',', array_fill(0, count($from), '?'));

    $pdo->beginTransaction();
    try {
        $changed = query($pdo, "UPDATE claims SET status = ? WHERE id = ? AND status IN ($marks)",
            array_merge([$newStatus, $claimId], $from))->rowCount();
        if ($changed !== 1) {
            $pdo->rollBack();
            return false;
        }
        if ($newStatus === 'rejected') {
            $claim = query($pdo, 'SELECT * FROM claims WHERE id = ?', [$claimId])->fetch();
            query($pdo, "INSERT INTO points_ledger (user_id, claim_id, points, type, created_at)
                VALUES (?,?,?,'refund',?)", [$claim['user_id'], $claimId, $claim['points_spent'], now()]);
            query($pdo, 'UPDATE rewards SET stock = stock + 1 WHERE id = ?', [$claim['reward_id']]);
        }
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
