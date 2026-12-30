<?php
require_once __DIR__ . '/timezone.php';
ini_set('display_errors', '0');
ini_set('log_errors', '1');
if (PHP_SAPI !== 'cli') {
    set_exception_handler(static function(Throwable $error): void {
        error_log(sprintf('Classic Events %s in %s line %d (%s)',get_class($error),basename($error->getFile()),$error->getLine(),$error->getCode()));
        if (!headers_sent()) {
            http_response_code(500);
            require __DIR__ . '/../error.php';
        }
    });
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: base-uri 'self'; object-src 'none'; frame-ancestors 'self'");
    if (preg_match('~/(?:Admin/|Vendor/|(?:profile|login|registration|book|cart|payment|receipt|favourite|notifications))~i', $_SERVER['SCRIPT_NAME'])) {
        header('X-Robots-Tag: noindex, nofollow, noarchive');
    }
    foreach ([$_GET, $_POST] as $input) {
        foreach ($input as $key=>$value) {
            if (is_array($value) || !mb_check_encoding((string)$value,'UTF-8') || str_contains((string)$value, "\0")) {
                http_response_code(400);
                require __DIR__.'/../error.php';
                exit;
            }
        }
    }
}
if (session_status() === PHP_SESSION_NONE) {
    $local = preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(?::\d+)?$/i', $_SERVER['HTTP_HOST'] ?? '') === 1;
    $https = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') == 443;
    $path = preg_replace('~/(?:Admin/|Vendor/)?[^/]*$~i', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    session_name('ClassicEventsSID');
    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');
    ini_set('session.gc_maxlifetime','3600');
    session_set_cookie_params(['lifetime'=>0, 'path'=>$path, 'httponly'=>true,'secure'=>$https || !$local,'samesite'=>'Lax']);
    session_start();
}
