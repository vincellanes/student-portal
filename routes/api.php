<?php
declare(strict_types=1);

use App\Controllers\AdminApiController;
use App\Controllers\GradeLockController;
use App\Controllers\LearnerController;
use App\Controllers\ReviewerController;
use App\Controllers\TeacherController;

/** @var App\Core\Router $router */

$learner  = ['auth', 'role:learner'];
$teaching = ['auth', 'role:teacher,adviser'];
$resource = ['auth', 'role:teacher,adviser,admin'];
$manage   = ['auth', 'role:adviser,admin'];

// Learner APIs — identity always from the session, never from client input.
$router->get('/api/me/grades', [LearnerController::class, 'apiGrades'], $learner);
$router->get('/api/reviewers', [ReviewerController::class, 'apiList'], $learner);
$router->put('/api/me/reviewer-progress/{id}', [ReviewerController::class, 'apiProgress'], $learner);

// Teacher APIs
$router->get('/api/teacher/grades', [TeacherController::class, 'apiRoster'], $teaching);
$router->put('/api/teacher/grades', [TeacherController::class, 'apiSave'], $teaching);
$router->post('/api/teacher/grade-submissions', [TeacherController::class, 'apiSubmit'], $teaching);
$router->post('/api/teacher/reviewers', [ReviewerController::class, 'apiUpload'], $resource);
$router->patch('/api/teacher/reviewers/{id}', [ReviewerController::class, 'apiUpdate'], $resource);

// Adviser / Admin APIs
$router->get('/api/admin/grade-locks/{id}', [GradeLockController::class, 'show'], $manage);
$router->post('/api/admin/grade-locks/{id}/decision', [GradeLockController::class, 'decision'], $manage);
$router->post('/api/admin/{resource}', [AdminApiController::class, 'create'], $manage);
$router->patch('/api/admin/{resource}/{id}', [AdminApiController::class, 'update'], $manage);
$router->delete('/api/admin/{resource}/{id}', [AdminApiController::class, 'remove'], $manage);
$router->post('/api/admin/users/{id}/reset-password', [AdminApiController::class, 'resetPassword'], $manage);
