<?php
require_once __DIR__ . '/../../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/register.php');
    exit();
}

enforceRateLimit('register', 'ip:' . getClientIp(), 10, 3600);

$userName = $_POST['user-name'] ?? '';
$displayName = $_POST['display-name'] ?? '';
$userEmail = $_POST['user-email'] ?? '';
$userPassword = $_POST['user-password'] ?? '';
$confirmPassword = $_POST['confirm-password'] ?? '';

$errorMessage = null;

if (!is_string($userName) || !is_string($displayName) || !is_string($userEmail) || !is_string($userPassword) || !is_string($confirmPassword)) {
    $errorMessage = 'Format input tidak valid.';
}

if ($errorMessage === null) {
    $username = trim($userName);
    $name = trim($displayName);
    $email = strtolower(trim($userEmail));
    $password = $userPassword;

    if (preg_match('/^[A-Za-z0-9_]{3,30}$/', $username) !== 1) {
        $errorMessage = 'Username harus 3-30 karakter dan hanya berisi huruf, angka, atau underscore.';
    } elseif (!isValidText($name, 2, 50)) {
        $errorMessage = 'Nama tampilan harus 2 sampai 50 karakter.';
    } elseif (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Masukkan alamat email yang valid.';
    }
}

if ($errorMessage === null) {
    $errorMessage = checkPasswordPolicy($password, $username);
}

if ($errorMessage === null && !hash_equals($password, $confirmPassword)) {
    $errorMessage = 'Konfirmasi password tidak sama.';
}

if ($errorMessage === null) {
    $statement = $pdo->prepare('SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1');
    $statement->execute(['username' => $username, 'email' => $email]);

    if ($statement->fetch()) {
        $errorMessage = 'Username atau email sudah terdaftar.';
    }
}

if ($errorMessage !== null) {
    $_SESSION['error_message'] = $errorMessage;
    $_SESSION['old_input'] = [
        'user-name' => is_string($userName) ? $userName : '',
        'display-name' => is_string($displayName) ? $displayName : '',
        'user-email' => is_string($userEmail) ? $userEmail : '',
    ];
    header('Location: ' . BASE_URL . '/register.php');
    exit();
}

try {
    $statement = $pdo->prepare('INSERT INTO users (username, email, password_hash, display_name) VALUES (:username, :email, :password_hash, :display_name)');
    $statement->execute([
        'username' => $username,
        'email' => $email,
        'password_hash' => hashPassword($password),
        'display_name' => $name,
    ]);
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? null) !== 1062) {
        throw $e;
    }
    $_SESSION['error_message'] = 'Username atau email sudah terdaftar.';
    header('Location: ' . BASE_URL . '/register.php');
    exit();
}

$newUser = ['id' => (int) $pdo->lastInsertId(), 'session_version' => 1];
loginUser($newUser);
writeActivityLog('auth.register', 'username=' . $username, $newUser['id']);

$_SESSION['success_message'] = 'Akun berhasil dibuat. Selamat datang!';
header('Location: ' . BASE_URL . '/index.php');
exit();
