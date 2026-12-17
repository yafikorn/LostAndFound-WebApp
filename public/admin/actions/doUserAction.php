<?php
require_once __DIR__ . '/../../../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit();
}

$authUser = requireAdmin();
$adminId = (int) $authUser['id'];

$targetUserId = toPositiveInt($_POST['target-user-id'] ?? '');
$adminAction = $_POST['admin-action'] ?? '';

if ($targetUserId === false || !in_array($adminAction, ['deactivate', 'activate', 'make_admin', 'make_user'], true)) {
    showErrorPage(400, 'Permintaan tidak valid.');
}

if ($targetUserId === $adminId) {
    showErrorPage(400, 'Kamu tidak bisa mengubah akunmu sendiri dari halaman ini.');
}

$statement = $pdo->prepare('SELECT id, username FROM users WHERE id = :id LIMIT 1');
$statement->execute(['id' => $targetUserId]);
$targetUser = $statement->fetch();

if (!$targetUser) {
    showErrorPage(404, 'Pengguna tidak ditemukan.');
}

if ($adminAction === 'deactivate') {
    $statement = $pdo->prepare('UPDATE users SET is_active = 0, session_version = session_version + 1 WHERE id = :id');
} elseif ($adminAction === 'activate') {
    $statement = $pdo->prepare('UPDATE users SET is_active = 1 WHERE id = :id');
} elseif ($adminAction === 'make_admin') {
    $statement = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = :id");
} else {
    $statement = $pdo->prepare("UPDATE users SET role = 'user' WHERE id = :id");
}
$statement->execute(['id' => $targetUserId]);

writeActivityLog('admin.user_' . $adminAction, 'target=' . $targetUser['username'] . ' (id ' . $targetUserId . ')');

$_SESSION['success_message'] = 'Perubahan untuk @' . $targetUser['username'] . ' disimpan.';
header('Location: ' . BASE_URL . '/admin/users.php');
exit();
