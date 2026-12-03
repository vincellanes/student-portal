<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    public array $params = [];
    private ?array $json = null;

    public string $method;
    public string $path;
    public array $query;
    public array $post;
    public array $files;
    public array $server;

    public function __construct(string $method, string $path, array $query, array $post, array $files, array $server)
    {
        $this->method = $method;
        $this->path = $path;
        $this->query = $query;
        $this->post = $post;
        $this->files = $files;
        $this->server = $server;
    }

    /**
     * URL prefix when the app lives in a subfolder (e.g. http://localhost/dtech-portal).
     * Derived from SCRIPT_NAME; APP_BASE_PATH in .env overrides it. '' at a domain root.
     */
    public static function detectBase(array $server): string
    {
        $override = env('APP_BASE_PATH');
        if ($override !== null) {
            $b = '/' . trim($override, '/');
            return $b === '/' ? '' : self::cleanBase($b);
        }
        $uri = rawurldecode(parse_url($server['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $dir = rtrim(str_replace('\\', '/', dirname($server['SCRIPT_NAME'] ?? '/')), '/');
        foreach ([$dir, preg_replace('#/public$#', '', $dir)] as $cand) {
            if ($cand !== '' && ($uri === $cand || str_starts_with($uri, $cand . '/'))) {
                return self::cleanBase($cand);
            }
        }
        return '';
    }

    private static function cleanBase(string $b): string
    {
        return preg_match('#^(/[A-Za-z0-9._~-]+)+$#', $b) ? $b : '';
    }

    public static function fromGlobals(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $base = base_path();
        if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
            $path = substr($path, strlen($base));
        }
        $path = '/' . trim($path, '/');
        return new self($method, $path, $_GET, $_POST, $_FILES, $_SERVER);
    }

    public function isApi(): bool
    {
        return str_starts_with($this->path, '/api/');
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $this->server[$key] ?? null;
    }

    public function isHttps(): bool
    {
        return (!empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off')
            || (($this->server['SERVER_PORT'] ?? null) == 443);
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    /** Decoded JSON body; throws 400 for malformed JSON. */
    public function json(): array
    {
        if ($this->json !== null) {
            return $this->json;
        }
        $raw = file_get_contents('php://input') ?: '';
        if (trim($raw) === '') {
            return $this->json = [];
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw HttpException::badRequest('Request body must be a JSON object.');
        }
        return $this->json = $data;
    }

    /**
     * Merged input: JSON body (for API) or form fields.
     * @param mixed $default
     * @return mixed
     */
    public function input(string $key, $default = null)
    {
        $ct = $this->server['CONTENT_TYPE'] ?? '';
        if (str_contains($ct, 'application/json')) {
            return $this->json()[$key] ?? $default;
        }
        return $this->post[$key] ?? $default;
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    public function query(string $key, $default = null)
    {
        $v = $this->query[$key] ?? $default;
        return is_array($v) ? $default : $v;
    }

    public function param(string $key): string
    {
        return (string) ($this->params[$key] ?? '');
    }

    public function intParam(string $key): int
    {
        $v = $this->param($key);
        if (!ctype_digit($v) || (int) $v < 1) {
            throw HttpException::notFound();
        }
        return (int) $v;
    }
}
