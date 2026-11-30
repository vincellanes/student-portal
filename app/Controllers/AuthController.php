<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuditService;
use App\Services\AuthService;

final class AuthController extends Controller
{
    public function home(Request $req): void
    {
        $u = $this->app->user();
        Response::redirect($u ? $this->dashboardPath($u) : '/login');
    }

    public function showLogin(Request $req, array $errors = [], string $identifier = '', int $status = 200): void
    {
        if ($u = $this->app->user()) {
            Response::redirect($this->dashboardPath($u));
            return;
        }
        $html = View::render('auth/login', [
            'errors' => $errors,
            'identifier' => $identifier,
            'flash' => Session::takeFlash(),
            'title' => 'Sign in',
        ], 'partials/guest');
        Response::html($html, $status);
    }

    public function login(Request $req): void
    {
        $identifier = (string) ($req->post['identifier'] ?? '');
        $password = (string) ($req->post['password'] ?? '');
        $result = (new AuthService($this->app))->attempt($identifier, $password, $req->ip());

        if ($result['status'] === 'throttled') {
            $this->showLogin($req, ['form' => 'Too many sign-in attempts. Please wait a few minutes and try again.'], $identifier, 429);
            return;
        }
        if ($result['status'] !== 'ok') {
            // Generic message: never reveal whether the LRN/username exists.
            $this->showLogin($req, ['form' => 'The LRN/username or password is incorrect.'], $identifier, 401);
            return;
        }
        $user = $result['user'];
        Session::login((int) $user['user_id']);
        $this->app->forgetUser();
        (new AuditService($this->app))->log((int) $user['user_id'], 'auth.login', 'user', (int) $user['user_id'], null, null);
        Response::redirect((int) $user['must_change_password'] === 1 ? '/password' : $this->dashboardPath($user));
    }

    public function logout(Request $req): void
    {
        Session::destroy();
        session_start();
        Session::flash('success', 'You have signed out.');
        Response::redirect('/login');
    }

    public function showPassword(Request $req, array $errors = [], int $status = 200): void
    {
        $this->render('auth/password', [
            'title' => 'Change password',
            'errors' => $errors,
            'forced' => (int) $this->user()['must_change_password'] === 1,
        ], '', $status);
    }

    public function changePassword(Request $req): void
    {
        $u = $this->user();
        $errors = (new AuthService($this->app))->changePassword(
            (int) $u['user_id'],
            (string) ($req->post['current_password'] ?? ''),
            (string) ($req->post['new_password'] ?? ''),
            (string) ($req->post['confirm_password'] ?? '')
        );
        if ($errors) {
            $this->showPassword($req, $errors, 422);
            return;
        }
        session_regenerate_id(true);
        Session::flash('success', 'Your password has been updated.');
        $this->app->forgetUser();
        Response::redirect($this->dashboardPath($u));
    }
}
