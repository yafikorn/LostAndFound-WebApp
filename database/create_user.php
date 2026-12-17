<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$options = getopt('', ['username:', 'email:', 'name:', 'role::']);
$username = $options['username'] ?? '';
$email = strtolower($options['email'] ?? '');
$displayName = $options['name'] ?? $username;
$role = $options['role'] ?? 'user';

if (!is_string($username) || preg_match('/^[A-Za-z0-9_]{3,30}$/', $username) !== 1) {
    fwrite(STDERR, "Username must be 3-30 characters: letters, numbers, or underscore.\n");
    exit(1);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Invalid email address.\n");
    exit(1);
}

if (!in_array($role, ['user', 'admin'], true)) {
    fwrite(STDERR, "Role must be user or admin.\n");
    exit(1);
}

fwrite(STDOUT, 'Password: ');
$password = rtrim((string) fgets(STDIN), "\r\n");
$passwordError = checkPasswordPolicy($password, $username);

if ($passwordError !== null) {
    fwrite(STDERR, $passwordError . "\n");
    exit(1);
}

try {
    $statement = $pdo->prepare('INSERT INTO users (username, email, password_hash, display_name, role) VALUES (:username, :email, :password_hash, :display_name, :role)');
    $statement->execute([
        'username' => $username,
        'email' => $email,
        'password_hash' => hashPassword($password),
        'display_name' => mb_substr($displayName, 0, 50),
        'role' => $role,
    ]);
} catch (PDOException $e) {
    fwrite(STDERR, ($e->errorInfo[1] ?? null) === 1062 ? "Username or email is already taken.\n" : "Could not create the account.\n");
    exit(1);
}

fwrite(STDOUT, "\nAccount {$username} ({$role}) created.\n");
