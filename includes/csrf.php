<?php
if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function csrfInput()
{
    return '<input type="hidden" name="csrf-token" value="' . e($_SESSION['csrf_token']) . '">';
}

function isValidCsrfRequest()
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? null;
    $expectedOrigin = (isHttpsRequest() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '');

    if (is_string($origin) && $origin !== $expectedOrigin) {
        return false;
    }

    $sentToken = $_POST['csrf-token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    return is_string($sentToken) && is_string($sessionToken) && $sessionToken !== '' && hash_equals($sessionToken, $sentToken);
}
