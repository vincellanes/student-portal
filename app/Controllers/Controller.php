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

    protected App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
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

    /** Pages that carry their own school-year select. The topbar school-year pill would show the year twice, so the layout hides it there. */
    private const OWN_SY_SELECT = [
        'admin/grade_locks', 'admin/rosters', 'admin/subjects',
        'teacher/grades', 'learner/grades', 'learner/calculator',
    ];

    protected function render(string $template, array $data = [], string $active = '', int $status = 200): void
    {
        $user = $this->app->user();
        $html = View::render($template, $data + [
            'user'   => $user,
            'active' => $active,
            'flash'  => Session::takeFlash(),
            'activeSy' => $user ? $this->access->activeSchoolYear() : null,
            'hideSyPill' => in_array($template, self::OWN_SY_SELECT, true),
        ], $user ? 'partials/layout' : 'partials/guest');
        Response::html($html, $status);
    }

    protected function dashboardPath(array $u): string
    {
        switch ($u['role']) {
            case 'learner': return '/learner/dashboard';
            case 'teacher': return '/teacher/dashboard';
            default:        return '/admin/dashboard';
        }
    }
}
