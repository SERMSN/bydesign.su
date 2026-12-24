<?php

declare(strict_types=1);

use App\Middleware\AdminAuthMiddleware;
use Slim\Routing\RouteCollectorProxy;

/** @var \Slim\App $app */
/** @var \App\Controllers\HomeController $homeController */
/** @var \App\Controllers\WorkController $workController */
/** @var \App\Controllers\HealthController $healthController */
/** @var \App\Controllers\WorkApiController $workApiController */
/** @var \App\Controllers\Admin\AuthController $adminAuthController */
/** @var \App\Controllers\Admin\DashboardController $adminDashboardController */
/** @var \App\Controllers\Admin\WorksController $adminWorksController */
/** @var \App\Controllers\Admin\CategoriesController $adminCategoriesController */
/** @var \App\Controllers\Admin\ProfileController $adminProfileController */
/** @var \App\Support\Auth $auth */

$app->get('/', $homeController);
$app->get('/work/{slug}', $workController);
$app->get('/api/works/{slug}', $workApiController);
$app->get('/health', $healthController);

$app->get('/admin/login', [$adminAuthController, 'showLogin']);
$app->post('/admin/login', [$adminAuthController, 'login']);

$app->group('/admin', function (RouteCollectorProxy $group) use (
    $adminAuthController,
    $adminDashboardController,
    $adminWorksController,
    $adminCategoriesController,
    $adminProfileController
): void {
    $group->get('', $adminDashboardController);
    $group->post('/logout', [$adminAuthController, 'logout']);

    $group->get('/works', [$adminWorksController, 'index']);
    $group->get('/works/create', [$adminWorksController, 'create']);
    $group->post('/works', [$adminWorksController, 'store']);
    $group->get('/works/{id}/edit', [$adminWorksController, 'edit']);
    $group->post('/works/{id}', [$adminWorksController, 'update']);
    $group->post('/works/{id}/delete', [$adminWorksController, 'delete']);
    $group->post('/works/{id}/images/{imageId}/delete', [$adminWorksController, 'deleteImage']);

    $group->get('/categories', [$adminCategoriesController, 'index']);
    $group->post('/categories', [$adminCategoriesController, 'store']);
    $group->post('/categories/{id}', [$adminCategoriesController, 'update']);
    $group->post('/categories/{id}/delete', [$adminCategoriesController, 'delete']);

    $group->get('/profile', [$adminProfileController, 'edit']);
    $group->post('/profile', [$adminProfileController, 'update']);
})->add(new AdminAuthMiddleware($auth, $app->getResponseFactory()));
