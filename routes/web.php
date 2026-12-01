<?php
/**
 * Public site routes.
 *
 * Order matters: specific routes are registered before the catch-all CMS page
 * route so /projects/foo resolves to the project controller.
 *
 * @var Core\App $app
 */

declare(strict_types=1);

use Controllers\Public\BlogController;
use Controllers\Public\ContactController;
use Controllers\Public\CvController;
use Controllers\Public\HomeController;
use Controllers\Public\PageController;
use Controllers\Public\ProjectController;
use Controllers\Public\SitemapController;
use Core\Router;

/** @var Router $router */
$router = $app->router();

$router->get('/', HomeController::class . '@index', 'home');

// Contact
$router->get('/contact', static fn () => (new PageController())->show('contact'), 'contact');
$router->add(['POST'], '/contact', ContactController::class . '@submit', 'contact.submit', ['csrf']);
$router->add(['POST'], '/newsletter', ContactController::class . '@newsletter', 'newsletter.subscribe', ['csrf']);

// CV
$router->get('/cv', CvController::class . '@index', 'cv.index');
$router->get('/cv/download', CvController::class . '@download', 'cv.download.default');
$router->get('/cv/{slug}', CvController::class . '@show', 'cv.show');
$router->get('/cv/{slug}/download', CvController::class . '@download', 'cv.download');
$router->get('/cv/{slug}/preview', CvController::class . '@preview', 'cv.preview');

// Projects & case studies
$router->get('/projects', ProjectController::class . '@index', 'projects.index');
$router->get('/projects/{slug}', ProjectController::class . '@show', 'projects.show');
$router->get('/case-studies', static fn () => (new PageController())->show('case-studies'), 'case-studies');

// Blog
$router->get('/blog', BlogController::class . '@index', 'blog.index');
$router->get('/blog/{slug}', BlogController::class . '@show', 'blog.show');
$router->add(['POST'], '/blog/{slug}/comment', BlogController::class . '@comment', 'blog.comment', ['csrf']);

// SEO
$router->get('/sitemap.xml', SitemapController::class . '@sitemap', 'sitemap');
$router->get('/robots.txt', SitemapController::class . '@robots', 'robots');

// Admin app (served from /admin/* via public/admin router)
require __DIR__ . '/admin.php';

// Any other published CMS page created in the dashboard
$router->get('/{slug}', PageController::class . '@show', 'page.show');
