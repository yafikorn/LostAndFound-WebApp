<?php
require_once __DIR__ . '/../includes/init.php';

$authUser = requireLogin();

$statement = $pdo->prepare('SELECT display_name, bio FROM users WHERE id = :id LIMIT 1');
$statement->execute(['id' => $authUser['id']]);
$profile = $statement->fetch();

$oldInput = $_SESSION['old_input'] ?? [];
unset($_SESSION['old_input']);

$displayName = $oldInput['display-name'] ?? $profile['display_name'];
$userBio = $oldInput['user-bio'] ?? $profile['bio'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <h1 class="h3 mb-4">Edit profil</h1>

                <?php require __DIR__ . '/../includes/alerts.php'; ?>

                <form action="<?php echo BASE_URL; ?>/actions/doEditProfile.php" method="POST" class="card card-body shadow-sm">
                    <?php echo csrfInput(); ?>
                    <div class="mb-3">
                        <label class="form-label" for="user-name">Username</label>
                        <input type="text" class="form-control" id="user-name" value="<?php echo e($authUser['username']); ?>" disabled>
                        <div class="form-text">Username tidak bisa diubah.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="display-name">Nama tampilan</label>
                        <input type="text" class="form-control" id="display-name" name="display-name" value="<?php echo e($displayName); ?>" maxlength="50" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="user-bio">Bio</label>
                        <textarea class="form-control" id="user-bio" name="user-bio" rows="3" maxlength="300" placeholder="Contoh: Mahasiswa Teknik Informatika, sering di perpustakaan."><?php echo e($userBio); ?></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Simpan</button>
                        <a class="btn btn-outline-secondary" href="<?php echo BASE_URL; ?>/profile.php?u=<?php echo e(urlencode($authUser['username'])); ?>">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
