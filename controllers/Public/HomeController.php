<?php
/**
 * Home page.
 */

declare(strict_types=1);

namespace Controllers\Public;

use Core\Controller;

final class HomeController extends Controller
{
    public function index(): string
    {
        $home = app()->get('cms')->homePage();
        if ($home === null) {
            // Fallback if the home page was removed: first published page
            $home = app()->db()->first("SELECT * FROM pages WHERE status = 'published' ORDER BY sort_order LIMIT 1");
        }
        if ($home === null) {
            return $this->renderView('public/setup-needed', []);
        }
        if ($home['status'] !== 'published') {
            $home['status'] = 'published';
        }
        app()->get('analytics')->record('/', (int) $home['id']);
        return $this->renderPage($home);
    }
}
