<?php
/**
 * Admin routes (public entry points: /admin/login, /admin/logout).
 * The authenticated dashboard runs through admin/index.php (see admin/ directory).
 *
 * @var Core\App $app
 */

declare(strict_types=1);

use Controllers\Admin\AuthController;
use Core\Router;

/** @var Router $router */
$router = $app->router();

$router->get('/admin/login', AuthController::class . '@showLogin', 'admin.login');
$router->post('/admin/login', AuthController::class . '@login', 'admin.login.submit');
$router->post('/admin/logout', AuthController::class . '@logout', 'admin.logout');
