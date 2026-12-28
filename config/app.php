<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');

function load_local_env(string $path): void
{
    if (!is_readable($path)) return;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if ($key !== '' && getenv($key) === false) putenv($key . '=' . $value);
    }
}

load_local_env(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

define('APP_NAME', 'TRICORE REAL ESTATE POS');
$host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['SERVER_PORT'] ?? '') === '443');
$scheme = $https ? 'https' : 'http';
define('APP_URL', rtrim(getenv('APP_URL') ?: ($scheme . '://' . $host), '/'));
$localHost = in_array(strtolower($host), ['localhost','127.0.0.1'], true);
define('BASE_PATH', rtrim(getenv('APP_BASE_PATH') ?: ($localHost ? '/Real Estate POS/public' : ''), '/'));
define('SESSION_NAME', 'tricore_pos_session');
define('UPLOAD_MAX_BYTES', 10 * 1024 * 1024);
define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'public');
define('STORAGE_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'storage');

