<?php
/**
 * XML sitemap and robots.txt for SEO.
 */

declare(strict_types=1);

namespace Controllers\Public;

use Core\Controller;

final class SitemapController extends Controller
{
    public function sitemap(): string
    {
        $urls = [];

        foreach ($this->db()->select("SELECT slug, updated_at FROM pages WHERE status = 'published'") as $page) {
            $urls[] = ['loc' => url(ltrim((string) $page['slug'], '/')), 'lastmod' => $page['updated_at'] ?: null];
        }
        foreach ($this->db()->select('SELECT slug, updated_at FROM projects WHERE is_published = 1') as $project) {
            $urls[] = ['loc' => url('projects/' . $project['slug']), 'lastmod' => $project['updated_at'] ?: null];
        }
        foreach ($this->db()->select("SELECT slug, updated_at FROM blog_posts WHERE status = 'published'") as $post) {
            $urls[] = ['loc' => url('blog/' . $post['slug']), 'lastmod' => $post['updated_at'] ?: null];
        }
        foreach ($this->db()->select('SELECT slug, updated_at FROM cv_profiles WHERE is_public = 1') as $cv) {
            $urls[] = ['loc' => url('cv/' . $cv['slug']), 'lastmod' => $cv['updated_at'] ?: null];
        }

        $seen = [];
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $url) {
            if (isset($seen[$url['loc']])) {
                continue;
            }
            $seen[$url['loc']] = true;
            $xml .= "  <url><loc>" . e($url['loc']) . '</loc>';
            if (!empty($url['lastmod'])) {
                $xml .= '<lastmod>' . date('c', strtotime((string) $url['lastmod'])) . '</lastmod>';
            }
            $xml .= "</url>\n";
        }
        $xml .= '</urlset>';
        app()->response()->header('Content-Type', 'application/xml; charset=utf-8');
        return $xml;
    }

    public function robots(): string
    {
        $lines = ['User-agent: *', 'Allow: /', 'Disallow: /admin', 'Disallow: /api/private', 'Disallow: /uploads/tmp', ''];
        $lines[] = 'Sitemap: ' . url('sitemap.xml');
        app()->response()->header('Content-Type', 'text/plain; charset=utf-8');
        return implode("\n", $lines);
    }
}
