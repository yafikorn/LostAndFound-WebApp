<?php
require_once __DIR__ . '/../includes/init.php';

$authUser = requireLogin();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Password - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <h1 class="h3 mb-4">Ganti password</h1>

                <?php require __DIR__ . '/../includes/alerts.php'; ?>

                <form action="<?php echo BASE_URL; ?>/actions/doChangePassword.php" method="POST" class="card card-body shadow-sm">
                    <?php echo csrfInput(); ?>
                    <div class="mb-3">
                        <label class="form-label" for="current-password">Password saat ini</label>
                        <input type="password" class="form-control" id="current-password" name="current-password" maxlength="72" autocomplete="current-password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="new-password">Password baru</label>
                        <input type="password" class="form-control" id="new-password" name="new-password" maxlength="72" autocomplete="new-password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="confirm-new-password">Ulangi password baru</label>
                        <input type="password" class="form-control" id="confirm-new-password" name="confirm-new-password" maxlength="72" autocomplete="new-password" required>
                    </div>
                    <p class="small text-body-secondary">Minimal 8 karakter dan bukan password umum. Setelah diganti, semua sesi di perangkat lain akan logout.</p>
                    <button type="submit" class="btn btn-primary">Ganti password</button>
                </form>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
