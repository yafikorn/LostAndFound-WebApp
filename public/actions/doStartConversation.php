<?php
require_once __DIR__ . '/../../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/index.php');
    exit();
}

$authUser = requireLogin();
$userId = (int) $authUser['id'];

$postId = toPositiveInt($_POST['post-id'] ?? '');
$messageBody = cleanText($_POST['message-body'] ?? '');
$post = $postId === false ? null : findActivePost($postId);

if ($post === null) {
    showErrorPage(404, 'Postingan tidak ditemukan atau sudah dihapus.');
}

$errorMessage = null;

if ((int) $post['user_id'] === $userId) {
    $errorMessage = 'Kamu tidak bisa menghubungi postingan milikmu sendiri.';
} elseif ($post['status'] !== 'open' || (int) $post['owner_active'] !== 1) {
    $errorMessage = 'Postingan ini sudah tidak menerima pesan baru.';
} elseif (!isValidText($messageBody, 10, 2000, true)) {
    $errorMessage = 'Pesan harus 10 sampai 2000 karakter.';
}

if ($errorMessage !== null) {
    $_SESSION['error_message'] = $errorMessage;
    $_SESSION['old_input'] = ['message-body' => is_string($messageBody) ? $messageBody : ''];
    header('Location: ' . BASE_URL . '/contact.php?post_id=' . $postId);
    exit();
}

enforceRateLimit('conversation_create', 'user:' . $userId, 5, 3600);

$isClaim = $post['type'] === 'found';

try {
    $pdo->beginTransaction();

    $statement = $pdo->prepare(
        'INSERT INTO conversations (post_id, starter_id, owner_id, is_claim, claim_status)
         VALUES (:post_id, :starter_id, :owner_id, :is_claim, :claim_status)'
    );
    $statement->execute([
        'post_id' => $postId,
        'starter_id' => $userId,
        'owner_id' => (int) $post['user_id'],
        'is_claim' => $isClaim ? 1 : 0,
        'claim_status' => $isClaim ? 'pending' : 'none',
    ]);

    $conversation = ['id' => (int) $pdo->lastInsertId(), 'starter_id' => $userId];
    addMessage($conversation, $userId, $messageBody);

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();

    if (($e->errorInfo[1] ?? null) !== 1062) {
        throw $e;
    }

    $statement = $pdo->prepare('SELECT id FROM conversations WHERE post_id = :post_id AND starter_id = :starter_id LIMIT 1');
    $statement->execute(['post_id' => $postId, 'starter_id' => $userId]);
    header('Location: ' . BASE_URL . '/conversation.php?id=' . (int) $statement->fetchColumn());
    exit();
}

writeActivityLog($isClaim ? 'claim.create' : 'conversation.create', 'post_id=' . $postId . ' conversation_id=' . $conversation['id']);

$_SESSION['success_message'] = $isClaim ? 'Klaim terkirim. Tunggu penemu mencocokkan ciri barangnya.' : 'Pesan terkirim ke pemilik barang.';
header('Location: ' . BASE_URL . '/conversation.php?id=' . $conversation['id']);
exit();
