<?php
declare(strict_types=1);

/**
 * Front controller — the only PHP entry point inside the public web root.
 * Static assets in public/assets are served directly by the web server.
 */

// Allow PHP's built-in dev server to serve existing static files.
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $file = __DIR__ . $path;
    if ($path !== '/' && is_file($file) && str_starts_with(realpath($file), __DIR__ . '/assets/')) {
        return false;
    }
}

$config = require dirname(__DIR__) . '/app/bootstrap.php';
define('BASE_PATH', App\Core\Request::detectBase($_SERVER));

$app = new App\Core\App($config);
$router = $app->router;
require dirname(__DIR__) . '/routes/web.php';
require dirname(__DIR__) . '/routes/api.php';

$app->handle(App\Core\Request::fromGlobals());
