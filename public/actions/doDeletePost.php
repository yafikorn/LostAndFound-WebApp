<?php
require_once __DIR__ . '/../../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/index.php');
    exit();
}

$authUser = requireLogin();
$userId = (int) $authUser['id'];

$postId = toPositiveInt($_POST['post-id'] ?? '');

if ($postId === false) {
    showErrorPage(400, 'Postingan tidak valid.');
}

$statement = $pdo->prepare('UPDATE posts SET deleted_at = NOW(), deleted_by = :deleted_by WHERE id = :id AND user_id = :user_id AND deleted_at IS NULL');
$statement->execute(['deleted_by' => $userId, 'id' => $postId, 'user_id' => $userId]);

if ($statement->rowCount() === 0) {
    if (findActivePost($postId) !== null) {
        writeActivityLog('security.idor_blocked', 'delete post_id=' . $postId);
        showErrorPage(403, 'Kamu hanya bisa menghapus postingan milikmu sendiri.');
    }
    showErrorPage(404, 'Postingan tidak ditemukan atau sudah dihapus.');
}

writeActivityLog('post.delete', 'post_id=' . $postId);

$_SESSION['success_message'] = 'Postingan sudah dihapus.';
header('Location: ' . BASE_URL . '/profile.php?u=' . urlencode($authUser['username']));
exit();
