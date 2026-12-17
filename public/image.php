<?php
require_once __DIR__ . '/../includes/init.php';

$authUser = requireLogin();

$postId = toPositiveInt($_GET['id'] ?? '');

if ($postId === false) {
    showErrorPage(404, 'Foto tidak ditemukan.');
}

$statement = $pdo->prepare('SELECT image_name, deleted_at FROM posts WHERE id = :id LIMIT 1');
$statement->execute(['id' => $postId]);
$post = $statement->fetch();

if (!$post || $post['image_name'] === null || ($post['deleted_at'] !== null && !isAdmin($authUser))) {
    showErrorPage(404, 'Foto tidak ditemukan.');
}

$imagePath = PROJECT_ROOT . '/storage/uploads/' . $post['image_name'];

if (!isValidImageName($post['image_name']) || !is_file($imagePath)) {
    showErrorPage(404, 'Foto tidak ditemukan.');
}

session_write_close();

header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($imagePath));
header('Content-Disposition: inline; filename="foto-' . $postId . '.jpg"');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cache-Control: private, max-age=600');
readfile($imagePath);
exit();
