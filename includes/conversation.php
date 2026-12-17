<?php
function findConversationForUser($conversationId, $userId)
{
    global $pdo;

    $statement = $pdo->prepare(
        'SELECT conversations.*, posts.title AS post_title, posts.type AS post_type, posts.status AS post_status,
                posts.secret_detail, posts.deleted_at AS post_deleted_at,
                starters.username AS starter_username, starters.display_name AS starter_name,
                owners.username AS owner_username, owners.display_name AS owner_name
           FROM conversations
           JOIN posts ON posts.id = conversations.post_id
           JOIN users AS starters ON starters.id = conversations.starter_id
           JOIN users AS owners ON owners.id = conversations.owner_id
          WHERE conversations.id = :conversation_id
            AND (conversations.starter_id = :starter_id OR conversations.owner_id = :owner_id)
          LIMIT 1'
    );
    $statement->execute([
        'conversation_id' => $conversationId,
        'starter_id' => $userId,
        'owner_id' => $userId,
    ]);

    return $statement->fetch() ?: null;
}

function logBlockedConversationAccess($conversationId)
{
    global $pdo;

    $statement = $pdo->prepare('SELECT id FROM conversations WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $conversationId]);

    if ($statement->fetch()) {
        writeActivityLog('security.idor_blocked', 'conversation_id=' . $conversationId);
    }
}

function countUnreadMessages($userId)
{
    global $pdo;

    $statement = $pdo->prepare(
        'SELECT COUNT(*)
           FROM messages
           JOIN conversations ON conversations.id = messages.conversation_id
          WHERE messages.sender_id <> :sender_id
            AND ((conversations.starter_id = :starter_id AND messages.id > conversations.starter_last_read_id)
              OR (conversations.owner_id = :owner_id AND messages.id > conversations.owner_last_read_id))'
    );
    $statement->execute(['sender_id' => $userId, 'starter_id' => $userId, 'owner_id' => $userId]);

    return (int) $statement->fetchColumn();
}

function getLastReadColumn($conversation, $userId)
{
    return (int) $conversation['starter_id'] === (int) $userId ? 'starter_last_read_id' : 'owner_last_read_id';
}

function markConversationRead($conversation, $userId)
{
    global $pdo;

    $lastReadColumn = getLastReadColumn($conversation, $userId);
    $statement = $pdo->prepare(
        "UPDATE conversations
            SET {$lastReadColumn} = (SELECT COALESCE(MAX(id), 0) FROM messages WHERE conversation_id = :message_conversation_id)
          WHERE id = :conversation_id"
    );
    $statement->execute([
        'message_conversation_id' => $conversation['id'],
        'conversation_id' => $conversation['id'],
    ]);
}

function addMessage($conversation, $senderId, $messageBody)
{
    global $pdo;

    $statement = $pdo->prepare('INSERT INTO messages (conversation_id, sender_id, body) VALUES (:conversation_id, :sender_id, :body)');
    $statement->execute([
        'conversation_id' => $conversation['id'],
        'sender_id' => $senderId,
        'body' => $messageBody,
    ]);
    $messageId = (int) $pdo->lastInsertId();

    $lastReadColumn = getLastReadColumn($conversation, $senderId);
    $statement = $pdo->prepare("UPDATE conversations SET {$lastReadColumn} = :message_id, updated_at = NOW() WHERE id = :conversation_id");
    $statement->execute(['message_id' => $messageId, 'conversation_id' => $conversation['id']]);
}
