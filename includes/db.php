<?php
$dsn = 'mysql:host=' . ($config['DB_HOST'] ?? '127.0.0.1')
    . ';port=' . (int) ($config['DB_PORT'] ?? 3306)
    . ';dbname=' . ($config['DB_NAME'] ?? 'lostfound')
    . ';charset=utf8mb4';

try {
    $pdo = new PDO($dsn, $config['DB_USER'] ?? '', $config['DB_PASS'] ?? '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Database connection failed.');
}
