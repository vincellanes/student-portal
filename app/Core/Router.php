<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Minimal method + path router. Patterns use {name} placeholders.
 * Each route carries a middleware list resolved by the App kernel.
 */
final class Router
{
    /** @var array<int,array{method:string,regex:string,handler:callable|array,middleware:array}> */
    private array $routes = [];

    /**
     * @param string|array $methods
     * @param callable|array $handler
     */
    public function add($methods, string $pattern, $handler, array $middleware = []): void
    {
        $regex = '#^' . preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[^/]+)', rtrim($pattern, '/') ?: '/') . '$#';
        foreach ((array) $methods as $m) {
            $this->routes[] = ['method' => strtoupper($m), 'regex' => $regex, 'handler' => $handler, 'middleware' => $middleware];
        }
    }

    /** @param callable|array $h */
    public function get(string $p, $h, array $mw = []): void { $this->add('GET', $p, $h, $mw); }
    /** @param callable|array $h */
    public function post(string $p, $h, array $mw = []): void { $this->add('POST', $p, $h, $mw); }
    /** @param callable|array $h */
    public function put(string $p, $h, array $mw = []): void { $this->add('PUT', $p, $h, $mw); }
    /** @param callable|array $h */
    public function patch(string $p, $h, array $mw = []): void { $this->add('PATCH', $p, $h, $mw); }
    /** @param callable|array $h */
    public function delete(string $p, $h, array $mw = []): void { $this->add('DELETE', $p, $h, $mw); }

    /** @return array{0:array,1:array<string,string>}|null  [route, params] or null; throws 405 if path exists with other method */
    public function match(string $method, string $path): ?array
    {
        $pathMatched = false;
        foreach ($this->routes as $r) {
            if (preg_match($r['regex'], $path, $m)) {
                $pathMatched = true;
                if ($r['method'] === $method || ($method === 'HEAD' && $r['method'] === 'GET')) {
                    $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
                    return [$r, $params];
                }
            }
        }
        if ($pathMatched) {
            throw new HttpException(405, 'method_not_allowed', 'Method not allowed.');
        }
        return null;
    }
}
