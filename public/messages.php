<?php
require_once __DIR__ . '/../includes/init.php';

$authUser = requireLogin();
$userId = (int) $authUser['id'];

$statement = $pdo->prepare(
    'SELECT conversations.id, conversations.is_claim, conversations.claim_status, conversations.updated_at, conversations.starter_id,
            posts.title AS post_title,
            other_users.display_name AS other_name,
            (SELECT messages.body FROM messages WHERE messages.conversation_id = conversations.id ORDER BY messages.id DESC LIMIT 1) AS last_message,
            (SELECT COUNT(*) FROM messages
              WHERE messages.conversation_id = conversations.id
                AND messages.sender_id <> :sender_id
                AND messages.id > IF(conversations.starter_id = :read_user_id, conversations.starter_last_read_id, conversations.owner_last_read_id)) AS unread_count
       FROM conversations
       JOIN posts ON posts.id = conversations.post_id
       JOIN users AS other_users ON other_users.id = IF(conversations.starter_id = :other_user_id, conversations.owner_id, conversations.starter_id)
      WHERE conversations.starter_id = :starter_id OR conversations.owner_id = :owner_id
      ORDER BY conversations.updated_at DESC
      LIMIT 100'
);
$statement->execute([
    'sender_id' => $userId,
    'read_user_id' => $userId,
    'other_user_id' => $userId,
    'starter_id' => $userId,
    'owner_id' => $userId,
]);
$conversations = $statement->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container py-4">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <h1 class="h3 mb-1">Pesan</h1>
        <p class="text-body-secondary mb-4">Percakapan dan klaim barang kamu. Halaman ini tidak diperbarui otomatis, muat ulang untuk melihat pesan baru.</p>

        <?php if (count($conversations) === 0): ?>
            <div class="empty-state text-center py-5">
                <h2 class="h5">Belum ada percakapan</h2>
                <p class="text-body-secondary">Percakapan muncul saat kamu menghubungi pemilik postingan atau ada yang menghubungimu.</p>
                <a class="btn btn-outline-primary" href="<?php echo BASE_URL; ?>/index.php">Lihat postingan</a>
            </div>
        <?php else: ?>
            <div class="list-group shadow-sm">
                <?php foreach ($conversations as $conversation): ?>
                    <a href="<?php echo BASE_URL; ?>/conversation.php?id=<?php echo (int) $conversation['id']; ?>" class="list-group-item list-group-item-action py-3<?php echo (int) $conversation['unread_count'] > 0 ? ' conversation-unread' : ''; ?>">
                        <div class="d-flex justify-content-between gap-3">
                            <div class="text-truncate">
                                <div class="fw-semibold"><?php echo e($conversation['other_name']); ?></div>
                                <div class="small text-body-secondary text-truncate">
                                    <?php echo (int) $conversation['starter_id'] === $userId ? 'Kamu menghubungi soal' : 'Menghubungi kamu soal'; ?>:
                                    <?php echo e($conversation['post_title']); ?>
                                </div>
                                <div class="small text-truncate mt-1"><?php echo e(shortText($conversation['last_message'], 90)); ?></div>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <div class="small text-body-secondary"><?php echo e(formatDateTime($conversation['updated_at'])); ?></div>
                                <?php if ((int) $conversation['is_claim'] === 1): ?>
                                    <span class="badge text-bg-light border mt-1"><?php echo e(CLAIM_STATUSES[$conversation['claim_status']] ?? ''); ?></span>
                                <?php endif; ?>
                                <?php if ((int) $conversation['unread_count'] > 0): ?>
                                    <span class="badge rounded-pill text-bg-danger mt-1"><?php echo (int) $conversation['unread_count']; ?> baru</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
