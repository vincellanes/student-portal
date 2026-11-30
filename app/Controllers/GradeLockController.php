<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\GradeService;

/** Adviser/admin verification of submitted quarters. */
final class GradeLockController extends Controller
{
    public function show(Request $req): void
    {
        Response::ok((new GradeService($this->app))->lockDetail($this->user(), $req->intParam('id')));
    }

    public function decision(Request $req): void
    {
        Response::ok((new GradeService($this->app))->decide($this->user(), $req->intParam('id'), $req->json()));
    }
}
