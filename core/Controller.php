<?php
/**
 * Base controller shared by public and admin controllers.
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

namespace Core;

abstract class Controller
{
    /** @var array<string, mixed> Matched route info (params etc.) */
    protected array $route = [];

    public function boot(array $route): void
    {
        $this->route = $route;
    }

    protected function db(): Database
    {
        return app()->db();
    }

    protected function view(string $template, array $data = []): string
    {
        return app()->view()->render($template, $data);
    }

    /** Render a CMS page with its dynamic sections inside the public layout. */
    protected function renderPage(array $page, array $extraData = [], int $status = 200): string
    {
        $sections = app()->get('cms')->renderSections((int) $page['id']);
        $title = $page['meta_title'] ?: $page['title'];
        $html = app()->view()->render('public/page', ['page' => $page, 'sections' => $sections] + $extraData);
        http_response_code($status);
        return app()->view()->render('layouts/public', [
            'content' => $html,
            'page' => $page,
            'title' => $title,
            'metaDescription' => $page['meta_description'] ?: setting('seo.description', ''),
            'metaKeywords' => $page['meta_keywords'] ?: setting('seo.keywords', ''),
            'ogImage' => $page['og_image'] ?: setting('seo.og_image', ''),
            'canonical' => $page['canonical_url'] ?: app()->url((string) $page['slug']),
            'robots' => ((int) $page['robots_index'] === 1 ? 'index' : 'noindex') . ',' . ((int) $page['robots_follow'] === 1 ? 'follow' : 'nofollow'),
            'bodyClass' => 'page-' . trim((string) $page['slug'], '/'),
        ] + $extraData);
    }

    /** Render an arbitrary view inside the public layout (non-CMS routes). */
    protected function renderView(string $template, array $data = [], array $meta = [], int $status = 200): string
    {
        $html = app()->view()->render($template, $data);
        http_response_code($status);
        return app()->view()->render('layouts/public', array_merge([
            'content' => $html,
            'page' => $meta['page'] ?? [],
            'title' => $meta['title'] ?? setting('seo.default_title', ''),
            'metaDescription' => $meta['description'] ?? setting('seo.description', ''),
            'metaKeywords' => $meta['keywords'] ?? setting('seo.keywords', ''),
            'ogImage' => $meta['og_image'] ?? setting('seo.og_image', ''),
            'canonical' => $meta['canonical'] ?? app()->url(app()->currentPath()),
            'robots' => $meta['robots'] ?? 'index,follow',
            'bodyClass' => $meta['bodyClass'] ?? '',
        ], $data));
    }

    protected function pageBySlug(string $slug): array
    {
        $page = app()->get('cms')->pageBySlug($slug);
        if ($page === null || $page['status'] !== 'published') {
            throw new HttpException(404, 'Page not found');
        }
        return $page;
    }

    protected function notFound(string $message = 'Page not found'): never
    {
        throw new HttpException(404, $message);
    }

    /** Verify CSRF for form posts; throws 419 page when invalid. */
    protected function verifyCsrf(): void
    {
        if (!app()->security()->validateCsrf(app()->request())) {
            if (app()->request()->wantsJson()) {
                app()->response()->json(['ok' => false, 'message' => 'Your session expired. Please refresh and try again.'], 419);
            }
            flash('error', 'Your session expired. Please refresh and try again.');
            back(app()->currentPath());
        }
    }
}
