<?php
declare(strict_types=1);

/**
 * Loads .env (if present) and returns the application configuration array.
 * Real environment variables take precedence over .env values.
 */
function dtech_load_env(string $file): void
{
    if (!is_file($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        // strip inline comments and quotes
        if ($value !== '' && $value[0] !== '"' && $value[0] !== "'") {
            // a value that is only a comment (KEY=   # note) is empty
            $value = $value[0] === '#' ? '' : trim(preg_replace('/\s+#.*$/', '', $value));
        }
        $value = trim($value, "\"'");
        if (getenv($key) === false && !array_key_exists($key, $_ENV)) {
            // Some shared hosts (e.g. InfinityFree) disable or ignore putenv(),
            // so $_ENV is the source of truth for .env values; see env().
            $_ENV[$key] = $value;
            if (function_exists('putenv')) {
                @putenv("$key=$value");
            }
        }
    }
}

function env(string $key, ?string $default = null): ?string
{
    $v = getenv($key);
    if ($v === false) {
        $v = $_ENV[$key] ?? false;
    }
    return ($v === false || $v === '') ? $default : (string) $v;
}

$root = dirname(__DIR__);
dtech_load_env($root . '/.env');

$storage = env('REVIEWER_STORAGE', 'storage/reviewers');
if ($storage[0] !== '/') {
    $storage = $root . '/' . $storage;
}

return [
    'root'     => $root,
    'env'      => env('APP_ENV', 'production'),
    'debug'    => filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
    'url'      => env('APP_URL', ''),
    'timezone' => env('APP_TIMEZONE', 'Asia/Manila'),
    'db' => [
        'host'   => env('DB_HOST', '127.0.0.1'),
        'port'   => (int) env('DB_PORT', '3306'),
        'name'   => env('DB_NAME', 'dtech_portal'),
        'user'   => env('DB_USER', 'dtech_app'),
        'pass'   => env('DB_PASS', ''),
        'socket' => env('DB_SOCKET', ''),
    ],
    'session' => [
        'name'         => env('SESSION_NAME', 'dtech_session'),
        'idle_minutes' => (int) env('SESSION_IDLE_MINUTES', '30'),
        'secure'       => env('SESSION_SECURE_COOKIE', 'auto'),
    ],
    'login' => [
        'max_attempts'   => (int) env('LOGIN_MAX_ATTEMPTS', '5'),
        'window_minutes' => (int) env('LOGIN_WINDOW_MINUTES', '15'),
    ],
    'reviewers' => [
        'max_bytes' => (int) round(((float) env('REVIEWER_MAX_MB', '20')) * 1024 * 1024),
        'storage'   => $storage,
    ],
];
