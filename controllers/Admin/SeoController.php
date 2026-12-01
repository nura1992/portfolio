<?php
/**
 * SEO defaults: titles, descriptions, social cards, robots, verification and
 * structured-data toggles.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;

final class SeoController extends AdminController
{
    protected string $activeKey = 'seo';

    public function index(): string
    {
        $settings = app()->settings();
        $keys = self::keys();
        $values = [];
        foreach ($keys as $key => $meta) {
            $values[$key] = (string) setting($key, $meta['default'] ?? '');
        }

        if ($this->isPost()) {
            $this->guardMutation('seo.manage');
            foreach ($keys as $key => $meta) {
                $settings->set($key, trim((string) $this->input($key, $meta['default'] ?? '')), 'string');
            }
            $this->audit('seo.update', 'settings');
            app()->flushCache();
            flash('success', 'SEO settings saved.');
            app()->redirect('admin/seo');
        }

        return $this->page('seo/index', [
            'values' => $values,
            'keys' => $keys,
            'sitemapUrl' => url('sitemap.xml'),
            'robotsUrl' => url('robots.txt'),
            'pagesMissingMeta' => app()->db()->select("SELECT id, title, slug FROM pages WHERE status = 'published' AND (meta_description IS NULL OR meta_description = '') LIMIT 10"),
            'postsMissingMeta' => app()->db()->select("SELECT id, title, slug FROM blog_posts WHERE status = 'published' AND (meta_description IS NULL OR meta_description = '') LIMIT 10"),
        ], [
            'title' => 'SEO settings',
            'subtitle' => 'Site-wide metadata, social cards and search engine verification.',
            'actions' => [
                ['label' => 'sitemap.xml', 'url' => url('sitemap.xml'), 'icon' => 'external', 'variant' => 'ghost', 'attrs' => 'target="_blank" rel="noopener"'],
                ['label' => 'robots.txt', 'url' => url('robots.txt'), 'icon' => 'external', 'variant' => 'ghost', 'attrs' => 'target="_blank" rel="noopener"'],
            ],
        ], [['label' => 'SEO']]);
    }

    public static function keys(): array
    {
        return [
            'seo.default_title' => ['label' => 'Default title', 'default' => '', 'group' => 'Titles'],
            'seo.title_suffix' => ['label' => 'Title suffix', 'default' => '| Nura', 'group' => 'Titles'],
            'seo.description' => ['label' => 'Default meta description', 'default' => '', 'group' => 'Titles'],
            'seo.keywords' => ['label' => 'Default keywords', 'default' => '', 'group' => 'Titles'],
            'seo.og_image' => ['label' => 'Default social image', 'default' => 'assets/img/og-default.svg', 'group' => 'Social'],
            'seo.twitter_handle' => ['label' => 'X / Twitter handle', 'default' => '', 'group' => 'Social'],
            'seo.robots' => ['label' => 'Robots directive', 'default' => 'index,follow', 'group' => 'Crawling'],
            'seo.google_verification' => ['label' => 'Google verification token', 'default' => '', 'group' => 'Verification'],
            'seo.bing_verification' => ['label' => 'Bing verification token', 'default' => '', 'group' => 'Verification'],
            'seo.analytics_id' => ['label' => 'Plausible/GA ID', 'default' => '', 'group' => 'Analytics'],
            'seo.structured_data' => ['label' => 'Person structured data', 'default' => '1', 'group' => 'Structured data', 'hint' => '1 = enabled'],
        ];
    }
}
