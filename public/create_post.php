<?php
require_once __DIR__ . '/../includes/init.php';

$authUser = requireLogin();

$oldInput = $_SESSION['old_input'] ?? [];
unset($_SESSION['old_input']);

$selectedType = $_GET['type'] ?? '';

$formValues = [
    'post-type' => $oldInput['post-type'] ?? (is_string($selectedType) && array_key_exists($selectedType, POST_TYPES) ? $selectedType : ''),
    'post-title' => $oldInput['post-title'] ?? '',
    'post-category' => $oldInput['post-category'] ?? '',
    'post-location' => $oldInput['post-location'] ?? '',
    'post-date' => $oldInput['post-date'] ?? date('Y-m-d'),
    'post-description' => $oldInput['post-description'] ?? '',
    'secret-detail' => $oldInput['secret-detail'] ?? '',
];

$formAction = BASE_URL . '/actions/doCreatePost.php';
$submitLabel = 'Terbitkan postingan';
$cancelUrl = BASE_URL . '/index.php';
$currentImagePostId = null;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Postingan - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <h1 class="h3 mb-1">Buat postingan</h1>
                <p class="text-body-secondary mb-4">Semakin jelas deskripsi dan fotonya, semakin cepat barang kembali.</p>

                <?php require __DIR__ . '/../includes/alerts.php'; ?>
                <?php require __DIR__ . '/../includes/post_form.php'; ?>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
