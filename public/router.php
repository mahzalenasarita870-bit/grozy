<?php
/**
 * Polyfill mb_split for Wasmer PHP WASI builds without Oniguruma mbregex.
 */
if (!function_exists('mb_split')) {
    function mb_split(string $pattern, string $string, int $limit = -1): array|false
    {
        $delimiter = '/';
        $pcrePattern = $delimiter . str_replace($delimiter, '\\' . $delimiter, $pattern) . $delimiter . 'u';
        $result = preg_split($pcrePattern, $string, $limit);
        return $result === false ? false : $result;
    }
}

/**
 * Prepare writable temp paths for Blade views & SQLite on ephemeral/RO WASI filesystems.
 */
if (getenv('VIEW_COMPILED_PATH') && !is_dir(getenv('VIEW_COMPILED_PATH'))) {
    @mkdir(getenv('VIEW_COMPILED_PATH'), 0777, true);
}

$dbPath = getenv('DB_DATABASE');
if ($dbPath === '/tmp/database.sqlite' && !file_exists($dbPath)) {
    $seedDb = dirname(__DIR__) . '/database/database.sqlite';
    if (file_exists($seedDb)) {
        @copy($seedDb, $dbPath);
    }
}

/**
 * Front-controller router for PHP built-in server & Wasmer Edge.
 * Serves existing static files directly and routes all others through Laravel.
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$publicPath = __DIR__ . $uri;

if ($uri !== '/' && is_file($publicPath)) {
    return false;
}

require_once __DIR__ . '/index.php';
