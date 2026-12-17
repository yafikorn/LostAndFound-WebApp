<?php
function cleanLogText($text, $maxLength = 500)
{
    $text = mb_scrub((string) $text, 'UTF-8');
    $text = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text);

    return mb_substr(trim($text), 0, $maxLength);
}

function writeActivityLog($action, $detail = '', $userId = null)
{
    global $pdo;

    if ($userId === null && isset($_SESSION['auth_user']['id'])) {
        $userId = (int) $_SESSION['auth_user']['id'];
    }

    $action = cleanLogText($action, 50);
    $detail = cleanLogText($detail);
    $ipAddress = cleanLogText(getClientIp(), 45);

    try {
        $statement = $pdo->prepare('INSERT INTO activity_logs (user_id, action, detail, ip_address) VALUES (:user_id, :action, :detail, :ip_address)');
        $statement->execute([
            'user_id' => $userId,
            'action' => $action,
            'detail' => $detail,
            'ip_address' => $ipAddress,
        ]);
    } catch (PDOException $e) {
        error_log('Activity log insert failed: ' . $e->getMessage());
    }

    $logLine = '[' . date('Y-m-d H:i:s') . '] ' . $action . ' user=' . ($userId ?? '-') . ' ip=' . $ipAddress . ' ' . $detail . "\n";
    file_put_contents(PROJECT_ROOT . '/storage/logs/activity.log', $logLine, FILE_APPEND | LOCK_EX);
}
