<?php
require_once __DIR__ . '/../../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}

$userName = $_POST['user-name'] ?? '';
$userPassword = $_POST['user-password'] ?? '';

$genericErrorMessage = 'Username atau password salah.';

if (!is_string($userName) || !is_string($userPassword) || !mb_check_encoding($userName, 'UTF-8')) {
    $_SESSION['error_message'] = $genericErrorMessage;
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}

$usernameInput = mb_substr(trim($userName), 0, 30);
$usernameKey = mb_strtolower($usernameInput);
$passwordInput = $userPassword;
$ipAddress = getClientIp();

if ($usernameInput === '' || $passwordInput === '') {
    $_SESSION['error_message'] = 'Username dan password wajib diisi.';
    $_SESSION['old_input'] = ['user-name' => $usernameInput];
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}

if (isLoginThrottled($usernameKey, $ipAddress)) {
    writeActivityLog('auth.login_throttled', 'username=' . $usernameInput);
    $_SESSION['error_message'] = 'Terlalu banyak percobaan login gagal. Coba lagi dalam 15 menit.';
    $_SESSION['old_input'] = ['user-name' => $usernameInput];
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}

$statement = $pdo->prepare('SELECT id, username, password_hash, is_active, session_version FROM users WHERE username = :username LIMIT 1');
$statement->execute(['username' => $usernameInput]);
$userFound = $statement->fetch();

if ($userFound) {
    $passwordValid = password_verify($passwordInput, $userFound['password_hash']);
} else {
    password_verify($passwordInput, DUMMY_PASSWORD_HASH);
    $passwordValid = false;
}

if (!$passwordValid) {
    recordFailedLogin($usernameKey, $ipAddress);
    writeActivityLog('auth.login_failed', 'username=' . $usernameInput);
    $_SESSION['error_message'] = $genericErrorMessage;
    $_SESSION['old_input'] = ['user-name' => $usernameInput];
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}

if ((int) $userFound['is_active'] !== 1) {
    writeActivityLog('auth.login_blocked', 'inactive account', (int) $userFound['id']);
    $_SESSION['error_message'] = 'Akun ini sedang dinonaktifkan oleh admin.';
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}

if (password_needs_rehash($userFound['password_hash'], PASSWORD_DEFAULT, PASSWORD_HASH_OPTIONS)) {
    $statement = $pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
    $statement->execute(['password_hash' => hashPassword($passwordInput), 'id' => $userFound['id']]);
}

clearFailedLogin($usernameKey, $ipAddress);
loginUser($userFound);
writeActivityLog('auth.login_success', '', (int) $userFound['id']);

$_SESSION['success_message'] = 'Selamat datang kembali!';
header('Location: ' . BASE_URL . '/index.php');
exit();
