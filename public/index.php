<?php
/**
 * Public website front controller.
 *
 * Requests are routed through this file (see .htaccess). Static assets are
 * served directly by the web server.
 *
 * @package NuraPortfolio
 */

declare(strict_types=1);

define('PUBLIC_SITE', true);

$app = require dirname(__DIR__) . '/includes/bootstrap.php';

use Core\HttpException;
use Core\Request;

$app->view()->share('siteName', (string) setting('site.name', 'Nura'));
$app->view()->share('currentPath', $app->request()->path());

// ---------------------------------------------------------------------------
// Installer redirect
// ---------------------------------------------------------------------------
$isInstalled = is_file(BASE_PATH . '/install.lock') || $app->isInstalled();
if (!$isInstalled) {
    $installer = BASE_PATH . '/install.php';
    if (is_file($installer)) {
        header('Location: ' . $app->url('install.php'));
        exit;
    }
}

try {
    require BASE_PATH . '/routes/web.php';
    $app->response()->html((string) $app->router()->dispatch($app->request()));
} catch (HttpException $e) {
    http_response_code($e->statusCode());
    $view = match ($e->statusCode()) {
        403 => 'errors/403',
        404 => 'errors/404',
        default => 'errors/500',
    };
    $app->response()->html($app->view()->render($view, ['message' => $e->getMessage(), 'status' => $e->statusCode()]), $e->statusCode());
}
