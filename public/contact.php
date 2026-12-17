<?php
require_once __DIR__ . '/../includes/init.php';

$authUser = requireLogin();
$userId = (int) $authUser['id'];

$postId = toPositiveInt($_GET['post_id'] ?? '');
$post = $postId === false ? null : findActivePost($postId);

if ($post === null) {
    showErrorPage(404, 'Postingan tidak ditemukan atau sudah dihapus.');
}

if ((int) $post['user_id'] === $userId) {
    $_SESSION['error_message'] = 'Ini postingan kamu sendiri.';
    header('Location: ' . BASE_URL . '/post.php?id=' . $postId);
    exit();
}

$statement = $pdo->prepare('SELECT id FROM conversations WHERE post_id = :post_id AND starter_id = :starter_id LIMIT 1');
$statement->execute(['post_id' => $postId, 'starter_id' => $userId]);
$existingConversation = $statement->fetch();

if ($existingConversation) {
    header('Location: ' . BASE_URL . '/conversation.php?id=' . (int) $existingConversation['id']);
    exit();
}

if ($post['status'] !== 'open' || (int) $post['owner_active'] !== 1) {
    $_SESSION['error_message'] = 'Postingan ini sudah tidak menerima pesan baru.';
    header('Location: ' . BASE_URL . '/post.php?id=' . $postId);
    exit();
}

$isClaim = $post['type'] === 'found';
$oldMessage = $_SESSION['old_input']['message-body'] ?? '';
unset($_SESSION['old_input']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $isClaim ? 'Ajukan Klaim' : 'Hubungi Pemilik'; ?> - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <a class="small" href="<?php echo BASE_URL; ?>/post.php?id=<?php echo (int) $postId; ?>">&larr; Kembali ke postingan</a>
                <h1 class="h3 mt-2 mb-1"><?php echo $isClaim ? 'Ajukan klaim barang' : 'Hubungi pemilik barang'; ?></h1>
                <p class="text-body-secondary">
                    <?php echo postTypeBadge($post['type']); ?> <?php echo e($post['title']); ?> · diposting oleh <?php echo e($post['display_name']); ?>
                </p>

                <?php require __DIR__ . '/../includes/alerts.php'; ?>

                <?php if ($isClaim): ?>
                    <div class="alert alert-info small">
                        Sebutkan ciri yang <strong>tidak tertulis</strong> di postingan, misalnya isi tas, stiker, warna tali,
                        atau nama di kartu. Penemu akan mencocokkannya dengan ciri rahasia yang ia catat.
                    </div>
                <?php endif; ?>

                <form action="<?php echo BASE_URL; ?>/actions/doStartConversation.php" method="POST" class="card card-body shadow-sm">
                    <?php echo csrfInput(); ?>
                    <input type="hidden" name="post-id" value="<?php echo (int) $postId; ?>">
                    <label for="message-body" class="form-label"><?php echo $isClaim ? 'Bukti kepemilikan' : 'Pesan'; ?></label>
                    <textarea class="form-control" id="message-body" name="message-body" rows="6" maxlength="2000" required placeholder="<?php echo $isClaim ? 'Contoh: Di dalam dompet ada kartu perpustakaan atas nama saya dan foto polaroid.' : 'Contoh: Saya menemukannya di lantai 2 dekat lift, sekarang saya titipkan di pos satpam.'; ?>"><?php echo e($oldMessage); ?></textarea>
                    <div class="form-text">Pesan hanya bisa dibaca kamu dan pembuat postingan.</div>
                    <button type="submit" class="btn btn-primary mt-3"><?php echo $isClaim ? 'Kirim klaim' : 'Kirim pesan'; ?></button>
                </form>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
