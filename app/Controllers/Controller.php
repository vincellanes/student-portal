<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\HttpException;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AccessService;

abstract class Controller
{
    protected AccessService $access;

    public function __construct(protected App $app)
    {
        $this->access = new AccessService($app);
    }

    protected function user(): array
    {
        $u = $this->app->user();
        if ($u === null) {
            throw HttpException::unauthenticated();
        }
        return $u;
    }

    protected function render(string $template, array $data = [], string $active = '', int $status = 200): void
    {
        $user = $this->app->user();
        $html = View::render($template, $data + [
            'user'   => $user,
            'active' => $active,
            'flash'  => Session::takeFlash(),
            'activeSy' => $user ? $this->access->activeSchoolYear() : null,
        ], $user ? 'partials/layout' : 'partials/guest');
        Response::html($html, $status);
    }

    protected function dashboardPath(array $u): string
    {
        return match ($u['role']) {
            'learner' => '/learner/dashboard',
            'teacher' => '/teacher/dashboard',
            default   => '/admin/dashboard',
        };
    }
}
