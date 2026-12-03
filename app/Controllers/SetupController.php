<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Migrator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuditService;
use App\Services\AuthService;

/**
 * One-click local installer (http://localhost/dtech-portal/setup).
 * Only available (1) from this computer (loopback IP) and (2) while the database has no users.
 * Afterwards it is permanently disabled and returns 404.
 */
final class SetupController extends Controller
{
    public static function isLocal(Request $req): bool
    {
        return in_array($req->ip(), ['127.0.0.1', '::1'], true);
    }

    /** null = no users table / no database yet; otherwise the number of users. */
    public static function userCount(App $app): ?int
    {
        try {
            return (int) $app->db->value('SELECT COUNT(*) FROM users');
        } catch (\PDOException $e) {
            if (in_array($e->errorInfo[1] ?? 0, [1049, 1146], true) || in_array((int) $e->getCode(), [1049, 1146], true)) {
                return null;
            }
            throw $e;
        }
    }

    private function guard(Request $req): void
    {
        if (!self::isLocal($req)) {
            throw HttpException::forbidden('Setup can only be run from the computer hosting the portal (http://localhost/…).');
        }
        try {
            $n = self::userCount($this->app);
        } catch (\PDOException $e) {
            return;   // cannot connect yet: show requirements page
        }
        if ($n !== null && $n > 0) {
            throw HttpException::notFound('The portal is already installed.');
        }
    }

    private function checks(): array
    {
        $root = $this->app->config['root'];
        $dbError = null;
        try {
            (new Migrator($this->app->config['db'], ''))->serverPdo();
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
        }
        $storage = $this->app->config['reviewers']['storage'];
        if (!is_dir($storage)) {
            @mkdir($storage, 0750, true);
        }
        return [
            ['PHP 7.4 or newer (8.2 recommended)', version_compare(PHP_VERSION, '7.4.0', '>='), 'You have PHP ' . PHP_VERSION . '. Update XAMPP.'],
            ['PHP extension pdo_mysql', extension_loaded('pdo_mysql'), 'Enable extension=pdo_mysql in php.ini and restart Apache.'],
            ['PHP extension fileinfo', extension_loaded('fileinfo'), 'Enable extension=fileinfo in php.ini and restart Apache.'],
            ['PHP extension mbstring', extension_loaded('mbstring'), 'Enable extension=mbstring in php.ini and restart Apache.'],
            ['storage/ folder is writable', is_writable($storage) && is_writable($root . '/storage/logs'), 'Give the web server write access to the storage folder.'],
            ['MySQL is running and reachable', $dbError === null, 'Start MySQL in the XAMPP Control Panel, then check DB_USER / DB_PASS in .env. (' . ($dbError ?? '') . ')'],
        ];
    }

    public function show(Request $req, array $errors = [], int $status = 200): void
    {
        $this->guard($req);
        $checks = $this->checks();
        $html = View::render('auth/setup', [
            'title' => 'Setup',
            'checks' => $checks,
            'ready' => !in_array(false, array_column($checks, 1), true),
            'db' => $this->app->config['db'],
            'allowDemo' => $this->app->config['env'] !== 'production',
            'errors' => $errors,
            'old' => $req->post,
        ], 'partials/guest');
        Response::html($html, $status);
    }

    public function install(Request $req): void
    {
        $this->guard($req);
        $mode = (string) ($req->post['mode'] ?? '');
        $nonProd = $this->app->config['env'] !== 'production';
        $school = $mode === 'school' && $nonProd;
        $demo = ($mode === 'demo' && $nonProd) || $school;

        $errors = [];
        if (!$demo) {
            $username = strtolower(trim((string) ($req->post['username'] ?? '')));
            $pass = (string) ($req->post['password'] ?? '');
            if (!preg_match('/^[a-z][a-z0-9._-]{2,63}$/', $username)) {
                $errors['username'] = 'Use 3–64 letters, digits, dots, dashes or underscores, starting with a letter.';
            }
            if ($p = AuthService::passwordProblem($pass)) {
                $errors['password'] = $p;
            } elseif (!hash_equals($pass, (string) ($req->post['password_confirm'] ?? ''))) {
                $errors['password_confirm'] = 'Passwords do not match.';
            }
            if ($errors) {
                $this->show($req, $errors, 422);
                return;
            }
        }

        try {
            $migrator = new Migrator($this->app->config['db'], $this->app->config['root'] . '/database/migrations');
            $migrator->createDatabaseIfMissing();
            $db = new Database($this->app->config['db']);
            $migrator->migrate($db->pdo());
            if ((int) $db->value('SELECT COUNT(*) FROM users') > 0) {
                throw HttpException::notFound('The portal is already installed.');
            }
            if ($school) {
                require_once $this->app->config['root'] . '/database/seeds/SchoolDemoSeeder.php';
                (new \SchoolDemoSeeder($db, $this->app->config['reviewers']['storage']))->run();
                Session::flash('success', 'Installed with the full school demo (5 sections × 30 learners). Every demo account uses the password ' . \DevSeeder::DEMO_PASSWORD . ' — try LRN ' . \SchoolDemoSeeder::firstLrn(3) . ' (Grade 9 – Bonifacio), adviser.aquino, teacher.reyes or ictadmin.');
            } elseif ($demo) {
                require_once $this->app->config['root'] . '/database/seeds/DevSeeder.php';
                (new \DevSeeder($db, $this->app->config['reviewers']['storage']))->run();
                Session::flash('success', 'Installed with demo data. Every demo account uses the password ' . \DevSeeder::DEMO_PASSWORD . ' — try LRN 136500000001 or ictadmin.');
            } else {
                $id = $db->insert(
                    'INSERT INTO users (username, password_hash, role, first_name, last_name, is_active, must_change_password) VALUES (?, ?, "admin", ?, ?, 1, 0)',
                    [$username, AuthService::hash($pass), 'ICT', 'Administrator']
                );
                (new AuditService($this->app))->log($id, 'user.create_admin_setup', 'user', $id, null, ['username' => $username, 'role' => 'admin']);
                Session::flash('success', 'Installed. Sign in with your new administrator account.');
            }
        } catch (HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->app->logException($e, $req);
            $this->show($req, ['form' => 'Installation failed: ' . $e->getMessage()], 500);
            return;
        }
        $_SESSION['db_ready'] = true;
        Response::redirect('/login');
    }
}
