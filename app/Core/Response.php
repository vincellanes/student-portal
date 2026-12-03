<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function securityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        // Private educational records: never cache in shared caches.
        header('Cache-Control: no-store, private');
        header('Pragma: no-cache');
    }

    /** @param mixed $data */
    public static function json($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /** @param mixed $data */
    public static function ok($data = null, int $status = 200): void
    {
        self::json(['ok' => true, 'data' => $data], $status);
    }

    public static function error(HttpException $e): void
    {
        $body = ['ok' => false, 'error' => ['code' => $e->errorCode, 'message' => $e->getMessage()]];
        if ($e->fields) {
            $body['error']['fields'] = $e->fields;
        }
        self::json($body, $e->status);
    }

    public static function redirect(string $to, int $status = 303): void
    {
        http_response_code($status);
        if (str_starts_with($to, '/') && !str_starts_with($to, '//')) {
            $to = base_path() . $to;
        }
        header('Location: ' . $to);
    }

    public static function html(string $html, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
    }
}
