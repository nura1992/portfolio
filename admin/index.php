<?php
/**
 * Admin dashboard front controller.
 *
 * URLs: /admin/{screen}/{action}/{param}
 * Example: /admin/projects/edit/12 -> ProjectsController::edit('12')
 *          /admin/blog                -> BlogController::index()
 *
 * The screen registry maps a URL segment to a controller, the permission it
 * requires and the page title. Controllers extend Core\AdminController and
 * expose `boot(array $route)`, `index()`, ... methods.
 *
 * @package NuraPortfolio
 */

declare(strict_types=1);

define('ADMIN_AREA', true);

use Core\HttpException;

/** Boot the admin container (also enforces authentication). */
require dirname(__DIR__) . '/includes/admin.php';

/**
 * screen => [controller class, required permission (null = any signed-in user), section label]
 */
$screens = [
    'dashboard' => ['Controllers\Admin\DashboardController', null, 'Dashboard'],
    'analytics' => ['Controllers\Admin\AnalyticsController', 'analytics.view', 'Analytics'],
    'pages' => ['Controllers\Admin\PagesController', 'pages.view', 'Pages'],
    'sections' => ['Controllers\Admin\SectionsController', 'pages.view', 'Sections'],
    'profile' => ['Controllers\Admin\ProfileController', 'profile.manage', 'Profile'],
    'experience' => ['Controllers\Admin\ExperienceController', 'experience.manage', 'Experience'],
    'skills' => ['Controllers\Admin\SkillsController', 'skills.manage', 'Skills'],
    'education' => ['Controllers\Admin\EducationController', 'education.manage', 'Education'],
    'projects' => ['Controllers\Admin\ProjectsController', 'projects.view', 'Projects'],
    'cvs' => ['Controllers\Admin\CvsController', 'cv.view', 'CV builder'],
    'blog' => ['Controllers\Admin\BlogController', 'blog.view', 'Blog'],
    'media' => ['Controllers\Admin\MediaController', 'media.view', 'Media'],
    'testimonials' => ['Controllers\Admin\TestimonialsController', 'testimonials.manage', 'Testimonials'],
    'messages' => ['Controllers\Admin\MessagesController', 'messages.view', 'Messages'],
    'subscribers' => ['Controllers\Admin\SubscribersController', 'newsletter.manage', 'Newsletter'],
    'navigation' => ['Controllers\Admin\NavigationController', 'navigation.manage', 'Navigation'],
    'theme' => ['Controllers\Admin\ThemeController', 'theme.manage', 'Theme'],
    'seo' => ['Controllers\Admin\SeoController', 'seo.manage', 'SEO'],
    'settings' => ['Controllers\Admin\SettingsController', 'settings.website', 'Settings'],
    'users' => ['Controllers\Admin\UsersController', 'users.view', 'Admin users'],
    'roles' => ['Controllers\Admin\RolesController', 'roles.manage', 'Roles'],
    'activity' => ['Controllers\Admin\ActivityController', 'activity.view', 'Activity log'],
    'backups' => ['Controllers\Admin\BackupsController', 'backup.manage', 'Backups'],
    'revisions' => ['Controllers\Admin\RevisionsController', 'revisions.restore', 'Revisions'],
];

// ---------------------------------------------------------------------------
// Resolve the URL segments: /admin/{screen}/{action}/{param}
// ---------------------------------------------------------------------------
$requestPath = (string) app()->request()->path();
$trimmed = trim($requestPath, '/');
$segments = $trimmed === '' ? [] : explode('/', $trimmed);
if (($segments[0] ?? '') === 'admin') {
    array_shift($segments);
}
if (($segments[0] ?? '') === 'index.php') {
    array_shift($segments);
}

$screen = $segments[0] ?? '';
$action = $segments[1] ?? '';
$param = $segments[2] ?? null;

// /admin/login and /admin/logout are handled by the router (routes/admin.php)
if ($screen === 'login' || $screen === 'logout') {
    require BASE_PATH . '/routes/admin.php';
    try {
        app()->response()->html((string) app()->router()->dispatch(app()->request()));
    } catch (HttpException $e) {
        app()->response()->html(app()->view()->render('errors/404', ['message' => $e->getMessage(), 'status' => $e->statusCode()]), $e->statusCode());
    }
    exit;
}

if ($screen === '') {
    $screen = 'dashboard';
}
if ($action === '') {
    $action = 'index';
}
if ($param === null && ctype_digit($action)) {
    // /admin/pages/12 -> edit(12)
    $param = $action;
    $action = 'edit';
}
if (!admin_allowed($screen === 'search' ? 'dashboard' : $screen)) {
    // Sections share the pages permission
    if ($screen !== 'sections' || !can('pages.view')) {
        app()->response()->html(app()->view()->render('errors/403', ['message' => 'Your role cannot access this screen.']), 403);
        exit;
    }
}

$screenConfig = $screens[$screen] ?? null;
if ($screenConfig === null) {
    app()->response()->html(app()->view()->render('errors/404', ['message' => 'That admin screen does not exist.']), 404);
    exit;
}

[$controllerClass, $permission] = $screenConfig;
if ($permission !== null && !can($permission)) {
    app()->response()->html(app()->view()->render('errors/403', ['message' => 'You do not have permission for this screen.']), 403);
    exit;
}

if (!class_exists($controllerClass)) {
    app()->response()->html(app()->view()->render('errors/500', ['message' => 'Controller ' . $controllerClass . ' is not available.']), 500);
    exit;
}

try {
    /** @var Core\AdminController $controller */
    $controller = new $controllerClass();
    $controller->boot([
        'screen' => $screen,
        'action' => $action,
        'param' => $param,
        'query' => $_GET,
        'path' => $requestPath,
    ]);

    if (!method_exists($controller, $action) || !is_callable([$controller, $action])) {
        throw new HttpException(404, 'Unknown action: ' . $action);
    }

    $output = $param !== null ? $controller->{$action}($param) : $controller->{$action}();
    if ($output !== null && $output !== '') {
        app()->response()->html((string) $output);
    }
} catch (HttpException $e) {
    $status = $e->statusCode();
    $view = match ($status) {
        403 => 'errors/403',
        404 => 'errors/404',
        default => 'errors/500',
    };
    app()->response()->html(
        app()->view()->render($view, [
            'message' => $e->getMessage(),
            'status' => $status,
            'admin' => true,
        ]),
        $status
    );
} catch (\Throwable $e) {
    app()->log()->error('Admin fatal: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
    if ((bool) config('app.debug')) {
        throw $e;
    }
    app()->response()->html(app()->view()->render('errors/500', ['message' => 'Something went wrong loading this screen.']), 500);
}
