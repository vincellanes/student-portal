<?php
declare(strict_types=1);

// Must come first: config/config.php and the autoloader use str_contains()/str_starts_with().
require __DIR__ . '/polyfills.php';

// PSR-4 style autoloader for the App\ namespace.
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

$config = require dirname(__DIR__) . '/config/config.php';
$GLOBALS['dtech_config'] = $config;

date_default_timezone_set('UTC');   // store/compute in UTC; display via local_dt()
mb_internal_encoding('UTF-8');
ini_set('display_errors', $config['debug'] ? '1' : '0');
error_reporting(E_ALL);

require __DIR__ . '/helpers.php';

return $config;
