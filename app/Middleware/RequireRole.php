<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\App;
use App\Core\HttpException;
use App\Core\Request;

/** Restricts a route to the listed roles. Must run after Authenticate. */
final class RequireRole
{
    private array $roles;

    /** @param string[] $roles */
    public function __construct(array $roles)
    {
        $this->roles = $roles;
    }

    public function handle(Request $req, App $app): void
    {
        $user = $app->user();
        if ($user === null) {
            throw HttpException::unauthenticated();
        }
        if (!in_array($user['role'], $this->roles, true)) {
            throw HttpException::forbidden();
        }
    }
}
