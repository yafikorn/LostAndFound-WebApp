<?php
$envPath = __DIR__ . '/../.env';

if (!is_readable($envPath)) {
    error_log('.env file not found: ' . $envPath);
    http_response_code(500);
    exit('Configuration error.');
}

$config = [];
$envLines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

foreach ($envLines as $lineNumber => $envLine) {
    if ($lineNumber === 0) {
        $envLine = preg_replace('/^\xEF\xBB\xBF/', '', $envLine);
    }

    $envLine = trim($envLine);

    if ($envLine === '' || str_starts_with($envLine, '#') || !str_contains($envLine, '=')) {
        continue;
    }

    [$envKey, $envValue] = explode('=', $envLine, 2);
    $envKey = trim($envKey);
    $envValue = trim($envValue);

    if (strlen($envValue) >= 2 && ($envValue[0] === '"' || $envValue[0] === "'") && str_ends_with($envValue, $envValue[0])) {
        $envValue = substr($envValue, 1, -1);
    }

    $config[$envKey] = $envValue;
}

$appUrlParts = parse_url($config['APP_URL'] ?? '');

if (!is_array($appUrlParts) || !in_array($appUrlParts['scheme'] ?? '', ['http', 'https'], true) || empty($appUrlParts['host'])) {
    error_log('APP_URL in .env must be a full http(s) URL, for example https://localhost/lost-found');
    http_response_code(500);
    exit('Configuration error.');
}

define('PROJECT_ROOT', dirname(__DIR__));
define('APP_NAME', $config['APP_NAME'] ?? 'Lost & Found Kampus');
define('APP_ORIGIN', $appUrlParts['scheme'] . '://' . $appUrlParts['host'] . (isset($appUrlParts['port']) ? ':' . (int) $appUrlParts['port'] : ''));
define('BASE_URL', rtrim($appUrlParts['path'] ?? '', '/'));
define('FORCE_HTTPS', $appUrlParts['scheme'] === 'https');

date_default_timezone_set($config['APP_TIMEZONE'] ?? 'Asia/Jakarta');
mb_internal_encoding('UTF-8');
