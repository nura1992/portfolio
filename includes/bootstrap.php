<?php
/**
 * Application bootstrap.
 *
 * Every entry point (public site, admin, API, CLI tools) includes this file
 * first. It boots the container, starts the session and registers services
 * that depend on configuration.
 *
 * @package NuraPortfolio
 */

declare(strict_types=1);

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

if (!defined('PUBLIC_DIR')) {
    define('PUBLIC_DIR', BASE_PATH . '/public');
}

require_once BASE_PATH . '/includes/helpers.php';

if (!class_exists(Core\App::class)) {
    require_once BASE_PATH . '/core/App.php';
}

$app = Core\App::boot(BASE_PATH);

// Session is optional for pure CLI usage.
if (PHP_SAPI !== 'cli') {
    $app->session()->start();
}

// Services that need the DB but are not part of the core container list.
$app->set('cms', fn () => new Services\CmsService($app->get('db'), new Services\RevisionService($app->get('db'))));
$app->set('revisions', fn () => new Services\RevisionService($app->get('db')));
$app->set('uploads', fn () => new Services\UploadService($app->get('db')));
$app->set('analytics', fn () => new Services\AnalyticsService($app->get('db')));
$app->set('cv', fn () => new Services\CvService($app->get('db')));
$app->set('backup', fn () => new Services\BackupService($app->get('db')));
$app->set('theme', fn () => new Services\ThemeService());

return $app;
