<?php
declare(strict_types=1);

/**
 * Loads SYNTHETIC demo data (development only).
 * Usage: php bin/migrate.php --fresh && php bin/seed.php            (small dataset)
 *        php bin/migrate.php --fresh && php bin/seed.php --school   (5 sections x 30 learners)
 */

if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}
$config = require dirname(__DIR__) . '/app/bootstrap.php';
if ($config['env'] === 'production') {
    fwrite(STDERR, "Refusing to seed demo data when APP_ENV=production.\n");
    exit(1);
}
require dirname(__DIR__) . '/database/seeds/DevSeeder.php';
$school = in_array('--school', $argv ?? [], true);
if ($school) {
    require dirname(__DIR__) . '/database/seeds/SchoolDemoSeeder.php';
}

$db = new App\Core\Database($config['db']);
if ((int) $db->value('SELECT COUNT(*) FROM users') > 0) {
    fwrite(STDERR, "Database already has users. Run `php bin/migrate.php --fresh` first.\n");
    exit(1);
}
if ($school) {
    $t0 = microtime(true);
    (new SchoolDemoSeeder($db, $config['reviewers']['storage']))->run();
    $c = fn (string $sql) => (int) $db->value($sql);
    printf("Synthetic school demo loaded in %.1fs: %d accounts, %d learners, %d sections, %d class mappings, %d grade rows, %d reviewers.\n",
        microtime(true) - $t0, $c('SELECT COUNT(*) FROM users'), $c('SELECT COUNT(*) FROM learners'), $c('SELECT COUNT(*) FROM sections'),
        $c('SELECT COUNT(*) FROM section_subjects'), $c('SELECT COUNT(*) FROM quarterly_grades'), $c('SELECT COUNT(*) FROM reviewers'));
    echo "All accounts use password: " . DevSeeder::DEMO_PASSWORD . "\n";
    echo "  Admin:    ictadmin\n";
    echo "  Advisers: adviser.santos (7-Rizal), adviser.garcia (8-Mabini), adviser.villanueva (9-Bonifacio), adviser.mendoza (10-Luna), adviser.aquino (10-Jacinto)\n";
    echo "  Teachers: teacher.reyes (English), teacher.cruz (MAPEH)\n";
    echo "  Learners (first LRN per section): ";
    echo implode(', ', array_map(fn ($k) => SchoolDemoSeeder::firstLrn($k) . ' (' . SchoolDemoSeeder::SECTIONS[$k][0] . '-' . SchoolDemoSeeder::SECTIONS[$k][1] . ')', array_keys(SchoolDemoSeeder::SECTIONS))) . "\n";
    exit(0);
}
(new DevSeeder($db, $config['reviewers']['storage']))->run();

echo "Synthetic demo data loaded. All demo accounts use password: " . DevSeeder::DEMO_PASSWORD . "\n";
echo "  Admin:    ictadmin\n  Advisers: adviser.santos (10-Rizal), adviser.garcia (8-Mabini)\n";
echo "  Teachers: teacher.reyes, teacher.cruz\n  Learners: LRN 136500000001 … 136500000006 (Grade 10), 136500000011 … 136500000014 (Grade 8)\n";
echo "  (LRN 136500000002 must change password on first login.)\n";
