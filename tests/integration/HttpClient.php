<?php
declare(strict_types=1);

/** Cookie-aware HTTP client for integration tests (one instance = one browser session). */
final class HttpClient
{
    private string $jar;
    public string $csrf = '';

    private string $base;

    public function __construct(string $base)
    {
        $this->base = $base;
        $this->jar = tempnam(sys_get_temp_dir(), 'dtech-cj-');
    }

    public function __destruct()
    {
        @unlink($this->jar);
    }

    /** @return array{status:int,headers:array<string,string>,body:string,json:?array} */
    public function request(string $method, string $path, $body = null, array $headers = [], bool $withCsrf = true): array
    {
        $ch = curl_init($this->base . $path);
        $h = ['Accept: application/json, text/html'];
        if ($withCsrf && $method !== 'GET' && $this->csrf !== '') {
            $h[] = 'X-CSRF-Token: ' . $this->csrf;
        }
        if (is_array($body) && !isset($headers['multipart'])) {
            $h[] = 'Content-Type: application/json';
            $body = json_encode($body);
        }
        unset($headers['multipart']);
        foreach ($headers as $k => $v) {
            $h[] = "$k: $v";
        }
        $respHeaders = [];
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_HTTPHEADER => $h,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$respHeaders) {
                if (str_contains($line, ':')) {
                    [$k, $v] = explode(':', $line, 2);
                    $respHeaders[strtolower(trim($k))] = trim($v);
                }
                return strlen($line);
            },
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $out = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $json = json_decode($out, true);
        return ['status' => $status, 'headers' => $respHeaders, 'body' => $out, 'json' => is_array($json) ? $json : null];
    }

    public function get(string $p): array { return $this->request('GET', $p); }
    public function put(string $p, array $b): array { return $this->request('PUT', $p, $b); }
    public function post(string $p, $b = []): array { return $this->request('POST', $p, $b); }
    public function patch(string $p, array $b): array { return $this->request('PATCH', $p, $b); }
    public function delete(string $p): array { return $this->request('DELETE', $p, []); }
    public function upload(string $p, array $fields): array { return $this->request('POST', $p, $fields, ['multipart' => true]); }

    /** Convert an absolute redirect URL into an app path (strips a subfolder base like /dtech-portal). */
    public function appPath(string $location): string
    {
        $path = parse_url($location, PHP_URL_PATH) ?: '/';
        $base = rtrim((string) parse_url($this->base, PHP_URL_PATH), '/');
        return ($base !== '' && str_starts_with($path, $base)) ? (substr($path, strlen($base)) ?: '/') : $path;
    }

    public function refreshCsrf(string $path = '/login'): void
    {
        $r = $this->get($path);
        if (preg_match('/name="csrf-token" content="([^"]+)"/', $r['body'], $m) || preg_match('/name="_csrf" value="([^"]+)"/', $r['body'], $m)) {
            $this->csrf = html_entity_decode($m[1]);
        }
    }

    /** Form login; returns the redirect location. */
    public function login(string $identifier, string $password): array
    {
        $this->refreshCsrf('/login');
        $r = $this->request('POST', '/login', http_build_query(['_csrf' => $this->csrf, 'identifier' => $identifier, 'password' => $password]),
            ['Content-Type' => 'application/x-www-form-urlencoded'], false);
        if ($r['status'] === 303) {
            $this->refreshCsrf($this->appPath($r['headers']['location'] ?? '/'));
        }
        return $r;
    }
}
