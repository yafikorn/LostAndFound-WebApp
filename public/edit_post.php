<?php
require_once __DIR__ . '/../includes/init.php';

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

$oldInput = $_SESSION['old_input'] ?? [];
unset($_SESSION['old_input']);

$formValues = [
    'post-type' => $oldInput['post-type'] ?? $post['type'],
    'post-title' => $oldInput['post-title'] ?? $post['title'],
    'post-category' => $oldInput['post-category'] ?? $post['category'],
    'post-location' => $oldInput['post-location'] ?? $post['location'],
    'post-date' => $oldInput['post-date'] ?? $post['event_date'],
    'post-description' => $oldInput['post-description'] ?? $post['description'],
    'secret-detail' => $oldInput['secret-detail'] ?? $post['secret_detail'],
];
$currentStatus = $oldInput['post-status'] ?? $post['status'];

$formAction = BASE_URL . '/actions/doEditPost.php?id=' . $postId;
$submitLabel = 'Simpan perubahan';
$cancelUrl = BASE_URL . '/post.php?id=' . $postId;
$currentImagePostId = $post['image_name'] !== null ? $postId : null;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Postingan - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <h1 class="h3 mb-4">Edit postingan</h1>

                <?php require __DIR__ . '/../includes/alerts.php'; ?>
                <?php require __DIR__ . '/../includes/post_form.php'; ?>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
