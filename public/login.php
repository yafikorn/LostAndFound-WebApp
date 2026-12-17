<?php
require_once __DIR__ . '/../includes/init.php';

if (getAuthUser() !== null) {
    header('Location: ' . BASE_URL . '/index.php');
    exit();
}

$oldUsername = $_SESSION['old_input']['user-name'] ?? '';
unset($_SESSION['old_input']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container py-4">
        <div class="row justify-content-center">
            <div class="col-sm-10 col-md-7 col-lg-5">
                <div class="text-center mb-4">
                    <h1 class="h3 mb-1">Masuk</h1>
                    <p class="text-body-secondary mb-0">Cari barangmu yang hilang atau bantu kembalikan barang orang lain.</p>
                </div>

                <?php require __DIR__ . '/../includes/alerts.php'; ?>

                <form action="<?php echo BASE_URL; ?>/actions/doLogin.php" method="POST" class="card card-body shadow-sm">
                    <?php echo csrfInput(); ?>
                    <div class="mb-3">
                        <label for="user-name" class="form-label">Username</label>
                        <input type="text" class="form-control" id="user-name" name="user-name" value="<?php echo e($oldUsername); ?>" maxlength="30" autocomplete="username" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label for="user-password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="user-password" name="user-password" maxlength="72" autocomplete="current-password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Masuk</button>
                </form>

                <p class="text-center mt-3 mb-0">Belum punya akun? <a href="<?php echo BASE_URL; ?>/register.php">Daftar</a></p>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
