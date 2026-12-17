<?php
require_once __DIR__ . '/../../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/messages.php');
    exit();
}

$authUser = requireLogin();
$userId = (int) $authUser['id'];

$conversationId = toPositiveInt($_POST['conversation-id'] ?? '');
$decision = $_POST['decision'] ?? '';

if ($conversationId === false || !in_array($decision, ['accept', 'reject'], true)) {
    showErrorPage(400, 'Permintaan tidak valid.');
}

$statement = $pdo->prepare(
    'SELECT conversations.id, conversations.post_id, conversations.starter_id, conversations.claim_status,
            posts.status AS post_status, posts.deleted_at
       FROM conversations
       JOIN posts ON posts.id = conversations.post_id
      WHERE conversations.id = :id AND conversations.owner_id = :owner_id AND conversations.is_claim = 1
      LIMIT 1'
);
$statement->execute(['id' => $conversationId, 'owner_id' => $userId]);
$claim = $statement->fetch();

if (!$claim) {
    logBlockedConversationAccess($conversationId);
    showErrorPage(404, 'Klaim tidak ditemukan.');
}

if ($claim['claim_status'] !== 'pending' || $claim['post_status'] !== 'open' || $claim['deleted_at'] !== null) {
    $_SESSION['error_message'] = 'Klaim ini sudah diputuskan atau postingannya sudah selesai.';
    header('Location: ' . BASE_URL . '/conversation.php?id=' . $conversationId);
    exit();
}

$postId = (int) $claim['post_id'];

try {
    $pdo->beginTransaction();

    $statement = $pdo->prepare("UPDATE conversations SET claim_status = :claim_status WHERE id = :id AND owner_id = :owner_id AND claim_status = 'pending'");
    $statement->execute([
        'claim_status' => $decision === 'accept' ? 'accepted' : 'rejected',
        'id' => $conversationId,
        'owner_id' => $userId,
    ]);
    $claimChanged = $statement->rowCount() === 1;

    if ($claimChanged && $decision === 'accept') {
        $statement = $pdo->prepare("UPDATE posts SET status = 'resolved' WHERE id = :id AND user_id = :user_id AND deleted_at IS NULL");
        $statement->execute(['id' => $postId, 'user_id' => $userId]);

        $statement = $pdo->prepare("UPDATE conversations SET claim_status = 'rejected' WHERE post_id = :post_id AND id <> :id AND claim_status = 'pending'");
        $statement->execute(['post_id' => $postId, 'id' => $conversationId]);

        addMessage($claim, $userId, 'Klaim diterima. Yuk atur waktu dan tempat serah terima barang.');
    } elseif ($claimChanged) {
        addMessage($claim, $userId, 'Maaf, klaim ditolak karena ciri yang disebutkan tidak cocok.');
    }

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    throw $e;
}

writeActivityLog($decision === 'accept' ? 'claim.accept' : 'claim.reject', 'conversation_id=' . $conversationId . ' post_id=' . $postId);

$_SESSION['success_message'] = $decision === 'accept' ? 'Klaim diterima dan postingan ditandai selesai.' : 'Klaim ditolak.';
header('Location: ' . BASE_URL . '/conversation.php?id=' . $conversationId);
exit();
