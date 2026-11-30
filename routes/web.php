<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\LearnerController;
use App\Controllers\ReviewerController;
use App\Controllers\TeacherController;

/** @var App\Core\Router $router */

$learner  = ['auth', 'role:learner'];
$teaching = ['auth', 'role:teacher,adviser'];
$resource = ['auth', 'role:teacher,adviser,admin'];
$manage   = ['auth', 'role:adviser,admin'];
$adminOnly = ['auth', 'role:admin'];

// One-time local installer (disabled once any account exists)
$router->get('/setup', [App\Controllers\SetupController::class, 'show']);
$router->post('/setup', [App\Controllers\SetupController::class, 'install']);

// Authentication
$router->get('/', [AuthController::class, 'home']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/password', [AuthController::class, 'showPassword'], ['auth']);
$router->post('/password', [AuthController::class, 'changePassword'], ['auth']);

// Learner
$router->get('/learner/dashboard', [LearnerController::class, 'dashboard'], $learner);
$router->get('/learner/grades', [LearnerController::class, 'grades'], $learner);
$router->get('/learner/calculator', [LearnerController::class, 'calculator'], $learner);
$router->get('/learner/reviewers', [LearnerController::class, 'reviewers'], $learner);
$router->get('/learner/profile', [LearnerController::class, 'profile'], $learner);

// Reviewer download (authorization checked per resource)
$router->get('/reviewers/{id}/download', [ReviewerController::class, 'download'], ['auth']);

// Teacher workspace
$router->get('/teacher/dashboard', [TeacherController::class, 'dashboard'], $teaching);
$router->get('/teacher/grades', [TeacherController::class, 'grades'], $teaching);
$router->get('/teacher/reviewers', [ReviewerController::class, 'manage'], $resource);

// Adviser / Admin workspace
$router->get('/admin/dashboard', [AdminController::class, 'dashboard'], $manage);
$router->get('/admin/rosters', [AdminController::class, 'rosters'], $manage);
$router->get('/admin/subjects', [AdminController::class, 'subjects'], $manage);
$router->get('/admin/grade-locks', [AdminController::class, 'gradeLocks'], $manage);
$router->get('/admin/accounts', [AdminController::class, 'accounts'], $adminOnly);
$router->get('/admin/audit-logs', [AdminController::class, 'auditLogs'], $adminOnly);
