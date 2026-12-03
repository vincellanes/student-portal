<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\AdminService;

/** POST/PATCH/DELETE /api/admin/{resource}[/{id}] — authorized roster, mapping and account changes. */
final class AdminApiController extends Controller
{
    private function service(): AdminService
    {
        return new AdminService($this->app);
    }

    public function create(Request $req): void
    {
        $u = $this->user();
        $in = $req->json();
        $s = $this->service();
        switch ($req->param('resource')) {
            case 'school-years': $data = $s->createSchoolYear($u, $in); break;
            case 'sections':     $data = $s->createSection($u, $in); break;
            case 'subjects':     $data = $s->createSubject($u, $in); break;
            case 'mappings':     $data = $s->createMapping($u, $in); break;
            case 'enrollments':  $data = $s->enroll($u, $in); break;
            case 'users':        $data = $s->createUser($u, $in); break;
            default:             throw HttpException::notFound();
        }
        Response::ok($data, 201);
    }

    public function update(Request $req): void
    {
        $u = $this->user();
        $id = $req->intParam('id');
        $in = $req->json();
        $s = $this->service();
        switch ($req->param('resource')) {
            case 'school-years': $data = $s->updateSchoolYear($u, $id, $in); break;
            case 'sections':     $data = $s->updateSection($u, $id, $in); break;
            case 'subjects':     $data = $s->updateSubject($u, $id, $in); break;
            case 'mappings':     $data = $s->updateMapping($u, $id, $in); break;
            case 'users':        $data = $s->updateUser($u, $id, $in); break;
            default:             throw HttpException::notFound();
        }
        Response::ok($data);
    }

    public function remove(Request $req): void
    {
        $u = $this->user();
        $id = $req->intParam('id');
        switch ($req->param('resource')) {
            case 'enrollments': $this->service()->unenroll($u, $id); break;
            case 'mappings':    $this->service()->removeMapping($u, $id); break;
            default:            throw HttpException::notFound();
        }
        Response::ok(['removed' => true]);
    }

    public function resetPassword(Request $req): void
    {
        $temp = $this->service()->resetPassword($this->user(), $req->intParam('id'));
        Response::ok(['temporary_password' => $temp]);
    }
}
