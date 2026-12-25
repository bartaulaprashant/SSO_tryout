<?php

declare(strict_types=1);

use App\Config;

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

require_once BASE_PATH . '/src/Config.php';

$composerAutoload = BASE_PATH . '/vendor/autoload.php';
if (!is_file($composerAutoload)) {
    throw new RuntimeException('Composer dependencies are not installed. Run composer install.');
}
require_once $composerAutoload;

Config::load(BASE_PATH . '/.env');

if (Config::get('APP_ENV', 'development') === 'test') {
    Config::set('DB_NAME', Config::get('DB_TEST_NAME', 'basic_php_app_test'));
    Config::set('UPLOAD_DIR', Config::get('TEST_UPLOAD_DIR', 'storage/test-uploads'));
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = BASE_PATH . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

date_default_timezone_set('UTC');
error_reporting(E_ALL);
ini_set('display_errors', Config::bool('APP_DEBUG', false) ? '1' : '0');

set_error_handler(static function (
    int $severity,
    string $message,
    string $file,
    int $line
): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $e): void {
    error_log((string) $e);

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e->getMessage() . PHP_EOL);
        exit(1);
    }

    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    echo Config::bool('APP_DEBUG', false)
        ? '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>'
        : '<h1>500 Internal Server Error</h1>';
});

if (PHP_SAPI !== 'cli' && Config::get('APP_ENV', 'development') !== 'test') {
    $secure = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['SERVER_PORT'] ?? '') === '443';
    session_name('notes_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
