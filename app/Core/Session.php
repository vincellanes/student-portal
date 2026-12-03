<?php
declare(strict_types=1);

namespace App\Core;

/** Hardened session handling, inactivity timeout, flash messages and CSRF token. */
final class Session
{
    public static bool $expired = false;

    public static function start(array $cfg, Request $req): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        if ($cfg['secure'] === 'true' || $cfg['secure'] === '1') {
            $secure = true;
        } elseif ($cfg['secure'] === 'false' || $cfg['secure'] === '0') {
            $secure = false;
        } else {
            $secure = $req->isHttps();
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        session_name($cfg['name']);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => (base_path() ?: '') . '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $now = time();
        $idle = max(1, $cfg['idle_minutes']) * 60;
        if (isset($_SESSION['uid'], $_SESSION['last_seen']) && ($now - (int) $_SESSION['last_seen']) > $idle) {
            self::destroy();
            session_start();
            self::$expired = true;
        }
        $_SESSION['last_seen'] = $now;
    }

    public static function login(int $userId): void
    {
        session_regenerate_id(true);           // prevent session fixation
        $_SESSION = ['uid' => $userId, 'last_seen' => time(), 'csrf' => bin2hex(random_bytes(32))];
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000, 'path' => $p['path'], 'domain' => $p['domain'],
                'secure' => $p['secure'], 'httponly' => true, 'samesite' => $p['samesite'] ?? 'Lax',
            ]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function userId(): ?int
    {
        return isset($_SESSION['uid']) ? (int) $_SESSION['uid'] : null;
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }

    /** @return array<int,array{type:string,message:string}> */
    public static function takeFlash(): array
    {
        $f = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $f;
    }
}
