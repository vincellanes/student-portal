<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\App;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Session;

/** Requires a valid CSRF token (header X-CSRF-Token or form field _csrf) on state-changing requests. */
final class VerifyCsrf
{
    public function handle(Request $req, App $app): void
    {
        if (in_array($req->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }
        $token = $req->header('X-CSRF-Token') ?? ($req->post['_csrf'] ?? null);
        if (!Session::verifyCsrf(is_string($token) ? $token : null)) {
            throw new HttpException(403, 'csrf_failed', 'Your session token is missing or expired. Refresh the page and try again.');
        }
        // Same-origin check as defence in depth when the browser sends Origin.
        $origin = $req->header('Origin');
        $host = $req->header('Host');
        if ($origin !== null && $host !== null && parse_url($origin, PHP_URL_HOST) !== parse_url('//' . $host, PHP_URL_HOST)) {
            throw new HttpException(403, 'csrf_failed', 'Cross-origin request rejected.');
        }
    }
}
