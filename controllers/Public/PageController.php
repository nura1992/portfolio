<?php
/**
 * Dynamic CMS pages (any slug created in the dashboard).
 */

declare(strict_types=1);

namespace Controllers\Public;

use Core\Controller;
use Core\HttpException;

final class PageController extends Controller
{
    public function show(string $slug = ''): string
    {
        $slug = trim($slug, '/');
        $page = app()->get('cms')->pageBySlug($slug);
        if ($page === null) {
            // Slug may be one of the "reserved" system routes not yet seeded
            throw new HttpException(404, 'The page "' . $slug . '" could not be found.');
        }
        if ($page['status'] !== 'published') {
            if (!auth()->can('pages.view')) {
                throw new HttpException(404, 'This page is not published.');
            }
            flash('warning', 'Previewing an unpublished page.');
        }
        app()->get('analytics')->record('/' . $slug, (int) $page['id'], auth()->check());
        return $this->renderPage($page);
    }
}
