<?php
/**
 * Admin dashboard: KPIs, activity feed and quick actions.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;

final class DashboardController extends AdminController
{
    protected string $activeKey = 'dashboard';

    public function index(): string
    {
        $db = app()->db();
        $analytics = app()->get('analytics')->summary(30);

        $count = static function (string $table, string $where = '1=1', array $params = []) use ($db): int {
            return (int) $db->scalar('SELECT COUNT(*) FROM ' . $table . ' WHERE ' . $where, $params, 0);
        };

        $kpis = [
            'views' => $analytics['total_views'],
            'visitors' => $analytics['unique_visitors'],
            'today' => $analytics['today'],
            'yesterday' => $analytics['yesterday'],
            'projects' => $count('projects', 'is_published = 1'),
            'drafts' => $count('pages', "status = 'draft'"),
            'messages' => $count('messages'),
            'unread' => $count('messages', 'status = ?', ['unread']),
            'posts' => $count('blog_posts', "status = 'published'"),
            'comments_pending' => $count('blog_comments', 'status = ?', ['pending']),
            'subscribers' => $count('newsletter_subscribers', 'status = ?', ['subscribed']),
            'media' => $count('media'),
            'cv_downloads' => (int) $db->scalar('SELECT COALESCE(SUM(downloads),0) FROM cv_profiles', [], 0),
            'users' => $count('users', 'is_active = 1'),
        ];

        $recentMessages = $db->select('SELECT * FROM messages ORDER BY created_at DESC LIMIT 5');
        $recentPosts = $db->select('SELECT p.*, c.name AS category_name FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id ORDER BY p.updated_at DESC LIMIT 5');
        $recentActivity = $db->select('SELECT a.*, u.name AS user_name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 8');
        $topPages = $analytics['top_pages'];
        $series = $analytics['trend'];
        $maxViews = max(1, max(array_map(static fn ($p) => (int) $p['views'], $series)));

        $quickLinks = array_values(array_filter([
            can('pages.view') ? ['label' => 'Edit home page', 'url' => 'admin/pages', 'icon' => 'layout'] : null,
            can('projects.view') ? ['label' => 'Add a project', 'url' => 'admin/projects/create', 'icon' => 'folder'] : null,
            can('blog.view') ? ['label' => 'Write an article', 'url' => 'admin/blog/create', 'icon' => 'edit'] : null,
            can('cv.view') ? ['label' => 'Update my CV', 'url' => 'admin/cvs', 'icon' => 'file-text'] : null,
            can('media.view') ? ['label' => 'Upload media', 'url' => 'admin/media', 'icon' => 'upload'] : null,
            can('backup.manage') ? ['label' => 'Create backup', 'url' => 'admin/backups', 'icon' => 'database'] : null,
        ]));

        return $this->page('dashboard/index', [
            'kpis' => $kpis,
            'recentMessages' => $recentMessages,
            'recentPosts' => $recentPosts,
            'recentActivity' => $recentActivity,
            'topPages' => $topPages,
            'series' => $series,
            'maxViews' => $maxViews,
            'quickLinks' => $quickLinks,
            'devices' => $analytics['devices'],
        ], [
            'title' => 'Dashboard',
            'subtitle' => 'A live overview of your website, content and enquiries.',
            'actions' => [
                ['label' => 'View website', 'url' => url('/'), 'icon' => 'external', 'variant' => 'ghost', 'attrs' => 'target="_blank" rel="noopener"'],
            ],
        ]);
    }
}
