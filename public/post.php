<?php
require_once __DIR__ . '/../includes/init.php';

$authUser = requireLogin();
$userId = (int) $authUser['id'];

$postId = toPositiveInt($_GET['id'] ?? '');

if ($postId === false) {
    showErrorPage(404, 'Postingan tidak ditemukan.');
}

$statement = $pdo->prepare(
    'SELECT posts.*, users.username, users.display_name, users.is_active AS owner_active
       FROM posts
       JOIN users ON users.id = posts.user_id
      WHERE posts.id = :id
      LIMIT 1'
);
$statement->execute(['id' => $postId]);
$post = $statement->fetch();

if (!$post || ($post['deleted_at'] !== null && !isAdmin($authUser))) {
    showErrorPage(404, 'Postingan tidak ditemukan atau sudah dihapus.');
}

$isOwner = (int) $post['user_id'] === $userId;
$isDeleted = $post['deleted_at'] !== null;

$statement = $pdo->prepare(
    'SELECT comments.id, comments.user_id, comments.body, comments.created_at, users.username, users.display_name
       FROM comments
       JOIN users ON users.id = comments.user_id
      WHERE comments.post_id = :post_id AND comments.deleted_at IS NULL
      ORDER BY comments.created_at ASC, comments.id ASC'
);
$statement->execute(['post_id' => $postId]);
$comments = $statement->fetchAll();

$ownerConversations = [];
$myConversation = null;

if ($isOwner) {
    $statement = $pdo->prepare(
        'SELECT conversations.id, conversations.is_claim, conversations.claim_status, users.display_name
           FROM conversations
           JOIN users ON users.id = conversations.starter_id
          WHERE conversations.post_id = :post_id AND conversations.owner_id = :owner_id
          ORDER BY conversations.updated_at DESC'
    );
    $statement->execute(['post_id' => $postId, 'owner_id' => $userId]);
    $ownerConversations = $statement->fetchAll();
} else {
    $statement = $pdo->prepare('SELECT id, is_claim, claim_status FROM conversations WHERE post_id = :post_id AND starter_id = :starter_id LIMIT 1');
    $statement->execute(['post_id' => $postId, 'starter_id' => $userId]);
    $myConversation = $statement->fetch() ?: null;
}

$canContactOwner = !$isOwner && !$isDeleted && $post['status'] === 'open' && (int) $post['owner_active'] === 1;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($post['title']); ?> - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container py-4">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/index.php">Cari barang</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo e(shortText($post['title'], 40)); ?></li>
            </ol>
        </nav>

        <?php if ($isDeleted): ?>
            <div class="alert alert-warning">Postingan ini sudah dihapus pada <?php echo e(formatDateTime($post['deleted_at'])); ?>. Hanya admin yang bisa melihatnya.</div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card shadow-sm overflow-hidden">
                    <?php if ($post['image_name'] !== null): ?>
                        <img src="<?php echo BASE_URL; ?>/image.php?id=<?php echo (int) $post['id']; ?>" alt="Foto <?php echo e($post['title']); ?>" class="post-photo">
                    <?php else: ?>
                        <div class="post-photo-empty"><?php echo e(POST_CATEGORIES[$post['category']] ?? 'Barang'); ?> · tanpa foto</div>
                    <?php endif; ?>

                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <?php echo postTypeBadge($post['type']); ?>
                            <?php echo postStatusBadge($post['status']); ?>
                            <span class="badge text-bg-light border"><?php echo e(POST_CATEGORIES[$post['category']] ?? $post['category']); ?></span>
                        </div>
                        <h1 class="h3"><?php echo e($post['title']); ?></h1>
                        <dl class="row small mb-3">
                            <dt class="col-sm-4 text-body-secondary fw-normal"><?php echo $post['type'] === 'lost' ? 'Hilang di' : 'Ditemukan di'; ?></dt>
                            <dd class="col-sm-8"><?php echo e($post['location']); ?></dd>
                            <dt class="col-sm-4 text-body-secondary fw-normal">Tanggal</dt>
                            <dd class="col-sm-8"><?php echo e(formatDate($post['event_date'])); ?></dd>
                            <dt class="col-sm-4 text-body-secondary fw-normal">Diposting oleh</dt>
                            <dd class="col-sm-8">
                                <a href="<?php echo BASE_URL; ?>/profile.php?u=<?php echo e(urlencode($post['username'])); ?>"><?php echo e($post['display_name']); ?></a>
                                · <?php echo e(formatDateTime($post['created_at'])); ?>
                            </dd>
                        </dl>
                        <div class="post-description"><?php echo eMultiline($post['description']); ?></div>
                    </div>
                </div>

                <section class="mt-4" id="komentar">
                    <h2 class="h5">Komentar (<?php echo count($comments); ?>)</h2>
                    <p class="small text-body-secondary">Komentar bisa dilihat semua orang. Untuk klaim atau info pribadi, pakai pesan langsung.</p>

                    <?php foreach ($comments as $comment): ?>
                        <div class="card card-body mb-2 py-2">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="small">
                                    <a href="<?php echo BASE_URL; ?>/profile.php?u=<?php echo e(urlencode($comment['username'])); ?>" class="fw-semibold"><?php echo e($comment['display_name']); ?></a>
                                    <span class="text-body-secondary">· <?php echo e(formatDateTime($comment['created_at'])); ?></span>
                                </div>
                                <?php if ((int) $comment['user_id'] === $userId || isAdmin($authUser)): ?>
                                    <form action="<?php echo BASE_URL; ?>/actions/doDeleteComment.php" method="POST" data-confirm="Hapus komentar ini?">
                                        <?php echo csrfInput(); ?>
                                        <input type="hidden" name="comment-id" value="<?php echo (int) $comment['id']; ?>">
                                        <button type="submit" class="btn btn-link btn-sm text-danger p-0">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <div class="mt-1 text-break"><?php echo eMultiline($comment['body']); ?></div>
                        </div>
                    <?php endforeach; ?>

                    <?php if (!$isDeleted): ?>
                        <form action="<?php echo BASE_URL; ?>/actions/doCreateComment.php" method="POST" class="mt-3">
                            <?php echo csrfInput(); ?>
                            <input type="hidden" name="post-id" value="<?php echo (int) $post['id']; ?>">
                            <label for="comment-body" class="form-label">Tulis komentar</label>
                            <textarea class="form-control" id="comment-body" name="comment-body" rows="3" maxlength="1000" required placeholder="Misal: Saya lihat barang mirip ini di pos satpam Gedung B."></textarea>
                            <button type="submit" class="btn btn-outline-primary mt-2">Kirim komentar</button>
                        </form>
                    <?php endif; ?>
                </section>
            </div>

            <aside class="col-lg-5">
                <?php if ($isOwner && !$isDeleted): ?>
                    <div class="card shadow-sm mb-3">
                        <div class="card-body">
                            <h2 class="h6">Postingan kamu</h2>
                            <?php if ($post['secret_detail'] !== ''): ?>
                                <div class="secret-box small mb-3">
                                    <div class="fw-semibold">Ciri rahasia (hanya kamu yang lihat)</div>
                                    <?php echo eMultiline($post['secret_detail']); ?>
                                </div>
                            <?php endif; ?>
                            <div class="d-flex gap-2">
                                <a class="btn btn-outline-primary btn-sm" href="<?php echo BASE_URL; ?>/edit_post.php?id=<?php echo (int) $post['id']; ?>">Edit</a>
                                <form action="<?php echo BASE_URL; ?>/actions/doDeletePost.php" method="POST" data-confirm="Hapus postingan ini?">
                                    <?php echo csrfInput(); ?>
                                    <input type="hidden" name="post-id" value="<?php echo (int) $post['id']; ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h2 class="h6"><?php echo $post['type'] === 'found' ? 'Klaim masuk' : 'Pesan masuk'; ?></h2>
                            <?php if (count($ownerConversations) === 0): ?>
                                <p class="small text-body-secondary mb-0">Belum ada yang menghubungi kamu soal barang ini.</p>
                            <?php else: ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($ownerConversations as $conversation): ?>
                                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                            <a href="<?php echo BASE_URL; ?>/conversation.php?id=<?php echo (int) $conversation['id']; ?>"><?php echo e($conversation['display_name']); ?></a>
                                            <?php if ((int) $conversation['is_claim'] === 1): ?>
                                                <span class="badge text-bg-light border"><?php echo e(CLAIM_STATUSES[$conversation['claim_status']] ?? ''); ?></span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif (!$isOwner): ?>
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <?php if ($myConversation !== null): ?>
                                <h2 class="h6">Kamu sudah menghubungi pemilik postingan</h2>
                                <?php if ((int) $myConversation['is_claim'] === 1): ?>
                                    <p class="small mb-2">Status klaim: <strong><?php echo e(CLAIM_STATUSES[$myConversation['claim_status']] ?? ''); ?></strong></p>
                                <?php endif; ?>
                                <a class="btn btn-primary w-100" href="<?php echo BASE_URL; ?>/conversation.php?id=<?php echo (int) $myConversation['id']; ?>">Buka percakapan</a>
                            <?php elseif ($canContactOwner && $post['type'] === 'found'): ?>
                                <h2 class="h6">Ini barang kamu?</h2>
                                <p class="small text-body-secondary">Ajukan klaim dan sebutkan ciri yang hanya pemilik asli tahu. Penemu akan mencocokkan sebelum menyerahkan barang.</p>
                                <a class="btn btn-primary w-100" href="<?php echo BASE_URL; ?>/contact.php?post_id=<?php echo (int) $post['id']; ?>">Ajukan klaim</a>
                            <?php elseif ($canContactOwner): ?>
                                <h2 class="h6">Kamu menemukan barang ini?</h2>
                                <p class="small text-body-secondary">Kirim pesan ke pemilik. Ceritakan di mana kamu menemukannya.</p>
                                <a class="btn btn-primary w-100" href="<?php echo BASE_URL; ?>/contact.php?post_id=<?php echo (int) $post['id']; ?>">Hubungi pemilik</a>
                            <?php else: ?>
                                <p class="small text-body-secondary mb-0">Postingan ini sudah selesai atau tidak menerima pesan baru.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (isAdmin($authUser) && !$isOwner): ?>
                    <div class="card border-danger-subtle mt-3">
                        <div class="card-body">
                            <h2 class="h6">Moderasi admin</h2>
                            <form action="<?php echo BASE_URL; ?>/admin/actions/doPostAction.php" method="POST" data-confirm="<?php echo $isDeleted ? 'Pulihkan postingan ini?' : 'Hapus postingan ini sebagai admin?'; ?>">
                                <?php echo csrfInput(); ?>
                                <input type="hidden" name="post-id" value="<?php echo (int) $post['id']; ?>">
                                <input type="hidden" name="admin-action" value="<?php echo $isDeleted ? 'restore' : 'delete'; ?>">
                                <input type="hidden" name="return-to" value="post">
                                <button type="submit" class="btn btn-sm <?php echo $isDeleted ? 'btn-outline-success' : 'btn-outline-danger'; ?>">
                                    <?php echo $isDeleted ? 'Pulihkan postingan' : 'Hapus postingan'; ?>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </aside>
        </div>
    </main>

    <?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
