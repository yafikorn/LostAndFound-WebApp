<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($errorTitle); ?> - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require PROJECT_ROOT . '/includes/navbar.php'; ?>

    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6 text-center">
                <p class="display-6 fw-semibold text-body-secondary mb-2"><?php echo e($statusCode); ?></p>
                <h1 class="h3"><?php echo e($errorTitle); ?></h1>
                <p class="text-body-secondary"><?php echo e($errorText); ?></p>
                <a class="btn btn-primary" href="<?php echo BASE_URL; ?>/index.php">Kembali ke beranda</a>
            </div>
        </div>
    </main>

    <?php require PROJECT_ROOT . '/includes/footer.php'; ?>
</body>
</html>
