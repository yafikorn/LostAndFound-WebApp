<?php
require_once __DIR__ . '/../../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/index.php');
    exit();
}

$authUser = requireLogin();
$userId = (int) $authUser['id'];

$postId = toPositiveInt($_POST['post-id'] ?? '');
$commentBody = cleanText($_POST['comment-body'] ?? '');

if ($postId === false || findActivePost($postId) === null) {
    showErrorPage(404, 'Postingan tidak ditemukan atau sudah dihapus.');
}

if (!isValidText($commentBody, 1, 1000, true)) {
    $_SESSION['error_message'] = 'Komentar harus 1 sampai 1000 karakter.';
    header('Location: ' . BASE_URL . '/post.php?id=' . $postId . '#komentar');
    exit();
}

enforceRateLimit('comment', 'user:' . $userId, 10, 300);

$statement = $pdo->prepare('INSERT INTO comments (post_id, user_id, body) VALUES (:post_id, :user_id, :body)');
$statement->execute(['post_id' => $postId, 'user_id' => $userId, 'body' => $commentBody]);

$_SESSION['success_message'] = 'Komentar terkirim.';
header('Location: ' . BASE_URL . '/post.php?id=' . $postId . '#komentar');
exit();
