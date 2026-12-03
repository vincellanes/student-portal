<?php
declare(strict_types=1);

namespace App\Core;

use App\Middleware\Authenticate;
use App\Middleware\RequireRole;
use App\Middleware\VerifyCsrf;
use App\Services\AuthService;
use Throwable;

/** Application kernel: routing, middleware pipeline, error handling. */
final class App
{
    public Database $db;
    public Router $router;
    public array $config;
    private ?array $user = null;
    private bool $userLoaded = false;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->db = new Database($config['db']);
        $this->router = new Router();
        View::$dir = $config['root'] . '/app/Views';
    }

    /** The authenticated, active user (with learner_id when role=learner) or null. */
    public function user(): ?array
    {
        if (!$this->userLoaded) {
            $this->userLoaded = true;
            $uid = Session::userId();
            $this->user = $uid ? (new AuthService($this))->loadUser($uid) : null;
            if ($uid && $this->user === null) {
                Session::destroy();   // deactivated or removed account
            }
        }
        return $this->user;
    }

    public function forgetUser(): void
    {
        $this->user = null;
        $this->userLoaded = false;
    }

    public function handle(Request $req): void
    {
        Response::securityHeaders();
        try {
            Session::start($this->config['session'], $req);
            $this->ensureInstalled($req);
            $match = $this->router->match($req->method, $req->path);
            if ($match === null) {
                throw HttpException::notFound('Page not found.');
            }
            [$route, $params] = $match;
            $req->params = $params;

            // CSRF protection for every state-changing request.
            (new VerifyCsrf())->handle($req, $this);

            foreach ($route['middleware'] as $mw) {
                if ($mw === 'auth') {
                    (new Authenticate())->handle($req, $this);
                } elseif (str_starts_with($mw, 'role:')) {
                    (new RequireRole(explode(',', substr($mw, 5))))->handle($req, $this);
                }
            }

            $handler = $route['handler'];
            if (is_array($handler)) {
                [$class, $method] = $handler;
                (new $class($this))->$method($req);
            } else {
                $handler($req, $this);
            }
        } catch (RedirectException $r) {
            if ($req->isApi() && $r->to === '/setup') {
                Response::error(new HttpException(503, 'not_installed', 'The portal has not been set up yet.'));
                return;
            }
            Response::redirect($r->to);
        } catch (HttpException $e) {
            $this->renderError($req, $e);
        } catch (\PDOException $e) {
            // Constraint violations surface as 409/422 instead of a raw 500.
            $state = $e->errorInfo[1] ?? 0;
            if (in_array($state, [1049, 1146], true) && \App\Controllers\SetupController::isLocal($req)) {
                unset($_SESSION['db_ready']);
                Response::redirect('/setup');
            } elseif (in_array($state, [1062], true)) {
                $this->renderError($req, HttpException::conflict('A record with the same unique values already exists.'));
            } elseif (in_array($state, [1451, 1452], true)) {
                $this->renderError($req, HttpException::conflict('This change conflicts with related records.'));
            } elseif (in_array($state, [3819, 4025, 1264], true)) {
                $this->renderError($req, HttpException::invalid([], 'A value is outside the allowed range.'));
            } else {
                $this->logException($e, $req);
                $this->renderError($req, new HttpException(500, 'server_error', 'An unexpected error occurred. Please try again.'));
            }
        } catch (Throwable $e) {
            $this->logException($e, $req);
            $this->renderError($req, new HttpException(500, 'server_error', 'An unexpected error occurred. Please try again.'));
        }
    }

    /**
     * Until the database exists and has at least one account, send local visitors to /setup.
     * The result is cached in the session so normal requests cost nothing extra.
     */
    private function ensureInstalled(Request $req): void
    {
        if ($req->path === '/setup' || !empty($_SESSION['db_ready'])) {
            return;
        }
        try {
            $n = \App\Controllers\SetupController::userCount($this);
        } catch (\PDOException $e) {
            if (\App\Controllers\SetupController::isLocal($req)) {
                throw new RedirectException('/setup');   // MySQL not running / wrong credentials
            }
            throw $e;
        }
        if ($n === null || $n === 0) {
            if (\App\Controllers\SetupController::isLocal($req)) {
                throw new RedirectException('/setup');
            }
            throw new HttpException(503, 'not_installed', 'The portal has not been set up yet.');
        }
        $_SESSION['db_ready'] = true;
    }

    private function renderError(Request $req, HttpException $e): void
    {
        if ($req->isApi() || str_contains((string) $req->header('Accept'), 'application/json')) {
            Response::error($e);
            return;
        }
        if ($e->status === 401) {
            Response::redirect('/login');
            return;
        }
        $user = null;
        try {
            $user = $this->user();
        } catch (Throwable $ignored) {
        }
        // Show the real active school year in the top bar on error pages, or hide the chip if it cannot be read.
        $activeSy = null;
        if ($user) {
            try {
                $activeSy = (new \App\Services\AccessService($this))->activeSchoolYear();
            } catch (Throwable $ignored) {
            }
        }
        switch ($e->status) {
            case 403: $headline = 'You don\'t have access to this page'; break;
            case 404: $headline = 'We couldn\'t find that page'; break;
            case 405: $headline = 'That action isn\'t allowed here'; break;
            case 409: $headline = 'That change conflicts with existing records'; break;
            case 422: $headline = 'Some of the details aren\'t valid'; break;
            default: $headline = 'Something went wrong';
        }
        switch ($e->status) {
            case 403: $titleLabel = 'Access denied'; break;
            case 404: $titleLabel = 'Not found'; break;
            case 409: $titleLabel = 'Conflict'; break;
            case 422: $titleLabel = 'Invalid input'; break;
            case 405: $titleLabel = 'Method not allowed'; break;
            default: $titleLabel = 'Something went wrong';
        }
        $message = $e->getMessage();
        if ($e->status === 404 && in_array(rtrim($message, '.'), ['Page not found', 'Not found'], true)) {
            $message = 'The address may be mistyped, or the page may have moved.';
        }
        $html = View::render('errors/error', [
            'headline' => $headline,
            'activeSy' => $activeSy,
            'hideSyChip' => $activeSy === null,
            'title'  => $e->status . ' — ' . $titleLabel,
            'status' => $e->status,
            'message' => $message,
            'user'   => $user,
            'active' => '',
        ], $user ? 'partials/layout' : 'partials/guest');
        Response::html($html, $e->status);
    }

    public function logException(Throwable $e, ?Request $req = null): void
    {
        $line = sprintf(
            "[%s] %s: %s in %s:%d | %s %s\n",
            gmdate('Y-m-d H:i:s'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $req !== null ? $req->method : '-',
            $req !== null ? $req->path : '-'
        );
        @file_put_contents($this->config['root'] . '/storage/logs/app.log', $line, FILE_APPEND | LOCK_EX);
        if ($this->config['debug']) {
            error_log($line . $e->getTraceAsString());
        }
    }
}
