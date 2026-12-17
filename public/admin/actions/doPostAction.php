<?php
require_once __DIR__ . '/../../../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/posts.php');
    exit();
}

$authUser = requireAdmin();
$adminId = (int) $authUser['id'];

$postId = toPositiveInt($_POST['post-id'] ?? '');
$adminAction = $_POST['admin-action'] ?? '';
$returnTo = $_POST['return-to'] ?? '';

if ($postId === false || !in_array($adminAction, ['delete', 'restore'], true)) {
    showErrorPage(400, 'Permintaan tidak valid.');
}

if ($adminAction === 'delete') {
    $statement = $pdo->prepare('UPDATE posts SET deleted_at = NOW(), deleted_by = :deleted_by WHERE id = :id AND deleted_at IS NULL');
    $statement->execute(['deleted_by' => $adminId, 'id' => $postId]);
} else {
    $statement = $pdo->prepare('UPDATE posts SET deleted_at = NULL, deleted_by = NULL WHERE id = :id AND deleted_at IS NOT NULL');
    $statement->execute(['id' => $postId]);
}

if ($statement->rowCount() === 0) {
    $_SESSION['error_message'] = 'Tidak ada perubahan. Postingan mungkin sudah dalam status itu.';
} else {
    writeActivityLog('admin.post_' . $adminAction, 'post_id=' . $postId);
    $_SESSION['success_message'] = $adminAction === 'delete' ? 'Postingan dihapus.' : 'Postingan dipulihkan.';
}

if ($returnTo === 'list') {
    header('Location: ' . BASE_URL . '/admin/posts.php');
} else {
    header('Location: ' . BASE_URL . '/post.php?id=' . $postId);
}
exit();
