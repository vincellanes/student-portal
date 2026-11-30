<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\App;
use App\Core\HttpException;
use App\Core\RedirectException;
use App\Core\Request;
use App\Core\Session;

/** Requires an authenticated, active user; enforces first-login password change. */
final class Authenticate
{
    private const PASSWORD_CHANGE_ALLOWED = ['/password', '/logout'];

    public function handle(Request $req, App $app): void
    {
        $user = $app->user();
        if ($user === null) {
            if ($req->isApi()) {
                throw HttpException::unauthenticated(Session::$expired ? 'Your session expired. Please sign in again.' : 'Please sign in to continue.');
            }
            if (Session::$expired) {
                Session::flash('info', 'Your session expired due to inactivity. Please sign in again.');
            }
            throw new RedirectException('/login');
        }
        if ((int) $user['must_change_password'] === 1 && !in_array($req->path, self::PASSWORD_CHANGE_ALLOWED, true)) {
            if ($req->isApi()) {
                throw new HttpException(403, 'password_change_required', 'You must change your password before continuing.');
            }
            throw new RedirectException('/password');
        }
    }
}
