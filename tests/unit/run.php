<?php
declare(strict_types=1);

/** Dependency-free PHP unit tests. Run: php tests/unit/run.php */

require dirname(__DIR__, 2) . "/app/polyfills.php";

spl_autoload_register(static function (string $c): void {
    $f = dirname(__DIR__, 2) . '/app/' . str_replace('\\', '/', substr($c, 4)) . '.php';
    if (str_starts_with($c, 'App\\') && is_file($f)) {
        require $f;
    }
});
require dirname(__DIR__, 2) . '/app/helpers.php';
require dirname(__DIR__, 2) . '/database/seeds/DevSeeder.php';

use App\Core\HttpException;
use App\Core\Validator;
use App\Services\HonorsCalculator as H;
use App\Services\PdfValidator;

$pass = 0;
$fail = 0;
function t(string $name, callable $fn): void
{
    global $pass, $fail;
    try {
        $fn();
        $pass++;
        echo "  ✔ $name\n";
    } catch (Throwable $e) {
        $fail++;
        echo "  ✘ $name — {$e->getMessage()}\n";
    }
}
function same($a, $b, string $m = ''): void
{
    if ($a !== $b) {
        throw new RuntimeException("$m expected " . var_export($a, true) . ' got ' . var_export($b, true));
    }
}

echo "HonorsCalculator\n";
t('final rating 90,92,94,96 = 93 (spec)', fn () => same(93, H::finalRating([90, 92, 94, 96])));
t('GWA 93,95,97 = 95 (spec)', fn () => same(95, H::gwa([93, 95, 97])));
t('half-up 91.5 → 92, 89.5 → 90', function () {
    same(92, H::finalRating([91, 92, 92, 91]));
    same(90, H::gwa([89, 90]));
});
t('missing quarter → null', fn () => same(null, H::finalRating([90, null, 90, 90])));
t('incomplete subject → null GWA', fn () => same(null, H::gwa([90, null])));
t('T08 tier boundaries', function () {
    foreach ([89 => 'none', 90 => 'honors', 94 => 'honors', 95 => 'high', 97 => 'high', 98 => 'highest', 100 => 'highest'] as $g => $k) {
        same($k, H::tier($g)['key'], "gwa $g");
    }
});

echo "Validator\n";
t('toInt strict', function () {
    same(5, Validator::toInt('5'));
    same(null, Validator::toInt('5.0'));
    same(null, Validator::toInt('5a'));
    same(null, Validator::toInt(5.5));
    same(null, Validator::toInt(true));
});
t('int range errors', function () {
    $v = new Validator(['q' => '101']);
    same(null, $v->int('q', 0, 100));
    same(true, isset($v->errors['q']));
    try {
        $v->throwIfInvalid();
        throw new RuntimeException('no exception');
    } catch (HttpException $e) {
        same(422, $e->status);
    }
});
t('string rejects control chars', function () {
    $v = new Validator(['s' => "abc\x01"]);
    same(null, $v->string('s'));
});

echo "PdfValidator\n";
$tmp = sys_get_temp_dir();
t('valid PDF accepted', function () use ($tmp) {
    $f = "$tmp/ok.pdf";
    file_put_contents($f, DevSeeder::makePdf('Test', ['x']));
    same(null, PdfValidator::check($f, 'ok.pdf', filesize($f), 1048576));
});
t('T14 executable renamed .pdf rejected', function () use ($tmp) {
    $f = "$tmp/evil.pdf";
    file_put_contents($f, "MZ\x90\x00" . str_repeat("\x00", 200) . 'This program cannot be run in DOS mode');
    same(true, PdfValidator::check($f, 'evil.pdf', filesize($f), 1048576) !== null);
});
t('polyglot with %PDF later in file rejected', function () use ($tmp) {
    $f = "$tmp/poly.pdf";
    file_put_contents($f, "MZ\x90\x00junk\n" . DevSeeder::makePdf('x', []));
    same(true, PdfValidator::check($f, 'poly.pdf', filesize($f), 1048576) !== null);
});
t('wrong extension rejected', function () use ($tmp) {
    $f = "$tmp/ok2.pdf";
    file_put_contents($f, DevSeeder::makePdf('Test', []));
    same(true, PdfValidator::check($f, 'ok.exe', filesize($f), 1048576) !== null);
});
t('oversize rejected', function () use ($tmp) {
    $f = "$tmp/ok3.pdf";
    file_put_contents($f, DevSeeder::makePdf('Test', []));
    same(true, PdfValidator::check($f, 'a.pdf', filesize($f), 100) !== null);
});
t('truncated PDF rejected', function () use ($tmp) {
    $f = "$tmp/trunc.pdf";
    file_put_contents($f, substr(DevSeeder::makePdf('Test', ['a']), 0, 300));
    same(true, PdfValidator::check($f, 'a.pdf', filesize($f), 1048576) !== null);
});
t('safeName strips paths and quotes', function () {
    same('passwd', PdfValidator::safeName('../../etc/passwd'));
    same('a_b.pdf', PdfValidator::safeName('a"b.pdf'));
});

echo "Helpers\n";
t('rating() shows em dash for null, never 0', function () {
    same('—', rating(null));
    same('0', rating(0));
});
t('mask_lrn', fn () => same('1365••••0001', mask_lrn('136500000001')));
t('e() escapes', fn () => same('&lt;script&gt;&quot;', e('<script>"')));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
