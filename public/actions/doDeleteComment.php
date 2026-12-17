<?php
require_once __DIR__ . '/../../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/index.php');
    exit();
}

$authUser = requireLogin();
$userId = (int) $authUser['id'];

$commentId = toPositiveInt($_POST['comment-id'] ?? '');

if ($commentId === false) {
    showErrorPage(400, 'Komentar tidak valid.');
}

$statement = $pdo->prepare('SELECT id, post_id, user_id FROM comments WHERE id = :id AND deleted_at IS NULL LIMIT 1');
$statement->execute(['id' => $commentId]);
$comment = $statement->fetch();

if (!$comment) {
    showErrorPage(404, 'Komentar tidak ditemukan atau sudah dihapus.');
}

$isAuthor = (int) $comment['user_id'] === $userId;

if (!$isAuthor && !isAdmin($authUser)) {
    writeActivityLog('security.idor_blocked', 'delete comment_id=' . $commentId);
    showErrorPage(403, 'Kamu hanya bisa menghapus komentarmu sendiri.');
}

if ($isAuthor) {
    $statement = $pdo->prepare('UPDATE comments SET deleted_at = NOW(), deleted_by = :deleted_by WHERE id = :id AND user_id = :user_id AND deleted_at IS NULL');
    $statement->execute(['deleted_by' => $userId, 'id' => $commentId, 'user_id' => $userId]);
} else {
    $statement = $pdo->prepare('UPDATE comments SET deleted_at = NOW(), deleted_by = :deleted_by WHERE id = :id AND deleted_at IS NULL');
    $statement->execute(['deleted_by' => $userId, 'id' => $commentId]);
    writeActivityLog('admin.comment_delete', 'comment_id=' . $commentId);
}

$_SESSION['success_message'] = 'Komentar dihapus.';
header('Location: ' . BASE_URL . '/post.php?id=' . (int) $comment['post_id'] . '#komentar');
exit();
