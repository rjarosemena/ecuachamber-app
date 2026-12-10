<?php
/**
 * Ecuachamber front controller. Every request (except files in assets/ and uploads/) comes here via .htaccess.
 * Local development: php -S localhost:8000 index.php   (run inside public_html)
 */
declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    // Let PHP's built-in server serve static files directly.
    $file = __DIR__ . urldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if (is_file($file) && preg_match('#^' . preg_quote(__DIR__, '#') . '/(assets|uploads)/|favicon\.ico$#', $file)) return false;
}

define('APP_DIR', __DIR__ . '/app');
define('PUBLIC_DIR', __DIR__);
require APP_DIR . '/bootstrap.php';
