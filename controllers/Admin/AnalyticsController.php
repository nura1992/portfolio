<?php
/**
 * Traffic & content performance dashboard.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;

final class AnalyticsController extends AdminController
{
    protected string $activeKey = 'analytics';

    public function index(): string
    {
        $service = app()->get('analytics');
        $db = app()->db();
        $range = (int) ($this->queryParam('days') ?? 30);
        $range = in_array($range, [7, 30, 90, 365], true) ? $range : 30;

        return $this->page('analytics/index', [
            'range' => $range,
            'summary' => $service->summary($range),
            'series' => $service->dailySeries($range),
            'topPages' => $db->select('SELECT path, COUNT(*) AS hits FROM page_views WHERE viewed_at >= DATE_SUB(NOW(), INTERVAL ? DAY) GROUP BY path ORDER BY hits DESC LIMIT 12', [$range]),
            'topPosts' => $db->select('SELECT title, slug, views FROM blog_posts WHERE status = "published" ORDER BY views DESC LIMIT 8'),
            'downloads' => $db->select('SELECT d.cv_profile_id, cp.name, COUNT(*) AS c FROM cv_downloads d LEFT JOIN cv_profiles cp ON cp.id = d.cv_profile_id WHERE d.created_at >= DATE_SUB(NOW(), INTERVAL ? DAY) GROUP BY d.cv_profile_id, cp.name ORDER BY c DESC', [$range]),
            'referrers' => $db->select('SELECT referrer, COUNT(*) AS c FROM page_views WHERE viewed_at >= DATE_SUB(NOW(), INTERVAL ? DAY) AND referrer IS NOT NULL AND referrer <> "" GROUP BY referrer ORDER BY c DESC LIMIT 8', [$range]),
        ], [
            'title' => 'Analytics',
            'subtitle' => 'Privacy-friendly traffic, content and download performance.',
            'actions' => [
                ['label' => '7 days', 'url' => url('admin/analytics?days=7'), 'variant' => $range === 7 ? '' : 'ghost'],
                ['label' => '30 days', 'url' => url('admin/analytics?days=30'), 'variant' => $range === 30 ? '' : 'ghost'],
                ['label' => '90 days', 'url' => url('admin/analytics?days=90'), 'variant' => $range === 90 ? '' : 'ghost'],
                ['label' => '1 year', 'url' => url('admin/analytics?days=365'), 'variant' => $range === 365 ? '' : 'ghost'],
            ],
        ], [['label' => 'Analytics']]);
    }
}
