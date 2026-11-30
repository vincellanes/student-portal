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
        $data = match ($req->param('resource')) {
            'school-years' => $s->createSchoolYear($u, $in),
            'sections'     => $s->createSection($u, $in),
            'subjects'     => $s->createSubject($u, $in),
            'mappings'     => $s->createMapping($u, $in),
            'enrollments'  => $s->enroll($u, $in),
            'users'        => $s->createUser($u, $in),
            default        => throw HttpException::notFound(),
        };
        Response::ok($data, 201);
    }

    public function update(Request $req): void
    {
        $u = $this->user();
        $id = $req->intParam('id');
        $in = $req->json();
        $s = $this->service();
        $data = match ($req->param('resource')) {
            'school-years' => $s->updateSchoolYear($u, $id, $in),
            'sections'     => $s->updateSection($u, $id, $in),
            'subjects'     => $s->updateSubject($u, $id, $in),
            'mappings'     => $s->updateMapping($u, $id, $in),
            'users'        => $s->updateUser($u, $id, $in),
            default        => throw HttpException::notFound(),
        };
        Response::ok($data);
    }

    public function remove(Request $req): void
    {
        $u = $this->user();
        $id = $req->intParam('id');
        match ($req->param('resource')) {
            'enrollments' => $this->service()->unenroll($u, $id),
            'mappings'    => $this->service()->removeMapping($u, $id),
            default       => throw HttpException::notFound(),
        };
        Response::ok(['removed' => true]);
    }

    public function resetPassword(Request $req): void
    {
        $temp = $this->service()->resetPassword($this->user(), $req->intParam('id'));
        Response::ok(['temporary_password' => $temp]);
    }
}
