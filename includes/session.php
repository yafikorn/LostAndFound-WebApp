<?php
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
ini_set('session.sid_length', '48');
ini_set('session.sid_bits_per_character', '6');
ini_set('session.gc_maxlifetime', '1800');

session_save_path(PROJECT_ROOT . '/storage/sessions');
session_name('LFSESSID');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => BASE_URL === '' ? '/' : BASE_URL,
    'secure' => FORCE_HTTPS,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function resetSession()
{
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['started_at'] = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$idleTimeoutSeconds = 30 * 60;
$absoluteTimeoutSeconds = 8 * 60 * 60;
$sessionNow = time();
$lastActivity = $_SESSION['last_activity'] ?? $sessionNow;
$sessionStartedAt = $_SESSION['started_at'] ?? $sessionNow;

if ($sessionNow - $lastActivity > $idleTimeoutSeconds || $sessionNow - $sessionStartedAt > $absoluteTimeoutSeconds) {
    $wasLoggedIn = isset($_SESSION['auth_user']);
    resetSession();

    if ($wasLoggedIn) {
        $_SESSION['error_message'] = 'Sesi kamu sudah berakhir. Silakan login lagi.';
    }
} else {
    $_SESSION['last_activity'] = $sessionNow;
    $_SESSION['started_at'] = $sessionStartedAt;
}
