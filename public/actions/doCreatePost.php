<?php
require_once __DIR__ . '/../../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/create_post.php');
    exit();
}

$authUser = requireLogin();
$userId = (int) $authUser['id'];

enforceRateLimit('post_create', 'user:' . $userId, 10, 3600);

$validation = validatePostForm($_POST);
$postData = $validation['data'];
$errorMessage = $validation['error'];
$imageName = null;

if ($errorMessage === null) {
    $uploadResult = processImageUpload($_FILES['post-photo'] ?? null);
    $errorMessage = $uploadResult['error'];
    $imageName = $uploadResult['name'];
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
    ];
    header('Location: ' . BASE_URL . '/create_post.php');
    exit();
}

try {
    $statement = $pdo->prepare(
        'INSERT INTO posts (user_id, type, title, description, category, location, event_date, secret_detail, image_name)
         VALUES (:user_id, :type, :title, :description, :category, :location, :event_date, :secret_detail, :image_name)'
    );
    $statement->execute([
        'user_id' => $userId,
        'type' => $postData['type'],
        'title' => $postData['title'],
        'description' => $postData['description'],
        'category' => $postData['category'],
        'location' => $postData['location'],
        'event_date' => $postData['event_date'],
        'secret_detail' => $postData['secret_detail'],
        'image_name' => $imageName,
    ]);
} catch (PDOException $e) {
    deleteStoredImage($imageName);
    throw $e;
}

$postId = (int) $pdo->lastInsertId();
writeActivityLog('post.create', 'post_id=' . $postId);

$_SESSION['success_message'] = 'Postingan berhasil dibuat.';
header('Location: ' . BASE_URL . '/post.php?id=' . $postId);
exit();
