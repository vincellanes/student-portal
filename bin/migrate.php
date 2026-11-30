<?php
declare(strict_types=1);

/**
 * Creates the database if missing and applies database/migrations/*.sql once each.
 * Usage: php bin/migrate.php [--fresh]
 *   --fresh  drops ALL tables first (development only; refused in production).
 * (Local XAMPP users can instead open the site in a browser and use the Setup page.)
 */

if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}
$config = require dirname(__DIR__) . '/app/bootstrap.php';
$fresh = in_array('--fresh', $argv, true);
if ($fresh && $config['env'] === 'production') {
    fwrite(STDERR, "Refusing --fresh in production.\n");
    exit(1);
}
$migrator = new App\Core\Migrator($config['db'], dirname(__DIR__) . '/database/migrations');
try {
    $migrator->createDatabaseIfMissing();
} catch (Throwable $e) {
    // The app user may lack CREATE DATABASE; that's fine if the database already exists.
}
$db = new App\Core\Database($config['db']);
$done = $migrator->migrate($db->pdo(), $fresh);
if ($fresh) {
    echo "Dropped existing tables.\n";
}
foreach ($done as $name) {
    echo "Applying $name ... done\n";
}
echo $done ? count($done) . " migration(s) applied.\n" : "Nothing to migrate.\n";
