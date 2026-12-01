<?php
/**
 * Admin bootstrap shared by every admin entry point.
 *
 * Responsibilities:
 *  - start the admin session and authenticate the user,
 *  - expose the navigation tree filtered by permission,
 *  - provide small view helpers used across the dashboard.
 *
 * @package NuraPortfolio
 */

declare(strict_types=1);

use Core\Auth;
use Throwable;

/** Load the application (bootstrap returns the container). */
$app = require_once __DIR__ . '/bootstrap.php';

/* -------------------------------------------------------------------------
 * Page registry — single source of truth for the sidebar, breadcrumbs and
 * the permission checks performed by admin/index.php.
 * ---------------------------------------------------------------------- */
function admin_nav(): array
{
    return [
        'workspace' => [
            'label' => 'Workspace',
            'items' => [
                ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'grid', 'url' => 'admin', 'permission' => null],
                ['key' => 'analytics', 'label' => 'Analytics', 'icon' => 'activity', 'url' => 'admin/analytics', 'permission' => 'analytics.view'],
            ],
        ],
        'content' => [
            'label' => 'Website content',
            'items' => [
                ['key' => 'pages', 'label' => 'Pages', 'icon' => 'layout', 'url' => 'admin/pages', 'permission' => 'pages.view'],
                ['key' => 'sections', 'label' => 'Sections', 'icon' => 'layers', 'url' => 'admin/sections', 'permission' => 'pages.view', 'parent' => 'pages'],
                ['key' => 'profile', 'label' => 'Profile & bio', 'icon' => 'user', 'url' => 'admin/profile', 'permission' => 'profile.manage'],
                ['key' => 'experience', 'label' => 'Experience', 'icon' => 'briefcase', 'url' => 'admin/experience', 'permission' => 'experience.manage'],
                ['key' => 'skills', 'label' => 'Skills', 'icon' => 'zap', 'url' => 'admin/skills', 'permission' => 'skills.manage'],
                ['key' => 'education', 'label' => 'Education', 'icon' => 'award', 'url' => 'admin/education', 'permission' => 'education.manage'],
                ['key' => 'projects', 'label' => 'Projects', 'icon' => 'folder', 'url' => 'admin/projects', 'permission' => 'projects.view'],
                ['key' => 'cvs', 'label' => 'CV builder', 'icon' => 'file-text', 'url' => 'admin/cvs', 'permission' => 'cv.view'],
                ['key' => 'blog', 'label' => 'Blog & insights', 'icon' => 'edit', 'url' => 'admin/blog', 'permission' => 'blog.view'],
                ['key' => 'media', 'label' => 'Media library', 'icon' => 'image', 'url' => 'admin/media', 'permission' => 'media.view'],
                ['key' => 'testimonials', 'label' => 'Testimonials', 'icon' => 'message', 'url' => 'admin/testimonials', 'permission' => 'testimonials.manage'],
            ],
        ],
        'communication' => [
            'label' => 'Communication',
            'items' => [
                ['key' => 'messages', 'label' => 'Messages', 'icon' => 'inbox', 'url' => 'admin/messages', 'permission' => 'messages.view'],
                ['key' => 'subscribers', 'label' => 'Newsletter', 'icon' => 'send', 'url' => 'admin/subscribers', 'permission' => 'newsletter.manage'],
            ],
        ],
        'appearance' => [
            'label' => 'Appearance & SEO',
            'items' => [
                ['key' => 'navigation', 'label' => 'Navigation', 'icon' => 'menu', 'url' => 'admin/navigation', 'permission' => 'navigation.manage'],
                ['key' => 'theme', 'label' => 'Theme & design', 'icon' => 'palette', 'url' => 'admin/theme', 'permission' => 'theme.manage'],
                ['key' => 'seo', 'label' => 'SEO settings', 'icon' => 'search', 'url' => 'admin/seo', 'permission' => 'seo.manage'],
                ['key' => 'settings', 'label' => 'Site settings', 'icon' => 'settings', 'url' => 'admin/settings', 'permission' => 'settings.website'],
            ],
        ],
        'system' => [
            'label' => 'System',
            'items' => [
                ['key' => 'users', 'label' => 'Admin users', 'icon' => 'users', 'url' => 'admin/users', 'permission' => 'users.view'],
                ['key' => 'roles', 'label' => 'Roles & permissions', 'icon' => 'shield', 'url' => 'admin/roles', 'permission' => 'roles.manage'],
                ['key' => 'activity', 'label' => 'Activity log', 'icon' => 'clock', 'url' => 'admin/activity', 'permission' => 'activity.view'],
                ['key' => 'backups', 'label' => 'Database backups', 'icon' => 'database', 'url' => 'admin/backups', 'permission' => 'backup.manage'],
                ['key' => 'revisions', 'label' => 'Revisions', 'icon' => 'history', 'url' => 'admin/revisions', 'permission' => 'revisions.restore'],
            ],
        ],
    ];
}

/** Flat map key => nav item (with resolved permission filtering). */
function admin_nav_flat(): array
{
    static $flat = null;
    if ($flat !== null) {
        return $flat;
    }
    $flat = [];
    foreach (admin_nav() as $group) {
        foreach ($group['items'] as $item) {
            $flat[$item['key']] = $item;
        }
    }
    return $flat;
}

function admin_allowed(string $key): bool
{
    $item = admin_nav_flat()[$key] ?? null;
    if ($item === null) {
        return false;
    }
    return $item['permission'] === null || can($item['permission']);
}

/** Filtered navigation tree for the sidebar. */
function admin_visible_nav(): array
{
    $nav = [];
    foreach (admin_nav() as $groupKey => $group) {
        $items = array_values(array_filter($group['items'], static fn (array $i): bool => $i['permission'] === null || can($i['permission'])));
        if ($items !== []) {
            $nav[$groupKey] = ['label' => $group['label'], 'items' => $items];
        }
    }
    return $nav;
}

/** Counts shown as badges in the sidebar. */
function admin_badges(): array
{
    static $badges = null;
    if ($badges !== null) {
        return $badges;
    }
    $db = app()->db();
    $badges = [];
    $queries = [
        'messages' => ['SELECT COUNT(*) c FROM messages WHERE status = ?', ['new']],
        'blog' => ['SELECT COUNT(*) c FROM blog_posts WHERE status = ?', ['draft']],
        'pages' => ['SELECT COUNT(*) c FROM pages WHERE status = ?', ['draft']],
        'subscribers' => ['SELECT COUNT(*) c FROM newsletter_subscribers WHERE status = ?', ['subscribed']],
    ];
    foreach ($queries as $key => [$sql, $params]) {
        try {
            $badges[$key] = (int) ($db->first($sql, $params)['c'] ?? 0);
        } catch (Throwable) {
            $badges[$key] = 0;
        }
    }
    return $badges;
}

/** Tiny pagination helper shared by list screens. */
function admin_paginate(string $sql, array $params, int $page, int $perPage = 20): array
{
    $db = app()->db();
    $countSql = 'SELECT COUNT(*) AS c FROM (' . $sql . ') AS _count';
    $total = (int) ($db->first($countSql, $params)['c'] ?? 0);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $perPage;
    $rows = $db->select($sql . ' LIMIT ' . $perPage . ' OFFSET ' . $offset, $params);
    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage];
}

/** Query string URL for the current admin screen with overridden params. */
function admin_url(string $path, array $query = []): string
{
    $url = url($path);
    if ($query !== []) {
        $url .= '?' . http_build_query($query);
    }
    return $url;
}

/* -------------------------------------------------------------------------
 * Authentication gate
 * ---------------------------------------------------------------------- */
$request = app()->request();
$path = $request->path();
$isPublicAdminPath = in_array($path, ['/admin/login', '/admin/logout'], true);

if (!$isPublicAdminPath) {
    if (!auth()->check()) {
        $_SESSION['_intended'] = $path;
        flash('error', 'Please sign in to access the dashboard.');
        app()->redirect('/admin/login');
    }
}

/** @var Auth $auth */
$auth = app()->auth();
$currentUser = $auth->user();
$currentPermissions = $auth->permissions();
