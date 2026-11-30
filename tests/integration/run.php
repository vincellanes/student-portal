<?php
declare(strict_types=1);

/**
 * Integration / acceptance tests (SPECS §11) against a running server and a FRESH synthetic database.
 *
 * Usage:
 *   php bin/migrate.php --fresh && php bin/seed.php
 *   php -S 127.0.0.1:8000 -t public public/index.php &
 *   php tests/integration/run.php [base_url]
 *
 * WARNING: mutates data. Never point at production.
 */

require __DIR__ . '/HttpClient.php';
$config = require dirname(__DIR__, 2) . '/app/bootstrap.php';
if ($config['env'] === 'production') {
    fwrite(STDERR, "Refusing to run integration tests with APP_ENV=production.\n");
    exit(1);
}
$db = new App\Core\Database($config['db']);
$BASE = $argv[1] ?? (getenv('TEST_BASE_URL') ?: 'http://127.0.0.1:8000');
const PW = 'DTechDemo2026';

$results = [];
$current = '';
function test(string $name, callable $fn): void
{
    global $results, $current;
    $current = $name;
    try {
        $fn();
        $results[] = [$name, true, ''];
        echo "  \033[32m✔\033[0m $name\n";
    } catch (Throwable $e) {
        $results[] = [$name, false, $e->getMessage()];
        echo "  \033[31m✘ $name\033[0m\n      " . $e->getMessage() . "\n";
    }
}
function ok(bool $cond, string $msg): void
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}
function eq(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(($msg ? "$msg: " : '') . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}
function client(): HttpClient
{
    global $BASE;
    return new HttpClient($BASE);
}
function as_user(string $id): HttpClient
{
    $c = client();
    $r = $c->login($id, PW);
    ok($r['status'] === 303, "login $id failed with status {$r['status']}");
    return $c;
}

// IDs from the synthetic seed
$learnerA = (int) $db->value('SELECT learner_id FROM learners WHERE lrn = "136500000001"');
$learnerB = (int) $db->value('SELECT learner_id FROM learners WHERE lrn = "136500000003"');
$syCur = (int) $db->value('SELECT sy_id FROM school_years WHERE is_active = 1');
$sub = fn (string $code) => (int) $db->value('SELECT subject_id FROM subjects WHERE subject_code = ?', [$code]);
$mapping = fn (string $section, int $grade, string $code) => (int) $db->value(
    'SELECT ss.mapping_id FROM section_subjects ss JOIN sections s ON s.section_id = ss.section_id JOIN subjects sub ON sub.subject_id = ss.subject_id
      WHERE s.name = ? AND s.grade_level = ? AND sub.subject_code = ? AND s.sy_id = ?', [$section, $grade, $code, $GLOBALS['syCur']]);

foreach (glob(__DIR__ . '/suites/*.php') as $suite) {
    echo "\n" . basename($suite, '.php') . "\n";
    require $suite;
}

$failed = array_filter($results, fn ($r) => !$r[1]);
echo "\n" . count($results) . ' tests, ' . (count($results) - count($failed)) . ' passed, ' . count($failed) . " failed\n";
exit($failed ? 1 : 0);
