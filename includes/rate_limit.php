<?php
function isRateLimited($action, $key, $maxAttempts, $windowSeconds)
{
    global $pdo;

    $statement = $pdo->prepare('SELECT COUNT(*) FROM rate_limits WHERE action = :action AND key_hash = :key_hash AND created_at > DATE_SUB(NOW(), INTERVAL :window_seconds SECOND)');
    $statement->bindValue(':action', $action);
    $statement->bindValue(':key_hash', hash('sha256', $key));
    $statement->bindValue(':window_seconds', $windowSeconds, PDO::PARAM_INT);
    $statement->execute();

    return (int) $statement->fetchColumn() >= $maxAttempts;
}

function addRateLimitHit($action, $key)
{
    global $pdo;

    $statement = $pdo->prepare('INSERT INTO rate_limits (action, key_hash) VALUES (:action, :key_hash)');
    $statement->execute(['action' => $action, 'key_hash' => hash('sha256', $key)]);

    if (random_int(1, 50) === 1) {
        $pdo->exec('DELETE FROM rate_limits WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    }
}

function clearRateLimit($action, $key)
{
    global $pdo;

    $statement = $pdo->prepare('DELETE FROM rate_limits WHERE action = :action AND key_hash = :key_hash');
    $statement->execute(['action' => $action, 'key_hash' => hash('sha256', $key)]);
}

function enforceRateLimit($action, $key, $maxAttempts, $windowSeconds)
{
    if (isRateLimited($action, $key, $maxAttempts, $windowSeconds)) {
        writeActivityLog('security.rate_limited', 'action=' . $action);
        showErrorPage(429, 'Kamu melakukan aksi ini terlalu sering. Tunggu beberapa menit lalu coba lagi.');
    }

    addRateLimitHit($action, $key);
}
