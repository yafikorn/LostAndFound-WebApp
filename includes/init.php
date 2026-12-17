<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', dirname(__DIR__) . '/storage/logs/php-error.log');
error_reporting(E_ALL);

$uploadTmpDir = ini_get('upload_tmp_dir') ?: sys_get_temp_dir();
ini_set('open_basedir', dirname(__DIR__) . DIRECTORY_SEPARATOR . PATH_SEPARATOR . rtrim($uploadTmpDir, '\\/') . DIRECTORY_SEPARATOR);

set_exception_handler(function ($exception) {
    error_log('Uncaught ' . get_class($exception) . ': ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine());

    if (!headers_sent()) {
        http_response_code(500);
    }

    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Terjadi kesalahan</title></head>'
        . '<body><h1>Terjadi kesalahan</h1><p>Server sedang bermasalah. Coba lagi beberapa saat lagi.</p></body></html>';
});

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

if (FORCE_HTTPS && !isHttpsRequest()) {
    header('Location: ' . APP_ORIGIN . ($_SERVER['REQUEST_URI'] ?? '/'), true, 302);
    exit();
}

require_once __DIR__ . '/headers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/logger.php';
require_once __DIR__ . '/rate_limit.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/post_helpers.php';
require_once __DIR__ . '/conversation.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST === [] && $_FILES === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        showErrorPage(413, 'Ukuran data yang dikirim terlalu besar. Foto maksimal 2 MB.');
    }

    if (!isValidCsrfRequest()) {
        writeActivityLog('security.csrf_failed', 'path=' . ($_SERVER['SCRIPT_NAME'] ?? '') . ' origin=' . ($_SERVER['HTTP_ORIGIN'] ?? '-'));
        showErrorPage(403, 'Sesi formulir sudah tidak berlaku. Muat ulang halaman lalu coba lagi.');
    }
}
