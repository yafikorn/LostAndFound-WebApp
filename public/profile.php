<?php
require_once __DIR__ . '/../includes/init.php';

$authUser = requireLogin();

$profileUsername = $_GET['u'] ?? '';

if (!is_string($profileUsername) || $profileUsername === '') {
    header('Location: ' . BASE_URL . '/profile.php?u=' . urlencode($authUser['username']));
    exit();
}

$statement = $pdo->prepare('SELECT id, username, display_name, bio, role, is_active, created_at FROM users WHERE username = :username LIMIT 1');
$statement->execute(['username' => mb_substr($profileUsername, 0, 30)]);
$profile = $statement->fetch();

if (!$profile || ((int) $profile['is_active'] !== 1 && !isAdmin($authUser))) {
    showErrorPage(404, 'Pengguna tidak ditemukan.');
}

$isMyProfile = (int) $profile['id'] === (int) $authUser['id'];

$statement = $pdo->prepare('SELECT id, type, title, location, event_date, status FROM posts WHERE user_id = :user_id AND deleted_at IS NULL ORDER BY created_at DESC LIMIT 50');
$statement->execute(['user_id' => $profile['id']]);
$profilePosts = $statement->fetchAll();

$statement = $pdo->prepare(
    "SELECT COALESCE(SUM(type = 'lost'), 0) AS lost_count,
            COALESCE(SUM(type = 'found'), 0) AS found_count,
            COALESCE(SUM(status = 'resolved'), 0) AS resolved_count
       FROM posts
      WHERE user_id = :user_id AND deleted_at IS NULL"
);
$statement->execute(['user_id' => $profile['id']]);
$profileStats = $statement->fetch();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($profile['display_name']); ?> - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container py-4">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="profile-avatar mb-3" aria-hidden="true"><?php echo e(mb_strtoupper(mb_substr($profile['display_name'], 0, 1))); ?></div>
                        <h1 class="h4 mb-0"><?php echo e($profile['display_name']); ?></h1>
                        <p class="text-body-secondary mb-2">
                            @<?php echo e($profile['username']); ?>
                            <?php if ($profile['role'] === 'admin'): ?><span class="badge text-bg-primary ms-1">Admin</span><?php endif; ?>
                            <?php if ((int) $profile['is_active'] !== 1): ?><span class="badge text-bg-danger ms-1">Nonaktif</span><?php endif; ?>
                        </p>
                        <?php if ($profile['bio'] !== ''): ?>
                            <p class="mb-3 text-break"><?php echo eMultiline($profile['bio']); ?></p>
                        <?php endif; ?>
                        <p class="small text-body-secondary mb-3">Bergabung <?php echo e(formatDate($profile['created_at'])); ?></p>
                        <div class="row text-center g-2 small">
                            <div class="col"><div class="stat-box"><strong><?php echo (int) $profileStats['lost_count']; ?></strong><br>Hilang</div></div>
                            <div class="col"><div class="stat-box"><strong><?php echo (int) $profileStats['found_count']; ?></strong><br>Ditemukan</div></div>
                            <div class="col"><div class="stat-box"><strong><?php echo (int) $profileStats['resolved_count']; ?></strong><br>Selesai</div></div>
                        </div>
                        <?php if ($isMyProfile): ?>
                            <a class="btn btn-outline-primary btn-sm w-100 mt-3" href="<?php echo BASE_URL; ?>/edit_profile.php">Edit profil</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <h2 class="h5 mb-3"><?php echo $isMyProfile ? 'Postingan kamu' : 'Postingan'; ?></h2>
                <?php if (count($profilePosts) === 0): ?>
                    <p class="text-body-secondary">Belum ada postingan.</p>
                <?php else: ?>
                    <div class="list-group shadow-sm">
                        <?php foreach ($profilePosts as $post): ?>
                            <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3" href="<?php echo BASE_URL; ?>/post.php?id=<?php echo (int) $post['id']; ?>">
                                <span class="text-truncate">
                                    <?php echo postTypeBadge($post['type']); ?>
                                    <span class="ms-1"><?php echo e($post['title']); ?></span>
                                    <span class="small text-body-secondary d-block"><?php echo e($post['location']); ?> · <?php echo e(formatDate($post['event_date'])); ?></span>
                                </span>
                                <?php echo postStatusBadge($post['status']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
