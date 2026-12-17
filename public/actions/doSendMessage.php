<?php
require_once __DIR__ . '/../../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/messages.php');
    exit();
}

$authUser = requireLogin();
$userId = (int) $authUser['id'];

$conversationId = toPositiveInt($_POST['conversation-id'] ?? '');
$messageBody = cleanText($_POST['message-body'] ?? '');

$conversation = $conversationId === false ? null : findConversationForUser($conversationId, $userId);

if ($conversation === null) {
    if ($conversationId !== false) {
        logBlockedConversationAccess($conversationId);
    }
    showErrorPage(404, 'Percakapan tidak ditemukan.');
}

$errorMessage = null;

if ($conversation['post_deleted_at'] !== null) {
    $errorMessage = 'Postingan sudah dihapus, percakapan ini tidak bisa dibalas lagi.';
} elseif (!isValidText($messageBody, 1, 2000, true)) {
    $errorMessage = 'Pesan harus 1 sampai 2000 karakter.';
}

if ($errorMessage !== null) {
    $_SESSION['error_message'] = $errorMessage;
    header('Location: ' . BASE_URL . '/conversation.php?id=' . $conversationId);
    exit();
}

enforceRateLimit('message', 'user:' . $userId, 30, 300);

addMessage($conversation, $userId, $messageBody);

header('Location: ' . BASE_URL . '/conversation.php?id=' . $conversationId . '#akhir');
exit();
