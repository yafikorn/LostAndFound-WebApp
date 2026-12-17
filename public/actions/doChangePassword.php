<?php
require_once __DIR__ . '/../../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/change_password.php');
    exit();
}

$authUser = requireLogin();
$userId = (int) $authUser['id'];

if (isRateLimited('password_change_fail', 'user:' . $userId, 5, 900)) {
    writeActivityLog('security.rate_limited', 'action=password_change');
    showErrorPage(429, 'Terlalu banyak percobaan. Tunggu 15 menit lalu coba lagi.');
}

$currentPassword = $_POST['current-password'] ?? '';
$newPassword = $_POST['new-password'] ?? '';
$confirmNewPassword = $_POST['confirm-new-password'] ?? '';

$errorMessage = null;

if (!is_string($currentPassword) || !is_string($newPassword) || !is_string($confirmNewPassword)) {
    $errorMessage = 'Format input tidak valid.';
}

if ($errorMessage === null) {
    $statement = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $userId]);
    $currentHash = $statement->fetchColumn();

    if (!password_verify($currentPassword, $currentHash)) {
        addRateLimitHit('password_change_fail', 'user:' . $userId);
        writeActivityLog('auth.password_change_failed');
        $errorMessage = 'Password saat ini salah.';
    }
}

if ($errorMessage === null) {
    $errorMessage = checkPasswordPolicy($newPassword, $authUser['username']);
}

if ($errorMessage === null && password_verify($newPassword, $currentHash)) {
    $errorMessage = 'Password baru harus berbeda dari password lama.';
}

if ($errorMessage === null && !hash_equals($newPassword, $confirmNewPassword)) {
    $errorMessage = 'Konfirmasi password baru tidak sama.';
}

if ($errorMessage !== null) {
    $_SESSION['error_message'] = $errorMessage;
    header('Location: ' . BASE_URL . '/change_password.php');
    exit();
}

$statement = $pdo->prepare('UPDATE users SET password_hash = :password_hash, session_version = session_version + 1 WHERE id = :id');
$statement->execute(['password_hash' => hashPassword($newPassword), 'id' => $userId]);

$statement = $pdo->prepare('SELECT id, session_version FROM users WHERE id = :id LIMIT 1');
$statement->execute(['id' => $userId]);
loginUser($statement->fetch());

writeActivityLog('auth.password_changed');

$_SESSION['success_message'] = 'Password berhasil diganti. Sesi di perangkat lain sudah dikeluarkan.';
header('Location: ' . BASE_URL . '/profile.php?u=' . urlencode($authUser['username']));
exit();
