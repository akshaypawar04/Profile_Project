<?php
require_once __DIR__ . '/../app/timezone.php';

function ce_connect(): mysqli
{
    $path = getenv('CE_DB_CONFIG_FILE') ?: dirname(__DIR__, 3) . '/private/classic-events-db.ini';
    $private = is_readable($path) ? parse_ini_file($path, false, INI_SCANNER_RAW) : [];
    $option = static function (string $name, string $default = '') use ($private): string {
        $env = getenv($name);
        return $env !== false ? $env : ($private[$name] ?? $default);
    };
    $user = $option('CE_USER');
    $password = getenv('CE_USER') !== false ? (getenv('CE_PASSWORD') ?: '') : $option('CE_PASSWORD');
    $db = $option('CE_DB_NAME', 'classic_events');
    if ($user === '' || !preg_match('/^[a-zA-Z0-9_]+$/D', $db)) {
        throw new RuntimeException('Check the private database configuration.');
    }
    $connection = mysqli_connect($option('CE_HOST', '127.0.0.1'), $user, $password, $db, (int)$option('CE_PORT', '3307'));
    if (!$connection) throw new RuntimeException('Database unavailable.', mysqli_connect_errno());
    if (!$connection->set_charset('utf8mb4') || !$connection->query("SET time_zone='+05:30'")) {
        throw new RuntimeException('Database unavailable.');
    }
    return $connection;
}
ini_set('display_errors', '0');
try {
    $con = ce_connect();
} catch (Throwable $error) {
    error_log('Classic Events database connection failed (code ' . $error->getCode() . ').');
    if (PHP_SAPI === 'cli') exit(1);
    http_response_code(503);
    require __DIR__ . '/../error.php';
    exit;
}
