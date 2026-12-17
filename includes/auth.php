<?php
const PASSWORD_HASH_OPTIONS = ['cost' => 12];

const DUMMY_PASSWORD_HASH = '$2y$12$A.JMNfFVF9bj3SldksSwquBOg9wlZ4QxckAkQsM3MuV209DBVUqzS';

const COMMON_PASSWORDS = [
    'password', 'password1', 'password123', 'passw0rd', 'p@ssw0rd', '12345678', '123456789',
    '1234567890', '87654321', '11111111', '00000000', '123123123', 'qwerty123', 'qwertyuiop',
    'qwerty12', '1q2w3e4r', 'asdfghjkl', 'zxcvbnm123', 'iloveyou', 'admin123', 'abc12345',
    'abcd1234', 'letmein123', 'welcome1', 'sunshine', 'princess', 'football', 'baseball',
    'superman', 'starwars', 'whatever', 'trustno1', 'bismillah', 'sayangku', 'indonesia',
    'rahasia123', 'kampus123', 'mahasiswa', 'lostfound', 'lostandfound',
];

const LOGIN_WINDOW_SECONDS = 15 * 60;
const LOGIN_MAX_PER_ACCOUNT_AND_IP = 5;
const LOGIN_MAX_PER_IP = 20;
const LOGIN_MAX_PER_ACCOUNT = 30;

function getAuthUser()
{
    global $pdo;
    static $checked = false;
    static $authUser = null;

    if ($checked) {
        return $authUser;
    }

    $checked = true;
    $sessionUser = $_SESSION['auth_user'] ?? null;

    if (!is_array($sessionUser) || !isset($sessionUser['id'], $sessionUser['session_version'])) {
        return null;
    }

    $statement = $pdo->prepare('SELECT id, username, display_name, role, is_active, session_version FROM users WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $sessionUser['id']]);
    $userFound = $statement->fetch();

    if (!$userFound || (int) $userFound['is_active'] !== 1 || (int) $userFound['session_version'] !== (int) $sessionUser['session_version']) {
        resetSession();
        $_SESSION['error_message'] = 'Sesi kamu tidak berlaku lagi. Silakan login ulang.';
        return null;
    }

    $authUser = $userFound;
    return $authUser;
}

function isAdmin($user)
{
    return $user !== null && $user['role'] === 'admin';
}

function requireLogin()
{
    $authUser = getAuthUser();

    if ($authUser === null) {
        if (!isset($_SESSION['error_message'])) {
            $_SESSION['error_message'] = 'Silakan login dulu.';
        }
        header('Location: ' . BASE_URL . '/login.php');
        exit();
    }

    return $authUser;
}

function requireAdmin()
{
    $authUser = requireLogin();

    if (!isAdmin($authUser)) {
        writeActivityLog('security.forced_browsing', 'path=' . ($_SERVER['SCRIPT_NAME'] ?? ''));
        showErrorPage(403, 'Halaman ini hanya untuk admin.');
    }

    return $authUser;
}

function loginUser($user)
{
    session_regenerate_id(true);

    $_SESSION['auth_user'] = [
        'id' => (int) $user['id'],
        'session_version' => (int) $user['session_version'],
    ];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['started_at'] = time();
}

function logoutUser()
{
    $_SESSION = [];

    $cookieParams = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 3600,
            'path' => $cookieParams['path'],
            'secure' => $cookieParams['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]
    );

    session_destroy();
}

function hashPassword($password)
{
    return password_hash($password, PASSWORD_DEFAULT, PASSWORD_HASH_OPTIONS);
}

function checkPasswordPolicy($password, $username)
{
    if (mb_strlen($password) < 8) {
        return 'Password minimal 8 karakter.';
    }

    if (strlen($password) > 72) {
        return 'Password maksimal 72 karakter.';
    }

    if (in_array(mb_strtolower($password), COMMON_PASSWORDS, true)) {
        return 'Password ini terlalu umum dan mudah ditebak. Pilih yang lain.';
    }

    if ($username !== '' && mb_stripos($password, $username) !== false) {
        return 'Password tidak boleh mengandung username.';
    }

    return null;
}

function isLoginThrottled($usernameKey, $ipAddress)
{
    return isRateLimited('login_fail', 'pair:' . $usernameKey . '|' . $ipAddress, LOGIN_MAX_PER_ACCOUNT_AND_IP, LOGIN_WINDOW_SECONDS)
        || isRateLimited('login_fail', 'ip:' . $ipAddress, LOGIN_MAX_PER_IP, LOGIN_WINDOW_SECONDS)
        || isRateLimited('login_fail', 'user:' . $usernameKey, LOGIN_MAX_PER_ACCOUNT, LOGIN_WINDOW_SECONDS);
}

function recordFailedLogin($usernameKey, $ipAddress)
{
    addRateLimitHit('login_fail', 'pair:' . $usernameKey . '|' . $ipAddress);
    addRateLimitHit('login_fail', 'ip:' . $ipAddress);
    addRateLimitHit('login_fail', 'user:' . $usernameKey);
}

function clearFailedLogin($usernameKey, $ipAddress)
{
    clearRateLimit('login_fail', 'pair:' . $usernameKey . '|' . $ipAddress);
}
