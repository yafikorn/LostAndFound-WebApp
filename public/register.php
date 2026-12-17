<?php
require_once __DIR__ . '/../includes/init.php';

if (getAuthUser() !== null) {
    header('Location: ' . BASE_URL . '/index.php');
    exit();
}

$oldInput = $_SESSION['old_input'] ?? [];
unset($_SESSION['old_input']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container py-4">
        <div class="row justify-content-center">
            <div class="col-sm-10 col-md-8 col-lg-6">
                <div class="text-center mb-4">
                    <h1 class="h3 mb-1">Buat akun</h1>
                    <p class="text-body-secondary mb-0">Untuk mahasiswa dan staf kampus.</p>
                </div>

                <?php require __DIR__ . '/../includes/alerts.php'; ?>

                <form action="<?php echo BASE_URL; ?>/actions/doRegister.php" method="POST" class="card card-body shadow-sm">
                    <?php echo csrfInput(); ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="user-name" class="form-label">Username</label>
                            <input type="text" class="form-control" id="user-name" name="user-name" value="<?php echo e($oldInput['user-name'] ?? ''); ?>" maxlength="30" autocomplete="username" required>
                            <div class="form-text">3-30 karakter: huruf, angka, underscore.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="display-name" class="form-label">Nama tampilan</label>
                            <input type="text" class="form-control" id="display-name" name="display-name" value="<?php echo e($oldInput['display-name'] ?? ''); ?>" maxlength="50" autocomplete="name" required>
                        </div>
                        <div class="col-12">
                            <label for="user-email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="user-email" name="user-email" value="<?php echo e($oldInput['user-email'] ?? ''); ?>" maxlength="254" autocomplete="email" required>
                            <div class="form-text">Tidak ditampilkan ke user lain.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="user-password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="user-password" name="user-password" maxlength="72" autocomplete="new-password" required>
                            <div class="form-text">Minimal 8 karakter, bukan password umum.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="confirm-password" class="form-label">Ulangi password</label>
                            <input type="password" class="form-control" id="confirm-password" name="confirm-password" maxlength="72" autocomplete="new-password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-4">Daftar</button>
                </form>

                <p class="text-center mt-3 mb-0">Sudah punya akun? <a href="<?php echo BASE_URL; ?>/login.php">Masuk</a></p>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
