<?php
declare(strict_types=1);

/**
 * Front controller — the only PHP entry point inside the public web root.
 * Static assets in public/assets are served directly by the web server.
 */

// Preflight: explain missing requirements in plain text instead of a blank HTTP 500.
// Keep this block free of PHP 8 syntax so it runs on old PHP versions too.
$dtechProblems = array();
if (version_compare(PHP_VERSION, '7.4.0', '<')) {
    $dtechProblems[] = 'PHP 7.4 or newer is required, but this server runs PHP ' . PHP_VERSION . '. Install a newer XAMPP (PHP 8.2 recommended).';
}
foreach (array('pdo_mysql', 'mbstring', 'fileinfo') as $dtechExt) {
    if (!extension_loaded($dtechExt)) {
        $dtechProblems[] = 'PHP extension "' . $dtechExt . '" is off. In C:\\xampp\\php\\php.ini remove the ";" before extension=' . $dtechExt . ' and restart Apache.';
    }
}
if ($dtechProblems) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "DTech Portal cannot start:\n\n- " . implode("\n- ", $dtechProblems) . "\n";
    exit;
}
// Any other startup crash: show the reason to visitors on this computer only.
register_shutdown_function(function () {
    $e = error_get_last();
    $local = in_array(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '', array('127.0.0.1', '::1'), true);
    if ($e && in_array($e['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true) && $local && !headers_sent()) {
        header('Content-Type: text/plain; charset=utf-8');
        echo "DTech Portal crashed while starting:\n\n" . $e['message'] . "\nin " . $e['file'] . ':' . $e['line'] . "\n";
    }
});

// The dev-server check below needs str_starts_with(), which PHP 7.4 lacks.
require dirname(__DIR__) . '/app/polyfills.php';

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
