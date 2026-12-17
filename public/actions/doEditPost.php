<?php
require_once __DIR__ . '/../../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/index.php');
    exit();
}

$authUser = requireLogin();
$userId = (int) $authUser['id'];

$postId = toPositiveInt($_GET['id'] ?? '');

if ($postId === false) {
    showErrorPage(404, 'Postingan tidak ditemukan.');
}

$post = findActivePost($postId);

if ($post === null) {
    showErrorPage(404, 'Postingan tidak ditemukan atau sudah dihapus.');
}

if ((int) $post['user_id'] !== $userId) {
    writeActivityLog('security.idor_blocked', 'edit post_id=' . $postId);
    showErrorPage(403, 'Kamu hanya bisa mengedit postingan milikmu sendiri.');
}

$validation = validatePostForm($_POST);
$postData = $validation['data'];
$errorMessage = $validation['error'];

$postStatus = $_POST['post-status'] ?? $post['status'];
$postStatus = is_string($postStatus) && array_key_exists($postStatus, POST_STATUSES) ? $postStatus : $post['status'];
$removePhoto = ($_POST['remove-photo'] ?? '') === '1';
$newImageName = null;

if ($errorMessage === null) {
    $uploadResult = processImageUpload($_FILES['post-photo'] ?? null);
    $errorMessage = $uploadResult['error'];
    $newImageName = $uploadResult['name'];
}

if ($errorMessage !== null) {
    $_SESSION['error_message'] = $errorMessage;
    $_SESSION['old_input'] = [
        'post-type' => $postData['type'],
        'post-title' => $postData['title'],
        'post-category' => $postData['category'],
        'post-location' => $postData['location'],
        'post-date' => $postData['event_date'],
        'post-description' => $postData['description'],
        'secret-detail' => $postData['secret_detail'],
        'post-status' => $postStatus,
    ];
    header('Location: ' . BASE_URL . '/edit_post.php?id=' . $postId);
    exit();
}

$imageName = $post['image_name'];

if ($newImageName !== null) {
    $imageName = $newImageName;
} elseif ($removePhoto) {
    $imageName = null;
}

$statement = $pdo->prepare(
    'UPDATE posts
        SET type = :type, title = :title, description = :description, category = :category, location = :location,
            event_date = :event_date, secret_detail = :secret_detail, image_name = :image_name, status = :status
      WHERE id = :id AND user_id = :user_id AND deleted_at IS NULL'
);
$statement->execute([
    'type' => $postData['type'],
    'title' => $postData['title'],
    'description' => $postData['description'],
    'category' => $postData['category'],
    'location' => $postData['location'],
    'event_date' => $postData['event_date'],
    'secret_detail' => $postData['secret_detail'],
    'image_name' => $imageName,
    'status' => $postStatus,
    'id' => $postId,
    'user_id' => $userId,
]);

if ($imageName !== $post['image_name']) {
    deleteStoredImage($post['image_name']);
}

writeActivityLog('post.update', 'post_id=' . $postId);

$_SESSION['success_message'] = 'Postingan berhasil diperbarui.';
header('Location: ' . BASE_URL . '/post.php?id=' . $postId);
exit();
