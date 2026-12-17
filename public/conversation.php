<?php
require_once __DIR__ . '/../includes/init.php';

$authUser = requireLogin();
$userId = (int) $authUser['id'];

$conversationId = toPositiveInt($_GET['id'] ?? '');
$conversation = $conversationId === false ? null : findConversationForUser($conversationId, $userId);

if ($conversation === null) {
    if ($conversationId !== false) {
        logBlockedConversationAccess($conversationId);
    }
    showErrorPage(404, 'Percakapan tidak ditemukan.');
}

$statement = $pdo->prepare('SELECT id, sender_id, body, created_at FROM messages WHERE conversation_id = :conversation_id ORDER BY id ASC');
$statement->execute(['conversation_id' => $conversationId]);
$messages = $statement->fetchAll();

markConversationRead($conversation, $userId);

$isOwner = (int) $conversation['owner_id'] === $userId;
$isClaim = (int) $conversation['is_claim'] === 1;
$isPostDeleted = $conversation['post_deleted_at'] !== null;
$otherName = $isOwner ? $conversation['starter_name'] : $conversation['owner_name'];
$otherUsername = $isOwner ? $conversation['starter_username'] : $conversation['owner_username'];
$canDecideClaim = $isOwner && $isClaim && $conversation['claim_status'] === 'pending' && $conversation['post_status'] === 'open' && !$isPostDeleted;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Percakapan dengan <?php echo e($otherName); ?> - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php require __DIR__ . '/../includes/alerts.php'; ?>

                <a class="small" href="<?php echo BASE_URL; ?>/messages.php">&larr; Semua pesan</a>
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mt-2 mb-3">
                    <div>
                        <h1 class="h4 mb-1">
                            <a class="text-body" href="<?php echo BASE_URL; ?>/profile.php?u=<?php echo e(urlencode($otherUsername)); ?>"><?php echo e($otherName); ?></a>
                        </h1>
                        <p class="small text-body-secondary mb-0">
                            Soal <?php echo postTypeBadge($conversation['post_type']); ?>
                            <?php if ($isPostDeleted): ?>
                                <?php echo e($conversation['post_title']); ?> (postingan sudah dihapus)
                            <?php else: ?>
                                <a href="<?php echo BASE_URL; ?>/post.php?id=<?php echo (int) $conversation['post_id']; ?>"><?php echo e($conversation['post_title']); ?></a>
                            <?php endif; ?>
                        </p>
                    </div>
                    <?php if ($isClaim): ?>
                        <span class="badge text-bg-light border fs-6 fw-normal"><?php echo e(CLAIM_STATUSES[$conversation['claim_status']] ?? ''); ?></span>
                    <?php endif; ?>
                </div>

                <?php if ($isOwner && $isClaim && $conversation['secret_detail'] !== ''): ?>
                    <div class="secret-box small mb-3">
                        <div class="fw-semibold">Ciri rahasia yang kamu catat (tidak terlihat oleh <?php echo e($otherName); ?>)</div>
                        <?php echo eMultiline($conversation['secret_detail']); ?>
                    </div>
                <?php endif; ?>

                <?php if ($canDecideClaim): ?>
                    <div class="card border-primary-subtle mb-3">
                        <div class="card-body">
                            <p class="mb-2 small">Cocokkan bukti dari <?php echo e($otherName); ?> dengan ciri barang. Kalau cocok, terima klaimnya lalu atur serah terima.</p>
                            <div class="d-flex gap-2">
                                <form action="<?php echo BASE_URL; ?>/actions/doDecideClaim.php" method="POST" data-confirm="Terima klaim ini? Postingan akan ditandai selesai dan klaim lain ditolak.">
                                    <?php echo csrfInput(); ?>
                                    <input type="hidden" name="conversation-id" value="<?php echo (int) $conversationId; ?>">
                                    <input type="hidden" name="decision" value="accept">
                                    <button type="submit" class="btn btn-success btn-sm">Terima klaim</button>
                                </form>
                                <form action="<?php echo BASE_URL; ?>/actions/doDecideClaim.php" method="POST" data-confirm="Tolak klaim ini?">
                                    <?php echo csrfInput(); ?>
                                    <input type="hidden" name="conversation-id" value="<?php echo (int) $conversationId; ?>">
                                    <input type="hidden" name="decision" value="reject">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Tolak</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card shadow-sm">
                    <div class="card-body message-thread" data-scroll-bottom>
                        <?php foreach ($messages as $message): ?>
                            <?php $isMine = (int) $message['sender_id'] === $userId; ?>
                            <div class="message <?php echo $isMine ? 'message-mine' : 'message-theirs'; ?>">
                                <div class="message-body"><?php echo eMultiline($message['body']); ?></div>
                                <div class="message-meta"><?php echo $isMine ? 'Kamu' : e($otherName); ?> · <?php echo e(formatDateTime($message['created_at'])); ?></div>
                            </div>
                        <?php endforeach; ?>
                        <span id="akhir"></span>
                    </div>
                    <div class="card-footer bg-body">
                        <?php if ($isPostDeleted): ?>
                            <p class="small text-body-secondary mb-0">Postingan sudah dihapus, percakapan ini hanya bisa dibaca.</p>
                        <?php else: ?>
                            <form action="<?php echo BASE_URL; ?>/actions/doSendMessage.php" method="POST">
                                <?php echo csrfInput(); ?>
                                <input type="hidden" name="conversation-id" value="<?php echo (int) $conversationId; ?>">
                                <label for="message-body" class="visually-hidden">Balas pesan</label>
                                <textarea class="form-control" id="message-body" name="message-body" rows="2" maxlength="2000" required placeholder="Tulis balasan…"></textarea>
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <span class="small text-body-secondary">Jangan bagikan password atau data pribadi berlebihan.</span>
                                    <button type="submit" class="btn btn-primary btn-sm">Kirim</button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
