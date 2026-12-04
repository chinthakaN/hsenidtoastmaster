<?php
// Loaded by index.php for every request.
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$configFile = APP_ROOT . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Site not configured: copy config.sample.php to config.php and fill in the database details.');
}
$GLOBALS['config'] = require $configFile;

date_default_timezone_set($GLOBALS['config']['timezone'] ?? 'Asia/Colombo');
ini_set('display_errors', !empty($GLOBALS['config']['debug']) ? '1' : '0');
error_reporting(E_ALL);

require APP_ROOT . '/app/helpers.php';
require APP_ROOT . '/app/db.php';
require APP_ROOT . '/app/auth.php';
require APP_ROOT . '/app/agenda.php';
require APP_ROOT . '/app/slides.php';

set_exception_handler(function (Throwable $e) {
    error_log('[toastmasters] ' . $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (!empty($GLOBALS['config']['debug'])) {
        echo '<pre>' . e((string)$e) . '</pre>';
    } else {
        echo '<h1>Something went wrong</h1><p>Please try again. If it keeps happening, tell the club admin.</p>';
    }
});

start_session();

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
